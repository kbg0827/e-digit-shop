<?php

namespace Tests\Feature;

use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaymentReceiptTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.edigit.notifications_enabled' => true, 'mail.default' => 'array',
            'services.edigit.whatsapp_number' => '', 'services.edigit.callmebot_api_key' => '']);
        DB::table('orders')->insert([
            'id' => 1, 'order_number' => 'ED-TEST-1', 'first_name' => 'Client Test',
            'email' => 'client@example.test', 'phone' => '0000000000', 'address1' => 'Test',
            'market_id' => 'rdc', 'subtotal' => 50, 'total' => 50,
            'status' => 'nouvelle', 'created_at' => gmdate(DATE_ATOM),
        ]);
    }

    public function test_only_an_admin_can_confirm_a_payment_and_confirmation_is_explicit(): void
    {
        $this->putJson('/api/admin/orders/1/status', $this->payment())->assertUnauthorized();
        $this->withSession(['admin_passcode_authorized' => true]);
        $this->putJson('/api/admin/orders/1/status', ['status' => 'confirmee'])->assertOk();
        $this->assertDatabaseCount('order_payment_receipts', 0);
        $this->assertDatabaseCount('notification_outbox', 0);
    }

    public function test_full_manual_payment_creates_one_receipt_and_sends_it_only_to_the_customer(): void
    {
        $this->withSession(['admin_passcode_authorized' => true]);
        $this->putJson('/api/admin/orders/1/status', $this->payment())->assertOk()
            ->assertJsonPath('order.paymentReceipt.number', 'RECU-ED-TEST-1');
        $this->putJson('/api/admin/orders/1/status', $this->payment())->assertOk();
        $this->assertDatabaseCount('order_payment_receipts', 1);
        $this->assertDatabaseCount('notification_outbox', 1);
        $this->assertSame(1, app(NotificationService::class)->process()['processed']);
        $sent = Mail::mailer()->getSymfonyTransport()->messages()->first()->getOriginalMessage();
        $this->assertSame('client@example.test', $sent->getTo()[0]->getAddress());
        $this->assertStringContainsString('50.00 USD', $sent->getTextBody());
        $this->assertStringContainsString('TX-TEST-1', $sent->getTextBody());
        $this->assertSame(0, app(NotificationService::class)->process()['processed']);
    }

    public function test_invalid_payments_are_rejected_without_creating_receipts(): void
    {
        $this->withSession(['admin_passcode_authorized' => true]);
        $this->putJson('/api/admin/orders/1/status', array_replace($this->payment(), ['paymentAmount' => 49]))->assertStatus(400);
        $this->putJson('/api/admin/orders/1/status', array_replace($this->payment(), ['paymentReference' => '']))->assertStatus(400);
        DB::table('orders')->where('id', 1)->update(['contains_quote' => true]);
        $this->putJson('/api/admin/orders/1/status', $this->payment())->assertStatus(409);
        DB::table('orders')->where('id', 1)->update(['contains_quote' => false, 'status' => 'annulee']);
        $this->putJson('/api/admin/orders/1/status', array_replace($this->payment(), ['status' => 'annulee']))->assertStatus(409);
        $this->assertDatabaseCount('order_payment_receipts', 0);
        $this->assertDatabaseCount('notification_outbox', 0);
    }

    private function payment(): array
    {
        return ['status' => 'nouvelle', 'confirmPayment' => true, 'paymentAmount' => 50,
            'paymentMethod' => 'Mobile Money', 'paymentReference' => 'TX-TEST-1'];
    }
}
