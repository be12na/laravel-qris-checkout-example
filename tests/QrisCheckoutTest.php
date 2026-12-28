<?php

declare(strict_types=1);

require __DIR__ . '/../src/QrisCheckout.php';

function check(bool $condition, string $label): void
{
    if (!$condition) {
        fwrite(STDERR, "GAGAL: {$label}\n");
        exit(1);
    }
    echo "OK: {$label}\n";
}

$checkout = new QrisCheckout('rahasia-tes');
$checkout->createOrder('ORD-1', 99000);

$body = json_encode(['order_id' => 'ORD-1', 'amount' => 99000]);

// Tanda tangan salah ditolak.
try {
    $checkout->handleWebhook($body, 'tanda-tangan-palsu');
    check(false, 'tanda tangan salah harus ditolak');
} catch (RuntimeException) {
    check(true, 'tanda tangan salah ditolak');
}
check($checkout->status('ORD-1') === 'pending', 'order tetap pending sesudah webhook palsu');

// Jumlah tidak cocok ditolak.
$wrongAmount = json_encode(['order_id' => 'ORD-1', 'amount' => 1000]);
try {
    $checkout->handleWebhook($wrongAmount, $checkout->sign($wrongAmount));
    check(false, 'jumlah tidak cocok harus ditolak');
} catch (RuntimeException) {
    check(true, 'jumlah tidak cocok ditolak');
}

// Webhook sah melunasi order tepat satu kali.
check($checkout->handleWebhook($body, $checkout->sign($body)) === true, 'webhook sah melunasi order');
check($checkout->status('ORD-1') === 'paid', 'status order paid');
check($checkout->handleWebhook($body, $checkout->sign($body)) === false, 'webhook ganda tidak menggandakan efek');

echo "Semua tes lulus.\n";
