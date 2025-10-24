<?php
include "koneksi.php";

// Ambil antrian terakhir Non Racikan
$sql = "SELECT antrian FROM antriapotek WHERE jenis='nonracikan' AND status='dipanggil' ORDER BY id DESC LIMIT 1";
$q1  = mysqli_query($koneksi, $sql);
$r1  = mysqli_fetch_assoc($q1);
$nonracikan = $r1 ? "A".$r1['antrian'] : "-";

// Ambil antrian terakhir Racikan
$sql = "SELECT antrian FROM antriapotek WHERE jenis='racikan' AND status='dipanggil' ORDER BY id DESC LIMIT 1";
$q2  = mysqli_query($koneksi, $sql);
$r2  = mysqli_fetch_assoc($q2);
$racikan = $r2 ? "B".$r2['antrian'] : "-";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Display Antrian Farmasi</title>
    <style>
        body {
            margin:0; 
            font-family: 'Segoe UI', Tahoma, sans-serif; 
            background: linear-gradient(135deg, #007bff, #28a745);
            color:#333;
            height: 100vh;
            display: flex;
            flex-direction: column;
            cursor: pointer;
        }
        header {
            background:#006400;
            color:#fff;
            text-align:center;
            padding:15px;
            font-size:28px;
            font-weight:bold;
            letter-spacing:1px;
            text-shadow:0 2px 5px rgba(0,0,0,0.6);
        }
        main {
            flex:1;
            display:grid;
            grid-template-columns: 1fr 1fr;
            grid-template-rows: 2fr 1fr;
            gap: 20px;
            padding: 20px;
            box-sizing: border-box;
        }
        footer {
            background:#006400;
            color:#fff;
            padding:10px;
        }
        footer marquee {
            font-size:18px;
            font-weight:bold;
        }
        .clock {
            position:absolute;
            top:20px;
            right:30px;
            font-size:20px;
            font-weight:bold;
            color:#fff;
            text-shadow:0 2px 5px rgba(0,0,0,0.6);
        }
        .card {
            border-radius: 20px;
            background:#fff;
            box-shadow: 0 8px 20px rgba(0,0,0,0.3);
            display:flex;
            flex-direction:column;
            justify-content:center;
            align-items:center;
            padding:20px;
            text-align:center;
            transition: transform 0.3s ease;
        }
        .card:hover { transform: translateY(-6px); }
        .header-card {
            font-size: 26px;
            font-weight: bold;
            margin-bottom: 15px;
            color:#444;
        }
        .number {
            font-size: 80px;
            font-weight: bold;
            margin: 10px 0;
            animation: pop 0.6s ease;
        }
        
        #antrianTampil {
    font-size: 250px; /* lebih besar dari 80px */
    color: #d9534f;   /* opsional, warna merah biar beda */
}


        @keyframes pop {
            0% { transform: scale(0.5); opacity:0; }
            80% { transform: scale(1.1); opacity:1; }
            100% { transform: scale(1); }
        }
        .green .number, .green .header-card { color:#28a745; }
        .blue .number, .blue .header-card { color:#007bff; }
        .video-box iframe {
            width:100%; height:100%; border:none; border-radius: 15px;
        }
    </style>
</head>
<body onclick="initTTS()">

<header>
    FARMASI RUMAH SAKIT MUHAMMADIYAH MARDHATILLAH
</header>

<div class="clock" id="clock"></div>

<main>
    <!-- Kiri Atas: Antrian sedang tampil -->
    <div class="card red">
        <div class="header-card">No Antrian Yang Dipanggil</div>
        <div id="antrianTampil" class="antrianTampil">-</div>
    </div>

    <!-- Kanan Atas: Video -->
    <div class="card video-box">
        <div class="header-card"></div>
        <iframe src="https://www.youtube.com/embed/fPHNwQ7bst4?autoplay=1&mute=1&loop=1&playlist=fPHNwQ7bst4"></iframe>
    </div>

    <!-- Kiri Bawah: Non Racikan -->
    <div class="card green">
        <div class="header-card">No Antrian Non Racikan</div>
        <div id="nonracikan" class="number"><?php echo $nonracikan; ?></div>
    </div>

    <!-- Kanan Bawah: Racikan -->
    <div class="card blue">
        <div class="header-card">No Antrian Racikan</div>
        <div id="racikan" class="number"><?php echo $racikan; ?></div>
    </div>
</main>

<footer>
    <marquee behavior="scroll" direction="left">
        Selamat datang di FARMASI Rumah Sakit Muhammadiyah Mardhatillah | Terima kasih atas kepercayaan Anda | Harap antri dan tertib 
    </marquee>
</footer>

<script>
let lastTampil = "-";
let lastNon = "<?php echo $nonracikan; ?>";
let lastRac = "<?php echo $racikan; ?>";
let ttsReady = false;
let voices = [];

// Ambil daftar voice
speechSynthesis.onvoiceschanged = () => {
    voices = speechSynthesis.getVoices();
};

// Jam digital
function updateClock(){
    let now = new Date();
    let jam = String(now.getHours()).padStart(2,"0");
    let mnt = String(now.getMinutes()).padStart(2,"0");
    let dtk = String(now.getSeconds()).padStart(2,"0");
    document.getElementById("clock").textContent = jam+":"+mnt+":"+dtk;
}
setInterval(updateClock, 1000); updateClock();

// Aktifkan TTS
function initTTS(){
    speak("Display antrian farmasi aktif");
    ttsReady = true;
    document.body.removeAttribute("onclick");
}

// Fungsi bicara
function speak(text){
    if(!ttsReady) return;
    window.speechSynthesis.cancel();
    let msg = new SpeechSynthesisUtterance(text);
    msg.rate = 0.9;
    msg.volume = 1; // Nilai volume: 0.0 (paling pelan) sampai 1.0 (paling keras)
    let voice = voices.find(v => v.name.includes("Google Bahasa Indonesia"));
    if(!voice) voice = voices.find(v => v.lang === "id-ID");
    if(!voice && voices.length > 0) voice = voices[0];
    if(voice) msg.voice = voice;

    window.speechSynthesis.speak(msg);
}

// Animasi nomor
function playAnim(id, text){
    let el = document.getElementById(id);
    el.textContent = text;
    el.style.animation = "none";
    void el.offsetWidth;
    el.style.animation = "pop 0.6s ease";
}

// Simpan juga lastTimestamp
let lastTimestamp = "";

function cekUpdate(){
    fetch("current_display.txt?rand=" + Math.random())
    .then(res => res.text())
    .then(data => {
        let lines = data.trim().split("|");
        if(lines.length >= 3){
            let kode = lines[0];
            let jenis = lines[1];
            let waktu = lines[2];

            // kalau nomor beda ATAU timestamp beda, maka panggil suara
            if(kode !== lastTampil || waktu !== lastTimestamp){
                lastTampil = kode;
                lastTimestamp = waktu;

                playAnim("antrianTampil", kode);
                // >>> di sini kita paksa semua ke Loket Obat
                speak("Nomor antrian " + kode + ", silakan ke loket Obat");
            }

            // update bawah (tetap pisah racikan & nonracikan)
            if(jenis === "nonracikan" && kode !== lastNon){
                lastNon = kode;
                playAnim("nonracikan", kode);
            }
            if(jenis === "racikan" && kode !== lastRac){
                lastRac = kode;
                playAnim("racikan", kode);
            }
        }
    });
}

setInterval(cekUpdate, 3000);

</script>

</body>
</html>
