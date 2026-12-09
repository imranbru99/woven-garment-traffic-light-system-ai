# ESP32 Traffic Light Unit Firmware

## Hardware Wiring (ESP32 DevKit v1)
- **GPIO 25** -> Green LED / Relay Channel 1
- **GPIO 26** -> Yellow LED / Relay Channel 2
- **GPIO 27** -> Red LED / Relay Channel 3
- **GPIO 14** -> 5V Active Buzzer (silenced automatically when supervisor acknowledges Red alert)

## Provisioning Steps
1. Register the device in **Admin Panel -> Settings & Hardware -> Hardware Devices** and bind it to a Workstation.
2. Copy the one-time API token displayed upon creation.
3. Flash `esp32_tls_light.ino` via Arduino IDE / PlatformIO with `ArduinoJson` installed, filling in `WIFI_SSID`, `WIFI_PASSWORD`, `SERVER_URL`, `DEVICE_UID`, and `DEVICE_TOKEN`.
4. Confirm the device switches to **Online** in the Hardware Devices table within 10 seconds. If power/Wi-Fi drops for more than `HARDWARE_HEARTBEAT_TIMEOUT` seconds (default 180s), an automatic offline alert is raised.
