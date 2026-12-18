# Tugas 5 Pemrograman Web — Form Registrasi Mahasiswa & Validator Email

Aplikasi web statis berbasis HTML, CSS, dan JavaScript murni yang mengimplementasikan dua modul validasi formulir sisi klien dengan navigasi studio (*Left Sidebar + Main Workspace*) dan sistem warna semantik **Nordic Slate & Forest Emerald**.

## Identitas Penyusun

- **Nama:** Radhit Akriandra
- **NRP:** `5025251084`

## Ringkasan Fitur

### Navigasi & Arsitektur Halaman
- **Tata letak responsif:** Sidebar kiri tetap (*sticky*) pada layar desktop yang otomatis berubah menjadi navigasi atas (*top nav*) pada layar mobile.
- **Hash Routing:** Berpindah antar tampilan tanpa memuat ulang halaman melalui `#beranda`, `#registrasi`, dan `#email`.
- **Sinkronisasi Ringkasan:** Statistik jumlah mahasiswa terdaftar serta riwayat validasi email diperbarui secara otomatis pada halaman Ringkasan dan lencana navigasi.

### Tugas 1 — Form Registrasi Mahasiswa (`#registrasi`)
- **Nama Lengkap + Autocomplete:** Wajib diisi, hanya huruf/spasi minimal 3 karakter. Dilengkapi saran nama mahasiswa secara langsung dengan dukungan navigasi keyboard (`ArrowUp`, `ArrowDown`, `Enter`, `Escape`) serta klik mouse yang otomatis mengisi kolom **NRP**, **Program Studi**, dan **Email**.
- **NRP:** Tepat 10 digit angka dan tervalidasi unik terhadap daftar mahasiswa yang telah terdaftar.
- **Program Studi:** Pilihan dropdown (*Teknik Informatika*, *Sistem Informasi*, *Rekayasa Perangkat Lunak*, *Sains Data*, *Teknik Komputer*).
- **Alamat Email:** Validasi pola regex standar tanpa titik ganda.
- **No. HP:** Mendukung awalan `08` atau `+628` dengan panjang 10–13 digit.
- **Kata Sandi & Konfirmasi:** Minimal 8 karakter dengan kombinasi huruf besar, huruf kecil, dan angka. Dilengkapi indikator kekuatan 4 tingkat (*Lemah*, *Sedang*, *Kuat*, *Sangat Kuat*) serta tombol tampilkan/sembunyikan kata sandi.
- **Jenis Kelamin & Syarat Ketentuan:** Validasi pilihan radio dan persetujuan checkbox.
- **Validasi Real-time & On-Blur:** Umpan balik status ditampilkan secara inline pada setiap kolom.
- **Panel Mahasiswa Terdaftar:** Menyimpan data ke `localStorage`, lengkap dengan fitur hapus satuan dan hapus semua.

### Tugas 2 — Validator Email (`#email`)
- **Validasi Regex Real-time:** Menggunakan pola `^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9-]+(\.[a-zA-Z0-9-]+)*\.[a-zA-Z]{2,}$`.
- **Checklist 6 Aturan Interaktif:** Memantau secara langsung aturan tanpa spasi, tepat satu `@`, *local-part* valid, tanpa titik ganda (`..`), domain valid, dan TLD minimal 2 huruf.
- **Detektor Typo Domain:** Mendeteksi salah ketik domain populer (`gmial.com` → `gmail.com`, `yaho.com` → `yahoo.com`, `outlok.com` → `outlook.com`, `hotmial.com` → `hotmail.com`, dan variasi lainnya) beserta tombol perbaikan satu klik.
- **Riwayat & Penghitung:** Mencatat setiap hasil uji ke `localStorage` disertai penghitung Total, Valid, dan Tidak Valid.
- **Validator Email Massal:** Memeriksa banyak email sekaligus (dipisahkan koma atau baris baru), menampilkan ringkasan status, saran perbaikan domain, serta tombol salin email valid.

## Sistem Desain & Token Warna

Tipografi menggunakan **Space Grotesk** (judul), **Plus Jakarta Sans** (teks isi), dan **JetBrains Mono** (NRP, email, dan lencana kode).

| Token CSS | Nilai | Peran Semantik |
| --- | --- | --- |
| `--bg-canvas` | `#F3F6F4` | Latar belakang kanvas utama |
| `--bg-surface` | `#FFFFFF` | Permukaan panel, kartu, dan sidebar |
| `--bg-subtle` | `#E8EFEA` | Permukaan sekunder dan lencana netral |
| `--ink-primary` | `#122620` | Teks utama dan judul |
| `--ink-muted` | `#4A635B` | Teks pendukung, label, dan deskripsi |
| `--color-action-primary` | `#186A50` | Tombol utama, status aktif, dan aksen fokus |
| `--color-action-hover` | `#114D3A` | Status hover tombol utama |
| `--color-feedback-success` | `#15803D` | Indikator valid dan berhasil |
| `--color-feedback-error` | `#BE123C` | Indikator kesalahan dan input tidak valid |
| `--color-feedback-warning` | `#B45309` | Peringatan typo domain dan sandi sedang |
| `--color-link` | `#0369A1` | Warna tautan |

## Struktur Berkas

```text
tugas-5/
├── index.html   # Struktur markup 3 tampilan (#beranda, #registrasi, #email)
├── style.css    # Token semantik Nordic Slate & Forest Emerald + tata letak responsif
├── script.js    # Logika routing, validasi registrasi, autocomplete, dan validator email
└── README.md    # Dokumentasi proyek
```

## Cara Menjalankan

1. Buka berkas `index.html` langsung di peramban modern (Chrome, Firefox, Edge, atau Safari), atau jalankan server statis lokal dari direktori `tugas-5`:
   ```bash
   python3 -m http.server 8080
   ```
2. Akses `http://localhost:8080` di peramban.
3. Gunakan menu sidebar (atau navigasi atas pada perangkat mobile) untuk berpindah antara **Ringkasan**, **Tugas 1: Registrasi**, dan **Tugas 2: Email**.
