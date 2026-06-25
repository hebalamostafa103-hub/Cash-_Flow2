<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once "../config/db.php";

$input = json_decode(
    file_get_contents("php://input"),
    true
);

$user_id = intval(
    $input["user_id"] ?? 0
);

try {

    $stmt = $conn->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN type='receive' THEN amount ELSE 0 END),0) AS total_received,
            COALESCE(SUM(CASE WHEN type='pay' THEN amount ELSE 0 END),0) AS total_paid,
            COALESCE(SUM(CASE WHEN type='purchase' THEN amount ELSE 0 END),0) AS total_purchases,
            COALESCE(SUM(CASE WHEN type='sale' THEN amount ELSE 0 END),0) AS total_sales
        FROM transactions
        WHERE user_id = :user_id
    ");

    $stmt->execute([
        ":user_id" => $user_id
    ]);

    $totals = $stmt->fetch(PDO::FETCH_ASSOC);

    $cash =
        floatval($totals["total_received"])
        -
        floatval($totals["total_paid"]);

    $inventoryStmt = $conn->prepare("
SELECT
    COALESCE(
        SUM(quantity * buy_price),
        0
    ) AS inventory_value
FROM products
WHERE user_id = :user_id
");

$inventoryStmt->execute([
    ":user_id" => $user_id
]);

$inventoryData =
    $inventoryStmt->fetch(PDO::FETCH_ASSOC);

$inventory =
    floatval(
        $inventoryData["inventory_value"]
    );

    // Financial Health

    if ($cash >= 10000) {
        $health = "Excellent";
    } elseif ($cash >= 5000) {
        $health = "Good";
    } else {
        $health = "Danger";
    }

    // Alerts

$alerts = [];

if ($cash < 1000) {
    $alerts[] = "⚠️ النقدية منخفضة";
}

// المنتجات الأقل من الحد الأدنى

$lowStockStmt = $conn->prepare("
    SELECT
    name,
    quantity,
    minimum_stock
FROM products
WHERE
    user_id = :user_id
    AND quantity < minimum_stock
");

$lowStockStmt->execute([
    ":user_id" => $user_id
]);

$lowStockProducts =
    $lowStockStmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($lowStockProducts as $product) {

    $alerts[] =
        "⚠️ المنتج "
        . $product["name"]
        . " أقل من الحد الأدنى ("
        . $product["quantity"]
        . "/"
        . $product["minimum_stock"]
        . ")";
}

    // Top Debt Client

    $topDebtStmt = $conn->prepare("
        SELECT name, balance
        FROM clients
        WHERE user_id = :user_id
        ORDER BY balance DESC
        LIMIT 1
    ");

    $topDebtStmt->execute([
        ":user_id" => $user_id
    ]);

    $topDebtClient =
        $topDebtStmt->fetch(PDO::FETCH_ASSOC);

    if (!$topDebtClient) {

        $topDebtClient = [
            "name" => "لا يوجد",
            "balance" => 0
        ];

    }

    // Best Client (Most Payments)

$topPaidStmt = $conn->prepare("
    SELECT
        c.name,
        SUM(t.amount) AS balance
    FROM transactions t
    INNER JOIN clients c
        ON c.id = t.party_id
    WHERE
        t.user_id = :user_id
        AND t.party_type = 'client'
        AND t.type = 'receive'
    GROUP BY c.id, c.name
    ORDER BY balance DESC
    LIMIT 1
");

$topPaidStmt->execute([
    ":user_id" => $user_id
]);

$topPaidClient =
    $topPaidStmt->fetch(PDO::FETCH_ASSOC);

if (!$topPaidClient) {

    $topPaidClient = [
        "name" => "لا يوجد",
        "balance" => 0
    ];

}
    // CEO Score

$score = 100;

// Cash

if ($cash < 5000) {
    $score -= 20;
}

// Debt

if (
    isset($topDebtClient["balance"]) &&
    floatval($topDebtClient["balance"]) > 10000
) {
    $score -= 15;
}

// Low Stock

$score -= count($lowStockProducts) * 5;

if ($score < 0) {
    $score = 0;
}

// Risk Level

if ($score >= 80) {
    $riskLevel = "Low Risk";
} elseif ($score >= 60) {
    $riskLevel = "Medium Risk";
} else {
    $riskLevel = "High Risk";
}

    // Recommendations

    $recommendations = [];

    if ($cash < 5000) {
    $recommendations[] =
        "زيادة التحصيل من العملاء";
}

if (count($lowStockProducts) > 0) {
    $recommendations[] =
        "إعادة طلب المنتجات منخفضة المخزون";
}

if (
    floatval($topDebtClient["balance"]) > 10000
) {
    $recommendations[] =
        "متابعة العميل الأعلى مديونية";
}

    echo json_encode([
        "success" => true,
        "data" => [
            
            "financial_health" => $health,
            "ceo_score" => $score,
"risk_level" => $riskLevel,
            "cash" => $cash,
            "inventory" => $inventory,

            "top_debt_client" => $topDebtClient,
            "top_paid_client" => $topPaidClient,

            "alerts" => $alerts,
            "recommendations" => $recommendations
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);

}