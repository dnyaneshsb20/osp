<?php
session_start();
require_once __DIR__ . '/../db.php';

// Must be logged in to adjust stock
if (!isset($_SESSION['user'])) {
    die("Access Denied");
}

// Include sidebar
include '../sidebar.php';

$error = "";
$success = "";

// Load products
$products = $conn->query("SELECT id, name, sku FROM products ORDER BY name")->fetchAll();

// Load warehouses
$warehouses = $conn->query("SELECT id, name FROM warehouses ORDER BY name")->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $product_id = $_POST['product_id'] ?? "";
    $warehouse_id = $_POST['warehouse_id'] ?? "";
    $new_qty = (int)($_POST['new_qty'] ?? -1);
    $created_by = $_SESSION['user']['id'];

    if ($product_id === "" || $warehouse_id === "" || $new_qty < 0) {
        $error = "All fields are required. Quantity must be 0 or higher.";
    } else {
        try {
            // Get current stock
            $check = $conn->prepare("
                SELECT qty FROM stock_location
                WHERE product_id = :pid AND warehouse_id = :wid
            ");
            $check->execute([':pid' => $product_id, ':wid' => $warehouse_id]);
            $row = $check->fetch();

            $current_qty = $row ? (int)$row['qty'] : 0;
            $difference = $new_qty - $current_qty;

            // INSERT adjustment into stock_moves
            // We record the 'difference' so history shows +5 or -2, but the result sets the absolute value.
            $stmt = $conn->prepare("
                INSERT INTO stock_moves
                (type, product_id, qty, from_warehouse, to_warehouse, created_by, notes)
                VALUES ('adjustment', :pid, :diff, :wid, :wid, :cb, 'Manual Stock Correction')
            ");
            $stmt->execute([
                ':pid' => $product_id,
                ':diff' => $difference,
                ':wid' => $warehouse_id,
                ':cb' => $created_by
            ]);

            // Update stock_location
            if ($row) {
                // update existing
                $update = $conn->prepare("
                    UPDATE stock_location SET qty = :q WHERE product_id = :pid AND warehouse_id = :wid
                ");
                $update->execute([
                    ':q' => $new_qty,
                    ':pid' => $product_id,
                    ':wid' => $warehouse_id
                ]);
            } else {
                // create new stock row
                $insert = $conn->prepare("
                    INSERT INTO stock_location (product_id, warehouse_id, qty)
                    VALUES (:pid, :wid, :q)
                ");
                $insert->execute([
                    ':pid' => $product_id,
                    ':wid' => $warehouse_id,
                    ':q' => $new_qty
                ]);
            }

            $success = "Stock count updated successfully.";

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
    <title>Stock Adjustment - StockMaster</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-sans text-slate-800">

<div class="ml-64 p-10 transition-all duration-300">

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Stock Adjustment</h1>
            <p class="text-slate-500 text-sm">Correct inventory discrepancies based on physical counts.</p>
        </div>
        
        <a href="../index.php" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-800 transition shadow-sm font-medium text-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Dashboard
        </a>
    </div>

    <?php if ($error): ?>
        <div class="max-w-3xl bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-r shadow-sm mb-6 flex items-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <?= $error ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="max-w-3xl bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded-r shadow-sm mb-6 flex items-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            <?= $success ?>
        </div>
    <?php endif; ?>

    <div class="max-w-3xl bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        
        <div class="bg-blue-50 p-4 border-b border-blue-100 flex gap-3">
            <svg class="w-6 h-6 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <div class="text-sm text-blue-800">
                <span class="font-bold">How this works:</span> Select a product and warehouse, then enter the <span class="underline">actual physical quantity</span> you counted. The system will automatically calculate the difference (profit/loss) and update the records.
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
                    <label class="block text-sm font-medium text-slate-700 mb-1">Warehouse</label>
                    <div class="relative">
                        <select name="warehouse_id" required class="w-full appearance-none border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-slate-700">
                            <option value="">-- Select Warehouse --</option>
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
                    Correct Physical Quantity
                </label>
                <div class="relative">
                    <input type="number" name="new_qty" min="0" required placeholder="0"
                           class="w-full text-lg border border-slate-300 px-4 py-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-800 font-mono">
                    <div class="absolute inset-y-0 right-0 flex items-center pr-4 text-slate-400 text-sm">
                        Units
                    </div>
                </div>
                <p class="text-xs text-slate-500 mt-2">
                    This value will overwrite the current stock level in the database.
                </p>
            </div>

            <div class="pt-4 flex items-center justify-end">
                <button type="submit" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow-sm hover:shadow transition flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    Save & Adjust Stock
                </button>
            </div>

        </form>
    </div>

</div>

</body>
</html>