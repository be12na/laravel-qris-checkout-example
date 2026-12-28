<?php

declare(strict_types=1);

/**
 * Pola inti checkout QRIS: order pending, webhook terverifikasi,
 * pembayaran idempotent. Tanpa ketergantungan framework supaya
 * perilakunya bisa dites langsung.
 */
final class QrisCheckout
{
    /** @var array<string, array{total: int, status: string}> */
    private array $orders = [];

    public function __construct(private readonly string $webhookSecret)
    {
    }

    /** Buat order baru. Total dalam rupiah bulat, tidak pernah float. */
    public function createOrder(string $orderId, int $totalRupiah): array
    {
        if ($totalRupiah <= 0) {
            throw new InvalidArgumentException('Total harus lebih dari nol.');
        }
        if (isset($this->orders[$orderId])) {
            throw new InvalidArgumentException('Order sudah ada.');
        }

        return $this->orders[$orderId] = ['total' => $totalRupiah, 'status' => 'pending'];
    }

    /** Tanda tangan webhook: HMAC-SHA256 atas isi mentah permintaan. */
    public function sign(string $rawBody): string
    {
        return hash_hmac('sha256', $rawBody, $this->webhookSecret);
    }

    /**
     * Terapkan webhook pembayaran.
     *
     * Mengembalikan true hanya bila panggilan ini yang mengubah order
     * menjadi lunas. Webhook ganda mengembalikan false dan tidak
     * menggandakan efek apa pun.
     */
    public function handleWebhook(string $rawBody, string $signature): bool
    {
        if (!hash_equals($this->sign($rawBody), $signature)) {
            throw new RuntimeException('Tanda tangan webhook tidak valid.');
        }

        $payload = json_decode($rawBody, true, flags: JSON_THROW_ON_ERROR);
        $orderId = (string) ($payload['order_id'] ?? '');
        $amount = (int) ($payload['amount'] ?? 0);

        if (!isset($this->orders[$orderId])) {
            throw new RuntimeException('Order tidak dikenal.');
        }
        if ($this->orders[$orderId]['status'] === 'paid') {
            return false; // idempotent: sudah pernah diproses
        }
        if ($amount !== $this->orders[$orderId]['total']) {
            throw new RuntimeException('Jumlah pembayaran tidak cocok dengan total order.');
        }

        $this->orders[$orderId]['status'] = 'paid';

        return true;
    }

    public function status(string $orderId): string
    {
        return $this->orders[$orderId]['status'] ?? 'unknown';
    }
}
