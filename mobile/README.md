# Arsipku — Aplikasi Mobile

Aplikasi Android untuk Arsipku, dibangun dengan Flutter. Aplikasi ini mengonsumsi REST API Laravel yang ada di folder `backend`, dan dipakai berdampingan dengan dasbor web di folder `web`.

Pengguna menyimpan dokumen pribadi beserta berkas lampirannya, lalu aplikasi menampilkan status masa berlaku setiap dokumen sehingga perpanjangan tidak terlewat.

## Prasyarat

Flutter SDK, Android Studio beserta satu emulator atau perangkat fisik, dan backend Arsipku yang sudah berjalan. Jalankan `php artisan serve` dari folder `backend` sebelum memulai aplikasi ini.

## Konfigurasi

Alamat API berada di `lib/config/api_config.dart`. Ubah nilainya bila backend berjalan di host atau port lain. Perlu diingat bahwa emulator Android menjangkau komputer melalui alias `10.0.2.2`, bukan `localhost`, sedangkan perangkat fisik memerlukan alamat IP komputer di jaringan WiFi yang sama.

## Menjalankan

```bash
flutter pub get
flutter run
```

Mengunggah berkas dokumen memakai pemilih berkas dan kamera, jadi aplikasi akan meminta izin terkait saat fitur itu pertama kali dipakai.

## Pengujian

```bash
flutter analyze
flutter test
```

Perintah pertama harus menghasilkan `No issues found!`, perintah kedua menjalankan pengujian unit untuk pemetaan model dokumen dari balasan API. Keduanya juga dijalankan otomatis oleh GitHub Actions pada setiap perubahan di folder ini.

## Struktur `lib`

| Folder | Isi |
| --- | --- |
| `config` | `api_config.dart`, alamat REST API |
| `models` | `user.dart`, `category.dart`, `document.dart`, `document_file.dart` |
| `providers` | `auth_provider.dart`, state sesi pengguna |
| `screens` | Satu berkas per layar |
| `services` | `api_client.dart` untuk permintaan HTTP, `auth_service.dart` untuk masuk dan daftar, `document_service.dart` untuk dokumen dan lampirannya |
| `widgets` | `expiry_badge.dart`, penanda warna status masa berlaku |

## Layar

| Berkas | Fungsi |
| --- | --- |
| `login_screen.dart` | Masuk dengan akun yang sudah ada |
| `register_screen.dart` | Mendaftarkan akun baru |
| `dashboard_screen.dart` | Daftar dokumen beserta status masa berlakunya |
| `document_form_screen.dart` | Menambah dan menyunting dokumen |
| `document_detail_screen.dart` | Rincian dokumen, lampiran, unggah berkas, dan hapus |