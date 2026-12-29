<?php

return [
    'name' => env('SPA_NAME', 'MensaSpa'),
    'currency' => env('SPA_CURRENCY', 'KES'),
    'currency_symbol' => env('SPA_CURRENCY_SYMBOL', 'KSh'),

    /*
    |--------------------------------------------------------------------------
    | Roles and permissions
    |--------------------------------------------------------------------------
    | '*' means everything. The owner can still change a person's role in Staff.
    */
    'roles' => [
        'owner' => ['label' => 'Owner', 'perms' => ['*'], 'backoffice' => true, 'needs_clock_in' => false],
        'manager' => ['label' => 'Manager', 'backoffice' => true, 'needs_clock_in' => false, 'max_discount_percent' => 30, 'max_refund_cents' => 2000000, 'perms' => [
            'pos.sell', 'pos.discount', 'pos.void', 'pos.refund', 'pos.price_override', 'pos.no_sale',
            'appointments.view', 'appointments.view_all', 'appointments.manage', 'customers.manage', 'services.manage',
            'staff.manage', 'attendance.manage', 'commissions.view', 'payroll.manage', 'wages.settle',
            'expenses.manage', 'expenses.approve', 'inventory.manage', 'inventory.adjust', 'stock.take',
            'purchasing.view', 'purchasing.manage', 'purchasing.approve', 'purchasing.receive', 'purchasing.pay',
            'usage.record', 'usage.view_all', 'comms.view', 'comms.send', 'comms.manage', 'comms.campaigns',
            'etims.view', 'etims.manage', 'mpesa.reconcile', 'approvals.grant',
            'devices.manage', 'sessions.run', 'sessions.extend', 'sessions.approve', 'rota.team', 'clients.served', 'feedback.view', 'feedback.manage', 'feedback.own', 'leaderboard.view', 'operations.view',
            'loyalty.manage', 'reports.view', 'reports.finance', 'shifts.view_all', 'audit.view', 'my.earnings',
        ]],
        'receptionist' => ['label' => 'Receptionist', 'needs_clock_in' => true, 'max_discount_percent' => 10, 'max_refund_cents' => 0, 'perms' => [
            'pos.sell', 'pos.discount', 'appointments.view', 'appointments.view_all', 'appointments.manage', 'customers.manage',
            'comms.view', 'comms.send', 'usage.record', 'my.earnings', 'sessions.run', 'sessions.extend', 'sessions.approve', 'rota.team', 'clients.served', 'feedback.view', 'leaderboard.view',
        ]],
        'cashier' => ['label' => 'Cashier', 'needs_clock_in' => true, 'max_discount_percent' => 5, 'max_refund_cents' => 0, 'perms' => [
            'pos.sell', 'appointments.view', 'appointments.view_all', 'customers.manage', 'usage.record', 'my.earnings',
        ]],
        'therapist' => ['label' => 'Therapist', 'needs_clock_in' => true, 'max_discount_percent' => 0, 'max_refund_cents' => 0, 'perms' => [
            'appointments.view', 'usage.record', 'my.earnings', 'sessions.run', 'clients.served', 'feedback.own', 'leaderboard.view',
        ]],
    ],

    'permissions' => [
        'pos.sell' => 'Take sales and payments',
        'pos.discount' => 'Give discounts',
        'pos.void' => 'Void open tickets and paid sales',
        'pos.refund' => 'Refund payments',
        'pos.price_override' => 'Change a price on the ticket',
        'pos.no_sale' => 'Open the cash drawer without a sale',
        'appointments.view' => 'See the appointment book',
        'appointments.manage' => 'Create, move and cancel appointments',
        'customers.manage' => 'Add and edit clients',
        'services.manage' => 'Edit services, prices and packages of time',
        'staff.manage' => 'Manage staff, schedules and commission rates',
        'attendance.manage' => 'Edit clock in and out records',
        'commissions.view' => 'See everyone\'s commission',
        'payroll.manage' => 'Run and pay staff payouts',
        'expenses.manage' => 'Record expenses',
        'expenses.approve' => 'Approve expenses',
        'inventory.manage' => 'Manage products and suppliers',
        'inventory.adjust' => 'Adjust and receive stock',
        'loyalty.manage' => 'Manage the loyalty programme',
        'reports.view' => 'See operational reports',
        'reports.finance' => 'See revenue, profit and payroll reports',
        'shifts.view_all' => 'See and close other people\'s till shifts',
        'audit.view' => 'Read the audit trail',
        'settings.manage' => 'Change business settings',
        'payments.configure' => 'Connect payment providers',
        'my.earnings' => 'See own commission and hours',
        'appointments.view_all' => 'See every therapist\'s appointments (otherwise only their own)',
        'approvals.grant' => 'Approve overrides by typing their PIN (big discounts, refunds, price changes)',
        'roles.manage' => 'Edit roles and give people extra or fewer permissions',
        'security.manage' => 'Change sign-in security: lockout, idle lock, office network',
        'purchasing.view' => 'See purchase orders and supplier bills',
        'purchasing.manage' => 'Create and edit purchase orders',
        'purchasing.approve' => 'Approve purchase orders',
        'purchasing.receive' => 'Receive goods into stock',
        'purchasing.pay' => 'Record payments to suppliers',
        'stock.take' => 'Run stock counts and post the differences',
        'usage.record' => 'Record the products a treatment used',
        'usage.view_all' => 'See product usage and yield for every therapist',
        'comms.view' => 'Read the communications inbox and message log',
        'comms.send' => 'Send messages to clients',
        'comms.manage' => 'Edit message templates and channel rules',
        'comms.campaigns' => 'Send bulk campaigns',
        'etims.view' => 'See KRA eTIMS invoices',
        'etims.manage' => 'Set up eTIMS, register items and resend invoices',
        'wages.settle' => 'Approve and send wage payments',
        'payroll.statutory' => 'Change statutory deduction rates and staff tax details',
        'mpesa.reconcile' => 'Match M-Pesa paybill and till payments to bookings',
        'devices.manage' => 'Pair and remove devices (tills, staff phones, screens)',
        'sessions.run' => 'Start and stop treatment timers',
        'sessions.extend' => 'Add time to a running treatment',
        'sessions.approve' => 'Approve extension requests from therapists',
        'rota.team' => 'See colleagues\' rota, not just their own',
        'clients.served' => 'See the clients they have served',
        'comms.send_served' => 'Message the clients they have served by SMS and WhatsApp',
        'feedback.own' => 'See their own ratings and comments',
        'feedback.view' => 'Read all customer feedback',
        'feedback.manage' => 'Respond to and close customer feedback',
        'leaderboard.view' => 'See the earnings leaderboard',
        'operations.view' => 'See section occupancy and operations analytics',
    ],

    /*
    |--------------------------------------------------------------------------
    | Business settings defaults (override per business in Admin > Settings)
    |--------------------------------------------------------------------------
    */
    'defaults' => [
        'business_name' => env('SPA_NAME', 'MensaSpa'),
        'business_phone' => '',
        'business_email' => '',
        'business_address' => '',
        'currency' => env('SPA_CURRENCY', 'KES'),
        'currency_symbol' => env('SPA_CURRENCY_SYMBOL', 'KSh'),
        'timezone' => env('APP_TIMEZONE', 'Africa/Nairobi'),
        'receipt_footer' => 'Thank you. See you soon.',
        'tax_pin' => '',

        // Tax and service charge
        'tax_enabled' => true,
        'tax_rate' => 16.0,             // percent
        'tax_inclusive' => true,        // prices already include tax
        'tax_label' => 'VAT',
        'service_charge_enabled' => false,
        'service_charge_rate' => 10.0,  // percent
        'service_charge_on' => 'services',      // services | all
        'service_charge_staff_share' => 100.0,  // percent of the charge shared with the staff who served
        'round_to_whole' => true,       // round the bill to a whole currency unit, in the client's favour

        // Commission
        'commission_default_service_rate' => 30.0,  // percent, last fallback
        'commission_default_product_rate' => 5.0,
        'commission_basis' => 'net',    // net (after discounts, before tax) | gross
        'tips_to' => 'performers',      // performers | house
        'commission_on_service_charge' => true,

        // Till and attendance
        'require_clock_in' => true,
        'require_till_shift' => true,
        'till_auto_open' => true,
        'cash_variance_note_over_cents' => 0,

        // Loyalty
        'loyalty_enabled' => true,
        'loyalty_earn_per' => 10000,    // cents of spend (100.00) that earns...
        'loyalty_earn_points' => 1,     // ...this many points
        'loyalty_redeem_value' => 100,  // cents each point is worth when redeemed (1.00)
        'loyalty_min_redeem' => 50,     // points
        'loyalty_signup_bonus' => 0,
        'loyalty_birthday_bonus' => 0,
        'loyalty_earn_on_redeemed' => false,

        // Appointments and online booking
        'booking_open_time' => '09:00',
        'booking_close_time' => '20:00',
        'booking_slot_minutes' => 30,
        'booking_lead_hours' => 2,
        'booking_max_days_ahead' => 60,
        'booking_online_enabled' => true,
        'booking_auto_confirm' => true,
        'booking_deposit_percent' => 0,
        'booking_cancel_hours' => 12,
        'booking_buffer_minutes' => 10,
        'booking_allow_any_staff' => true,
        'booking_notify_email' => true,
        'booking_notify_sms' => false,
        'booking_reminder_hours' => 24,

        // Devices, clocking, sessions, leaderboard, feedback
        'device_pairing_required' => true,   // only paired devices may reach the system
        'auto_clock_in' => true,             // signing in with a PIN on a staff phone clocks the person in
        'late_grace_minutes' => 5,
        'session_grace_minutes' => 5,        // overrun allowed before a session is flagged
        'leaderboard_staff_can_see' => true,
        'leaderboard_show_earnings' => true, // false shows rank and treatments only
        'feedback_enabled' => true,
        'feedback_low_rating' => 3,          // this rating or below alerts the managers
        'feedback_link_days' => 30,

        // Purchasing
        'po_approval_threshold_cents' => 5000000,   // purchase orders above this need an approver (0 = never)

        // Security
        'idle_lock_minutes' => 15,           // sign out a screen left alone this long (0 = never)
        'pin_max_attempts' => 6,             // wrong PINs from one device before it waits
        'pin_lock_minutes' => 10,
        'admin_ip_allowlist' => '',          // comma separated IPs allowed into the back office (empty = anywhere)

        // Product usage on treatments
        'usage_confirm_required' => false,   // the therapist must confirm the products used before the sale can be paid
        'usage_variance_alert_percent' => 20,

        // Tax on the service charge (VAT applies to it in Kenya)
        'service_charge_taxable' => true,

        // Communications
        'comms_country_code' => '254',
        'comms_quiet_start' => '21:00',      // marketing is not sent between these times
        'comms_quiet_end' => '07:00',
        'comms_review_link' => '',
        'comms_review_delay_hours' => 3,
        'comms_rebook_days' => 45,
        'comms_notify_staff_booking' => true,
        'comms_alert_manager_low_stock' => true,

        // Wages and statutory deductions (Kenya, 2026 rates: check them with your accountant each year)
        'payroll_maker_checker' => true,     // the person who prepares a payout cannot also approve it
        'statutory_enabled' => false,
        'nssf_rate' => 6.0, 'nssf_lel_cents' => 900000, 'nssf_uel_cents' => 10800000,
        'shif_rate' => 2.75, 'shif_min_cents' => 30000,
        'ahl_rate' => 1.5,
        'personal_relief_cents' => 240000,
        'nita_cents' => 5000,
        // monthly PAYE bands: [width in cents or null for the rest, percent]
        'paye_bands' => [[2400000, 10.0], [833300, 25.0], [46766700, 30.0], [30000000, 32.5], [null, 35.0]],
    ],

    // Tile colours for categories in the POS grid (MensaOS palette extended for tiles)
    'tile_palette' => ['#00B8D9', '#1ABC9C', '#6CC070', '#2E9E48', '#1C6FD1', '#F5B800', '#FF7A45', '#A58878', '#C0392B', '#E84A8A', '#7A5AF8', '#FD6E88', '#072D59', '#2E6E68'],
];
