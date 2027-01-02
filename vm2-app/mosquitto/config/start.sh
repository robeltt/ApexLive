#!/bin/sh
set -e

PASSWORD_FILE=/mosquitto/passwd
rm -f "$PASSWORD_FILE"
touch "$PASSWORD_FILE"
chmod 600 "$PASSWORD_FILE"

add_user() {
    if [ -z "$1" ] || [ -z "$2" ]; then
        echo "Skipped a broker account: its user or password is missing in .env"
        return
    fi
    mosquitto_passwd -b "$PASSWORD_FILE" "$1" "$2"
    echo "Added broker account $1"
}

add_user "$MQTT_API_USER" "$MQTT_API_PASSWORD"
add_user "$MQTT_SIMULATOR_USER" "$MQTT_SIMULATOR_PASSWORD"
add_user "$MQTT_SUBSCRIBER_USER" "$MQTT_SUBSCRIBER_PASSWORD"
add_user "$MQTT_VIEWER_USER" "$MQTT_VIEWER_PASSWORD"

chown mosquitto:mosquitto "$PASSWORD_FILE"
exec mosquitto -c /mosquitto/config/mosquitto.conf
