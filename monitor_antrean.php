<?php
require_once 'config.php';
$today = date('Y-m-d');

// API Mode (Jika request AJAX)
if (isset($_GET['api'])) {
    $stmt = $pdo->prepare("SELECT nomor_antrean, poli_tujuan, status FROM antrean WHERE tanggal = ? AND status IN ('dipanggil', 'diperiksa') ORDER BY status = 'dipanggil' DESC, id DESC LIMIT 4");
    $stmt->execute([$today]);
    $data = $stmt->fetchAll();
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitor Antrean - Puskesmas Terpadu</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #f8fafc; }
    </style>
</head>
<body>
    <div class="monitor-container">
        <div class="monitor-header">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <i class="fa-solid fa-hospital-user fa-3x" style="color: var(--primary-color);"></i>
                <div>
                    <h1 style="margin: 0; color: var(--primary-color);">PUSKESMAS TERPADU</h1>
                    <p style="margin: 0; color: var(--text-light); font-size: 1.2rem;">Layanan Kesehatan Masyarakat</p>
                </div>
            </div>
            <div style="text-align: right;">
                <h2 style="margin: 0;" id="jam">00:00:00</h2>
                <p style="margin: 0; color: var(--text-light);"><?= date('l, d F Y') ?></p>
            </div>
        </div>

        <div class="grid-2" style="gap: 2rem;">
            <!-- Antrean Utama (Sedang Dipanggil) -->
            <div class="current-call" id="main-call">
                <h2>NOMOR ANTREAN</h2>
                <div class="number">--</div>
                <div class="poli">Menunggu...</div>
            </div>
            
            <!-- Daftar Antrean Berikutnya / Sedang Diperiksa -->
            <div style="display: flex; flex-direction: column; gap: 1rem;" id="queue-list">
                <!-- Akan diisi via JavaScript -->
            </div>
        </div>
    </div>

    <!-- Audio untuk notifikasi (Bel Ting Tong) -->
    <audio id="tingtong" src="https://assets.mixkit.co/sfx/preview/mixkit-airport-announcement-tone-2866.mp3" preload="auto"></audio>

    <script>
        // Update Jam
        setInterval(() => {
            const now = new Date();
            document.getElementById('jam').innerText = now.toLocaleTimeString('id-ID');
        }, 1000);

        let lastCalledNumber = '';

        function panggilSuara(nomor, poli) {
            const audio = document.getElementById('tingtong');
            audio.play();
            
            audio.onended = () => {
                if ('speechSynthesis' in window) {
                    // Beri jeda sedikit setelah bel
                    setTimeout(() => {
                        const text = `Nomor antrean, ${nomor.split('').join(' ')}, silakan menuju ke ${poli}`;
                        const msg = new SpeechSynthesisUtterance(text);
                        msg.lang = 'id-ID';
                        msg.rate = 0.8; // Bicara sedikit pelan
                        window.speechSynthesis.speak(msg);
                    }, 500);
                }
            };
        }

        // Fetch Data Antrean
        function fetchAntrean() {
            fetch('monitor_antrean.php?api=1')
                .then(res => res.json())
                .then(data => {
                    const mainCall = document.getElementById('main-call');
                    const queueList = document.getElementById('queue-list');
                    
                    if (data.length > 0) {
                        const current = data[0]; // Yang paling atas (dipanggil)
                        
                        // Cek apakah ada antrean baru yang dipanggil
                        if (current.status === 'dipanggil' && current.nomor_antrean !== lastCalledNumber) {
                            lastCalledNumber = current.nomor_antrean;
                            panggilSuara(current.nomor_antrean, current.poli_tujuan);
                        }
                        
                        mainCall.innerHTML = `
                            <h2>${current.status === 'dipanggil' ? 'PANGGILAN KEPADA' : 'SEDANG DILAYANI'}</h2>
                            <div class="number" style="${current.status === 'dipanggil' ? 'color: #fef08a;' : ''}">${current.nomor_antrean}</div>
                            <div class="poli">${current.poli_tujuan.toUpperCase()}</div>
                        `;
                        
                        // Render sisanya
                        let html = '';
                        for(let i=1; i<data.length; i++) {
                            html += `
                                <div class="card" style="display: flex; justify-content: space-between; align-items: center; padding: 1.5rem 2rem; margin-bottom: 0;">
                                    <div>
                                        <p style="margin:0; color: var(--text-light); font-weight:600;">POLI ${data[i].poli_tujuan.toUpperCase()}</p>
                                        <h3 style="margin:0; font-size: 2.5rem; color: var(--primary-color);">${data[i].nomor_antrean}</h3>
                                    </div>
                                    <div class="badge badge-${data[i].status === 'dipanggil' ? 'warning' : 'primary'}" style="font-size: 1rem; padding: 0.5rem 1rem;">
                                        ${data[i].status.toUpperCase()}
                                    </div>
                                </div>
                            `;
                        }
                        queueList.innerHTML = html;
                    } else {
                        mainCall.innerHTML = `
                            <h2>NOMOR ANTREAN</h2>
                            <div class="number">--</div>
                            <div class="poli">Menunggu...</div>
                        `;
                        queueList.innerHTML = '';
                    }
                })
                .catch(err => console.error(err));
        }

        // Fetch tiap 3 detik
        setInterval(fetchAntrean, 3000);
        fetchAntrean();
    </script>
</body>
</html>
