#include <WiFi.h>
#include <PubSubClient.h>
#include <Wire.h>
#include <BH1750.h>
#include <Adafruit_AHTX0.h>
#include <Adafruit_CCS811.h>
#include <WiFiClientSecure.h>
#include <time.h>
#include <esp_timer.h>
#include "secrets.h"

// Same identifiers as Device::CODE and mqtt:subscribe. Keep JSON and topics unambiguous.
constexpr bool validIdentifier(const char *s, bool prefix) {
  size_t i = 0;
  for (; s[i]; ++i) {
    char c = s[i];
    if ((c >= 'a' && c <= 'z') || (c >= '0' && c <= '9')) continue;
    if (prefix ? (c != '_' && c != '-') : (i == 0 || c != '-')) return false;
  }
  return i && i <= (prefix ? 32 : 48);
}
static_assert(validIdentifier(DEVICE_ID, false) && __builtin_strncmp(DEVICE_ID, "legacy-", 7) != 0, "Invalid device code");
static_assert(validIdentifier(MQTT_PREFIX, true), "Invalid MQTT prefix");

WiFiClientSecure espClient;
PubSubClient client(espClient);
const String mqttTopic = String(MQTT_PREFIX) + "/" + DEVICE_ID + "/telemetry";
uint64_t bootId;
uint32_t sequenceNumber = 0;

// === Pin & Sensor ===
#define SDA_AHT_CCS 21
#define SCL_AHT_CCS 22
#define SDA_BH1750 4
#define SCL_BH1750 16
#define RELAY_PIN 26
#define SOIL_MOISTURE_PIN 34
#define PH_SENSOR_PIN 35

TwoWire I2C_BH1750 = TwoWire(1);
BH1750 lightMeter;
Adafruit_AHTX0 aht;
Adafruit_CCS811 ccs;

bool relayState = false; // false = OFF (LOW), true = ON (HIGH)
bool lightReady = false, gasReady = false, airReady = false;
constexpr time_t MIN_CLOCK = 1704067200;
esp_timer_handle_t sampleTimer;
portMUX_TYPE relayLock = portMUX_INITIALIZER_UNLOCKED;
bool halted = false;

// Independent timer task. A stalled driver must not hold the output HIGH indefinitely.
void haltSampling(void *) {
  portENTER_CRITICAL(&relayLock);
  halted = true;
  relayState = false;
  digitalWrite(RELAY_PIN, LOW);
  portEXIT_CRITICAL(&relayLock);
}

void maintainConnection() {
  static uint32_t lastAttempt = 0;
  static bool waiting = false;
  if (client.connected()) {
    waiting = false;
    client.loop();
    return;
  }
  const uint32_t now = millis();
  if (WiFi.status() != WL_CONNECTED || time(nullptr) < MIN_CLOCK ||
      (waiting && now - lastAttempt < 10000)) return;
  waiting = true;
  lastAttempt = now;
  if (!client.connect(DEVICE_ID, MQTT_USERNAME, MQTT_PASSWORD)) {
    Serial.printf("MQTT state %d\n", client.state());
  }
}

void setup() {
  pinMode(RELAY_PIN, OUTPUT);
  digitalWrite(RELAY_PIN, LOW);
  Serial.begin(115200);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  WiFi.setAutoReconnect(true);
  configTime(0, 0, "pool.ntp.org");
  bootId = ((uint64_t)esp_random() << 32) | esp_random();
  espClient.setCACert(MQTT_ROOT_CA);
  espClient.setTimeout(3);
  client.setServer(MQTT_HOST, 8883);
  client.setSocketTimeout(3);
  client.setBufferSize(768);
  Wire.begin(SDA_AHT_CCS, SCL_AHT_CCS);
  I2C_BH1750.begin(SDA_BH1750, SCL_BH1750);

  esp_timer_create_args_t timer{};
  timer.callback = haltSampling;
  timer.name = "sample";
  if (esp_timer_create(&timer, &sampleTimer) != ESP_OK) {
    haltSampling(nullptr);
    return;
  }
  lightReady = lightMeter.begin(BH1750::CONTINUOUS_HIGH_RES_MODE, 0x23, &I2C_BH1750);
  airReady = aht.begin();
  gasReady = ccs.begin();
}

void setRelay(bool active) {
  portENTER_CRITICAL(&relayLock);
  if (!halted && active != relayState) {
    digitalWrite(RELAY_PIN, active ? HIGH : LOW);
    relayState = active;
  }
  portEXIT_CRITICAL(&relayLock);
}

void readAndSendData() {
  const time_t epoch = time(nullptr);
  if (!lightReady) {
    setRelay(false);
    lightReady = lightMeter.begin(BH1750::CONTINUOUS_HIGH_RES_MODE, 0x23, &I2C_BH1750);
    return; // Allow a complete measurement interval after initialization.
  }
  float lightIntensity = lightMeter.readLightLevel();
  if (!isfinite(lightIntensity) || lightIntensity < 0 || lightIntensity > 200000) {
    setRelay(false);
    Serial.println("Invalid BH1750 reading");
    return;
  }

  delay(150);
  if (!gasReady) gasReady = ccs.begin();
  if (!gasReady || !ccs.available() || ccs.readData()) {
    setRelay(false);
    Serial.println("CCS811 unavailable");
    return;
  }

  if (lightIntensity > 1050) setRelay(true);
  else if (lightIntensity < 950) setRelay(false);

  // Monitoring faults invalidate this sample, not the light-based relay decision.
  sensors_event_t humidity{}, temp{};
  if (!airReady) airReady = aht.begin();
  if (!airReady || !aht.getEvent(&humidity, &temp) ||
      !isfinite(temp.temperature) || temp.temperature < -50 || temp.temperature > 125 ||
      !isfinite(humidity.relative_humidity) || humidity.relative_humidity < 0 || humidity.relative_humidity > 100) {
    Serial.println("Invalid AHT reading");
    return;
  }
  int soilMoistureRaw = analogRead(SOIL_MOISTURE_PIN);
  int phRaw = analogRead(PH_SENSOR_PIN);
  if (soilMoistureRaw < 0 || soilMoistureRaw > 4095 || phRaw < 0 || phRaw > 4095) {
    Serial.println("Invalid ADC reading");
    return;
  }
  float soilMoisturePercent = map(soilMoistureRaw, 4095, 1200, 0, 100);
  soilMoisturePercent = constrain(soilMoisturePercent, 0, 100);
  float phValue = phRaw * (14.0 / 4095.0);

  portENTER_CRITICAL(&relayLock);
  const bool active = relayState;
  const bool stopped = halted;
  portEXIT_CRITICAL(&relayLock);
  if (stopped || !client.connected() || epoch < MIN_CLOCK) return;
  char messageId[32];
  snprintf(messageId, sizeof(messageId), "%016llx-%lu", (unsigned long long)bootId,
           (unsigned long)++sequenceNumber);
  struct tm utc;
  char timestamp[21];
  if (!gmtime_r(&epoch, &utc) || !strftime(timestamp, sizeof(timestamp), "%Y-%m-%dT%H:%M:%SZ", &utc)) return;

  char payload[448];
  const int size = snprintf(payload, sizeof(payload),
      R"({"schema_version":2,"device_id":"%s","message_id":"%s","measured_at":"%s",)"
      R"("temperature":%.2f,"humidity":%.2f,"light_intensity":%.9g,"soil_moisture":%.2f,)"
      R"("ph":%.2f,"gas_level":%u,"tvoc":%u,"relay":%s})",
      DEVICE_ID, messageId, timestamp, temp.temperature, humidity.relative_humidity,
      lightIntensity, soilMoisturePercent, phValue, unsigned(ccs.geteCO2()), unsigned(ccs.getTVOC()),
      active ? "true" : "false");
  if (size <= 0 || size >= int(sizeof(payload)) || !client.publish(mqttTopic.c_str(), payload)) {
    Serial.println("MQTT publish failed");
  }
}

void sampleWithTimeout() {
  portENTER_CRITICAL(&relayLock);
  const bool stopped = halted;
  portEXIT_CRITICAL(&relayLock);
  if (stopped) return;
  if (esp_timer_start_once(sampleTimer, 15000000) != ESP_OK) {
    haltSampling(nullptr);
    return;
  }
  readAndSendData();
  if (esp_timer_stop(sampleTimer) != ESP_OK) haltSampling(nullptr);
}

void loop() {
  static unsigned long lastReading = 0;
  if (millis() - lastReading >= 5000) {
    lastReading = millis();
    sampleWithTimeout();
  }
  maintainConnection();
  delay(10);
}
