# MensaSpa macOS printer setup addendum

The printer setup page now supports a separate **macOS printer (select installed printer)** driver in addition to Windows spooler.

## macOS workstation setup
1. Install the printer in macOS under **System Settings → Printers & Scanners** and confirm it is available.
2. Open MensaSpa in a browser on that same Mac.
3. Run `tools/mac-printer-bridge/Start-MensaSpa-PrinterBridge.command` (right-click → Open if Gatekeeper prompts).
4. Enter the exact origin from the browser address bar, including scheme and port, with no path or trailing slash.
5. Keep the Terminal window running.
6. In Admin → Tools → Printer Setup, select **macOS printer (select installed printer)**, click **Discover installed printers**, select the queue and save.
7. Use **Test / print** to submit a test document to macOS CUPS.

The helper uses the macOS CUPS commands `lpstat` and `lp`; it does not need a third-party printer driver beyond the one installed in macOS. Python 3 must be available. It listens only on `127.0.0.1:17891` and accepts requests from the exact configured MensaSpa origin.

## Scope and limitations
- Printer discovery and test-document submission are supported on the Mac workstation.
- A successful response confirms submission to the macOS CUPS queue, not physical output.
- This does not yet route live POS receipt jobs from the Laravel server to a Mac workstation. That requires a persistent authenticated workstation agent/job-polling integration.
