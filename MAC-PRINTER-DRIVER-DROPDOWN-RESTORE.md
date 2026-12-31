# Restore macOS Printer Bridge Driver in Back Office

This patch restores the missing `mac_cups` printer driver option in Admin → Tools → Printer Setup → Add or update a printer.

## Configuration
1. Deploy the updated source and clear Laravel caches (`php artisan optimize:clear`).
2. Open Printer Setup and select **macOS Printer Bridge (CUPS queue)**.
3. Enter the exact CUPS queue name from the Mac (`lpstat -p` or System Settings → Printers & Scanners).
4. Save the printer. Keep its device UID and bridge token aligned with the Mac Cloud Agent configuration.
5. The Mac Cloud Agent must be running and configured to poll this printer device UID and print to that exact queue.

## Scope / important note
This restores the Back Office driver option and validation/API authorization for Mac bridge devices. It does not add browser-based queue discovery from the cloud server (cloud cannot inspect a customer's Mac CUPS queues), nor does it change the agent's local CUPS configuration. The agent must be configured locally with the queue name.
