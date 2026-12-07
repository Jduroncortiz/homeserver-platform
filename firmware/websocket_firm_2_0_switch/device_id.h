#pragma once
#include <Arduino.h>
#include <ESP_EEPROM.h>

#define EEPROM_HEADER_MAGIC 0xA5
#define EEPROM_SIZE 64

struct DeviceEEPROM {
  uint8_t magic = EEPROM_HEADER_MAGIC;
  char deviceId[DEVICE_ID_LENGTH + 1];
};

void generateRandomHex(char* output, int length) {
  snprintf(output, length + 1, "%08X", ESP.getChipId());
}

void saveDeviceIdToEEPROM(const char* id) {
  DeviceEEPROM record;
  record.magic = EEPROM_HEADER_MAGIC;
  strncpy(record.deviceId, id, DEVICE_ID_LENGTH);
  record.deviceId[DEVICE_ID_LENGTH] = '\0';

  EEPROM.put(0, record);
  EEPROM.commit();
  Serial.println("EEPROM committed with device_id: " + String(record.deviceId));
}

bool loadDeviceIdFromEEPROM(char* output) {
  DeviceEEPROM record;
  EEPROM.get(0, record);

  if (record.magic != EEPROM_HEADER_MAGIC) {
    Serial.print("Read magic: 0x");
    Serial.println(record.magic, HEX);
    Serial.println("EEPROM header invalid or empty.");
    return false;
  }

  strncpy(output, record.deviceId, DEVICE_ID_LENGTH);
  output[DEVICE_ID_LENGTH] = '\0';
  return true;
}
