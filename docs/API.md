# Dokumentasi API

**Aplikasi:** Arsipku
**Base URL (lokal):** `http://127.0.0.1:8000/api`
**Format:** JSON. Kirim header `Accept: application/json` dan `Content-Type: application/json`.
**Autentikasi:** Bearer token (Laravel Sanctum). Untuk endpoint yang butuh login, kirim header `Authorization: Bearer <token>`.

Dokumen ini diperbarui seiring bertambahnya endpoint.

## Ringkasan Endpoint

| Method | Endpoint | Login? | Fungsi | Kebutuhan (SRS) |
|---|---|---|---|---|
| POST | `/auth/register` | Tidak | Mendaftar akun baru | FR-01 |
| POST | `/auth/login` | Tidak | Login dan menerima token | FR-01 |
| GET | `/auth/me` | Ya | Data pengguna yang sedang login | FR-01 |
| POST | `/auth/logout` | Ya | Mencabut token yang sedang dipakai | FR-02 |
| GET | `/categories` | Ya | Daftar kategori bawaan dan milik sendiri | FR-03, FR-09 |
| POST | `/categories` | Ya | Menambah kategori sendiri | FR-03 |
| PUT/PATCH | `/categories/{id}` | Ya | Mengubah kategori sendiri | FR-03 |
| DELETE | `/categories/{id}` | Ya | Menghapus kategori sendiri yang tidak terpakai | FR-03 |
| GET | `/documents` | Ya | Daftar dokumen dengan pencarian, filter, paginasi | FR-06, FR-09 |
| POST | `/documents` | Ya | Menambah dokumen | FR-03 |
| GET | `/documents/{id}` | Ya | Detail dokumen | FR-06 |
| PUT/PATCH | `/documents/{id}` | Ya | Mengubah dokumen | FR-06 |
| DELETE | `/documents/{id}` | Ya | Menghapus dokumen (soft delete) | FR-06 |
| POST | `/documents/{id}/renew` | Ya | Menandai dokumen sudah diperpanjang | FR-14 |
| GET | `/documents/summary` | Ya | Ringkasan dokumen untuk dashboard | FR-08 |
| POST | `/documents/{id}/files` | Ya | Mengunggah berkas (JPG, PNG, PDF) ke dokumen | FR-04, FR-05 |
| GET | `/documents/{id}/files/{fileId}` | Ya | Mengunduh atau menampilkan berkas | FR-04, FR-07 |
| DELETE | `/documents/{id}/files/{fileId}` | Ya | Menghapus berkas dokumen | FR-04 |

Endpoint register dan login dibatasi 10 permintaan per menit. Pengguna hanya dapat mengakses dokumen miliknya sendiri (FR-07): dokumen milik orang lain menghasilkan `403 Forbidden`.

---

## Autentikasi

### POST `/auth/register`

```json
{
  "name": "Dylan Akmal",
  "email": "dylan@example.com",
  "password": "rahasia123",
  "password_confirmation": "rahasia123",
  "device_name": "web"
}
```

Aturan: `password` minimal 8 karakter dan mengandung huruf serta angka; `email` harus unik; `device_name` opsional (nama token). Response `201 Created` berisi `data.user` dan `data.token`. Sistem juga membuat pengaturan pengingat bawaan (H-30, H-14, H-7, H-1).

### POST `/auth/login`

Body: `email`, `password`, `device_name` (opsional). Response `200 OK` berisi `data.user` dan `data.token`. Kredensial salah menghasilkan `422` dengan pesan "Email atau kata sandi salah."

### GET `/auth/me`

Response `200 OK` berisi `data` pengguna. Tanpa token yang valid: `401 Unauthorized`.

### POST `/auth/logout`

Mencabut token yang sedang dipakai. Response `200 OK`.

---

## Kategori

Kategori bawaan (SIM, STNK, Pajak Kendaraan, Paspor, BPJS, Garansi Barang, Lainnya) tampil untuk semua pengguna dan tidak dapat diubah atau dihapus. Pengguna dapat membuat kategori sendiri.

### GET `/categories`

```json
{
  "data": [
    { "id": 1, "name": "SIM", "icon": null, "is_default": true },
    { "id": 8, "name": "Sertifikat", "icon": "award", "is_default": false }
  ]
}
```

### POST `/categories`

Body: `name` (wajib, maksimal 100, tidak boleh sama dengan kategori bawaan atau milik sendiri), `icon` (opsional). Response `201 Created`.

### PUT/PATCH `/categories/{id}`

Body sama seperti tambah, semua field opsional. Kategori bawaan atau milik orang lain: `403`.

### DELETE `/categories/{id}`

Response `200 OK`. Jika kategori masih dipakai dokumen (termasuk yang sudah dihapus lunak): `409 Conflict`.

---

## Dokumen

Bentuk data dokumen:

```json
{
  "id": 5,
  "title": "SIM A",
  "document_number": "1234567890",
  "expiry_date": "2026-11-15",
  "days_until_expiry": 48,
  "expiry_status": "valid",
  "notes": null,
  "status": "active",
  "renewed_at": null,
  "category": { "id": 1, "name": "SIM", "icon": null, "is_default": true },
  "created_at": "2026-09-28T04:30:00+00:00"
}
```

`expiry_status` bernilai salah satu dari: `expired` (sudah lewat), `expiring_soon` (0 sampai 30 hari lagi), `valid` (lebih dari 30 hari), `no_expiry` (tanpa tanggal berlaku). `document_number` disimpan terenkripsi di database.

### GET `/documents`

Query opsional:

| Parameter | Nilai | Keterangan |
|---|---|---|
| `search` | teks | Mencari pada judul dokumen |
| `category_id` | angka | Filter kategori |
| `expiry` | `expired`, `expiring_soon`, `valid`, `no_expiry` | Filter status masa berlaku |
| `status` | `active`, `archived` | Default `active` |
| `per_page` | 1 sampai 50 | Default 15 |
| `page` | angka | Nomor halaman |

Urutan: yang paling dekat kedaluwarsa lebih dulu, dokumen tanpa tanggal di paling akhir. Response berisi `data`, `links`, dan `meta` (paginasi).

### POST `/documents`

```json
{
  "category_id": 1,
  "title": "SIM A",
  "document_number": "1234567890",
  "expiry_date": "2026-11-15",
  "notes": "Perpanjang lewat SIM Keliling"
}
```

Wajib: `category_id` (kategori bawaan atau milik sendiri) dan `title`. `expiry_date` opsional dengan format `YYYY-MM-DD`. Response `201 Created`.

### GET `/documents/{id}`

Response `200 OK` berisi `data` dokumen.

### PUT/PATCH `/documents/{id}`

Semua field opsional; boleh mengirim sebagian saja. Tambahan field `status` (`active` atau `archived`). Response `200 OK`.

### DELETE `/documents/{id}`

Soft delete: baris tetap ada dengan `deleted_at` terisi dan tidak muncul lagi di daftar. Response `200 OK`.

### POST `/documents/{id}/renew`

```json
{ "expiry_date": "2031-11-15" }
```

Tanggal baru harus setelah hari ini. Sistem memperbarui `expiry_date`, mengisi `renewed_at`, dan mengembalikan status ke `active`. Response `200 OK`.

### GET `/documents/summary`

Menghitung dokumen berstatus `active`.

```json
{
  "data": {
    "expiring_soon_days": 30,
    "counts": {
      "total": 8,
      "expired": 1,
      "expiring_soon": 2,
      "valid": 4,
      "no_expiry": 1
    },
    "upcoming": [ { "...": "maksimal 10 dokumen yang sudah lewat atau segera habis" } ]
  }
}
```

---
### Berkas Dokumen

Berkas disimpan di penyimpanan privat dan hanya dapat diakses oleh pemilik dokumen lewat API dengan token. Satu dokumen maksimal memiliki 10 berkas.

**POST `/documents/{id}/files`**

Kirim sebagai `multipart/form-data` dengan satu field bernama `file`. Format yang diterima: JPG, JPEG, PNG, PDF, dengan ukuran maksimal 5 MB. Untuk beberapa halaman (misalnya depan dan belakang), panggil endpoint ini berulang kali. Response `201 Created`:

```json
{
  "message": "Berkas berhasil diunggah.",
  "data": {
    "id": 1,
    "original_name": "sim-depan.jpg",
    "mime_type": "image/jpeg",
    "size_bytes": 184320,
    "sort_order": 1,
    "url": "http://127.0.0.1:8000/api/documents/1/files/1",
    "created_at": "2026-09-28T08:10:00+00:00"
  }
}
```

Kegagalan: `422` jika format atau ukuran tidak sesuai atau jumlah berkas sudah 10; `403` jika dokumen milik pengguna lain.

**GET `/documents/{id}/files/{fileId}`**

Mengirim isi berkas (gambar atau PDF). Wajib menyertakan header `Authorization`, sehingga di aplikasi web dan mobile berkas ditampilkan dengan permintaan berautentikasi, bukan tautan biasa. Berkas yang bukan milik dokumen tersebut menghasilkan `404`.

**DELETE `/documents/{id}/files/{fileId}`**

Menghapus catatan berkas beserta berkas fisiknya. Response `200 OK`.

`GET /documents/{id}` sekarang juga menyertakan daftar `files`, dan `GET /documents` menyertakan `files_count` di tiap dokumen.


## Kode Status Umum

| Kode | Arti |
|---|---|
| 200 | Berhasil |
| 201 | Data berhasil dibuat |
| 401 | Belum login atau token tidak valid |
| 403 | Data milik pengguna lain atau tidak boleh diubah |
| 404 | Data tidak ditemukan |
| 409 | Konflik (misalnya kategori masih dipakai) |
| 422 | Validasi gagal, detail ada di `errors` |
| 429 | Terlalu banyak permintaan |