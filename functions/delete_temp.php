<?php
header('Content-Type: application/json');
require_once "../connection/dbconn.php";

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(["ok" => false, "msg" => "Invalid ID"]);
    exit;
}

$stmt = $conn->prepare("DELETE FROM temp_order WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    echo json_encode(["ok" => true]);
} else {
    echo json_encode(["ok" => false, "msg" => "DB error: " . $conn->error]);
}
