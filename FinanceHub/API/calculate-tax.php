<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed. Use POST."]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$grossIncome = floatval($data['grossIncome'] ?? 0);
$expenses = floatval($data['expenses'] ?? 0);
$regime = $data['regime'] ?? '';

$netIncome = $grossIncome - $expenses;
$tax = 0;
$rate = 0;

switch ($regime) {
    case 'Simple National':
        if ($grossIncome <= 120000) {
            $rate = 0.06;
        } elseif ($grossIncome <= 240000) {
            $rate = 0.08;
        } else {
            $rate = 0.10;
        }
        $tax = $grossIncome * $rate;
        break;

    case 'Presumed Profit':
        $presumedBase = $grossIncome * 0.32; // general rule: 32% of revenue
        $rate = 0.15;
        $tax = $presumedBase * $rate;
        break;

    case 'Real Profit':
        $realBase = $netIncome;
        $rate = 0.15;
        $tax = max($realBase * $rate, 0); // ensures it won't be negative
        break;

    default:
        http_response_code(400);
        echo json_encode(["error" => "Invalid tax regime."]);
        exit;
}

echo json_encode([
    "netIncome" => round($netIncome, 2),
    "rate" => $rate,
    "tax" => round($tax, 2)
]);