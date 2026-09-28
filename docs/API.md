# Dokumentasi API

**Aplikasi:** Arsipku
**Base URL (lokal):** `http://127.0.0.1:8000/api`
**Format:** JSON. Kirim header `Accept: application/json` dan `Content-Type: application/json`.
**Autentikasi:** Bearer token (Laravel Sanctum). Untuk endpoint yang butuh login, kirim header `Authorization: Bearer <token>`.

Dokumen ini akan diperbarui seiring bertambahnya endpoint.

---

## Autentikasi

| Method | Endpoint | Login? | Fungsi | Kebutuhan (SRS) |
|---|---|---|---|---|
| POST | `/auth/register` | Tidak | Mendaftar akun baru | FR-01 |
| POST | `/auth/login` | Tidak | Login dan menerima token | FR-01 |
| GET | `/auth/me` | Ya | Data pengguna yang sedang login | FR-01 |
| POST | `/auth/logout` | Ya | Mencabut token yang sedang dipakai | FR-02 |

Endpoint register dan login dibatasi 10 permintaan per menit.

### POST `/auth/register`

Request:

```json
{
  "name": "Dylan Akmal",
  "email": "dylan@example.com",
  "password": "rahasia123",
  "password_confirmation": "rahasia123",
  "device_name": "web"
}
```

Aturan: `password` minimal 8 karakter dan mengandung huruf serta angka; `email` harus unik; `device_name` opsional (nama token, misalnya `web` atau `android`).

Response `201 Created`:

```json
{
  "message": "Registrasi berhasil.",
  "data": {
    "user": {
      "id": 1,
      "name": "Dylan Akmal",
      "email": "dylan@example.com",
      "created_at": "2026-09-28T04:30:00+00:00"
    },
    "token": "1|abcdef..."
  }
}
```

Saat registrasi, sistem juga membuat pengaturan pengingat bawaan (H-30, H-14, H-7, H-1).

### POST `/auth/login`

Request:

```json
{
  "email": "dylan@example.com",
  "password": "rahasia123",
  "device_name": "android"
}
```

Response `200 OK`: bentuknya sama dengan register, dengan pesan `Login berhasil.`

Jika kredensial salah, response `422 Unprocessable Content`:

```json
{
  "message": "Email atau kata sandi salah.",
  "errors": {
    "email": ["Email atau kata sandi salah."]
  }
}
```

### GET `/auth/me`

Header: `Authorization: Bearer <token>`

Response `200 OK`:

```json
{
  "data": {
    "id": 1,
    "name": "Dylan Akmal",
    "email": "dylan@example.com",
    "created_at": "2026-09-28T04:30:00+00:00"
  }
}
```

Tanpa token atau dengan token tidak valid, response `401 Unauthorized`.

### POST `/auth/logout`

Header: `Authorization: Bearer <token>`

Response `200 OK`:

```json
{
  "message": "Logout berhasil."
}
```

Token yang dipakai pada request ini dicabut dan tidak bisa dipakai lagi.
