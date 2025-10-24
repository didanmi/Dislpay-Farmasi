<?php
include "koneksi.php";
date_default_timezone_set("Asia/Jakarta");

/* ===== CONFIG PRINT ===== */
$printMode = "auto"; // opsi: "auto" atau "manual"
/* ======================== */

$tanggal = date("Y-m-d");
$jenis   = isset($_POST['jenis']) ? $_POST['jenis'] : null;
$no_antrian = null;
$kode = null;

/* Jika tombol CETAK ditekan */
if ($jenis) {
    $qLast = mysqli_query($koneksi, "SELECT antrian FROM antriapotek 
        WHERE tanggal='$tanggal' AND jenis='$jenis'
        ORDER BY antrian DESC LIMIT 1");
    $dLast = mysqli_fetch_assoc($qLast);
    $no_antrian = $dLast ? ((int)$dLast['antrian'] + 1) : 1;
    $kode = ($jenis === "nonracikan") ? "A" : "B";

    mysqli_query($koneksi, "INSERT INTO antriapotek (loket, antrian, tanggal, jenis)
        VALUES (1, '$no_antrian', '$tanggal', '$jenis')");
}

/* Tampilkan nomor terakhir */
$qNon = mysqli_query($koneksi, "SELECT antrian FROM antriapotek 
    WHERE tanggal='$tanggal' AND jenis='nonracikan' ORDER BY antrian DESC LIMIT 1");
$dNon = mysqli_fetch_assoc($qNon);
$lastNon = $dNon ? (int)$dNon['antrian'] : 0;

$qRac = mysqli_query($koneksi, "SELECT antrian FROM antriapotek 
    WHERE tanggal='$tanggal' AND jenis='racikan' ORDER BY antrian DESC LIMIT 1");
$dRac = mysqli_fetch_assoc($qRac);
$lastRac = $dRac ? (int)$dRac['antrian'] : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Antrian Loket Farmasi</title>
    <style>
        body { font-family: Arial, sans-serif; background: #eaf4fb; margin: 0; }
        .header { background: #006699; color: #fff; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .container { display: flex; gap: 20px; margin: 30px; }
        .card { flex: 1; background: #fff; border: 3px solid #006699; border-radius: 8px; padding: 30px 0 0 0; text-align: center; box-shadow: 0 2px 8px #0001; }
        .card.nonracikan { border-color: #119c3f; }
        .card.racikan { border-color: #0057b8; }
        .card h2 { margin-bottom: 20px; font-size: 2em; font-weight: bold; }
        .card.nonracikan h2 { color: #119c3f; }
        .card.racikan h2 { color: #0057b8; }
        .nomor { font-size: 7em; font-weight: bold; margin: 30px 0; }
        .card.nonracikan .nomor { color: #119c3f; }
        .card.racikan .nomor { color: #0057b8; }
        .cetak-btn { display: flex; align-items: center; justify-content: center; font-size: 2em; font-weight: bold; background: #119c3f; color: #fff; border: none; border-radius: 0 0 8px 8px; padding: 20px 0; width: 100%; cursor: pointer; }
        .card.racikan .cetak-btn { background: #0057b8; }
        .cetak-btn img { width: 40px; margin-right: 15px; }
        #print-area { display: none; }
    </style>
</head>
<body>
    <div class="header">
        <div><b>RS Muhammadiyah Mardhatillah</b></div>
        <div id="clock"></div>
    </div>

    <div class="container">
        <!-- Non Racikan -->
        <div class="card nonracikan">
            <h2>Nomor Non Racikan</h2>
            <div class="nomor"><?= "A" . $lastNon ?></div>
            <form method="post">
                <input type="hidden" name="jenis" value="nonracikan">
                <button type="submit" class="cetak-btn">
                    <img src="https://img.icons8.com/fluency/48/print.png"/> CETAK
                </button>
            </form>
        </div>

        <!-- Racikan -->
        <div class="card racikan">
            <h2>Nomor Racikan</h2>
            <div class="nomor"><?= "B" . $lastRac ?></div>
            <form method="post">
                <input type="hidden" name="jenis" value="racikan">
                <button type="submit" class="cetak-btn">
                    <img src="https://img.icons8.com/fluency/48/print.png"/> CETAK
                </button>
            </form>
        </div>
    </div>

    <!-- Area struk -->
    <div id="print-area">
        <h3>RS Muhammadiyah</h3>
        <h3>Mardhatillah</h3>
        <div class="line"></div>
        <p>Jenis&nbsp;&nbsp;: <?= $jenis ?></p>
        <p>Nomor</p>
        <h1 style="text-align:center; font-size:50px; margin:10px 0;"><?= $kode . $no_antrian ?></h1>
        <p>Tanggal : <?= $tanggal ?></p>
        <div class="line"></div>
        <p style="text-align:center;">Harap menunggu panggilan...</p>
    </div>

<script>
    // jam digital
    function updateClock() {
        const now = new Date();
        document.getElementById("clock").innerText =
            now.toLocaleDateString("id-ID") + " " + now.toLocaleTimeString("id-ID");
    }
    setInterval(updateClock, 1000); updateClock();

    <?php if ($jenis && $no_antrian && $kode): ?>
    window.onload = function() {
        var printContent = document.getElementById("print-area").innerHTML;
        var printWindow = window.open("", "PrintWindow", "width=400,height=600");
        printWindow.document.open();
        printWindow.document.write(`
            <html>
            <head>
                <title>Cetak Antrian</title>
                <style>
                    @page { size: 58mm auto; margin: 0; }
                    body { font-family: monospace; font-size: 14px; width: 58mm; margin: 0; padding: 5px; text-align: center; }
                    h3 { margin: 0; font-size: 16px; }
                    h1 { font-size: 50px; margin: 10px 0; }
                    .line { border-top: 1px dashed #000; margin: 8px 0; }
                    p { margin: 3px 0; }
                    button { margin-top: 10px; padding: 8px 20px; font-size: 14px; }
                </style>
            </head>
            <body>
                ${printContent}
                <br>
               
                <script>
                    <?php if ($printMode === "auto"): ?>
                        window.print(); // langsung auto print
                    <?php else: ?>
                        alert("Silakan klik tombol Print Manual untuk mencetak struk.");
                    <?php endif; ?>
                <\/script>
            </body>
            </html>
        `);
        printWindow.document.close();
    };
    <?php endif; ?>
</script>
</body>
</html>
