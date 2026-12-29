<?php

use App\Services\AppointmentService;
use App\Services\AttendanceService;
use App\Services\LoyaltyService;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('payments:reconcile', function (PaymentService $svc) {
    $this->info('Checked '.$svc->reconcile().' waiting payments.');
})->purpose('Ask providers about every payment that is still waiting');

Artisan::command('appointments:remind', function (AppointmentService $svc) {
    $this->info('Sent '.$svc->sendReminders().' reminders.');
})->purpose('Send reminders for upcoming appointments');

Artisan::command('appointments:release-unpaid', function (AppointmentService $svc) {
    $this->info('Released '.$svc->releaseUnpaid().' unpaid online bookings.');
})->purpose('Free the slots of online bookings whose deposit was not paid');

Artisan::command('loyalty:birthdays', function (LoyaltyService $svc) {
    $this->info('Gave birthday points to '.$svc->birthdayBonuses().' clients.');
})->purpose('Birthday bonus points');

Artisan::command('attendance:close-stale', function (AttendanceService $svc) {
    $this->info('Closed '.$svc->closeStale().' forgotten clock-ins.');
})->purpose('Close clock-in sessions that were left open overnight');

Artisan::command('comms:review-requests', function (\App\Services\Comms\CommsService $comms) {
    $delay = max(1, (int) setting('comms_review_delay_hours', 3));
    $n = 0;
    \App\Models\Order::with('customer')->where('status', 'paid')->whereNotNull('customer_id')
        ->whereBetween('closed_at', [now()->subHours($delay + 2), now()->subHours($delay)])->each(function ($o) use ($comms, &$n) {
            if (\App\Models\Message::where('order_id', $o->id)->where('event', 'review_request')->exists()) {
                return;
            }
            if ($comms->toCustomer('review_request', $o->customer, ['link' => setting('comms_review_link') ?: url('/book'), 'feedback_link' => $o->feedbackUrl(), 'points' => (string) $o->points_earned], ['order_id' => $o->id])) {
                $n++;
            }
        });
    $this->info("Queued $n thank-you messages.");
})->purpose('Thank clients a few hours after a visit and ask for a review');

Artisan::command('comms:rebook', function (\App\Services\Comms\CommsService $comms) {
    $days = (int) setting('comms_rebook_days', 45);
    if ($days <= 0) { return; }
    $n = 0;
    \App\Models\Customer::where('active', true)->where('marketing_opt_in', true)->whereBetween('last_visit_at', [now()->subDays($days + 1), now()->subDays($days)])->each(function ($c) use ($comms, &$n, $days) {
        $has = $c->appointments()->active()->where('starts_at', '>=', now())->exists() || \App\Models\Message::where('customer_id', $c->id)->where('event', 'rebook_nudge')->where('created_at', '>=', now()->subDays(60))->exists();
        if (! $has && $comms->toCustomer('rebook_nudge', $c, ['days' => (string) $days, 'link' => url('/book')])) { $n++; }
    });
    $this->info("Queued $n rebooking nudges.");
})->purpose('Invite clients who have not been back');

Artisan::command('inventory:alerts', function (\App\Services\InventoryService $inv, \App\Services\Comms\CommsService $comms) {
    if (! setting('comms_alert_manager_low_stock')) { return; }
    $low = $inv->lowStock();
    if ($low->isEmpty() || setting('last_low_stock_alert') === today()->toDateString()) { return; }
    $items = $low->take(12)->map(fn ($p) => $p->name.' ('.($p->stock_qty + 0).' '.$p->unit.')')->implode(', ');
    $n = $comms->toManagers('low_stock_alert', 'inventory.manage', ['items' => $items, 'count' => (string) $low->count()]);
    \App\Support\Settings::set('last_low_stock_alert', today()->toDateString());
    $this->info("Alerted $n manager(s).");
})->purpose('Tell managers what needs reordering');

Artisan::command('sessions:remind', function (\App\Services\SessionService $s) { $this->info('Sent '.$s->remind().' timer alerts.'); })->purpose('Warn therapists before and when treatment time is up');
Schedule::command('sessions:remind')->everyMinute();
Artisan::command('comms:tick', function (\App\Services\Comms\CampaignService $c) { $c->tick(); })->purpose('Start due campaigns and update progress');

// Add to cron:  * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=1')->everyMinute()->withoutOverlapping();   // sends queued SMS and WhatsApp even without a separate worker
Artisan::command('etims:retry', function (\App\Services\Etims\EtimsService $e) { $this->info('Retried '.$e->retryPending().' invoices.'); })->purpose('Send eTIMS invoices that did not reach KRA');
Schedule::command('etims:retry')->everyFiveMinutes();
Schedule::command('comms:tick')->everyMinute();
Schedule::command('comms:review-requests')->everyThirtyMinutes();
Schedule::command('comms:rebook')->dailyAt('10:00');
Schedule::command('inventory:alerts')->dailyAt('08:00');
Schedule::command('payments:reconcile')->everyMinute()->withoutOverlapping();
Schedule::command('appointments:remind')->everyTenMinutes()->withoutOverlapping();
Schedule::command('appointments:release-unpaid')->everyFiveMinutes();
Schedule::command('loyalty:birthdays')->dailyAt('07:00');
Schedule::command('attendance:close-stale')->dailyAt('04:00');
