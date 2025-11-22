<?php
session_start();
require_once __DIR__ . '/../db.php';

// check permission
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin','manager'])) {
    die("Access Denied");
}

// include sidebar
include '../sidebar.php';

// load product
if (!isset($_GET['id'])) {
    echo "<script>window.location.href='list.php';</script>";
    exit;
}

$id = (int) $_GET['id'];
$stmt = $conn->prepare("SELECT * FROM products WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if (!$product) die("Product not found");

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['name']);
    $sku = trim($_POST['sku']);
    $category = trim($_POST['category']);
    $unit = trim($_POST['unit']);
    $imageName = $product['image'];

    // update image if uploaded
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
        $update = $conn->prepare("
            UPDATE products SET 
                name = :n, sku = :sku, category = :c, unit = :u, image = :img
            WHERE id = :id
        ");
        $update->execute([
            ':n' => $name,
            ':sku' => $sku,
            ':c' => $category,
            ':u' => $unit,
            ':img' => $imageName,
            ':id' => $id
        ]);

        // Refresh product data so the form shows new values immediately
        $product['name'] = $name;
        $product['sku'] = $sku;
        $product['category'] = $category;
        $product['unit'] = $unit;
        $product['image'] = $imageName;

        $success = "Product updated successfully!";
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - StockMaster</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-sans text-slate-800">

<div class="ml-64 p-10 transition-all duration-300">

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500 mb-1">
                <a href="list.php" class="hover:text-blue-600">Products</a>
                <span>/</span>
                <span>Edit</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-800">
                Edit: <span class="text-blue-600"><?= htmlspecialchars($product['name']) ?></span>
            </h1>
        </div>
        
        <a href="list.php" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-800 transition shadow-sm font-medium text-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Cancel & Back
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

    <form method="POST" enctype="multipart/form-data">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                    <h3 class="text-lg font-semibold text-slate-800 border-b border-slate-100 pb-4 mb-6">Product Details</h3>
                    
                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Product Name</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" required
                                   class="w-full border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition shadow-sm">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">SKU</label>
                            <input type="text" name="sku" value="<?= htmlspecialchars($product['sku']) ?>" required
                                   class="w-full border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition shadow-sm font-mono text-slate-600">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Category</label>
                                <input type="text" name="category" value="<?= htmlspecialchars($product['category']) ?>"
                                       class="w-full border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition shadow-sm">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Unit</label>
                                <input type="text" name="unit" value="<?= htmlspecialchars($product['unit']) ?>"
                                       class="w-full border border-slate-300 px-3 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition shadow-sm">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-slate-100 rounded-xl p-4 flex items-center justify-between border border-slate-200">
                    <span class="text-sm text-slate-500 italic">Last changes won't be saved until you click save.</span>
                    <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow-sm hover:shadow transition flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                        Save Changes
                    </button>
                </div>
            </div>

            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 sticky top-6">
                    <h3 class="text-lg font-semibold text-slate-800 border-b border-slate-100 pb-4 mb-6">Product Image</h3>
                    
                    <div class="mb-4">
                        <label class="block text-xs font-semibold text-slate-500 uppercase mb-2">Current Preview</label>
                        <div class="w-full h-48 bg-slate-50 rounded-lg border border-slate-200 flex items-center justify-center overflow-hidden">
                            <?php if ($product['image']): ?>
                                <img src="../product_images/<?= htmlspecialchars($product['image']) ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="text-center p-4">
                                    <svg class="w-10 h-10 text-slate-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    <span class="text-sm text-slate-400">No image uploaded</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Change Image</label>
                        <input type="file" name="image" class="block w-full text-sm text-slate-500
                            file:mr-4 file:py-2 file:px-4
                            file:rounded-full file:border-0
                            file:text-sm file:font-semibold
                            file:bg-blue-50 file:text-blue-700
                            hover:file:bg-blue-100
                            transition cursor-pointer
                        "/>
                        <p class="text-xs text-slate-400 mt-2">Leave empty to keep the current image.</p>
                    </div>
                </div>
            </div>

        </div>
    </form>

</div>

</body>
</html>