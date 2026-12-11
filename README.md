# Stock Manager — Laravel 13 & Livewire 4

[![Tests](https://github.com/Rafaelhtp/stock-manager-laravel-livewire/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/Rafaelhtp/stock-manager-laravel-livewire/actions/workflows/tests.yml)

Aplikasi manajemen stok barang multi-user dengan arsitektur **Feature-First**. Dibangun dengan **Laravel 13**, **Livewire 4**, **Tailwind CSS 4**, dan **MySQL**. Fiturnya mencakup import/export Excel via **PhpSpreadsheet**, generator data stok berbasis **AI (API kompatibel OpenAI)**, panel admin read-only, serta otorisasi berbasis role dan kepemilikan data.

> Dikembangkan oleh Rafael Nobel Hutapea, PABWE 2026, Praktikum 7.

---

## Daftar Isi

- [Screenshots](#screenshots)
- [Fitur Utama](#fitur-utama)
- [Tech Stack](#tech-stack)
- [Struktur Direktori](#struktur-direktori)
- [Instalasi & Menjalankan Proyek](#instalasi--menjalankan-proyek)
- [Akun Demo](#akun-demo)
- [Konfigurasi Environment](#konfigurasi-environment)
- [Pengujian & CI](#pengujian--ci)
- [Deployment](#deployment)

---

## Screenshots

<table>
  <tr>
    <td align="center"><img src="docs/screenshots/stock-list.png" alt="Daftar Stock" width="420"><br><b>Daftar Stock</b></td>
    <td align="center"><img src="docs/screenshots/excel-import.png" alt="Import / Export Excel" width="420"><br><b>Import / Export Excel</b></td>
  </tr>
  <tr>
    <td align="center"><img src="docs/screenshots/admin-panel.png" alt="Halaman Admin" width="420"><br><b>Halaman Admin</b></td>
    <td align="center"><img src="docs/screenshots/ai-generator.png" alt="AI Stock Generator" width="420"><br><b>AI Stock Generator</b></td>
  </tr>
</table>

---

## Fitur Utama

### 1. CRUD Stock (`/stocks`)
- Kelola barang dengan atribut: nama, SKU, deskripsi, kuantitas, satuan, harga, dan stok minimum.
- **Status otomatis** dari kuantitas dan stok minimum (`StockStatus::fromQuantity`): `Tersedia`, `Stok Menipis`, `Stok Habis`.
- Penyesuaian kuantitas cepat (+/−) yang langsung memperbarui status.
- Pencarian dan filter status yang tersinkron ke query string, dengan paginasi.

### 2. Stock Detail (`/stocks/{stock}`)
- Halaman detail per barang, termasuk edit dan hapus.
- Upload foto sampul (gambar, maks. 5 MB) serta hapus foto.

### 3. Import / Export Excel (`StockExcelService`)
- **Export** ke `.xlsx` dengan header berwarna, border, dan kolom auto-size.
- **Import** dari `.xlsx`, `.xls`, atau `.csv` (maks. 10 MB) untuk bulk insert dengan validasi per baris.
- Kolom export: `No, Name, SKU, Description, Quantity, Unit, Price, Min Stock, Status, Created At`.
- Kolom import: `No, Name, SKU, Description, Quantity, Unit, Price, Min Stock, Status` . Jika kolom Status kosong atau tidak valid, status dihitung otomatis dari kuantitas dan stok minimum.

### 4. AI Stock Generator (`OpenAiStockGeneratorService`)
- Membuat beberapa item stok sekaligus dari prompt bahasa natural (misalnya "Buatkan 5 item ATK kantor").
- Endpoint, key, dan model diatur lewat `.env` (`OPENAI_ENDPOINT`, `OPENAI_KEY`, `OPENAI_MODEL`), sehingga kompatibel dengan OpenAI, OpenRouter, atau proxy kompatibel lainnya.
- Respons AI diparse dan divalidasi ke DTO `GeneratedStockItem`. Pengguna dapat meninjau hasilnya, memilih item, lalu menyimpannya.
- Service dipasang di belakang kontrak `AiClientInterface`, sehingga mudah di-mock saat pengujian.

### 5. Admin Panel (`UserList` & `AdminUserStockList`)
- `/admin/users`: daftar seluruh pengguna beserta jumlah stok masing-masing, dengan pencarian.
- `/admin/users/{user}/stocks`: melihat stok milik pengguna tertentu dalam mode **read-only**, lengkap dengan filter, pencarian, dan export Excel.
- Admin **tidak dapat** mengubah atau menghapus stok milik pengguna lain.

### 6. Profile (`/profile`)
- Ubah informasi akun dan password.
- Upload foto profil dengan crop, serta hapus foto.

### 7. Autentikasi & Otorisasi
- Login menggunakan **username atau email**. Registrasi publik otomatis memberi role `member`.
- `EnsureRole` (alias `role`): membatasi rute per role (`admin` / `member`).
- `EnsureStockOwnership` (alias `owns.stock`): member hanya dapat mengakses stok miliknya, dan request tulis hanya diizinkan untuk pemilik.
- `StockPolicy`: otorisasi di tingkat model (admin hanya dapat *view*; *update*/*delete* hanya oleh pemilik).

### 8. Keamanan
- **Rate limiting**: semua rute di `routes/web.php` dibatasi **60 request per menit**, dihitung per user (atau per IP untuk tamu) melalui `RateLimiter::for('web', ...)`. Request yang melebihi batas mendapat respons HTTP `429`.
- **Force HTTPS** melalui `FORCE_HTTPS=true`, atau otomatis aktif pada environment `production`.

---

## Tech Stack

| Komponen | Constraint | Versi terkunci (lockfile) |
|---|---|---|
| PHP | `^8.3` di `composer.json` | **≥ 8.4.1** diperlukan oleh `composer.lock` (Symfony 8.1) |
| Laravel Framework | `^13.17` | 13.39.0 |
| Livewire | `^4.4` | 4.4.8 |
| PhpSpreadsheet | `^5.10` | 5.10.0 |
| PHPUnit | `^12.5.12` | 12.5.42 |
| Tailwind CSS | `^4.0.0` | 4.x |
| Vite | `^8.0.0` | 8.x |
| Database | MySQL (development & produksi), SQLite in-memory (testing) | |

---

## Struktur Direktori

```
app/
├── Features/
│   ├── Admin/
│   │   ├── Livewire/
│   │   │   ├── AdminUserStockList.php
│   │   │   └── UserList.php
│   │   └── Services/
│   │       └── AdminUserService.php
│   ├── Ai/
│   │   ├── Contracts/
│   │   │   └── AiClientInterface.php
│   │   ├── DTO/
│   │   │   └── GeneratedStockItem.php
│   │   └── Services/
│   │       └── OpenAiStockGeneratorService.php
│   ├── Auth/
│   │   ├── Actions/
│   │   │   ├── LoginUserAction.php
│   │   │   └── RegisterUserAction.php
│   │   └── Livewire/
│   │       ├── Login.php
│   │       └── Register.php
│   ├── Profile/
│   │   ├── Livewire/
│   │   │   └── Profile.php
│   │   └── Services/
│   │       └── ProfileService.php
│   └── Stock/
│       ├── Contracts/
│       │   └── StockRepositoryInterface.php
│       ├── Enums/
│       │   └── StockStatus.php
│       ├── Livewire/
│       │   ├── StockDetail.php
│       │   └── StockList.php
│       ├── Models/
│       │   └── Stock.php
│       ├── Policies/
│       │   └── StockPolicy.php
│       ├── Repositories/
│       │   └── StockRepository.php
│       └── Services/
│           ├── StockExcelService.php
│           └── StockService.php
├── Http/
│   ├── Controllers/
│   │   └── Controller.php
│   └── Middleware/
│       ├── EnsureRole.php
│       └── EnsureStockOwnership.php
├── Models/
│   └── User.php
└── Providers/
    └── AppServiceProvider.php

database/
├── factories/
│   ├── StockFactory.php
│   └── UserFactory.php
├── migrations/
│   ├── 0001_01_01_000000_create_users_table.php
│   ├── 0001_01_01_000001_create_cache_table.php
│   ├── 0001_01_01_000002_create_jobs_table.php
│   ├── 2026_11_01_000003_create_stocks_table.php
│   └── 2026_11_02_000004_add_cover_image_path_to_stocks_table.php
└── seeders/
    └── DatabaseSeeder.php

tests/
├── Feature/
│   ├── Admin/AdminLivewireTest.php
│   ├── Auth/{LoginTest, RegisterTest}.php
│   ├── Profile/ProfileLivewireTest.php
│   ├── Stock/{StockDetailLivewireTest, StockListLivewireTest}.php
│   └── RoutingTest.php
├── Unit/
│   ├── DTO/GeneratedStockItemTest.php
│   ├── Enums/StockStatusTest.php
│   ├── Middleware/{EnsureRoleMiddlewareTest, EnsureStockOwnershipMiddlewareTest}.php
│   ├── Models/{StockModelTest, UserModelTest}.php
│   ├── Policies/StockPolicyTest.php
│   ├── Providers/AppServiceProviderTest.php
│   ├── Repositories/StockRepositoryTest.php
│   └── Services/{AdminUserServiceTest, OpenAiStockGeneratorServiceTest,
│                 ProfileServiceTest, StockExcelServiceTest, StockServiceTest}.php
└── TestCase.php
```

### Rute

| Method | URI | Akses |
|---|---|---|
| GET | `/` | Redirect sesuai role (admin → `/admin/users`, member → `/stocks`) |
| GET | `/login`, `/register` | Tamu |
| POST | `/logout` | Login |
| GET | `/stocks` | Member |
| GET | `/stocks/{stock}` | Member pemilik stok |
| GET | `/profile` | Login |
| GET | `/admin/users` | Admin |
| GET | `/admin/users/{user}/stocks` | Admin (read-only) |

---

## Instalasi & Menjalankan Proyek

**Prasyarat:** PHP ≥ 8.4.1 (dengan ekstensi `gd`, `zip`, `mbstring`, `xml`, `pdo_mysql`), Composer 2, Node.js, dan MySQL.

```bash
git clone https://github.com/Rafaelhtp/stock-manager-laravel-livewire.git
cd stock-manager-laravel-livewire

composer install
cp .env.example .env
php artisan key:generate

# Buat database `pabwe_p7_stock` di MySQL terlebih dahulu
php artisan migrate --seed
php artisan storage:link

npm install
npm run build

php artisan serve
```

Buka `http://localhost:8000`.

---

## Akun Demo

Dibuat oleh `database/seeders/DatabaseSeeder.php` (`php artisan migrate --seed`):

| Role | Username | Email | Password |
|---|---|---|---|
| Admin | `admin` | `admin@example.com` | `admin` |
| Member | `member` | `member@example.com` | `member` |

Akun `member` sudah memiliki 4 contoh data stok (ATK dan bahan pokok) dengan status yang bervariasi.

> ⚠️ Akun ini hanya untuk demo. Ganti atau hapus sebelum dipakai di lingkungan produksi yang sebenarnya.

---

## Konfigurasi Environment

Salin `.env.example` ke `.env`, lalu isi nilai berikut. **Jangan pernah commit `.env` atau kredensial asli.**

```ini
APP_KEY=                      # diisi oleh: php artisan key:generate
FORCE_HTTPS=false

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pabwe_p7_stock
DB_USERNAME=root
DB_PASSWORD=

# AI Stock Generator (API kompatibel OpenAI)
OPENAI_ENDPOINT=https://api.openai.com/v1
OPENAI_KEY=                   # API key Anda
OPENAI_MODEL=gpt-4o-mini
```

---

## Pengujian & CI

```bash
php artisan test
```

Hasil verifikasi lokal terakhir (11 Desember 2026, PHP 8.5):

```text
Tests:    108 passed (534 assertions)
```

Test berjalan di atas SQLite in-memory (lihat `phpunit.xml`), sehingga tidak membutuhkan MySQL. Layanan AI di-mock, jadi tidak ada panggilan API sungguhan.

**Laporan coverage** (membutuhkan driver PCOV atau Xdebug):

```bash
php artisan test --coverage
# atau: composer test  (teks + HTML di coverage-html/)
```

**Continuous Integration:**

- **GitHub Actions** (`.github/workflows/tests.yml`) menjalankan test suite dengan PCOV pada PHP 8.4 dan 8.5 di setiap push dan pull request ke `main`. Angka coverage tercetak di log workflow.
- **Jenkins** (`Jenkinsfile`) menjalankan PHPUnit, memeriksa coverage minimum, dan melakukan analisis SonarQube.

---

## Deployment

Panduan deploy ke Vercel dengan TiDB Cloud (MySQL serverless) tersedia di [`DEPLOY.md`](DEPLOY.md). Semua kredensial produksi diatur lewat **Vercel Environment Variables**, tidak pernah lewat file yang di-commit.
