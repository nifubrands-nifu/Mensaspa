#!/bin/bash
set -e
cd "$(dirname "$0")"
if [ -z "$MENSA_SPA_ALLOWED_ORIGIN" ]; then
  echo "Enter the exact MensaSpa origin (no trailing slash), e.g. https://spa.example.com"
  read -r -p "Allowed MensaSpa origin: " MENSA_SPA_ALLOWED_ORIGIN
fi
export MENSA_SPA_ALLOWED_ORIGIN
python3 ./mensaspa-printer-bridge.py
