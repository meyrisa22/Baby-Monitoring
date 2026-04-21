<?php
// Koneksi ke database
$host = 'localhost';
$db   = 'monitoring_bayi';
$user = 'root';
$pass = '';
$pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);

// Cek apakah ada request POST yang membawa ID
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = $_POST['id'];

    // Query Hapus (Hard Delete)
    $sql = "DELETE FROM data_bayi WHERE id = :id";
    
    // Jika ingin Soft Delete, ganti baris $sql di atas dengan:
    // $sql = "UPDATE data_bayi SET is_deleted = 1 WHERE id = :id";

    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute(['id' => $id])) {
        echo json_encode(["status" => "success", "message" => "Data berhasil dihapus"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Gagal menghapus data"]);
    }
}
?>