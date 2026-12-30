# Gift Card M-Pesa and POS Redemption Upgrade

## What changed
- Customer wallet gift-card purchases create a pending gift card and a linked `gift_card` payment, then send a Daraja STK Push to the buyer's supplied/default M-Pesa phone.
- Gift cards are issued with a spendable balance only after the generic payment callback/status reconciler independently verifies provider success. The issue ledger transaction and activation run in a transaction under a row lock and are idempotent on the payment/card state.
- Provider callback receipt is retained only when a provider status query confirms success.
- Manual Back Office confirmation cannot manually mark an M-Pesa STK gift-card purchase paid; other offline tender types retain the manager-confirmed workflow.
- POS Payment modal includes Gift Card / Scan. Barcode/QR scanners in keyboard-wedge mode can enter the code into the focused code field; wallet cards now display a QR containing the gift-card code.
- POS API lookup returns current status/balance and recent ledger entries. Redemption is atomic with order payment and ledger update, supports partial value, rejects inactive/expired/overdrawn cards, and applies against only the sale amount due.
- Gift-card redemption creates a succeeded POS payment so cash/card/M-Pesa can be used to settle the remaining balance (split tender).
- Idempotency keys prevent replaying a redemption; the card/order row locks and DB uniqueness protect against racing requests and duplicate deductions.
- Customer wallet shows sent card payment attempts and card transaction history.

## Apply
1. Back up code and database.
2. Deploy the updated source while retaining `.env` and uploaded storage.
3. Run `php artisan migrate` and `php artisan optimize:clear`.
4. Configure/enable M-Pesa Daraja under Admin > Payments, with a public HTTPS callback URL.
5. Test in Daraja sandbox with a registered test phone before enabling live purchases.

## POS endpoints
- `POST /api/gift-cards/lookup` with `{ "code": "GC-..." }`
- `POST /api/orders/{order}/gift-cards/redeem` with `{ "code": "GC-...", "amount": 25.00, "idempotency_key": "..." }`; omit amount to redeem up to the order due/card balance.

## Important deployment tests
- STK initiated / canceled / timed out / provider callback success / callback duplicate / status reconciler success.
- Confirm card remains pending until Daraja verification; verify one issue ledger entry only.
- Redeem exact, partial, split tender, exhausted, expired, pending, wrong-code, over-balance, over-sale, duplicate idempotency key, and two concurrent redemption attempts.
- A QR/barcode scanner must be configured to type the card code into the POS focused input. Camera scanning is not implemented as a separate browser camera workflow.
- Full Laravel integration tests and live Safaricom tests require installed Composer dependencies, database, credentials, public callback access, and device/tenant environment.

## Customer scans POS QR checkout (camera-less POS support)
- POS payment method now offers **Customer scans POS QR** and **Enter code at POS**.
- QR mode creates an order-bound, random, five-minute checkout session. The QR contains only the secure session URL; it does not contain the gift-card code, balance, or customer details.
- Customer scans with their own phone, enters the gift-card code and amount, and authorizes the payment. The customer page verifies card state/balance before accepting, but POS consumption performs the authoritative validation again under the existing order/card locks.
- POS polls the session and consumes the approved amount through the existing idempotent redemption endpoint. Partial gift-card tender leaves the sale due open for cash/card/M-Pesa split tender.
- Manual mode allows cashier barcode scanner keyboard-wedge input or typing the gift-card code and amount.
- QR session code is encrypted at rest, token stored as SHA-256 hash, expires after five minutes, and can only be consumed against the order that created it.
- New migration: `2026_12_30_000003_gift_card_checkout_sessions.php`.
