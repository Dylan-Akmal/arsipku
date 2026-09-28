# Software Requirements Specification (SRS)

- **Nama Aplikasi:** Arsipku (nama sementara)
- **Versi Dokumen:** 0.1 (Draf)
- **Platform:** Web (dashboard) dan Mobile (Flutter), dengan Laravel REST API sebagai backend

---

## 1. Pendahuluan

### 1.1 Tujuan
Dokumen ini menjelaskan kebutuhan perangkat lunak Arsipku, yaitu aplikasi penyimpan dokumen pribadi (SIM, STNK, pajak kendaraan, paspor, BPJS, garansi barang, dan sejenisnya) yang mengirim pengingat sebelum masa berlaku dokumen habis.

### 1.2 Latar Belakang
Banyak orang memiliki beberapa dokumen dengan masa berlaku berbeda-beda dan sering lupa memperpanjangnya hingga terkena denda atau kesulitan mengurus ulang. Arsipku menyatukan penyimpanan dokumen dan pengingat dalam satu tempat yang bisa diakses dari web maupun HP.

### 1.3 Ruang Lingkup
Arsipku mencakup pengelolaan akun, penyimpanan dan pengelolaan dokumen beserta tanggal berlaku, pengingat otomatis, dan pencarian atau filter dokumen. Di luar cakupan versi awal: berbagi dokumen antar pengguna, integrasi dengan layanan pemerintah, dan pembayaran perpanjangan.

### 1.4 Definisi Singkat
| Istilah | Arti |
|---|---|
| Dokumen | Berkas (foto atau PDF) beserta metadata seperti kategori dan tanggal berlaku |
| Masa berlaku | Tanggal kedaluwarsa dokumen |
| Pengingat | Notifikasi otomatis yang dikirim sebelum masa berlaku habis |
| OCR | Pembacaan teks dari foto secara otomatis |

---

## 2. Deskripsi Umum

### 2.1 Aktor
| Aktor | Peran |
|---|---|
| Pengguna | Mengelola akun, dokumen, dan pengaturan pengingat |
| Sistem Penjadwal | Proses otomatis harian yang memeriksa masa berlaku dan mengirim pengingat |

### 2.2 Asumsi dan Batasan
- Pengguna memiliki koneksi internet untuk sinkronisasi dengan server.
- Ukuran berkas maksimal 5 MB per dokumen, dengan format JPG, PNG, atau PDF.
- Data yang dipakai pada demo dan pengujian adalah data dummy, bukan dokumen asli.

### 2.3 Use Case Diagram

```mermaid
flowchart LR
    U(["Pengguna"])
    S(["Sistem Penjadwal"])

    subgraph Arsipku
        UC1("Registrasi dan Login")
        UC2("Kelola Dokumen")
        UC3("Unggah atau Foto Dokumen")
        UC4("Baca Tanggal Berlaku Otomatis - OCR")
        UC5("Cari dan Filter Dokumen")
        UC6("Atur Preferensi Pengingat")
        UC7("Terima Pengingat")
        UC8("Periksa Masa Berlaku Harian")
    end

    U --> UC1
    U --> UC2
    U --> UC5
    U --> UC6
    U --> UC7
    UC2 --> UC3
    UC3 -.-> UC4
    S --> UC8
    UC8 --> UC7
```

---

## 3. Kebutuhan Fungsional

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-01 | Pengguna dapat mendaftar dan login menggunakan email dan kata sandi | Tinggi |
| FR-02 | Pengguna dapat logout dan mengubah kata sandi | Sedang |
| FR-03 | Pengguna dapat menambah dokumen dengan nama, kategori, nomor dokumen (opsional), dan tanggal berlaku | Tinggi |
| FR-04 | Pengguna dapat mengunggah berkas dokumen dari galeri atau memotret langsung dari kamera | Tinggi |
| FR-05 | Sistem memvalidasi tipe dan ukuran berkas sebelum disimpan | Tinggi |
| FR-06 | Pengguna dapat melihat, mengubah, dan menghapus dokumen miliknya | Tinggi |
| FR-07 | Pengguna hanya dapat mengakses dokumen miliknya sendiri | Tinggi |
| FR-08 | Sistem menampilkan ringkasan dokumen yang akan segera habis masa berlakunya | Tinggi |
| FR-09 | Pengguna dapat mencari dokumen berdasarkan nama dan memfilter berdasarkan kategori atau status masa berlaku | Sedang |
| FR-10 | Sistem mengirim pengingat otomatis pada H-30, H-14, H-7, dan H-1 sebelum masa berlaku habis | Tinggi |
| FR-11 | Pengguna dapat mengatur waktu pengingat dan saluran notifikasi (push, email) | Sedang |
| FR-12 | Sistem mencatat riwayat pengingat agar tidak mengirim notifikasi ganda untuk tahap yang sama | Sedang |
| FR-13 | Aplikasi mobile dapat membaca tanggal berlaku dari foto dokumen secara otomatis (OCR) dan pengguna dapat mengoreksi hasilnya | Rendah |
| FR-14 | Pengguna dapat menandai dokumen sebagai sudah diperpanjang dan memperbarui tanggal berlaku | Sedang |

---

## 4. Kebutuhan Non-Fungsional

| ID | Kategori | Kebutuhan |
|---|---|---|
| NFR-01 | Keamanan | Kata sandi disimpan dalam bentuk hash, komunikasi memakai HTTPS |
| NFR-02 | Keamanan | Berkas dokumen disimpan di penyimpanan privat dan hanya dapat diakses lewat endpoint terautentikasi |
| NFR-03 | Keamanan | Token login di aplikasi mobile disimpan menggunakan penyimpanan aman perangkat |
| NFR-04 | Privasi | Kredensial dan data sensitif tidak pernah disimpan di repositori |
| NFR-05 | Performa | Daftar dokumen dimuat kurang dari 2 detik pada koneksi normal |
| NFR-06 | Keandalan | Pengingat harian berjalan otomatis dan kegagalan pengiriman dicatat |
| NFR-07 | Kegunaan | Antarmuka responsif di web dan mudah dipakai dengan satu tangan di mobile |
| NFR-08 | Kompatibilitas | Web mendukung browser modern; mobile mendukung Android dan dapat dibangun untuk iOS |

---

## 5. Alur Proses Utama

### 5.1 Alur Menambah Dokumen

```mermaid
flowchart TD
    A(["Mulai"]) --> B["Pengguna memilih berkas atau memotret dokumen"]
    B --> C{"Format dan ukuran valid?"}
    C -- Tidak --> D["Tampilkan pesan kesalahan"]
    D --> B
    C -- Ya --> E["OCR membaca tanggal berlaku - opsional"]
    E --> F["Pengguna memeriksa dan melengkapi kategori dan tanggal berlaku"]
    F --> G["Aplikasi mengirim data ke API"]
    G --> H["Server memvalidasi dan menyimpan berkas secara privat"]
    H --> I["Server menyimpan metadata dokumen"]
    I --> J(["Selesai"])
```

### 5.2 Alur Pengingat Otomatis

```mermaid
flowchart TD
    A(["Penjadwal harian berjalan"]) --> B["Ambil dokumen yang mendekati batas masa berlaku"]
    B --> C{"Ada dokumen?"}
    C -- Tidak --> Z(["Selesai"])
    C -- Ya --> D{"Pengingat tahap ini sudah pernah dikirim?"}
    D -- Ya --> Z
    D -- Tidak --> E["Kirim notifikasi push dan email"]
    E --> F["Catat riwayat pengingat"]
    F --> Z
```

---

## 6. Rencana Dokumen Lanjutan

| Dokumen | Lokasi | Status |
|---|---|---|
| Desain database (ERD) | `docs/ERD.md` | Belum dibuat |
| Dokumentasi API (OpenAPI) | `docs/api/` | Belum dibuat |
| Skenario dan hasil UAT | `docs/UAT.md` | Belum dibuat |
| Diagram arsitektur | `docs/ARCHITECTURE.md` | Belum dibuat |
