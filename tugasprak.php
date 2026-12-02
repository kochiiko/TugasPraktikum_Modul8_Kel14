<?php
//konfigurasii
date_default_timezone_set("Asia/Jakarta");
const JUMLAH_STUDIO = 3;               
const MAKS_ANTREAN  = 10;
const MAKS_RIWAYAT  = 20;              // jumlah riwayat yang ditampilkan
const VERSI_DATA    = 2;               // naikkan kalau struktur class berubah (biar session lama otomatis direset)
const WATERMARK     = "Kelompok14 Shift02";
//class"
class Pelanggan {
    public function __construct(
        public string $nomor,
        public string $nama,
        public string $waktuDaftar = "",
        public ?string $waktuMulai = null,
        public ?int $idStudio = null
    ) {}
}

class Studio {
    public ?Pelanggan $pelanggan = null;

    public function __construct(public int $id) {}

    public function kosong(): bool {
        return $this->pelanggan === null;
    }

    public function isi(Pelanggan $p): void {
        $this->pelanggan = $p;
    }

    public function kosongkan(): ?Pelanggan {
        $p = $this->pelanggan;
        $this->pelanggan = null;
        return $p;
    }
}

class AntrianBooth {
    private array $antrean  = [];   // Queue: masuk di belakang, keluar dari depan
    private array $studio   = [];
    private array $riwayat  = [];   // terbaru di paling atas
    private int $counter    = 0;

    public function __construct(int $jumlahStudio) {
        for ($i = 1; $i <= $jumlahStudio; $i++) {
            $this->studio[] = new Studio($i);
        }
    }

    public function getAntrean(): array { return $this->antrean; }
    public function getStudio(): array  { return $this->studio; }
    public function getRiwayat(): array { return $this->riwayat; }
    public function jumlahAntrean(): int { return count($this->antrean); }
    public function jumlahStudio(): int  { return count($this->studio); }

    //catat ke riwayat (selesai / dibatalkan)
    private function catat(Pelanggan $p, string $status): void {
        array_unshift($this->riwayat, [
            "nomor"   => $p->nomor,
            "nama"    => $p->nama,
            "studio"  => $p->idStudio,
            "daftar"  => $p->waktuDaftar,
            "mulai"   => $p->waktuMulai,
            "selesai" => date("H:i:s"),
            "status"  => $status,
        ]);
    }

    //bagian enqueue
    public function tambah(string $nama): Pelanggan {
        $this->counter++;
        $p = new Pelanggan(
            "A" . str_pad((string) $this->counter, 3, "0", STR_PAD_LEFT),
            $nama,
            date("H:i:s")
        );
        $this->antrean[] = $p;
        return $p;
    }

    //dequeue ke studio yg dipilih petugas (harus kosong)
    public function panggilBerikutnya(int $idStudio): string {
        if (count($this->antrean) === 0) {
            return "Antrean masih kosong!";
        }
        foreach ($this->studio as $s) {
            if ($s->id === $idStudio) {
                if (!$s->kosong()) {
                    return "Studio {$idStudio} sedang terisi!";
                }
                $p = array_shift($this->antrean);
                $p->waktuMulai = date("H:i:s");
                $p->idStudio   = $s->id;
                $s->isi($p);
                return "{$p->nomor} ({$p->nama}) masuk ke Studio {$s->id}.";
            }
        }
        return "Studio tidak valid!";
    }

    //ni kalo batalin pelanggan dari antrean
    public function batal(string $nomor): string {
        foreach ($this->antrean as $i => $p) {
            if ($p->nomor === $nomor) {
                array_splice($this->antrean, $i, 1);
                $this->catat($p, "Dibatalkan");
                return "{$p->nomor} ({$p->nama}) dikeluarkan dari antrean.";
            }
        }
        return "Pelanggan tidak ditemukan di antrean!";
    }

    //klo pelanggan keluar atau selesai dari studio nya
    public function selesai(int $idStudio): string {
        foreach ($this->studio as $s) {
            if ($s->id === $idStudio) {
                if ($s->kosong()) {
                    return "Studio {$idStudio} sudah kosong!";
                }
                $p = $s->kosongkan();
                $this->catat($p, "Selesai");
                return "Sesi {$p->nomor} ({$p->nama}) selesai. Studio {$idStudio} kosong.";
            }
        }
        return "Studio tidak valid!";
    }
}

function e(string $teks): string {
    return htmlspecialchars($teks, ENT_QUOTES, "UTF-8");
}

function setPesan(string $tipe, string $teks): void {
    $_SESSION["pesan"] = ["tipe" => $tipe, "teks" => $teks];
}

session_start();
if (
    !isset($_SESSION["booth"])
    || ($_SESSION["versi"] ?? 0) !== VERSI_DATA
    || $_SESSION["booth"]->jumlahStudio() !== JUMLAH_STUDIO
) {
    $_SESSION["booth"] = new AntrianBooth(JUMLAH_STUDIO);
    $_SESSION["versi"] = VERSI_DATA;
}
$booth = $_SESSION["booth"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";

    if ($aksi === "tambah") {
        $nama = trim($_POST["nama"] ?? "");
        if ($nama === "") {
            setPesan("error", "Nama wajib diisi!");
        } elseif (mb_strlen($nama) > 30) {
            setPesan("error", "Nama maksimal 30 karakter!");
        } elseif ($booth->jumlahAntrean() >= MAKS_ANTREAN) {
            setPesan("error", "Antrean penuh (maks " . MAKS_ANTREAN . ")!");
        } else {
            $p = $booth->tambah($nama);
            $posisi = $booth->jumlahAntrean();
            setPesan("sukses", "{$p->nama} masuk antrean dengan nomor {$p->nomor} (posisi ke-{$posisi}).");
        }
    } elseif ($aksi === "panggil") {
        $hasil = $booth->panggilBerikutnya((int) ($_POST["studio"] ?? 0));
        $ok = str_contains($hasil, "masuk ke Studio");
        setPesan($ok ? "sukses" : "error", $hasil);
    } elseif ($aksi === "batal") {
        $hasil = $booth->batal($_POST["nomor"] ?? "");
        $ok = str_contains($hasil, "dikeluarkan");
        setPesan($ok ? "sukses" : "error", $hasil);
    } elseif ($aksi === "selesai") {
        $hasil = $booth->selesai((int) ($_POST["studio"] ?? 0));
        $ok = str_contains($hasil, "selesai");
        setPesan($ok ? "sukses" : "error", $hasil);
    } elseif ($aksi === "reset") {
        $booth = new AntrianBooth(JUMLAH_STUDIO);   // harus ke $booth, karena di bawah $_SESSION["booth"] diisi ulang dari $booth
        setPesan("sukses", "Semua data direset.");
    }

    $_SESSION["booth"] = $booth;
    header("Location: " . $_SERVER["PHP_SELF"]);
    exit;
}

$pesan = $_SESSION["pesan"] ?? null;
unset($_SESSION["pesan"]);
$riwayat = array_slice($booth->getRiwayat(), 0, MAKS_RIWAYAT);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pengatur Antrean Photobooth</title>
<style>
* { box-sizing: border-box; }
body { margin: 0; padding: 24px 12px; font-family: "Segoe UI", Arial, sans-serif; background: #000000; color: #1f2937; }
.card { max-width: 720px; margin: 0 auto; background: #fff; border-radius: 12px; box-shadow: 0 6px 18px rgba(0,0,0,.1); overflow: hidden; }
.head { background: #5f2568; color: #fff; padding: 18px 22px; }
.head h1 { margin: 0; font-size: 1.2rem; }
.head p { margin: 4px 0 0; font-size: .85rem; opacity: .85; }
.isi { padding: 18px 22px; }
h2 { font-size: 1rem; margin: 22px 0 10px; }
h2:first-child { margin-top: 0; }
.tambah { display: flex; gap: 8px; }
input[type=text] { flex: 1; padding: 9px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: .95rem; }
button { padding: 9px 14px; border: none; border-radius: 8px; background: #5f2568; color: #fff; font-size: .9rem; font-weight: 600; cursor: pointer; }
button:hover { background: #5f2568; }
button.merah { background: #dc2626; }
button.merah:hover { background: #b91c1c; }
button.abu { background: #64748b; }
button.abu:hover { background: #475569; }
.pesan { padding: 12px 14px; border-radius: 8px; font-size: .9rem; margin-bottom: 16px; }
.error { background: #fee2e2; color: #991b1b; border-left: 4px solid #dc2626; }
.sukses { background: #dcfce7; color: #14532d; border-left: 4px solid #16a34a; }
.studio-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 10px; }
.studio { border: 2px solid #cbd5e1; border-radius: 10px; padding: 12px; }
.studio.kosong { border-color: #16a34a; background: #f0fdf4; }
.studio.terisi { border-color: #f59e0b; background: #fffbeb; }
.studio h3 { margin: 0 0 6px; font-size: .95rem; }
.studio p { margin: 0 0 10px; font-size: .9rem; min-height: 1.3em; }
.studio button { width: 100%; }
table { width: 100%; border-collapse: collapse; font-size: .9rem; }
th, td { padding: 8px 6px; text-align: left; border-bottom: 1px solid #e2e8f0; }
th { color: #475569; font-size: .8rem; }
.tabel-scroll { overflow-x: auto; }
.tabel-scroll table { font-size: .85rem; white-space: nowrap; }
.st-selesai { color: #166534; font-weight: 600; }
.st-batal { color: #991b1b; font-weight: 600; }
.kosong-info { color: #64748b; font-size: .9rem; padding: 6px 0; }
.footer { text-align: center; padding: 12px; font-size: .8rem; color: #64748b; border-top: 1px solid #e2e8f0; }
.reset { text-align: right; margin-top: 18px; }
</style>
</head>
<body>
<div class="card">
    <div class="head">
        <h1>Pengatur Antrean Photobooth</h1>
        <p>Kelola antrean pelanggan untuk <?= JUMLAH_STUDIO ?> studio foto</p>
    </div>

    <div class="isi">
        <?php if ($pesan !== null): ?>
            <div class="pesan <?= e($pesan["tipe"]) ?>" role="alert"><?= e($pesan["teks"]) ?></div>
        <?php endif; ?>

        <h2>Tambah Pelanggan</h2>
        <form method="post" class="tambah">
            <input type="hidden" name="aksi" value="tambah">
            <input type="text" name="nama" placeholder="Nama pelanggan" maxlength="30">
            <button type="submit">Masuk Antrean</button>
        </form>

        <h2>Studio</h2>
        <div class="studio-grid">
            <?php foreach ($booth->getStudio() as $s): ?>
                <div class="studio <?= $s->kosong() ? "kosong" : "terisi" ?>">
                    <h3>Studio <?= $s->id ?></h3>
                    <?php if ($s->kosong()): ?>
                        <p>Kosong</p>
                        <?php if ($booth->jumlahAntrean() > 0): ?>
                            <form method="post">
                                <input type="hidden" name="aksi" value="panggil">
                                <input type="hidden" name="studio" value="<?= $s->id ?>">
                                <button type="submit">Panggil ke sini</button>
                            </form>
                        <?php endif; ?>
                    <?php else: ?>
                        <p><strong><?= e($s->pelanggan->nomor) ?></strong> - <?= e($s->pelanggan->nama) ?></p>
                        <form method="post">
                            <input type="hidden" name="aksi" value="selesai">
                            <input type="hidden" name="studio" value="<?= $s->id ?>">
                            <button type="submit" class="abu">Selesai / Keluarkan</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <h2>Antrean (<?= $booth->jumlahAntrean() ?>)</h2>
        <?php if ($booth->jumlahAntrean() === 0): ?>
            <div class="kosong-info">Belum ada yang mengantre.</div>
        <?php else: ?>
            <table>
                <tr><th>Posisi</th><th>Nomor</th><th>Nama</th><th></th></tr>
                <?php foreach ($booth->getAntrean() as $i => $p): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e($p->nomor) ?></td>
                        <td><?= e($p->nama) ?></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="aksi" value="batal">
                                <input type="hidden" name="nomor" value="<?= e($p->nomor) ?>">
                                <button type="submit" class="merah">Keluarkan</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <h2>Riwayat (<?= count($booth->getRiwayat()) ?>)</h2>
        <?php if (count($riwayat) === 0): ?>
            <div class="kosong-info">Belum ada riwayat.</div>
        <?php else: ?>
            <div class="tabel-scroll">
                <table>
                    <tr>
                        <th>Nomor</th><th>Nama</th><th>Studio</th>
                        <th>Daftar</th><th>Mulai</th><th>Selesai</th><th>Status</th>
                    </tr>
                    <?php foreach ($riwayat as $r): ?>
                        <tr>
                            <td><?= e($r["nomor"]) ?></td>
                            <td><?= e($r["nama"]) ?></td>
                            <td><?= $r["studio"] !== null ? (int) $r["studio"] : "-" ?></td>
                            <td><?= e($r["daftar"]) ?></td>
                            <td><?= $r["mulai"] !== null ? e($r["mulai"]) : "-" ?></td>
                            <td><?= e($r["selesai"]) ?></td>
                            <td class="<?= $r["status"] === "Selesai" ? "st-selesai" : "st-batal" ?>"><?= e($r["status"]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php endif; ?>

        <form method="post" class="reset" onsubmit="return confirm('Reset semua data?')">
            <input type="hidden" name="aksi" value="reset">
            <button type="submit" class="abu">Reset</button>
        </form>
    </div>

    <div class="footer"><?= e(WATERMARK) ?></div>
</div>
</body>
</html>