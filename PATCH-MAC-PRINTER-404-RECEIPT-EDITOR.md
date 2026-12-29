MensaSpa hotfix: macOS printer registration 404 + receipt editor

What changed
- Added stable /admin/printers GET and POST endpoints and moved the printer registration form to POST /admin/printers.
- Kept the previous /admin/devices/printers endpoints for compatibility.
- Added a dedicated Receipt Template Editor at /admin/receipt-template with a visible Tools navigation item.
- Added save handling for template text, footer, logo visibility, tax PIN visibility, header alignment and paper width.
- Kept the existing macOS local bridge discovery endpoint unchanged. Printer discovery is a workstation-to-local-bridge request; saving a printer is a separate authenticated browser-to-Laravel request.

Deploy
1. Back up the current MensaSpa application and database.
2. Replace application files with this patch, preserving .env and uploaded storage files.
3. From the Laravel project root run:
   php artisan optimize:clear
   php artisan route:clear
   php artisan config:clear
   php artisan view:clear
   php artisan route:list --path=admin/printers
   php artisan route:list --path=admin/receipt-template
4. Sign in as an account with Settings management permission.
5. Open Tools → Printer Setup. Add a printer; the form now submits to /admin/printers.
6. Open Tools → Receipt Template Editor to configure the receipt.

If a 404 remains
- Check the failed request URL in browser Developer Tools → Network. It should be POST /admin/printers (or the previous POST /admin/devices/printers route).
- If the 404 is returned by a reverse proxy or web server rather than Laravel, verify that all POST requests are routed to public/index.php and that the app document root is the Laravel public directory.
- If Laravel shows a 404, check route:list output and confirm the logged-in user has settings.manage permission; permission failures should normally be 403, not 404.

Validation
- PHP syntax checks passed for the changed route and controller files.
- Laravel route:list confirms the new printer and receipt-template endpoints.
- Actual MacBook printer output still requires testing with the target printer and local bridge running.
