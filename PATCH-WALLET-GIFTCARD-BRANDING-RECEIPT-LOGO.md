# Customer wallet, gift card designer and receipt logo patch

## Included
- Back Office → Loyalty → Wallet & gift card designer: separate customer wallet logo/banner, wallet palette, gift card logo/artwork, gift card palette, heading and message.
- Customer wallet now uses the saved wallet branding. Received gift cards use the gift-card colours, logo, title and message.
- Removed wallet OTP/code delivery and the associated verification screen/route. The wallet uses its existing 256-bit random token URL. Treat the URL as a private credential and do not publish it.
- Removed automatic gift-card code notifications to customer phone numbers. Gift cards are visible in the recipient's wallet after staff confirm payment.
- Gift card recipients must already exist as customer records in Back Office. A missing phone match is rejected with a clear message rather than silently creating a customer.
- Receipt logo can use a dedicated `receipt_brand_logo` setting, falling back to the spa logo and booking logo. Transparent PNG/WebP backgrounds are flattened to white before ESC/POS raster conversion; missing or unreadable images now produce actionable errors rather than silently printing nothing.

## Install
Back up the database and project, replace the application files, then run:

```bash
php artisan optimize:clear
```

No new database migration is required by this patch. Uploaded artwork is stored on the `public` disk, so ensure `storage:link` exists and preserve `storage/app/public` during deployment.

## Receipt logo checks
1. In Back Office → Settings → Portal branding, upload a PNG/JPG/WebP logo (transparent PNG is supported).
2. Confirm the receipt template's **Show business logo** option is enabled.
3. Confirm the PHP GD extension is enabled on the Laravel runtime used by the printer request.
4. Print a receipt. If the printer reports a missing/unreadable image, re-upload the asset and check `storage/app/public/spa-branding` permissions.

This patch does not add automated M-Pesa gift-card checkout or POS gift-card redemption. Gift-card activation still requires the existing authorized Back Office payment confirmation workflow.
