#!/bin/sh
# Zips the last 24 hours of container logs. Run daily from the host's cron.
set -eu

cd "$(dirname "$0")/../.."
backup_dir="$PWD/var/backups/logs"
work_dir="$(mktemp -d)"
trap 'rm -rf "$work_dir"' EXIT

for service in $(docker compose config --services); do
    docker compose logs --since 24h --no-log-prefix --no-color "$service" > "$work_dir/$service.log" 2>&1
done

mkdir -p "$backup_dir"
(cd "$work_dir" && zip -q "$backup_dir/logs-$(date +%F).zip" ./*.log)

find "$backup_dir" -name 'logs-*.zip' -mtime +30 -delete
