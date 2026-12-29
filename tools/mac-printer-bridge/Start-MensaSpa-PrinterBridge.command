#!/bin/bash
set -e
cd "$(dirname "$0")"
echo "Enter exact MensaSpa website origin (scheme + host + optional port; no path)."
echo "Example: http://mensaspa.test or https://spa.example.com"
read -r -p "Allowed MensaSpa origin: " MENSA_SPA_ALLOWED_ORIGIN
export MENSA_SPA_ALLOWED_ORIGIN
if [[ -z "$MENSA_SPA_ALLOWED_ORIGIN" ]]; then echo "Origin is required."; read -r -p "Press Return to close..."; exit 1; fi
if ! command -v python3 >/dev/null 2>&1; then echo "Python 3 is required. Install it from python.org or with Homebrew."; read -r -p "Press Return to close..."; exit 1; fi
python3 ./mensaspa-printer-bridge.py
