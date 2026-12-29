# MensaSpa Customer Wallet & Gift Cards Patch

## Included
- Customer wallet routes and mobile-first branded wallet page.
- Wallet link generated for customers enrolled through the existing loyalty signup flow.
- First-use phone verification with a six-digit, ten-minute OTP; the verified customer ID is retained in the browser session.
- Wallet invitation and OTP messages use the existing communications queue and configured channels.
- Receipt HTML and ESC/POS print paths now include a customer-wallet QR code.
- Wallet displays loyalty point history, tier, visits, upcoming bookings, recent review links, received gift cards, and gift cards sent.
- Gift-card request records include buyer, recipient phone, recipient customer, value, message, and a unique gift code.
- New recipients are created/matched by normalized phone and enrolled so they can receive a wallet invitation.
- Admin > Loyalty > Gift cards allows an authorized staff member to confirm an externally verified payment and activate the gift card. Activation writes a ledger transaction and sends the recipient a notification.

## Install
1. Back up the project and MySQL database.
2. Replace the project files with this build, preserving `.env` and `storage/app/public`.
3. Run:
   ```bash
   php artisan migrate
   php artisan optimize:clear
   ```
4. Confirm `APP_URL` is the public HTTPS domain. Wallet links and QR codes use this URL.
5. Ensure the SMS/WhatsApp integrations are configured under Admin > Communications.

## WhatsApp delivery
The wallet invitation uses the existing communications engine. Meta requires an approved WhatsApp template for outbound messages outside the 24-hour customer-service window. Configure an approved template for `wallet_invitation`, `wallet_otp`, and `gift_card_received` under Admin > Communications > Templates. If WhatsApp cannot be used, the communications engine may fall back to SMS when SMS is enabled and permitted by the customer's preferences/consent.

## Gift card payment boundary
This patch records gift-card purchases as `pending_payment`. An authorized manager confirms payment in Admin > Loyalty > Gift cards after verifying the payment reference, and only then does the card become active and its balance become spendable. It does **not** initiate an M-Pesa STK Push or card checkout from the customer wallet yet. Do not hand over or redeem a pending card. This avoids issuing value before payment is verified.

## Security and operations
- Wallet URLs use 256-bit random bearer tokens stored encrypted, with SHA-256 lookup hashes.
- New browser sessions must verify the customer's phone before wallet contents are shown.
- OTPs are hashed, expire after ten minutes, and are rate-limited at the route.
- Gift card activation is transaction-protected and only applies to pending cards.
- Phone normalization uses the configured communications country code (default Kenya +254).
- Existing customer duplicates are not automatically merged. If duplicate customer records already exist for the same phone, reconcile them before enrolling both.

## Validation
- All PHP source files pass `php -l`.
- ZIP archive integrity is checked after packaging.
- Full Laravel integration tests and live WhatsApp/SMS/payment/printer tests require the target deployment environment and credentials.
