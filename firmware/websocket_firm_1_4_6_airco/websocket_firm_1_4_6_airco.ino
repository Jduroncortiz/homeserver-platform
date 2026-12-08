/*
  HomeServer Airco controller firmware

  Version: websocket_firm_1_4_6_airco_esp8266_ir_board

  Board:
    ESP8266 / ESP-12F IR transmitter/receiver board
    AliExpress ESP_IR_TR_WIFI / ESP8266 IR transceiver board

  Known/reverse-engineered pinout:
    GPIO4  -> IR transmitter LED through NPN transistor
    GPIO14 -> IR receiver output

  Notes:
    - USB-C on this board is normally power-only.
    - Flash through FTDI/USB-TTL.
    - Put GPIO0/IO0 to GND while booting to enter flash mode.
*/

#include <ESP8266WiFi.h>
#include <ArduinoWebsockets.h>
#include <ArduinoJson.h>
#include <EEPROM.h>
#include <IRremoteESP8266.h>
#include <IRsend.h>

#include "airco_ir_codes.h"

#if __has_include("secrets.h")
#include "secrets.h"
#endif

using namespace websockets;

#ifndef AIRCO_WIFI_SSID
#define AIRCO_WIFI_SSID "CHANGE_ME"
#endif

#ifndef AIRCO_WIFI_PASSWORD
#define AIRCO_WIFI_PASSWORD "CHANGE_ME"
#endif

#ifndef HOME_SERVER_HOST
#define HOME_SERVER_HOST "192.0.2.10"
#endif

#ifndef HOME_SERVER_WS_PORT
#define HOME_SERVER_WS_PORT 8081
#endif

const char* WIFI_SSID = AIRCO_WIFI_SSID;
const char* WIFI_PASSWORD = AIRCO_WIFI_PASSWORD;

const char* WS_HOST = HOME_SERVER_HOST;
const uint16_t WS_PORT = HOME_SERVER_WS_PORT;

const char* DEVICE_ID = "airco-controller";
const char* DEVICE_TYPE = "AIRCO_CONTROLLER";
const char* FIRMWARE_VERSION = "websocket_firm_1_4_5_airco_esp8266_ir_board";

/*
  IMPORTANT:
  Use real ESP8266 GPIO numbers, not NodeMCU D-names.

  This specific board appears to use:
    GPIO4  -> IR TX
    GPIO14 -> IR RX
*/
constexpr uint8_t IR_SEND_PIN = 4;

/*
  This is not a real controllable LED pin.

  The "blink" is created by sending bytes through Serial.
  That makes the RX/TX activity LED on the FTDI adapter blink.
*/
constexpr bool ENABLE_SERIAL_ACTIVITY_BLINK = true;

constexpr uint32_t HEARTBEAT_INTERVAL_MS = 15000;
constexpr uint32_t WIFI_RETRY_INTERVAL_MS = 5000;
constexpr uint32_t WIFI_FORCE_RECONNECT_MS = 60000;
constexpr uint32_t WS_RECONNECT_INTERVAL_MS = 15000;
constexpr uint32_t NETWORK_WATCHDOG_RESTART_MS = 10UL * 60UL * 1000UL;
constexpr uint8_t MAX_WS_FAILURES_BEFORE_RESTART = 20;

WebsocketsClient client;

constexpr size_t EEPROM_SIZE = 128;
constexpr uint32_t PREF_MAGIC = 0xA1C01234;

IRsend irsend(IR_SEND_PIN);

struct StoredState {
  uint32_t magic;
  uint8_t powerOn;
  uint8_t setpoint;
  uint8_t sleep;
  char mode[16];
  char fan[16];
};

struct AircoState {
  bool powerOn = false;
  uint8_t setpoint = 20;
  String mode = "manual";
  String fan = "low";
  bool sleep = false;
};

AircoState currentState;

uint32_t lastHeartbeatAt = 0;
uint32_t lastWifiAttemptAt = 0;
uint32_t wifiDisconnectedSince = 0;
uint32_t lastWsReconnectAt = 0;
uint32_t lastNetworkSuccessAt = 0;
uint8_t consecutiveWsFailures = 0;

String resetReasonName() {
  return ESP.getResetReason();
}

constexpr uint8_t BOARD_LED_PIN = 2;
constexpr bool BOARD_LED_ACTIVE_LOW = true;

void boardLedWrite(bool on) {
  digitalWrite(
    BOARD_LED_PIN,
    BOARD_LED_ACTIVE_LOW ? (on ? LOW : HIGH) : (on ? HIGH : LOW)
  );
}

void blinkBoardLed(uint8_t times, uint16_t onMs = 90, uint16_t offMs = 140) {
  for (uint8_t i = 0; i < times; i++) {
    boardLedWrite(true);
    delay(onMs);
    yield();

    boardLedWrite(false);
    delay(offMs);
    yield();
  }
}

void markNetworkSuccess() {
  lastNetworkSuccessAt = millis();
  consecutiveWsFailures = 0;
}

void saveStateToPrefs() {
  StoredState s{};

  s.magic = PREF_MAGIC;
  s.powerOn = currentState.powerOn ? 1 : 0;
  s.setpoint = currentState.setpoint;
  s.sleep = currentState.sleep ? 1 : 0;

  currentState.mode.toCharArray(s.mode, sizeof(s.mode));
  currentState.fan.toCharArray(s.fan, sizeof(s.fan));

  EEPROM.begin(EEPROM_SIZE);
  EEPROM.put(0, s);
  EEPROM.commit();
  EEPROM.end();
}

void loadStateFromPrefs() {
  StoredState s{};

  EEPROM.begin(EEPROM_SIZE);
  EEPROM.get(0, s);
  EEPROM.end();

  if (s.magic != PREF_MAGIC) {
    currentState.powerOn = false;
    currentState.setpoint = 20;
    currentState.mode = "manual";
    currentState.fan = "low";
    currentState.sleep = false;
    return;
  }

  currentState.powerOn = s.powerOn != 0;
  currentState.setpoint = constrain((int)s.setpoint, 16, 30);
  currentState.mode = String(s.mode[0] ? s.mode : "manual");
  currentState.fan = String(s.fan[0] ? s.fan : "low");
  currentState.sleep = s.sleep != 0;
}

void clearStatePrefs() {
  EEPROM.begin(EEPROM_SIZE);

  for (size_t i = 0; i < EEPROM_SIZE; i++) {
    EEPROM.write(i, 0xFF);
  }

  EEPROM.commit();
  EEPROM.end();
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

void sendRegistration() {
  StaticJsonDocument<384> doc;

  doc["target"] = "SOCKET";
  doc["action"] = "REGISTER";

  JsonObject payload = doc.createNestedObject("payload");
  payload["deviceType"] = DEVICE_TYPE;
  payload["deviceId"] = DEVICE_ID;
  payload["deviceName"] = "Airco controller";
  payload["firmwareVersion"] = FIRMWARE_VERSION;
  payload["state"] = currentState.powerOn ? "ON" : "OFF";
  payload["localIp"] = WiFi.localIP().toString();
  payload["wifiRssiDbm"] = WiFi.RSSI();
  payload["uptimeSeconds"] = millis() / 1000UL;
  payload["freeHeapBytes"] = ESP.getFreeHeap();
  payload["resetReason"] = resetReasonName();

  sendJson(doc);
}

void sendHeartbeat() {
  StaticJsonDocument<384> doc;

  doc["target"] = "SOCKET";
  doc["action"] = "HEARTBEAT";

  JsonObject payload = doc.createNestedObject("payload");
  payload["deviceType"] = DEVICE_TYPE;
  payload["deviceId"] = DEVICE_ID;
  payload["firmwareVersion"] = FIRMWARE_VERSION;
  payload["state"] = currentState.powerOn ? "ON" : "OFF";
  payload["setpoint"] = currentState.setpoint;
  payload["fan"] = currentState.fan;
  payload["sleep"] = currentState.sleep;
  payload["mode"] = currentState.mode;
  payload["localIp"] = WiFi.localIP().toString();
  payload["wifiRssiDbm"] = WiFi.RSSI();
  payload["uptimeSeconds"] = millis() / 1000UL;
  payload["freeHeapBytes"] = ESP.getFreeHeap();
  payload["resetReason"] = resetReasonName();

  sendJson(doc);
}

void sendACK(const String& action, bool accepted = true, const String& message = "") {
  StaticJsonDocument<256> ack;

  ack["target"] = "AIRCO";
  ack["action"] = "ACK";
  ack["type"] = action;
  ack["accepted"] = accepted;
  ack["state"] = currentState.powerOn ? "ON" : "OFF";
  ack["setpoint"] = currentState.setpoint;
  ack["fan"] = currentState.fan;
  ack["sleep"] = currentState.sleep;
  ack["mode"] = currentState.mode;

  if (message.length()) {
    ack["message"] = message;
  }

  sendJson(ack);
}

void sendStateToServer() {
  StaticJsonDocument<256> doc;

  doc["target"] = "SOCKET";
  doc["action"] = "CHECK";
  doc["location"] = "room";

  JsonObject payload = doc.createNestedObject("payload");
  payload["state"] = currentState.powerOn ? "ON" : "OFF";
  payload["setpoint"] = currentState.setpoint;
  payload["mode"] = currentState.mode;
  payload["fan"] = currentState.fan;
  payload["sleep"] = currentState.sleep;

  sendJson(doc);
}

void sendIRCommand(const uint16_t* data, size_t length, const char* label) {
  irsend.sendRaw(data, length, 38);

  /*
    One serial activity blink every time an IR command is sent.
    This should blink the FTDI RX activity LED.
  */
  blinkBoardLed(1);

  Serial.print("Sent IR: ");
  Serial.println(label);
}

void handleSet(JsonObject payload) {
  bool stateChanged = false;
  bool accepted = true;
  String note;

  if (payload.containsKey("state")) {
    const bool newPower = String(payload["state"] | "OFF") == "ON";

    if (newPower != currentState.powerOn) {
      sendIRCommand(rawData_power, 70, "ON/OFF");
      currentState.powerOn = newPower;
      stateChanged = true;
    }
  }

  if (payload.containsKey("setpoint")) {
    int newSetpoint = constrain((int)payload["setpoint"], 16, 30);
    int diff = newSetpoint - currentState.setpoint;

    if (diff != 0) {
      Serial.printf(
        "Adjusting setpoint from %d to %d\n",
        currentState.setpoint,
        newSetpoint
      );

      for (int i = 0; i < abs(diff); i++) {
        sendIRCommand(
          diff > 0 ? rawData_tempUp : rawData_tempDown,
          70,
          diff > 0 ? "TEMP_UP" : "TEMP_DOWN"
        );

        delay(150);
        yield();
      }

      currentState.setpoint = newSetpoint;
      stateChanged = true;
    }
  }

  if (payload.containsKey("fan")) {
    String newFan = payload["fan"].as<String>();

    if (newFan != currentState.fan) {
      sendIRCommand(rawData_fan, 70, "FAN");
      currentState.fan = newFan;
      stateChanged = true;
    }
  }

  if (payload.containsKey("sleep")) {
    bool newSleep = payload["sleep"];

    if (newSleep != currentState.sleep) {
      sendIRCommand(rawData_sleep, 70, "SLEEP");
      currentState.sleep = newSleep;
      stateChanged = true;
    }
  }

  if (payload.containsKey("mode")) {
    /*
      The current homeserver uses this as controller mode: manual/auto.
      It is not necessarily the AC unit's cooling/dry/fan IR mode.

      We persist and ACK it, but we do not send the IR MODE command here
      until the web UI stores real AC operating modes.
    */
    currentState.mode = String(payload["mode"] | currentState.mode.c_str());
    stateChanged = true;
    note = "controller mode persisted; no IR mode command sent";
  }

  if (stateChanged) {
    saveStateToPrefs();
  }

  sendACK("SET", accepted, note);
}

void handleUpdate(JsonObject payload) {
  if (payload.containsKey("state")) {
    currentState.powerOn = String(payload["state"] | "OFF") == "ON";
  }

  if (payload.containsKey("setpoint")) {
    currentState.setpoint = constrain((int)payload["setpoint"], 16, 30);
  }

  if (payload.containsKey("fan")) {
    currentState.fan = String(payload["fan"] | currentState.fan.c_str());
  }

  if (payload.containsKey("sleep")) {
    currentState.sleep = payload["sleep"];
  }

  if (payload.containsKey("mode")) {
    currentState.mode = String(payload["mode"] | currentState.mode.c_str());
  }

  saveStateToPrefs();
  sendACK("UPDATE");
}

void handleReset() {
  clearStatePrefs();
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

  if (target != "AIRCO") {
    return;
  }

  if (action == "SET") {
    handleSet(doc["payload"].as<JsonObject>());
  } else if (action == "UPDATE") {
    handleUpdate(doc["payload"].as<JsonObject>());
  } else if (action == "RESET") {
    handleReset();
  }
}

void connectWifiIfNeeded() {
  const uint32_t now = millis();

  if (WiFi.status() == WL_CONNECTED) {
    if (wifiDisconnectedSince != 0) {
      Serial.printf(
        "WiFi connected: %s RSSI=%d\n",
        WiFi.localIP().toString().c_str(),
        WiFi.RSSI()
      );

      wifiDisconnectedSince = 0;
      markNetworkSuccess();
    }

    return;
  }

  if (wifiDisconnectedSince == 0) {
    wifiDisconnectedSince = now;
  }

  if (now - wifiDisconnectedSince >= WIFI_FORCE_RECONNECT_MS) {
    Serial.println("Forcing WiFi reconnect.");

    WiFi.disconnect();
    delay(100);
    WiFi.mode(WIFI_STA);
    WiFi.setSleepMode(WIFI_NONE_SLEEP);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

    lastWifiAttemptAt = now;
    wifiDisconnectedSince = now;
    return;
  }

  if (now - lastWifiAttemptAt >= WIFI_RETRY_INTERVAL_MS) {
    Serial.printf("Connecting to WiFi \"%s\"...\n", WIFI_SSID);

    WiFi.mode(WIFI_STA);
    WiFi.setSleepMode(WIFI_NONE_SLEEP);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

    lastWifiAttemptAt = now;
  }
}

void connectWebSocketIfNeeded() {
  if (WiFi.status() != WL_CONNECTED) {
    return;
  }

  if (client.available()) {
    return;
  }

  const uint32_t now = millis();

  if (now - lastWsReconnectAt < WS_RECONNECT_INTERVAL_MS) {
    return;
  }

  lastWsReconnectAt = now;

  Serial.printf("Connecting to WebSocket %s:%u...\n", WS_HOST, WS_PORT);

  if (client.connect(WS_HOST, WS_PORT, "/")) {
    Serial.println("WebSocket connected.");

    markNetworkSuccess();

    /*
      Two serial activity blinks when the device connects successfully
      to the homeserver WebSocket.
    */
    blinkBoardLed(2);

    sendRegistration();
    sendStateToServer();
  } else {
    Serial.println("WebSocket connection failed.");

    if (consecutiveWsFailures < 255) {
      consecutiveWsFailures++;
    }

    if (consecutiveWsFailures >= MAX_WS_FAILURES_BEFORE_RESTART) {
      Serial.println("Repeated WebSocket failures; restarting.");
      delay(200);
      ESP.restart();
    }
  }
}

void restartIfNetworkStuck() {
  if (lastNetworkSuccessAt == 0) {
    return;
  }

  if (millis() - lastNetworkSuccessAt > NETWORK_WATCHDOG_RESTART_MS) {
    Serial.println("Network watchdog expired; restarting.");
    delay(200);
    ESP.restart();
  }
}

void sendHeartbeatIfDue() {
  const uint32_t now = millis();

  if (lastHeartbeatAt != 0 && now - lastHeartbeatAt < HEARTBEAT_INTERVAL_MS) {
    return;
  }

  lastHeartbeatAt = now;
  sendHeartbeat();
}

void setup() {
  Serial.begin(115200);
  delay(250);

  pinMode(BOARD_LED_PIN, OUTPUT);
  boardLedWrite(false);

  // Prueba visual al arrancar: si esto parpadea, el LED está bien configurado.
  blinkBoardLed(3, 100, 100);

  Serial.println();
  Serial.println("Booting Airco controller ESP8266 firmware...");
  Serial.print("Reset reason: ");
  Serial.println(resetReasonName());

  WiFi.persistent(false);
  WiFi.mode(WIFI_STA);
  WiFi.setSleepMode(WIFI_NONE_SLEEP);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

  lastWifiAttemptAt = millis();
  wifiDisconnectedSince = millis();
  lastNetworkSuccessAt = millis();

  irsend.begin();

  loadStateFromPrefs();

  client.onMessage(onMessageCallback);

  Serial.println("Airco controller ready.");
}

void loop() {
  connectWifiIfNeeded();
  connectWebSocketIfNeeded();

  if (client.available()) {
    client.poll();
  }

  sendHeartbeatIfDue();
  restartIfNetworkStuck();
}