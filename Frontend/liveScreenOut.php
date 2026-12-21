<?php
if (isset($_GET['poll'])) {
    header('Content-Type: application/json');
    $backendDir  = __DIR__ . '/../Backend';
    $statusFile  = $backendDir . '/kiosk_status_outbound.json';
    $sessionFile = $backendDir . '/active_user_outbound.json';

    $data    = file_exists($statusFile) ? json_decode(file_get_contents($statusFile), true) : null;
    $session = file_exists($sessionFile) ? json_decode(file_get_contents($sessionFile), true) : null;

    $sessionActive = ($session && time() <= ($session['expires'] ?? 0));

    // Jika tidak ada sesi aktif dan pesan terakhir sudah lebih dari 6 detik -> kembali ke layar awal
    if (!$sessionActive && (!$data || (time() - ($data['updated_at'] ?? 0) > 6))) {
        echo json_encode([
            "status"  => "idle",
            "message" => "Silakan tempelkan Kartu Anggota Anda pada reader RFID untuk pengembalian...",
            "member"  => null
        ]);
        exit;
    }

    // Jika sesi masih aktif setelah 4 detik mengembalikan/gagal -> ingatkan cara STOP sesi
    if ($sessionActive && in_array($data['status'] ?? '', ['returned', 'not_borrowed']) && (time() - $data['updated_at'] > 4)) {
        echo json_encode([
            "status"  => "member_ok",
            "message" => "Halo " . $session['nama'] . "! Tempelkan tag buku berikutnya, atau TAP KARTU MEMBER Anda untuk selesai.",
            "member"  => $session['nama']
        ]);
        exit;
    }

    echo json_encode($data);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kiosk Pengembalian Buku RFID</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #0f172a;
            color: #f8fafc;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .card {
            background: #1e293b;
            border-radius: 16px;
            padding: 40px;
            width: 90%;
            max-width: 560px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
            border: 2px solid #334155;
            transition: all 0.3s ease;
        }
        .badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.5px;
            margin-bottom: 18px;
            background: #334155;
            color: #94a3b8;
        }
        h1 { font-size: 25px; margin: 0 0 14px; line-height: 1.45; }
        p.sub { color: #94a3b8; font-size: 15px; margin: 0; }

        .state-member_ok { border-color: #3b82f6; }
        .state-member_ok .badge { background: #1d4ed8; color: #dbeafe; }

        .state-returned { border-color: #22c55e; }
        .state-returned .badge { background: #15803d; color: #dcfce7; }

        .state-session_ended { border-color: #a855f7; }
        .state-session_ended .badge { background: #7e22ce; color: #f3e8ff; }

        .state-need_member, .state-unknown, .state-busy_member, .state-not_borrowed { border-color: #ef4444; }
        .state-need_member .badge, .state-unknown .badge, .state-busy_member .badge, .state-not_borrowed .badge { background: #b91c1c; color: #fee2e2; }
    </style>
</head>
<body>
    <div id="box" class="card state-idle">
        <div id="badge" class="badge">MENUNGGU KARTU</div>
        <h1 id="message">Silakan tempelkan Kartu Anggota Anda pada reader RFID untuk pengembalian...</h1>
        <p id="sub" class="sub">Sistem Pengembalian Perpustakaan IoT</p>
    </div>

    <script>
        const labels = {
            idle: "MENUNGGU KARTU",
            member_ok: "SESI AKTIF — SCAN BUKU / TAP KARTU UNTUK STOP",
            returned: "PENGEMBALIAN BERHASIL",
            not_borrowed: "BUKU TIDAK SEDANG DIPINJAM",
            session_ended: "SESI PENGEMBALIAN SELESAI",
            busy_member: "SESI ANGGOTA LAIN MASIH AKTIF",
            need_member: "AKSES DITOLAK",
            unknown: "KARTU TIDAK DIKENAL"
        };

        async function checkStatus() {
            try {
                const res = await fetch('liveScreenOut.php?poll=1&t=' + Date.now());
                const data = await res.json();

                const box = document.getElementById('box');
                box.className = 'card state-' + (data.status || 'idle');

                document.getElementById('badge').textContent = labels[data.status] || "STATUS";
                document.getElementById('message').textContent = data.message;
                document.getElementById('sub').textContent = data.member
                    ? "Pemustaka Aktif: " + data.member + " (Tap kartu Anda lagi untuk mengakhiri sesi)"
                    : "Sistem Pengembalian Perpustakaan IoT";
            } catch (e) {
                console.error(e);
            }
        }

        setInterval(checkStatus, 1000);
        checkStatus();
    </script>
</body>
</html>