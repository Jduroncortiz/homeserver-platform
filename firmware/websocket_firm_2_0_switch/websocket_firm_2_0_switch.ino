#include "config.h"
#include "state.h"
#include "device_id.h"
#include "websocket_logic.h"
#include "commands.h"
#include "blink.h"
#include "button.h"

#define EEPROM_SIZE 64

DeviceState currentState;
WebsocketsClient client;
bool deviceIdConfirmed = false;
char deviceId[DEVICE_ID_LENGTH + 1];
bool pendingStateSync = false;

unsigned long lastHeartbeatAt = 0;
unsigned long lastWifiAttemptAt = 0;
unsigned long wifiDisconnectedSince = 0;
unsigned long lastNetworkSuccessAt = 0;

void markNetworkSuccess() {
  lastNetworkSuccessAt = millis();
}

void connectWifiIfNeeded() {
  unsigned long currentTime = millis();
  if (WiFi.status() == WL_CONNECTED) {
    if (wifiDisconnectedSince != 0) {
      Serial.println(F("Wi-Fi reconnected. IP: ") + WiFi.localIP().toString());
      wifiDisconnectedSince = 0;
      markNetworkSuccess();
      signalWifiConnected();
    }
    return;
  }

  if (wifiDisconnectedSince == 0) wifiDisconnectedSince = currentTime;
  if (currentTime - wifiDisconnectedSince >= WIFI_FORCE_RECONNECT_MS) {
    Serial.println(F("Forcing Wi-Fi reconnect."));
    WiFi.disconnect();
    delay(100);
    WiFi.mode(WIFI_STA);
    WiFi.begin(ssid, password);
    lastWifiAttemptAt = currentTime;
    wifiDisconnectedSince = currentTime;
    return;
  }

  if (currentTime - lastWifiAttemptAt >= WIFI_RETRY_INTERVAL_MS) {
    Serial.print(F("Connecting to Wi-Fi"));
    WiFi.mode(WIFI_STA);
    WiFi.begin(ssid, password);
    lastWifiAttemptAt = currentTime;
  }
}

void restartIfNetworkStuck() {
  if (lastNetworkSuccessAt == 0) return;
  if (millis() - lastNetworkSuccessAt > NETWORK_WATCHDOG_RESTART_MS) {
    Serial.println(F("Network watchdog expired. Rebooting..."));
    delay(100);
    ESP.restart();
  }
}

void setup() {
  Serial.begin(115200);
  delay(100);
  Serial.println("Booting...");
  EEPROM.begin(EEPROM_SIZE);

  pinMode(LED_PIN, OUTPUT);
  pinMode(RELAY_PIN, OUTPUT);
  setupButton();
  writeLed(false);
  digitalWrite(RELAY_PIN, LOW);

  if (!loadDeviceIdFromEEPROM(deviceId)) {
    generateRandomHex(deviceId, DEVICE_ID_LENGTH);
    saveDeviceIdToEEPROM(deviceId);
    Serial.println(F("Generated new device_id: ") + (String)deviceId);
  } else {
    Serial.println(F("Loaded device_id from EEPROM: ") + (String)deviceId);
  }

  WiFi.mode(WIFI_STA);
  WiFi.begin(ssid, password);
  Serial.print(F("Connecting to Wi-Fi"));
  while (WiFi.status() != WL_CONNECTED && millis() < 20000UL) {
    delay(500);
    Serial.print('.');
  }
  if (WiFi.status() == WL_CONNECTED) {
    Serial.println(F("\nWi-Fi connected. IP: ") + WiFi.localIP().toString());
    markNetworkSuccess();
    signalWifiConnected();
  } else {
    Serial.println(F("\nWi-Fi not connected yet; continuing with non-blocking retries."));
    wifiDisconnectedSince = millis();
  }

  client.onMessage(onMessageCallback);
  if (WiFi.status() == WL_CONNECTED && client.connect(WS_HOST, WS_PORT, "/")) {
    Serial.println(F("WebSocket connected."));
    markNetworkSuccess();
    sendRegisterMessage();
    sendCheckIdMessage();
    signalWebSocketConnected();
  } else {
    Serial.println(F("WebSocket connection failed."));
  }
}

void loop() {
  unsigned long currentTime = millis();
  connectWifiIfNeeded();

  if (client.available()) {
    client.poll();
  }

  handleButton(currentTime);
  handleBlink(currentTime);

  static unsigned long lastReconnectAttempt = 0;
  static uint8_t failedReconnects = 0;

  if (WiFi.status() == WL_CONNECTED && !client.available() && currentTime - lastReconnectAttempt > WS_RECONNECT_INTERVAL_MS) {
    Serial.println(F("WS disconnected - reconnecting..."));
    if (client.connect(WS_HOST, WS_PORT, "/")) {
      Serial.println(F("Reconnected to WS."));
      markNetworkSuccess();
      sendRegisterMessage();
      sendCheckIdMessage();
      signalWebSocketConnected();
      failedReconnects = 0;
    } else {
      Serial.println(F("WS reconnect failed."));
      if (++failedReconnects >= 20) {
        Serial.println(F("Too many failures. Rebooting..."));
        ESP.restart();
      }
    }
    lastReconnectAttempt = currentTime;
  }

  if (pendingStateSync && client.available()) {
    sendStateUpdateToServer("button");
  }

  if (client.available() && (lastHeartbeatAt == 0 || currentTime - lastHeartbeatAt >= HEARTBEAT_INTERVAL_MS)) {
    sendHeartbeatMessage();
    lastHeartbeatAt = currentTime;
    markNetworkSuccess();
  }

  restartIfNetworkStuck();
}
