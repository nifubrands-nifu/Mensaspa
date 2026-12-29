# MensaSpa Windows Printer Bridge

This optional workstation helper lets the Printer Setup page discover printers installed in Windows and submit a real test document to the selected Windows spooler queue.

## Requirements
- Windows 10/11 or Windows Server with the PrintManagement PowerShell module.
- The printer must already be installed in Windows and visible in **Settings → Bluetooth & devices → Printers & scanners**.
- Windows PowerShell 5.1 or later.

## Start
1. Open the MensaSpa page in the same Windows workstation/browser that has the installed printer.
2. Double-click `Start-MensaSpa-PrinterBridge.bat`.
3. Enter the exact origin shown in the browser address bar, without a trailing slash. Examples: `http://mensaspa.test`, `http://127.0.0.1:8000`, or `https://spa.example.com`.
4. Keep the bridge window open while using printer discovery/testing.
5. In **Admin → Tools → Printer Setup**, choose **Windows spooler**, click **Discover installed Windows printers**, select the printer, and save.

The bridge binds only to `127.0.0.1` and rejects browser requests whose Origin does not exactly match the configured origin. It exposes printer listing, test-document and bounded plain-text receipt operations; it does not accept arbitrary shell commands or execute submitted content.

A successful test or print response means the job was submitted to the Windows spooler. It does not prove that paper physically emerged from the printer.


## Troubleshooting
- Enter only the site origin, not a page path. For example, if the browser URL is `http://localhost/mensaspa/admin/devices/printers`, enter `http://localhost` (include the port if one is present).
- If the site is hosted on HTTPS, keep the bridge window open and allow the browser's local-network permission prompt for MensaSpa if shown. The bridge now answers Chromium Private Network Access preflights.
- Open `http://127.0.0.1:17891/printers` directly in the same browser to check whether the service is listening. A direct navigation may return an origin warning because it has no `Origin` header; the meaningful test is the Discover button from MensaSpa.
- If the bridge reports that the port is already in use, close the old bridge window before starting it again.
- In the Laravel project directory run `php artisan optimize:clear` and `php artisan route:list --path=admin/devices/printers` after updating files.

For a receipt with the MensaSpa logo and full visual layout, use Browser print on the receipt page. The bridge's plain-text job does not rasterize the logo.
