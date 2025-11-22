<?php
session_start();
require_once __DIR__ . '/../db.php';

// Check login
if (!isset($_SESSION['user'])) {
    die("Access Denied");
}

// Include Sidebar
include '../sidebar.php';

$error = "";
$success = "";

// Load products
$products = $conn->query("SELECT id, name, sku FROM products ORDER BY name")->fetchAll();

// Load warehouses
$warehouses = $conn->query("SELECT id, name FROM warehouses ORDER BY name")->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $product_id = $_POST['product_id'] ?? "";
    $from_wh = $_POST['from_warehouse'] ?? "";
    $to_wh = $_POST['to_warehouse'] ?? "";
    $qty = (int)($_POST['qty'] ?? 0);
    $created_by = $_SESSION['user']['id'];

    if ($product_id === "" || $from_wh === "" || $to_wh === "" || $qty <= 0) {
        $error = "All fields are required, and quantity must be valid.";
    } elseif ($from_wh === $to_wh) {
        $error = "Source and Destination warehouses cannot be the same.";
    } else {
        try {
            // Check available stock in FROM warehouse
            $check = $conn->prepare("
                SELECT qty FROM stock_location
                WHERE product_id = :pid AND warehouse_id = :fromwh
            ");
            $check->execute([':pid' => $product_id, ':fromwh' => $from_wh]);
            $row = $check->fetch();

            if (!$row || $row['qty'] < $qty) {
                $error = "Insufficient stock in the source warehouse. (Available: " . ($row ? $row['qty'] : 0) . ")";
            } else {

                // 1. Record the Move
                $stmt = $conn->prepare("
                    INSERT INTO stock_moves
                    (type, product_id, qty, from_warehouse, to_warehouse, created_by, notes)
                    VALUES ('transfer', :pid, :qty, :fromwh, :towh, :cb, 'Internal Transfer')
                ");
                $stmt->execute([
                    ':pid' => $product_id,
                    ':qty' => $qty,
                    ':fromwh' => $from_wh,
                    ':towh' => $to_wh,
                    ':cb' => $created_by
                ]);

                // 2. Reduce Source
                $new_from_qty = $row['qty'] - $qty;
                $reduce = $conn->prepare("
                    UPDATE stock_location
                    SET qty = :q
                    WHERE product_id = :pid AND warehouse_id = :fromwh
                ");
                $reduce->execute([
                    ':q' => $new_from_qty,
                    ':pid' => $product_id,
                    ':fromwh' => $from_wh
                ]);

                // 3. Increase Destination
                $check2 = $conn->prepare("
                    SELECT id, qty FROM stock_location 
                    WHERE product_id = :pid AND warehouse_id = :towh
                ");
                $check2->execute([':pid' => $product_id, ':towh' => $to_wh]);
                $row2 = $check2->fetch();

                if ($row2) {
                    $new_to_qty = $row2['qty'] + $qty;
                    $update_to = $conn->prepare("UPDATE stock_location SET qty = :q WHERE id = :id");
                    $update_to->execute([':q' => $new_to_qty, ':id' => $row2['id']]);
                } else {
                    $insert_to = $conn->prepare("INSERT INTO stock_location (product_id, warehouse_id, qty) VALUES (:pid, :towh, :qty)");
                    $insert_to->execute([':pid' => $product_id, ':towh' => $to_wh, ':qty' => $qty]);
                }

                $success = "Stock transferred successfully.";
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
    <title>Internal Transfer - StockMaster</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-sans text-slate-800">

<div class="ml-64 p-10 transition-all duration-300">

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                Internal Transfer
                <span class="px-2 py-1 bg-orange-100 text-orange-700 text-xs rounded-full uppercase tracking-wide">Movement</span>
            </h1>
            <p class="text-slate-500 text-sm">Move inventory between warehouses.</p>
        </div>
        
        <a href="../index.php" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-800 transition shadow-sm font-medium text-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Dashboard
        </a>
    </div>

    <?php if ($error): ?>
        <div class="max-w-4xl bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-r shadow-sm mb-6 flex items-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <?= $error ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="max-w-4xl bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded-r shadow-sm mb-6 flex items-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            <?= $success ?>
        </div>
    <?php endif; ?>

    <div class="max-w-4xl bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        
        <div class="bg-orange-50 p-6 border-b border-orange-100 flex items-center justify-between">
            <div>
                <h3 class="text-orange-900 font-bold">Transfer Details</h3>
                <p class="text-orange-600 text-xs mt-1">Source stock will decrease, destination stock will increase.</p>
            </div>
            <div class="bg-white p-2 rounded-full shadow-sm text-orange-500">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
            </div>
        </div>

        <form method="POST" class="p-8 space-y-8">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Product to Move</label>
                    <div class="relative">
                        <select name="product_id" required class="w-full appearance-none border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 bg-white text-slate-700">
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
                    <label class="block text-sm font-medium text-slate-700 mb-1">Quantity</label>
                    <input type="number" name="qty" min="1" required placeholder="0"
                           class="w-full border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 text-slate-800 font-mono">
                </div>
            </div>

            <div class="bg-slate-50 p-6 rounded-xl border border-slate-200">
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wide mb-4">Movement Path</label>
                
                <div class="grid grid-cols-1 md:grid-cols-[1fr_auto_1fr] gap-4 items-center">
                    
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Source (From)</label>
                        <select name="from_warehouse" required class="w-full border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 bg-white">
                            <option value="">-- Select Source --</option>
                            <?php foreach ($warehouses as $w): ?>
                                <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="flex justify-center text-slate-400 pt-6">
                        <svg class="w-8 h-8 transform md:rotate-0 rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Destination (To)</label>
                        <select name="to_warehouse" required class="w-full border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 bg-white">
                            <option value="">-- Select Destination --</option>
                            <?php foreach ($warehouses as $w): ?>
                                <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                </div>
            </div>

            <div class="pt-4 flex items-center justify-end border-t border-slate-100">
                <button type="submit" class="px-6 py-3 bg-orange-600 hover:bg-orange-700 text-white font-medium rounded-lg shadow-sm hover:shadow transition flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                    Confirm Transfer
                </button>
            </div>

        </form>
    </div>

</div>

</body>
</html>