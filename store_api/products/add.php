<?php

header("Content-Type: application/json; charset=UTF-8");

require_once "../config/db.php";

$data = json_decode(file_get_contents("php://input"), true);

$userId = intval($data["user_id"] ?? 0);

$name = trim($data["name"] ?? "");
$quantity = intval($data["quantity"] ?? 0);
$buyPrice = floatval($data["buy_price"] ?? 0);
$sellPrice = floatval($data["sell_price"] ?? 0);

$minimumStock = intval($data["minimum_stock"] ?? 0);
$maximumStock = intval($data["maximum_stock"] ?? 0);

if ($userId <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "User ID is required"
    ]);
    exit;
}

if ($name === "") {
    echo json_encode([
        "success" => false,
        "message" => "اسم المنتج مطلوب"
    ]);
    exit;
}

try {

    $stmt = $conn->prepare("
        INSERT INTO products
        (
            user_id,
            name,
            quantity,
            buy_price,
            sell_price,
            minimum_stock,
            maximum_stock,
            created_at
        )
        VALUES
        (
            :user_id,
            :name,
            :quantity,
            :buy_price,
            :sell_price,
            :minimum_stock,
            :maximum_stock,
            NOW()
        )
    ");

    $stmt->execute([
        ":user_id" => $userId,
        ":name" => $name,
        ":quantity" => $quantity,
        ":buy_price" => $buyPrice,
        ":sell_price" => $sellPrice,
        ":minimum_stock" => $minimumStock,
        ":maximum_stock" => $maximumStock
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Product added successfully"
    ]);

} catch (Exception $e) {

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}