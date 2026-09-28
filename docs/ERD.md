# Desain Database (ERD)

**Aplikasi:** Arsipku
**Versi Dokumen:** 0.1 (Draf)
**Acuan:** [SRS](SRS.md), khususnya FR-01 sampai FR-14

---

## 1. Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ DOCUMENTS : memiliki
    USERS ||--o{ CATEGORIES : "membuat kategori sendiri"
    USERS ||--o| REMINDER_SETTINGS : mengatur
    USERS ||--o{ DEVICE_TOKENS : "mendaftarkan perangkat"
    CATEGORIES ||--o{ DOCUMENTS : mengelompokkan
    DOCUMENTS ||--o{ DOCUMENT_FILES : "memiliki berkas"
    DOCUMENTS ||--o{ REMINDER_LOGS : "riwayat pengingat"

    USERS {
        bigint id PK
        string name
        string email UK
        string password "hash"
        timestamp email_verified_at "nullable"
        timestamp created_at
        timestamp updated_at
    }

    CATEGORIES {
        bigint id PK
        bigint user_id FK "null untuk kategori bawaan"
        string name
        string icon "nullable"
        timestamp created_at
        timestamp updated_at
    }

    DOCUMENTS {
        bigint id PK
        bigint user_id FK
        bigint category_id FK
        string title
        text document_number "nullable, terenkripsi"
        date expiry_date "nullable untuk dokumen tanpa masa berlaku"
        text notes "nullable"
        string status "active, renewed, archived"
        timestamp renewed_at "nullable"
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at "soft delete"
    }

    DOCUMENT_FILES {
        bigint id PK
        bigint document_id FK
        string storage_path "lokasi di penyimpanan privat"
        string original_name
        string mime_type
        int size_bytes
        int sort_order "urutan halaman, misal depan dan belakang"
        timestamp created_at
    }

    REMINDER_SETTINGS {
        bigint id PK
        bigint user_id FK, UK
        json days_before "contoh: [30,14,7,1]"
        boolean notify_push
        boolean notify_email
        time notify_at "jam pengiriman"
        timestamp updated_at
    }

    DEVICE_TOKENS {
        bigint id PK
        bigint user_id FK
        string token UK "token FCM"
        string platform "android, ios, web"
        timestamp last_used_at
        timestamp created_at
    }

    REMINDER_LOGS {
        bigint id PK
        bigint document_id FK
        date expiry_date "salinan tanggal saat pengingat dikirim"
        int days_before
        string channel "push, email"
        string status "sent, failed"
        text error_message "nullable"
        timestamp sent_at
    }
```

---

## 2. Kamus Data Ringkas

| Tabel | Fungsi | Kebutuhan terkait |
|---|---|---|
| `users` | Akun pengguna | FR-01, FR-02 |
| `categories` | Kategori dokumen; baris dengan `user_id` kosong adalah kategori bawaan (SIM, STNK, Pajak, Paspor, BPJS, Garansi) | FR-03, FR-09 |
| `documents` | Metadata dokumen dan tanggal berlaku | FR-03, FR-06, FR-08, FR-14 |
| `document_files` | Berkas foto atau PDF milik sebuah dokumen; satu dokumen bisa punya beberapa halaman | FR-04, FR-05 |
| `reminder_settings` | Preferensi pengingat per pengguna | FR-10, FR-11 |
| `device_tokens` | Token perangkat untuk notifikasi push | FR-10 |
| `reminder_logs` | Riwayat pengingat agar tidak terkirim ganda | FR-12 |

---

## 3. Catatan Desain

**Pencegahan pengingat ganda.** Tabel `reminder_logs` diberi unique index pada kombinasi `document_id`, `expiry_date`, `days_before`, dan `channel`. Kolom `expiry_date` ikut disimpan karena saat dokumen diperpanjang tanggalnya berubah, sehingga siklus pengingat berikutnya dianggap baru dan tetap terkirim.

**Perpanjangan dokumen (FR-14).** Saat pengguna menandai dokumen sudah diperpanjang, `expiry_date` diperbarui, `renewed_at` diisi, dan status kembali `active`. Riwayat pengingat lama tetap tersimpan.

**Data sensitif.** Kolom `document_number` memakai enkripsi tingkat aplikasi (Laravel `encrypted` cast). Berkas disimpan di disk privat dan hanya dilayani lewat endpoint yang memeriksa kepemilikan (FR-07), jadi kolom `storage_path` tidak pernah berupa URL publik.

**Soft delete.** Dokumen yang dihapus hanya ditandai lewat `deleted_at` supaya penghapusan tidak sengaja masih bisa dipulihkan. Berkas fisik dihapus oleh proses pembersihan terjadwal setelah masa tenggang.

**Indeks yang disarankan.** Indeks pada `documents(user_id, expiry_date)` untuk mempercepat ringkasan dokumen yang akan habis (FR-08) dan pemeriksaan harian oleh penjadwal, serta indeks pada `documents(user_id, category_id)` untuk filter kategori (FR-09).

**Kategori bawaan.** Diisi lewat seeder Laravel sehingga setiap instalasi baru langsung punya kategori dasar tanpa input manual.
