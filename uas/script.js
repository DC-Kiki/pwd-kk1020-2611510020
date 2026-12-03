// Navigasi responsif.
const navToggle = document.getElementById("navToggle");
const navMenu = document.getElementById("navMenu");
const logoutButton = document.getElementById("logoutButton");

navToggle.addEventListener("click", () => {
  const openOne = navMenu.classList.toggle("nav-open");
  const openTwo = logoutButton.classList.toggle("nav-open");

  navToggle.setAttribute("aria-expanded", openOne && openTwo);

  if (openOne && openTwo) {
    navToggle.setAttribute("aria-label", "Tutup navigasi");
  } else {
    navToggle.setAttribute("aria-label", "Buka navigasi");
  }
});

// Validasi formulir Kontak.
// Selector menggunakan atribut/class, bukan ID formulir tertentu,
// sehingga formulir lain dapat ditambahkan dengan ID yang berbeda.
const contactForms = document.querySelectorAll(
  'form[data-validation="contact"]',
);

contactForms.forEach((contactForm) => {
  const formFeedback = contactForm.querySelector("[data-form-feedback]");

  const ambilInput = (nama) => contactForm.elements.namedItem(nama);

  contactForm.addEventListener("submit", (event) => {
    // Mencegah pengiriman otomatis sebelum seluruh validasi selesai.
    event.preventDefault();

    const namaInput = ambilInput("nama");
    const emailInput = ambilInput("email");
    const semesterInput = ambilInput("semester");
    const tanggalInput = ambilInput("tanggal");
    const prodiInput = ambilInput("prodi");
    const pesanInput = ambilInput("pesan");
    const jenisPesan = contactForm.querySelector(
      'input[name="jenis_pesan"]:checked',
    );
    const topikDipilih = contactForm.querySelectorAll(
      'input[name="minat[]"]:checked',
    );

    const nama = namaInput.value.trim();
    const email = emailInput.value.trim();
    const semester = Number(semesterInput.value);
    const tanggal = tanggalInput.value;
    const prodi = prodiInput.value;
    const pesan = pesanInput.value.trim();

    const tampilkanKesalahan = (pesanKesalahan) => {
      if (formFeedback) {
        formFeedback.textContent = pesanKesalahan;
        formFeedback.className = "form-feedback-error";
      }
    };

    if (formFeedback) {
      formFeedback.textContent = "";
      formFeedback.className = "form-feedback";
    }

    if (nama.length < 3 || nama.length > 50) {
      tampilkanKesalahan("Nama lengkap harus diisi 3 sampai 50 karakter.");
      return;
    }

    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailPattern.test(email)) {
      tampilkanKesalahan("Masukkan alamat email yang valid.");
      return;
    }

    if (
      semesterInput.value.trim() === "" ||
      !Number.isInteger(semester) ||
      semester < 1 ||
      semester > 14
    ) {
      tampilkanKesalahan("Semester harus diisi dengan angka 1 sampai 14.");
      return;
    }

    if (tanggal === "") {
      tampilkanKesalahan("Tanggal kunjungan harus diisi.");
      return;
    }

    if (!jenisPesan) {
      tampilkanKesalahan("Pilih jenis pesan.");
      return;
    }

    if (topikDipilih.length === 0) {
      tampilkanKesalahan("Pilih minimal satu topik yang diminati.");
      return;
    }

    if (prodi === "") {
      tampilkanKesalahan("Pilih program studi.");
      return;
    }

    if (pesan.length === 0 || pesan.length > 300) {
      tampilkanKesalahan("Pesan harus diisi dan maksimal 300 karakter.");
      return;
    }

    // Mengirim formulir setelah seluruh validasi JavaScript berhasil.
    // HTMLFormElement.submit() tidak memicu event submit kembali.
    contactForm.submit();
  });

  contactForm.addEventListener("reset", () => {
    if (formFeedback) {
      formFeedback.textContent = "";
      formFeedback.className = "form-feedback";
    }
  });

  contactForm.addEventListener("input", () => {
    if (formFeedback) {
      formFeedback.textContent = "";
      formFeedback.className = "form-feedback";
    }
  });
});

// LOGIKA JS FORM SEMINAR
const seminarForms = document.querySelectorAll(
  'form[data-validation="seminar"]',
);

seminarForms.forEach((seminarForm) => {
  const formFeedback = seminarForm.querySelector("[data-form-feedback]");

  const ambilInput = (mahasiswa) => seminarForm.elements.namedItem(mahasiswa);

  seminarForm.addEventListener("submit", (event) => {
    // Mencegah pengiriman otomatis sebelum seluruh validasi selesai.
    event.preventDefault();

    const mahasiswaInput = ambilInput("mahasiswa");
    const nimInput = ambilInput("nim");
    const studiInput = ambilInput("studi");
    const pilihanInput = ambilInput("pilihan");
    const alasanInput = ambilInput("alasan");

    const mahasiswa = mahasiswaInput.value.trim();
    const nim = Number(nimInput.value);
    const studi = studiInput.value;
    const pilihan = pilihanInput.value;
    const alasan = alasanInput.value.trim();

    const tampilkanKesalahan = (pesanKesalahan) => {
      if (formFeedback) {
        formFeedback.textContent = pesanKesalahan;
        formFeedback.className = "form-feedback-error";
      }
    };

    if (formFeedback) {
      formFeedback.textContent = "";
      formFeedback.className = "form-feedback";
    }

    if (mahasiswa.length < 3 || mahasiswa.length > 50) {
      tampilkanKesalahan("Nama lengkap harus diisi 3 sampai 50 karakter.");
      return;
    }

    if (nimInput.value.trim() === "" || !Number.isInteger(nim)) {
      tampilkanKesalahan("NIM wajib diisi.");
      return;
    }

    if (studi === "") {
      tampilkanKesalahan("Program Studi wajib dipilih.");
      return;
    }

    if (pilihan === "") {
      tampilkanKesalahan("Seminar wajib dipilih.");
      return;
    }

    if (alasan.length === 0 || alasan.length > 300) {
      tampilkanKesalahan(
        "Alasan mengikuti Seminar harus diisi dan maksimal 300 karakter.",
      );
      return;
    }

    // Mengirim formulir setelah seluruh validasi JavaScript berhasil.
    // HTMLFormElement.submit() tidak memicu event submit kembali.
    seminarForm.submit();
  });

  seminarForm.addEventListener("reset", () => {
    if (formFeedback) {
      formFeedback.textContent = "";
      formFeedback.className = "form-feedback";
    }
  });

  seminarForm.addEventListener("input", () => {
    if (formFeedback) {
      formFeedback.textContent = "";
      formFeedback.className = "form-feedback";
    }
  });
});

// Dialog konfirmasi hapus (menggantikan confirm() bawaan peramban).
(function () {
  const dialog = document.getElementById("dialogHapus");
  if (!dialog || typeof dialog.showModal !== "function") return;

  const namaHapus = document.getElementById("namaHapus");
  const tombolBatal = document.getElementById("batalHapus");
  const tombolYakin = document.getElementById("yakinHapus");
  let formTerpilih = null;

  document.querySelectorAll(".form-hapus").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      event.preventDefault(); // tahan dulu, minta konfirmasi
      formTerpilih = form;
      namaHapus.textContent = form.dataset.nama || "ini";
      dialog.showModal();
      tombolBatal.focus();
    });
  });

  tombolBatal.addEventListener("click", function () {
    dialog.close();
    formTerpilih = null;
  });

  tombolYakin.addEventListener("click", function () {
    if (formTerpilih) formTerpilih.submit();
  });

  // Klik area gelap di luar kotak = batal.
  dialog.addEventListener("click", function (event) {
    if (event.target === dialog) dialog.close();
  });
})();
