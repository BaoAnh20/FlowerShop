<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\ExpireUnpaidOrders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentStatusController extends Controller
{
    public function show(string $orderCode, ExpireUnpaidOrders $expirationService)
    {
        $order = Order::where('order_code', strtoupper(trim($orderCode)))->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'payment_status' => 'not_found',
                'message' => 'Không tìm thấy đơn hàng.',
            ], 404);
        }

        $expirationService->expireIfDue((int) $order->id);
        $order->refresh();

        return response()->json([
            'success' => true,
            'order_code' => $order->order_code,
            'payment_status' => $order->payment_status,
            'order_status' => $order->order_status,
            'total_price' => (float) $order->total_price,
        ], 200);
    }

    public function cancel(string $orderCode, Request $request, ExpireUnpaidOrders $expirationService)
    {
        $normalizedCode = strtoupper(trim($orderCode));
        $order = Order::where('order_code', $normalizedCode)->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy đơn hàng.',
            ], 404);
        }

        $senderPhone = trim((string) $request->input('sender_phone', ''));
        if ($senderPhone === '' || !hash_equals(trim((string) $order->sender_phone), $senderPhone)) {
            return response()->json([
                'success' => false,
                'message' => 'Thông tin đơn hàng không khớp.',
            ], 403);
        }

        $expirationService->expireIfDue((int) $order->id);
        $order->refresh();

        if ($order->payment_status === 'paid') {
            return response()->json([
                'success' => true,
                'order_code' => $order->order_code,
                'payment_status' => 'paid',
                'message' => 'Đơn hàng đã thanh toán.',
            ], 200);
        }

        if ($order->order_status === 'cancelled') {
            return response()->json([
                'success' => true,
                'order_code' => $order->order_code,
                'payment_status' => 'failed',
                'order_status' => 'cancelled',
            ], 200);
        }

        return response()->json([
            'success' => false,
            'order_code' => $order->order_code,
            'payment_status' => $order->payment_status,
            'order_status' => $order->order_status,
            'message' => 'Đơn hàng chưa hết hạn thanh toán.',
        ], 409);
    }

    private function extractOrderCode(Request $request): ?string
    {
        $upperPrefix = strtoupper((string) config('baflorist.sepay.prefix', 'BAF'));
        $quotedPrefix = preg_quote($upperPrefix, '/');

        $candidates = [
            $request->input('order_code'),
            $request->input('code'),
            $request->input('content'),
            $request->input('transferContent'),
            $request->input('description'),
        ];

        $haystack = strtoupper(implode(' ', array_filter(
            array_map(fn ($v) => is_scalar($v) ? (string) $v : '', $candidates)
        )));

        if ($haystack === '') {
            return null;
        }

        if (preg_match('/(?<![A-Z0-9])' . $quotedPrefix . '[-_]?([A-Z0-9]{4})(?![A-Z0-9])/i', $haystack, $matches)
            || preg_match('/' . $quotedPrefix . '[-_]?([A-Z0-9]{4})/i', $haystack, $matches)) {
            return $upperPrefix . '-' . strtoupper($matches[1]);
        }

        return null;
    }

    private function isAuthorizedWebhook(Request $request): bool
    {
        $secret = trim((string) config('baflorist.sepay.api_key'));
        if ($secret === '') {
            return false;
        }

        $provided = trim((string) (
            $request->header('X-Webhook-Token')
            ?? $request->header('Authorization')
            ?? ''
        ));

        if (str_starts_with($provided, 'Apikey ')) {
            $provided = trim(substr($provided, 7));
        } elseif (str_starts_with($provided, 'Bearer ')) {
            $provided = trim(substr($provided, 7));
        }

        return hash_equals($secret, $provided);
    }

    public function handleWebhook(Request $request)
    {
        if (trim((string) config('baflorist.sepay.api_key')) === '') {
            return response()->json([
                'success' => false,
                'message' => 'Webhook authentication is not configured.',
            ], 503);
        }

        if (!$this->isAuthorizedWebhook($request)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $incomingAccount = trim((string) ($request->input('accountNumber') ?? ''));
        $expectedAccounts = array_filter([
            trim((string) config('baflorist.sepay.account_number')),
            trim((string) config('baflorist.sepay.virtual_account_number')),
        ]);
        $accountMatches = false;
        foreach ($expectedAccounts as $expectedAccount) {
            if ($incomingAccount !== '' && hash_equals($expectedAccount, $incomingAccount)) {
                $accountMatches = true;
                break;
            }
        }

        if ($expectedAccounts !== [] && !$accountMatches) {
            return response()->json(['success' => false, 'message' => 'Account mismatch'], 422);
        }

        if (strtolower((string) ($request->input('transferType') ?? 'in')) !== 'in') {
            return response()->json(['success' => true, 'message' => 'Bỏ qua giao dịch tiền ra.'], 200);
        }

        $amount = (float) ($request->input('transferAmount') ?? $request->input('amount') ?? 0);
        $rawTxCode = $request->input('referenceCode') ?? $request->input('id');
        $transactionCode = $rawTxCode ? (string) $rawTxCode : null;
        $orderCode = $this->extractOrderCode($request);

        if (!$orderCode || $amount <= 0) {
            return response()->json(['success' => false, 'message' => 'Thiếu mã đơn hoặc số tiền hợp lệ.'], 422);
        }

        DB::beginTransaction();
        try {
            $order = Order::lockForUpdate()->where('order_code', $orderCode)->first();
            if (!$order) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Không tìm thấy đơn hàng ' . $orderCode], 404);
            }

            if (round($amount) !== round((float) $order->total_price)) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Số tiền chuyển khoản không khớp với tổng đơn hàng.'], 422);
            }

            $latePayment = $order->order_status === 'cancelled';
            $existingPayment = $transactionCode
                ? Payment::where('transaction_code', $transactionCode)->first()
                : null;

            if ($existingPayment && (int) $existingPayment->order_id !== (int) $order->id) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Mã giao dịch đã được sử dụng cho đơn hàng khác.'], 409);
            }

            if ($order->payment_status === 'paid') {
                DB::commit();
                return response()->json([
                    'success' => true,
                    'order_code' => $order->order_code,
                    'payment_status' => 'paid',
                    'order_status' => $order->order_status,
                    'late_payment' => $order->order_status === 'cancelled',
                ], 200);
            }

            if ($existingPayment) {
                $existingPayment->update([
                    'amount' => $amount,
                    'payment_status' => 'success',
                    'paid_at' => now(),
                ]);
            } else {
                Payment::create([
                    'order_id' => $order->id,
                    'transaction_code' => $transactionCode ?? ('TXN-' . strtoupper(uniqid())),
                    'amount' => $amount,
                    'payment_status' => 'success',
                    'paid_at' => now(),
                ]);
            }

            if ($order->payment_status !== 'paid') {
                $order->update([
                    'payment_status' => 'paid',
                    'order_status' => $latePayment
                        ? 'cancelled'
                        : ($order->order_status === 'pending' ? 'processing' : $order->order_status),
                ]);
            }

            if ($latePayment) {
                $order->update([
                    'payment_review_required' => true,
                    'payment_review_reason' => 'Thanh toán đến sau khi đơn đã hết hạn hoặc bị hủy.',
                    'payment_resolution' => 'late_payment',
                    'payment_reviewed_at' => null,
                    'payment_reviewed_by' => null,
                ]);

                Log::warning('Late payment received for a cancelled order; manual review required.', [
                    'order_code' => $order->order_code,
                    'transaction_code' => $transactionCode,
                    'amount' => $amount,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'order_code' => $order->order_code,
                'payment_status' => 'paid',
                'order_status' => $order->order_status,
                'late_payment' => $latePayment,
                'message' => $latePayment
                    ? 'Thanh toán đã nhận sau khi đơn bị hủy; cần cửa hàng xác nhận thủ công.'
                    : null,
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}