#!/bin/sh
set -eu
printf '\nLokik.Id environment check\n===========================\n'
for tool in php composer mysql node npm; do
  if command -v "$tool" >/dev/null 2>&1; then
    printf '[OK] %s: ' "$tool"
    command -v "$tool"
  else
    printf '[MISSING] %s\n' "$tool"
  fi
done
if [ ! -d vendor ]; then printf '[NEXT] Run: composer install\n'; fi
if [ ! -f .env ]; then printf '[NEXT] Run: cp .env.example .env\n'; fi
if [ -f .env ]; then printf '[OK] .env exists. Never upload it.\n'; fi
printf '\nOpen README.md for instructions.\n'
