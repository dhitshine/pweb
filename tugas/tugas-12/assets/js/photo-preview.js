/**
 * Preview & Validasi Client-Side Pas Foto 3x4
 * Portal PPDB Online SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

(() => {
  'use strict';

  const MAX_BYTES = 2 * 1024 * 1024; // 2 MB
  const ALLOWED_TYPES = new Set(['image/jpeg', 'image/png']);

  const input = document.getElementById('pas_foto');
  const previewBox = document.getElementById('pasFotoPreviewBox');
  const previewImg = document.getElementById('pasFotoPreviewImg');
  const placeholder = document.getElementById('pasFotoPlaceholder');
  const metaText = document.getElementById('pasFotoMeta');
  const clientError = document.getElementById('pasFotoClientError');
  const hapusCheckbox = document.getElementById('hapus_foto');

  if (!input || !previewBox || !previewImg) {
    return;
  }

  const initialSrc = previewBox.getAttribute('data-initial-src') || '';

  function formatBytes(bytes) {
    if (bytes < 1024) {
      return `${bytes} B`;
    }
    if (bytes < 1024 * 1024) {
      return `${(bytes / 1024).toFixed(1)} KB`;
    }
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
  }

  function showImage(src) {
    previewImg.src = src;
    previewImg.classList.remove('d-none');
    if (placeholder) {
      placeholder.classList.add('d-none');
    }
    previewBox.classList.add('has-photo');
    previewBox.classList.remove('is-dimmed');
  }

  function showPlaceholder() {
    previewImg.removeAttribute('src');
    previewImg.classList.add('d-none');
    if (placeholder) {
      placeholder.classList.remove('d-none');
    }
    previewBox.classList.remove('has-photo', 'is-dimmed');
  }

  function restoreInitialState() {
    if (initialSrc) {
      showImage(initialSrc);
      if (hapusCheckbox && hapusCheckbox.checked) {
        previewBox.classList.add('is-dimmed');
      }
    } else {
      showPlaceholder();
    }
  }

  function setError(message) {
    input.setCustomValidity(message);
    if (message) {
      input.classList.add('is-invalid');
      if (clientError) {
        clientError.textContent = message;
        clientError.classList.remove('d-none');
      }
    } else {
      input.classList.remove('is-invalid');
      if (clientError) {
        clientError.textContent = '';
        clientError.classList.add('d-none');
      }
    }
  }

  input.addEventListener('change', () => {
    const file = input.files && input.files[0] ? input.files[0] : null;

    if (!file) {
      setError('');
      if (metaText) {
        metaText.textContent = initialSrc
          ? 'Menggunakan pas foto yang tersimpan saat ini.'
          : 'Belum ada berkas dipilih.';
      }
      restoreInitialState();
      return;
    }

    if (!ALLOWED_TYPES.has(file.type)) {
      input.value = '';
      setError('Format berkas tidak valid. Pilih gambar berformat JPG/JPEG atau PNG.');
      if (metaText) {
        metaText.textContent = `Berkas ditolak: ${file.name}`;
      }
      restoreInitialState();
      return;
    }

    if (file.size <= 0 || file.size > MAX_BYTES) {
      input.value = '';
      setError(`Ukuran berkas (${formatBytes(file.size)}) melebihi batas maksimal 2 MB.`);
      if (metaText) {
        metaText.textContent = `Berkas ditolak: ${file.name} (${formatBytes(file.size)})`;
      }
      restoreInitialState();
      return;
    }

    setError('');
    if (hapusCheckbox && hapusCheckbox.checked) {
      hapusCheckbox.checked = false;
    }

    if (metaText) {
      metaText.textContent = `${file.name} (${formatBytes(file.size)})`;
    }

    const reader = new FileReader();
    reader.onload = (event) => {
      if (event.target && typeof event.target.result === 'string') {
        showImage(event.target.result);
      }
    };
    reader.readAsDataURL(file);
  });

  if (hapusCheckbox) {
    hapusCheckbox.addEventListener('change', () => {
      if (hapusCheckbox.checked) {
        input.value = '';
        setError('');
        restoreInitialState();
        previewBox.classList.add('is-dimmed');
        if (metaText) {
          metaText.textContent = 'Pas foto saat ini akan dihapus saat perubahan disimpan.';
        }
      } else {
        previewBox.classList.remove('is-dimmed');
        if (metaText) {
          metaText.textContent = 'Menggunakan pas foto yang tersimpan saat ini.';
        }
      }
    });
  }
})();
