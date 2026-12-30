#!/bin/bash
set -euo pipefail
cd "$(dirname "$0")"
read -r -p 'MensaSpa HTTPS site URL (e.g. https://spa.example.com): ' CLOUD
read -r -p 'Printer device UID from Back Office: ' UID
read -r -s -p 'Printer bridge bearer token (secret): ' TOKEN; echo
read -r -p 'Exact macOS CUPS printer queue name: ' QUEUE
[ -n "$CLOUD" ] && [ -n "$UID" ] && [ -n "$TOKEN" ] && [ -n "$QUEUE" ] || { echo 'All values are required.'; exit 1; }
DIR="$HOME/Library/Application Support/MensaSpa Printer Bridge"; mkdir -p "$DIR"
cp ./mensaspa-cloud-printer-agent.py "$DIR/agent.py"; chmod 700 "$DIR/agent.py"
cat > "$DIR/config.env" <<EOF
MENSA_SPA_CLOUD_URL=$CLOUD
MENSA_SPA_DEVICE_UID=$UID
MENSA_SPA_BRIDGE_TOKEN=$TOKEN
MENSA_SPA_CUPS_PRINTER=$QUEUE
EOF
chmod 600 "$DIR/config.env"
PLIST="$HOME/Library/LaunchAgents/com.mensaspa.cloud-printer-bridge.plist"; mkdir -p "$(dirname "$PLIST")"
cat > "$PLIST" <<EOF
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0"><dict><key>Label</key><string>com.mensaspa.cloud-printer-bridge</string><key>ProgramArguments</key><array><string>/bin/bash</string><string>-lc</string><string>set -a; source "$DIR/config.env"; set +a; exec /usr/bin/python3 "$DIR/agent.py"</string></array><key>RunAtLoad</key><true/><key>KeepAlive</key><true/><key>StandardOutPath</key><string>$DIR/agent.log</string><key>StandardErrorPath</key><string>$DIR/agent.log</string></dict></plist>
EOF
launchctl bootout "gui/$(id -u)" "$PLIST" >/dev/null 2>&1 || true
launchctl bootstrap "gui/$(id -u)" "$PLIST"
echo 'Installed and started. Agent runs in background at login and restarts after failure.'
echo "Log: $DIR/agent.log"
