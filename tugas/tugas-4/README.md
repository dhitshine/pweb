# Student Management Dashboard

Halaman statis untuk menampilkan formulir dan tabel data mahasiswa ITS. Dibuat dengan HTML dan CSS, tanpa JavaScript.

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
├── README.md      # dokumentasi
```

## Desain dan CSS

Palet dan radius didefinisikan sebagai variabel di `:root`:

| Variabel | Nilai | Dipakai untuk |
| --- | --- | --- |
| `--primary` | `#355C7D` | Navbar, header tabel, tombol utama, tombol halaman aktif |
| `--surface` | `#F2F0EF` | Latar halaman, kartu, dan teks di atas `--primary` |
| `--text` | `#355C7D` | Teks isi, label, input |
| `--border` | `rgba(53, 92, 125, .28)` | Garis kartu, input, baris tabel |
| `--radius` | `14px` | Sudut kartu |

`--danger`, `--secondary`, dan `--primary-dark` bernilai sama dengan `--primary`. Akibatnya tombol Hapus tidak berbeda warna dari tombol Edit.