#pragma once
#include "config.h"
#include "state.h"

void sendACK(const String& action) {
  StaticJsonDocument<320> ack;
  ack["target"] = deviceId;
  ack["action"] = "ACK";
  ack["type"] = action;
  ack["state"] = currentState.state;
  ack["deviceType"] = DEVICE_TYPE;
  ack["firmwareVersion"] = FIRMWARE_VERSION;

  JsonObject payload = ack.createNestedObject("payload");
  payload["deviceId"] = deviceId;
  payload["device_id"] = deviceId;
  payload["state"] = currentState.state;
  payload["relayOn"] = currentState.relayOn;

  String response;
  serializeJson(ack, response);
  client.send(response);
  Serial.println(F("ACK sent: ") + response);
}

void sendCommandACK(const String& action, const JsonObject& requestPayload) {
  StaticJsonDocument<384> ack;
  ack["target"] = deviceId;
  ack["action"] = "ACK";
  ack["type"] = action;
  ack["state"] = currentState.state;
  ack["deviceType"] = DEVICE_TYPE;
  ack["firmwareVersion"] = FIRMWARE_VERSION;

  JsonObject payload = ack.createNestedObject("payload");
  payload["deviceId"] = deviceId;
  payload["device_id"] = deviceId;
  payload["state"] = currentState.state;
  payload["relayOn"] = currentState.relayOn;

  if (requestPayload.containsKey("source")) {
    payload["source"] = requestPayload["source"];
  }
  if (requestPayload.containsKey("scheduleId")) {
    payload["scheduleId"] = requestPayload["scheduleId"];
  }

  String response;
  serializeJson(ack, response);
  client.send(response);
  Serial.println(F("Command ACK sent: ") + response);
}

/*
  Sends the current physical relay state to the homeserver so changes made
  locally on the Sonoff button are also stored server-side.
*/
bool sendStateUpdateToServer(const char* source = "device") {
  if (!client.available()) {
    Serial.println(F("State sync postponed: WebSocket not connected."));
    return false;
  }

  StaticJsonDocument<320> doc;
  doc["target"] = "SOCKET";
  doc["action"] = "CHECK";

  JsonObject payload = doc.createNestedObject("payload");
  payload["deviceType"] = DEVICE_TYPE;
  payload["deviceId"] = deviceId;
  payload["device_id"] = deviceId;
  payload["state"] = currentState.state;
  payload["relayOn"] = currentState.relayOn;
  payload["source"] = source;
  payload["firmwareVersion"] = FIRMWARE_VERSION;
  payload["uptimeSeconds"] = millis() / 1000UL;

  String message;
  serializeJson(doc, message);
  client.send(message);

  pendingStateSync = false;
  Serial.println(F("State update sent to server: ") + message);
  return true;
}

void requestStateSync(const char* source = "device") {
  pendingStateSync = true;
  sendStateUpdateToServer(source);
}

void handleReset() {
  Serial.println(F("Clearing stored settings..."));
  EEPROM.begin(EEPROM_SIZE);
  for (int i = 0; i < EEPROM_SIZE; ++i) EEPROM.write(i, 0xFF);
  EEPROM.commit();
  delay(100);
  ESP.restart();
}

void applyRelayState(const String& newState) {
  if (newState == "ON") {
    digitalWrite(RELAY_PIN, HIGH);
    currentState.relayOn = true;
    currentState.state = "ON";
    writeLed(true);
  } else if (newState == "OFF") {
    digitalWrite(RELAY_PIN, LOW);
    currentState.relayOn = false;
    currentState.state = "OFF";
    writeLed(false);
  }
}

void handleSet(const JsonObject& payload) {
  String newState = payload["state"] | "";
  applyRelayState(newState);
  sendCommandACK("SET", payload);

  if (payload.containsKey("source")) {
    const char* source = payload["source"] | "device";
    if (String(source) == "schedule") {
      sendStateUpdateToServer("schedule");
    }
  }
}

void handleUpdate(const JsonObject& payload) {
  String newState = payload["state"] | "";
  applyRelayState(newState);
  sendCommandACK("UPDATE", payload);
}
