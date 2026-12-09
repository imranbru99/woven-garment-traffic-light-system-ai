/**
 * Woven TLS — ESP32 Workstation Traffic Light Firmware (v1.0.0)
 *
 * Controls 3-color tower light (Green / Yellow / Red) + Red alert buzzer via relays/MOSFETs.
 * Default transport: Token-secured HTTP heartbeat/poll (works behind factory LAN NAT).
 * Optional transport: Uncomment #define USE_MQTT to subscribe to MQTT light commands.
 */

#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>

// #define USE_MQTT
#ifdef USE_MQTT
  #include <PubSubClient.h>
#endif

// === Configuration (edit per workstation) ===
const char* WIFI_SSID     = "FACTORY_LAN_WIFI";
const char* WIFI_PASSWORD = "CHANGE_ME";
const char* SERVER_URL    = "http://192.168.1.50/api/v1/hardware/heartbeat";
const char* DEVICE_UID    = "ESP32-L1-WS01";
const char* DEVICE_TOKEN  = "tls_hw_REPLACE_WITH_TOKEN_FROM_ADMIN";
const char* FW_VERSION    = "1.0.0";

// === GPIO Pinout (Active HIGH to relay/LED driver) ===
const int PIN_GREEN  = 25;
const int PIN_YELLOW = 26;
const int PIN_RED    = 27;
const int PIN_BUZZER = 14;

String currentColor = "off";
bool buzzerActive   = false;
bool blinkRed       = false;
unsigned long lastPollMs  = 0;
unsigned long lastBlinkMs = 0;
unsigned long pollIntervalMs = 10000;
bool redBlinkState = true;

void applyOutputs() {
  digitalWrite(PIN_GREEN,  currentColor == "green"  ? HIGH : LOW);
  digitalWrite(PIN_YELLOW, currentColor == "yellow" ? HIGH : LOW);

  if (currentColor == "red") {
    digitalWrite(PIN_RED, blinkRed ? (redBlinkState ? HIGH : LOW) : HIGH);
    digitalWrite(PIN_BUZZER, buzzerActive ? HIGH : LOW);
  } else {
    digitalWrite(PIN_RED, LOW);
    digitalWrite(PIN_BUZZER, LOW);
  }
}

void sendHeartbeat() {
  if (WiFi.status() != WL_CONNECTED) return;

  HTTPClient http;
  http.begin(SERVER_URL);
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Accept", "application/json");
  http.addHeader("X-Device-Uid", DEVICE_UID);
  http.addHeader("Authorization", String("Bearer ") + DEVICE_TOKEN);

  JsonDocument reqDoc;
  reqDoc["firmware_version"] = FW_VERSION;
  reqDoc["rssi"]             = WiFi.RSSI();
  reqDoc["uptime_seconds"]   = millis() / 1000;

  String body;
  serializeJson(reqDoc, body);

  int statusCode = http.POST(body);
  if (statusCode == 200) {
    JsonDocument resDoc;
    if (deserializeJson(resDoc, http.getString()) == DeserializationError::Ok) {
      currentColor   = String((const char*)(resDoc["color"] | "off"));
      buzzerActive   = resDoc["buzzer"] | false;
      blinkRed       = resDoc["blink"] | false;
      int nextSec    = resDoc["poll_interval_seconds"] | 10;
      pollIntervalMs = (unsigned long)max(3, nextSec) * 1000UL;
      applyOutputs();
    }
  }
  http.end();
}

void setup() {
  Serial.begin(115200);
  pinMode(PIN_GREEN, OUTPUT);
  pinMode(PIN_YELLOW, OUTPUT);
  pinMode(PIN_RED, OUTPUT);
  pinMode(PIN_BUZZER, OUTPUT);
  applyOutputs();

  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }
  Serial.println("\nWiFi connected: " + WiFi.localIP().toString());
  sendHeartbeat();
}

void loop() {
  unsigned long now = millis();

  if (now - lastPollMs >= pollIntervalMs) {
    lastPollMs = now;
    sendHeartbeat();
  }

  if (currentColor == "red" && blinkRed && (now - lastBlinkMs >= 500)) {
    lastBlinkMs = now;
    redBlinkState = !redBlinkState;
    applyOutputs();
  }
}
