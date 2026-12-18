# Student Management Dashboard

Halaman statis untuk menampilkan formulir dan tabel data mahasiswa ITS. Dibuat dengan HTML dan CSS, tanpa JavaScript, tanpa build step.

| Keterangan | Isi |
| --- | --- |
| Nama | Radhit Akriandra |
| NRP | 5025251084 |

## Ringkasan

Halaman punya dua panel. Panel kiri berisi formulir **Tambah Mahasiswa** dengan lebar tetap 380px. Panel kanan berisi tabel **Data Mahasiswa** dan mengisi sisa lebar. Di bawah 950px kedua panel ditumpuk menjadi satu kolom.

Tugas ini berfokus pada CSS, jadi sebagian besar tombol belum terhubung ke logika. Tombol **Tambah Mahasiswa**, **Cari**, **Edit**, **Hapus**, dan pagination hanya tampilan. Satu-satunya tombol yang bekerja adalah **Reset Form**, karena memakai `type="reset"` bawaan browser.

## Menjalankan

Buka `index.html` langsung di browser, atau jalankan server lokal dari folder ini:

```bash
python3 -m http.server 8000
```

Lalu buka <http://localhost:8000/>.

## Isi halaman

Formulir berisi empat kolom:

- **NRP**: teks bebas.
- **Nama Lengkap**: teks bebas.
- **Program Studi**: pilihan Teknik Informatika, Rekayasa Perangkat Lunak, atau Rekayasa Kecerdasan Artifisial.
- **Email**: `type="email"`, placeholder `nrp@student.its.ac.id`.

Tabel berisi lima baris contoh dengan kolom NRP, Nama, Program Studi, Email, dan Aksi. Kolom Aksi memuat tombol Edit dan Hapus. Kotak pencarian dan tombol halaman 1–3 belum memfilter atau memindah data. Tombol **Sebelumnya** dinonaktifkan.

## Struktur file

```text
.
├── index.html     # markup halaman: navbar, formulir, tabel, pagination
├── style.css      # seluruh tampilan: variabel, layout, komponen, responsif
├── PRD.md         # dokumen belajar struktur CSS untuk tugas ini
├── README.md      # dokumentasi ini (Indonesia)
└── README.en.md   # dokumentasi versi Inggris
```

## Desain dan CSS

`PRD.md` adalah catatan belajar, bukan spesifikasi. Potongan CSS di dalamnya memakai nilai contoh dan berbeda dari `style.css`. Pakai `style.css` sebagai sumber kebenaran.

Palet dan radius didefinisikan sebagai variabel di `:root`:

| Variabel | Nilai | Dipakai untuk |
| --- | --- | --- |
| `--primary` | `#355C7D` | Navbar, header tabel, tombol utama, tombol halaman aktif |
| `--surface` | `#F2F0EF` | Latar halaman, kartu, dan teks di atas `--primary` |
| `--text` | `#355C7D` | Teks isi, label, input |
| `--border` | `rgba(53, 92, 125, .28)` | Garis kartu, input, baris tabel |
| `--radius` | `14px` | Sudut kartu |

`--danger`, `--secondary`, dan `--primary-dark` bernilai sama dengan `--primary`. Akibatnya tombol Hapus tidak berbeda warna dari tombol Edit.

Hal lain yang perlu diketahui saat mengubah tampilan:

- Judul kartu memakai Newsreader 600. Teks lain memakai Plus Jakarta Sans. Keduanya dimuat dari Google Fonts.
- `.container` memakai CSS Grid dengan kolom `380px minmax(0, 1fr)`.
- Tabel diberi `min-width: 680px` di dalam `.table-scroll` yang bisa digeser horizontal, jadi kolom tidak terpotong di layar sempit.
- Breakpoint ada dua: 950px (grid jadi satu kolom) dan 650px (tautan navbar disembunyikan, padding mengecil, header tabel menumpuk, pagination rata kiri).
- Aksesibilitas dasar sudah ada: landmark `header`/`main`/`nav`, `label` untuk setiap input, `aria-label` pada tombol aksi dan pagination, caption khusus pembaca layar, serta `:focus-visible`.
