<?php

header("Content-Type: application/json");

$conn = new mysqli("localhost", "root", "", "store_app");

if ($conn->connect_error) {
    die(json_encode([
        "success" => false,
        "message" => "Database connection failed"
    ]));
}

$data = json_decode(file_get_contents("php://input"), true);

$productId = intval($data["product_id"] ?? 0);
$userId = intval($data["user_id"] ?? 0);

if ($productId <= 0 || $userId <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid data"
    ]);
    exit;
}

$stmt = $conn->prepare(
    "DELETE FROM products WHERE id = ? AND user_id = ?"
);

$stmt->bind_param("ii", $productId, $userId);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Product deleted"
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Delete failed"
    ]);
}

$stmt->close();
$conn->close();