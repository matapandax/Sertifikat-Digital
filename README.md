# Sertifikat Digital

Aplikasi Laravel untuk mockup platform penerbitan, pengelolaan, dan verifikasi sertifikat digital. Tampilan dan alurnya dibuat seperti dashboard credential modern: ada manajemen group/course, desain sertifikat, penerbitan credential massal, halaman verifikasi publik, analytics, credit usage, integrasi, dan proof blockchain yang statusnya ditampilkan secara jujur sesuai konfigurasi.

Repository ini berisi source aplikasi. Folder ekspor desain `Flow_Certificate/` sengaja tidak ikut GitHub karena ukurannya besar dan hanya dipakai sebagai referensi lokal.

## Fitur Utama

- Dashboard credential dengan ringkasan issued, opened, shared, dan activity.
- Manajemen group/course untuk menampung credential per program.
- Editor dan daftar desain sertifikat digital.
- Penerbitan credential manual, import, export, dan download template.
- Halaman detail credential dengan link publik dan proof.
- Verifikasi publik lewat verification key: `/verify/{verificationKey}`.
- Verifikasi proof blockchain lewat block hash: `/credentials/verify/{blockHash}`.
- Credit ledger sederhana untuk top up dan penggunaan penerbitan credential.
- Integrasi Open edX, LinkedIn, dan webhook sebagai konfigurasi awal.
- Blockchain anchoring opsional untuk Polygon Amoy atau jaringan lain via JSON-RPC.

## Stack

- PHP 8.3+
- Laravel 13
- SQLite sebagai default local database
- Vite 8
- Tailwind CSS 4
- Pest untuk test

## Setup Lokal

Clone repository:

```bash
git clone https://github.com/matapandax/Sertifikat-Digital.git
cd Sertifikat-Digital
```

Install dependency:

```bash
composer install
npm install
```

Siapkan environment:

```bash
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
```

Build asset:

```bash
npm run build
```

Jalankan aplikasi:

```bash
php artisan serve
```

Lalu buka:

```text
http://127.0.0.1:8000
```

Jika memakai Laravel Herd, park folder `Herd` dan buka:

```text
http://sertifikat.test
```

## Perintah Pengembangan

Jalankan Vite saat mengembangkan UI:

```bash
npm run dev
```

Jalankan test:

```bash
php artisan test
```

Atau lewat script Composer:

```bash
composer test
```

## Route Penting

| Halaman | Route |
| --- | --- |
| Dashboard | `/` |
| Groups | `/groups` |
| Designs | `/designs` |
| Design editor | `/designs/editor` |
| Collections | `/collections` |
| Analytics | `/analytics` |
| Integrations | `/integrations` |
| Create credential | `/credentials/create` |
| Public verification | `/verify/{verificationKey}` |
| Blockchain proof | `/credentials/verify/{blockHash}` |

## Blockchain Proof

Blockchain bersifat opsional. Default `.env.example` mematikan blockchain:

```env
BLOCKCHAIN_ENABLED=false
BLOCKCHAIN_NETWORK=polygon-amoy
BLOCKCHAIN_CHAIN_ID=80002
BLOCKCHAIN_RPC_URL=
BLOCKCHAIN_FROM_ADDRESS=
BLOCKCHAIN_TO_ADDRESS=
BLOCKCHAIN_EXPLORER_URL=https://amoy.polygonscan.com/tx/
```

Jika `BLOCKCHAIN_ENABLED=false` atau RPC belum lengkap, aplikasi tidak akan menampilkan bukti palsu sebagai sudah anchored. Status proof akan tetap menunjukkan kondisi yang sesuai, misalnya pending configuration.

Untuk mencoba anchoring ulang setelah konfigurasi RPC tersedia:

```bash
php artisan certificates:anchor-blockchain
```

Batasi jumlah record:

```bash
php artisan certificates:anchor-blockchain --limit=10
```

## Data Demo

Seeder mengisi data awal berupa:

- user demo `test@example.com`
- group/course contoh
- credential contoh
- desain sertifikat awal
- credit top up awal
- konfigurasi integrasi Open edX, LinkedIn, dan webhook

Jalankan ulang seeder:

```bash
php artisan migrate:fresh --seed
```

## Catatan Repository

Yang tidak ikut GitHub:

- `.env`
- `database/*.sqlite`
- `vendor/`
- `node_modules/`
- `storage` runtime cache/log
- `bootstrap/cache/*.php`
- `Flow_Certificate/`

Yang ikut GitHub:

- source Laravel
- migration dan seeder
- view Blade
- CSS/JS aplikasi
- asset publik kecil di `public/flow-assets`
- test

## Status

Ini adalah mockup fungsional untuk sertifikat digital. Beberapa integrasi eksternal disiapkan sebagai konfigurasi dan UI, tetapi tetap perlu credential/API production jika ingin dipakai sebagai sistem live.
