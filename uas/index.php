<?php
session_start();

require_once("fungsi.php");
require_once("koneksi.php"); // Koneksi MySQLi yang dapat digunakan kembali (dibutuhkan oleh Form Seminar).

// P7: Form Kontak tetap berbasis session (sesuai materi P7), tidak disimpan ke basis data.
// Penanda form_type membedakan formulir ini dari Form Seminar di bawah.
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["form_type"] ?? "") === "kontak") {
	$nama = trim((string) ($_POST["nama"] ?? ""));
	$email = trim((string) ($_POST["email"] ?? ""));
	$semesterForm = trim((string) ($_POST["semester"] ?? ""));
	$tanggal = trim((string) ($_POST["tanggal"] ?? ""));
	$jenisPesan = trim((string) ($_POST["jenis_pesan"] ?? ""));
	$minat = $_POST["minat"] ?? [];
	$prodi = trim((string) ($_POST["prodi"] ?? ""));
	$pesan = trim((string) ($_POST["pesan"] ?? ""));

	// Checkbox dapat mengirimkan lebih dari satu nilai.
	if (!is_array($minat)) {
		$minat = [];
	}

	// Menyimpan setiap nilai formulir ke dalam session secara terpisah.
	$_SESSION["nama"] = $nama;
	$_SESSION["email"] = $email;
	$_SESSION["semester"] = $semesterForm;
	$_SESSION["tanggal"] = $tanggal;
	$_SESSION["jenis_pesan"] = $jenisPesan;
	$_SESSION["minat"] = $minat;
	$_SESSION["prodi"] = $prodi;
	$_SESSION["pesan"] = $pesan;

	// PRG: mencegah pengiriman POST berulang ketika halaman dimuat ulang.
	header("Location: index.php#contact");
	exit;
}

// Proses HAPUS (DELETE) data Seminar memakai POST + prepared statement.
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["aksi"] ?? "") === "hapus_seminar") {
	$idHapusSeminar = (int) ($_POST["id"] ?? 0);

	if ($idHapusSeminar <= 0) {
		$_SESSION["flash_type_seminar"] = "error";
		$_SESSION["flash_message_seminar"] = "ID data tidak valid.";
	} else {
		$stmtHapusSeminar = mysqli_prepare($koneksi, "DELETE FROM tb_kontak_uas_2611510020 WHERE id = ?");

		if ($stmtHapusSeminar === false) {
			error_log("Prepare DELETE seminar gagal: " . mysqli_error($koneksi));
			$_SESSION["flash_type_seminar"] = "error";
			$_SESSION["flash_message_seminar"] = "Terjadi kesalahan pada sistem. Data gagal dihapus.";
		} else {
			mysqli_stmt_bind_param($stmtHapusSeminar, "i", $idHapusSeminar);

			if (mysqli_stmt_execute($stmtHapusSeminar) && mysqli_stmt_affected_rows($stmtHapusSeminar) > 0) {
				$_SESSION["flash_type_seminar"] = "success";
				$_SESSION["flash_message_seminar"] = "Data pendaftaran seminar berhasil dihapus.";
			} else {
				error_log("Eksekusi DELETE seminar gagal: " . mysqli_stmt_error($stmtHapusSeminar));
				$_SESSION["flash_type_seminar"] = "error";
				$_SESSION["flash_message_seminar"] = "Data gagal dihapus atau sudah tidak ada.";
			}
			mysqli_stmt_close($stmtHapusSeminar);
		}
	}

	// PRG
	header("Location: index.php#seminar");
	exit;
}

// P11-P12: Form Seminar disimpan ke basis data (bukan session), lewat prepared statement.
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["form_type"] ?? "") === "seminar") {
	$mahasiswa = trim((string) ($_POST["mahasiswa"] ?? ""));
	$nim = trim((string) ($_POST["nim"] ?? ""));
	$studi = trim((string) ($_POST["studi"] ?? ""));
	$pilihan = trim((string) ($_POST["pilihan"] ?? ""));
	$alasan = trim((string) ($_POST["alasan"] ?? ""));

	// Validasi sisi peladen (jangan hanya mengandalkan validasi JavaScript).
	$galatSeminar = [];
	$studiValid = ["SI", "TI"];
	$pilihanValid = ["AI", "WD", "CS", "DA"];

	if (mb_strlen($mahasiswa) < 3 || mb_strlen($mahasiswa) > 50) {
		$galatSeminar[] = "Nama peserta harus 3-50 karakter.";
	}
	if (!ctype_digit($nim) || mb_strlen($nim) < 5 || mb_strlen($nim) > 20) {
		$galatSeminar[] = "NIM harus berupa angka yang valid.";
	}
	if (!in_array($studi, $studiValid, true)) {
		$galatSeminar[] = "Program studi wajib dipilih.";
	}
	if (!in_array($pilihan, $pilihanValid, true)) {
		$galatSeminar[] = "Pilihan seminar wajib dipilih.";
	}
	if ($alasan === "" || mb_strlen($alasan) > 300) {
		$galatSeminar[] = "Alasan wajib diisi (maksimal 300 karakter).";
	}

	// Jika ada id tersembunyi dari form, berarti mode UBAH. Jika tidak, mode TAMBAH.
	$idUbahSeminar = (int) ($_POST["id"] ?? 0);
	$tujuanSeminar = "index.php#seminar";

	if (count($galatSeminar) > 0) {
		// Flash message: validasi gagal.
		$_SESSION["flash_type_seminar"] = "error";
		$_SESSION["flash_message_seminar"] = implode(" ", $galatSeminar);

		// Saat mengubah, kembalikan pengguna ke form ubah.
		if ($idUbahSeminar > 0) {
			$tujuanSeminar = "index.php?edit_seminar=" . $idUbahSeminar . "#seminar";
		}
	} elseif ($idUbahSeminar > 0) {
		// UPDATE
		$sqlUbahSeminar = "UPDATE tb_kontak_uas_2611510020
			SET mahasiswa = ?, nim = ?, studi = ?, pilihan = ?, alasan = ?
			WHERE id = ?";
		$stmtSeminar = mysqli_prepare($koneksi, $sqlUbahSeminar);

		if ($stmtSeminar === false) {
			error_log("Prepare UPDATE seminar gagal: " . mysqli_error($koneksi));
			$_SESSION["flash_type_seminar"] = "error";
			$_SESSION["flash_message_seminar"] = "Terjadi kesalahan pada sistem. Data gagal diubah.";
			$tujuanSeminar = "index.php?edit_seminar=" . $idUbahSeminar . "#seminar";
		} else {
			mysqli_stmt_bind_param(
				$stmtSeminar,
				"sssssi",
				$mahasiswa,
				$nim,
				$studi,
				$pilihan,
				$alasan,
				$idUbahSeminar
			);

			if (mysqli_stmt_execute($stmtSeminar)) {
				$_SESSION["flash_type_seminar"] = "success";
				$_SESSION["flash_message_seminar"] = "Data pendaftaran seminar berhasil diubah.";
			} else {
				error_log("Eksekusi UPDATE seminar gagal: " . mysqli_stmt_error($stmtSeminar));
				$_SESSION["flash_type_seminar"] = "error";
				$_SESSION["flash_message_seminar"] = "Data gagal diubah.";
				$tujuanSeminar = "index.php?edit_seminar=" . $idUbahSeminar . "#seminar";
			}
			mysqli_stmt_close($stmtSeminar);
		}
	} else {
		// INSERT
		$sqlInsertSeminar = "INSERT INTO tb_kontak_uas_2611510020
			(mahasiswa, nim, studi, pilihan, alasan)
			VALUES (?, ?, ?, ?, ?)";
		$stmtSeminar = mysqli_prepare($koneksi, $sqlInsertSeminar);

		if ($stmtSeminar === false) {
			error_log("Prepare INSERT seminar gagal: " . mysqli_error($koneksi));
			$_SESSION["flash_type_seminar"] = "error";
			$_SESSION["flash_message_seminar"] = "Terjadi kesalahan pada sistem. Data gagal disimpan.";
		} else {
			mysqli_stmt_bind_param(
				$stmtSeminar,
				"sssss",
				$mahasiswa,
				$nim,
				$studi,
				$pilihan,
				$alasan
			);

			if (mysqli_stmt_execute($stmtSeminar)) {
				$_SESSION["flash_type_seminar"] = "success";
				$_SESSION["flash_message_seminar"] = "Pendaftaran seminar berhasil disimpan.";
			} else {
				error_log("Eksekusi INSERT seminar gagal: " . mysqli_stmt_error($stmtSeminar));
				$_SESSION["flash_type_seminar"] = "error";
				$_SESSION["flash_message_seminar"] = "Data gagal disimpan ke basis data.";
			}
			mysqli_stmt_close($stmtSeminar);
		}
	}

	// PRG: mengarahkan kembali ke halaman sebelum menghasilkan keluaran HTML.
	header("Location: " . $tujuanSeminar);
	exit;
}

// Mengamankan data sebelum ditampilkan kembali ke halaman HTML.
// P6: PHP dasar dan pemrograman sisi peladen
// Bagian 1: Variabel dan konstanta
$nim = "2611510020";
$namaMahasiswa = "Rizqi Glory Perkasa";
$programStudi = "TI";
$tahunAkademik = "2026/2027";
$semester = 1;
$ipk = 3.87;
$statusAktif = true;
$catatanTambahan = null;

const NAMA_MATA_KULIAH = "Pemrograman Web Dasar";
const PROFIL_GITHUB = "dc-kiki";

// Bagian 2: Operator
$batasSemester = 8;
$sisaSemester = $batasSemester - $semester;
$semesterValid = $semester >= 1 && $semester <= $batasSemester;
$statusSemester = ($semesterValid && $statusAktif) ? "Sesuai rentang" : "Perlu diperiksa";

// Bagian 3: Percabangan if-elseif-else
if ($semester < 3) {
	$keteranganSemester = "Semester awal";
} elseif ($semester <= 6) {
	$keteranganSemester = "Semester menengah";
} else {
	$keteranganSemester = "Semester akhir";
}

$namaProdi = ($programStudi == "SI") ? "Sistem Informasi" : (($programStudi == "TI") ? "Teknik Informatika" : "Lainnya");

// Bagian 4: Percabangan switch-case-default
switch ($programStudi) {
	case "SI":
		$fokusProgramStudi = "Sistem informasi dan proses bisnis";
		break;
	case "TI":
		$fokusProgramStudi = "Komputasi dan pengembangan perangkat lunak";
		break;
	default:
		$fokusProgramStudi = "Belum ditentukan";
}

// P11: Operasi READ — mengambil data pendaftaran seminar dari basis data.
$daftarSeminar = [];
$galatReadSeminar = "";

$sqlSeminar = "SELECT id, mahasiswa, nim, studi, pilihan, alasan FROM tb_kontak_uas_2611510020 ORDER BY id DESC";
$hasilSeminar = mysqli_query($koneksi, $sqlSeminar);

if ($hasilSeminar === false) {
	error_log("Kueri SELECT seminar gagal: " . mysqli_error($koneksi));
	$galatReadSeminar = "Data seminar gagal dibaca dari basis data.";
} else {
	while ($baris = mysqli_fetch_assoc($hasilSeminar)) {
		$daftarSeminar[] = $baris;
	}
	mysqli_free_result($hasilSeminar);
}

// Mode UBAH: ambil satu baris berdasarkan ?edit_seminar=ID untuk mengisi ulang form.
$olddataSeminar = [
	"id"        => "",
	"mahasiswa" => "",
	"nim"       => "",
	"studi"     => "",
	"pilihan"   => "",
	"alasan"    => "",
];
$modeEditSeminar = false;

if (isset($_GET["edit_seminar"])) {
	$idEditSeminar = (int) $_GET["edit_seminar"];

	if ($idEditSeminar > 0) {
		$stmtEditSeminar = mysqli_prepare(
			$koneksi,
			"SELECT id, mahasiswa, nim, studi, pilihan, alasan
			 FROM tb_kontak_uas_2611510020 WHERE id = ?"
		);

		if ($stmtEditSeminar !== false) {
			mysqli_stmt_bind_param($stmtEditSeminar, "i", $idEditSeminar);
			mysqli_stmt_execute($stmtEditSeminar);
			$hasilEditSeminar = mysqli_stmt_get_result($stmtEditSeminar);
			$barisEditSeminar = $hasilEditSeminar ? mysqli_fetch_assoc($hasilEditSeminar) : null;
			mysqli_stmt_close($stmtEditSeminar);

			if ($barisEditSeminar) {
				$olddataSeminar = $barisEditSeminar;
				$modeEditSeminar = true;
			} else {
				$_SESSION["flash_type_seminar"] = "error";
				$_SESSION["flash_message_seminar"] = "Data yang akan diubah tidak ditemukan.";
			}
		}
	}
}
?>
<!doctype html>
<html lang="id">

<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<title>Profil Mahasiswa</title>
	<link rel="stylesheet" href="style.css" />
</head>

<body>
	<header>
		<div class="header-top">
			<h1>Profil Mahasiswa</h1>

			<button
				class="nav-toggle"
				id="navToggle"
				type="button"
				aria-label="Buka navigasi"
				aria-controls="navMenu"
				aria-expanded="false">
				&#9776;
			</button>
		</div>

		<nav>
			<ul id="navMenu">
				<li><a href="#home">Beranda</a></li>
				<li><a href="#about">Tentang</a></li>
				<li><a href="#contact">Kontak</a></li>
				<li><a href="#seminar">Pendaftaran Seminar</a></li>
			</ul>
		</nav>

		<nav id="logoutButton">
			<ul>
				<li><a href="logout.php">Hapus Sesi</a></li>
			</ul>
		</nav>
	</header>

	<main>
		<section id="home">
			<h2>Selamat Datang</h2>
			<p>Halo, saya <strong><?php echo $namaMahasiswa; ?></strong>. Saya sedang mempelajari matakuliah <strong><?php print NAMA_MATA_KULIAH; ?></strong> pada tahun akademik <?php echo $tahunAkademik; ?>.</p>

			<img src="img/foto-profil.jpg" alt="Foto profil Nama Mahasiswa" />
		</section>

		<section id="about">
			<h2>Tentang Saya</h2>

			<article>
				<h3>Profil Singkat</h3>
				<p>Program Studi: <?php echo $namaProdi . " (" . $programStudi . ")"; ?></p>
				<p>Fokus program studi: <?php echo $fokusProgramStudi; ?></p>
				<p>Status mahasiswa: <?php echo $statusAktif ? "Aktif" : "Tidak aktif"; ?></p>
				<p>Semester: <?php echo $semester . " (" . $keteranganSemester . ")"; ?></p>
				<p>Sisa semester hingga batas: <?php echo $sisaSemester; ?></p>
				<p>Pemeriksaan rentang semester: <?php echo $statusSemester; ?></p>
				<p>IPK: <?php echo number_format($ipk, 2, ',', '.'); ?></p>
				<p>Catatan tambahan: <?php echo $catatanTambahan === null ? "Belum ada" : $catatanTambahan; ?></p>

				<h3>Target Belajar (Perulangan for)</h3>
				<ol>
					<?php
					// Perulangan for tanpa array; materi larik dibahas pada P9.
					for ($i = 1; $i <= 5; $i++) {
						echo "<li>Target belajar ke-" . $i . ": ";
						switch ($i) {
							case 1:
								echo "Memahami sintaks dasar PHP.";
								break;
							case 2:
								echo "Menggunakan variabel dan konstanta.";
								break;
							case 3:
								echo "Menerapkan operator dan percabangan.";
								break;
							case 4:
								echo "Menggunakan perulangan for dan while.";
								break;
							default:
								echo "Belum dipetakan";
								break;
						}
						echo "</li>";
					}
					?>
				</ol>

				<h3>Semester (Perulangan while):</h3>
				<ol>
					<?php
					$nomorSemester = 1;
					while ($nomorSemester <= 3) {
						echo "<li>Semester " . $nomorSemester . "</li>";
						$nomorSemester++; // operator penugasan
					}
					?>
				</ol>
			</article>
		</section>

		<section id="contact">
			<h2>Kontak</h2>

			<p>
				Kunjungi
				<a target="_blank" href="https://github.com/<?= PROFIL_GITHUB ?>">profil GitHub saya</a>.
			</p>

			<form id="contactForm" class="js-contact-form" data-validation="contact" action="index.php" method="post" novalidate>
				<input type="hidden" name="form_type" value="kontak" />
				<div class="form-group">
					<label for="nama">Nama Lengkap</label><br />

					<input
						class="input-form"
						type="text"
						id="nama"
						name="nama"
						placeholder="Masukkan nama lengkap"
						minlength="3"
						maxlength="50"
						required />
				</div>

				<div class="form-group">
					<label for="email">Email</label><br />

					<input class="input-form" type="email" id="email" name="email" placeholder="nama@email.com" required />
				</div>

				<div class="form-group">
					<label for="semester">Semester</label><br />

					<input class="input-form" type="number" id="semester" name="semester" min="1" max="14" required />
				</div>

				<div class="form-group">
					<label for="tanggal">Tanggal Kunjungan</label><br />

					<input class="input-form" type="date" id="tanggal" name="tanggal" required />
				</div>

				<div class="form-group">
					<p>Jenis Pesan</p>

					<input type="radio" id="pertanyaan" name="jenis_pesan" value="pertanyaan" required />
					<label for="pertanyaan">Pertanyaan</label>

					<input type="radio" id="saran" name="jenis_pesan" value="saran" />
					<label for="saran">Saran</label>
				</div>

				<div class="form-group">
					<p>Topik yang Diminati</p>

					<input type="checkbox" id="minat-html" name="minat[]" value="HTML" />
					<label for="minat-html">HTML</label>

					<input type="checkbox" id="minat-css" name="minat[]" value="CSS" />
					<label for="minat-css">CSS</label>
				</div>

				<div class="form-group">
					<label for="prodi">Program Studi</label><br />

					<select class="input-form" id="prodi" name="prodi" required>
						<option value="">-- Pilih Program Studi --</option>
						<option value="SI">Sistem Informasi</option>
						<option value="TI">Teknik Informatika</option>
					</select>
				</div>

				<div class="form-group">
					<label for="pesan">Pesan</label><br />

					<textarea
						class="input-form"
						id="pesan"
						name="pesan"
						maxlength="300"
						placeholder="Tulis pesan Anda"
						required></textarea>
				</div>

				<button type="submit">Kirim</button>
				<button type="reset">Batal</button>
				<p class="form-feedback" data-form-feedback aria-live="polite"></p>
			</form>

			<?php if (isset($_SESSION["nama"])): ?>
				<article id="hasilKontak" class="submission-result" aria-live="polite">
					<h3>Data Formulir yang Dikirim</h3>
					<p><strong>Nama Lengkap:</strong> <?= htmlspecialchars($_SESSION["nama"] ?? "", ENT_QUOTES, "UTF-8") ?></p>
					<p><strong>Email:</strong> <?= htmlspecialchars($_SESSION["email"] ?? "", ENT_QUOTES, "UTF-8") ?></p>
					<p><strong>Semester:</strong> <?= htmlspecialchars($_SESSION["semester"] ?? "", ENT_QUOTES, "UTF-8") ?></p>
					<p><strong>Tanggal Kunjungan:</strong> <?= htmlspecialchars($_SESSION["tanggal"] ?? "", ENT_QUOTES, "UTF-8") ?></p>
					<p><strong>Jenis Pesan:</strong> <?= htmlspecialchars($_SESSION["jenis_pesan"] ?? "", ENT_QUOTES, "UTF-8") ?></p>
					<p><strong>Topik yang Diminati:</strong>
						<?= htmlspecialchars(implode(", ", $_SESSION["minat"] ?? []), ENT_QUOTES, "UTF-8") ?>
					</p>
					<p><strong>Program Studi:</strong> <?= htmlspecialchars($_SESSION["prodi"] ?? "", ENT_QUOTES, "UTF-8") ?></p>
					<p><strong>Pesan:</strong> <?= nl2br(htmlspecialchars($_SESSION["pesan"] ?? "", ENT_QUOTES, "UTF-8")) ?></p>
				</article>
			<?php endif; ?>
		</section>

		<section id="seminar">
			<h2>Pendaftaran Seminar Teknologi</h2>
			<p>Formulir Pendaftaran Seminar Teknologi</p>

			<form id="seminarForm" class="js-seminar-form" data-validation="seminar" action="index.php" method="post" novalidate>
				<input type="hidden" name="form_type" value="seminar" />

				<?php
				// Tampilkan hasil Flash Message, lalu hapus agar tidak muncul lagi saat refresh.
				if (isset($_SESSION["flash_message_seminar"])) {
					$kelasFlashSeminar = ($_SESSION["flash_type_seminar"] ?? "") === "success"
						? "form-feedback-success"
						: "form-feedback-error";
					echo '<p class="' . $kelasFlashSeminar . '" role="alert">'
						. bersihkan($_SESSION["flash_message_seminar"]) . '</p>';
					unset($_SESSION["flash_message_seminar"], $_SESSION["flash_type_seminar"]);
				}
				?>

				<?php if ($modeEditSeminar): ?>
					<input type="hidden" name="id" value="<?= (int) $olddataSeminar["id"]; ?>" />
				<?php endif; ?>

				<div class="form-group">
					<label for="mahasiswa">Nama Peserta</label><br />
					<input
						class="input-form"
						type="text"
						id="mahasiswa"
						name="mahasiswa"
						placeholder="Masukkan nama lengkap peserta"
						minlength="3"
						maxlength="50"
						required
						value="<?= bersihkan($olddataSeminar["mahasiswa"]); ?>" />
				</div>

				<div class="form-group">
					<label for="nim">NIM</label><br />

					<input class="input-form" type="number" id="nim" name="nim" placeholder="Masukkan NIM peserta" required
						value="<?= bersihkan($olddataSeminar["nim"]); ?>" />
				</div>

				<div class="form-group">
					<label for="studi">Program Studi</label><br />

					<select class="input-form" id="studi" name="studi" required>
						<option value="" disabled>-- Pilih Program Studi --</option>
						<option value="SI" <?= $olddataSeminar["studi"] === "SI" ? "selected" : ""; ?>>Sistem Informasi</option>
						<option value="TI" <?= $olddataSeminar["studi"] === "TI" ? "selected" : ""; ?>>Teknik Informatika</option>
					</select>
				</div>

				<div class="form-group">
					<label for="pilihan">Pilihan Seminar</label><br />

					<select class="input-form" id="pilihan" name="pilihan" required>
						<option value="" disabled>-- Pilih Seminar --</option>
						<option value="AI" <?= $olddataSeminar["pilihan"] === "AI" ? "selected" : ""; ?>>Artificial Intelligence (AI)</option>
						<option value="WD" <?= $olddataSeminar["pilihan"] === "WD" ? "selected" : ""; ?>>Web Development (WD)</option>
						<option value="CS" <?= $olddataSeminar["pilihan"] === "CS" ? "selected" : ""; ?>>Cyber Security (CS)</option>
						<option value="DA" <?= $olddataSeminar["pilihan"] === "DA" ? "selected" : ""; ?>>Data Analytics (DA)</option>
					</select>
				</div>

				<div class="form-group">
					<label for="alasan">Alasan mengikuti Seminar</label><br />

					<textarea
						class="input-form"
						id="alasan"
						name="alasan"
						maxlength="300"
						placeholder="Tuliskan alasan Anda"
						required><?= bersihkan($olddataSeminar["alasan"]); ?></textarea>
				</div>

				<button type="submit"><?= $modeEditSeminar ? "Simpan Perubahan" : "Kirim"; ?></button>
				<?php if ($modeEditSeminar): ?>
					<a class="tombol-ubah" href="index.php#seminar">Batal Ubah</a>
				<?php else: ?>
					<button type="reset">Batal</button>
				<?php endif; ?>
				<p class="form-feedback" data-form-feedback aria-live="polite"></p>
			</form>

			<!-- P11: Penyajian data hasil SELECT (operasi READ) pendaftaran seminar. -->
			<div id="hasilSeminar">
				<?php if ($galatReadSeminar !== ""): ?>
					<p class="form-feedback-error"><?= bersihkan($galatReadSeminar); ?></p>
				<?php elseif (count($daftarSeminar) === 0): ?>
					<p>Belum ada data pendaftaran seminar pada basis data.</p>
				<?php else: ?>
					<?php
					// Larik asosiatif untuk menghubungkan nama kolom dengan label.
					$labelMapSeminar = [
						"mahasiswa" => "Nama Mahasiswa",
						"nim"       => "NIM Mahasiswa",
						"studi"     => "Program Studi",
						"pilihan"   => "Pilihan Seminar",
					];
					?>
					<?php foreach ($daftarSeminar as $nomor => $seminar): ?>
						<article class="submission-result" aria-live="polite">
							<h3>Data Pendaftaran Seminar yang Dikirim (<?= $nomor + 1; ?>)</h3>

							<!-- Ubah dan Hapus -->
							<div class="aksi-data">
								<a class="tombol-ubah" href="index.php?edit_seminar=<?= (int) $seminar["id"]; ?>#seminar">Ubah</a>

								<form class="form-hapus" action="index.php" method="post"
									data-nama="<?= bersihkan($seminar["mahasiswa"]); ?>">
									<input type="hidden" name="aksi" value="hapus_seminar" />
									<input type="hidden" name="id" value="<?= (int) $seminar["id"]; ?>" />
									<button class="tombol-hapus" type="submit">Hapus</button>
								</form>
							</div>

							<?php foreach ($labelMapSeminar as $key => $label): ?>
								<p><strong><?= bersihkan($label); ?>:</strong> <?= bersihkan($seminar[$key]); ?></p>
							<?php endforeach; ?>

							<p><strong>Alasan mengikuti Seminar:</strong> <?= nl2br(bersihkan($seminar["alasan"])); ?></p>
						</article>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>

		</section>

	</main>

	<footer>
		<p>&copy; <?= date("Y") ?> <?php echo $namaMahasiswa; ?> [<?= $nim ?>]</p>
	</footer>

	<dialog id="dialogHapus" class="dialog-hapus" aria-labelledby="judulHapus">
		<div class="dialog-ikon" aria-hidden="true">!</div>
		<h2 id="judulHapus">Hapus data ini?</h2>
		<p>Data atas nama <strong id="namaHapus"></strong> akan dihapus permanen dan tidak dapat dikembalikan.</p>
		<div class="dialog-aksi">
			<button type="button" class="dialog-batal" id="batalHapus">Batal</button>
			<button type="button" class="dialog-yakin" id="yakinHapus">Ya, Hapus</button>
		</div>
	</dialog>

	<script src="script.js"></script>
</body>

</html>