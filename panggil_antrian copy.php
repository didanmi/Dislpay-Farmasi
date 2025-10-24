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
        $id = $row['id'];
        $nomor = $row['antrian'];
        mysqli_query($koneksi, "UPDATE antriapotek SET status='dipanggil' WHERE id='$id'");

        $prefix = ($jenis == "nonracikan") ? "A" : "B";
        $kode = $prefix . $nomor;

        file_put_contents("current_display.txt", $kode."|".$jenis."|".date("Y-m-d H:i:s"));
        $pesan = "Nomor $kode berhasil dipanggil.";
    } else {
        $pesan = "Tidak ada antrian $jenis.";
    }
}

// --- PANGGIL ULANG (baca dari current_display.txt) ---
if ($aksi == "ulang") {
    if (file_exists("current_display.txt")) {
        $data = file_get_contents("current_display.txt");
        $parts = explode("|", trim($data));

        if (count($parts) >= 2) {
            $kode  = $parts[0];
            $jenis = $parts[1];

            // update timestamp supaya TTS jalan lagi
            file_put_contents("current_display.txt", $kode."|".$jenis."|".date("Y-m-d H:i:s"));
            $pesan = "Nomor $kode dipanggil ulang.";
        } else {
            $pesan = "Format file display tidak valid.";
        }
    } else {
        $pesan = "Belum ada antrian yang dipanggil.";
    }
}

// --- PANGGIL SEBELUMNYA ---
if ($aksi == "sebelumnya") {
    $sql = "SELECT * FROM antriapotek WHERE jenis='$jenis' AND status='dipanggil' ORDER BY id DESC LIMIT 1 OFFSET 1";
    $q   = mysqli_query($koneksi, $sql);
    $row = mysqli_fetch_assoc($q);

    if ($row) {
        $nomor = $row['antrian'];
        $prefix = ($jenis == "nonracikan") ? "A" : "B";
        $kode = $prefix . $nomor;

        file_put_contents("current_display.txt", $kode."|".$jenis."|".date("Y-m-d H:i:s"));
        $pesan = "Nomor $kode dipanggil ulang (sebelumnya).";
    } else {
        $pesan = "Tidak ada antrian sebelumnya untuk $jenis.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Pemanggil Antrian Apotek</title>
  <style>
    body { 
      font-family: Arial, sans-serif; 
      text-align:center; 
      background: linear-gradient(-45deg, #f8f9fa, #e0f7fa, #f1f8e9, #fff3e0);
      background-size: 400% 400%;
      animation: gradientBG 10s ease infinite;
      margin:0;
      height:100vh;
      display:flex;
      flex-direction:column;
      justify-content:center;
      align-items:center;
    }
    h1 { margin:20px; animation: fadeDown 1s ease-out; }
    .pesan { margin:10px; font-size:18px; color:#333; }
    .container { 
      display:flex; 
      justify-content:center; 
      gap:40px; 
      margin-top:30px; 
    }
    .card {
      width:300px; padding:30px; border:2px solid #333; border-radius:15px;
      background:#fff; box-shadow:0 4px 12px rgba(0,0,0,0.2);
    }
    button {
      font-size:16px; padding:10px 18px; border:none; border-radius:8px;
      cursor:pointer; color:#fff; margin:5px;
      box-shadow:0 4px 6px rgba(0,0,0,0.2);
    }
    .btn-green { background:#28a745; }
    .btn-blue { background:#007bff; }
    .btn-orange { background:#ff9800; }
    .btn-red { background:#e91e63; }
    button:hover {
      transform: scale(1.05);
      box-shadow:0 6px 12px rgba(0,0,0,0.3);
    }
    @keyframes gradientBG {
      0% {background-position:0% 50%;}
      50% {background-position:100% 50%;}
      100% {background-position:0% 50%;}
    }
    @keyframes fadeDown {
      from {transform: translateY(-20px); opacity:0;}
      to {transform: translateY(0); opacity:1;}
    }
  </style>
</head>
<body>
  <h1>Pemanggil Antrian Apotek</h1>
  <div class="pesan"><?= isset($pesan) ? $pesan : "" ?></div>
  <div class="container">
    <div class="card">
      <h2>Non Racikan</h2>
      <button class="btn-green" onclick="window.location='?aksi=baru&jenis=nonracikan'">Panggil Baru</button>
      <button class="btn-orange" onclick="window.location='?aksi=ulang&jenis=nonracikan'">Panggil Ulang</button>
      <button class="btn-red" onclick="window.location='?aksi=sebelumnya&jenis=nonracikan'">Panggil Sebelumnya</button>
    </div>
    <div class="card">
      <h2>Racikan</h2>
      <button class="btn-blue" onclick="window.location='?aksi=baru&jenis=racikan'">Panggil Baru</button>
      <button class="btn-orange" onclick="window.location='?aksi=ulang&jenis=racikan'">Panggil Ulang</button>
      <button class="btn-red" onclick="window.location='?aksi=sebelumnya&jenis=racikan'">Panggil Sebelumnya</button>
    </div>
  </div>
</body>
</html>
