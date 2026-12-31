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
        'receipt' => ['order_number', 'receipt_link'],
        'campaign' => ['first_name', 'name', 'business', 'points', 'tier', 'link'],
    ];

    public static function defs(): array
    {
        // WhatsApp bodies are concise, transaction-specific and use numbered variables
        // in the same order as wa_params. Submit these bodies in WhatsApp Manager first.
        return [
            ['booking_confirmed', 'customer', 'Booking confirmed', 'booking', "Hi {first_name}, your {business} booking {ref} is confirmed: {services} on {date} at {time}. Manage it: {link}", "Your {services} Booked on {date} at {time} with {staff}. Ref {ref}. Manage it: {link}. For Further assistance call us on 07223344667.", 'booking_confirmation', ['services', 'date', 'time', 'staff', 'ref', 'link'], ['whatsapp', 'sms'], false],
            ['booking_pending', 'customer', 'Deposit needed to hold the slot', 'booking', "Hi {first_name}, we are holding {date} {time} for 30 minutes. Pay the {deposit} deposit to confirm: {link}", "Your booking for {date} at {time} is awaiting a deposit of {deposit}. Complete payment here: {link}. For help call us on 07223344667.", 'booking_pending', ['date', 'time', 'deposit', 'link'], ['sms'], false],
            ['deposit_received', 'customer', 'Deposit received', 'deposit', "Thank you {first_name}. We received your {amount} deposit for {ref}. See you {date} at {time}.", "We received your deposit of {amount} for booking {ref}. Your appointment is on {date} at {time}. For help call us on 07223344667.", 'deposit_received', ['amount', 'ref', 'date', 'time'], ['whatsapp', 'sms'], false],
            ['booking_reminder', 'customer', 'Reminder', 'booking', "Reminder: {first_name}, {services} at {business} on {date} at {time}. Need to change it? {link}", "Reminder: your {services} booking is on {date} at {time}. Manage your booking: {link}. For help call us on 07223344667.", 'booking_reminder', ['services', 'date', 'time', 'link'], ['whatsapp', 'sms'], false],
            ['booking_rescheduled', 'customer', 'Booking moved', 'booking', "Hi {first_name}, your booking {ref} has moved to {date} at {time}. {link}", "Your booking {ref} has been rescheduled to {date} at {time}. View details: {link}. For help call us on 07223344667.", 'booking_rescheduled', ['ref', 'date', 'time', 'link'], ['whatsapp', 'sms'], false],
            ['booking_cancelled', 'customer', 'Booking cancelled', 'booking', "Hi {first_name}, your booking {ref} on {date} {time} was cancelled. You are welcome to book again: {link}", "Your booking {ref} for {date} at {time} has been cancelled. For assistance call {phone}.", 'booking_cancelled', ['ref', 'date', 'time'], ['whatsapp', 'sms'], false],
            ['no_show', 'customer', 'Missed visit', 'booking', "Hi {first_name}, we missed you today at {business}. We would love to see you soon: {link}", "Our records show you missed your appointment today. Manage a new booking here: {link}. For help call us on 07223344667.", 'missed_appointment', ['link'], ['sms'], false],
            ['review_request', 'customer', 'Thank you and feedback', 'review', "Thank you for visiting {business}, {first_name}! Please rate your visit and your therapist: {feedback_link}", "Your visit to {business} is complete. Share feedback here: {feedback_link}. For help call us on 07223344667.", 'visit_feedback', ['business', 'feedback_link'], ['whatsapp', 'sms'], false],
            ['birthday', 'customer', 'Birthday', 'birthday', "Happy birthday {first_name}! {business} has a gift of {points} loyalty points waiting for you. Book: {link}", "Happy birthday from {business}!", 'birthday_greeting', ['business'], ['whatsapp', 'sms'], true],
            ['rebook_nudge', 'customer', 'Come back soon', 'rebook', "Hi {first_name}, it has been {days} days since your last visit to {business}. Book your next one: {link}", "", 'rebook_nudge', ['business', 'link'], ['whatsapp', 'sms'], true],
            ['staff_new_booking', 'staff', 'New booking for a therapist', 'staff_booking', "New booking: {client}, {services}, {date} {time} (ref {ref}).", "New booking assigned to you: {client} booked {services} on {date} at {time}. Ref {ref}.", 'staff_booking_notice', ['client', 'services', 'date', 'time', 'ref'], ['whatsapp', 'sms'], false],
            ['staff_booking_changed', 'staff', 'Booking changed or cancelled', 'staff_booking', "Booking {ref} ({client}) {change}. Now: {date} {time}.", "Booking {ref} for {client} was updated: {change}. New schedule: {date} at {time}.", 'staff_booking_update', ['ref', 'client', 'change', 'date', 'time'], ['sms'], false],
            ['payout_paid', 'staff', 'Wages paid', 'payout', "Hi {staff_name}, {amount} for {period} was paid by {method} ({reference}). {business}", "Your staff payment of {amount} for {period} has been processed by {method}. Ref {reference}.", 'staff_payment_notice', ['amount', 'period', 'method', 'reference'], ['sms', 'whatsapp'], false],
            ['session_ending', 'staff', 'Treatment ending soon', 'session', "{minutes} min left with {client} ({service}, {room}). Ends {time}.", "Your session with {client} ({service}) in {room} ends in {minutes} minutes, at {time}.", 'session_ending_notice', ['client', 'service', 'room', 'minutes', 'time'], ['whatsapp', 'sms'], false],
            ['session_due', 'staff', 'Treatment time is up', 'session', "Time is up for {client} ({service}, {room}).", "Your scheduled session with {client} ({service}) in {room} has reached its end time.", 'session_time_up', ['client', 'service', 'room'], ['sms'], false],
            ['extension_requested', 'manager', 'Extra time requested', 'ext', "{therapist} asks to add {minutes} min for {client} ({room}). Approve on the room board.", "Therapist {therapist} requested {minutes} extra minutes for {client} in {room}. Review on the room board.", 'session_extension_request', ['therapist', 'minutes', 'client', 'room'], ['whatsapp', 'sms'], false],
            ['low_rating_alert', 'manager', 'Low rating received', 'rating', "{overall}/5 from {client}: {comment} (therapist {staff}). {link}", "A customer gave a rating of {overall} out of 5. Customer: {client}. Therapist: {staff}. Review: {link}.", 'customer_rating_alert', ['overall', 'client', 'staff', 'link'], ['whatsapp', 'sms'], false],
            ['low_stock_alert', 'manager', 'Stock running low', 'stock', "{count} item(s) need reordering: {items}", "Stock alert: {count} item(s) are below the reorder level. Items: {items}.", 'stock_low_alert', ['count', 'items'], ['whatsapp', 'sms'], false],
            ['po_sent', 'supplier', 'Purchase order to a supplier', 'po', "Order {number} from {business}: {items}. Total {total}. Needed by {expected}. Please confirm. {phone}", "Purchase order {number} from {business}: {items}. Total {total}. Required by {expected}. Please confirm receipt.", 'purchase_order_notice', ['number', 'business', 'items', 'total', 'expected'], ['whatsapp', 'sms'], false],
            ['checkout_receipt', 'customer', 'PDF customer receipt', 'receipt', "MensaSpa receipt for order {order_number}. View online: {receipt_link}. For help call us on 07223344667.", "Your MensaSpa receipt for order {order_number} is attached as a PDF. View online: {receipt_link}. For help call us on 07223344667.", 'customer_pdf_receipt', ['order_number', 'receipt_link'], ['whatsapp'], false],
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
