#pragma once
#include "config.h"
#include "state.h"

/*
  Sonoff Basic status LED behaviour on GPIO13:

    - Normal idle state still follows the relay state.
    - When Wi-Fi connects, LED stays ON for 2 seconds.
    - When WebSocket connects/reconnects, LED blinks twice fast.
    - While WebSocket remains connected, LED blinks twice fast every minute.
    - No periodic LED blink is emitted while WebSocket is disconnected.
*/

unsigned long lastWsStatusBlinkAt = 0;

const unsigned long WIFI_CONNECTED_LED_ON_MS = 2000UL;
const unsigned long WS_STATUS_BLINK_INTERVAL_MS = 60000UL;
const unsigned long LED_FAST_BLINK_ON_MS = 80UL;
const unsigned long LED_FAST_BLINK_OFF_MS = 90UL;

void restoreLedToRelayState() {
  writeLed(currentState.relayOn);
}

void signalWifiConnected() {
  Serial.println(F("LED signal: Wi-Fi connected, LED ON for 2 seconds."));
  writeLed(true);
  delay(WIFI_CONNECTED_LED_ON_MS);
  restoreLedToRelayState();
}

void blinkLedTimes(uint8_t times, unsigned long onMs = LED_FAST_BLINK_ON_MS, unsigned long offMs = LED_FAST_BLINK_OFF_MS) {
  for (uint8_t i = 0; i < times; ++i) {
    writeLed(true);
    delay(onMs);
    writeLed(false);
    delay(offMs);
    yield();
  }

  restoreLedToRelayState();
}

void signalWebSocketConnected() {
  Serial.println(F("LED signal: WebSocket connected, double fast blink."));
  blinkLedTimes(2);
  lastWsStatusBlinkAt = millis();
}

void signalWebSocketAlive() {
  Serial.println(F("LED signal: WebSocket alive, periodic double fast blink."));
  blinkLedTimes(2);
  lastWsStatusBlinkAt = millis();
}

void handleBlink(unsigned long currentTime) {
  if (!client.available()) {
    return;
  }

  if (lastWsStatusBlinkAt == 0 || currentTime - lastWsStatusBlinkAt >= WS_STATUS_BLINK_INTERVAL_MS) {
    signalWebSocketAlive();
  }
}
