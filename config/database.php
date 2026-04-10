<?php
$host = "localhost";
$user = "root";
$password = "";
$db = "chanasassurance_db";

$conn = new mysqli($host, $user, $password, $db);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Connexion DB échouée: ' . $conn->connect_error]));
}

$conn->set_charset("utf8mb4");

function sanitize($conn, $data) {
    return $conn->real_escape_string(trim($data));
}

function generateNumero($prefix) {
    return $prefix . '-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}
?>
