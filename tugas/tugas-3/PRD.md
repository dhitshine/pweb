# Product Requirements Document (PRD)

## Website Profil SMAN 1 Gunung Talang

## 1. Informasi Produk

| Item | Detail |
| :--- | :--- |
| **Nama produk** | Website Profil SMAN 1 Gunung Talang |
| **Jenis produk** | Website informasi dan profil sekolah untuk tugas pembelajaran Pemrograman Web (Tugas 2) |
| **Platform** | Web responsif untuk desktop, tablet, dan perangkat seluler |
| **Target pengguna** | Calon siswa, orang tua, siswa, alumni, guru, staf, dan masyarakat umum |
| **Tujuan utama** | Menyajikan profil sekolah, informasi program peminatan SMA beserta statistik siswa, serta informasi kontak dan peta lokasi melalui navigasi yang sederhana |
| **Lingkup versi awal** | Tiga halaman statis (HTML5 + CSS3 tanpa JavaScript), header sticky responsif, tabel jumlah siswa per tingkat, formulir kontak dengan validasi HTML5, dan embed peta lokasi Google Maps |

---

## 2. Latar Belakang

Pengunjung membutuhkan cara yang mudah untuk mengenal identitas sekolah, memahami pilihan program peminatan akademik, melihat statistik peserta didik, dan menemukan informasi kontak beserta lokasi sekolah. Website profil membantu menyusun informasi tersebut dalam halaman yang saling terhubung sehingga pengunjung dapat mencari informasi sesuai kebutuhannya dengan cepat.

Dalam project ini, informasi dan identitas SMAN 1 Gunung Talang (Kabupaten Solok, Sumatera Barat) digunakan sebagai studi kasus untuk latihan membangun website statis menggunakan HTML5 dan CSS3 tanpa JavaScript. Fokus pengerjaan mencakup struktur halaman yang semantik, konsistensi tipografi dan palet warna, tata letak responsif *mobile-first* dengan CSS Grid dan Flexbox, penyajian data dalam tabel, formulir kontak, serta dasar aksesibilitas.

---

## 3. Tujuan Produk

- Memperkenalkan sekolah melalui pengenalan singkat di bagian hero, sambutan kepala sekolah, visi, dan misi.
- Menyajikan pilihan program peminatan SMA (MIPA, IPS, dan Bahasa) beserta deskripsi, mata pelajaran fokus, dan tabel jumlah siswa per tingkat.
- Memudahkan pengunjung menemukan alamat, nomor telepon, email, NPSN, akreditasi, dan lokasi sekolah melalui peta interaktif.
- Menyediakan formulir kontak dengan validasi dasar bawaan HTML5.
- Menghasilkan tampilan yang konsisten dan nyaman digunakan pada berbagai ukuran layar (desktop, tablet, dan ponsel).
- Menerapkan dasar aksesibilitas, *progressive enhancement*, dan preferensi pengguna (seperti *reduced motion* dan *reduced transparency*) agar konten dan navigasi lebih mudah digunakan.

---

## 4. Target Pengguna

| Pengguna | Kebutuhan utama |
| :--- | :--- |
| **Calon siswa** | Mengenal profil sekolah dan membandingkan pilihan peminatan MIPA, IPS, serta Bahasa beserta mata pelajarannya. |
| **Orang tua** | Memahami visi, misi, arah pembinaan sekolah, status akreditasi, serta menemukan kanal komunikasi dan lokasi sekolah. |
| **Siswa dan alumni** | Mengakses ringkasan profil sekolah, informasi peminatan, dan data statistik siswa yang ditampilkan. |
| **Guru dan staf** | Melihat informasi profil, sambutan pimpinan, dan detail kontak sekolah yang tersedia bagi pengunjung. |
| **Masyarakat umum** | Menemukan identitas sekolah (NPSN, akreditasi), alamat, dan petunjuk lokasi melalui peta. |

---

## 5. Struktur Website

Website terdiri dari tiga halaman utama yang dihubungkan melalui menu pada header sticky. Setiap halaman menggunakan identitas visual, tipografi, dan footer yang konsisten.

```text
Website Profil SMAN 1 Gunung Talang
|
+-- Home (index.html)
|   +-- Hero dan pengenalan sekolah
|   +-- Tombol menuju Jurusan dan Kontak
|   +-- Sambutan kepala sekolah (Martin, S.Pd, M.Pd)
|   +-- Visi dan misi sekolah
|
+-- Jurusan (jurusan.html)
|   +-- Header halaman dengan foto suasana ruang kelas
|   +-- Program peminatan MIPA, IPS, dan Bahasa
|   +-- Deskripsi dan daftar mata pelajaran tiap peminatan
|   +-- Tabel jumlah siswa per tingkat (Kelas X, XI, XII, Total) dan sumber data
|
+-- Kontak (kontak.html)
    +-- Header halaman dengan foto beberapa guru
    +-- Formulir kontak (nama, email, pesan)
    +-- Info kontak (alamat, telepon, email, NPSN, akreditasi)
    +-- Embed peta lokasi Google Maps
```

---

## 6. Functional Requirements

### FR-01: Halaman Home (`index.html`)

- Menampilkan logo sekolah (`images/logo-sekolah.png`), nama sekolah, dan menu navigasi pada header.
- Menampilkan *hero section* dengan teks pengenalan singkat SMAN 1 Gunung Talang dan visual foto papan nama serta gerbang sekolah (`images/sekolah.jpg`).
- Menyediakan tombol **Lihat Jurusan** menuju halaman `jurusan.html` dan tombol **Hubungi Kami** menuju halaman `kontak.html`.
- Menampilkan bagian **Sambutan Kepala Sekolah** lengkap dengan foto kepala sekolah (`images/kepala-SMAN-1-Gunung-Talang-Martin-.jpg.webp`), dua paragraf sambutan, serta tanda tangan **Martin, S.Pd, M.Pd (Kepala SMAN 1 Gunung Talang)**.
- Menampilkan bagian **Visi & Misi** yang terdiri dari panel Visi dan daftar lima poin Misi sekolah.

### FR-02: Halaman Jurusan (`jurusan.html`)

- Menampilkan *page header* berjudul **Jurusan** disertai deskripsi singkat dan foto suasana belajar di ruang kelas (`images/suasana-ruang-kelas.jpeg`).
- Menampilkan tiga kartu program peminatan dalam *bento grid*:
  - **MIPA** (dilengkapi foto suasana sekolah `images/suasana-sekolah.jpeg`): Matematika Lanjut, Fisika, Kimia, Biologi, dan Informatika.
  - **IPS**: Ekonomi, Geografi, dan Sosiologi.
  - **Bahasa**: Bahasa Inggris.
- Menampilkan tabel **Jumlah Siswa per Tingkat** dengan kolom `Tingkat`, `Laki-laki`, `Perempuan`, dan `Jumlah Siswa`.
- Menampilkan rincian data siswa sesuai sumber:
  - **Kelas X**: 204 laki-laki, 250 perempuan, total **454** siswa.
  - **Kelas XI**: 156 laki-laki, 227 perempuan, total **383** siswa.
  - **Kelas XII**: 147 laki-laki, 246 perempuan, total **393** siswa.
  - **Total**: 507 laki-laki, 723 perempuan, total **1.230** siswa.
- Mencantumkan sumber data melalui `<caption>`: **Sumber: Dapodik Kemendikdasmen, semester 2026/2027 Gasal**.

> **Catatan data:** Angka peserta didik merujuk pada data Dapodik Kemendikdasmen semester 2026/2027 Gasal dan bersifat statis sesuai periode sumber, bukan jumlah siswa secara *real-time* saat pengunjung membuka website.

### FR-03: Halaman Kontak (`kontak.html`)

- Menampilkan *page header* berjudul **Kontak** disertai deskripsi singkat dan foto beberapa guru (`images/fto-beberapa-guru.jpeg`).
- Menampilkan **Info Kontak** menggunakan daftar definisi (`<dl>`):
  - **Alamat:** Jl. Solok Padang KM. 10 Pasar Usang, Cupak, Kec. Gunung Talang, Kab. Solok, Sumatera Barat
  - **Telepon:** 7333270
  - **Email:** `sman1.gngtlg@gmail.com` (tautan `mailto:`)
  - **NPSN:** 10301592
  - **Akreditasi:** A
- Menyediakan **Formulir Kontak** dengan input `Nama` (`type="text"`), `Email` (`type="email"`), `Pesan` (`<textarea>`), teks petunjuk (`.hint`) di bawah setiap kolom, dan tombol **Kirim Pesan**.
- Mewajibkan seluruh input diisi (`required`) serta menerapkan validasi format email bawaan browser HTML5.
- Menampilkan bagian **Lokasi** berisi peta interaktif Google Maps (`<iframe>`) yang mengarah ke alamat SMAN 1 Gunung Talang dengan rasio 16:9 dan `loading="lazy"`.

> **Batas fungsi versi awal:** Formulir menggunakan `action="#"` tanpa JavaScript maupun backend. Validasi input dilakukan oleh browser, namun formulir belum mengirim email, belum menyimpan data, dan belum menampilkan notifikasi status pengiriman secara dinamis.

### FR-04: Navigasi dan Komponen Bersama

- Menu **Home**, **Jurusan**, dan **Kontak** tersedia secara konsisten di seluruh halaman dalam header *sticky* dengan efek *backdrop blur* (disertai fallback `@supports` dan `prefers-reduced-transparency`).
- Halaman yang sedang dibuka ditandai dengan atribut semantik `aria-current="page"` dan garis bawah aktif.
- Pada layar kecil (`< 768px`), navigasi menyesuaikan secara fleksibel dengan `flex-wrap: wrap`, lalu tersusun satu baris (`flex-wrap: nowrap`) mulai lebar `768px`.
- Footer menampilkan nama sekolah (`SMAN 1 Gunung Talang`) dan keterangan hak cipta (`© 2026 SMAN 1 Gunung Talang. Seluruh hak cipta dilindungi.`), tersusun vertikal pada layar kecil dan horizontal mulai lebar `640px`.

---

## 7. Admin / Content Management

Pada versi awal, pengelolaan konten dilakukan langsung oleh pengembang melalui penyuntingan file HTML (`index.html`, `jurusan.html`, `kontak.html`). Seluruh tampilan, tata letak, dan animasi diatur terpusat pada `css/style.css`, sedangkan aset gambar disimpan di folder `images/`.

- Pengembang memperbarui teks, angka statistik siswa, foto, atau tautan pada file terkait.
- Perubahan diperiksa secara lokal dengan membuka file HTML di browser untuk memastikan tampilan, responsivitas, dan navigasi tetap sesuai.
- Perubahan disimpan menggunakan Git dan dipublikasikan melalui deployment statis (Vercel).

Dashboard admin, sistem login, database, dan operasi CRUD melalui antarmuka web belum termasuk dalam versi awal. Jika kebutuhan pembaruan konten rutin semakin besar, sistem tersebut dapat dirancang pada tahap pengembangan berikutnya.

---

## 8. Non-Functional Requirements

Kebutuhan berikut menjadi target mutu dan dasar pengujian produk.

| Aspek | Kebutuhan |
| :--- | :--- |
| **Responsivitas** | Menggunakan pendekatan *mobile-first* dengan breakpoint `640px` (footer) dan `768px` (tipografi, spacing, navbar, dan layout grid dua kolom). Tabel dibungkus `.table-wrap` (`overflow-x: auto`) agar dapat bergulir di dalam wadahnya tanpa membuat seluruh halaman bergulir horizontal. |
| **Aksesibilitas** | Setiap gambar memiliki atribut `alt` yang deskriptif, seluruh input memiliki `<label>` dan `.hint`, tabel memiliki `<thead>`, `<th scope="col">`, dan `<caption>`, fokus keyboard terlihat jelas (`:focus` dan `:focus-visible`), halaman aktif ditandai `aria-current="page"`, serta mendukung `prefers-reduced-motion` dan `prefers-reduced-transparency`. |
| **Performa** | Dibangun tanpa JavaScript (zero JS overhead), menggunakan `loading="eager"` untuk gambar hero dan `loading="lazy"` untuk gambar di bawah lipatan serta iframe peta, menyertakan atribut `width`/`height` pada gambar untuk mencegah *layout shift*, serta menyediakan font cadangan (`Georgia, "Times New Roman", serif`) jika Google Fonts gagal dimuat. |
| **Kompatibilitas** | Konten, navigasi, *backdrop-filter*, *scroll-driven animation* (`@supports (animation-timeline: view())`), dan validasi formulir perlu diuji pada browser modern seperti Chrome, Edge, dan Firefox, dengan *graceful fallback* bagi browser yang belum mendukung fitur tertentu. |
| **Keamanan dan data** | Deployment menggunakan HTTPS. Validasi input formulir dilakukan oleh browser pada versi awal. Jika pengiriman pesan ditambahkan di masa mendatang, diperlukan validasi sisi server, perlindungan spam, dan kebijakan penyimpanan data. |
| **Pemeliharaan** | Struktur HTML dan CSS dipisahkan secara bersih; seluruh halaman berbagi satu file `css/style.css` dengan CSS Variables (`:root`) sehingga perubahan palet warna, font, atau spacing cukup dilakukan di satu tempat. |

---

## 9. Teknologi yang Digunakan

- **HTML5:** struktur semantik multi-halaman, navigasi, tabel data, daftar definisi, dan validasi formulir bawaan browser.
- **CSS3:** CSS Variables (`#EEEEEE`, `#334257`, `#476072`, `#548CA8`), Flexbox, CSS Grid (*mobile-first* & *bento grid*), *sticky header* dengan `backdrop-filter`, *scroll-driven animation*, serta media query responsif, aksesibilitas, dan cetak (`@media print`).
- **Google Fonts:** font **Lora** (teks isi) dan **Libre Baskerville** (judul/display).
- **Google Maps Embed:** peta lokasi interaktif sekolah melalui `<iframe>`.
- **Git:** *version control* untuk pengelolaan kode sumber.
- **Vercel:** hosting untuk deployment website statis.

Versi awal menggunakan teknologi frontend murni (HTML5 + CSS3) dan tidak membutuhkan JavaScript, backend, maupun database untuk menjalankan halaman utamanya.

---

## 10. Prioritas Fitur

### MVP / Versi Awal

Minimum Viable Product (MVP) berfokus pada fitur inti untuk menyelesaikan website profil sekolah statis:

- Tiga halaman lengkap: **Home**, **Jurusan**, dan **Kontak**.
- Header *sticky* blur, penanda halaman aktif (`aria-current="page"`), dan footer konsisten di seluruh halaman.
- Profil singkat sekolah, sambutan kepala sekolah, serta visi dan misi.
- Kartu program peminatan (MIPA, IPS, Bahasa) dan tabel jumlah siswa per tingkat beserta sumber Dapodik.
- Informasi kontak lengkap, embed Google Maps, dan formulir kontak dengan validasi dasar HTML5.
- Layout responsif *mobile-first* serta dukungan aksesibilitas dan cetak.

### Pengembangan Berikutnya

- **Interaktivitas JavaScript:** menambahkan umpan balik status pengiriman formulir, menu hamburger khusus layar sangat sempit, atau filter/pencarian data siswa.
- **Pengiriman pesan & backend:** menghubungkan formulir kontak ke layanan email atau backend API dengan validasi sisi server serta pesan berhasil/gagal yang nyata.
- **Pengelolaan konten (CMS):** menambahkan CMS atau dashboard admin apabila pembaruan berita, galeri, dan data siswa dilakukan secara berkala.
- **Perluasan informasi:** menambahkan halaman berita/pengumuman sekolah, galeri kegiatan, profil guru, dan informasi PPDB.

Fitur pengembangan berikutnya berada di luar lingkup versi awal dan memerlukan perencanaan tersendiri.

---

## 11. User Flow

### Mengenal Sekolah dan Program Peminatan

Pengunjung membuka halaman **Home** (`index.html`), membaca pengenalan sekolah, sambutan kepala sekolah, serta visi dan misi, kemudian memilih tombol **Lihat Jurusan** atau menu **Jurusan** untuk membandingkan program peminatan (MIPA, IPS, Bahasa) dan melihat tabel jumlah siswa per tingkat.

### Menemukan Informasi Kontak dan Lokasi Sekolah

Pengunjung membuka halaman **Kontak** (`kontak.html`) melalui menu navigasi atau tombol **Hubungi Kami**, melihat alamat, nomor telepon, email (`mailto:`), NPSN, dan akreditasi pada panel **Info Kontak**, lalu meninjau lokasi sekolah melalui peta Google Maps interaktif di bagian bawah halaman.

### Menggunakan Formulir Kontak

1. Pengunjung mengisi kolom **Nama**, **Email**, dan **Pesan** sesuai petunjuk pada masing-masing kolom.
2. Pengunjung menekan tombol **Kirim Pesan**.
3. Jika ada kolom yang kosong atau format email tidak valid, browser menampilkan peringatan validasi HTML5 untuk diperbaiki.
4. Pada versi awal (tanpa JavaScript/backend), pengiriman hanya memicu aksi default formulir statis (`action="#"`) tanpa mengirim data ke server.

---

## 12. Struktur Project

Struktur berikut mengikuti susunan file pada direktori `tugas-2/`:

```text
tugas-2/
+-- index.html
+-- jurusan.html
+-- kontak.html
+-- README.md
+-- css/
|   +-- style.css
+-- images/
    +-- fto-beberapa-guru.jpeg
    +-- kepala-SMAN-1-Gunung-Talang-Martin-.jpg.webp
    +-- logo-sekolah.png
    +-- sekolah.jpg
    +-- suasana-ruang-kelas.jpeg
    +-- suasana-sekolah.jpeg
```

Ketiga file HTML berbagi satu stylesheet terpusat (`css/style.css`) dan menggunakan aset gambar lokal dari folder `images/`. Peta lokasi dimuat melalui embed eksternal Google Maps, sedangkan font dimuat melalui Google Fonts.
