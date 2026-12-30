#pragma once
// Copy to secrets.h locally. Use a unique, publish-only account per ESP32.
constexpr char WIFI_SSID[] = "";
constexpr char WIFI_PASSWORD[] = "";
constexpr char MQTT_HOST[] = "";
constexpr char MQTT_USERNAME[] = "";
constexpr char MQTT_PASSWORD[] = "";
constexpr char DEVICE_ID[] = "plot-a";
constexpr char MQTT_PREFIX[] = "intercropping";
constexpr char MQTT_ROOT_CA[] = R"PEM(
)PEM";
