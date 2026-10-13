<?php

namespace Tests\Feature;

use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\TestWith;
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
            ->assertJsonPath('order.paymentReceipt.number', 'RECU-ED-TEST-1')
            ->assertJsonPath('order.paymentReceipt.emailStatus', 'pending');
        $this->putJson('/api/admin/orders/1/status', $this->payment())->assertOk();
        $this->assertDatabaseCount('order_payment_receipts', 1);
        $this->assertDatabaseCount('notification_outbox', 1);
        $this->assertSame(1, app(NotificationService::class)->process()['processed']);
        $sent = Mail::mailer()->getSymfonyTransport()->messages()->first()->getOriginalMessage();
        $this->assertSame('client@example.test', $sent->getTo()[0]->getAddress());
        $this->assertStringContainsString('50.00 USD', $sent->getTextBody());
        $this->assertStringContainsString('TX-TEST-1', $sent->getTextBody());
        $this->assertSame(0, app(NotificationService::class)->process()['processed']);
        $this->getJson('/api/admin/orders')->assertOk()
            ->assertJsonPath('orders.0.paymentReceipt.emailStatus', 'sent');
    }

    #[TestWith([null])]
    #[TestWith([''])]
    #[TestWith(['invalid-email'])]
    public function test_payment_is_recorded_without_a_deliverable_email(?string $email): void
    {
        DB::table('orders')->where('id', 1)->update(['email' => $email]);
        $this->withSession(['admin_passcode_authorized' => true]);

        $this->putJson('/api/admin/orders/1/status', $this->payment())->assertOk()
            ->assertJsonPath('order.paymentReceipt.number', 'RECU-ED-TEST-1')
            ->assertJsonPath('order.paymentReceipt.emailStatus', 'missing_email');

        $this->assertDatabaseHas('order_payment_receipts', ['order_id' => 1, 'amount' => 50, 'recipient' => '']);
        $this->assertDatabaseHas('order_status_history', ['order_id' => 1, 'note' => 'Paiement vérifié manuellement : RECU-ED-TEST-1']);
        $this->assertDatabaseCount('notification_outbox', 0);
        $this->putJson('/api/admin/orders/1/status', $this->payment())->assertOk();
        $this->assertDatabaseCount('order_payment_receipts', 1);
        $this->assertDatabaseCount('order_status_history', 1);
    }

    public function test_disabled_notifications_defer_the_receipt_without_blocking_payment(): void
    {
        config(['services.edigit.notifications_enabled' => false]);
        $this->withSession(['admin_passcode_authorized' => true]);

        $this->putJson('/api/admin/orders/1/status', $this->payment())->assertOk()
            ->assertJsonPath('order.paymentReceipt.emailStatus', 'paused')
            ->assertJsonPath('order.paymentEmailEnabled', false);

        $this->assertDatabaseCount('order_payment_receipts', 1);
        $this->assertDatabaseHas('notification_outbox', ['type' => 'payment_receipt', 'status' => 'pending', 'attempts' => 0]);
        $this->assertSame(['processed' => 0, 'failed' => 0, 'disabled' => true], app(NotificationService::class)->process());
        app(NotificationService::class)->enqueue('order', ['number' => 'DISABLED-NOTIFICATION']);
        $this->assertDatabaseCount('notification_outbox', 1);

        config(['services.edigit.notifications_enabled' => true]);
        $this->assertSame(1, app(NotificationService::class)->process()['processed']);
        $this->assertDatabaseHas('notification_outbox', ['type' => 'payment_receipt', 'status' => 'sent']);
        $this->assertSame('client@example.test', Mail::mailer()->getSymfonyTransport()->messages()->first()->getOriginalMessage()->getTo()[0]->getAddress());
    }

    public function test_email_failure_does_not_undo_payment_or_create_a_duplicate_receipt(): void
    {
        $this->withSession(['admin_passcode_authorized' => true]);
        $this->putJson('/api/admin/orders/1/status', $this->payment())->assertOk();
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('Test transport unavailable'));

        $this->assertSame(1, app(NotificationService::class)->process()['failed']);

        $this->assertDatabaseHas('notification_outbox', ['type' => 'payment_receipt', 'status' => 'retry']);
        $this->putJson('/api/admin/orders/1/status', $this->payment())->assertOk()
            ->assertJsonPath('order.paymentReceipt.emailStatus', 'pending');
        $this->assertDatabaseCount('order_payment_receipts', 1);
        $this->assertDatabaseCount('notification_outbox', 1);
        $this->assertDatabaseCount('order_status_history', 1);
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
