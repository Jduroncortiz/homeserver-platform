#pragma once
#include <ESP8266WiFi.h>
#include <ArduinoWebsockets.h>
#include <ArduinoJson.h>
#include <ESP_EEPROM.h>

#if __has_include("secrets.h")
#include "secrets.h"
#endif

using namespace websockets;

#ifndef SWITCH_WIFI_SSID
#define SWITCH_WIFI_SSID "CHANGE_ME"
#endif

#ifndef SWITCH_WIFI_PASSWORD
#define SWITCH_WIFI_PASSWORD "CHANGE_ME"
#endif

#ifndef HOME_SERVER_HOST
#define HOME_SERVER_HOST "192.0.2.10"
#endif

#ifndef HOME_SERVER_WS_PORT
#define HOME_SERVER_WS_PORT 8081
#endif

const char* ssid = SWITCH_WIFI_SSID;
const char* password = SWITCH_WIFI_PASSWORD;
const char* WS_HOST = HOME_SERVER_HOST;
const uint16_t WS_PORT = HOME_SERVER_WS_PORT;

const char* FIRMWARE_VERSION = "websocket_firm_2_0_switch_schedule_ack";
const char* DEVICE_TYPE = "SWITCH";

const int LED_PIN = 13;       // Sonoff Basic onboard LED
const bool LED_ACTIVE_LOW = true;
const int RELAY_PIN = 12;
const int BUTTON_PIN = 0;      // Sonoff Basic button, active LOW
const bool BUTTON_ACTIVE_LOW = true;
const unsigned long BUTTON_DEBOUNCE_MS = 50UL;
const unsigned long BUTTON_LONG_PRESS_REBOOT_MS = 5000UL;

inline void writeLed(bool on) {
  digitalWrite(LED_PIN, LED_ACTIVE_LOW ? (on ? LOW : HIGH) : (on ? HIGH : LOW));
}

const unsigned long HEARTBEAT_INTERVAL_MS = 15000UL;
const unsigned long WIFI_RETRY_INTERVAL_MS = 5000UL;
const unsigned long WIFI_FORCE_RECONNECT_MS = 60000UL;
const unsigned long WS_RECONNECT_INTERVAL_MS = 15000UL;
const unsigned long NETWORK_WATCHDOG_RESTART_MS = 10UL * 60UL * 1000UL;
