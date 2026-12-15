<?php
$conn = new mysqli("localhost", "root", "", "db_perpustakaan");
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(["status" => "error", "message" => "Koneksi database gagal"]));
}
?>