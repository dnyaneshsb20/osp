<?php
session_start();
require_once __DIR__ . '/../db.php';

include '../sidebar.php';

// Fetch category list (for filter)
$categories = $conn->query("
    SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category <> '' 
")->fetchAll(PDO::FETCH_COLUMN);

// Search + Filter
$search = $_GET['search'] ?? "";
$filter_cat = $_GET['category'] ?? "";

$where = "WHERE 1=1";
$params = [];

if ($search !== "") {
    $where .= " AND (p.name LIKE :s OR p.sku LIKE :s)";
    $params[':s'] = "%$search%";
}

if ($filter_cat !== "") {
    $where .= " AND p.category = :c";
    $params[':c'] = $filter_cat;
}

// Fetch products
$stmt = $conn->prepare("
    SELECT 
        p.id, p.name, p.sku, p.image, p.category, p.unit,
        (SELECT SUM(qty) FROM stock_location WHERE product_id = p.id) AS total_stock
    FROM products p
    $where
    ORDER BY p.id DESC
");
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product List - StockMaster</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-sans text-slate-800">

<div class="ml-64 p-10 transition-all duration-300">

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Product Inventory</h1>
            <p class="text-slate-500 text-sm">Manage your master catalog and view stock levels.</p>
        </div>
        
        <a href="add.php" class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow-sm hover:shadow-md transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Add New Product
        </a>
    </div>

    <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200 mb-6">
        <form method="GET" class="flex flex-col md:flex-row gap-4 items-center">
            
            <div class="relative flex-1 w-full">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input type="text" name="search" placeholder="Search by product name or SKU..."
                       value="<?= htmlspecialchars($search) ?>"
                       class="pl-10 w-full border border-slate-300 rounded-lg py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition text-slate-700">
            </div>

            <div class="w-full md:w-64">
                <select name="category" class="w-full border border-slate-300 rounded-lg py-2 px-3 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition text-slate-700 bg-white">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= $filter_cat == $cat ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="w-full md:w-auto px-6 py-2 bg-slate-800 text-slate-100 font-medium rounded-lg hover:bg-slate-900 transition flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                Filter
            </button>

            <?php if($search || $filter_cat): ?>
                <a href="list.php" class="text-sm text-red-500 hover:text-red-700 font-medium whitespace-nowrap">Clear filters</a>
            <?php endif; ?>
        </form>
    </div>


    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        
        <?php if(count($products) > 0): ?>
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Product</th>
                    <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">SKU</th>
                    <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Category</th>
                    <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Current Stock</th>
                    <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider text-right">Actions</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                <?php foreach ($products as $p): 
                    $stock = $p['total_stock'] ?: 0;
                    $isLowStock = $stock < 5;
                ?>
                <tr class="hover:bg-slate-50 transition duration-150">

                    <td class="p-4">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-lg bg-slate-100 flex-shrink-0 border border-slate-200 overflow-hidden flex items-center justify-center">
                                <?php if ($p['image']): ?>
                                    <img src="../product_images/<?= htmlspecialchars($p['image']) ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <svg class="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="font-semibold text-slate-800"><?= htmlspecialchars($p['name']) ?></div>
                                <div class="text-xs text-slate-500"><?= htmlspecialchars($p['unit'] ?? '') ?></div>
                            </div>
                        </div>
                    </td>

                    <td class="p-4 text-sm font-mono text-slate-600"><?= htmlspecialchars($p['sku']) ?></td>

                    <td class="p-4">
                        <?php if($p['category']): ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-100">
                                <?= htmlspecialchars($p['category']) ?>
                            </span>
                        <?php else: ?>
                            <span class="text-slate-400 text-sm">-</span>
                        <?php endif; ?>
                    </td>

                    <td class="p-4">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-bold <?= $isLowStock ? 'text-red-600' : 'text-slate-700' ?>">
                                <?= number_format($stock) ?>
                            </span>
                            <?php if($isLowStock): ?>
                                <span class="flex h-2 w-2 relative">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-red-500"></span>
                                </span>
                            <?php endif; ?>
                        </div>
                    </td>

                    <td class="p-4 text-right">
                        <a href="edit.php?id=<?= $p['id'] ?>" class="text-sm font-medium text-blue-600 hover:text-blue-800 transition">
                            Edit
                        </a>
                    </td>

                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php else: ?>
            <div class="flex flex-col items-center justify-center p-12 text-center">
                <div class="bg-slate-100 p-4 rounded-full mb-4">
                    <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <h3 class="text-lg font-medium text-slate-900">No products found</h3>
                <p class="text-slate-500 mt-1 max-w-sm mx-auto">We couldn't find any products matching your search criteria. Try adjusting your filters.</p>
                <a href="list.php" class="mt-4 text-blue-600 font-medium hover:underline">Clear all filters</a>
            </div>
        <?php endif; ?>

    </div>

</div>

</body>
</html>