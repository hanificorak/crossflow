#!/bin/bash
# Takes a backup every night at BACKUP_TIME; if one night fails, it tries again the next night.
time="${BACKUP_TIME:-03:30}"

while true; do
    next=$(date -d "today $time" +%s)
    now=$(date +%s)
    [ "$next" -le "$now" ] && next=$(date -d "tomorrow $time" +%s)
    sleep $((next - now))
    bash /backup.sh || echo "ERROR: nightly backup failed ($(date))" >&2
    sleep 60
done
