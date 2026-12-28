# Laravel QRIS Checkout Example

Contoh kecil dan bersih pola checkout QRIS yang saya pakai di produk production: buat order, minta QR ke provider, terima webhook, verifikasi tanda tangan, dan tandai order lunas tepat satu kali.

Repository ini contoh pola, bukan produk komersial saya. Tidak ada kredensial, data pelanggan, atau kode produk di dalamnya.

## Pola yang ditunjukkan

- Order dibuat dengan status `pending` dan total dalam rupiah bulat, bukan float.
- Webhook diverifikasi dengan HMAC dan perbandingan waktu-konstan sebelum dipercaya.
- Pembayaran bersifat idempotent: webhook yang sama datang dua kali tidak menggandakan efek.
- Jumlah yang dibayar dicocokkan dengan total order sebelum status berubah menjadi `paid`.
- Logika inti dipisah dari framework supaya bisa dites tanpa database.

## Struktur

- `src/QrisCheckout.php` — logika inti: buat order, verifikasi webhook, terapkan pembayaran.
- `tests/QrisCheckoutTest.php` — tes perilaku: tanda tangan salah ditolak, jumlah tidak cocok ditolak, webhook ganda aman.

## Pemakaian di Laravel

Di aplikasi Laravel, `QrisCheckout` dipanggil dari controller checkout dan controller webhook. Penyimpanan order memakai model Eloquent, rahasia webhook dibaca dari `.env`, dan efek setelah lunas (kirim akses, catat event Purchase) dijalankan dari satu tempat setelah status berubah.

```php
// routes/web.php
Route::post('/checkout', CheckoutController::class);
Route::post('/webhook/qris', QrisWebhookController::class);
```

## Lisensi

MIT. Silakan dipakai sebagai referensi.
