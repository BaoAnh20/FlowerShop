<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentWebhookSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_is_unavailable_without_a_configured_secret(): void
    {
        config(['baflorist.sepay.api_key' => '']);

        $this->postJson('/api/payments/webhook', [])
            ->assertServiceUnavailable()
            ->assertJsonPath('success', false);
    }

    public function test_webhook_rejects_missing_bank_account_when_one_is_configured(): void
    {
        config([
            'baflorist.sepay.api_key' => 'test-webhook-secret',
            'baflorist.sepay.account_number' => '1234567890',
        ]);

        $this->withHeader('X-Webhook-Token', 'test-webhook-secret')
            ->postJson('/api/payments/webhook', ['transferType' => 'in'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Account mismatch');
    }

    public function test_authorized_webhook_marks_matching_order_as_paid(): void
    {
        config([
            'baflorist.sepay.api_key' => 'test-webhook-secret',
            'baflorist.sepay.account_number' => '1234567890',
        ]);
        $order = Order::create([
            'order_code' => 'BAF-TST3',
            'name' => 'Test recipient',
            'phone' => '0900000000',
            'address' => 'Test address',
            'sender_phone' => '0900000001',
            'total_price' => 100000,
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);

        $this->withHeader('X-Webhook-Token', 'test-webhook-secret')
            ->postJson('/api/payments/webhook', [
                'accountNumber' => '1234567890',
                'transferType' => 'in',
                'transferAmount' => 100000,
                'content' => $order->order_code,
                'id' => 'tx-test-001',
            ])
            ->assertOk()
            ->assertJsonPath('payment_status', 'paid');

        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_late_webhook_records_payment_without_reopening_cancelled_order(): void
    {
        config([
            'baflorist.sepay.api_key' => 'test-webhook-secret',
            'baflorist.sepay.account_number' => '1234567890',
        ]);
        $order = Order::create([
            'order_code' => 'BAF-TST4',
            'name' => 'Test recipient',
            'phone' => '0900000000',
            'address' => 'Test address',
            'sender_phone' => '0900000001',
            'total_price' => 100000,
            'payment_status' => 'failed',
            'order_status' => 'cancelled',
        ]);

        $this->withHeader('X-Webhook-Token', 'test-webhook-secret')
            ->postJson('/api/payments/webhook', [
                'accountNumber' => '1234567890',
                'transferType' => 'in',
                'transferAmount' => 100000,
                'content' => $order->order_code,
                'id' => 'tx-test-late-001',
            ])
            ->assertOk()
            ->assertJsonPath('payment_status', 'paid')
            ->assertJsonPath('order_status', 'cancelled')
            ->assertJsonPath('late_payment', true);

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'transaction_code' => 'tx-test-late-001',
            'payment_status' => 'success',
        ]);

        $this->getJson('/api/payments/status/' . $order->order_code)
            ->assertOk()
            ->assertJsonPath('payment_status', 'paid')
            ->assertJsonPath('order_status', 'cancelled');
    }

    public function test_webhook_extracts_order_code_after_a_numeric_reference(): void
    {
        config([
            'baflorist.sepay.api_key' => 'test-webhook-secret',
            'baflorist.sepay.account_number' => '1234567890',
        ]);
        $order = Order::create([
            'order_code' => 'BAF-82EF',
            'name' => 'Test recipient',
            'phone' => '0900000000',
            'address' => 'Test address',
            'sender_phone' => '0900000001',
            'total_price' => 90000,
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);

        $this->withHeader('X-Webhook-Token', 'test-webhook-secret')
            ->postJson('/api/payments/webhook', [
                'accountNumber' => '1234567890',
                'transferType' => 'in',
                'transferAmount' => 90000,
                'content' => '1607747994910819245155BAF82EF0819245155',
                'id' => 'tx-test-composite-content',
            ])
            ->assertOk()
            ->assertJsonPath('order_code', 'BAF-82EF')
            ->assertJsonPath('payment_status', 'paid');
    }

    public function test_webhook_accepts_the_configured_virtual_account_number(): void
    {
        config([
            'baflorist.sepay.api_key' => 'test-webhook-secret',
            'baflorist.sepay.account_number' => '1111111111',
            'baflorist.sepay.virtual_account_number' => '2222222222',
        ]);
        $order = Order::create([
            'order_code' => 'BAF-TST5',
            'name' => 'Test recipient',
            'phone' => '0900000000',
            'address' => 'Test address',
            'sender_phone' => '0900000001',
            'total_price' => 100000,
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);

        $this->withHeader('X-Webhook-Token', 'test-webhook-secret')
            ->postJson('/api/payments/webhook', [
                'accountNumber' => '2222222222',
                'transferType' => 'in',
                'transferAmount' => 100000,
                'content' => $order->order_code,
                'id' => 'tx-test-virtual-account',
            ])
            ->assertOk()
            ->assertJsonPath('order_code', 'BAF-TST5')
            ->assertJsonPath('payment_status', 'paid');
    }
}
