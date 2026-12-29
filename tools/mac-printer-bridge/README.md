# MensaSpa macOS Printer Bridge

Discovers printers registered with macOS CUPS and submits a test document to the selected queue. Run it on the Mac where the printer is installed.

## Requirements
- macOS with CUPS (standard on macOS).
- Printer installed and visible in **System Settings → Printers & Scanners**.
- Python 3 available as `python3`.

## Start
1. Open MensaSpa in a browser on the same Mac that has the printer installed.
2. In Finder, open `tools/mac-printer-bridge` and double-click `Start-MensaSpa-PrinterBridge.command`. If macOS blocks it, right-click and choose **Open**, then confirm.
3. Enter the exact website origin, without a path or trailing slash. Examples: `http://mensaspa.test`, `http://localhost:8000`, `https://spa.example.com`.
4. Keep the Terminal window open.
5. In MensaSpa → Admin → Tools → Printer Setup, choose **macOS printer (select installed printer)** and click **Discover installed printers**.
6. Select the printer and save. Use **Test / print** to submit a test document.

The bridge binds only to `127.0.0.1:17891`, checks the exact configured browser origin, and exposes only printer listing and a fixed test-document operation. A successful response means macOS CUPS accepted the job; it does not confirm physical output.

## Troubleshooting
- Confirm the printer appears in System Settings → Printers & Scanners.
- Keep the Terminal bridge window open.
- Enter the origin exactly as shown in the browser address bar, including scheme and port, but omit the path.
- If port 17891 is already in use, stop the other MensaSpa bridge before starting this one.
- If macOS blocks the `.command` file, right-click → Open.
