<?php
include "koneksi.php";
date_default_timezone_set("Asia/Jakarta");

$tanggal = date("Y-m-d");
$no_antrian = null;
$kodeCetak = null;
$jenisCetak = null;
$pesan = "";

// File pengunci status (lock)
$lockFile = "lock_status.txt";
$statusAktif = file_exists($lockFile) ? trim(file_get_contents($lockFile)) : "";

/* --- RESET ANTRIAN HARI INI --- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset'])) {
    mysqli_query($koneksi, "DELETE FROM antriapotek WHERE tanggal='$tanggal'");
    $pesan = "Antrian hari ini berhasil direset.";
}

/* --- CETAK ANTRIAN --- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['jenis']) && !isset($_POST['reset'])) {
    // Jika sedang dalam mode panggil, hentikan
    if ($statusAktif === "panggil") {
        $pesan = "Sedang dalam mode panggilan, tunggu sampai selesai.";
    } else {
        file_put_contents($lockFile, "cetak"); // aktifkan mode cetak
        $jenis = $_POST['jenis'];

        $qLast = mysqli_query($koneksi, "SELECT antrian FROM antriapotek 
            WHERE tanggal='$tanggal' AND jenis='$jenis'
            ORDER BY antrian DESC LIMIT 1");
        $dLast = mysqli_fetch_assoc($qLast);
        $no_antrian = $dLast ? ((int)$dLast['antrian'] + 1) : 1;

        // Simpan variabel cetak
        $kodeCetak = ($jenis === "nonracikan") ? "A" : "B";
        $jenisCetak = $jenis;

        mysqli_query($koneksi, "INSERT INTO antriapotek (loket, antrian, tanggal, jenis, status)
            VALUES (1, '$no_antrian', '$tanggal', '$jenis', 'menunggu')");

        file_put_contents($lockFile, ""); // reset status
        $pesan = "Nomor $kodeCetak$no_antrian berhasil dicetak.";
    }
}

/* --- PANGGIL ANTRIAN --- */
$aksi  = isset($_GET['aksi']) ? $_GET['aksi'] : '';
$jenis = isset($_GET['jenis']) ? $_GET['jenis'] : '';

if ($aksi == "baru") {
    // Jika sedang mode cetak, jangan boleh panggil
    if ($statusAktif === "cetak") {
        $pesan = "Sedang dalam mode cetak, tunggu proses selesai.";
    } else {
        file_put_contents($lockFile, "panggil");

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

        file_put_contents($lockFile, "");
    }
}

if ($aksi == "ulang") {
    if ($statusAktif === "cetak") {
        $pesan = "Sedang dalam mode cetak, tunggu selesai.";
    } else {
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
}

if ($aksi == "sebelumnya") {
    if ($statusAktif === "cetak") {
        $pesan = "Sedang dalam mode cetak, tunggu selesai.";
    } else {
        $kodeDipilih = isset($_GET['kode']) ? $_GET['kode'] : '';
        if ($kodeDipilih != '') {
            $prefix = substr($kodeDipilih, 0, 1);
            $jenis  = ($prefix == "A") ? "nonracikan" : "racikan";

            file_put_contents("current_display.txt", $kodeDipilih."|".$jenis."|".date("Y-m-d H:i:s"));
            $pesan = "Nomor $kodeDipilih dipanggil ulang (sebelumnya).";
        } else {
            $pesan = "Belum memilih nomor sebelumnya.";
        }
    }
}

/* --- Ambil data terakhir --- */
$qNon = mysqli_query($koneksi, "SELECT antrian FROM antriapotek 
    WHERE tanggal='$tanggal' AND jenis='nonracikan' ORDER BY antrian DESC LIMIT 1");
$dNon = mysqli_fetch_assoc($qNon);
$lastNon = $dNon ? (int)$dNon['antrian'] : 0;

$qRac = mysqli_query($koneksi, "SELECT antrian FROM antriapotek 
    WHERE tanggal='$tanggal' AND jenis='racikan' ORDER BY antrian DESC LIMIT 1");
$dRac = mysqli_fetch_assoc($qRac);
$lastRac = $dRac ? (int)$dRac['antrian'] : 0;

/* --- Dropdown dipanggil --- */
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
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Antrian Apotek</title>
  <style>
    body { font-family: Arial, sans-serif; background: #f7f9fb; margin: 0; }
    .header { background:#006699; color:#fff; padding:15px; text-align:center; font-size:20px; font-weight:bold; }
    .container { display:flex; justify-content:center; gap:40px; margin:20px; flex-wrap:wrap; }
    .card { background:#fff; border:2px solid #006699; border-radius:10px; width:300px; padding:20px; box-shadow:0 2px 8px rgba(0,0,0,0.1); text-align:center; }
    h2 { margin:10px 0; }
    .nomor { font-size:40px; font-weight:bold; margin:10px 0; }
    .btn { font-size:16px; padding:10px 15px; border:none; border-radius:8px; margin:5px; cursor:pointer; }
    .btn-green { background:#28a745; color:#fff; }
    .btn-blue { background:#007bff; color:#fff; }
    .btn-orange { background:#ff9800; color:#fff; }
  </style>
</head>
<body>
  <div class="header">Antrian Apotek RS Muhammadiyah Mardhatillah</div>
  <div style="text-align:center; margin:10px; font-size:18px;"><?= isset($pesan)?$pesan:"" ?></div>

  <!-- Tombol Reset -->
  <div style="text-align:center; margin-top:15px;">
    <form method="post" onsubmit="return confirm('Yakin reset semua antrian hari ini?')">
      <button type="submit" name="reset" class="btn btn-orange">🔁 Reset Antrian Hari Ini</button>
    </form>
  </div>

  <div class="container">
    <!-- CETAK NON RACIKAN -->
    <div class="card">
      <h2>Non Racikan</h2>
      <div class="nomor">A<?= $lastNon ?></div>
      <form method="post">
        <input type="hidden" name="jenis" value="nonracikan">
        <button type="submit" class="btn btn-green">Cetak</button>
      </form>
      <hr>
      <button class="btn btn-green" onclick="window.location='?aksi=baru&jenis=nonracikan'">Panggil Baru</button>
      <button class="btn btn-orange" onclick="window.location='?aksi=ulang&jenis=nonracikan'">Panggil Ulang</button>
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

    <!-- CETAK RACIKAN -->
    <div class="card">
      <h2>Racikan</h2>
      <div class="nomor">B<?= $lastRac ?></div>
      <form method="post">
        <input type="hidden" name="jenis" value="racikan">
        <button type="submit" class="btn btn-blue">Cetak</button>
      </form>
      <hr>
      <button class="btn btn-blue" onclick="window.location='?aksi=baru&jenis=racikan'">Panggil Baru</button>
      <button class="btn btn-orange" onclick="window.location='?aksi=ulang&jenis=racikan'">Panggil Ulang</button>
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

  <?php if ($no_antrian && isset($kodeCetak)): ?>
  <script>
window.onload = function () {
    // Buat iframe tersembunyi
    var printFrame = document.createElement("iframe");
    printFrame.style.position = "absolute";
    printFrame.style.width = "0px";
    printFrame.style.height = "0px";
    printFrame.style.border = "none";
    document.body.appendChild(printFrame);

    var doc = printFrame.contentWindow.document;
    doc.open();
    doc.write(`
        <html>
        <head>
          <style>
            @page { size: 58mm auto; margin: 0; }
            body { 
              font-family: monospace; 
              font-size:14px; 
              width:58mm; 
              margin:0; 
              padding:5px; 
              text-align:center; 
            }
            h3 { margin:0; font-size:16px; }
            h1 { font-size:50px; margin:10px 0; }
            .line { border-top:1px dashed #000; margin:8px 0; }
          </style>
        </head>
        <body onload="window.print();">
          <h3>RS Muhammadiyah</h3>
          <h3>Mardhatillah</h3>
          <div class="line"></div>
          <p>Jenis : <?= $jenisCetak ?></p>
          <p>Nomor</p>
          <h1><?= $kodeCetak.$no_antrian ?></h1>
          <p>Tanggal : <?= $tanggal ?></p>
          <div class="line"></div>
          <p>Harap menunggu panggilan...</p>
        </body>
        </html>
    `);
    doc.close();
};
</script>
  <?php endif; ?>
</body>
</html>
