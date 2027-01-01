#!/bin/sh
# Sourced by the official MySQL entrypoint on an empty database volume only.
(
    set -eu
    password=$(cat /run/secrets/db_password)
    case "$password" in
        ''|*[!a-f0-9]*) echo "Expected a hex database password" >&2; exit 1 ;;
    esac
    [ "${#password}" -eq 64 ] || exit 1
    MYSQL_PWD="$(cat /run/secrets/root_password)" mysql --protocol=socket -uroot <<SQL
CREATE USER 'intercropping'@'%' IDENTIFIED BY '$password';
GRANT SELECT, INSERT, UPDATE, DELETE ON intercropping.* TO 'intercropping'@'%';
SQL
)
