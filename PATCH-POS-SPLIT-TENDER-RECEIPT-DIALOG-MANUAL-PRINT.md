# POS split tender and receipt follow-up patch

Applied to the latest MensaSpa source plus the previous receipt branding / cloud printer bridge / Mac GUI installer work.

## Payment behavior
- The payment API already records each tender separately against the same order and allows a partial amount. The cashier can take a partial payment and then choose another enabled method for the remaining balance (cash + card, cash + M-Pesa, gift card + cash, etc.).
- The POS cash form now automatically reduces the cash amount applied to the bill when the tendered cash is below the current due amount. The cashier sees the applied cash and remaining balance, and can proceed to collect the remainder with another payment method.
- Cash change remains based on cash tendered minus the cash amount applied. The backend still validates that tendered cash is not less than the payment amount.
- No schema migration is required for split tender; existing `payments` rows represent each payment method/tender on the same order.

## Paid / print-receipt dialog disappearing
- The payment modal close handler redirected to `/pos/sale` when an order had just reached `paid`.
- Completion code closed the payment modal before rendering the Paid dialog, so its close handler could immediately navigate away and destroy the print prompt.
- Added a transition flag to suppress that redirect while the Paid dialog is being presented. Closing the Paid dialog or selecting New sale still navigates to a fresh sale.

## Manual receipt printing
- The Paid dialog now has **View / Print receipt** (opens the receipt HTML with Browser print and Send to configured printer actions) and **Send to printer** (cloud/local configured printer dispatch).
- The existing ticket Print action opens `/receipt/{order}` and the client visit history links to the receipt, so staff can re-open a past order and print again after the post-payment dialog is gone.
- Receipt print failures do not reverse payment; staff can retry from the receipt page.

## Checks
- `node --check public/js/sale.js` passed.
- Backend payment flow reviewed: `PaymentService::start()` accepts partial `amount`, validates cash tendered, and `OrderService::afterPayment()` sums succeeded payment rows before finalizing the order. The cashier can take successive tenders until the due balance is covered.
- Runtime/browser checkout and real printer tests require the deployed Laravel environment and configured payment/printer devices; they were not performed in this environment.
