# Arsipku

[![Backend Tests](https://github.com/Dylan-Akmal/arsipku/actions/workflows/backend-tests.yml/badge.svg)](https://github.com/Dylan-Akmal/arsipku/actions/workflows/backend-tests.yml)
[![Web Build](https://github.com/Dylan-Akmal/arsipku/actions/workflows/web-build.yml/badge.svg)](https://github.com/Dylan-Akmal/arsipku/actions/workflows/web-build.yml)
[![Mobile Checks](https://github.com/Dylan-Akmal/arsipku/actions/workflows/mobile-checks.yml/badge.svg)](https://github.com/Dylan-Akmal/arsipku/actions/workflows/mobile-checks.yml)

Aplikasi pengelola dokumen pribadi dengan pengingat otomatis sebelum masa berlakunya habis. Dibangun sebagai project full-stack dengan backend API, dashboard web, dan aplikasi mobile.

Banyak orang punya beberapa dokumen dengan masa berlaku berbeda-beda — SIM, STNK, pajak kendaraan, paspor, BPJS, garansi barang — dan sering lupa memperpanjangnya hingga terlambat. Arsipku menyatukan penyimpanan dokumen dan pengingat dalam satu tempat yang bisa diakses dari web maupun HP.

## Fitur

- Registrasi dan login dengan token (Laravel Sanctum)
- Kelola kategori dokumen (bawaan dan buatan sendiri)
- Tambah, ubah, hapus, dan cari dokumen dengan filter status masa berlaku (sudah habis, segera habis, masih berlaku, tanpa batas)
- Unggah, lihat, dan hapus berkas dokumen (foto/PDF) yang disimpan di penyimpanan privat
- Perpanjang dokumen, dengan riwayat perpanjangan tersimpan
- Pengingat otomatis lewat email pada H-30, H-14, H-7, dan H-1 sebelum masa berlaku habis, dengan pencatatan riwayat agar tidak terkirim ganda
- Fitur sampah: dokumen yang dihapus bisa dipulihkan kembali
- Dashboard ringkasan: jumlah dokumen per status masa berlaku
- Tampilan web (Vue) dan aplikasi mobile (Flutter) dengan fitur yang setara

## Teknologi

**Backend** — Laravel 12, Sanctum untuk autentikasi token, MySQL, soft delete untuk dokumen, penjadwal (`Schedule`) untuk pengingat harian.

**Web** — Vue 3, Vite, Pinia untuk state management, Vue Router, Axios, Tailwind CSS.

**Mobile** — Flutter, Provider untuk state management, Dio untuk pemanggilan API, flutter_secure_storage untuk menyimpan token, image_picker untuk unggah foto dari kamera atau galeri.

## Struktur Folder

```
arsipku/
├── backend/   → REST API Laravel
├── web/       → Dashboard web Vue 3
├── mobile/    → Aplikasi mobile Flutter
└── docs/      → Dokumentasi (SRS, ERD, API)
```

## Dokumentasi

- [Software Requirements Specification](docs/SRS.md)
- [Desain Database (ERD)](docs/ERD.md)
- [Dokumentasi API](docs/API.md)

## Menjalankan Secara Lokal

### Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# Atur koneksi database di .env, lalu:
php artisan migrate --seed
php artisan serve
```

Backend berjalan di `http://127.0.0.1:8000`.

### Web

![Dashboard Web](docs/screenshots/web-dashboard.png)
![Login Web](docs/screenshots/web-login.png)

```bash
cd web
npm install
cp .env.example .env
npm run dev
```

Buka `http://localhost:5173` (atau port lain yang ditampilkan di terminal).

### Mobile

![Dashboard Mobile](docs/screenshots/mobile-dashboard.png)
![Detail Dokumen Mobile](docs/screenshots/mobile-detail.png)

```bash
cd mobile
flutter pub get
flutter run
```

Catatan: aplikasi mobile memanggil API lewat `10.0.2.2` (alamat khusus Android Emulator yang diarahkan ke `127.0.0.1` komputer host), diatur di `mobile/lib/config/api_config.dart`. Sesuaikan jika menjalankan di perangkat fisik atau platform lain.

### Pengingat Otomatis

Untuk menguji pengiriman pengingat secara manual:

```bash
cd backend
php artisan reminders:send
```

Di lingkungan produksi, jalankan `php artisan schedule:work` (atau atur cron job) agar pengingat terkirim otomatis setiap hari.

## Penulis

Dylan Akmal Adi Mahendra