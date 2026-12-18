# Tugas 6 (Pertemuan 7) — KomputaLab (Latihan Bootstrap 5)

Proyek ini merupakan implementasi **Latihan 1 (Portal / Content Layout)** dan **Latihan 2 (Split-Screen Login & Register)** menggunakan **Bootstrap 5.3**, CSS kustom berbasis variabel semantik, serta validasi formulir sisi klien dengan JavaScript.

## Identitas Pembuat

- **Nama:** Radhit Akriandra
- **NRP:** 5025251084
- **Mata Kuliah:** Pemrograman Web — Pertemuan 7 (Tugas 6)
- **Tema Aplikasi:** **KomputaLab** — Portal Akademik & Sumber Belajar Informatika

---

## Ringkasan Halaman & Fitur

### 1. `index.html` — Latihan 1: Portal / Content Layout
- **Responsive Navbar (`navbar-expand-lg`):** Dilengkapi tombol *collapse toggler* untuk layar seluler serta tautan navigasi ke Beranda, Modul, Artikel, Jadwal, halaman Masuk (`login.html`), dan Daftar (`register.html`).
- **Bootstrap 12-Column Grid (`col-lg-3` + `col-lg-9`):**
  - **Sidebar Sticky (`col-lg-3`):** Berisi menu `list-group`, kartu statistik cepat (*quick stats*), dan kartu jadwal praktikum/kuliah mendatang.
  - **Konten Utama (`col-lg-9`):** Menampilkan *editorial banner*, 3 kartu modul unggulan menggunakan `row-cols-1 row-cols-md-3`, serta daftar artikel & catatan praktikum terstruktur.
- **Responsive Footer (`col-12`):** Tetap rapi pada viewport desktop, tablet, maupun mobile.

### 2. `login.html` — Latihan 2a: Split-Screen Login
- **Tata Letak Split-Screen (`row g-0 min-vh-100`):**
  - **Panel Kiri (`col-lg-5`):** Panel informasi portal berwarna *Deep Petrol Navy* (`#0F2937`) lengkap dengan motif SVG geometris dan sorotan fitur utama.
  - **Panel Kanan (`col-lg-7`):** Formulir masuk berisi input Email, Kata Sandi dengan tombol *show/hide*, *checkbox* **Ingat Saya**, tautan **Lupa Kata Sandi** yang membuka Bootstrap Modal (`#forgotPasswordModal`), umpan balik validasi JS, serta tautan ke halaman Daftar dan Beranda Portal.

### 3. `register.html` — Latihan 2b: Split-Screen Register
- **Tata Letak Split-Screen Konsisten (`row g-0 min-vh-100`):**
  - Formulir pendaftaran lengkap dengan **Nama Lengkap**, **Username / NRP**, **Alamat Email**, **Kata Sandi** (dengan tombol *show/hide* dan **indikator kekuatan kata sandi** secara *real-time*), **Konfirmasi Kata Sandi**, serta *checkbox* **Syarat & Ketentuan** yang terhubung ke Bootstrap Modal (`#termsModal`).
  - Dilengkapi validasi sisi klien (`assets/js/auth.js`) dengan status `is-valid` / `is-invalid` Bootstrap serta notifikasi keberhasilan pendaftaran.

---

## Konsep Bootstrap 5 yang Digunakan

1. **Grid System & Breakpoints:** Pemanfaatan `container`, `container-fluid`, `row`, `col-lg-3`, `col-lg-9`, `col-lg-5`, `col-lg-7`, dan `row-cols-1 row-cols-md-3` agar tata letak adaptif di seluruh ukuran layar (`sm`, `md`, `lg`).
2. **Navbar & Collapse:** Komponen navigasi responsif dengan `data-bs-toggle="collapse"` dan `navbar-toggler`.
3. **Cards & List Groups:** Digunakan untuk sidebar navigasi, kartu statistik, jadwal mendatang, serta kartu jalur pembelajaran.
4. **Modals:** Komponen `modal fade` untuk dialog pemulihan kata sandi di `login.html` dan dokumen Syarat & Ketentuan di `register.html`.
5. **Form Controls & Validation States:** Penggunaan `input-group`, `form-control`, `form-check`, serta kelas `is-valid`, `is-invalid`, dan `invalid-feedback` yang dikendalikan oleh JavaScript.
6. **Semantic CSS Custom Properties:** Penyesuaian token warna (`#0F2937` Deep Petrol Navy, `#C47D2B` Warm Ochre, `#F6F4EE` Warm Sand Canvas, `#FFFFFF` Surface) dan tipografi (**Merriweather**, **Source Sans 3**, **JetBrains Mono**) di `assets/css/custom.css`.

---

## Struktur Berkas

```text
tugas-6/
├── README.md               # Dokumentasi proyek
├── index.html              # Latihan 1: Portal / Content Layout (KomputaLab)
├── login.html              # Latihan 2a: Split-Screen Login + Forgot Password Modal
├── register.html           # Latihan 2b: Split-Screen Register + Password Strength & Terms Modal
└── assets/
    ├── css/
    │   └── custom.css      # Token warna semantik & styling kustom di atas Bootstrap 5.3
    └── js/
        └── auth.js         # Validasi formulir login/register, toggle sandi, dan strength meter
```

---

## Cara Menjalankan Secara Lokal

1. Pastikan perangkat terhubung ke internet agar Bootstrap 5.3 CDN, Bootstrap Icons, dan Google Fonts termuat dengan baik.
2. Buka berkas `index.html` langsung di peramban (Chrome, Firefox, Edge, atau Safari), **atau** jalankan server lokal dari direktori `tugas-6`:
   ```bash
   python3 -m http.server 8080
   ```
3. Akses melalui peramban pada alamat `http://localhost:8080/index.html`, lalu uji navigasi ke `login.html` dan `register.html` pada tampilan desktop maupun mode responsif (*DevTools Device Toolbar*).
