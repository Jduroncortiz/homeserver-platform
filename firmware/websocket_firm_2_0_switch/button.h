#pragma once
#include "config.h"
#include "state.h"
#include "commands.h"

/*
  Sonoff Basic button handling.

  GPIO0 is active LOW and uses the internal pull-up.

  Behaviour:
    - Short press: toggles the relay when the button is released.
    - Long press >= BUTTON_LONG_PRESS_REBOOT_MS: reboots the device.

  The short press toggles on release so a long press does not also create an
  unwanted ON/OFF state change before rebooting.

  If the WebSocket is offline after a short press, the state is marked pending
  and the main loop will retry when the connection comes back.
*/

bool lastButtonReading = HIGH;
bool stableButtonState = HIGH;
unsigned long lastButtonChangeAt = 0;
unsigned long buttonPressedAt = 0;
bool buttonLongPressHandled = false;

inline bool isButtonPressedLevel(bool level) {
  return BUTTON_ACTIVE_LOW ? level == LOW : level == HIGH;
}

void setupButton() {
  pinMode(BUTTON_PIN, INPUT_PULLUP);
  lastButtonReading = digitalRead(BUTTON_PIN);
  stableButtonState = lastButtonReading;
  lastButtonChangeAt = millis();

  if (isButtonPressedLevel(stableButtonState)) {
    buttonPressedAt = millis();
  }
}

void toggleRelayFromButton() {
  const String newState = currentState.relayOn ? "OFF" : "ON";

  Serial.print(F("Button short press. Toggling relay to "));
  Serial.println(newState);

  applyRelayState(newState);
  requestStateSync("button");
}

void rebootFromLongButtonPress() {
  Serial.println(F("Button long press detected. Rebooting device..."));

  // Quick visual confirmation before restarting.
  for (uint8_t i = 0; i < 3; ++i) {
    writeLed(true);
    delay(80);
    writeLed(false);
    delay(80);
    yield();
  }

  delay(100);
  ESP.restart();
}

void handleButton(unsigned long currentTime) {
  bool reading = digitalRead(BUTTON_PIN);

  if (reading != lastButtonReading) {
    lastButtonReading = reading;
    lastButtonChangeAt = currentTime;
  }

  if (currentTime - lastButtonChangeAt < BUTTON_DEBOUNCE_MS) {
    return;
  }

  if (reading != stableButtonState) {
    stableButtonState = reading;

    if (isButtonPressedLevel(stableButtonState)) {
      buttonPressedAt = currentTime;
      buttonLongPressHandled = false;
      Serial.println(F("Button pressed."));
    } else {
      const unsigned long pressDuration = buttonPressedAt == 0 ? 0 : currentTime - buttonPressedAt;

      if (!buttonLongPressHandled && pressDuration < BUTTON_LONG_PRESS_REBOOT_MS) {
        toggleRelayFromButton();
      }

      buttonPressedAt = 0;
      buttonLongPressHandled = false;
      Serial.println(F("Button released."));
    }
  }

  if (isButtonPressedLevel(stableButtonState) &&
      !buttonLongPressHandled &&
      buttonPressedAt != 0 &&
      currentTime - buttonPressedAt >= BUTTON_LONG_PRESS_REBOOT_MS) {
    buttonLongPressHandled = true;
    rebootFromLongButtonPress();
  }
}
