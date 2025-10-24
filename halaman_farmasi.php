<?php
include "koneksi.php";
date_default_timezone_set("Asia/Jakarta");
require 'vendor/autoload.php';
use Dompdf\Dompdf;

$tanggal = date("Y-m-d");
$pesan = "";

// --- FUNGSI CETAK KE PRINTER SERVICE ---
function printToService($html) {
    $pdfFile = tempnam(sys_get_temp_dir(), 'antrian_') . '.pdf';
    $dompdf = new Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper([0, 0, 163.2, 600], 'portrait'); // ukuran kertas 80mm
    $dompdf->render();
    file_put_contents($pdfFile, $dompdf->output());

    $ch = curl_init('http://localhost:3000/print');
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'pdfBase64' => base64_encode(file_get_contents($pdfFile))
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    curl_close($ch);

    unlink($pdfFile);
}

// --- CETAK NOMOR ANTRIAN (TANPA MEMANGGIL SUARA) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['jenis'])) {
    $jenis = $_POST['jenis'];
    $qLast = mysqli_query($koneksi, "SELECT antrian FROM antriapotek 
        WHERE tanggal='$tanggal' AND jenis='$jenis' 
        ORDER BY antrian DESC LIMIT 1");
    $dLast = mysqli_fetch_assoc($qLast);
    $no_antrian = $dLast ? ((int)$dLast['antrian'] + 1) : 1;

    $kode = ($jenis === "nonracikan") ? "A" : "B";

    // Simpan ke database (status menunggu)
    mysqli_query($koneksi, "INSERT INTO antriapotek 
        (loket, antrian, tanggal, jenis, status) 
        VALUES (1, '$no_antrian', '$tanggal', '$jenis', 'menunggu')");

    // Cetak tiket tanpa memanggil suara / update display
    $html = "
    <html><head><style>
    @page { size: 58mm auto; margin: 0; }
    body { font-family: monospace; font-size:14px; width:56mm; text-align:center; margin:0; padding:5px; }
    h1 { font-size:35px; margin:10px 0; }
    .line { border-top:1px dashed #000; margin:8px 0; }
    </style></head>
    <body>
        <h3>RS Muhammadiyah Mardhatillah</h3>
        <div class='line'></div>
        <p>Jenis: $jenis</p>
        <p>Nomor Antrian</p>
        <h1>$kode$no_antrian</h1>
        <div class='line'></div>
        <p>Tanggal: $tanggal</p>
        <p>Harap menunggu panggilan...</p>
    </body></html>";

    printToService($html);
    $pesan = "Nomor $kode$no_antrian berhasil dicetak (belum dipanggil).";
}

// --- AKSI PEMANGGILAN ---
$aksi = $_GET['aksi'] ?? '';
$jenis = $_GET['jenis'] ?? '';
$kodeDipilih = $_GET['kode'] ?? '';

// Panggil baru
if ($aksi == "baru" && $jenis != "") {
    $q = mysqli_query($koneksi, "SELECT * FROM antriapotek 
        WHERE tanggal='$tanggal' AND jenis='$jenis' 
        AND status='menunggu' ORDER BY id ASC LIMIT 1");
    $row = mysqli_fetch_assoc($q);

    if ($row) {
        mysqli_query($koneksi, "UPDATE antriapotek SET status='dipanggil' WHERE id=" . $row['id']);
        $prefix = ($jenis == "nonracikan") ? "A" : "B";
        $kode = $prefix . $row['antrian'];

        // Simpan ke file display untuk memicu suara
        file_put_contents("current_display.txt", "$kode|$jenis|" . date("Y-m-d H:i:s"));
        $pesan = "Nomor $kode berhasil dipanggil.";
    } else {
        $pesan = "Tidak ada antrian $jenis yang menunggu hari ini.";
    }
}

// Panggil ulang
if ($aksi == "ulang" && file_exists("current_display.txt")) {
    $data = explode("|", file_get_contents("current_display.txt"));
    if (count($data) >= 2) {
        $kode = $data[0];
        $jenis = $data[1];
        file_put_contents("current_display.txt", "$kode|$jenis|" . date("Y-m-d H:i:s"));
        $pesan = "Nomor $kode dipanggil ulang.";
    }
}

// Panggil sebelumnya
if ($aksi == "sebelumnya" && $kodeDipilih != "") {
    $prefix = substr($kodeDipilih, 0, 1);
    $jenis = ($prefix == "A") ? "nonracikan" : "racikan";
    file_put_contents("current_display.txt", "$kodeDipilih|$jenis|" . date("Y-m-d H:i:s"));
    $pesan = "Nomor $kodeDipilih dipanggil sebelumnya.";
}

// --- PANGGIL ANTRIAN PERTAMA KALI DICETAK (A1/B1) ---
if ($aksi == "ulangawal" && $jenis != "") {
    $q = mysqli_query($koneksi, "SELECT * FROM antriapotek 
        WHERE tanggal='$tanggal' AND jenis='$jenis' 
        ORDER BY antrian ASC LIMIT 1");
    $row = mysqli_fetch_assoc($q);
    if ($row) {
        $prefix = ($jenis === "nonracikan") ? "A" : "B";
        $kode = $prefix . $row['antrian'];
        file_put_contents("current_display.txt", "$kode|$jenis|" . date("Y-m-d H:i:s"));
        $pesan = "Nomor $kode dipanggil ulang dari awal.";
    } else {
        $pesan = "Belum ada antrian $jenis hari ini.";
    }
}

// --- RESET ANTRIAN ---
if ($aksi == "reset") {
    mysqli_query($koneksi, "DELETE FROM antriapotek WHERE tanggal='$tanggal'");
    if (file_exists("current_display.txt")) unlink("current_display.txt");

    $htmlReset = "
    <html><head><style>
    @page { size: 58mm auto; margin: 0; }
    body { font-family: monospace; font-size:14px; text-align:center; width:58mm; margin:0; padding:5px; }
    .line { border-top:1px dashed #000; margin:8px 0; }
    </style></head>
    <body>
        <h3>RS Muhammadiyah Mardhatillah</h3>
        <div class='line'></div>
        <h2>RESET ANTRIAN</h2>
        <p>Tanggal: $tanggal</p>
        <p>Semua antrian telah dihapus.</p>
        <div class='line'></div>
        <p>Waktu: ".date("H:i:s")."</p>
    </body></html>";
    printToService($htmlReset);

    $pesan = "✅ Semua antrian hari ini telah direset (tidak ada suara dipanggil).";
}

// --- AMBIL DATA UNTUK DISPLAY ---
$qNon = mysqli_query($koneksi, "SELECT antrian FROM antriapotek 
    WHERE tanggal='$tanggal' AND jenis='nonracikan' AND status='dipanggil' 
    ORDER BY id DESC LIMIT 10");
$nonList = [];
while ($r = mysqli_fetch_assoc($qNon)) $nonList[] = "A".$r['antrian'];
$lastNon = $nonList[0] ?? "-";

$qRac = mysqli_query($koneksi, "SELECT antrian FROM antriapotek 
    WHERE tanggal='$tanggal' AND jenis='racikan' AND status='dipanggil' 
    ORDER BY id DESC LIMIT 10");
$racList = [];
while ($r = mysqli_fetch_assoc($qRac)) $racList[] = "B".$r['antrian'];
$lastRac = $racList[0] ?? "-";

$currentDisplay = "-";
if (file_exists("current_display.txt")) {
    $data = explode("|", file_get_contents("current_display.txt"));
    if (count($data) >= 1) $currentDisplay = $data[0];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Antrian Apotek</title>
<style>
body{font-family:Arial;background:#f7f9fb;margin:0;}
.header{background:#006699;color:#fff;padding:15px;text-align:center;font-size:20px;font-weight:bold;}
.container{display:flex;justify-content:center;gap:20px;margin:20px;flex-wrap:wrap;}
.card{background:#fff;border:2px solid #006699;border-radius:10px;width:280px;padding:15px;text-align:center;}
h2{margin:10px 0;}
.nomor{font-size:40px;font-weight:bold;margin:10px 0;}
.btn{font-size:14px;padding:8px 12px;border:none;border-radius:8px;margin:3px;cursor:pointer;}
.btn-green{background:#28a745;color:#fff;}
.btn-blue{background:#007bff;color:#fff;}
.btn-orange{background:#ff9800;color:#fff;}
.btn-red{background:#dc3545;color:#fff;}
select{padding:5px;font-size:14px;margin-top:5px;width:100%;border-radius:5px;}
.current{background:#fffbe7;border:2px dashed #ffa500;padding:10px;border-radius:8px;text-align:center;margin:10px auto;width:200px;font-size:22px;font-weight:bold;}
</style>
</head>
<body>

<div class="header">Antrian Apotek RS Muhammadiyah Mardhatillah</div>
<div class="current">Sedang Dipanggil: <?= $currentDisplay ?></div>
<div style="text-align:center;margin:10px;font-size:16px;"><?= $pesan ?></div>

<div class="container">
    <div class="card">
        <h2>Non Racikan</h2>
        <div class="nomor"><?= $lastNon ?></div>
        <form method="post">
            <input type="hidden" name="jenis" value="nonracikan">
            <button type="submit" class="btn btn-green">Cetak</button>
        </form>
        <hr>
        <button class="btn btn-green" onclick="window.location='?aksi=baru&jenis=nonracikan'">Panggil Baru</button>
        <button class="btn btn-orange" onclick="window.location='?aksi=ulang'">Panggil Ulang</button>
        <button class="btn btn-orange" onclick="window.location='?aksi=ulangawal&jenis=nonracikan'">Panggil A1</button>
        <select onchange="if(this.value) window.location='?aksi=sebelumnya&kode='+this.value">
            <option value="">-- Pilih Sebelumnya --</option>
            <?php foreach($nonList as $n) echo "<option value='$n'>$n</option>"; ?>
        </select>
    </div>

    <div class="card">
        <h2>Racikan</h2>
        <div class="nomor"><?= $lastRac ?></div>
        <form method="post">
            <input type="hidden" name="jenis" value="racikan">
            <button type="submit" class="btn btn-blue">Cetak</button>
        </form>
        <hr>
        <button class="btn btn-blue" onclick="window.location='?aksi=baru&jenis=racikan'">Panggil Baru</button>
        <button class="btn btn-orange" onclick="window.location='?aksi=ulang'">Panggil Ulang</button>
        <button class="btn btn-orange" onclick="window.location='?aksi=ulangawal&jenis=racikan'">Panggil B1</button>
        <select onchange="if(this.value) window.location='?aksi=sebelumnya&kode='+this.value">
            <option value="">-- Pilih Sebelumnya --</option>
            <?php foreach($racList as $r) echo "<option value='$r'>$r</option>"; ?>
        </select>
    </div>
</div>

<div style="text-align:center;margin:20px;">
    <button class="btn btn-red" onclick="if(confirm('⚠️ Yakin ingin reset semua antrian hari ini?')) window.location='?aksi=reset'">Reset Semua Antrian</button>
</div>

</body>
</html>