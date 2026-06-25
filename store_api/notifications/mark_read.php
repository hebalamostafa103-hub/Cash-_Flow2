<?php

header("Content-Type: application/json; charset=UTF-8");

require_once "../config/db.php";

$input = json_decode(
    file_get_contents("php://input"),
    true
);

$id = intval(
    $input["id"] ?? 0
);

if ($id <= 0) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid notification id"
    ]);

    exit;
}

try {

    $stmt = $conn->prepare("
        UPDATE notifications
        SET is_read = 1
        WHERE id = :id
    ");

    $stmt->execute([
        ":id" => $id
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Notification marked as read"
    ]);

} catch (Exception $e) {

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}