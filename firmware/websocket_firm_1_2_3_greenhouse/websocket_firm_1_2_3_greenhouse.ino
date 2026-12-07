#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoWebsockets.h>
#include <ArduinoJson.h>
#include <DHT.h>
#include <time.h>
#include <stdlib.h>
#include <string.h>
#include <esp_arduino_version.h>
#include <esp_system.h>

#if __has_include("secrets.h")
#include "secrets.h"
#endif

using namespace websockets;

/*
  HomeServer greenhouse controller

  Hardware map
  ------------
  D12 / GPIO12 : LED auxiliary power rail / relay
  D26 / GPIO26 : PWM output for crop 1 LED
  D25 / GPIO25 : PWM output for crop 2 LED
  D4  / GPIO4  : DHT22 sensor set 1
  D5  / GPIO5  : DHT22 sensor set 2
  D34 / GPIO34 : capacitive soil moisture sensor set 1
  D35 / GPIO35 : capacitive soil moisture sensor set 2

  Raspberry Pi WebSocket protocol
  -------------------------------
  The ESP32 connects outward to the Raspberry Pi WebSocket server and
  registers itself as the GREENHOUSE_CONTROLLER device type.

  Manual LED control:
    {"target":"GREENHOUSE","action":"SET","payload":{"state":"on","pwm":255,"led":1}}
    {"target":"GREENHOUSE","action":"SET","payload":{"state":"off","pwm":0,"led":2}}

  Sampling interval update, expressed in seconds:
    {"target":"GREENHOUSE","action":"SET_SAMPLING","payload":{"sampling":30}}

  Sensor upload endpoint expected by this sketch:
    POST JSON to /gh/php/ingest-reading.php
*/

// ---------- User configuration ----------
#ifndef GREENHOUSE_WIFI_SSID
#define GREENHOUSE_WIFI_SSID "CHANGE_ME"
#endif

#ifndef GREENHOUSE_WIFI_PASSWORD
#define GREENHOUSE_WIFI_PASSWORD "CHANGE_ME"
#endif

#ifndef HOME_SERVER_HOST
#define HOME_SERVER_HOST "192.0.2.10"
#endif

#ifndef HOME_SERVER_HTTP_PORT
#define HOME_SERVER_HTTP_PORT 8080
#endif

#ifndef HOME_SERVER_WS_PORT
#define HOME_SERVER_WS_PORT 8081
#endif

#ifndef GREENHOUSE_INGEST_TOKEN
#define GREENHOUSE_INGEST_TOKEN ""
#endif

const char* WIFI_SSID = GREENHOUSE_WIFI_SSID;
const char* WIFI_PASSWORD = GREENHOUSE_WIFI_PASSWORD;
const char* HOME_SERVER_HOSTNAME = HOME_SERVER_HOST;
const uint16_t HOME_SERVER_HTTP_PORT_NUMBER = HOME_SERVER_HTTP_PORT;
const uint16_t HOME_SERVER_WS_PORT_NUMBER = HOME_SERVER_WS_PORT;
const char* INGEST_TOKEN = GREENHOUSE_INGEST_TOKEN;
const char* FIRMWARE_VERSION = "greenhouse-1.2.3";
const char* LOCAL_TIMEZONE = "CET-1CEST,M3.5.0/2,M10.5.0/3";

// Set to false if your LED power relay/module is active-low.
const bool LED_POWER_ACTIVE_HIGH = true;

// ---------- Pins ----------
const uint8_t LED_POWER_PIN = 12;
const uint8_t LED_1_PIN = 26;
const uint8_t LED_2_PIN = 25;
const uint8_t DHT_1_PIN = 4;
const uint8_t DHT_2_PIN = 5;
const uint8_t SOIL_1_PIN = 34;
const uint8_t SOIL_2_PIN = 35;

// ---------- Hardware settings ----------
const uint8_t DHT_TYPE = DHT22;
const uint32_t PWM_FREQUENCY_HZ = 5000;
const uint8_t PWM_RESOLUTION_BITS = 8;
const uint8_t LED_1_CHANNEL = 0;
const uint8_t LED_2_CHANNEL = 1;

// ---------- Timing ----------
const uint32_t LED_POWER_LEAD_TIME_MS = 1000;
const uint32_t FADE_STEP_INTERVAL_MS = 20;
const uint8_t FADE_STEP = 4;
const uint32_t DEFAULT_SAMPLE_INTERVAL_SECONDS = 30;
const uint32_t MIN_SAMPLE_INTERVAL_SECONDS = 2;
const uint32_t WIFI_RETRY_INTERVAL_MS = 5000;
const uint32_t WIFI_FORCE_RECONNECT_MS = 60000;
const uint32_t WEBSOCKET_RECONNECT_INTERVAL_MS = 15000;
const uint32_t WEBSOCKET_FORCE_REFRESH_MS = 180000;
const uint32_t HEARTBEAT_INTERVAL_MS = 15000;
const uint32_t CONFIG_REFRESH_INTERVAL_MS = 60000;
const uint32_t HTTP_TIMEOUT_MS = 5000;
const uint32_t NETWORK_WATCHDOG_RESTART_MS = 10UL * 60UL * 1000UL;
const uint8_t MAX_CONSECUTIVE_HTTP_FAILURES = 12;

// ---------- Services ----------
WebsocketsClient webSocket;
DHT dht1(DHT_1_PIN, DHT_TYPE);
DHT dht2(DHT_2_PIN, DHT_TYPE);

// ---------- Runtime state ----------
uint8_t currentPwm[2] = {0, 0};
uint8_t targetPwm[2] = {0, 0};
bool ledPowerEnabled = false;
uint32_t ledPowerEnabledAt = 0;
uint32_t lastFadeStepAt = 0;
uint32_t sampleIntervalSeconds = DEFAULT_SAMPLE_INTERVAL_SECONDS;
uint32_t lastSampleAt = 0;
uint32_t lastWifiAttemptAt = 0;
uint32_t lastWebSocketReconnectAt = 0;
uint32_t lastHeartbeatAt = 0;
uint32_t lastConfigRefreshAt = 0;
uint32_t wifiDisconnectedSince = 0;
uint32_t lastNetworkSuccessAt = 0;
uint32_t lastWebSocketConnectedAt = 0;
uint32_t lastWebSocketRefreshAt = 0;
uint8_t consecutiveHttpFailures = 0;
uint8_t consecutiveWebSocketFailures = 0;
bool scheduleMode[2] = {false, false};

String homeServerBaseUrl() {
  return String("http://") + HOME_SERVER_HOSTNAME + ":" + String(HOME_SERVER_HTTP_PORT_NUMBER);
}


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
  consecutiveHttpFailures = 0;
}

void markHttpFailure() {
  if (consecutiveHttpFailures < 255) {
    consecutiveHttpFailures++;
  }
}

void forceWifiReconnect(const char* reason) {
  Serial.printf("Forcing WiFi reconnect: %s\n", reason);
  WiFi.disconnect(true, false);
  delay(100);
  WiFi.mode(WIFI_STA);
  WiFi.setSleep(false);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  lastWifiAttemptAt = millis();
  wifiDisconnectedSince = millis();
}

void restartIfNetworkStuck() {
  const uint32_t now = millis();
  if (lastNetworkSuccessAt == 0) {
    return;
  }

  if (now - lastNetworkSuccessAt > NETWORK_WATCHDOG_RESTART_MS) {
    Serial.println("Network watchdog expired; restarting ESP32.");
    delay(250);
    ESP.restart();
  }

  if (consecutiveHttpFailures >= MAX_CONSECUTIVE_HTTP_FAILURES) {
    Serial.println("Too many consecutive HTTP failures; restarting ESP32.");
    delay(250);
    ESP.restart();
  }
}

void setLedPower(bool enabled) {
  ledPowerEnabled = enabled;
  digitalWrite(
    LED_POWER_PIN,
    enabled == LED_POWER_ACTIVE_HIGH ? HIGH : LOW
  );

  if (enabled) {
    ledPowerEnabledAt = millis();
  }
}

void writeLedPwm(uint8_t ledIndex, uint8_t value) {
#if ESP_ARDUINO_VERSION_MAJOR >= 3
  const uint8_t pin = ledIndex == 0 ? LED_1_PIN : LED_2_PIN;
  ledcWrite(pin, value);
#else
  const uint8_t channel = ledIndex == 0 ? LED_1_CHANNEL : LED_2_CHANNEL;
  ledcWrite(channel, value);
#endif
}

void applyAllPwmOutputs() {
  writeLedPwm(0, currentPwm[0]);
  writeLedPwm(1, currentPwm[1]);
}

bool anyLedRequested() {
  return targetPwm[0] > 0 || targetPwm[1] > 0;
}

bool anyLedStillLit() {
  return currentPwm[0] > 0 || currentPwm[1] > 0;
}

uint8_t nextFadeValue(uint8_t current, uint8_t target) {
  if (current < target) {
    const uint16_t next = current + FADE_STEP;
    return next > target ? target : (uint8_t) next;
  }

  if (current > target) {
    return current > FADE_STEP && current - FADE_STEP > target
      ? current - FADE_STEP
      : target;
  }

  return current;
}

void updateLedPowerAndFades() {
  const uint32_t now = millis();

  if (anyLedRequested() && !ledPowerEnabled) {
    setLedPower(true);
  }

  if (ledPowerEnabled && anyLedRequested()) {
    const bool railReady = now - ledPowerEnabledAt >= LED_POWER_LEAD_TIME_MS;
    if (!railReady) {
      return;
    }
  }

  if (now - lastFadeStepAt < FADE_STEP_INTERVAL_MS) {
    return;
  }
  lastFadeStepAt = now;

  currentPwm[0] = nextFadeValue(currentPwm[0], targetPwm[0]);
  currentPwm[1] = nextFadeValue(currentPwm[1], targetPwm[1]);
  applyAllPwmOutputs();

  if (!anyLedRequested() && !anyLedStillLit() && ledPowerEnabled) {
    setLedPower(false);
  }
}

void setLedTarget(uint8_t ledNumber, const char* state, int requestedPwm) {
  if (ledNumber < 1 || ledNumber > 2) {
    return;
  }

  const uint8_t index = ledNumber - 1;
  const bool requestedOn = strcmp(state, "on") == 0;
  const int boundedPwm = constrain(requestedPwm, 0, 255);
  targetPwm[index] = requestedOn ? boundedPwm : 0;
}

void connectWifiIfNeeded() {
  const uint32_t now = millis();

  if (WiFi.status() == WL_CONNECTED) {
    if (wifiDisconnectedSince != 0) {
      Serial.printf("WiFi connected: IP=%s RSSI=%d dBm\n", WiFi.localIP().toString().c_str(), WiFi.RSSI());
      wifiDisconnectedSince = 0;
      markNetworkSuccess();
    }
    return;
  }

  if (wifiDisconnectedSince == 0) {
    wifiDisconnectedSince = now;
  }

  if (now - wifiDisconnectedSince >= WIFI_FORCE_RECONNECT_MS) {
    forceWifiReconnect("disconnected too long");
    return;
  }

  if (now - lastWifiAttemptAt < WIFI_RETRY_INTERVAL_MS) {
    return;
  }
  lastWifiAttemptAt = now;

  Serial.printf("Connecting to WiFi network \"%s\"...\n", WIFI_SSID);
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
}

bool readDhtValues(float& temp1, float& hum1, float& temp2, float& hum2) {
  hum1 = dht1.readHumidity();
  temp1 = dht1.readTemperature();
  hum2 = dht2.readHumidity();
  temp2 = dht2.readTemperature();

  return !isnan(temp1) || !isnan(hum1) || !isnan(temp2) || !isnan(hum2);
}

uint16_t readSoilSensor(uint8_t pin) {
  return analogRead(pin);
}

void addGreenhouseTokenHeader(HTTPClient& http) {
  if (strlen(INGEST_TOKEN) > 0) {
    http.addHeader("X-Greenhouse-Token", INGEST_TOKEN);
  }
}

void postHeartbeat() {
  if (WiFi.status() != WL_CONNECTED) {
    return;
  }

  StaticJsonDocument<512> payload;
  payload["firmwareVersion"] = FIRMWARE_VERSION;
  payload["uptimeSeconds"] = millis() / 1000UL;
  payload["freeHeapBytes"] = ESP.getFreeHeap();
  payload["wifiRssiDbm"] = WiFi.RSSI();
  payload["localIp"] = WiFi.localIP().toString();
  payload["consecutiveHttpFailures"] = consecutiveHttpFailures;
  payload["consecutiveWebSocketFailures"] = consecutiveWebSocketFailures;
  payload["resetReason"] = resetReasonName(esp_reset_reason());
  payload["ledPowerEnabled"] = ledPowerEnabled;
  payload["led1CurrentPwm"] = currentPwm[0];
  payload["led1TargetPwm"] = targetPwm[0];
  payload["led2CurrentPwm"] = currentPwm[1];
  payload["led2TargetPwm"] = targetPwm[1];

  time_t nowUtc = time(nullptr);
  struct tm localInfo;
  struct tm utcInfo;
  const bool timeSynchronized =
    nowUtc > 1700000000 &&
    localtime_r(&nowUtc, &localInfo) != nullptr &&
    gmtime_r(&nowUtc, &utcInfo) != nullptr;

  if (timeSynchronized) {
    char localBuffer[20];
    char utcBuffer[20];
    strftime(localBuffer, sizeof(localBuffer), "%Y-%m-%d %H:%M:%S", &localInfo);
    strftime(utcBuffer, sizeof(utcBuffer), "%Y-%m-%d %H:%M:%S", &utcInfo);
    payload["localTime"] = localBuffer;
    payload["utcTime"] = utcBuffer;
    payload["utcOffsetMinutes"] = (int) difftime(mktime(&localInfo), mktime(&utcInfo)) / 60;
  }
  payload["timeSynchronized"] = timeSynchronized;

  String body;
  serializeJson(payload, body);

  HTTPClient http;
  http.setTimeout(HTTP_TIMEOUT_MS);
  http.begin(homeServerBaseUrl() + "/gh/php/controller-heartbeat.php");
  http.addHeader("Content-Type", "application/json");
  addGreenhouseTokenHeader(http);

  const int httpCode = http.POST(body);
  if (httpCode > 0 && httpCode < 300) {
    Serial.printf("Heartbeat HTTP %d\n", httpCode);
    markNetworkSuccess();
  } else if (httpCode > 0) {
    Serial.printf("Heartbeat HTTP error %d\n", httpCode);
    markHttpFailure();
  } else {
    Serial.printf("Heartbeat failed: %s\n", http.errorToString(httpCode).c_str());
    markHttpFailure();
  }
  http.end();
}

void postSensorReading() {
  if (WiFi.status() != WL_CONNECTED) {
    return;
  }

  float temp1 = NAN;
  float hum1 = NAN;
  float temp2 = NAN;
  float hum2 = NAN;
  const uint16_t soil1 = readSoilSensor(SOIL_1_PIN);
  const uint16_t soil2 = readSoilSensor(SOIL_2_PIN);
  const bool hasDhtValues = readDhtValues(temp1, hum1, temp2, hum2);

  StaticJsonDocument<256> payload;
  if (hasDhtValues) {
    if (!isnan(temp1)) payload["dht1_temp"] = temp1;
    if (!isnan(hum1)) payload["dht1_humidity"] = hum1;
    if (!isnan(temp2)) payload["dht2_temp"] = temp2;
    if (!isnan(hum2)) payload["dht2_humidity"] = hum2;
  } else {
    Serial.println("DHT read failed; uploading soil readings only.");
  }
  payload["analog1"] = soil1;
  payload["analog2"] = soil2;

  String body;
  serializeJson(payload, body);

  HTTPClient http;
  http.setTimeout(HTTP_TIMEOUT_MS);
  http.begin(homeServerBaseUrl() + "/gh/php/ingest-reading.php");
  http.addHeader("Content-Type", "application/json");
  addGreenhouseTokenHeader(http);

  const int httpCode = http.POST(body);
  if (httpCode > 0 && httpCode < 300) {
    Serial.printf("Sensor upload HTTP %d\n", httpCode);
    markNetworkSuccess();
  } else if (httpCode > 0) {
    Serial.printf("Sensor upload HTTP error %d\n", httpCode);
    markHttpFailure();
  } else {
    Serial.printf("Sensor upload failed: %s\n", http.errorToString(httpCode).c_str());
    markHttpFailure();
  }
  http.end();
}

bool httpGetJson(const String& url, JsonDocument& doc) {
  if (WiFi.status() != WL_CONNECTED) {
    return false;
  }

  HTTPClient http;
  http.setTimeout(HTTP_TIMEOUT_MS);
  http.begin(url);
  const int code = http.GET();
  if (code <= 0 || code >= 300) {
    markHttpFailure();
    http.end();
    return false;
  }

  const DeserializationError error = deserializeJson(doc, http.getString());
  http.end();
  if (!error) {
    markNetworkSuccess();
  }
  return !error;
}

void refreshLedModes() {
  StaticJsonDocument<192> doc;
  if (!httpGetJson(homeServerBaseUrl() + "/gh/php/get-led-mode.php", doc)) {
    return;
  }

  const bool nextMode0 = String(doc["led1_mode"] | "Manual").equalsIgnoreCase("Schedule");
  const bool nextMode1 = String(doc["led2_mode"] | "Manual").equalsIgnoreCase("Schedule");

  scheduleMode[0] = nextMode0;
  scheduleMode[1] = nextMode1;
}

void refreshControllerConfig() {
  refreshLedModes();
}

void sendRegistration() {
  StaticJsonDocument<384> doc;
  doc["target"] = "SOCKET";
  doc["action"] = "REGISTER";
  JsonObject payload = doc.createNestedObject("payload");
  payload["deviceType"] = "GREENHOUSE_CONTROLLER";
  payload["deviceId"] = "greenhouse-controller";
  payload["firmwareVersion"] = FIRMWARE_VERSION;
  payload["uptimeSeconds"] = millis() / 1000UL;
  payload["freeHeapBytes"] = ESP.getFreeHeap();
  payload["wifiRssiDbm"] = WiFi.RSSI();
  payload["localIp"] = WiFi.localIP().toString();
  payload["consecutiveHttpFailures"] = consecutiveHttpFailures;
  payload["consecutiveWebSocketFailures"] = consecutiveWebSocketFailures;
  payload["resetReason"] = resetReasonName(esp_reset_reason());

  String output;
  serializeJson(doc, output);
  webSocket.send(output);
  Serial.println("Registered as Greenhouse controller: " + output);
}

void sendGreenhouseStatus(const char* reason) {
  if (!webSocket.available()) {
    return;
  }

  StaticJsonDocument<384> doc;
  doc["target"] = "GREENHOUSE";
  doc["action"] = "STATUS";
  JsonObject payload = doc.createNestedObject("payload");
  payload["reason"] = reason;
  payload["firmwareVersion"] = FIRMWARE_VERSION;
  payload["ledPowerEnabled"] = ledPowerEnabled;
  payload["led1CurrentPwm"] = currentPwm[0];
  payload["led1TargetPwm"] = targetPwm[0];
  payload["led2CurrentPwm"] = currentPwm[1];
  payload["led2TargetPwm"] = targetPwm[1];
  payload["fadeActive"] = currentPwm[0] != targetPwm[0] || currentPwm[1] != targetPwm[1];
  payload["sampling"] = sampleIntervalSeconds;
  payload["wifiRssiDbm"] = WiFi.RSSI();
  payload["freeHeapBytes"] = ESP.getFreeHeap();

  String output;
  serializeJson(doc, output);
  webSocket.send(output);
}

void sendGreenhouseAck(const char* command, bool accepted, const char* message = "") {
  if (!webSocket.available()) {
    return;
  }

  StaticJsonDocument<384> doc;
  doc["target"] = "GREENHOUSE";
  doc["action"] = "ACK";
  JsonObject payload = doc.createNestedObject("payload");
  payload["command"] = command;
  payload["accepted"] = accepted;
  if (strlen(message) > 0) payload["message"] = message;
  payload["ledPowerEnabled"] = ledPowerEnabled;
  payload["led1CurrentPwm"] = currentPwm[0];
  payload["led1TargetPwm"] = targetPwm[0];
  payload["led2CurrentPwm"] = currentPwm[1];
  payload["led2TargetPwm"] = targetPwm[1];

  String output;
  serializeJson(doc, output);
  webSocket.send(output);
}

void connectWebSocketIfNeeded() {
  if (WiFi.status() != WL_CONNECTED) {
    return;
  }

  const uint32_t now = millis();
  if (webSocket.available()) {
    if (lastWebSocketRefreshAt == 0) {
      lastWebSocketRefreshAt = now;
    }
    if (now - lastWebSocketRefreshAt >= WEBSOCKET_FORCE_REFRESH_MS) {
      Serial.println("Refreshing long-lived WebSocket connection.");
      webSocket.close();
      lastWebSocketRefreshAt = now;
    } else {
      return;
    }
  }

  if (now - lastWebSocketReconnectAt < WEBSOCKET_RECONNECT_INTERVAL_MS) {
    return;
  }
  lastWebSocketReconnectAt = now;

  Serial.printf("Connecting to Raspberry Pi WebSocket %s:%u...\n", HOME_SERVER_HOSTNAME, HOME_SERVER_WS_PORT_NUMBER);
  if (webSocket.connect(HOME_SERVER_HOSTNAME, HOME_SERVER_WS_PORT_NUMBER, "/")) {
    Serial.println("WebSocket connected.");
    lastWebSocketConnectedAt = now;
    lastWebSocketRefreshAt = now;
    consecutiveWebSocketFailures = 0;
    markNetworkSuccess();
    sendRegistration();
  } else {
    Serial.println("WebSocket connection failed.");
    if (consecutiveWebSocketFailures < 255) {
      consecutiveWebSocketFailures++;
    }
  }
}

void handleJsonMessage(const String& message) {
  StaticJsonDocument<384> doc;
  const DeserializationError error = deserializeJson(doc, message);
  if (error) {
    Serial.printf("Ignoring invalid JSON: %s\n", error.c_str());
    return;
  }

  const String target = doc["target"] | "";
  const String action = doc["action"] | "";
  if (target != "GREENHOUSE") {
    return;
  }

  JsonObject payload = doc["payload"].as<JsonObject>();
  if (action == "SET_SAMPLING") {
    const uint32_t requestedSeconds = payload["sampling"] | DEFAULT_SAMPLE_INTERVAL_SECONDS;
    sampleIntervalSeconds = max(requestedSeconds, MIN_SAMPLE_INTERVAL_SECONDS);
    Serial.printf("Sampling interval set to %lu seconds\n", sampleIntervalSeconds);
    sendGreenhouseAck("SET_SAMPLING", true);
    return;
  }

  if (action == "REFRESH_CONFIG") {
    refreshControllerConfig();
    Serial.println("Greenhouse controller config refreshed from server.");
    sendGreenhouseAck("REFRESH_CONFIG", true);
    return;
  }

  if (action == "SET") {
    const uint8_t led = payload["led"] | 0;
    const char* state = payload["state"] | "off";
    const int pwm = payload["pwm"] | 0;
    const String source = payload["source"] | "";
    const bool serverScheduledCommand = source == "schedule";
    if (led >= 1 && led <= 2 && scheduleMode[led - 1] && !serverScheduledCommand) {
      Serial.printf("Ignoring manual LED %u command while schedule mode is active\n", led);
      sendGreenhouseAck("SET", false, "manual command ignored while schedule mode is active");
      return;
    }
    setLedTarget(led, state, pwm);
    Serial.printf("LED %u target -> state=%s pwm=%d\n", led, state, pwm);
    sendGreenhouseAck("SET", true);
  }
}

void onWebSocketMessage(WebsocketsMessage message) {
  Serial.print("Received: ");
  Serial.println(message.data());
  handleJsonMessage(message.data());
}

void setupPwm() {
#if ESP_ARDUINO_VERSION_MAJOR >= 3
  ledcAttach(LED_1_PIN, PWM_FREQUENCY_HZ, PWM_RESOLUTION_BITS);
  ledcAttach(LED_2_PIN, PWM_FREQUENCY_HZ, PWM_RESOLUTION_BITS);
#else
  ledcSetup(LED_1_CHANNEL, PWM_FREQUENCY_HZ, PWM_RESOLUTION_BITS);
  ledcSetup(LED_2_CHANNEL, PWM_FREQUENCY_HZ, PWM_RESOLUTION_BITS);
  ledcAttachPin(LED_1_PIN, LED_1_CHANNEL);
  ledcAttachPin(LED_2_PIN, LED_2_CHANNEL);
#endif
  applyAllPwmOutputs();
}

void setup() {
  Serial.begin(115200);
  delay(250);

  pinMode(LED_POWER_PIN, OUTPUT);
  pinMode(SOIL_1_PIN, INPUT);
  pinMode(SOIL_2_PIN, INPUT);
  setLedPower(false);
  setupPwm();

  dht1.begin();
  dht2.begin();

  WiFi.persistent(false);
  WiFi.mode(WIFI_STA);
  WiFi.setSleep(false);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  lastWifiAttemptAt = millis();
  wifiDisconnectedSince = millis();
  lastNetworkSuccessAt = millis();

  // Keep the system clock in UTC and apply Brussels wall-clock conversion through TZ.
  // This makes schedule evaluation explicit instead of depending on the core's timezone defaults.
  configTime(0, 0, "pool.ntp.org", "time.nist.gov");
  setenv("TZ", LOCAL_TIMEZONE, 1);
  tzset();

  webSocket.onMessage(onWebSocketMessage);

  Serial.println("Greenhouse controller ready.");
}

void loop() {
  connectWifiIfNeeded();
  connectWebSocketIfNeeded();

  if (webSocket.available()) {
    webSocket.poll();
  }

  updateLedPowerAndFades();
  restartIfNetworkStuck();

  const uint32_t now = millis();
  if (lastConfigRefreshAt == 0 || now - lastConfigRefreshAt >= CONFIG_REFRESH_INTERVAL_MS) {
    lastConfigRefreshAt = now;
    refreshControllerConfig();
  }

  if (lastHeartbeatAt == 0 || now - lastHeartbeatAt >= HEARTBEAT_INTERVAL_MS) {
    lastHeartbeatAt = now;
    postHeartbeat();
  }

  if (lastSampleAt == 0 || now - lastSampleAt >= sampleIntervalSeconds * 1000UL) {
    lastSampleAt = now;
    postSensorReading();
  }
}
