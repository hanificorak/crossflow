#!/bin/bash
# Writes a full database backup to /backups. If it fails, the app does not start.
set -euo pipefail
umask 077 # only the owner can read backups

tables=$(mysql -h db -u root -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '${DB_DATABASE}'")
if [ "$tables" = "0" ]; then
    echo "Database is empty, no backup needed."
    exit 0
fi

file="/backups/${DB_DATABASE}-$(date +%Y%m%d-%H%M%S).sql.gz"
mysqldump -h db -u root --single-transaction --routines --triggers --set-gtid-purged=OFF "$DB_DATABASE" | gzip > "$file.tmp"
mv "$file.tmp" "$file"
echo "Backup written: $file"
