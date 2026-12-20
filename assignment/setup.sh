#!/usr/bin/env bash
set -eu
umask 077
chmod 644 database/schema.sql
if [ ! -e .env ]; then
  printf 'DB_PASS=%s\n' "$(openssl rand -hex 24)" > .env
fi
docker compose up -d --build --wait
