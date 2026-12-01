<?php
#kode setelah
session_start();

require_once("fungsi.php");
require_once("koneksi.php"); // P11: koneksi MySQLi yang dapat digunakan kembali.

// P9: Memproses data formulir dan menyimpannya ke dalam session.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

	// Proses HAPUS (DELETE) memakai POST + prepared statement.
	if (($_POST["aksi"] ?? "") === "hapus") {
		$idHapus = (int) ($_POST["id"] ?? 0);

		if ($idHapus <= 0) {
			$_SESSION["flash_type"] = "error";
			$_SESSION["flash_message"] = "ID data tidak valid.";
		} else {
			$stmtHapus = mysqli_prepare($koneksi, "DELETE FROM tbl_kontak_2611510020 WHERE id = ?");

			if ($stmtHapus === false) {
				error_log("Prepare DELETE gagal: " . mysqli_error($koneksi));
				$_SESSION["flash_type"] = "error";
				$_SESSION["flash_message"] = "Terjadi kesalahan pada sistem. Data gagal dihapus.";
			} else {
				mysqli_stmt_bind_param($stmtHapus, "i", $idHapus);

				if (mysqli_stmt_execute($stmtHapus) && mysqli_stmt_affected_rows($stmtHapus) > 0) {
					$_SESSION["flash_type"] = "success";
					$_SESSION["flash_message"] = "Data berhasil dihapus.";
				} else {
					error_log("Eksekusi DELETE gagal: " . mysqli_stmt_error($stmtHapus));
					$_SESSION["flash_type"] = "error";
					$_SESSION["flash_message"] = "Data gagal dihapus atau sudah tidak ada.";
				}
				mysqli_stmt_close($stmtHapus);
			}
		}

		// PRG
		header("Location: index.php#contact");
		exit;
	}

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

	// Validasi sisi Peladen/Server (jangan hanya mengandalkan validasi JavaScript).
	$galat = [];
	$prodiValid = ["SI", "TI"];
	$jenisValid = ["pertanyaan", "saran"];
	$minatValid = ["HTML", "CSS"];

	if (mb_strlen($nama) < 3 || mb_strlen($nama) > 50) {
		$galat[] = "Nama harus 3-50 karakter.";
	}
	if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$galat[] = "Format email tidak valid.";
	}
	if (!ctype_digit($semesterForm) || (int) $semesterForm < 1 || (int) $semesterForm > 14) {
		$galat[] = "Semester harus berupa angka 1-14.";
	}
	$objTanggal = DateTime::createFromFormat("Y-m-d", $tanggal);
	if (!$objTanggal || $objTanggal->format("Y-m-d") !== $tanggal) {
		$galat[] = "Tanggal kunjungan tidak valid.";
	}
	if (!in_array($jenisPesan, $jenisValid, true)) {
		$galat[] = "Jenis pesan wajib dipilih.";
	}
	if (count(array_diff($minat, $minatValid)) > 0) {
		$galat[] = "Topik yang diminati tidak valid.";
	}
	if (count($minat) === 0) {
		$galat[] = "Pilih minimal satu topik yang diminati.";
	}
	if (!in_array($prodi, $prodiValid, true)) {
		$galat[] = "Program studi wajib dipilih.";
	}
	if ($pesan === "" || mb_strlen($pesan) > 300) {
		$galat[] = "Pesan wajib diisi (maksimal 300 karakter).";
	}

	// Jika ada id tersembunyi dari form, berarti mode UBAH. Jika tidak, mode TAMBAH.
	$idUbah = (int) ($_POST["id"] ?? 0);
	$tujuan = "index.php#contact";

	if (count($galat) > 0) {
		// Flash message: validasi gagal.
		$_SESSION["flash_type"] = "error";
		$_SESSION["flash_message"] = implode(" ", $galat);

		// Saat mengubah, kembalikan pengguna ke form ubah.
		if ($idUbah > 0) {
			$tujuan = "index.php?edit=" . $idUbah . "#contact";
		}
	} else {
		// Checkbox disimpan sebagai teks, mis. "HTML, CSS".
		$minatTeks = implode(", ", $minat);
		$semesterInt = (int) $semesterForm;

		if ($idUbah > 0) {
			// UPDATE
			$sqlUbah = "UPDATE tbl_kontak_2611510020
				SET nama = ?, email = ?, semester = ?, tanggal = ?, jenis_pesan = ?, minat = ?, prodi = ?, pesan = ?
				WHERE id = ?";
			$stmt = mysqli_prepare($koneksi, $sqlUbah);

			if ($stmt === false) {
				error_log("Prepare UPDATE gagal: " . mysqli_error($koneksi));
				$_SESSION["flash_type"] = "error";
				$_SESSION["flash_message"] = "Terjadi kesalahan pada sistem. Data gagal diubah.";
				$tujuan = "index.php?edit=" . $idUbah . "#contact";
			} else {
				mysqli_stmt_bind_param(
					$stmt,
					"ssisssssi",
					$nama,
					$email,
					$semesterInt,
					$tanggal,
					$jenisPesan,
					$minatTeks,
					$prodi,
					$pesan,
					$idUbah
				);

				if (mysqli_stmt_execute($stmt)) {
					$_SESSION["flash_type"] = "success";
					$_SESSION["flash_message"] = "Data berhasil diubah.";
				} else {
					error_log("Eksekusi UPDATE gagal: " . mysqli_stmt_error($stmt));
					$_SESSION["flash_type"] = "error";
					$_SESSION["flash_message"] = "Data gagal diubah.";
					$tujuan = "index.php?edit=" . $idUbah . "#contact";
				}
				mysqli_stmt_close($stmt);
			}
		} else {
			// INSERT (kode kamu yang sebelumnya, tidak berubah)
			$sqlInsert = "INSERT INTO tbl_kontak_2611510020
				(nama, email, semester, tanggal, jenis_pesan, minat, prodi, pesan)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
			$stmt = mysqli_prepare($koneksi, $sqlInsert);

			if ($stmt === false) {
				error_log("Prepare INSERT gagal: " . mysqli_error($koneksi));
				$_SESSION["flash_type"] = "error";
				$_SESSION["flash_message"] = "Terjadi kesalahan pada sistem. Data gagal disimpan.";
			} else {
				mysqli_stmt_bind_param(
					$stmt,
					"ssisssss",
					$nama,
					$email,
					$semesterInt,
					$tanggal,
					$jenisPesan,
					$minatTeks,
					$prodi,
					$pesan
				);

				if (mysqli_stmt_execute($stmt)) {
					$_SESSION["flash_type"] = "success";
					$_SESSION["flash_message"] = "Terima kasih, pesan Anda berhasil disimpan.";
				} else {
					error_log("Eksekusi INSERT gagal: " . mysqli_stmt_error($stmt));
					$_SESSION["flash_type"] = "error";
					$_SESSION["flash_message"] = "Data gagal disimpan ke basis data.";
				}
				mysqli_stmt_close($stmt);
			}
		}
	}

	// PRG: mengarahkan kembali ke halaman sebelum menghasilkan keluaran HTML.
	header("Location: " . $tujuan);
	exit;
}

// P6: PHP dasar dan pemrograman sisi peladen
// Bagian 1: Variabel dan konstanta
$nim = "0344300002";
$namaMahasiswa = "Cantika Putih";
$programStudi = "SI";
$tahunAkademik = "2026/2027";
$semester = 4;
$ipk = 3.75;
$statusAktif = true;
$catatanTambahan = null;

const NAMA_MATA_KULIAH = "Pemrograman Web Dasar";
const PROFIL_GITHUB = "satpamal";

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

// P9: Larik terindeks untuk menyimpan teknologi web yang dipelajari.
$teknologiWeb = ["HTML", "CSS", "JavaScript", "PHP", "MySQL"];

// P11: Operasi READ — mengambil data kontak dari satu tabel MySQL.
$daftarKontak = [];
$galatRead = "";

$sql = "SELECT id, nama, email, semester, tanggal, jenis_pesan, minat, prodi, pesan
        FROM tbl_kontak_2611510020
        ORDER BY id DESC";
$hasil = mysqli_query($koneksi, $sql);

if ($hasil === false || !$hasil) {
	// Penanganan kegagalan kueri SELECT.
	error_log("Kueri SELECT gagal: " . mysqli_error($koneksi));
	$galatRead = "Data kontak gagal dibaca dari basis data.";
} else {
	// Mengambil hasil kueri baris demi baris sebagai larik asosiatif.
	while ($baris = mysqli_fetch_assoc($hasil)) {
		$daftarKontak[] = $baris;
	}
	mysqli_free_result($hasil);
}

// Mode UBAH: ambil satu baris berdasarkan ?edit=ID untuk mengisi ulang form.
$olddata = [
	"id"          => "",
	"nama"        => "",
	"email"       => "",
	"semester"    => "",
	"tanggal"     => "",
	"jenis_pesan" => "",
	"minat"       => "",
	"prodi"       => "",
	"pesan"       => "",
];
$modeEdit = false;

if (isset($_GET["edit"])) {
	$idEdit = (int) $_GET["edit"];

	if ($idEdit > 0) {
		$stmtEdit = mysqli_prepare(
			$koneksi,
			"SELECT id, nama, email, semester, tanggal, jenis_pesan, minat, prodi, pesan
			 FROM tbl_kontak_2611510020 WHERE id = ?"
		);

		if ($stmtEdit !== false) {
			mysqli_stmt_bind_param($stmtEdit, "i", $idEdit);
			mysqli_stmt_execute($stmtEdit);
			$hasilEdit = mysqli_stmt_get_result($stmtEdit);
			$barisEdit = $hasilEdit ? mysqli_fetch_assoc($hasilEdit) : null;
			mysqli_stmt_close($stmtEdit);

			if ($barisEdit) {
				$olddata = $barisEdit;
				$modeEdit = true;
			} else {
				$_SESSION["flash_type"] = "error";
				$_SESSION["flash_message"] = "Data yang akan diubah tidak ditemukan.";
			}
		}
	}
}

// Kolom minat berupa teks "HTML, CSS" -> larik, untuk menandai checkbox.
$olddataMinat = array_map("trim", explode(",", (string) $olddata["minat"]));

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
			</ul>
		</nav>
	</header>

	<main>
		<section id="home">
			<h2>Selamat Datang</h2>
			<p>Halo, saya <?= tebal($namaMahasiswa); ?>. Saya sedang mempelajari matakuliah <strong><?= bersihkan(NAMA_MATA_KULIAH); ?></strong> pada tahun akademik <?= bersihkan($tahunAkademik); ?>.</p>

			<img src="img/foto-profil.jpg" alt="Foto profil Nama Mahasiswa" />
		</section>

		<section id="about">
			<h2>Tentang Saya</h2>

			<article>
				<h3>Profil Singkat</h3>
				<p>Program Studi: <?= bersihkan($namaProdi . " (" . $programStudi . ")"); ?></p>
				<p>Fokus program studi: <?= bersihkan($fokusProgramStudi); ?></p>
				<p>Status mahasiswa: <?= $statusAktif ? "Aktif" : "Tidak aktif"; ?></p>
				<p>Semester: <?= bersihkan($semester . " (" . $keteranganSemester . ")"); ?></p>
				<p>Sisa semester hingga batas: <?= bersihkan($sisaSemester); ?></p>
				<p>Pemeriksaan rentang semester: <?= bersihkan($statusSemester); ?></p>
				<p>IPK: <?= number_format($ipk, 2, ',', '.'); ?></p>
				<p>Catatan tambahan: <?= $catatanTambahan === null ? "Belum ada" : bersihkan($catatanTambahan); ?></p>

				<h3>Target Belajar (Perulangan for)</h3>
				<ol>
					<?php
					// Perulangan for tanpa larik; materi larik dibahas pada P9.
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

				<!-- P9: contoh penggunaan array terindeks -->
				<h3>Teknologi Web yang Dipelajari</h3>

				<p>
					Teknologi pertama yang dipelajari:
					<?= bersihkan($teknologiWeb[0]); ?>
				</p>

				<p>Daftar teknologi yang dipelajari:</p>

				<ul>
					<?php foreach ($teknologiWeb as $teknologi): ?>
						<li><?= bersihkan($teknologi); ?></li>
					<?php endforeach; ?>
				</ul>

				<h3>Semester (Perulangan while):</h3>
				<ol>
					<?php
					$nomorSemester = 1;
					while ($nomorSemester <= 3) {
						echo "<li>Semester " . $nomorSemester . "</li>";
						$nomorSemester++;
					}
					?>
				</ol>
			</article>
		</section>

		<section id="contact">
			<h2>Kontak</h2>

			<p>
				Kunjungi
				<a target="_blank" href="https://github.com/<?= bersihkan(PROFIL_GITHUB); ?>">profil GitHub saya</a>.
			</p>

			<form id="contactForm" class="js-contact-form" data-validation="contact" action="index.php" method="post" novalidate>

				<?php
				// Tampilkan hasil Flash Message, lalu hapus agar tidak muncul lagi saat refresh.
				if (isset($_SESSION["flash_message"])) {
					$kelasFlash = ($_SESSION["flash_type"] ?? "") === "success"
						? "form-feedback-success"
						: "form-feedback-error";
					echo '<p class="' . $kelasFlash . '" role="alert">'
						. bersihkan($_SESSION["flash_message"]) . '</p>';
					unset($_SESSION["flash_message"], $_SESSION["flash_type"]);
				}
				?>

				<?php if ($modeEdit): ?>
					<input type="hidden" name="id" value="<?= (int) $olddata["id"]; ?>" />
				<?php endif; ?>

				<div class="form-group">
					<label for="nama">Nama Lengkap</label><br />
					<input class="input-form" type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap" minlength="3" maxlength="50" required
						value="<?= bersihkan($olddata["nama"]); ?>" />
				</div>

				<div class="form-group">
					<label for="email">Email</label><br />
					<input class="input-form" type="email" id="email" name="email" placeholder="nama@email.com" required
						value="<?= bersihkan($olddata["email"]); ?>" />
				</div>

				<div class="form-group">
					<label for="semester">Semester</label><br />
					<input class="input-form" type="number" id="semester" name="semester" min="1" max="14" required
						value="<?= bersihkan($olddata["semester"]); ?>" />
				</div>

				<div class="form-group">
					<label for="tanggal">Tanggal Kunjungan</label><br />
					<input class="input-form" type="date" id="tanggal" name="tanggal" required
						value="<?= bersihkan($olddata["tanggal"]); ?>" />
				</div>

				<div class="form-group">
					<p>Jenis Pesan</p>
					<input type="radio" id="pertanyaan" name="jenis_pesan" value="pertanyaan" required
						<?= $olddata["jenis_pesan"] === "pertanyaan" ? "checked" : ""; ?> />
					<label for="pertanyaan">Pertanyaan</label>
					<input type="radio" id="saran" name="jenis_pesan" value="saran"
						<?= $olddata["jenis_pesan"] === "saran" ? "checked" : ""; ?> />
					<label for="saran">Saran</label>
				</div>

				<div class="form-group">
					<p>Topik yang Diminati</p>
					<input type="checkbox" id="minat-html" name="minat[]" value="HTML"
						<?= in_array("HTML", $olddataMinat, true) ? "checked" : ""; ?> />
					<label for="minat-html">HTML</label>
					<input type="checkbox" id="minat-css" name="minat[]" value="CSS"
						<?= in_array("CSS", $olddataMinat, true) ? "checked" : ""; ?> />
					<label for="minat-css">CSS</label>
				</div>

				<div class="form-group">
					<label for="prodi">Program Studi</label><br />
					<select class="input-form" id="prodi" name="prodi" required>
						<option value="">-- Pilih Program Studi --</option>
						<option value="SI" <?= $olddata["prodi"] === "SI" ? "selected" : ""; ?>>Sistem Informasi</option>
						<option value="TI" <?= $olddata["prodi"] === "TI" ? "selected" : ""; ?>>Teknik Informatika</option>
					</select>
				</div>

				<div class="form-group">
					<label for="pesan">Pesan</label><br />
					<textarea class="input-form" id="pesan" name="pesan" maxlength="300" placeholder="Tulis pesan Anda" required><?= bersihkan($olddata["pesan"]); ?></textarea>
				</div>

				<button type="submit"><?= $modeEdit ? "Simpan Perubahan" : "Kirim"; ?></button>
				<?php if ($modeEdit): ?>
					<a class="tombol-ubah" href="index.php#contact">Batal Ubah</a>
				<?php else: ?>
					<button type="reset">Batal</button>
				<?php endif; ?>
				<p class="form-feedback" data-form-feedback aria-live="polite"></p>
			</form>

			<!-- P11: Penyajian data hasil SELECT (operasi READ), format sama seperti P9. -->
			<div id="hasilKontak">
				<?php if ($galatRead !== ""): ?>
					<p class="form-feedback-error"><?= bersihkan($galatRead); ?></p>
				<?php elseif (count($daftarKontak) === 0): ?>
					<p>Belum ada data kontak pada basis data.</p>
				<?php else: ?>
					<?php
					// Larik asosiatif untuk menghubungkan nama kolom dengan label.
					/*
			kunci larik tidak harus berupa angka.
			Kunci dapat berupa teks yang memiliki makna tertentu.
		*/
					$labelMap = [
						"nama"        => "Nama Lengkap",
						"email"       => "Email",
						"semester"    => "Semester",
						"tanggal"     => "Tanggal Kunjungan",
						"jenis_pesan" => "Jenis Pesan",
						"prodi"       => "Program Studi",
					];
					?>

					<?php foreach ($daftarKontak as $nomor => $kontak): ?>
						<?php
						// Kolom minat di MySQL berisi teks, mis. "HTML, CSS".
						// Pecah menjadi larik agar dapat ditampilkan sebagai daftar seperti P9.
						$daftarMinat = [];
						foreach (explode(",", $kontak["minat"]) as $topik) {
							$topik = trim($topik);
							if ($topik !== "") {
								$daftarMinat[] = $topik;
							}
						}
						?>
						<article class="submission-result" aria-live="polite">
							<h3>Data Formulir yang Dikirim - Bagian <?= $nomor + 1; ?></h3>

							<!-- Ubah dan Hapus -->
							<div class="aksi-data">
								<a class="tombol-ubah" href="index.php?edit=<?= (int) $kontak["id"]; ?>#contact">Ubah</a>

								<form class="form-hapus" action="index.php" method="post"
									data-nama="<?= bersihkan($kontak["nama"]); ?>">
									<input type="hidden" name="aksi" value="hapus" />
									<input type="hidden" name="id" value="<?= (int) $kontak["id"]; ?>" />
									<button class="tombol-hapus" type="submit">Hapus</button>
								</form>
							</div>

							<dl class="data-kontak">
								<?php foreach ($labelMap as $key => $label): ?>
									<dt><?= bersihkan($label); ?></dt>
									<dd><?= bersihkan($kontak[$key]); ?></dd>
								<?php endforeach; ?>

								<dt>Topik yang Diminati</dt>
								<dd>
									<?php if (count($daftarMinat) > 0): ?>
										<ul>
											<?php foreach ($daftarMinat as $topik): ?>
												<li><?= bersihkan($topik); ?></li>
											<?php endforeach; ?>
										</ul>
									<?php else: ?>
										Belum ada topik yang dipilih.
									<?php endif; ?>
								</dd>

								<dt>Pesan</dt>
								<dd><?= nl2br(bersihkan($kontak["pesan"])); ?></dd>
							</dl>

						</article>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</section>
	</main>

	<footer>
		<p>&copy; <?= date("Y"); ?> <?= bersihkan($namaMahasiswa); ?> [<?= bersihkan($nim); ?>]</p>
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