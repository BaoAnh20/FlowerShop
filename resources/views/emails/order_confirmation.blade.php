<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Xác nhận đơn hàng {{ $order->order_code }} - BAFlorist</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f8f6f7; color: #222222; margin: 0; padding: 24px;">
    <div style="max-width: 640px; margin: 0 auto; background-color: #ffffff; border-radius: 12px; padding: 28px; border: 1px solid #ece6e8;">
        <h2 style="margin-top: 0; color: #6d1b2b;">BAFlorist — Xác Nhận Đơn Hàng</h2>
        <p style="margin: 0 0 16px;">
            Xin chào <strong>{{ $order->sender_name ?? $order->name }}</strong>, cảm ơn bạn đã đặt hoa tại <strong>BAFlorist</strong>.
            Hệ thống đã tiếp nhận đơn hàng của bạn với thông tin chi tiết bên dưới:
        </p>

        <div style="background-color: #fdf8f9; border-radius: 8px; padding: 14px 16px; margin-bottom: 20px; font-size: 14px; line-height: 1.6;">
            <div><strong>Mã đơn hàng:</strong> {{ $order->order_code }}</div>
            <div><strong>Trạng thái đơn:</strong> {{ $order->order_status }}</div>
            <div><strong>Trạng thái thanh toán:</strong> {{ $order->payment_status }}</div>
            <div><strong>Người nhận:</strong> {{ $order->recipient_name ?? $order->name }} ({{ $order->recipient_phone ?? $order->phone }})</div>
            <div><strong>Địa chỉ giao hàng:</strong> {{ $order->address }}</div>
            @if(!empty($order->note))
                <div><strong>Ghi chú / Lịch giao:</strong> {{ $order->note }}</div>
            @endif
            @if(!empty($order->card_message))
                <div><strong>Lời nhắn thiệp:</strong> {{ $order->card_message }}</div>
            @endif
        </div>

        <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse; font-size: 14px; margin-bottom: 18px;">
            <thead>
                <tr style="background-color: #f3ecee; text-align: left;">
                    <th style="border-bottom: 1px solid #e2d6da;">Sản phẩm</th>
                    <th style="border-bottom: 1px solid #e2d6da; text-align: center;">SL</th>
                    <th style="border-bottom: 1px solid #e2d6da; text-align: right;">Đơn giá</th>
                    <th style="border-bottom: 1px solid #e2d6da; text-align: right;">Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->orderItems ?? [] as $item)
                    <tr>
                        <td style="border-bottom: 1px solid #f0eaec;">{{ $item->product_name }}</td>
                        <td style="border-bottom: 1px solid #f0eaec; text-align: center;">{{ $item->quantity }}</td>
                        <td style="border-bottom: 1px solid #f0eaec; text-align: right;">{{ number_format((float) $item->price, 0, ',', '.') }} ₫</td>
                        <td style="border-bottom: 1px solid #f0eaec; text-align: right;">{{ number_format((float) $item->subtotal, 0, ',', '.') }} ₫</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div style="text-align: right; font-size: 14px; line-height: 1.7;">
            <div>Phí giao hàng: <strong>{{ number_format((float) $order->shipping_fee, 0, ',', '.') }} ₫</strong></div>
            <div style="font-size: 16px; color: #6d1b2b;">
                Tổng thanh toán: <strong>{{ number_format((float) $order->total_price, 0, ',', '.') }} ₫</strong>
            </div>
        </div>

        <hr style="border: none; border-top: 1px solid #ece6e8; margin: 22px 0;">
        <p style="margin: 0; font-size: 12px; color: #666666;">
            Nếu cần hỗ trợ thêm, vui lòng liên hệ trực tiếp với cửa hàng BAFlorist và cung cấp mã đơn <strong>{{ $order->order_code }}</strong>.
        </p>
    </div>
</body>
</html>