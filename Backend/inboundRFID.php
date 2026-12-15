<?php
header('Content-Type: application/json');
require 'info.php';

function updateScreen($status, $message, $memberName = null, $bookTitle = null) {
    file_put_contents(__DIR__ . '/kiosk_status.json', json_encode([
        "status"     => $status,
        "message"    => $message,
        "member"     => $memberName,
        "book"       => $bookTitle,
        "updated_at" => time()
    ]));
}

$raw_uid = $_POST['uid'] ?? $_GET['uid'] ?? '';
$uid = strtoupper(str_replace(' ', '', trim($raw_uid)));

if (empty($uid)) {
    echo json_encode(["status" => "error", "message" => "UID tidak diterima"]);
    exit;
}

$sessionFile = __DIR__ . '/active_user.json';
$session = file_exists($sessionFile) ? json_decode(file_get_contents($sessionFile), true) : null;
$sessionActive = ($session && time() <= ($session['expires'] ?? 0));

// 1. Cek apakah UID milik Pemustaka
$stmtUser = $conn->prepare("SELECT Pemustaka_Id, Nama FROM Pemustaka WHERE Pemustaka_Id = ?");
$stmtUser->bind_param("s", $uid);
$stmtUser->execute();
$resUser = $stmtUser->get_result();

if ($user = $resUser->fetch_assoc()) {
    // KASUS A: Sesi member ini SEDANG AKTIF -> Tap kartu member kedua kalinya = STOP / SELESAI PEMINJAMAN
    if ($sessionActive && $session['pemustaka_id'] === $user['Pemustaka_Id']) {
        $totalBuku = $session['books_count'] ?? 0;
        if (file_exists($sessionFile)) {
            unlink($sessionFile);
        }

        $msg = "Sesi peminjaman selesai! Terima kasih, " . $user['Nama'] . " ($totalBuku buku dipinjam).";
        updateScreen("session_ended", $msg, null, null);
        echo json_encode(["status" => "session_ended", "message" => $msg]);
        exit;
    }

    // KASUS B: Ada member LAIN yang masih aktif dan belum menutup sesi
    if ($sessionActive && $session['pemustaka_id'] !== $user['Pemustaka_Id']) {
        $msg = "Sesi " . $session['nama'] . " masih aktif! Harap " . $session['nama'] . " tap kartunya dulu untuk mengakhiri.";
        updateScreen("busy_member", $msg, $session['nama'], null);
        echo json_encode(["status" => "busy_member", "message" => $msg]);
        exit;
    }

    // KASUS C: Belum ada sesi aktif -> MULAI SESI PEMINJAMAN
    $msg = "Halo " . $user['Nama'] . "! Silakan tempelkan tag buku. (Tap kartu Anda lagi jika sudah selesai).";
    file_put_contents($sessionFile, json_encode([
        "pemustaka_id" => $user['Pemustaka_Id'],
        "nama"         => $user['Nama'],
        "books_count"  => 0,
        "expires"      => time() + 300
    ]));

    updateScreen("member_ok", $msg, $user['Nama'], null);
    echo json_encode(["status" => "member_ok", "message" => $msg]);
    exit;
}

// 2. Cek apakah UID milik Buku
$stmtBook = $conn->prepare("SELECT Buku_Id, Judul, Status FROM Buku WHERE Buku_Id = ?");
$stmtBook->bind_param("s", $uid);
$stmtBook->execute();
$resBook = $stmtBook->get_result();

if ($book = $resBook->fetch_assoc()) {
    // Wajib tap kartu member terlebih dahulu sebelum memindai buku
    if (!$sessionActive) {
        $msg = "Tempelkan kartu anggota Anda dulu sebelum memindai buku '" . $book['Judul'] . "'!";
        updateScreen("need_member", $msg, null, $book['Judul']);
        echo json_encode(["status" => "need_member", "message" => $msg]);
        exit;
    }

    // Jika buku sedang 'Dipinjam' -> Tolak peminjaman (pengembalian diurus bagian lain)
    if ($book['Status'] === 'Dipinjam') {
        $msg = "Buku '" . $book['Judul'] . "' sedang DIPINJAM! Silakan proses pengembalian di bagian pengembalian terlebih dahulu.";
        updateScreen("already_borrowed", $msg, $session['nama'], $book['Judul']);
        echo json_encode(["status" => "already_borrowed", "message" => $msg]);
        exit;
    }

    // Perpanjang waktu sesi & tambah hitungan buku yang berhasil dipinjam
    $session['books_count'] = ($session['books_count'] ?? 0) + 1;
    $session['expires'] = time() + 300;
    file_put_contents($sessionFile, json_encode($session));

    // Catat PEMINJAMAN baru
    $pemustaka_id = $session['pemustaka_id'];
    $ins = $conn->prepare("INSERT INTO Peminjaman (Buku_Id, Pemustaka_Id, Status) VALUES (?, ?, 'Dipinjam')");
    $ins->bind_param("ss", $uid, $pemustaka_id);
    $ins->execute();

    $conn->query("UPDATE Buku SET Status = 'Dipinjam' WHERE Buku_Id = '$uid'");

    $msg = "Buku '" . $book['Judul'] . "' berhasil dipinjam! Tap buku lain atau tap kartu " . $session['nama'] . " untuk STOP.";
    updateScreen("borrowed", $msg, $session['nama'], $book['Judul']);
    echo json_encode(["status" => "borrowed", "message" => $msg]);
    exit;
}

// 3. UID tidak terdaftar
$msg = "Kartu/Tag ($uid) belum terdaftar di database.";
updateScreen("unknown", $msg, $sessionActive ? $session['nama'] : null, null);
echo json_encode(["status" => "unknown", "uid" => $uid, "message" => $msg]);
?>