<?php
include "koneksi.php";

$aksi  = isset($_GET['aksi']) ? $_GET['aksi'] : '';
$jenis = isset($_GET['jenis']) ? $_GET['jenis'] : '';

// --- PANGGIL BARU ---
if ($aksi == "baru") {
    $sql = "SELECT * FROM antriapotek WHERE jenis='$jenis' AND status='menunggu' ORDER BY id ASC LIMIT 1";
    $q   = mysqli_query($koneksi, $sql);
    $row = mysqli_fetch_assoc($q);

    if ($row) {
        $id    = $row['id'];
        $nomor = $row['antrian'];
        mysqli_query($koneksi, "UPDATE antriapotek SET status='dipanggil' WHERE id='$id'");

        $prefix = ($jenis == "nonracikan") ? "A" : "B";
        $kode   = $prefix . $nomor;

        file_put_contents("current_display.txt", $kode."|".$jenis."|".date("Y-m-d H:i:s"));
        $pesan = "Nomor $kode berhasil dipanggil.";
    } else {
        $pesan = "Tidak ada antrian $jenis.";
    }
}

// --- PANGGIL ULANG (baca dari current_display.txt) ---
if ($aksi == "ulang") {
    if (file_exists("current_display.txt")) {
        $data  = file_get_contents("current_display.txt");
        $parts = explode("|", trim($data));

        if (count($parts) >= 2) {
            $kode  = $parts[0];
            $jenis = $parts[1];

            file_put_contents("current_display.txt", $kode."|".$jenis."|".date("Y-m-d H:i:s"));
            $pesan = "Nomor $kode dipanggil ulang.";
        } else {
            $pesan = "Format file display tidak valid.";
        }
    } else {
        $pesan = "Belum ada antrian yang dipanggil.";
    }
}

// --- PANGGIL SEBELUMNYA (dari dropdown pilih kode langsung) ---
if ($aksi == "sebelumnya") {
    $kodeDipilih = isset($_GET['kode']) ? $_GET['kode'] : '';

    if ($kodeDipilih != '') {
        // cek prefix untuk tahu jenis
        $prefix = substr($kodeDipilih, 0, 1);
        $jenis  = ($prefix == "A") ? "nonracikan" : "racikan";

        file_put_contents("current_display.txt", $kodeDipilih."|".$jenis."|".date("Y-m-d H:i:s"));
        $pesan = "Nomor $kodeDipilih dipanggil ulang (sebelumnya).";
    } else {
        $pesan = "Belum memilih nomor sebelumnya.";
    }
}

// --- Ambil list antrian yang sudah dipanggil untuk dropdown ---
function getDipanggil($koneksi, $jenis, $prefix) {
    $list = [];
    $sql = "SELECT antrian FROM antriapotek 
            WHERE jenis='$jenis' AND status='dipanggil' 
            ORDER BY id DESC";
    $q = mysqli_query($koneksi, $sql);
    while ($row = mysqli_fetch_assoc($q)) {
        $list[] = $prefix.$row['antrian'];
    }
    return $list;
}

$listNon = getDipanggil($koneksi, "nonracikan", "A");
$listRac = getDipanggil($koneksi, "racikan", "B");
?>
<!DOCTYPE html>
<html>
<head>
  <title>Pemanggil Antrian Apotek</title>
  <style>
    body { font-family: Arial, sans-serif; text-align:center; }
    h1 { margin:20px; }
    .pesan { margin:10px; font-size:18px; color:#333; }
    .container { display:flex; justify-content:center; gap:40px; margin-top:30px; }
    .card {
      width:300px; padding:30px; border:2px solid #333; border-radius:15px;
      background:#fff; box-shadow:0 4px 12px rgba(0,0,0,0.2);
    }
    button, select {
      font-size:16px; padding:10px 18px; border:none; border-radius:8px;
      cursor:pointer; margin:5px;
    }
    .btn-green { background:#28a745; color:#fff; }
    .btn-blue { background:#007bff; color:#fff; }
    .btn-orange { background:#ff9800; color:#fff; }
  </style>
</head>
<body>
  <h1>Pemanggil Antrian Apotek</h1>
  <div class="pesan"><?= isset($pesan) ? $pesan : "" ?></div>

  <div class="container">
    <!-- NON RACIKAN -->
    <div class="card">
      <h2>Non Racikan</h2>
      <button class="btn-green" onclick="window.location='?aksi=baru&jenis=nonracikan'">Panggil Baru</button>
      <button class="btn-orange" onclick="window.location='?aksi=ulang&jenis=nonracikan'">Panggil Ulang</button>
      <br>
      <form method="get">
        <input type="hidden" name="aksi" value="sebelumnya">
        <select name="kode" onchange="this.form.submit()">
          <option value="">-- Pilih Sebelumnya --</option>
          <?php foreach($listNon as $kode): ?>
            <option value="<?= $kode ?>"><?= $kode ?></option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>

    <!-- RACIKAN -->
    <div class="card">
      <h2>Racikan</h2>
      <button class="btn-blue" onclick="window.location='?aksi=baru&jenis=racikan'">Panggil Baru</button>
      <button class="btn-orange" onclick="window.location='?aksi=ulang&jenis=racikan'">Panggil Ulang</button>
      <br>
      <form method="get">
        <input type="hidden" name="aksi" value="sebelumnya">
        <select name="kode" onchange="this.form.submit()">
          <option value="">-- Pilih Sebelumnya --</option>
          <?php foreach($listRac as $kode): ?>
            <option value="<?= $kode ?>"><?= $kode ?></option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>
  </div>
</body>
</html>
