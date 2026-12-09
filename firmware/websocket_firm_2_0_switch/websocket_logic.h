#pragma once
#include "config.h"
#include "state.h"
#include "device_id.h"
#include "commands.h"

void sendRegisterMessage() {
  StaticJsonDocument<384> doc;
  doc["target"] = "SOCKET";
  doc["action"] = "REGISTER";
  JsonObject payload = doc.createNestedObject("payload");
  payload["deviceType"] = DEVICE_TYPE;
  payload["deviceId"] = deviceId;
  payload["deviceName"] = "Switch";
  payload["state"] = currentState.state;
  payload["firmwareVersion"] = FIRMWARE_VERSION;
  payload["localIp"] = WiFi.localIP().toString();
  payload["wifiRssiDbm"] = WiFi.RSSI();
  payload["uptimeSeconds"] = millis() / 1000UL;
  payload["freeHeapBytes"] = ESP.getFreeHeap();
  payload["resetReason"] = ESP.getResetReason();

  String json;
  serializeJson(doc, json);
  client.send(json);
  Serial.println(F("REGISTER sent to WS: ") + json);
}

void sendHeartbeatMessage() {
  StaticJsonDocument<384> doc;
  doc["target"] = "SOCKET";
  doc["action"] = "HEARTBEAT";
  JsonObject payload = doc.createNestedObject("payload");
  payload["deviceType"] = DEVICE_TYPE;
  payload["deviceId"] = deviceId;
  payload["state"] = currentState.state;
  payload["firmwareVersion"] = FIRMWARE_VERSION;
  payload["localIp"] = WiFi.localIP().toString();
  payload["wifiRssiDbm"] = WiFi.RSSI();
  payload["uptimeSeconds"] = millis() / 1000UL;
  payload["freeHeapBytes"] = ESP.getFreeHeap();
  payload["resetReason"] = ESP.getResetReason();

  String json;
  serializeJson(doc, json);
  client.send(json);
  Serial.println(F("HEARTBEAT sent to WS: ") + json);
}

void sendCheckIdMessage() {
  StaticJsonDocument<192> doc;
  doc["target"] = "ESP8266";
  doc["action"] = "CHECK_ID";
  JsonObject payload = doc.createNestedObject("payload");
  payload["device_id"] = deviceId;

  String json;
  serializeJson(doc, json);
  client.send(json);
  Serial.println(F("Sent CHECK_ID: ") + json);
}

void onMessageCallback(WebsocketsMessage message) {
  Serial.print(F("WS Rx: "));
  Serial.println(message.data());

  StaticJsonDocument<512> doc;
  DeserializationError error = deserializeJson(doc, message.data());
  if (error) {
    Serial.print(F("JSON error: "));
    Serial.println(error.c_str());
    return;
  }

  String target = doc["target"] | "";
  String action = doc["action"] | "";

  if (target == "ESP8266") {
    if (action == "SET") {
      handleSet(doc["payload"].as<JsonObject>());
    } else if (action == "UPDATE") {
      handleUpdate(doc["payload"].as<JsonObject>());
    } else if (action == "RESET") {
      handleReset();
    } else if (action == "CHECK_ID") {
      String status = doc["status"] | "";
      if (status == "OK") {
        deviceIdConfirmed = true;
        Serial.println("Device confirmed");
        sendRegisterMessage();
      } else if (status == "NOT_FOUND") {
        Serial.println(F("[ESP8266] ID not recognized - regenerating..."));
        generateRandomHex(deviceId, DEVICE_ID_LENGTH);
        saveDeviceIdToEEPROM(deviceId);
        sendCheckIdMessage();
      }
    }
  }

  if (target == deviceId) {
    if (action == "SET") {
      handleSet(doc["payload"].as<JsonObject>());
    } else if (action == "UPDATE") {
      handleUpdate(doc["payload"].as<JsonObject>());
    } else if (action == "RESET") {
      handleReset();
    }
  }
}
