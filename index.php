<?php
$peminatan_list = ["Software", "Networking", "Multimedia",
"Hardware"];
$semester_list = [1, 2, 3, 4, 5, 6, 7, 8];
$error = "";
$hasil = null;
// Nilai awal form
$nama = $nim = $peminatan = "";
$semester = 1;
$bersedia = false;
if ($_SERVER["REQUEST_METHOD"] === "POST") {
$nama = trim($_POST["nama"] ?? "");
$nim = trim($_POST["nim"] ?? "");
$semester = (int) ($_POST["semester"] ?? 1);
$peminatan = $_POST["peminatan"] ?? "";
$bersedia = isset($_POST["bersedia"]);
// Validasi input
if ($nama === "" || $nim === "") {
$error = "Nama dan NIM wajib diisi!";
} elseif (!ctype_digit($nim)) {
$error = "NIM harus berupa angka!";
} elseif (!in_array($semester, $semester_list, true)) {
$error = "Semester tidak valid!";
} elseif (!in_array($peminatan, $peminatan_list, true))
{
$error = "Pilih salah satu peminatan!";
} elseif (!$bersedia) {
$error = "Centang pernyataan kesediaan terlebih
dahulu!";
} else {
$hasil = [
"nama" => $nama,
"nim" => $nim,
"semester" => $semester,
"peminatan" => $peminatan,
];
}
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,
initial-scale=1">
<title>Pendaftaran CERC Kelompok XX</title>
<style>
* { box-sizing: border-box; }
body { margin: 0; padding: 24px 12px; font-family:
"Segoe UI", Arial, sans-serif; background: #eef3fb; color:
#1f2937; }

.card { max-width: 400px; margin: 0 auto;
background: #fff; border-radius: 12px; box-shadow: 0 6px
18px rgba(0,0,0,.1); overflow: hidden; }
.head { background: #2563eb; color: #fff; padding:
18px 22px; }
.head h1 { margin: 0; font-size: 1.2rem; }
.head p { margin: 4px 0 0; font-size: .85rem;
opacity: .85; }
form { padding: 18px 22px 6px; }
label.judul, legend { display: block; margin: 12px
0 5px; font-size: .85rem; font-weight: 600; }
input[type=text], select { width: 100%; padding:
9px 10px; border: 1px solid #cbd5e1; border-radius: 8px;
font-size: .95rem; }
fieldset { border: none; padding: 0; margin: 0; }
.pilihan label { display: block; padding: 3px 0;
font-size: .92rem; }
button { width: 100%; margin: 18px 0 16px; padding:
11px; border: none; border-radius: 8px; background:
#2563eb; color: #fff; font-size: 1rem; font-weight: 600;
cursor: pointer; }
button:hover { background: #1d4ed8; }
.pesan { margin: 0 22px 20px; padding: 12px 14px;
border-radius: 8px; font-size: .9rem; line-height: 1.6; }
.error { background: #fee2e2; color: #991b1b;
border-left: 4px solid #dc2626; }
.sukses { background: #dcfce7; color: #14532d;
border-left: 4px solid #16a34a; }
</style>
</head>
<body>
<div class="card">
<div class="head">
<h1>Pendaftaran CERC</h1>
<p>Computer Engineering Research Club · Kelompok
XX</p>
</div>
<form method="post" novalidate>
<label class="judul" for="nama">Nama</label>
<input type="text" id="nama" name="nama" value="<?=
htmlspecialchars($nama) ?>">
<label class="judul" for="nim">NIM</label>
<input type="text" id="nim" name="nim"
inputmode="numeric" value="<?= htmlspecialchars($nim) ?>">
<label class="judul"
for="semester">Semester</label>
<select id="semester" name="semester">
<?php foreach ($semester_list as $s): ?>
<option value="<?= $s ?>" <?= $semester ===
$s ? "selected" : "" ?>>Semester <?= $s ?></option>
<?php endforeach; ?>
</select>

<fieldset class="pilihan">
<legend>Peminatan</legend>
<?php foreach ($peminatan_list as $p): ?>
<label><input type="radio"
name="peminatan" value="<?= htmlspecialchars($p) ?>" <?=
$peminatan === $p ? "checked" : "" ?>> <?=
htmlspecialchars($p) ?></label>
<?php endforeach; ?>
</fieldset>
<fieldset class="pilihan">
<legend>Pernyataan</legend>
<label><input type="checkbox" name="bersedia"
<?= $bersedia ? "checked" : "" ?>> Saya bersedia mengikuti
kegiatan club</label>
</fieldset>
<button type="submit">Daftar</button>
</form>
<?php if ($error !== ""): ?>
<div class="pesan error" role="alert"><?=
htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($hasil !== null): ?>
<div class="pesan sukses">
<strong>Pendaftaran berhasil!</strong><br>
Nama: <?= htmlspecialchars($hasil["nama"])
?><br>
NIM: <?= htmlspecialchars($hasil["nim"])
?><br>
Semester: <?= $hasil["semester"] ?><br>
Peminatan: <?=
htmlspecialchars($hasil["peminatan"]) ?>
</div>
<?php endif; ?>
</div>
</body>
</html>