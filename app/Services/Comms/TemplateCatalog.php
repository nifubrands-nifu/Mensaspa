<?php

namespace App\Services\Comms;

use App\Models\MessageTemplate;

/** Every message the system can send on its own, with sensible default wording. Owners edit the wording in Communications > Templates. */
class TemplateCatalog
{
    public const VARS = [
        'booking' => ['first_name', 'name', 'ref', 'date', 'time', 'services', 'staff', 'business', 'phone', 'link', 'deposit', 'total'],
        'deposit' => ['first_name', 'ref', 'amount', 'date', 'time', 'business'],
        'review' => ['first_name', 'business', 'link', 'points', 'feedback_link'],
        'session' => ['staff_name', 'client', 'service', 'room', 'minutes', 'time'],
        'ext' => ['therapist', 'client', 'room', 'minutes', 'staff_name'],
        'rating' => ['client', 'overall', 'comment', 'staff', 'link', 'staff_name'],
        'birthday' => ['first_name', 'business', 'points', 'link'],
        'rebook' => ['first_name', 'business', 'link', 'days'],
        'staff_booking' => ['staff_name', 'client', 'date', 'time', 'services', 'ref', 'change'],
        'payout' => ['staff_name', 'amount', 'period', 'method', 'reference', 'business'],
        'stock' => ['staff_name', 'items', 'count', 'business'],
        'po' => ['supplier', 'number', 'items', 'total', 'expected', 'business', 'phone'],
        'campaign' => ['first_name', 'name', 'business', 'points', 'tier', 'link'],
    ];

    public static function defs(): array
    {
        return [
            ['booking_confirmed', 'customer', 'Booking confirmed', 'booking', "Hi {first_name}, your {business} booking {ref} is confirmed: {services} on {date} at {time}. Manage it: {link}", "Hi {first_name} 🌿 your booking is confirmed.\n{services}\n{date} at {time} with {staff}.\nRef {ref}. Manage it: {link}", 'booking_confirmation', ['first_name', 'services', 'date', 'time'], ['whatsapp', 'sms'], false],
            ['booking_pending', 'customer', 'Deposit needed to hold the slot', 'booking', "Hi {first_name}, we are holding {date} {time} for 30 minutes. Pay the {deposit} deposit to confirm: {link}", null, null, [], ['sms'], false],
            ['deposit_received', 'customer', 'Deposit received', 'deposit', "Thank you {first_name}. We received your {amount} deposit for {ref}. See you {date} at {time}.", "Thank you {first_name}, we received your {amount} deposit for booking {ref}. See you {date} at {time}.", 'deposit_received', ['first_name', 'amount', 'ref', 'date'], ['whatsapp', 'sms'], false],
            ['booking_reminder', 'customer', 'Reminder', 'booking', "Reminder: {first_name}, {services} at {business} on {date} at {time}. Need to change it? {link}", "Hi {first_name}, a friendly reminder of your visit on {date} at {time} ({services}). Change or cancel: {link}", 'booking_reminder', ['first_name', 'date', 'time', 'services'], ['whatsapp', 'sms'], false],
            ['booking_rescheduled', 'customer', 'Booking moved', 'booking', "Hi {first_name}, your booking {ref} has moved to {date} at {time}. {link}", null, 'booking_rescheduled', ['first_name', 'ref', 'date', 'time'], ['whatsapp', 'sms'], false],
            ['booking_cancelled', 'customer', 'Booking cancelled', 'booking', "Hi {first_name}, your booking {ref} on {date} {time} was cancelled. You are welcome to book again: {link}", null, 'booking_cancelled', ['first_name', 'ref', 'date', 'time'], ['whatsapp', 'sms'], false],
            ['no_show', 'customer', 'Missed visit', 'booking', "Hi {first_name}, we missed you today at {business}. We would love to see you soon: {link}", null, null, [], ['sms'], false],
            ['review_request', 'customer', 'Thank you and feedback', 'review', "Thank you for visiting {business}, {first_name}! Please rate your visit and your therapist: {feedback_link}", "Thank you for visiting {business}, {first_name} 💚 It takes a minute to rate your treatment and therapist: {feedback_link}", 'visit_thank_you', ['first_name', 'business', 'feedback_link'], ['whatsapp', 'sms'], false],
            ['birthday', 'customer', 'Birthday', 'birthday', "Happy birthday {first_name}! {business} has a gift of {points} loyalty points waiting for you. Book: {link}", null, 'birthday_greeting', ['first_name', 'business', 'points'], ['whatsapp', 'sms'], true],
            ['rebook_nudge', 'customer', 'Come back soon', 'rebook', "Hi {first_name}, it has been {days} days since your last visit to {business}. Book your next one: {link}", null, 'rebook_nudge', ['first_name', 'business', 'link'], ['whatsapp', 'sms'], true],
            ['staff_new_booking', 'staff', 'New booking for a therapist', 'staff_booking', "New booking: {client}, {services}, {date} {time} (ref {ref}).", "New booking for you: {client}\n{services}\n{date} at {time}. Ref {ref}.", null, [], ['whatsapp', 'sms'], false],
            ['staff_booking_changed', 'staff', 'Booking changed or cancelled', 'staff_booking', "Booking {ref} ({client}) {change}. Now: {date} {time}.", null, null, [], ['sms'], false],
            ['payout_paid', 'staff', 'Wages paid', 'payout', "Hi {staff_name}, {amount} for {period} was paid by {method} ({reference}). {business}", "Hi {staff_name}, your pay of {amount} for {period} was sent by {method}. Ref {reference}.", null, [], ['sms', 'whatsapp'], false],
            ['session_ending', 'staff', 'Treatment ending soon', 'session', "{minutes} min left with {client} ({service}, {room}). Ends {time}.", "⏱ {minutes} min left with {client}\n{service} · {room}\nEnds at {time}.", null, [], ['whatsapp', 'sms'], false],
            ['session_due', 'staff', 'Treatment time is up', 'session', "Time is up for {client} ({service}, {room}).", null, null, [], ['sms'], false],
            ['extension_requested', 'manager', 'Extra time requested', 'ext', "{therapist} asks to add {minutes} min for {client} ({room}). Approve on the room board.", null, null, [], ['whatsapp', 'sms'], false],
            ['low_rating_alert', 'manager', 'Low rating received', 'rating', "{overall}/5 from {client}: {comment} (therapist {staff}). {link}", "⚠️ {overall}/5 from {client}\nTherapist: {staff}\n\"{comment}\"\n{link}", null, [], ['whatsapp', 'sms'], false],
            ['low_stock_alert', 'manager', 'Stock running low', 'stock', "{count} item(s) need reordering: {items}", "Stock alert: {count} item(s) need reordering:\n{items}", null, [], ['whatsapp', 'sms'], false],
            ['po_sent', 'supplier', 'Purchase order to a supplier', 'po', "Order {number} from {business}: {items}. Total {total}. Needed by {expected}. Please confirm. {phone}", "Hello {supplier}, purchase order {number} from {business}:\n{items}\nTotal {total}. Needed by {expected}. Please confirm receipt.", null, [], ['whatsapp', 'sms'], false],
        ];
    }

    /** Create any template that is missing. Existing ones, and the owner's edits, are never touched. */
    public function seed(): void
    {
        foreach (self::defs() as [$event, $aud, $name, $group, $sms, $wa, $waTpl, $params, $channels, $marketing]) {
            MessageTemplate::firstOrCreate(['event' => $event, 'audience' => $aud], [
                'name' => $name, 'sms_body' => $sms, 'whatsapp_body' => $wa, 'wa_template' => $waTpl, 'wa_language' => 'en',
                'wa_params' => $params, 'channels' => $channels, 'is_marketing' => $marketing, 'active' => true,
            ]);
        }
    }

    public static function groupOf(string $event): string
    {
        foreach (self::defs() as $d) {
            if ($d[0] === $event) {
                return $d[3];
            }
        }

        return 'campaign';
    }

    public static function render(?string $tpl, array $vars): string
    {
        return trim(preg_replace_callback('/\{(\w+)\}/', fn ($m) => (string) ($vars[$m[1]] ?? ''), (string) $tpl));
    }
}
