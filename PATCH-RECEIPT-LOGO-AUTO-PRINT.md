# MensaSpa receipt, branding and workstation auto-print patch

## Changes
- Added a shared `branding_asset_url()` resolver for uploaded branding images. It accepts stored `/storage/...` paths, `storage/...` paths, relative storage paths and absolute HTTP(S) URLs.
- Applied the resolver to receipt, receipt editor preview, booking, feedback, login and admin branding previews. PNG, JPG and WebP are supported by the existing upload validator and browser image rendering.
- Improved receipt typography, spacing, item alignment and thermal-width layout.
- Added `receipt_auto_print` setting to the receipt editor. When enabled and an active default receipt printer uses the Windows/macOS local spooler driver, the paid receipt view submits a text receipt to the local bridge at `127.0.0.1:17891` automatically once per receipt per browser session.
- Kept manual browser print and server-side network ESC/POS dispatch available.

## Important printing limitation
The existing Windows and macOS bridge APIs accept plain text and use OS text spooler commands. They do not rasterize HTML/CSS or PNG logos. The receipt preview and browser print show the logo; automatic local-spooler output from this patch is text-only. Full branded thermal output (logo, QR and styled layout) requires adding image/raster receipt support to both local bridges or using an ESC/POS raster-capable driver. Do not represent text-only bridge output as logo-capable printing.

## Setup
1. Deploy the patch files, preserving `.env` and uploaded storage files.
2. Ensure `public/storage` is linked to `storage/app/public` (`php artisan storage:link`).
3. Run `php artisan optimize:clear`.
4. In Tools → Portal branding, upload the PNG logo to Default spa logo, and optionally set separate Booking and Feedback logos.
5. In Tools → Receipt Template Editor, enable automatic printing and save.
6. Configure an active default receipt printer using `windows_spooler` or `mac_spooler` and ensure the local bridge is running on the workstation.

## Validation
PHP syntax checked for changed PHP files. Browser rendering and physical printing require validation on the deployed application and actual printer hardware.
