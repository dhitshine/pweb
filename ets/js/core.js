export const STORAGE_KEY = 'itslibrary.members';
export const JENIS = ['Mahasiswa', 'Dosen', 'Tenaga Kependidikan'];
export const PRODI = ['Teknik Informatika', 'Teknik Sipil', 'Teknik Kimia', 'Sistem Informasi', 'Administrasi'];

export const seedMembers = [
  { id: 'm-1', nama: 'Bagus', nim: '5025211001', prodi: 'Teknik Informatika', jenis: 'Mahasiswa', email: 'bagus@kampus.ac.id', telepon: '081234567001', alamat: 'Keputih, Surabaya', createdAt: '2026-01-12' },
  { id: 'm-2', nama: 'Agung', nim: '198803202014032001', prodi: 'Teknik Kimia', jenis: 'Dosen', email: 'agung@kampus.ac.id', telepon: '081234567002', alamat: 'Manyar, Surabaya', createdAt: '2026-02-02' },
  { id: 'm-3', nama: 'Habib', nim: '198705122015042002', prodi: 'Administrasi', jenis: 'Tenaga Kependidikan', email: 'habib@kampus.ac.id', telepon: '081234567003', alamat: 'Mulyorejo, Surabaya', createdAt: '2026-02-20' },
];

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export function digits(value) {
  return String(value ?? '').replace(/\D/g, '');
}

export function validateMember(data, { members = [], excludeId = null } = {}) {
  const errors = {};
  const nama = String(data.nama ?? '').trim();
  const nim = String(data.nim ?? '').trim();
  const email = String(data.email ?? '').trim();
  const telepon = String(data.telepon ?? '').trim();
  const alamat = String(data.alamat ?? '').trim();

  if (nama.length < 3) errors.nama = 'Nama minimal 3 karakter.';
  if (!/^\d{5,20}$/.test(nim)) errors.nim = 'NIM / NIP harus 5–20 digit angka.';
  else if (members.some((m) => m.id !== excludeId && m.nim.toLowerCase() === nim.toLowerCase())) {
    errors.nim = 'NIM / NIP sudah terdaftar.';
  }
  if (!PRODI.includes(data.prodi)) errors.prodi = 'Pilih program studi.';
  if (!EMAIL.test(email)) errors.email = 'Format email tidak valid.';
  if (!/^\d{9,15}$/.test(digits(telepon))) errors.telepon = 'Nomor telepon harus 9–15 digit.';
  if (alamat.length < 5) errors.alamat = 'Alamat minimal 5 karakter.';
  if (!JENIS.includes(data.jenis)) errors.jenis = 'Pilih jenis keanggotaan.';

  return errors;
}

export function filterMembers(members, { query = '', jenis = '' } = {}) {
  const q = query.trim().toLowerCase();
  return members.filter((m) => {
    const matchQuery = !q || m.nama.toLowerCase().includes(q) || m.nim.toLowerCase().includes(q);
    return matchQuery && (!jenis || m.jenis === jenis);
  });
}

export function createMember(data) {
  const now = new Date();
  return {
    id: `m-${now.getTime().toString(36)}${Math.random().toString(36).slice(2, 6)}`,
    nama: String(data.nama).trim(),
    nim: String(data.nim).trim(),
    prodi: data.prodi,
    jenis: data.jenis,
    email: String(data.email).trim(),
    telepon: String(data.telepon).trim(),
    alamat: String(data.alamat).trim(),
    createdAt: now.toISOString().slice(0, 10),
  };
}
