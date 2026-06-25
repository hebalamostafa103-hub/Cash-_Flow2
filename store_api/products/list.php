<?php

header("Content-Type: application/json; charset=UTF-8");

require_once "../config/db.php";
require_once "../helpers/response.php";

$data = json_decode(file_get_contents("php://input"), true);

$userId = intval($data["user_id"] ?? 0);

if ($userId <= 0) {
    response(
        false,
        "User ID is required",
        null,
        400
    );
    exit;
}

try {

    $stmt = $conn->prepare("
        SELECT *
        FROM products
        WHERE user_id = :user_id
        ORDER BY name ASC
    ");

    $stmt->bindValue(":user_id", $userId, PDO::PARAM_INT);

    $stmt->execute();

    response(
        true,
        "Products loaded",
        $stmt->fetchAll(PDO::FETCH_ASSOC)
    );

} catch (Exception $e) {

    response(
        false,
        $e->getMessage(),
        null,
        500
    );
}