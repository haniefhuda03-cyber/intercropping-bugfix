<?php

return [
    'live_slots' => max(0, (int) env('MONITOR_LIVE_SLOTS', 3)),
    'host' => env('MQTT_HOST', 'localhost'),
    'port' => (int) env('MQTT_PORT', 8883),
    'username' => env('MQTT_USERNAME'),
    'password' => env('MQTT_PASSWORD'),
    'tls' => env('MQTT_TLS', true),
    'persistent_session' => env('MQTT_PERSISTENT_SESSION', false),
    'ca' => env('MQTT_CA_FILE'),
    'prefix' => env('MQTT_PREFIX', 'intercropping'),
    'legacy_topic' => env('MQTT_LEGACY_TOPIC'),
    'legacy_device' => env('MQTT_LEGACY_DEVICE'),
];
