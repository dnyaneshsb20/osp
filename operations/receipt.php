<?php
session_start();
require_once __DIR__ . '/../db.php';

// Check movement ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid ID");
}

$id = (int) $_GET['id'];

// Fetch movement with product/user/warehouse
$stmt = $conn->prepare("
    SELECT m.*, p.name AS product_name, p.sku AS product_sku,
           u.name AS user_name, u.role AS user_role,
           w1.name AS from_wh, w2.name AS to_wh
    FROM stock_moves m
    LEFT JOIN products p ON p.id = m.product_id
    LEFT JOIN users u ON u.id = m.created_by
    LEFT JOIN warehouses w1 ON w1.id = m.from_warehouse
    LEFT JOIN warehouses w2 ON w2.id = m.to_warehouse
    WHERE m.id = :id
    LIMIT 1
");
$stmt->execute([':id' => $id]);
$data = $stmt->fetch();

if (!$data) {
    die("Receipt not found");
}

// Now generate simple PDF using HTML
$filename = "receipt_" . $id . ".pdf";

// PDF headers
header("Content-Type: application/pdf");
header("Content-Disposition: attachment; filename=$filename");

// VERY SIMPLE PDF GENERATION USING HTML + PDF MAGIC
echo "
<html>
    <body>
        <h2 style='text-align:center;'>StockMaster IMS<br>Delivery Receipt</h2>
        <hr>

        <p><b>Movement ID:</b> {$data['id']}</p>
        <p><b>Date:</b> {$data['created_at']}</p>
        <p><b>Type:</b> " . strtoupper($data['type']) . "</p>

        <h3>Product Details</h3>
        <p><b>Name:</b> {$data['product_name']}</p>
        <p><b>SKU:</b> {$data['product_sku']}</p>
        <p><b>Quantity:</b> {$data['qty']}</p>

        <h3>Warehouse Info</h3>
        <p><b>From:</b> " . ($data['from_wh'] ?: '-') . "</p>
        <p><b>To:</b> " . ($data['to_wh'] ?: '-') . "</p>

        <h3>Performed By</h3>
        <p><b>Name:</b> {$data['user_name']}</p>
        <p><b>Role:</b> {$data['user_role']}</p>

        <br><br>
        <hr>
        <p style='text-align:center;'>Thank you for using StockMaster IMS</p>
    </body>
</html>
";
?>
