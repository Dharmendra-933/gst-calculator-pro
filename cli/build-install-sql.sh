#!/bin/sh
# Regenerates database/install.sql from database/migrations/*.sql (run after adding a migration).
OUT=database/install.sql
{
  echo "-- GST Calculator Pro - full schema for MANUAL installation via phpMyAdmin."
  echo "-- The browser installer (/install) is recommended; it runs the same migrations."
  echo "-- Manual route: import this file, copy config/config.example.php to config/config.php,"
  echo "-- fill it in, create the first admin with cli/create-admin.php, then create storage/installed.lock."
  echo "-- Generated from database/migrations/*.sql - do not edit by hand."
  echo
  echo "SET NAMES utf8mb4;"
  echo
  echo "CREATE TABLE IF NOT EXISTS schema_migrations ("
  echo "  version VARCHAR(150) NOT NULL PRIMARY KEY,"
  echo "  applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP"
  echo ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;"
  echo
  for f in database/migrations/*.sql; do
    n=$(basename "$f" .sql)
    echo "-- ==== $n ===="
    cat "$f"
    echo
    echo "INSERT IGNORE INTO schema_migrations (version) VALUES ('$n');"
    echo
  done
} > "$OUT"
echo "Wrote $OUT"
