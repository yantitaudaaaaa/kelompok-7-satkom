<?php
require_once 'koneksi.php';

if (!isset($conn) || !($conn instanceof mysqli) || $conn->connect_errno) {
    die("Koneksi database gagal: " . ($conn->connect_error ?? 'Objek $conn tidak ditemukan'));
}

// Pastikan kolom username UNIQUE dan password VARCHAR(255) agar hash tidak terpotong
try {
    $conn->query("ALTER TABLE users MODIFY COLUMN password VARCHAR(255) NOT NULL");
} catch (mysqli_sql_exception $e) {
    // abaikan
}
try {
    $conn->query("ALTER TABLE users ADD UNIQUE KEY uq_username (username)");
} catch (mysqli_sql_exception $e) {
    // kunci sudah ada, aman diabaikan
}
$akun_list = [
    ['Administrator Utama', 'admin', 'admin123', 'admin'],
    ['Operator Gedung', 'operator', 'operator123', 'operator'],
    ['Pimpinan Fakultas', 'pimpinan', 'pimpinan123', 'pimpinan'],
    ['Admin Baru', 'Admin_Baru', 'admin12345678', 'admin']
];

$stmt = $conn->prepare("INSERT INTO users (nama_lengkap, username, password, peran)
                        VALUES (?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE
                        password = VALUES(password),
                        nama_lengkap = VALUES(nama_lengkap),
                        peran = VALUES(peran)");

if (!$stmt) {
    die("Gagal prepare query: " . $conn->error);
}

foreach ($akun_list as $akun) {
    $nama     = $akun[0];
    $username = $akun[1];
    $hash     = password_hash($akun[2], PASSWORD_DEFAULT);
    $peran    = $akun[3];

    $stmt->bind_param("ssss", $nama, $username, $hash, $peran);
    if (!$stmt->execute()) {
        die("Gagal menyimpan user ($username): " . $stmt->error);
    }
}

$stmt->close();
$conn->close();

echo "<h3>Berhasil! Password admin, operator, dan pimpinan telah diperbarui dengan hash yang valid.</h3>";
echo "<p><a href='../pages/auth/login.php'>Klik di sini untuk kembali ke halaman Login</a></p>";
?>