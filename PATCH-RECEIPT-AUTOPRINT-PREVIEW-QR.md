MensaSpa receipt patch

Changes:
- POS now dispatches a receipt immediately after an order reaches paid status, including when a pending payment is confirmed by polling.
- Dispatch uses the existing configured active default receipt printer and existing ESC/POS receipt builder, including feedback and eTIMS QR codes and logo raster handling.
- Printing errors are reported without rolling back a successful payment; the Paid dialog provides a retry.
- Receipt page no longer submits a second automatic print when opened.
- Receipt template editor now includes a visible sample preview with live paper-width, footer and feedback-QR visibility controls.
- Feedback QR is given a larger receipt footprint to match the supplied reference.

After replacing files: run `php artisan optimize:clear`, verify Printer Setup has one active default receipt printer, and complete a small test sale. This patch cannot verify physical printer output on your workstation. PNG raster printing requires PHP GD on the Laravel server.
