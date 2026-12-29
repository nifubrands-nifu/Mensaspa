# MensaSpa

A cloud-only spa ERP and POS on Laravel 12, built on the MensaOS look and feel: the same navy and pink brand, the same PIN pad, the same tile-and-ticket till. There is **no separate back office server**: the till, the appointment book, online booking and the back office are one application.

## What is in it

| Area | What it does |
|---|---|
| **Till (POS)** | Coloured category tiles, services with several durations, retail products, ticket with per-line therapist, discounts, tip, service charge, tax, hold/resume, split payments, receipts |
| **Payments** | Cash, card terminal (approval code), **M-Pesa (Daraja STK)**, **Airtel Money**, **Pesapal** (cards, mobile money, bank), **loyalty points**. Pending payments are polled, called back by webhook, and reconciled by the scheduler. Refunds recorded with reasons |
| **Shifts** | Till shift with opening float, paid in/out, no-sale, expected cash, count, variance, Z report. Staff clock in/out kiosk (`/clock`), attendance corrections, weekly schedules, time off, staff rota |
| **Appointments** | Day book by therapist, conflict checks (staff hours, time off, buffers, rooms), move, check in to a ticket, no-show, cancel, deposits, reminders |
| **Online booking** | `/book`: choose treatments, therapist or "any", day and time, details, optional deposit by M-Pesa/Airtel/card, email and SMS confirmation, guest cancellation link |
| **Commission** | Per staff, per service: rate on the person's own service > the service > the person's default > the business default. Percent or fixed. Tips and service charge shared by who served. Reversed by refunds |
| **Staff pay** | Commission-only, salary, salary + commission, hourly. Payouts with payslips, bonuses, deductions, advances, paid from the till or outside it |
| **Expenses** | Categories, receipts, approval, paid-from-till |
| **Inventory (spa style)** | Retail and consumables, reorder alerts, receiving with moving-average cost, counts, damage, and **treatment recipes** that take consumables off stock when a service is paid |
| **Loyalty** | Points per spend, redeem as payment, tiers with multiplier and standing discount, welcome and birthday bonus, manual adjustments, full ledger |
| **Reports** | Sales by day/service/category/staff/payment, commission, appointments and utilisation, clients, loyalty, inventory, stock movements, shifts, hours, expenses, payouts, profit and loss, all with CSV |
| **Control** | Editable roles, per-person exceptions, supervisor PIN overrides, lockout, idle lock, office-network limit, audit trail |
| **Communications hub** | Africa's Talking SMS and WhatsApp (Meta Cloud API) together: automatic booking confirmations, reminders, thank-yous, birthdays, staff and supplier notices, inbox, templates, campaigns, opt-outs, delivery tracking, WhatsApp-then-SMS fallback |
| **KRA eTIMS** | OSCU integration: device initialisation, code sync, item registration, numbered invoices and credit notes, retry queue, QR on receipts |
| **M-Pesa** | STK push at the till and for deposits, C2B paybill/till reconciliation, **B2C wage payouts** with timeout handling |
| **Wages** | Kenyan PAYE, NSSF, SHIF and housing levy (editable rates), maker-checker approval, payslips, bank file, statutory returns |
| **Purchasing** | Reorder suggestions, purchase orders with approval, send to supplier, goods received (with or without an order), supplier bills and payments, stock counts |
| **Paired devices** | Only paired devices open the system. A manager makes a six-digit code (or QR) for a till, a staff phone (optionally tied to one person), a manager computer or a wall screen. Removing a device locks it out at once |
| **Staff portal (phones)** | Clock in and out in one tap (or by simply signing in), breaks, hours and lateness, own bookings (upcoming and previous), rota, commissions and payouts, clients served, optional messaging to those clients through the central SMS/WhatsApp, own ratings, leaderboard |
| **Timed treatments** | Start and Stop at the till or on the therapist's phone, countdown, warning before time is up, extra time added to the bill on request (with a check against the next booking), live room board |
| **Sections and rooms** | Sections contain rooms; occupancy now, booked versus actually used, top services, most booked therapists, busiest hours per section |
| **Leaderboard** | Top earners today, this week and this month (earnings, sales, treatments, rating), on the back office, on phones and on a wall screen |
| **Customer feedback** | A link in the thank-you message and a QR on the receipt: stars for the visit, each treatment and each therapist, plus a comment. Low ratings alert managers |
| **Product use and yield** | Each service has a recipe; the therapist records what was really used at the till; stock follows the real amount; yield, per-therapist and margin reports |

## Install

```bash
composer install
cp .env.example .env        # set DB_* and APP_URL (https in production)
php artisan key:generate
php artisan migrate --seed  # owner, roles, message templates, tiers, expense categories
php artisan db:seed --class=DemoSeeder   # optional: a sample spa with 45 days of history (takes a minute; not for production)
php artisan storage:link
php artisan serve
```

**First run:** the system only opens on paired devices. Open `/pair` on your computer and pair it as the owner (this is allowed only while no device is paired yet), or run `php artisan devices:code` and type the code at `/pair`. Then add tills, staff phones and screens under Back office > Paired devices.

Sign in at `/login` with the owner email and password printed by the seeder (default `owner@mensaspa.test` / `ChangeMe-2026!`, PIN `1234`). **Change them first.**

One cron line keeps everything moving (it also runs the queue, so SMS and WhatsApp send without a separate worker):

```
* * * * * cd /path/to/mensaspa && php artisan schedule:run >> /dev/null 2>&1
```

For heavier use run `php artisan queue:work` under Supervisor as well.

## Connecting the outside services

Everything is set in the back office, not in files. Every provider needs your own account.

| Service | Where | Notes |
|---|---|---|
| **M-Pesa STK, B2C, C2B** | Payments > M-Pesa | Daraja keys and shortcode for STK. For wages add the B2C shortcode, initiator name, initiator password and Safaricom's public certificate (or a ready security credential). Press **Register paybill/till URLs** for C2B. Callback addresses look like `/api/cb/...` because Safaricom refuses addresses containing "mpesa". Needs public HTTPS |
| **Africa's Talking SMS** | Communications > Connect | Username (use `sandbox` to test), API key, optional sender ID. Paste the three callback addresses shown into the AT dashboard for delivery reports, replies and opt-outs |
| **WhatsApp (Meta)** | Communications > Connect | Permanent token, phone number ID, WABA ID, app secret and a verify token. Set the callback address in Meta and subscribe to `messages`. Business-started messages need templates Meta has approved: enter each template's name under Templates and list its placeholders in order |
| **KRA eTIMS** | KRA eTIMS | PIN, branch ID, OSCU device serial. Press Initialise, Sync codes, choose a classification code for each item, Register items. Start in the **sandbox** |
| **Airtel, Pesapal** | Payments | As before |

## Nothing here has been run

This codebase was written without a PHP runtime, so it has **not been executed, migrated or tested**. Expect small fixes on the first run. In order:

1. `composer install && php artisan migrate --seed`, then read any error.
2. `php artisan test` (totals, commission, loyalty, refunds, statutory deductions and product usage have tests).
3. Click through: sign in, open a shift, sell a treatment with cash, record products used, check Reports, create a booking, book online, run a refund.
4. **Every external integration was written from the provider's published documentation and must be proven in its sandbox before real money or real tax invoices:** M-Pesa (Daraja sandbox, including B2C), Africa's Talking sandbox, WhatsApp test number, and **KRA eTIMS sandbox plus KRA's own certification**. eTIMS field names and codes are the likeliest thing to need adjusting.
5. Payroll rates are the 2026 Kenyan figures at the time of writing (NSSF 6% to a 108,000 ceiling, SHIF 2.75% with a 300 minimum, housing levy 1.5%, PAYE bands with 2,400 relief). They are editable in Settings and **must be checked with your accountant**.

## Upgrading an existing database

New permissions are not added to roles you already have. After migrating, open Access and roles and tick what each role should get (for example `sessions.run`, `clients.served`, `leaderboard.view`, `devices.manage`). A fresh install gets sensible defaults.

## Where things live

- `app/Services`: the business rules (totals, commission, usage, loyalty, shifts, payroll, wages, purchasing, inventory, availability, reports).
- `app/Services/Comms`: messaging. `app/Services/Etims`: KRA. `app/Payments`: one class per payment method.
- `app/Admin/Resources`: plain lists and forms in the back office are described as data and rendered by one controller.
- `resources/views`, `public/js`, `public/css/spa.css`: Blade screens, the till (`sale.js`), the appointment book, online booking.

## Decisions you should know about

- **Money is integer cents** everywhere. Rounding is half-up; the bill can round down to a whole currency unit (setting). VAT applies to the service charge by default.
- **Commission** is worked out on the price after discounts and without tax. Salaried and hourly staff earn tips and service-charge shares, not per-sale commission.
- **Approvals:** going over a role's discount, refund or price-change limit asks for a supervisor PIN instead of refusing. The supervisor needs the permission and "approvals.grant".
- **Wage payments move money once.** A payout with an M-Pesa attempt in flight, or timed out, cannot be sent again until a person checks the M-Pesa statement and says it was or was not paid. B2C pays whole shillings.
- **Product use:** the recipe is copied onto each treatment as the usual amount. The therapist can change it at the till; a difference over the alert percentage needs a reason. Stock comes off by the recorded amount when the sale is paid. You can require confirmation before payment (Settings).
- **Messages** never go to someone who said STOP. WhatsApp free text is only used inside the 24-hour window the client opened; otherwise an approved template, else SMS.
- **eTIMS** sends each paid sale as a numbered invoice (the same number is reused on retry), and a fully refunded sale as a credit note. Partial refunds need a manual credit note. Goods stock is not sent to KRA, only services and sales.
- **PINs** are stored as an HMAC with `APP_KEY`. Wrong PINs from one device slow down; accounts lock after repeated email failures.
- **Devices:** a staff phone tied to one person only accepts that person's PIN. The cookie that identifies a device is encrypted and the server stores only a hash of it. Clearing browser data un-pairs a phone.
- **Timers:** stopping a timer records the real minutes; paying is blocked while a timer runs. Extra time becomes its own bill line, so commission follows it. Running over the next booking needs a supervisor PIN.
- **Leaderboard:** earnings are commission, tips and service-charge shares. Hide the money figures in Settings if you prefer ranks only.
- Not included: gift cards, treatment packages, multi-branch, thermal printer support (receipts print through the browser), M-Pesa reversals, eTIMS purchase and stock-master submission, two-factor sign-in.
