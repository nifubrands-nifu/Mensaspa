# Mac CUPS printer discovery and 404 fix

This patch restores a first-class `mac_cups` printer driver and lets the Back Office discover installed Mac queues from the local MensaSpa bridge at `http://127.0.0.1:17891/printers`. It adds queue selection (no manual typing), refresh, queue-name persistence, and local bridge test printing.

The cloud Laravel server cannot directly access a customer's Mac CUPS service. Therefore the Mac test action runs in the browser against the loopback bridge; the server-side driver registry returns an explanatory error rather than attempting an invalid cloud/local request. A 404 from `127.0.0.1:17891/printers` means the local bridge version/process is not serving that route or the page is being opened on a different machine; update/start the included `mensaspa-printer-bridge.py` on the same Mac.

Deployment: replace the controller, driver registry, and printer Blade view; then `php artisan optimize:clear`. No migration required. Ensure `mac-printer-bridge` local service is running on the Mac and browser permits the local bridge connection.
