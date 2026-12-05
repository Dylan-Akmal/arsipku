# Arsipku — Dasbor Web

Antarmuka web Arsipku. Dibangun dengan Vue 3 (Composition API), Vite, Tailwind CSS, Pinia, dan Vue Router. Aplikasi ini mengonsumsi REST API Laravel yang ada di folder `backend`.

## Prasyarat

Node.js 20.19 atau lebih baru, serta backend Arsipku yang sudah berjalan. Jalankan `php artisan serve` dari folder `backend` sebelum memulai aplikasi web ini.

## Konfigurasi

Alamat API dibaca dari berkas `.env` di folder ini:

```
VITE_API_BASE_URL=http://127.0.0.1:8000/api
```

Ubah nilainya bila backend berjalan di host atau port lain. Berkas ini tidak memuat rahasia apa pun, hanya alamat API.

## Menjalankan

```bash
npm install
npm run dev
```

Aplikasi terbuka di `http://localhost:5173`. Daftarkan akun baru lewat halaman registrasi, atau masuk dengan akun yang sudah dibuat sebelumnya.

## Build produksi

```bash
npm run build
npm run preview
```

Hasil build berada di folder `dist`. Perintah `npm run build` juga dijalankan otomatis oleh GitHub Actions pada setiap perubahan di folder ini.

## Struktur `src`

| Folder | Isi |
| --- | --- |
| `assets` | Gambar dan ikon |
| `components` | `DocumentFormModal.vue`, `ConfirmDeleteModal.vue`, `ExpiryBadge.vue` |
| `lib` | `api.js` (Axios beserta interceptor token), `documents.js` (pemanggilan endpoint dokumen) |
| `router` | `index.js`, definisi rute beserta penjaga autentikasi |
| `stores` | `auth.js`, state Pinia untuk token dan data pengguna |
| `views` | Satu berkas per halaman |

Di luar folder tersebut ada `App.vue` sebagai akar komponen dan `main.js` sebagai titik masuk.

## Halaman

| Berkas | Fungsi |
| --- | --- |
| `LoginView.vue` | Masuk ke akun |
| `RegisterView.vue` | Mendaftarkan akun baru |
| `DashboardView.vue` | Daftar dokumen beserta status masa berlakunya |
| `DocumentDetailView.vue` | Rincian dokumen beserta berkas lampirannya |
| `TrashView.vue` | Dokumen terhapus, dapat dipulihkan kembali |

## Autentikasi

Token Sanctum disimpan di `localStorage` dan disisipkan otomatis ke setiap permintaan oleh interceptor di `lib/api.js`. Penjaga rute di `router/index.js` mencegah halaman selain masuk dan daftar diakses tanpa token.