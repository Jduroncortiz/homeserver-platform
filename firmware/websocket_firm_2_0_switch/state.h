#pragma once
#include "config.h"

#define DEVICE_ID_LENGTH 8

struct DeviceState {
  bool relayOn = false;
  String state = "OFF";
};

extern DeviceState currentState;
extern WebsocketsClient client;
extern bool deviceIdConfirmed;
extern char deviceId[DEVICE_ID_LENGTH + 1];
extern bool pendingStateSync;
