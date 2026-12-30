<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\GiftCard;
use App\Models\GiftCardTransaction;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Staff;
use App\Services\OrderService;
use App\Services\PaymentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GiftCardPaymentRedemptionTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): Staff
    {
        $this->seed(DatabaseSeeder::class);
        return Staff::where('role', 'owner')->firstOrFail();
    }

    public function test_verified_payment_activation_is_idempotent_and_issues_exact_balance(): void
    {
        $owner = $this->owner();
        $recipient = Customer::create(['name' => 'Gift Recipient', 'phone' => '0712345678']);
        $card = GiftCard::create(['code' => 'TEST-GC-001', 'recipient_customer_id' => $recipient->id, 'recipient_name' => $recipient->name, 'recipient_phone' => $recipient->phone, 'initial_value_cents' => 250000, 'balance_cents' => 0, 'status' => 'pending_payment']);
        $payment = Payment::create(['gift_card_id' => $card->id, 'kind' => 'gift_card', 'provider' => 'mpesa', 'amount_cents' => 250000, 'status' => 'succeeded', 'merchant_ref' => 'GC-TEST-0001', 'reference' => 'ws_CO_TEST', 'receipt' => 'QAA1234567', 'completed_at' => now()]);

        app(PaymentService::class)->afterSettled($payment);
        app(PaymentService::class)->afterSettled($payment);

        $card->refresh();
        $this->assertSame('active', $card->status);
        $this->assertSame(250000, (int) $card->balance_cents);
        $this->assertSame('QAA1234567', $card->payment_reference);
        $this->assertSame(1, GiftCardTransaction::where('gift_card_id', $card->id)->where('type', 'issue')->count());
    }

    public function test_pos_redemption_supports_partial_split_and_rejects_replay(): void
    {
        $owner = $this->owner();
        $category = ServiceCategory::create(['name' => 'Massage', 'kind' => 'service']);
        $service = Service::create(['category_id' => $category->id, 'name' => 'Massage', 'duration_min' => 60, 'price_cents' => 100000, 'active' => true]);
        $order = app(OrderService::class)->open($owner);
        $order = app(OrderService::class)->addService($order, $service, null, 1, null);
        $card = GiftCard::create(['code' => 'SPLIT-GC-001', 'recipient_name' => 'Guest', 'recipient_phone' => '0712345678', 'initial_value_cents' => 60000, 'balance_cents' => 60000, 'status' => 'active', 'paid_at' => now()]);
        $this->actingAs($owner);

        $payload = ['code' => $card->code, 'amount' => 25, 'idempotency_key' => 'test-redeem-key-001'];
        $first = $this->postJson('/api/orders/'.$order->id.'/gift-cards/redeem', $payload)->assertOk()->assertJsonPath('redeemed_cents', 2500);
        $this->postJson('/api/orders/'.$order->id.'/gift-cards/redeem', $payload)->assertOk()->assertJsonPath('duplicate', true)->assertJsonPath('redeemed_cents', 2500);

        $card->refresh();
        $this->assertSame(57500, (int) $card->balance_cents);
        $this->assertSame(1, GiftCardTransaction::where('gift_card_id', $card->id)->where('type', 'redeem')->count());
        $this->assertSame(2500, (int) Payment::where('gift_card_id', $card->id)->where('status', 'succeeded')->sum('amount_cents'));
    }
    public function test_customer_qr_checkout_authorizes_on_phone_and_pos_consumes_once(): void
    {
        $owner = $this->owner();
        $category = ServiceCategory::create(['name' => 'Massage', 'kind' => 'service']);
        $service = Service::create(['category_id' => $category->id, 'name' => 'Massage', 'duration_min' => 60, 'price_cents' => 100000, 'active' => true]);
        $order = app(OrderService::class)->open($owner);
        $order = app(OrderService::class)->addService($order, $service, null, 1, null);
        $card = GiftCard::create(['code' => 'PHONE-GC-001', 'recipient_name' => 'Guest', 'recipient_phone' => '0712345678', 'initial_value_cents' => 60000, 'balance_cents' => 60000, 'status' => 'active', 'paid_at' => now()]);
        $this->actingAs($owner);

        $created = $this->postJson('/api/orders/'.$order->id.'/gift-card-checkouts', [])->assertOk();
        $sessionId = $created->json('session_id');
        $url = $created->json('checkout_url');
        $token = basename(parse_url($url, PHP_URL_PATH));
        $this->get($url)->assertOk()->assertSee('Pay with a gift card');
        $this->post('/gift-card/checkout/'.$token, ['code' => $card->code, 'amount' => 25])->assertOk()->assertSee('Checkout submitted');
        $this->getJson('/api/orders/'.$order->id.'/gift-card-checkouts/'.$sessionId)->assertOk()->assertJsonPath('status', 'authorized')->assertJsonPath('amount_cents', 2500);
        $this->postJson('/api/orders/'.$order->id.'/gift-card-checkouts/'.$sessionId.'/consume', [])->assertOk()->assertJsonPath('redeemed_cents', 2500);
        $this->postJson('/api/orders/'.$order->id.'/gift-card-checkouts/'.$sessionId.'/consume', [])->assertStatus(409);
        $card->refresh();
        $this->assertSame(57500, (int) $card->balance_cents);
    }

}
