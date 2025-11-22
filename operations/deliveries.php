<?php
session_start();
require_once __DIR__ . '/../db.php';

// Must be logged in
if (!isset($_SESSION['user'])) {
    die("Access Denied");
}

// Include Sidebar
include '../sidebar.php';

$error = "";
$success = "";
$moveId = null; // To store the ID for the receipt link

// Products list
$products = $conn->query("SELECT id, name, sku FROM products ORDER BY name")->fetchAll();

// Warehouses list
$warehouses = $conn->query("SELECT id, name FROM warehouses ORDER BY name")->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $product_id = $_POST['product_id'] ?? "";
    $warehouse_id = $_POST['warehouse_id'] ?? "";
    $qty = (int)($_POST['qty'] ?? 0);
    $created_by = $_SESSION['user']['id'];

    if ($product_id === "" || $warehouse_id === "" || $qty <= 0) {
        $error = "All fields are required and quantity must be greater than 0.";
    } else {
        try {
            // Check available stock
            $check = $conn->prepare("
                SELECT qty FROM stock_location
                WHERE product_id = :pid AND warehouse_id = :wid
                LIMIT 1
            ");
            $check->execute([':pid' => $product_id, ':wid' => $warehouse_id]);
            $row = $check->fetch();

            if (!$row || $row['qty'] < $qty) {
                // Formatting the error to show current stock
                $current = $row ? $row['qty'] : 0;
                $error = "Insufficient Stock! You are trying to send <b>$qty</b>, but only <b>$current</b> are available at this location.";
            } else {

                // Add to stock_moves (delivery)
                $stmt = $conn->prepare("
                    INSERT INTO stock_moves
                    (type, product_id, qty, from_warehouse, to_warehouse, created_by, notes)
                    VALUES ('delivery', :pid, :qty, :wid, NULL, :cb, 'Outgoing stock')
                ");
                $stmt->execute([
                    ':pid' => $product_id,
                    ':qty' => $qty,
                    ':wid' => $warehouse_id,
                    ':cb'  => $created_by
                ]);

                // Capture ID for receipt
                $moveId = $conn->lastInsertId();

                // Update stock_location (reduce stock)
                $newQty = $row['qty'] - $qty;

                $update = $conn->prepare("
                    UPDATE stock_location SET qty = :q WHERE product_id = :pid AND warehouse_id = :wid
                ");
                $update->execute([
                    ':q' => $newQty,
                    ':pid' => $product_id,
                    ':wid' => $warehouse_id
                ]);

                $success = "Delivery recorded successfully.";
            }

        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Delivery - StockMaster</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-sans text-slate-800">

<div class="ml-64 p-10 transition-all duration-300">

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                Record Delivery
                <span class="px-2 py-1 bg-indigo-100 text-indigo-700 text-xs rounded-full uppercase tracking-wide">Outgoing</span>
            </h1>
            <p class="text-slate-500 text-sm">Process sales shipments and reduce inventory levels.</p>
        </div>
        
        <a href="../index.php" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-800 transition shadow-sm font-medium text-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Dashboard
        </a>
    </div>

    <?php if ($error): ?>
        <div class="max-w-3xl bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-r shadow-sm mb-6 flex items-center gap-3">
            <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <div><?= $error ?></div>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="max-w-3xl bg-green-50 border-l-4 border-green-500 text-green-700 p-6 rounded-r shadow-sm mb-6">
            <div class="flex items-center gap-3 mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <span class="font-bold text-lg">Delivery Recorded!</span>
            </div>
            <p class="mb-4">The stock levels have been updated securely.</p>
            
            <?php if($moveId): ?>
                <a href="receipt.php?id=<?= $moveId ?>" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition shadow-sm font-medium text-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    Download Receipt (PDF)
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="max-w-3xl bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        
        <div class="bg-indigo-50 p-6 border-b border-indigo-100 flex items-center justify-between">
            <div>
                <h3 class="text-indigo-900 font-bold">Shipment Details</h3>
                <p class="text-indigo-600 text-xs mt-1">Items will be deducted from the selected warehouse.</p>
            </div>
            <div class="bg-white p-2 rounded-full shadow-sm text-indigo-500">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"></path></svg>
            </div>
        </div>

        <form method="POST" class="p-8 space-y-8">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Product</label>
                    <div class="relative">
                        <select name="product_id" required class="w-full appearance-none border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-slate-700">
                            <option value="">-- Select Product --</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?= $p['id'] ?>">
                                    <?= htmlspecialchars($p['name']) ?> (<?= htmlspecialchars($p['sku']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-slate-500">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Source Warehouse</label>
                    <div class="relative">
                        <select name="warehouse_id" required class="w-full appearance-none border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-slate-700">
                            <option value="">-- Select Source --</option>
                            <?php foreach ($warehouses as $w): ?>
                                <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-slate-500">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-slate-50 p-6 rounded-lg border border-slate-200">
                <label class="block text-sm font-bold text-slate-800 mb-2">
                    Quantity to Deliver
                </label>
                <div class="relative">
                    <input type="number" name="qty" min="1" required placeholder="0"
                           class="w-full text-lg border border-slate-300 px-4 py-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-800 font-mono">
                </div>
                <p class="text-xs text-slate-500 mt-2">
                    Ensure this matches the physical count being shipped.
                </p>
            </div>

            <div class="pt-4 flex items-center justify-end">
                <button type="submit" class="px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg shadow-sm hover:shadow transition flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    Confirm Delivery
                </button>
            </div>

        </form>
    </div>

</div>

</body>
</html>