<?php

return [
    'delivery_time_slots' => [
        '09:00', '09:30', '10:00', '10:30', '11:00', '11:30',
        '12:00', '12:30', '13:00', '13:30', '14:00', '14:30',
        '15:00', '15:30', '16:00', '16:30', '17:00', '17:30',
        '18:00', '18:30', '19:00', '19:30', '20:00',
    ],

    'shipping_zones' => [
        ['id' => 'ship_q1_q3', 'label' => 'Quận 1, Quận 3', 'fee' => 30000, 'inner_city' => true, 'contact_only' => false],
        ['id' => 'ship_q4_bt_pn', 'label' => 'Quận 4, Quận Bình Thạnh, Quận Phú Nhuận', 'fee' => 40000, 'inner_city' => true, 'contact_only' => false],
        ['id' => 'ship_q2_q5_q10_tb', 'label' => 'Quận 2, Quận 5, Quận 10, Quận Tân Bình', 'fee' => 50000, 'inner_city' => true, 'contact_only' => false],
        ['id' => 'ship_q6_q7_q8_q11_gv', 'label' => 'Quận 6, Quận 7, Quận 8, Quận 11, Quận Gò Vấp', 'fee' => 60000, 'inner_city' => true, 'contact_only' => false],
        ['id' => 'ship_q9_btan_nb', 'label' => 'Quận 9, Quận Bình Tân, Quận Nhà Bè', 'fee' => 70000, 'inner_city' => false, 'contact_only' => false],
        ['id' => 'ship_td_tphu', 'label' => 'TP. Thủ Đức, Quận Tân Phú', 'fee' => 80000, 'inner_city' => false, 'contact_only' => false],
        ['id' => 'ship_q12', 'label' => 'Quận 12', 'fee' => 100000, 'inner_city' => false, 'contact_only' => false],
        ['id' => 'ship_hm', 'label' => 'Huyện Hóc Môn', 'fee' => 110000, 'inner_city' => false, 'contact_only' => false],
        ['id' => 'ship_contact', 'label' => 'Quận Bình Chánh, Huyện Củ Chi, Bình Dương / Đồng Nai', 'fee' => 0, 'inner_city' => false, 'contact_only' => true],
    ],


    'payment' => [
    'bank_id' => env('BAFLORIST_BANK_ID', 'BIDV'),
    'account_no' => env('BAFLORIST_QR_ACCOUNT_NO', env('BAFLORIST_ACCOUNT_NO', '')),
    'account_name' => env('BAFLORIST_ACCOUNT_NAME', 'SHOP HOA TUOI BAFLORIST'),
    'timeout_seconds' => (int) env('BAFLORIST_PAYMENT_TIMEOUT', 90),
    'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET', ''),
],  



'sepay' => [
        'prefix' => env('SEPAY_ORDER_PREFIX', 'BAF'),
        'api_key' => env('SEPAY_WEBHOOK_API_KEY', ''),
        'account_number' => env('BAFLORIST_ACCOUNT_NO', ''),
        'virtual_account_number' => env('BAFLORIST_QR_ACCOUNT_NO', ''),
    ],



'recommendation' => [
    'top_n' => (int) env('BAFLORIST_RECOMMENDATION_TOP_N', 6),
],


    ];

