#!/bin/sh
# Linux host, new installation only. Never regenerate keys during an upgrade.
set -eu
cd "$(dirname "$0")/.."
command -v openssl >/dev/null
umask 077
mkdir .deploy || { echo "Refusing to overwrite .deploy" >&2; exit 1; }
cp docker/compose.env.example .deploy/deploy.env
# Git Bash OpenSSL may append CRLF. MySQL reads the CR as part of the password.
random_value() {
    value=$(openssl rand "$1" 32)
    printf '%s' "$value" | tr -d '\r\n'
}
key=$(random_value -base64)
printf 'base64:%s\n' "$key" > .deploy/app_key
for name in root_password migration_password db_password; do
    random_value -hex > ".deploy/$name"
done
# Compose file secrets are bind mounts. Keep the host directory private.
chmod 0444 .deploy/app_key .deploy/*_password
echo "Supply SMTP, MQTT and TLS files and edit .deploy/deploy.env before starting."
