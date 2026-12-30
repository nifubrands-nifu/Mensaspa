# MensaSpa Mac GUI Printer Bridge Installer

## Customer installation (no Terminal)
1. Download the **signed and notarized** MensaSpa Cloud Printer Bridge installer from your MensaSpa Back Office/support portal.
2. Open the DMG, drag `MensaSpa Cloud Printer Installer.app` to Applications, then double-click it.
3. Enter the cloud HTTPS URL, Printer Device UID, bridge token, and exact macOS printer queue name in the native dialogs.
4. The installer stores the agent and private config under `~/Library/Application Support/MensaSpa Printer Bridge`, registers a per-user LaunchAgent, starts it immediately and restarts it at login/failure.
5. View logs at `~/Library/Application Support/MensaSpa Printer Bridge/agent.log`.

## Release signing and notarization (developer / one-time release process)
The source bundle is unsigned. Apple Developer ID signing and notarization must be performed by the publisher on macOS with a valid Developer ID Application certificate and App Store Connect notarization credentials. Do not distribute an unsigned build as a production installer; unsigned/quarantined apps may be blocked by Gatekeeper and require manual security approval.

Example release steps on a signing Mac (replace identity and credential profile):
```bash
APP="tools/mac-printer-bridge/MensaSpa Cloud Printer Installer.app"
IDENTITY="Developer ID Application: Your Company (TEAMID)"
codesign --force --deep --options runtime --timestamp --sign "$IDENTITY" "$APP"
codesign --verify --deep --strict --verbose=2 "$APP"
 ditto -c -k --keepParent "$APP" MensaSpa-Cloud-Printer-Installer.zip
xcrun notarytool submit MensaSpa-Cloud-Printer-Installer.zip --keychain-profile "MensaSpaNotary" --wait
xcrun stapler staple "$APP"
spctl --assess --type execute --verbose=2 "$APP"
```
For customer delivery, place the notarized app in a DMG and sign/notarize the DMG too where required by your distribution policy. Developer signing credentials are never included in this project ZIP.

## Implementation notes
- Uses native macOS dialog prompts, not Terminal interaction.
- Installs a user LaunchAgent, not a privileged LaunchDaemon; no administrator password is requested.
- Agent only makes outbound HTTPS calls and submits raw receipt data to the selected CUPS queue.
- Requires Python 3 and a printer configured in macOS Printers & Scanners (CUPS `lp` command available).
- To uninstall, unload `gui/$(id -u)/com.mensaspa.cloud-printer-bridge`, then remove the plist and `~/Library/Application Support/MensaSpa Printer Bridge` from the user's account. A future signed GUI uninstaller can automate this.
