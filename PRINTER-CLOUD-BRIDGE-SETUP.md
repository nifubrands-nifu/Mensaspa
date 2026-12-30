# MensaSpa cloud POS: persistent workstation printer bridge

## Architecture
MensaSpa is hosted in the cloud; the cloud server cannot directly access a USB/COM/macOS/Windows printer attached to a customer's computer. For `windows_spooler`, `usb`, and `serial` printer records, the cloud POS now stores the complete ESC/POS receipt as a durable queue job. A local agent makes an outbound HTTPS connection, polls for jobs, writes the raw bytes to its installed printer queue, and acknowledges submission. No inbound firewall port or public workstation IP is required.

## Back Office setup
1. Run the new migration: `php artisan migrate` (creates `printer_bridge_jobs`).
2. Open **Tools → Printer Setup** and add/edit a printer with driver Windows spooler, USB, or Serial and category Receipt printer.
3. Set a unique device UID and a strong random bridge bearer token (at least 24 characters). Save the printer. Store the token in a password manager; it is not sent to the browser's public-facing portal.
4. Set the device active and default for receipts. Confirm the configured Windows printer name or queue is correct.
5. Complete the workstation setup below. A successful POS receipt response means queued, not physically printed. Check bridge agent log and Back Office printer status for the result.

## macOS workstation (GUI installer + LaunchAgent)
1. Install the printer in macOS System Settings → Printers & Scanners and note its exact CUPS queue name. Python 3 and CUPS (`lp`) are required.
2. For customer delivery, use the **signed and notarized** `MensaSpa Cloud Printer Installer.app` in the official DMG. Drag it to Applications and double-click it; no Terminal commands are required for customer setup.
3. Enter the cloud HTTPS URL, printer device UID, bridge token and exact queue name in the native macOS dialogs. The installer validates prerequisites, stores private config with user-only permissions, registers and starts a LaunchAgent, and enables automatic login startup/restart.
4. Logs: `~/Library/Application Support/MensaSpa Printer Bridge/agent.log`. See `tools/mac-printer-bridge/BUILD-MAC-GUI-INSTALLER.md` for the one-time publisher signing/notarization workflow. The ZIP source itself is unsigned; do not distribute it as the production app.

## Windows workstation
1. Install the printer and confirm its exact queue name in Windows Settings → Printers & scanners.
2. Run PowerShell as the signed-in printer user and execute `tools/windows-printer-bridge/Install-MensaSpa-CloudAgent.ps1`.
3. Installer installs pywin32, creates the agent/config in `%LOCALAPPDATA%\MensaSpa Printer Bridge`, registers a logon Scheduled Task and starts it. This is user-session auto-start; it does not install a privileged Windows service.
4. Use Task Scheduler → MensaSpa Cloud Printer Agent to inspect, stop or restart. Agent console/log output can be redirected by your deployment team for diagnostics.

## Security and operational behavior
- The agent only initiates outbound HTTPS to the MensaSpa host; cloud endpoints require the printer-specific bearer token and active device UID.
- Keep the token secret, rotate it by changing the printer configuration and reconfiguring the agent. Use HTTPS with a valid certificate; HTTP cloud endpoints are refused.
- Jobs are queued and acknowledged as submitted to the local spooler, not as confirmed physical paper output. If a bridge claim times out, the server retries the queued job up to five attempts. A failure/ack network interruption may lead to a duplicate print; payment itself is never rolled back by a print failure.
- Network ESC/POS (`escpos_tcp`) remains direct server dispatch. Browser/PDF still use browser output. Serial hardware configuration is stored, but this cloud agent currently dispatches to the configured installed spooler queue; direct raw COM serial support needs a dedicated device-specific agent configuration.
- Test actual logo raster, QR, paper width and cutter behavior on the exact printer model before production use.


## Mac installer security note
The previous `.command` installer required shell/Terminal execution. This patch adds a native-dialog `.app` installer for customer-facing double-click setup. The publisher must sign and notarize the app on macOS with its own Apple Developer credentials before distribution; this project does not contain signing secrets or claim that the generated app is notarized.
