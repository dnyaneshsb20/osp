<?php
session_start();
require_once __DIR__ . '/../db.php';

// Only admin/manager can add product
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin','manager'])) {
    die("Access Denied");
}

// include sidebar
include '../sidebar.php';

// Load warehouses for initial stock
$warehouses = $conn->query("SELECT id, name FROM warehouses ORDER BY name")->fetchAll();

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['name']);
    $sku = trim($_POST['sku']);
    $category = trim($_POST['category']);
    $unit = trim($_POST['unit']);
    $initial_stock = (int)($_POST['initial_stock'] ?? 0);
    $initial_warehouse = $_POST['initial_warehouse'] ?? "";
    $created_by = $_SESSION['user']['id'];

    if ($name === "" || $sku === "") {
        $error = "Name and SKU are required.";
    } else {

        // Upload image
        $imageName = null;
        if (!empty($_FILES['image']['name'])) {
            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $imageName = time() . "." . $ext;
            // Ensure folder exists
            if (!is_dir(__DIR__ . '/../product_images/')) {
                mkdir(__DIR__ . '/../product_images/', 0777, true);
            }
            move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../product_images/' . $imageName);
        }

        try {
            // Insert product
            $stmt = $conn->prepare("
                INSERT INTO products (name, sku, category, unit, image, created_by)
                VALUES (:n,:sku,:c,:u,:img,:cb)
            ");
            $stmt->execute([
                ':n' => $name,
                ':sku' => $sku,
                ':c' => $category,
                ':u' => $unit,
                ':img' => $imageName,
                ':cb' => $created_by
            ]);

            $product_id = $conn->lastInsertId();

            // Optional initial stock
            if ($initial_stock > 0 && $initial_warehouse !== "") {
                // Insert stock row
                $st = $conn->prepare("
                    INSERT INTO stock_location (product_id, warehouse_id, qty)
                    VALUES (:pid,:wid,:q)
                ");
                $st->execute([
                    ':pid' => $product_id,
                    ':wid' => $initial_warehouse,
                    ':q' => $initial_stock
                ]);
            }

            $success = "Product added successfully!";
            // Reset fields if needed, or redirect
        } catch (Exception $e) {
            $error = "DB Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - StockMaster</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-sans text-slate-800">

<div class="ml-64 p-10 transition-all duration-300">

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Create New Product</h1>
            <p class="text-slate-500 text-sm">Add items to your master catalog.</p>
        </div>
        
        <a href="list.php" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-800 transition shadow-sm font-medium text-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to List
        </a>
    </div>

    <?php if($error): ?>
        <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-r shadow-sm mb-6 flex items-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <?= $error ?>
        </div>
    <?php endif; ?>

    <?php if($success): ?>
        <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded-r shadow-sm mb-6 flex items-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            <?= $success ?>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        
        <form method="POST" enctype="multipart/form-data" class="p-8">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">
                
                <div class="space-y-6">
                    <h3 class="text-lg font-semibold text-slate-800 border-b border-slate-100 pb-2">Basic Information</h3>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Product Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" required placeholder="e.g. Wireless Mouse"
                               class="w-full border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition shadow-sm placeholder-slate-400">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">SKU (Stock Keeping Unit) <span class="text-red-500">*</span></label>
                        <input type="text" name="sku" required placeholder="e.g. WM-001"
                               class="w-full border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition shadow-sm placeholder-slate-400">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Category</label>
                        <input type="text" name="category" placeholder="e.g. Electronics"
                               class="w-full border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition shadow-sm placeholder-slate-400">
                    </div>
                </div>

                <div class="space-y-6">
                    <h3 class="text-lg font-semibold text-slate-800 border-b border-slate-100 pb-2">Media & Unit</h3>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Unit of Measure</label>
                        <input type="text" name="unit" placeholder="e.g. pcs, kg, box"
                               class="w-full border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition shadow-sm placeholder-slate-400">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Product Image</label>
                        <div class="flex items-center justify-center w-full">
                            <label for="dropzone-file" class="flex flex-col items-center justify-center w-full h-32 border-2 border-slate-300 border-dashed rounded-lg cursor-pointer bg-slate-50 hover:bg-slate-100 transition">
                                <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                    <svg class="w-8 h-8 mb-2 text-slate-400" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 16">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 13h3a3 3 0 0 0 0-6h-.025A5.56 5.56 0 0 0 16 6.5 5.5 5.5 0 0 0 5.207 5.021C5.137 5.017 5.071 5 5 5a4 4 0 0 0 0 8h2.167M10 15V6m0 0L8 8m2-2 2 2"/>
                                    </svg>
                                    <p class="text-sm text-slate-500"><span class="font-semibold">Click to upload</span> or drag and drop</p>
                                    <p class="text-xs text-slate-400">PNG, JPG or GIF</p>
                                </div>
                                <input id="dropzone-file" type="file" name="image" class="hidden" />
                            </label>
                        </div>
                    </div>
                </div>

            </div>

            <div class="mt-8 bg-slate-50 p-6 rounded-lg border border-slate-200">
                <div class="flex items-center gap-2 mb-4">
                    <svg class="w-5 h-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                    <h3 class="text-md font-semibold text-slate-800">Initial Stock Setup <span class="text-slate-400 font-normal text-sm ml-2">(Optional)</span></h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Opening Quantity</label>
                        <input type="number" min="0" name="initial_stock" placeholder="0"
                               class="w-full border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition shadow-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Select Warehouse</label>
                        <div class="relative">
                            <select name="initial_warehouse"
                                    class="w-full appearance-none border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition shadow-sm bg-white">
                                <option value="">-- No initial stock --</option>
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
            </div>

            <div class="mt-8 pt-6 border-t border-slate-100 flex justify-end gap-3">
                <a href="list.php" class="px-6 py-2.5 border border-slate-300 text-slate-600 font-medium rounded-lg hover:bg-slate-50 transition">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow-sm hover:shadow transition flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    Save Product
                </button>
            </div>

        </form>
    </div>

</div>

</body>
</html>