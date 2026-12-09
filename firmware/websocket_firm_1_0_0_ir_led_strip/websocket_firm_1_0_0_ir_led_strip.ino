/*
  HomeServer IR LED strip controller firmware

  Version: websocket_firm_1_0_0_ir_led_strip

  This firmware controls an IR LED strip and reports the room DHT22 readings.
  IR codes can be added later in ir_led_strip_codes.h after recording the
  remote control commands.
*/

#include <WiFi.h>
#include <ArduinoWebsockets.h>
#include <ArduinoJson.h>
#include <DHT.h>
#include <IRremote.hpp>
#include <Preferences.h>
#include <esp_system.h>

#if __has_include("secrets.h")
#include "secrets.h"
#endif

#if __has_include("ir_led_strip_codes.h")
#include "ir_led_strip_codes.h"
#define HAS_IR_LED_STRIP_CODES 1
#else
#define HAS_IR_LED_STRIP_CODES 0
#endif

using namespace websockets;

#ifndef LED_STRIP_WIFI_SSID
#define LED_STRIP_WIFI_SSID "CHANGE_ME"
#endif

#ifndef LED_STRIP_WIFI_PASSWORD
#define LED_STRIP_WIFI_PASSWORD "CHANGE_ME"
#endif

#ifndef HOME_SERVER_HOST
#define HOME_SERVER_HOST "192.0.2.10"
#endif

#ifndef HOME_SERVER_WS_PORT
#define HOME_SERVER_WS_PORT 8081
#endif

#ifndef LED_STRIP_IR_SEND_PIN
#define LED_STRIP_IR_SEND_PIN 5
#endif

#ifndef LED_STRIP_DHT_PIN
#define LED_STRIP_DHT_PIN 13
#endif

const char* WIFI_SSID = LED_STRIP_WIFI_SSID;
const char* WIFI_PASSWORD = LED_STRIP_WIFI_PASSWORD;
const char* WS_HOST = HOME_SERVER_HOST;
const uint16_t WS_PORT = HOME_SERVER_WS_PORT;
const char* DEVICE_ID = "ir-led-strip-controller";
const char* DEVICE_TYPE = "IR_LED_STRIP_CONTROLLER";
const char* FIRMWARE_VERSION = "websocket_firm_1_0_0_ir_led_strip";

constexpr uint8_t IR_SEND_PIN = LED_STRIP_IR_SEND_PIN;
constexpr uint8_t DHTPIN = LED_STRIP_DHT_PIN;
constexpr uint8_t DHTTYPE = DHT22;

constexpr uint32_t SENSOR_INTERVAL_MS = 60000;
constexpr uint32_t HEARTBEAT_INTERVAL_MS = 15000;
constexpr uint32_t WIFI_RETRY_INTERVAL_MS = 5000;
constexpr uint32_t WIFI_FORCE_RECONNECT_MS = 60000;
constexpr uint32_t WS_RECONNECT_INTERVAL_MS = 15000;
constexpr uint32_t NETWORK_WATCHDOG_RESTART_MS = 10UL * 60UL * 1000UL;
constexpr uint8_t MAX_WS_FAILURES_BEFORE_RESTART = 20;

DHT dht(DHTPIN, DHTTYPE);
WebsocketsClient client;
Preferences prefs;

uint32_t lastSensorReadAt = 0;
uint32_t lastHeartbeatAt = 0;
uint32_t lastWifiAttemptAt = 0;
uint32_t wifiDisconnectedSince = 0;
uint32_t lastWsReconnectAt = 0;
uint32_t lastNetworkSuccessAt = 0;
uint8_t consecutiveWsFailures = 0;

struct LedStripState {
  bool powerOn = false;
  String lastCommand = "";
  float lastRoomTemp = NAN;
  float lastRoomHumidity = NAN;
  uint32_t lastValidSensorAt = 0;
  bool dhtOk = false;
};

LedStripState currentState;

const char* resetReasonName(esp_reset_reason_t reason) {
  switch (reason) {
    case ESP_RST_POWERON: return "poweron";
    case ESP_RST_EXT: return "external";
    case ESP_RST_SW: return "software";
    case ESP_RST_PANIC: return "panic";
    case ESP_RST_INT_WDT: return "interrupt-watchdog";
    case ESP_RST_TASK_WDT: return "task-watchdog";
    case ESP_RST_WDT: return "watchdog";
    case ESP_RST_DEEPSLEEP: return "deepsleep";
    case ESP_RST_BROWNOUT: return "brownout";
    case ESP_RST_SDIO: return "sdio";
    default: return "unknown";
  }
}

void markNetworkSuccess() {
  lastNetworkSuccessAt = millis();
  consecutiveWsFailures = 0;
}

bool wsReady() {
  return WiFi.status() == WL_CONNECTED && client.available();
}

void sendJson(JsonDocument& doc) {
  if (!wsReady()) return;
  String output;
  serializeJson(doc, output);
  client.send(output);
  markNetworkSuccess();
}

void saveStateToPrefs() {
  prefs.begin("ledstrip", false);
  prefs.putBool("powerOn", currentState.powerOn);
  prefs.putString("lastCommand", currentState.lastCommand);
  prefs.end();
}

void loadStateFromPrefs() {
  prefs.begin("ledstrip", true);
  currentState.powerOn = prefs.getBool("powerOn", false);
  currentState.lastCommand = prefs.getString("lastCommand", "");
  prefs.end();
}

void appendDiagnostics(JsonObject payload) {
  payload["deviceType"] = DEVICE_TYPE;
  payload["deviceId"] = DEVICE_ID;
  payload["firmwareVersion"] = FIRMWARE_VERSION;
  payload["state"] = currentState.powerOn ? "ON" : "OFF";
  payload["localIp"] = WiFi.localIP().toString();
  payload["wifiRssiDbm"] = WiFi.RSSI();
  payload["uptimeSeconds"] = millis() / 1000UL;
  payload["freeHeapBytes"] = ESP.getFreeHeap();
  payload["resetReason"] = resetReasonName(esp_reset_reason());
  payload["dhtOk"] = currentState.dhtOk;
  if (!isnan(currentState.lastRoomTemp)) payload["roomTemp"] = currentState.lastRoomTemp;
  if (!isnan(currentState.lastRoomHumidity)) payload["roomHumidity"] = currentState.lastRoomHumidity;
  if (currentState.lastValidSensorAt > 0) {
    payload["lastSensorAgeSeconds"] = (millis() - currentState.lastValidSensorAt) / 1000UL;
  }
}

void sendRegistration() {
  StaticJsonDocument<512> doc;
  doc["target"] = "SOCKET";
  doc["action"] = "REGISTER";
  JsonObject payload = doc.createNestedObject("payload");
  payload["deviceName"] = "IR LED strip controller";
  appendDiagnostics(payload);
  sendJson(doc);
}

void sendHeartbeat() {
  StaticJsonDocument<512> doc;
  doc["target"] = "SOCKET";
  doc["action"] = "HEARTBEAT";
  JsonObject payload = doc.createNestedObject("payload");
  appendDiagnostics(payload);
  sendJson(doc);
}

void sendACK(const String& command, bool accepted = true, const String& message = "") {
  StaticJsonDocument<320> ack;
  ack["target"] = "LED_STRIP";
  ack["action"] = "ACK";
  JsonObject payload = ack.createNestedObject("payload");
  payload["deviceId"] = DEVICE_ID;
  payload["command"] = command;
  payload["accepted"] = accepted;
  payload["state"] = currentState.powerOn ? "ON" : "OFF";
  payload["firmwareVersion"] = FIRMWARE_VERSION;
  if (message.length()) payload["message"] = message;
  sendJson(ack);
}

#if HAS_IR_LED_STRIP_CODES
bool sendRawCommand(const uint16_t* data, size_t length, const char* label) {
  if (data == nullptr || length == 0) return false;
  IrSender.sendRaw(data, length, 38);
  Serial.printf("Sent IR LED strip command: %s\n", label);
  return true;
}
#endif

bool sendConfiguredIrCode(const String& command) {
#if HAS_IR_LED_STRIP_CODES
  if (command == "POWER") return sendRawCommand(rawData_power, sizeof(rawData_power) / sizeof(rawData_power[0]), "POWER");
  if (command == "BRIGHTNESS_UP") return sendRawCommand(rawData_brightnessUp, sizeof(rawData_brightnessUp) / sizeof(rawData_brightnessUp[0]), "BRIGHTNESS_UP");
  if (command == "BRIGHTNESS_DOWN") return sendRawCommand(rawData_brightnessDown, sizeof(rawData_brightnessDown) / sizeof(rawData_brightnessDown[0]), "BRIGHTNESS_DOWN");
#else
  (void)command;
#endif
  return false;
}

void handleSet(JsonObject payload) {
  String command = payload["command"] | "";
  String requestedState = payload["state"] | "";

  if (command.length() == 0 && requestedState.length() > 0) {
    command = "POWER";
  }

  if (command.length() == 0) {
    sendACK("SET", false, "missing command");
    return;
  }

  const bool sent = sendConfiguredIrCode(command);
  if (!sent) {
    sendACK(command, false, "IR code not configured yet");
    return;
  }

  if (requestedState == "ON") currentState.powerOn = true;
  if (requestedState == "OFF") currentState.powerOn = false;
  if (command == "POWER" && requestedState.length() == 0) currentState.powerOn = !currentState.powerOn;
  currentState.lastCommand = command;
  saveStateToPrefs();
  sendACK(command, true);
}

void handleReset() {
  prefs.begin("ledstrip", false);
  prefs.clear();
  prefs.end();
  sendACK("RESET", true, "preferences cleared; restarting");
  delay(200);
  ESP.restart();
}

void onMessageCallback(WebsocketsMessage message) {
  Serial.print("Received: ");
  Serial.println(message.data());

  StaticJsonDocument<512> doc;
  DeserializationError error = deserializeJson(doc, message.data());
  if (error) {
    Serial.print("JSON error: ");
    Serial.println(error.f_str());
    return;
  }

  const String target = doc["target"] | "";
  const String action = doc["action"] | "";

  if (target != "LED_STRIP" && target != DEVICE_ID) return;

  if (action == "SET" || action == "UPDATE") {
    handleSet(doc["payload"].as<JsonObject>());
  } else if (action == "RESET") {
    handleReset();
  } else if (action == "STATUS") {
    sendHeartbeat();
  }
}

void connectWifiIfNeeded() {
  const uint32_t now = millis();
  if (WiFi.status() == WL_CONNECTED) {
    if (wifiDisconnectedSince != 0) {
      Serial.printf("WiFi connected: %s RSSI=%d\n", WiFi.localIP().toString().c_str(), WiFi.RSSI());
      wifiDisconnectedSince = 0;
      markNetworkSuccess();
    }
    return;
  }

  if (wifiDisconnectedSince == 0) wifiDisconnectedSince = now;
  if (now - wifiDisconnectedSince >= WIFI_FORCE_RECONNECT_MS) {
    Serial.println("Forcing WiFi reconnect.");
    WiFi.disconnect(true, false);
    delay(100);
    WiFi.mode(WIFI_STA);
    WiFi.setSleep(false);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
    lastWifiAttemptAt = now;
    wifiDisconnectedSince = now;
    return;
  }

  if (now - lastWifiAttemptAt >= WIFI_RETRY_INTERVAL_MS) {
    Serial.printf("Connecting to WiFi \"%s\"...\n", WIFI_SSID);
    WiFi.mode(WIFI_STA);
    WiFi.setSleep(false);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
    lastWifiAttemptAt = now;
  }
}

void connectWebSocketIfNeeded() {
  if (WiFi.status() != WL_CONNECTED) return;
  if (client.available()) return;

  const uint32_t now = millis();
  if (now - lastWsReconnectAt < WS_RECONNECT_INTERVAL_MS) return;
  lastWsReconnectAt = now;

  Serial.printf("Connecting to WebSocket %s:%u...\n", WS_HOST, WS_PORT);
  if (client.connect(WS_HOST, WS_PORT, "/")) {
    Serial.println("WebSocket connected.");
    markNetworkSuccess();
    sendRegistration();
  } else {
    Serial.println("WebSocket connection failed.");
    if (consecutiveWsFailures < 255) consecutiveWsFailures++;
    if (consecutiveWsFailures >= MAX_WS_FAILURES_BEFORE_RESTART) {
      Serial.println("Repeated WebSocket failures; restarting.");
      delay(200);
      ESP.restart();
    }
  }
}

void restartIfNetworkStuck() {
  if (lastNetworkSuccessAt == 0) return;
  if (millis() - lastNetworkSuccessAt > NETWORK_WATCHDOG_RESTART_MS) {
    Serial.println("Network watchdog expired; restarting.");
    delay(200);
    ESP.restart();
  }
}

void sendSensorDataIfDue() {
  const uint32_t now = millis();
  if (now - lastSensorReadAt < SENSOR_INTERVAL_MS) return;
  lastSensorReadAt = now;
  if (!wsReady()) return;

  float temp = dht.readTemperature();
  float hum = dht.readHumidity();
  if (isnan(temp) || isnan(hum)) {
    currentState.dhtOk = false;
    Serial.println("DHT read failed; not sending room sensor sample.");
    return;
  }

  currentState.lastRoomTemp = temp;
  currentState.lastRoomHumidity = hum;
  currentState.lastValidSensorAt = now;
  currentState.dhtOk = true;

  StaticJsonDocument<256> doc;
  doc["target"] = "SOCKET";
  doc["location"] = "room";
  doc["temp"] = temp;
  doc["hum"] = hum;
  doc["deviceId"] = DEVICE_ID;

  sendJson(doc);
  Serial.printf("Room sensor data sent: %.2f C, %.2f %%\n", temp, hum);
}

void sendHeartbeatIfDue() {
  const uint32_t now = millis();
  if (lastHeartbeatAt != 0 && now - lastHeartbeatAt < HEARTBEAT_INTERVAL_MS) return;
  lastHeartbeatAt = now;
  sendHeartbeat();
}

void setup() {
  Serial.begin(115200);
  delay(250);

  WiFi.persistent(false);
  WiFi.mode(WIFI_STA);
  WiFi.setSleep(false);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  lastWifiAttemptAt = millis();
  wifiDisconnectedSince = millis();
  lastNetworkSuccessAt = millis();

  IrSender.begin(IR_SEND_PIN);
  dht.begin();
  loadStateFromPrefs();

  client.onMessage(onMessageCallback);
  Serial.println("IR LED strip controller ready.");
}

void loop() {
  connectWifiIfNeeded();
  connectWebSocketIfNeeded();

  if (client.available()) {
    client.poll();
  }

  sendHeartbeatIfDue();
  sendSensorDataIfDue();
  restartIfNetworkStuck();
}

