/**
 * KomputaLab — Client-Side Authentication & Form Validation
 * Handles password toggles, password strength evaluation, login/register
 * validation, and modal interactions for Bootstrap 5.3.
 * Author: Radhit Akriandra (NRP 5025251084)
 */

(function () {
  "use strict";

  const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  const USERNAME_PATTERN = /^[a-zA-Z0-9._-]{4,24}$/;

  /**
   * Toggle visibility of password inputs wired with [data-toggle-password].
   */
  function initPasswordToggles() {
    const toggleButtons = document.querySelectorAll("[data-toggle-password]");
    toggleButtons.forEach((button) => {
      button.addEventListener("click", () => {
        const targetSelector = button.getAttribute("data-toggle-password");
        const input = document.querySelector(targetSelector);
        if (!input) return;

        const isHidden = input.type === "password";
        input.type = isHidden ? "text" : "password";

        const icon = button.querySelector("i");
        if (icon) {
          icon.classList.toggle("bi-eye", !isHidden);
          icon.classList.toggle("bi-eye-slash", isHidden);
        }

        button.setAttribute("aria-pressed", String(isHidden));
        button.setAttribute(
          "aria-label",
          isHidden ? "Sembunyikan kata sandi" : "Tampilkan kata sandi"
        );
      });
    });
  }

  /**
   * Set Bootstrap validation state on a form control.
   */
  function setFieldValidity(input, isValid, customMessage) {
    if (!input) return;
    input.classList.toggle("is-valid", isValid);
    input.classList.toggle("is-invalid", !isValid);

    if (!isValid && customMessage) {
      const container = input.closest(".mb-3, .form-check") || input.parentElement;
      const feedback = container ? container.querySelector(".invalid-feedback") : null;
      if (feedback) {
        feedback.textContent = customMessage;
      }
    }
  }

  /**
   * Render a Bootstrap alert inside a designated feedback container.
   */
  function renderAlert(container, variant, htmlMessage) {
    if (!container) return;
    container.innerHTML = `
      <div class="alert alert-${variant} alert-dismissible fade show d-flex align-items-start gap-2 mb-3" role="alert">
        <i class="bi ${variant === "success" ? "bi-check-circle-fill" : "bi-exclamation-triangle-fill"} mt-1"></i>
        <div class="flex-grow-1 small">${htmlMessage}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    `;
  }

  /**
   * Evaluate password strength (0..4) and return detailed criteria flags.
   */
  function evaluatePassword(password) {
    const checks = {
      length: password.length >= 8,
      mixedCase: /[a-z]/.test(password) && /[A-Z]/.test(password),
      digit: /\d/.test(password),
      symbol: /[^A-Za-z0-9]/.test(password),
    };

    const score = Object.values(checks).filter(Boolean).length;
    return { score, checks };
  }

  /**
   * Initialize Login Form & Forgot Password Modal on login.html.
   */
  function initLoginPage() {
    const loginForm = document.getElementById("loginForm");
    if (loginForm) {
      const emailInput = document.getElementById("loginEmail");
      const passwordInput = document.getElementById("loginPassword");
      const rememberCheck = document.getElementById("rememberMe");
      const alertBox = document.getElementById("loginAlert");

      emailInput.addEventListener("input", () => {
        if (emailInput.classList.contains("is-invalid") || emailInput.classList.contains("is-valid")) {
          const valid = EMAIL_PATTERN.test(emailInput.value.trim());
          setFieldValidity(emailInput, valid, "Masukkan alamat email yang valid (contoh: nama@its.ac.id).");
        }
      });

      passwordInput.addEventListener("input", () => {
        if (passwordInput.classList.contains("is-invalid") || passwordInput.classList.contains("is-valid")) {
          const valid = passwordInput.value.length >= 6;
          setFieldValidity(passwordInput, valid, "Kata sandi minimal terdiri dari 6 karakter.");
        }
      });

      loginForm.addEventListener("submit", (event) => {
        event.preventDefault();

        const email = emailInput.value.trim();
        const password = passwordInput.value;

        const isEmailValid = EMAIL_PATTERN.test(email);
        const isPasswordValid = password.length >= 6;

        setFieldValidity(
          emailInput,
          isEmailValid,
          "Masukkan alamat email yang valid (contoh: nama@its.ac.id)."
        );
        setFieldValidity(
          passwordInput,
          isPasswordValid,
          "Kata sandi minimal terdiri dari 6 karakter."
        );

        if (!isEmailValid || !isPasswordValid) {
          renderAlert(
            alertBox,
            "danger",
            "<strong>Validasi gagal.</strong> Periksa kembali email dan kata sandi Anda sebelum melanjutkan."
          );
          return;
        }

        const sessionNote = rememberCheck && rememberCheck.checked
          ? "Sesi perangkat ini akan diingat selama 30 hari."
          : "Sesi aktif untuk kunjungan peramban saat ini.";

        renderAlert(
          alertBox,
          "success",
          `<strong>Berhasil masuk!</strong> Selamat datang kembali, <span class="font-mono-meta">${escapeHtml(email)}</span>. ${sessionNote}
           <div class="mt-2"><a href="index.html" class="alert-link fw-semibold">Lanjut ke Beranda Portal &rarr;</a></div>`
        );
      });
    }

    // Forgot Password Modal Form
    const forgotForm = document.getElementById("forgotPasswordForm");
    if (forgotForm) {
      const resetEmailInput = document.getElementById("resetEmail");
      const modalAlert = document.getElementById("forgotPasswordAlert");

      forgotForm.addEventListener("submit", (event) => {
        event.preventDefault();
        const email = resetEmailInput.value.trim();
        const isValid = EMAIL_PATTERN.test(email);

        setFieldValidity(
          resetEmailInput,
          isValid,
          "Masukkan alamat email terdaftar yang valid."
        );

        if (!isValid) return;

        renderAlert(
          modalAlert,
          "success",
          `Tautan pengaturan ulang kata sandi telah dikirim ke <strong>${escapeHtml(email)}</strong>. Silakan periksa kotak masuk Anda.`
        );
        forgotForm.reset();
        resetEmailInput.classList.remove("is-valid", "is-invalid");
      });
    }
  }

  /**
   * Initialize Register Form, Password Strength Meter & Terms Modal on register.html.
   */
  function initRegisterPage() {
    const registerForm = document.getElementById("registerForm");
    if (!registerForm) return;

    const fullNameInput = document.getElementById("regFullName");
    const usernameInput = document.getElementById("regUsername");
    const emailInput = document.getElementById("regEmail");
    const passwordInput = document.getElementById("regPassword");
    const confirmInput = document.getElementById("regConfirmPassword");
    const termsCheck = document.getElementById("regTerms");
    const alertBox = document.getElementById("registerAlert");

    const strengthBar = document.getElementById("passwordStrengthBar");
    const strengthLabel = document.getElementById("passwordStrengthLabel");
    const reqLength = document.getElementById("reqLength");
    const reqCase = document.getElementById("reqCase");
    const reqNumberSymbol = document.getElementById("reqNumberSymbol");

    function updateRequirementBadge(element, isMet) {
      if (!element) return;
      element.classList.toggle("is-met", isMet);
      const icon = element.querySelector("i");
      if (icon) {
        icon.classList.toggle("bi-check-circle-fill", isMet);
        icon.classList.toggle("bi-circle", !isMet);
      }
    }

    function updateStrengthUI(password) {
      const { score, checks } = evaluatePassword(password);

      updateRequirementBadge(reqLength, checks.length);
      updateRequirementBadge(reqCase, checks.mixedCase);
      updateRequirementBadge(reqNumberSymbol, checks.digit || checks.symbol);

      if (!strengthBar || !strengthLabel) return;

      strengthBar.className = "kl-strength-bar";

      if (!password) {
        strengthBar.style.width = "0%";
        strengthLabel.textContent = "Belum diisi";
        return;
      }

      const levels = [
        { width: "25%", cls: "strength-weak", label: "Sangat Lemah" },
        { width: "45%", cls: "strength-weak", label: "Lemah" },
        { width: "68%", cls: "strength-fair", label: "Cukup Kuat" },
        { width: "86%", cls: "strength-good", label: "Baik" },
        { width: "100%", cls: "strength-strong", label: "Sangat Kuat" },
      ];

      const level = levels[score];
      strengthBar.style.width = level.width;
      strengthBar.classList.add(level.cls);
      strengthLabel.textContent = level.label;
    }

    function validateConfirmPassword() {
      const password = passwordInput.value;
      const confirm = confirmInput.value;
      const valid = confirm.length > 0 && confirm === password;
      setFieldValidity(
        confirmInput,
        valid,
        "Konfirmasi kata sandi harus sama persis dengan kata sandi di atas."
      );
      return valid;
    }

    passwordInput.addEventListener("input", () => {
      updateStrengthUI(passwordInput.value);
      if (confirmInput.value.length > 0) {
        validateConfirmPassword();
      }
      if (passwordInput.classList.contains("is-invalid") || passwordInput.classList.contains("is-valid")) {
        const { score, checks } = evaluatePassword(passwordInput.value);
        setFieldValidity(
          passwordInput,
          checks.length && score >= 2,
          "Kata sandi minimal 8 karakter dengan kombinasi huruf besar/kecil atau angka."
        );
      }
    });

    confirmInput.addEventListener("input", () => {
      if (confirmInput.value.length > 0 || confirmInput.classList.contains("is-invalid")) {
        validateConfirmPassword();
      }
    });

    const acceptTermsBtn = document.getElementById("acceptTermsBtn");
    if (acceptTermsBtn && termsCheck) {
      acceptTermsBtn.addEventListener("click", () => {
        termsCheck.checked = true;
        termsCheck.classList.remove("is-invalid");
        termsCheck.classList.add("is-valid");
      });
    }

    registerForm.addEventListener("submit", (event) => {
      event.preventDefault();

      const fullName = fullNameInput.value.trim();
      const username = usernameInput.value.trim();
      const email = emailInput.value.trim();
      const password = passwordInput.value;
      const { score, checks } = evaluatePassword(password);

      const isNameValid = fullName.length >= 3;
      const isUsernameValid = USERNAME_PATTERN.test(username);
      const isEmailValid = EMAIL_PATTERN.test(email);
      const isPasswordValid = checks.length && score >= 2;
      const isConfirmValid = validateConfirmPassword();
      const isTermsValid = termsCheck.checked;

      setFieldValidity(fullNameInput, isNameValid, "Nama lengkap minimal 3 karakter.");
      setFieldValidity(
        usernameInput,
        isUsernameValid,
        "Gunakan 4–24 karakter (huruf, angka, titik, atau garis bawah, misal NRP 5025251084)."
      );
      setFieldValidity(emailInput, isEmailValid, "Masukkan alamat email yang valid.");
      setFieldValidity(
        passwordInput,
        isPasswordValid,
        "Kata sandi minimal 8 karakter dan kombinasikan huruf besar/kecil atau angka."
      );
      setFieldValidity(
        termsCheck,
        isTermsValid,
        "Anda harus menyetujui Syarat & Ketentuan terlebih dahulu."
      );

      if (
        !isNameValid ||
        !isUsernameValid ||
        !isEmailValid ||
        !isPasswordValid ||
        !isConfirmValid ||
        !isTermsValid
      ) {
        renderAlert(
          alertBox,
          "danger",
          "<strong>Pendaftaran belum dapat diproses.</strong> Lengkapi dan perbaiki kolom yang ditandai merah."
        );
        return;
      }

      renderAlert(
        alertBox,
        "success",
        `<strong>Akun berhasil didaftarkan!</strong> Halo <strong>${escapeHtml(fullName)}</strong> (<span class="font-mono-meta">${escapeHtml(username)}</span>). Akun KomputaLab Anda siap digunakan.
         <div class="mt-2"><a href="login.html" class="alert-link fw-semibold">Lanjut ke Halaman Masuk &rarr;</a></div>`
      );
    });
  }

  /**
   * Escape HTML special characters before injecting user values into alert markup.
   */
  function escapeHtml(text) {
    const map = {
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      '"': "&quot;",
      "'": "&#039;",
    };
    return String(text).replace(/[&<>"']/g, (char) => map[char]);
  }

  document.addEventListener("DOMContentLoaded", () => {
    initPasswordToggles();
    initLoginPage();
    initRegisterPage();
  });
})();
