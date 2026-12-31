# MensaSpa WhatsApp Meta template submission pack

These are concise transaction-specific drafts. The already-approved booking_confirmation retains the named variables Meta approved; all templates use named placeholders (for example, {{customer_name}}) with lowercase letters, underscores, or numbers only. Submit each new template in WhatsApp Manager with the exact body, English language, category Utility unless noted, and realistic samples for every variable. Approval is not guaranteed; Meta decides the final category/status. Keep promotional messages separate and submit them as Marketing.

## Booking confirmation (existing approved template: `booking_confirmation`)
**Body:**
Your {{services}} Booked on {{date}} at {{time}} with {{staff}}. Ref {{ref}}. Manage it: {{link}}. For Further assistance call us on 07223344667.

**Named variable samples:**
- services — Swedish Massage
- date — 14 January 2027
- time — 10:30 AM
- staff — Jane Wanjiku
- ref — MSP-10482
- link — https://example.com/bookings/MSP-10482

## Booking reminder — `booking_reminder` (Utility)
Reminder: your {{services}} booking is on {{date}} at {{time}}. Manage your booking: {{link}}. For help call us on 07223344667.

Samples: Swedish Massage; 14 January 2027; 10:30 AM; https://example.com/manage/MSP-10482

## Rescheduled booking — `booking_rescheduled` (Utility)
Your booking {{ref}} has been rescheduled to {{date}} at {{time}}. View details: {{link}}. For help call us on 07223344667.

Samples: MSP-10482; 15 January 2027; 11:00 AM; https://example.com/manage/MSP-10482

## Booking cancelled — `booking_cancelled` (Utility)
Your booking {{ref}} for {{date}} at {{time}} has been cancelled. For assistance call us on 07223344667.

Samples: MSP-10482; 14 January 2027; 10:30 AM

## Deposit received — `deposit_received` (Utility)
We received your deposit of {{amount}} for booking {{ref}}. Your appointment is on {{date}} at {{time}}. For help call us on 07223344667.

Samples: KES 1,000; MSP-10482; 14 January 2027; 10:30 AM

## Deposit pending — `booking_pending` (Utility)
Your booking for {{date}} at {{time}} is awaiting a deposit of {{deposit}}. Complete payment here: {{link}}. For help call us on 07223344667.

Samples: 14 January 2027; 10:30 AM; KES 1,000; https://example.com/pay/MSP-10482

## Customer feedback — `visit_feedback` (Utility, sent after completed visit)
Your visit to {{business}} is complete. Share feedback here: {{feedback_link}}. For help call us on 07223344667.

Samples: MensaSpa; https://example.com/feedback/MSP-10482

## Staff booking notice — `staff_booking_notice` (Utility)
New booking assigned to you: {{client}} booked {{services}} on {{date}} at {{time}}. Ref {{ref}}.

Samples: Mary Njeri; Swedish Massage; 14 January 2027; 10:30 AM; MSP-10482

## Staff booking update — `staff_booking_update` (Utility)
Booking {{ref}} for {{client}} was updated: {{change}}. New schedule: {{date}} at {{time}}.

Samples: MSP-10482; Mary Njeri; rescheduled; 15 January 2027; 11:00 AM

## Staff payment — `staff_payment_notice` (Utility)
Your staff payment of {{amount}} for {{period}} has been processed by {{method}}. Ref {{reference}}.

Samples: KES 8,500; 1–15 January 2027; bank transfer; PAY-2081

## Session ending — `session_ending_notice` (Utility)
Your session with {{client}} ({{service}}) in {{room}} ends in {{minutes}} minutes, at {{time}}.

Samples: Mary Njeri; Swedish Massage; Room 2; 10; 11:00 AM

## Session time up — `session_time_up` (Utility)
Your scheduled session with {{client}} ({{service}}) in {{room}} has reached its end time.

Samples: Mary Njeri; Swedish Massage; Room 2

## Extra time request — `session_extension_request` (Utility)
Therapist {{therapist}} requested {{minutes}} extra minutes for {{client}} in {{room}}. Review on the room board.

Samples: Jane Wanjiku; 15; Mary Njeri; Room 2

## Customer rating alert — `customer_rating_alert` (Utility)
A customer gave a rating of {{overall}} out of 5. Customer: {{client}}. Therapist: {{staff}}. Review: {{link}}.

Samples: 2; Mary Njeri; Jane Wanjiku; https://example.com/admin/feedback/402

## Low stock alert — `stock_low_alert` (Utility)
Stock alert: {{count}} item(s) are below the reorder level. Items: {{items}}.

Samples: 3; Massage oil, towels, body lotion

## Purchase order — `purchase_order_notice` (Utility)
Purchase order {{number}} from {{business}}: {{items}}. Total {{total}}. Required by {{expected}}. Please confirm receipt.

Samples: PO-104; MensaSpa; Massage oil x 10; KES 12,000; 20 January 2027

## PDF customer receipt — `customer_pdf_receipt` (Utility, document header)
**Header:** Document (PDF). During submission upload a clean sample PDF receipt with dummy customer/order details, not real customer data.

**Body:**
Your MensaSpa receipt for order {{order_number}} is attached as a PDF. View online: {{receipt_link}}. For help call us on 07223344667.

Samples: MSP-10482; https://example.com/receipt/sample

This template uses a document header and is sent by the POS as a document-header template, so it can be used outside the 24-hour customer service window once Meta approves it. The PDF URL must be HTTPS and accessible to Meta. The template name is configured in code as `customer_pdf_receipt` and language as `en`.

## Marketing templates (submit as Marketing, not Utility)

### Birthday — `birthday_greeting`
Happy birthday from {{business}}!

Sample: MensaSpa

### Rebooking reminder — `rebook_nudge`
Your next visit to {{business}} can be booked here: {{link}}.

Samples: MensaSpa; https://example.com/book

## Submission checklist
- Create each template using the exact lowercase name shown, and select English (`en`).
- Use named placeholders exactly as written in each body, such as `{{services}}` or `{{receipt_link}}`. Names must contain lowercase letters, underscores, and numbers only; no spaces inside braces.
- In WhatsApp Manager, provide a sample value for every named placeholder, using the exact placeholder name and matching the order shown in the body.
- Supply realistic sample values for every variable.
- Keep booking/payment/session alerts as Utility and birthday/rebooking as Marketing.
- For `customer_pdf_receipt`, choose a Document header and upload a dummy sample PDF for review.
- Wait for Approved status before sending. Meta may reject or recategorize a template; this guide is a compliance-oriented draft, not a promise of approval.
