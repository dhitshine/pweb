import { STORAGE_KEY, seedMembers, validateMember, filterMembers, createMember } from './core.js';

const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];

function loadMembers() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    if (raw) return JSON.parse(raw);
  } catch {
    /* corrupt storage falls back to seed */
  }
  localStorage.setItem(STORAGE_KEY, JSON.stringify(seedMembers));
  return [...seedMembers];
}

function saveMembers(members) {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(members));
}

function toast(message, isError = false) {
  const stack = $('#toast-stack');
  if (!stack) return;
  const el = document.createElement('div');
  el.className = `toast${isError ? ' toast--error' : ''}`;
  el.setAttribute('role', 'status');
  el.textContent = message;
  stack.append(el);
  setTimeout(() => el.remove(), 4000);
}

function badgeClass(jenis) {
  if (jenis === 'Dosen') return 'badge badge--dosen';
  if (jenis === 'Tenaga Kependidikan') return 'badge badge--tendik';
  return 'badge badge--mhs';
}

function showErrors(form, errors, prefix = 'err') {
  const keys = ['nama', 'nim', 'prodi', 'email', 'telepon', 'alamat', 'jenis'];
  keys.forEach((key) => {
    const field = form.elements[key];
    const errorEl = $(`#${prefix}-${key}`);
    const message = errors[key] ?? '';
    if (field && field.setAttribute) {
      if (errors[key]) field.setAttribute('aria-invalid', 'true');
      else field.removeAttribute('aria-invalid');
    }
    if (errorEl) {
      errorEl.textContent = message;
      errorEl.classList.toggle('is-visible', Boolean(message));
    }
  });
}

function formData(form) {
  const data = Object.fromEntries(new FormData(form));
  return data;
}

/* Mobile navigation */
const navToggle = $('[data-menu-toggle]');
const navMobile = $('#nav-mobile');
if (navToggle && navMobile) {
  const setMenu = (open) => {
    navMobile.classList.toggle('is-open', open);
    navToggle.setAttribute('aria-expanded', String(open));
    navToggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
  };
  navToggle.addEventListener('click', () => setMenu(!navMobile.classList.contains('is-open')));
  navMobile.addEventListener('click', (event) => {
    if (event.target.closest('a')) setMenu(false);
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') setMenu(false);
  });
}

/* Registration */
const registerForm = $('#register-form');
if (registerForm) {
  registerForm.addEventListener('submit', (event) => {
    event.preventDefault();
    const members = loadMembers();
    const data = formData(registerForm);
    const errors = validateMember(data, { members });

    showErrors(registerForm, errors);
    if (Object.keys(errors).length) {
      toast('Periksa kembali data pendaftaran.', true);
      registerForm.querySelector('[aria-invalid="true"]')?.focus();
      return;
    }

    members.push(createMember(data));
    saveMembers(members);
    registerForm.reset();
    showErrors(registerForm, {});
    toast('Pendaftaran berhasil. Kartu anggota aktif.');
    setTimeout(() => { window.location.href = 'anggota.html'; }, 900);
  });
}

/* Member list */
const rows = $('#member-rows');
const cards = $('#member-cards');
const emptyState = $('#empty-state');
const search = $('#search');
const filterJenis = $('#filter-jenis');

if (rows) {
  let members = loadMembers();
  let pendingDeleteId = null;
  let editingId = null;

  const detailModal = new bootstrap.Modal($('#detail-modal'));
  const editModal = new bootstrap.Modal($('#edit-modal'));
  const deleteModal = new bootstrap.Modal($('#delete-modal'));

  function actionButton(label, className, svgPath, handler) {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = className;
    btn.setAttribute('aria-label', label);
    btn.title = label;
    btn.innerHTML = `<svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">${svgPath}</svg>`;
    btn.addEventListener('click', handler);
    return btn;
  }

  const ICON = {
    detail: '<circle cx="9" cy="9" r="7" stroke="currentColor" stroke-width="1.5"/><path d="M9 8v4M9 5.8v.2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
    edit: '<path d="M12.8 3.4 14.6 5.2 6.4 13.4H4.6v-1.8L12.8 3.4Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>',
    delete: '<path d="M4 5.5h10M7 5.5V4h4v1.5M5.5 5.5l.6 8.2h5.8l.6-8.2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>',
  };

  function openDetail(member) {
    const body = $('#detail-body');
    body.textContent = '';
    const fields = [
      ['Nama lengkap', member.nama],
      ['NIM / NIP', member.nim],
      ['Program studi', member.prodi],
      ['Jenis keanggotaan', member.jenis],
      ['Email', member.email],
      ['Telepon', member.telepon],
      ['Alamat', member.alamat],
      ['Terdaftar', member.createdAt],
    ];
    fields.forEach(([label, value]) => {
      const row = document.createElement('div');
      row.className = 'detail-row';
      const dt = document.createElement('dt');
      dt.textContent = label;
      const dd = document.createElement('dd');
      dd.textContent = value;
      row.append(dt, dd);
      body.append(row);
    });
    detailModal.show();
  }

  function openEdit(member) {
    editingId = member.id;
    const form = $('#edit-form');
    ['nama', 'nim', 'prodi', 'email', 'telepon', 'alamat', 'jenis'].forEach((key) => {
      form.elements[key].value = member[key];
    });
    showErrors(form, {}, 'edit-err');
    editModal.show();
  }

  function openDelete(member) {
    pendingDeleteId = member.id;
    $('#delete-name').textContent = member.nama;
    deleteModal.show();
  }

  function render() {
    const visible = filterMembers(members, {
      query: search.value,
      jenis: filterJenis.value,
    });

    rows.textContent = '';
    cards.textContent = '';
    emptyState.hidden = visible.length > 0;

    visible.forEach((member) => {
      const tr = document.createElement('tr');

      const nameCell = document.createElement('td');
      const name = document.createElement('span');
      name.className = 'member-name';
      name.textContent = member.nama;
      const sub = document.createElement('span');
      sub.className = 'member-sub';
      sub.textContent = member.email;
      nameCell.append(name, sub);

      const nimCell = document.createElement('td');
      nimCell.textContent = member.nim;

      const prodiCell = document.createElement('td');
      prodiCell.textContent = member.prodi;

      const jenisCell = document.createElement('td');
      const badge = document.createElement('span');
      badge.className = badgeClass(member.jenis);
      badge.textContent = member.jenis;
      jenisCell.append(badge);

      const actionCell = document.createElement('td');
      const actions = document.createElement('div');
      actions.className = 'cell-actions';
      actions.append(
        actionButton(`Lihat detail ${member.nama}`, 'icon-btn', ICON.detail, () => openDetail(member)),
        actionButton(`Edit ${member.nama}`, 'icon-btn', ICON.edit, () => openEdit(member)),
        actionButton(`Hapus ${member.nama}`, 'icon-btn icon-btn--danger', ICON.delete, () => openDelete(member)),
      );
      actionCell.append(actions);

      tr.append(nameCell, nimCell, prodiCell, jenisCell, actionCell);
      rows.append(tr);

      const card = document.createElement('article');
      card.className = 'member-card-item';
      const top = document.createElement('div');
      top.className = 'member-card-item__top';
      const cardName = document.createElement('span');
      cardName.className = 'member-name';
      cardName.textContent = member.nama;
      const cardBadge = document.createElement('span');
      cardBadge.className = badgeClass(member.jenis);
      cardBadge.textContent = member.jenis;
      top.append(cardName, cardBadge);

      const meta = document.createElement('p');
      meta.className = 'member-card-item__meta';
      meta.textContent = `${member.nim} · ${member.prodi}`;

      const cardActions = document.createElement('div');
      cardActions.className = 'member-card-item__actions';
      cardActions.append(
        actionButton(`Lihat detail ${member.nama}`, 'icon-btn', ICON.detail, () => openDetail(member)),
        actionButton(`Edit ${member.nama}`, 'icon-btn', ICON.edit, () => openEdit(member)),
        actionButton(`Hapus ${member.nama}`, 'icon-btn icon-btn--danger', ICON.delete, () => openDelete(member)),
      );

      card.append(top, meta, cardActions);
      cards.append(card);
    });
  }

  search.addEventListener('input', render);
  filterJenis.addEventListener('change', render);

  const editForm = $('#edit-form');
  editForm.addEventListener('submit', (event) => {
    event.preventDefault();
    const data = formData(editForm);
    const errors = validateMember(data, { members, excludeId: editingId });
    showErrors(editForm, errors, 'edit-err');
    if (Object.keys(errors).length) {
      toast('Periksa kembali data anggota.', true);
      return;
    }
    members = members.map((m) => (m.id === editingId ? { ...m, ...data } : m));
    saveMembers(members);
    editModal.hide();
    render();
    toast('Data anggota diperbarui.');
  });

  $('#confirm-delete').addEventListener('click', () => {
    members = members.filter((m) => m.id !== pendingDeleteId);
    saveMembers(members);
    pendingDeleteId = null;
    deleteModal.hide();
    render();
    toast('Anggota dihapus.');
  });

  render();
}

/* Login (simulation, no backend) */
const loginForm = $('#login-form');
if (loginForm) {
  loginForm.addEventListener('submit', (event) => {
    event.preventDefault();
    const data = formData(loginForm);
    const error = $('#login-err');
    const validEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(data.email).trim());
    const validPassword = String(data.password).length >= 4;
    if (!validEmail || !validPassword) {
      error.textContent = 'Masukkan email valid dan kata sandi minimal 4 karakter.';
      error.classList.add('is-visible');
      return;
    }
    error.textContent = '';
    error.classList.remove('is-visible');
    toast('Masuk berhasil. Mengalihkan…');
    setTimeout(() => { window.location.href = 'anggota.html'; }, 600);
  });
}

/* Footer year */
$$('[data-year]').forEach((el) => { el.textContent = String(new Date().getFullYear()); });
