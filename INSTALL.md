# DarbelinkPay PHP SDK — Panduan Install

## Persyaratan

- PHP 8.2+
- Composer 2.x
- Akses ke GitHub repo ini (private — butuh SSH key atau GitHub token)

---

## 1. Konfigurasi Composer di Project Anda

Tambahkan repository dan dependency berikut ke `composer.json` project Anda:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/risnadar/darbelinkpay-php"
        }
    ],
    "require": {
        "risnadar/darbelinkpay-php": "^1.0"
    }
}
```

Lalu jalankan:

```bash
composer install
```

---

## 2. Autentikasi GitHub (repo private)

Jika repo bersifat private, Composer membutuhkan akses GitHub. Dua cara:

**Opsi A — GitHub Personal Access Token:**

Buat token di: GitHub → Settings → Developer settings → Personal access tokens  
Scope yang diperlukan: `read:packages` atau `repo`

Simpan di `~/.composer/auth.json`:
```json
{
    "github-oauth": {
        "github.com": "ghp_xxxxxxxxxxxxxxxxxxxx"
    }
}
```

**Opsi B — SSH Key:**

Gunakan SSH URL di repositories:
```json
{
    "url": "git@github.com:risnadar/darbelinkpay-php.git"
}
```
Pastikan SSH key sudah terdaftar di akun GitHub Anda.

---

## 3. Contoh Penggunaan

```php
<?php

require 'vendor/autoload.php';

use Risnadar\DarbelinkPay\DarbelinkPayClient;
use Risnadar\DarbelinkPay\Exceptions\AuthenticationException;
use Risnadar\DarbelinkPay\Exceptions\RateLimitException;
use Risnadar\DarbelinkPay\Exceptions\ApiException;

$client = new DarbelinkPayClient(
    baseUrl: 'https://pay.darbelinkpay.id',
    apiKey:  'your-api-key',
    apiSecret: 'your-api-secret',
);

try {
    // Cek saldo
    $balance = $client->balance()->inquiry('0115476117');
    echo "Saldo: " . $balance['data']['balance'] . "\n";

    // Inquiry rekening
    $account = $client->account()->inquiry('0115476117');
    echo "Nama: " . $account['data']['accountName'] . "\n";

    // Transfer BI-FAST
    $transfer = $client->transfer()->bifast([
        'partner_reference_no' => 'TRX-' . uniqid(),
        'source_account_no'    => '0115476117',
        'beneficiary_account'  => '0115476151',
        'beneficiary_bank_code'=> '009',
        'amount'               => '100000',
        'remark'               => 'Pembayaran invoice #001',
    ]);
    echo "Status transfer: " . $transfer['data']['status'] . "\n";

    // Cek status transfer
    $status = $client->transfer()->status('TRX-001');

    // Riwayat transaksi (dengan filter)
    $transactions = $client->transactions()->list([
        'status'     => 'success',
        'start_date' => '2026-06-01',
        'end_date'   => '2026-06-30',
        'per_page'   => 20,
    ]);

} catch (AuthenticationException $e) {
    // api_key atau api_secret salah / token expired
    echo "Auth error: " . $e->getMessage() . "\n";

} catch (RateLimitException $e) {
    // Terlalu banyak request — tunggu sesuai Retry-After
    echo "Rate limited. Coba lagi dalam " . $e->getRetryAfter() . " detik.\n";

} catch (ApiException $e) {
    echo "API error [{$e->getHttpStatus()}]: " . $e->getMessage() . "\n";
}
```

---

## 4. Versi

| Versi  | PHP minimum | Kompatibel dengan DarbelinkPay API |
|--------|-------------|-------------------------------------|
| v1.0.x | 8.2+        | v1 (OGP + SNAP)                     |

---

## 5. Keamanan

- `api_secret` **tidak pernah** muncul di log (otomatis di-redact)
- Token disimpan terenkripsi (AES-256-GCM) di file cache sementara
- Semua request ke production wajib menggunakan HTTPS — HTTP hanya diperbolehkan dengan `debug: true`
- Timestamp di-generate fresh tiap request untuk mencegah replay attack

---

## Kontak

Pertanyaan teknis: dev@risnadar.id
