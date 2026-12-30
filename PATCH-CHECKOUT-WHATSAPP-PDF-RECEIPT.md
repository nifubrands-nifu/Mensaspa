# Checkout WhatsApp PDF Receipt Patch

## Feature
The paid-sale confirmation in POS now includes **WhatsApp PDF** alongside **Print receipt**. Cashier enters the recipient's WhatsApp number in international format (digits only, e.g. `2547XXXXXXXX`). The server rejects unpaid orders and validates the number, renders the existing branded receipt view as a PDF, then sends it as a WhatsApp document using Meta WhatsApp Cloud API.

## Customer links
The message caption includes a receipt webpage link, Customer Wallet link when the customer has a wallet, and Review & Feedback link when feedback is enabled. The PDF receipt itself includes the configured receipt branding, line items, payments, eTIMS details, feedback QR and wallet QR where applicable.

## Setup / deploy
1. Deploy source and run `composer install` so Dompdf (`dompdf/dompdf`) is installed.
2. Ensure WhatsApp Cloud API is configured under Back Office → Communications → Settings with a valid token and Phone Number ID.
3. Verify the business domain is HTTPS and reachable by Meta, because Meta fetches the PDF from a time-limited signed URL.
4. Ensure `storage/app/receipt-share` is writable by the Laravel application. Files are named randomly and served only through a signed URL that expires after 7 days.
5. Test with a paid order and a WhatsApp test recipient. Check Communications message log for send/failure status.

## Security / behavior
- Authenticated POS staff with `pos.sell` permission can initiate sending.
- The public PDF download requires a valid Laravel signed URL and a paid order.
- Receipt message attempts are logged in the existing `messages` table, with order/customer/staff, provider message ID, result and signed document URL.
- Sending is opt-in per checkout; it does not auto-message customers.
- Meta may refuse document URLs or delivery if WhatsApp account/template/recipient rules apply; errors are returned to the POS.
- The receipt PDF is rendered in A4 for readability, while the existing HTML receipt remains thermal-width for direct printing.
