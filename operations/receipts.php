<?php
session_start();
require_once __DIR__ . '/../db.php';

// Only logged in users can record receipts
if (!isset($_SESSION['user'])) {
    die("Access Denied");
}

// Include Sidebar
include '../sidebar.php';

$error = "";
$success = "";

// Fetch products
$products = $conn->query("SELECT id, name, sku FROM products ORDER BY name")->fetchAll();

// Fetch warehouses
$warehouses = $conn->query("SELECT id, name FROM warehouses ORDER BY name")->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $product_id = $_POST['product_id'] ?? "";
    $qty = (int)($_POST['qty'] ?? 0);
    $warehouse_id = $_POST['warehouse_id'] ?? "";
    $created_by = $_SESSION['user']['id'];

    if ($product_id === "" || $warehouse_id === "" || $qty <= 0) {
        $error = "All fields are required and quantity must be greater than 0.";
    } else {
        try {
            // Insert into stock_moves (receipt)
            $stmt = $conn->prepare("
                INSERT INTO stock_moves 
                (type, product_id, qty, from_warehouse, to_warehouse, created_by, notes)
                VALUES ('receipt', :pid, :qty, NULL, :wid, :cb, 'Incoming stock')
            ");
            $stmt->execute([
                ':pid' => $product_id,
                ':qty' => $qty,
                ':wid' => $warehouse_id,
                ':cb'  => $created_by
            ]);

            // Update stock_location
            $check = $conn->prepare("
                SELECT id, qty FROM stock_location 
                WHERE product_id = :pid AND warehouse_id = :wid
            ");
            $check->execute([':pid' => $product_id, ':wid' => $warehouse_id]);
            $row = $check->fetch();

            if ($row) {
                // Update existing record
                $newQty = $row['qty'] + $qty;
                $update = $conn->prepare("
                    UPDATE stock_location SET qty = :q WHERE id = :id
                ");
                $update->execute([':q' => $newQty, ':id' => $row['id']]);
            } else {
                // Create new record
                $insert = $conn->prepare("
                    INSERT INTO stock_location (product_id, warehouse_id, qty)
                    VALUES (:pid, :wid, :qty)
                ");
                $insert->execute([
                    ':pid' => $product_id,
                    ':wid' => $warehouse_id,
                    ':qty' => $qty
                ]);
            }

            $success = "Stock receipt recorded successfully.";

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
    <title>Record Receipt - StockMaster</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-sans text-slate-800">

<div class="ml-64 p-10 transition-all duration-300">

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                Record Receipt
                <span class="px-2 py-1 bg-sky-100 text-sky-700 text-xs rounded-full uppercase tracking-wide">Incoming</span>
            </h1>
            <p class="text-slate-500 text-sm">Add new inventory items to a warehouse.</p>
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
        
        <div class="bg-sky-50 p-6 border-b border-sky-100 flex items-center justify-between">
            <div>
                <h3 class="text-sky-900 font-bold">Incoming Goods</h3>
                <p class="text-sky-600 text-xs mt-1">Stock will be added to the selected warehouse.</p>
            </div>
            <div class="bg-white p-2 rounded-full shadow-sm text-sky-500">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 4H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-2m-4-1v8m0 0l3-3m-3 3L9 8m-5 5h2.586a1 1 0 01.707.293l2.414 2.414a1 1 0 00.707.293h3.172a1 1 0 00.707-.293l2.414-2.414a1 1 0 01.707-.293H20"></path></svg>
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
                    <label class="block text-sm font-medium text-slate-700 mb-1">Destination Warehouse</label>
                    <div class="relative">
                        <select name="warehouse_id" required class="w-full appearance-none border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-slate-700">
                            <option value="">-- Select Destination --</option>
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
                    Quantity Received
                </label>
                <div class="relative">
                    <input type="number" name="qty" min="1" required placeholder="0"
                           class="w-full text-lg border border-slate-300 px-4 py-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-800 font-mono">
                    <div class="absolute inset-y-0 right-0 flex items-center pr-4 text-slate-400 text-sm">
                        + Units
                    </div>
                </div>
                <p class="text-xs text-slate-500 mt-2">
                    Verify quantity against the delivery note.
                </p>
            </div>

            <div class="pt-4 flex items-center justify-end">
                <button type="submit" class="px-6 py-3 bg-sky-600 hover:bg-sky-700 text-white font-medium rounded-lg shadow-sm hover:shadow transition flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    Add to Inventory
                </button>
            </div>

        </form>
    </div>

</div>

</body>
</html>