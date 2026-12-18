(() => {
  'use strict';

  /* ========================================================================
     Constants & Storage Keys
     ======================================================================== */
  const STORAGE_KEYS = {
    students: 'tugas5_radhit_students_v1',
    emailHistory: 'tugas5_radhit_email_history_v1',
  };

  const EMAIL_REGEX = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9-]+(\.[a-zA-Z0-9-]+)*\.[a-zA-Z]{2,}$/;
  const NAME_REGEX = /^[A-Za-zÀ-ÖØ-öø-ÿ\s]+$/;
  const NRP_REGEX = /^\d{10}$/;
  const PHONE_REGEX = /^(08\d{8,11}|\+628\d{7,11})$/;

  const VALID_PRODI = [
    'Teknik Informatika',
    'Sistem Informasi',
    'Rekayasa Perangkat Lunak',
    'Sains Data',
    'Teknik Komputer',
  ];

  const DOMAIN_TYPO_MAP = {
    'gmial.com': 'gmail.com',
    'gmal.com': 'gmail.com',
    'gamil.com': 'gmail.com',
    'gmail.co': 'gmail.com',
    'gnail.com': 'gmail.com',
    'yaho.com': 'yahoo.com',
    'yahooo.com': 'yahoo.com',
    'yahho.com': 'yahoo.com',
    'yhoo.com': 'yahoo.com',
    'outlok.com': 'outlook.com',
    'outllok.com': 'outlook.com',
    'outloook.com': 'outlook.com',
    'otulook.com': 'outlook.com',
    'hotmial.com': 'hotmail.com',
    'hotmal.com': 'hotmail.com',
    'hotamil.com': 'hotmail.com',
    'htomail.com': 'hotmail.com',
  };

  /* Original Indonesian student directory for live autocomplete */
  const STUDENT_DIRECTORY = [
    {
      name: 'Radhit Akriandra',
      nrp: '5025251084',
      prodi: 'Teknik Informatika',
      email: 'radhit.akriandra@student.its.ac.id',
    },
    {
      name: 'Bagas Pratama Wijaya',
      nrp: '5025251012',
      prodi: 'Teknik Informatika',
      email: 'bagas.wijaya@student.its.ac.id',
    },
    {
      name: 'Nadia Kusuma Wardani',
      nrp: '5026251045',
      prodi: 'Sistem Informasi',
      email: 'nadia.wardani@student.its.ac.id',
    },
    {
      name: 'Raka Mahendra Putra',
      nrp: '5025251137',
      prodi: 'Rekayasa Perangkat Lunak',
      email: 'raka.mahendra@student.its.ac.id',
    },
    {
      name: 'Salma Azzahra Putri',
      nrp: '5027251029',
      prodi: 'Sains Data',
      email: 'salma.azzahra@student.its.ac.id',
    },
    {
      name: 'Dimas Aditya Nugroho',
      nrp: '5024251063',
      prodi: 'Teknik Komputer',
      email: 'dimas.nugroho@student.its.ac.id',
    },
    {
      name: 'Keisha Maharani Santoso',
      nrp: '5025251190',
      prodi: 'Teknik Informatika',
      email: 'keisha.santoso@student.its.ac.id',
    },
    {
      name: 'Fajar Ramadhan Hidayat',
      nrp: '5026251088',
      prodi: 'Sistem Informasi',
      email: 'fajar.hidayat@student.its.ac.id',
    },
    {
      name: 'Alya Nabila Permata',
      nrp: '5025251204',
      prodi: 'Rekayasa Perangkat Lunak',
      email: 'alya.permata@student.its.ac.id',
    },
    {
      name: 'Gibran Alfarizi Hakim',
      nrp: '5027251051',
      prodi: 'Sains Data',
      email: 'gibran.hakim@student.its.ac.id',
    },
    {
      name: 'Tiara Larasati Utami',
      nrp: '5024251095',
      prodi: 'Teknik Komputer',
      email: 'tiara.utami@student.its.ac.id',
    },
  ];

  /* ========================================================================
     State & Persistence Helpers
     ======================================================================== */
  let registeredStudents = loadStorage(STORAGE_KEYS.students, []);
  let emailHistory = loadStorage(STORAGE_KEYS.emailHistory, []);
  let lastValidBatchEmails = [];

  function loadStorage(key, fallback) {
    try {
      const raw = localStorage.getItem(key);
      if (!raw) return fallback;
      const parsed = JSON.parse(raw);
      return Array.isArray(parsed) ? parsed : fallback;
    } catch {
      return fallback;
    }
  }

  function saveStorage(key, data) {
    try {
      localStorage.setItem(key, JSON.stringify(data));
    } catch {
      // Ignore quota errors gracefully
    }
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatTime(isoString) {
    try {
      return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
      }).format(new Date(isoString));
    } catch {
      return '';
    }
  }

  /* ========================================================================
     Hash Routing (#beranda, #registrasi, #email)
     ======================================================================== */
  const VALID_VIEWS = ['beranda', 'registrasi', 'email'];
  const navLinks = document.querySelectorAll('[data-nav]');
  const views = document.querySelectorAll('[data-view]');

  function resolveRouteFromHash() {
    const hash = window.location.hash.replace(/^#/, '').trim().toLowerCase();
    return VALID_VIEWS.includes(hash) ? hash : 'beranda';
  }

  function switchView(route) {
    views.forEach((section) => {
      section.classList.toggle('is-active', section.dataset.view === route);
    });

    navLinks.forEach((link) => {
      if (link.classList.contains('nav-item')) {
        link.classList.toggle('is-active', link.dataset.nav === route);
      }
    });

    window.scrollTo({ top: 0, behavior: 'auto' });
  }

  window.addEventListener('hashchange', () => {
    switchView(resolveRouteFromHash());
  });

  navLinks.forEach((link) => {
    link.addEventListener('click', () => {
      const target = link.dataset.nav;
      if (VALID_VIEWS.includes(target)) {
        switchView(target);
      }
    });
  });

  /* ========================================================================
     Global Counters Sync (Sidebar + Overview)
     ======================================================================== */
  function syncGlobalMetrics() {
    const regCount = registeredStudents.length;
    const totalEmail = emailHistory.length;
    const validEmail = emailHistory.filter((item) => item.valid).length;
    const invalidEmail = totalEmail - validEmail;

    document.getElementById('navRegCount').textContent = String(regCount);
    document.getElementById('navEmailCount').textContent = String(totalEmail);
    document.getElementById('overviewRegTotal').textContent = String(regCount);
    document.getElementById('overviewEmailTotal').textContent = String(totalEmail);
    document.getElementById('overviewEmailValid').textContent = String(validEmail);
    document.getElementById('overviewEmailInvalid').textContent = String(invalidEmail);
  }

  /* ========================================================================
     TUGAS 1: FORM REGISTRASI MAHASISWA
     ======================================================================== */
  const regForm = document.getElementById('registrationForm');
  const regBanner = document.getElementById('regBanner');
  const fullNameInput = document.getElementById('fullName');
  const nrpInput = document.getElementById('nrp');
  const prodiSelect = document.getElementById('prodi');
  const regEmailInput = document.getElementById('regEmail');
  const phoneInput = document.getElementById('phone');
  const passwordInput = document.getElementById('password');
  const confirmPasswordInput = document.getElementById('confirmPassword');
  const termsCheckbox = document.getElementById('terms');
  const genderInputs = Array.from(document.querySelectorAll('input[name="gender"]'));
  const resetRegBtn = document.getElementById('resetRegBtn');
  const studentListEl = document.getElementById('studentList');
  const regCountCaption = document.getElementById('regCountCaption');
  const clearStudentsBtn = document.getElementById('clearStudentsBtn');

  const strengthBox = document.getElementById('strengthBox');
  const strengthLabel = document.getElementById('strengthLabel');

  const touchedFields = new Set();

  function setFieldState(fieldEl, msgEl, state, message) {
    const wrapper = fieldEl.closest('.field');
    if (!wrapper) return;
    wrapper.classList.remove('is-valid', 'is-invalid');
    if (state === 'valid') wrapper.classList.add('is-valid');
    if (state === 'invalid') wrapper.classList.add('is-invalid');
    if (msgEl) msgEl.textContent = message || '';
  }

  function showRegBanner(type, text) {
    regBanner.hidden = false;
    regBanner.className = `form-banner is-${type}`;
    regBanner.textContent = text;
  }

  function hideRegBanner() {
    regBanner.hidden = true;
    regBanner.textContent = '';
  }

  function evaluatePasswordStrength(value) {
    if (!value) {
      strengthBox.removeAttribute('data-level');
      strengthLabel.textContent = 'Belum diisi';
      return 0;
    }

    let score = 0;
    if (value.length >= 8) score += 1;
    if (/[A-Z]/.test(value) && /[a-z]/.test(value)) score += 1;
    if (/\d/.test(value)) score += 1;
    if (value.length >= 12 || /[^A-Za-z0-9]/.test(value)) score += 1;

    const level = Math.max(1, Math.min(4, score));
    const labels = ['', 'Lemah', 'Sedang', 'Kuat', 'Sangat Kuat'];
    strengthBox.dataset.level = String(level);
    strengthLabel.textContent = labels[level];
    return level;
  }

  const fieldValidators = {
    fullName() {
      const val = fullNameInput.value.trim();
      const msgEl = document.getElementById('fullNameMsg');
      if (!val) {
        setFieldState(fullNameInput, msgEl, 'invalid', 'Nama lengkap wajib diisi.');
        return false;
      }
      if (!NAME_REGEX.test(val)) {
        setFieldState(fullNameInput, msgEl, 'invalid', 'Nama hanya boleh berisi huruf dan spasi.');
        return false;
      }
      if (val.length < 3) {
        setFieldState(fullNameInput, msgEl, 'invalid', 'Nama lengkap minimal 3 karakter.');
        return false;
      }
      setFieldState(fullNameInput, msgEl, 'valid', 'Nama valid.');
      return true;
    },

    nrp() {
      const val = nrpInput.value.trim();
      const msgEl = document.getElementById('nrpMsg');
      if (!val) {
        setFieldState(nrpInput, msgEl, 'invalid', 'NRP wajib diisi.');
        return false;
      }
      if (!NRP_REGEX.test(val)) {
        setFieldState(nrpInput, msgEl, 'invalid', 'NRP harus terdiri dari tepat 10 digit angka.');
        return false;
      }
      const isDuplicate = registeredStudents.some((s) => s.nrp === val);
      if (isDuplicate) {
        setFieldState(nrpInput, msgEl, 'invalid', `NRP ${val} sudah terdaftar.`);
        return false;
      }
      setFieldState(nrpInput, msgEl, 'valid', 'NRP valid dan tersedia.');
      return true;
    },

    prodi() {
      const val = prodiSelect.value;
      const msgEl = document.getElementById('prodiMsg');
      if (!VALID_PRODI.includes(val)) {
        setFieldState(prodiSelect, msgEl, 'invalid', 'Silakan pilih program studi.');
        return false;
      }
      setFieldState(prodiSelect, msgEl, 'valid', 'Program studi dipilih.');
      return true;
    },

    regEmail() {
      const val = regEmailInput.value.trim();
      const msgEl = document.getElementById('regEmailMsg');
      if (!val) {
        setFieldState(regEmailInput, msgEl, 'invalid', 'Alamat email wajib diisi.');
        return false;
      }
      if (val.includes('..') || !EMAIL_REGEX.test(val)) {
        setFieldState(regEmailInput, msgEl, 'invalid', 'Format email tidak valid (contoh: nama@student.its.ac.id).');
        return false;
      }
      setFieldState(regEmailInput, msgEl, 'valid', 'Format email valid.');
      return true;
    },

    phone() {
      const val = phoneInput.value.trim();
      const msgEl = document.getElementById('phoneMsg');
      if (!val) {
        setFieldState(phoneInput, msgEl, 'invalid', 'Nomor HP wajib diisi.');
        return false;
      }
      if (!PHONE_REGEX.test(val)) {
        setFieldState(phoneInput, msgEl, 'invalid', 'Awali dengan 08 atau +628 (panjang 10–13 digit).');
        return false;
      }
      setFieldState(phoneInput, msgEl, 'valid', 'Nomor HP valid.');
      return true;
    },

    password() {
      const val = passwordInput.value;
      const msgEl = document.getElementById('passwordMsg');
      evaluatePasswordStrength(val);

      if (!val) {
        setFieldState(passwordInput, msgEl, 'invalid', 'Kata sandi wajib diisi.');
        return false;
      }
      const missing = [];
      if (val.length < 8) missing.push('minimal 8 karakter');
      if (!/[A-Z]/.test(val)) missing.push('huruf besar');
      if (!/[a-z]/.test(val)) missing.push('huruf kecil');
      if (!/\d/.test(val)) missing.push('angka');

      if (missing.length > 0) {
        setFieldState(passwordInput, msgEl, 'invalid', `Wajib mengandung: ${missing.join(', ')}.`);
        return false;
      }
      setFieldState(passwordInput, msgEl, 'valid', 'Kata sandi memenuhi syarat keamanan.');
      return true;
    },

    confirmPassword() {
      const val = confirmPasswordInput.value;
      const msgEl = document.getElementById('confirmPasswordMsg');
      if (!val) {
        setFieldState(confirmPasswordInput, msgEl, 'invalid', 'Konfirmasi kata sandi wajib diisi.');
        return false;
      }
      if (val !== passwordInput.value) {
        setFieldState(confirmPasswordInput, msgEl, 'invalid', 'Konfirmasi kata sandi tidak cocok.');
        return false;
      }
      setFieldState(confirmPasswordInput, msgEl, 'valid', 'Kata sandi cocok.');
      return true;
    },

    gender() {
      const selected = genderInputs.find((r) => r.checked);
      const msgEl = document.getElementById('genderMsg');
      const fieldset = genderInputs[0].closest('.field');
      fieldset.classList.remove('is-valid', 'is-invalid');
      if (!selected) {
        fieldset.classList.add('is-invalid');
        msgEl.textContent = 'Pilih jenis kelamin.';
        return false;
      }
      fieldset.classList.add('is-valid');
      msgEl.textContent = '';
      return true;
    },

    terms() {
      const msgEl = document.getElementById('termsMsg');
      if (!termsCheckbox.checked) {
        setFieldState(termsCheckbox, msgEl, 'invalid', 'Anda harus menyetujui syarat & ketentuan.');
        return false;
      }
      setFieldState(termsCheckbox, msgEl, 'valid', '');
      return true;
    },
  };

  /* Bind real-time & on-blur inline validation */
  const fieldBindings = [
    ['fullName', fullNameInput, 'input'],
    ['nrp', nrpInput, 'input'],
    ['prodi', prodiSelect, 'change'],
    ['regEmail', regEmailInput, 'input'],
    ['phone', phoneInput, 'input'],
    ['password', passwordInput, 'input'],
    ['confirmPassword', confirmPasswordInput, 'input'],
    ['terms', termsCheckbox, 'change'],
  ];

  fieldBindings.forEach(([key, el, liveEvent]) => {
    el.addEventListener('blur', () => {
      touchedFields.add(key);
      fieldValidators[key]();
    });

    el.addEventListener(liveEvent, () => {
      hideRegBanner();
      if (key === 'password') {
        evaluatePasswordStrength(passwordInput.value);
        if (touchedFields.has('confirmPassword') || confirmPasswordInput.value) {
          fieldValidators.confirmPassword();
        }
      }
      if (touchedFields.has(key) || liveEvent === 'change') {
        fieldValidators[key]();
      }
    });
  });

  genderInputs.forEach((radio) => {
    radio.addEventListener('change', () => {
      touchedFields.add('gender');
      fieldValidators.gender();
    });
  });

  /* Password Show / Hide Toggle */
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-toggle-password');
      const input = document.getElementById(targetId);
      if (!input) return;
      const isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      const eyeOpen = btn.querySelector('.eye-open');
      const eyeClosed = btn.querySelector('.eye-closed');
      if (eyeOpen && eyeClosed) {
        eyeOpen.hidden = isHidden;
        eyeClosed.hidden = !isHidden;
      }
    });
  });

  /* Live Autocomplete for Nama Lengkap (Keyboard + Mouse) */
  const suggestionsList = document.getElementById('nameSuggestions');
  let filteredSuggestions = [];
  let activeSuggestionIdx = -1;

  function closeSuggestions() {
    suggestionsList.hidden = true;
    suggestionsList.innerHTML = '';
    fullNameInput.setAttribute('aria-expanded', 'false');
    activeSuggestionIdx = -1;
  }

  function applySuggestion(student) {
    fullNameInput.value = student.name;
    nrpInput.value = student.nrp;
    prodiSelect.value = student.prodi;
    regEmailInput.value = student.email;

    ['fullName', 'nrp', 'prodi', 'regEmail'].forEach((key) => {
      touchedFields.add(key);
      fieldValidators[key]();
    });

    closeSuggestions();
    phoneInput.focus();
  }

  function renderSuggestions(query) {
    const q = query.trim().toLowerCase();
    if (!q) {
      closeSuggestions();
      return;
    }

    filteredSuggestions = STUDENT_DIRECTORY.filter(
      (item) =>
        item.name.toLowerCase().includes(q) ||
        item.nrp.includes(q) ||
        item.prodi.toLowerCase().includes(q)
    );

    if (filteredSuggestions.length === 0) {
      closeSuggestions();
      return;
    }

    activeSuggestionIdx = -1;
    suggestionsList.innerHTML = filteredSuggestions
      .map(
        (item, idx) => `
          <li class="suggestion-item" role="option" data-idx="${idx}">
            <span class="suggestion-name">${escapeHtml(item.name)}</span>
            <span class="suggestion-meta">
              <span class="mono">${escapeHtml(item.nrp)}</span>
              <span>&middot;</span>
              <span>${escapeHtml(item.prodi)}</span>
            </span>
          </li>
        `
      )
      .join('');

    suggestionsList.hidden = false;
    fullNameInput.setAttribute('aria-expanded', 'true');
  }

  function updateSuggestionHighlight() {
    const items = suggestionsList.querySelectorAll('.suggestion-item');
    items.forEach((li, idx) => {
      li.classList.toggle('is-highlighted', idx === activeSuggestionIdx);
      if (idx === activeSuggestionIdx) {
        li.scrollIntoView({ block: 'nearest' });
      }
    });
  }

  fullNameInput.addEventListener('input', () => {
    renderSuggestions(fullNameInput.value);
  });

  fullNameInput.addEventListener('keydown', (e) => {
    if (suggestionsList.hidden || filteredSuggestions.length === 0) return;

    if (e.key === 'ArrowDown') {
      e.preventDefault();
      activeSuggestionIdx = (activeSuggestionIdx + 1) % filteredSuggestions.length;
      updateSuggestionHighlight();
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      activeSuggestionIdx =
        activeSuggestionIdx <= 0 ? filteredSuggestions.length - 1 : activeSuggestionIdx - 1;
      updateSuggestionHighlight();
    } else if (e.key === 'Enter' && activeSuggestionIdx >= 0) {
      e.preventDefault();
      applySuggestion(filteredSuggestions[activeSuggestionIdx]);
    } else if (e.key === 'Escape') {
      closeSuggestions();
    }
  });

  suggestionsList.addEventListener('mousedown', (e) => {
    const item = e.target.closest('.suggestion-item');
    if (!item) return;
    e.preventDefault();
    const idx = Number(item.dataset.idx);
    if (filteredSuggestions[idx]) {
      applySuggestion(filteredSuggestions[idx]);
    }
  });

  document.addEventListener('click', (e) => {
    if (!e.target.closest('.autocomplete-wrap')) {
      closeSuggestions();
    }
  });

  /* Reset Registration Form */
  function resetRegistrationForm() {
    regForm.reset();
    touchedFields.clear();
    closeSuggestions();
    evaluatePasswordStrength('');
    regForm.querySelectorAll('.field').forEach((f) => f.classList.remove('is-valid', 'is-invalid'));
    regForm.querySelectorAll('.field-msg').forEach((m) => (m.textContent = ''));
  }

  resetRegBtn.addEventListener('click', () => {
    resetRegistrationForm();
    hideRegBanner();
  });

  /* Submit Registration Form */
  regForm.addEventListener('submit', (e) => {
    e.preventDefault();
    const keys = Object.keys(fieldValidators);
    let allValid = true;
    let firstInvalidKey = null;

    keys.forEach((key) => {
      touchedFields.add(key);
      const ok = fieldValidators[key]();
      if (!ok) {
        allValid = false;
        if (!firstInvalidKey) firstInvalidKey = key;
      }
    });

    if (!allValid) {
      showRegBanner('error', 'Periksa kembali kolom yang bertanda merah sebelum mendaftarkan mahasiswa.');
      const focusMap = {
        fullName: fullNameInput,
        nrp: nrpInput,
        prodi: prodiSelect,
        regEmail: regEmailInput,
        phone: phoneInput,
        password: passwordInput,
        confirmPassword: confirmPasswordInput,
        gender: genderInputs[0],
        terms: termsCheckbox,
      };
      if (firstInvalidKey && focusMap[firstInvalidKey]) {
        focusMap[firstInvalidKey].focus();
      }
      return;
    }

    const genderValue = genderInputs.find((r) => r.checked).value;
    const newStudent = {
      id: `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
      name: fullNameInput.value.trim(),
      nrp: nrpInput.value.trim(),
      prodi: prodiSelect.value,
      email: regEmailInput.value.trim(),
      phone: phoneInput.value.trim(),
      gender: genderValue,
      createdAt: new Date().toISOString(),
    };

    registeredStudents.unshift(newStudent);
    saveStorage(STORAGE_KEYS.students, registeredStudents);
    renderStudents();
    resetRegistrationForm();
    showRegBanner('success', `Mahasiswa ${newStudent.name} (${newStudent.nrp}) berhasil didaftarkan.`);
  });

  /* Render Registered Students Summary Panel */
  function renderStudents() {
    const count = registeredStudents.length;
    regCountCaption.textContent = `${count} data tersimpan`;
    clearStudentsBtn.hidden = count === 0;

    if (count === 0) {
      studentListEl.innerHTML =
        '<div class="empty-state">Belum ada mahasiswa terdaftar. Isi formulir di samping untuk menambahkan data pertama.</div>';
      syncGlobalMetrics();
      return;
    }

    studentListEl.innerHTML = registeredStudents
      .map(
        (s) => `
        <article class="student-card">
          <div class="record-top">
            <span class="student-name">${escapeHtml(s.name)}</span>
            <button type="button" class="delete-btn" data-delete-student="${escapeHtml(s.id)}" aria-label="Hapus ${escapeHtml(s.name)}">Hapus</button>
          </div>
          <div class="record-badges">
            <span class="badge mono">${escapeHtml(s.nrp)}</span>
            <span class="badge badge-prodi">${escapeHtml(s.prodi)}</span>
            <span class="badge">${escapeHtml(s.gender)}</span>
          </div>
          <div class="student-details">
            <span class="mono">${escapeHtml(s.email)}</span>
            <span>HP: <span class="mono">${escapeHtml(s.phone)}</span> &middot; ${formatTime(s.createdAt)}</span>
          </div>
        </article>
      `
      )
      .join('');

    syncGlobalMetrics();
  }

  studentListEl.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-delete-student]');
    if (!btn) return;
    const id = btn.getAttribute('data-delete-student');
    registeredStudents = registeredStudents.filter((s) => s.id !== id);
    saveStorage(STORAGE_KEYS.students, registeredStudents);
    renderStudents();
    if (touchedFields.has('nrp')) fieldValidators.nrp();
  });

  clearStudentsBtn.addEventListener('click', () => {
    registeredStudents = [];
    saveStorage(STORAGE_KEYS.students, registeredStudents);
    renderStudents();
    if (touchedFields.has('nrp')) fieldValidators.nrp();
  });

  /* ========================================================================
     TUGAS 2: EMAIL VALIDATION FORM
     ======================================================================== */
  const emailValidatorForm = document.getElementById('emailValidatorForm');
  const emailInput = document.getElementById('emailInput');
  const emailInputMsg = document.getElementById('emailInputMsg');
  const emailLiveBadge = document.getElementById('emailLiveBadge');
  const typoBanner = document.getElementById('typoBanner');
  const typoSuggestionEl = document.getElementById('typoSuggestion');
  const applyTypoFixBtn = document.getElementById('applyTypoFixBtn');
  const ruleItems = document.querySelectorAll('#emailRuleList .rule-item');

  const emailHistoryList = document.getElementById('emailHistoryList');
  const clearHistoryBtn = document.getElementById('clearHistoryBtn');
  const histTotalCount = document.getElementById('histTotalCount');
  const histValidCount = document.getElementById('histValidCount');
  const histInvalidCount = document.getElementById('histInvalidCount');

  const batchInput = document.getElementById('batchInput');
  const runBatchBtn = document.getElementById('runBatchBtn');
  const clearBatchBtn = document.getElementById('clearBatchBtn');
  const loadBatchSampleBtn = document.getElementById('loadBatchSampleBtn');
  const copyValidBatchBtn = document.getElementById('copyValidBatchBtn');
  const batchSummary = document.getElementById('batchSummary');
  const batchResults = document.getElementById('batchResults');

  let currentTypoFix = '';

  function analyzeEmail(rawValue) {
    const value = rawValue.trim();
    if (!value) {
      return {
        empty: true,
        valid: false,
        rules: null,
        typoFix: null,
        reason: 'Kosong',
      };
    }

    const atMatches = value.match(/@/g) || [];
    const singleAt = atMatches.length === 1;
    const [localPart = '', domainPart = ''] = singleAt ? value.split('@') : ['', ''];

    const noSpace = !/\s/.test(value);
    const noDoubleDot = !value.includes('..');
    const validLocal =
      singleAt &&
      localPart.length > 0 &&
      /^[a-zA-Z0-9._%+-]+$/.test(localPart) &&
      !localPart.startsWith('.') &&
      !localPart.endsWith('.');

    const validDomain =
      singleAt &&
      domainPart.length > 0 &&
      /^[a-zA-Z0-9-]+(\.[a-zA-Z0-9-]+)+$/.test(domainPart) &&
      !domainPart.startsWith('-') &&
      !domainPart.endsWith('-');

    const validTld = singleAt && /\.[a-zA-Z]{2,}$/.test(domainPart);
    const matchesRegex = EMAIL_REGEX.test(value);

    const rules = {
      noSpace,
      singleAt,
      validLocal,
      noDoubleDot,
      validDomain,
      validTld,
    };

    const valid =
      matchesRegex && noSpace && singleAt && validLocal && noDoubleDot && validDomain && validTld;

    let typoFix = null;
    if (singleAt && domainPart) {
      const lowerDomain = domainPart.toLowerCase();
      if (DOMAIN_TYPO_MAP[lowerDomain]) {
        typoFix = `${localPart}@${DOMAIN_TYPO_MAP[lowerDomain]}`;
      }
    }

    let reason = 'Format valid';
    if (!valid) {
      if (!noSpace) reason = 'Mengandung spasi';
      else if (!singleAt) reason = 'Harus memiliki tepat satu @';
      else if (!noDoubleDot) reason = 'Mengandung titik ganda (..)';
      else if (!validLocal) reason = 'Bagian sebelum @ tidak valid';
      else if (!validDomain) reason = 'Format domain tidak valid';
      else if (!validTld) reason = 'TLD minimal 2 huruf';
      else reason = 'Tidak sesuai pola regex';
    }

    return {
      empty: false,
      value,
      valid,
      rules,
      typoFix,
      reason,
    };
  }

  function updateSingleEmailUI() {
    const result = analyzeEmail(emailInput.value);
    const fieldWrap = emailInput.closest('.field');

    if (result.empty) {
      fieldWrap.classList.remove('is-valid', 'is-invalid');
      emailLiveBadge.className = 'status-pill mono';
      emailLiveBadge.textContent = 'Menunggu input';
      emailInputMsg.textContent = '';
      emailInputMsg.className = 'field-msg';
      typoBanner.hidden = true;
      currentTypoFix = '';
      ruleItems.forEach((li) => li.classList.remove('is-pass', 'is-fail'));
      return result;
    }

    ruleItems.forEach((li) => {
      const ruleKey = li.dataset.rule;
      const passed = Boolean(result.rules[ruleKey]);
      li.classList.toggle('is-pass', passed);
      li.classList.toggle('is-fail', !passed);
    });

    fieldWrap.classList.toggle('is-valid', result.valid);
    fieldWrap.classList.toggle('is-invalid', !result.valid);

    if (result.valid) {
      emailLiveBadge.className = 'status-pill mono is-valid';
      emailLiveBadge.textContent = 'Email Valid';
      emailInputMsg.className = 'field-msg is-success';
      emailInputMsg.textContent = 'Alamat email memenuhi seluruh aturan validasi.';
    } else {
      emailLiveBadge.className = 'status-pill mono is-invalid';
      emailLiveBadge.textContent = 'Tidak Valid';
      emailInputMsg.className = 'field-msg is-error';
      emailInputMsg.textContent = `Belum valid: ${result.reason}.`;
    }

    if (result.typoFix) {
      currentTypoFix = result.typoFix;
      typoSuggestionEl.textContent = result.typoFix;
      typoBanner.hidden = false;
    } else {
      currentTypoFix = '';
      typoBanner.hidden = true;
    }

    return result;
  }

  emailInput.addEventListener('input', updateSingleEmailUI);

  applyTypoFixBtn.addEventListener('click', () => {
    if (!currentTypoFix) return;
    emailInput.value = currentTypoFix;
    updateSingleEmailUI();
    emailInput.focus();
  });

  document.querySelectorAll('[data-sample-email]').forEach((chip) => {
    chip.addEventListener('click', () => {
      emailInput.value = chip.getAttribute('data-sample-email') || '';
      updateSingleEmailUI();
      emailInput.focus();
    });
  });

  emailValidatorForm.addEventListener('submit', (e) => {
    e.preventDefault();
    const result = updateSingleEmailUI();
    if (result.empty) {
      emailInputMsg.className = 'field-msg is-error';
      emailInputMsg.textContent = 'Masukkan alamat email terlebih dahulu sebelum mencatat uji.';
      emailInput.focus();
      return;
    }

    emailHistory.unshift({
      id: `${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
      email: result.value,
      valid: result.valid,
      reason: result.typoFix ? `Typo domain → ${result.typoFix}` : result.reason,
      checkedAt: new Date().toISOString(),
    });

    if (emailHistory.length > 50) {
      emailHistory = emailHistory.slice(0, 50);
    }

    saveStorage(STORAGE_KEYS.emailHistory, emailHistory);
    renderEmailHistory();
  });

  function renderEmailHistory() {
    const total = emailHistory.length;
    const validCount = emailHistory.filter((item) => item.valid).length;
    const invalidCount = total - validCount;

    histTotalCount.textContent = String(total);
    histValidCount.textContent = String(validCount);
    histInvalidCount.textContent = String(invalidCount);
    clearHistoryBtn.hidden = total === 0;

    if (total === 0) {
      emailHistoryList.innerHTML =
        '<div class="empty-state">Belum ada riwayat pemeriksaan. Masukkan email lalu tekan "Catat Uji".</div>';
      syncGlobalMetrics();
      return;
    }

    emailHistoryList.innerHTML = emailHistory
      .map(
        (item) => `
        <article class="history-item">
          <div class="record-top">
            <span class="history-email mono">${escapeHtml(item.email)}</span>
            <button type="button" class="delete-btn" data-delete-history="${escapeHtml(item.id)}" aria-label="Hapus riwayat">Hapus</button>
          </div>
          <div class="history-meta">
            <span class="badge ${item.valid ? 'badge-valid' : 'badge-invalid'}">
              ${item.valid ? 'Valid' : 'Tidak Valid'}
            </span>
            <span>${escapeHtml(item.reason)}</span>
            <span>${formatTime(item.checkedAt)}</span>
          </div>
        </article>
      `
      )
      .join('');

    syncGlobalMetrics();
  }

  emailHistoryList.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-delete-history]');
    if (!btn) return;
    const id = btn.getAttribute('data-delete-history');
    emailHistory = emailHistory.filter((item) => item.id !== id);
    saveStorage(STORAGE_KEYS.emailHistory, emailHistory);
    renderEmailHistory();
  });

  clearHistoryBtn.addEventListener('click', () => {
    emailHistory = [];
    saveStorage(STORAGE_KEYS.emailHistory, emailHistory);
    renderEmailHistory();
  });

  /* Batch Email Validator */
  function runBatchValidation() {
    const raw = batchInput.value.trim();
    if (!raw) {
      batchSummary.hidden = true;
      copyValidBatchBtn.hidden = true;
      batchResults.innerHTML =
        '<div class="empty-state">Masukkan minimal satu alamat email untuk menjalankan validasi massal.</div>';
      return;
    }

    const tokens = raw
      .split(/[\n,;]+/)
      .map((item) => item.trim())
      .filter(Boolean);

    const results = tokens.map((token) => analyzeEmail(token));
    const validItems = results.filter((r) => r.valid);
    const invalidCount = results.length - validItems.length;
    const typoCount = results.filter((r) => Boolean(r.typoFix)).length;

    lastValidBatchEmails = validItems.map((r) => r.value);
    copyValidBatchBtn.hidden = lastValidBatchEmails.length === 0;

    batchSummary.hidden = false;
    batchSummary.innerHTML = `
      <span class="badge mono">Total: ${results.length}</span>
      <span class="badge badge-valid mono">Valid: ${validItems.length}</span>
      <span class="badge badge-invalid mono">Tidak Valid: ${invalidCount}</span>
      ${typoCount > 0 ? `<span class="badge badge-warning mono">Typo Domain: ${typoCount}</span>` : ''}
    `;

    batchResults.innerHTML = results
      .map((r) => {
        const badgeClass = r.valid ? 'badge-valid' : 'badge-invalid';
        const statusText = r.valid ? 'Valid' : 'Tidak Valid';
        const note = r.typoFix ? `Saran: ${r.typoFix}` : r.reason;
        return `
          <div class="batch-row">
            <div>
              <div class="batch-email mono">${escapeHtml(r.value)}</div>
              <div class="batch-note">${escapeHtml(note)}</div>
            </div>
            <span class="badge ${badgeClass}">${statusText}</span>
          </div>
        `;
      })
      .join('');
  }

  runBatchBtn.addEventListener('click', runBatchValidation);

  loadBatchSampleBtn.addEventListener('click', () => {
    batchInput.value = [
      'radhit.akriandra@student.its.ac.id',
      'nadia.wardani@gmial.com, dimas@outlok.com',
      'user..ganda@domain.com',
      'tanpa-domain@',
      'fajar.hidayat@yahoo.com',
    ].join('\n');
    runBatchValidation();
  });

  clearBatchBtn.addEventListener('click', () => {
    batchInput.value = '';
    batchSummary.hidden = true;
    batchSummary.innerHTML = '';
    batchResults.innerHTML = '';
    copyValidBatchBtn.hidden = true;
    lastValidBatchEmails = [];
  });

  copyValidBatchBtn.addEventListener('click', async () => {
    if (lastValidBatchEmails.length === 0) return;
    try {
      await navigator.clipboard.writeText(lastValidBatchEmails.join('\n'));
      const original = copyValidBatchBtn.textContent;
      copyValidBatchBtn.textContent = 'Tersalin!';
      setTimeout(() => {
        copyValidBatchBtn.textContent = original;
      }, 1500);
    } catch {
      // Fallback ignored if clipboard blocked
    }
  });

  /* ========================================================================
     Initial Boot
     ======================================================================== */
  renderStudents();
  renderEmailHistory();
  switchView(resolveRouteFromHash());
})();
