<?php
session_start();
require_once __DIR__ . '/../db.php';

// Only admin + manager can see warehouses
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin','manager'])) {
    die("Access Denied");
}

// Include Sidebar
include '../sidebar.php';

$warehouses = [];
try {
    $stmt = $conn->query("
        SELECT w.id, w.name, w.location, w.created_at,
        (SELECT COUNT(*) FROM warehouse_staff WHERE warehouse_id = w.id) AS staff_count
        FROM warehouses w
        ORDER BY w.id DESC
    ");
    $warehouses = $stmt->fetchAll();
} catch (Exception $e) {
    die("DB Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warehouses - StockMaster</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-sans text-slate-800">

<div class="ml-64 p-10 transition-all duration-300">

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Warehouse Management</h1>
            <p class="text-slate-500 text-sm">Manage physical storage locations and staff assignments.</p>
        </div>
        
        <div class="flex gap-3">
            <a href="assign_staff.php" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-800 transition shadow-sm font-medium text-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                Assign Staff
            </a>
            
            <a href="add.php" class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow-sm hover:shadow-md transition text-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                Add Warehouse
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        
        <?php if (count($warehouses) > 0): ?>
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Warehouse Name</th>
                        <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Location</th>
                        <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Staff Assigned</th>
                        <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($warehouses as $w): ?>
                        <tr class="hover:bg-slate-50 transition duration-150">
                            
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <div class="p-2 bg-blue-50 text-blue-600 rounded-lg">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                                    </div>
                                    <div>
                                        <div class="font-semibold text-slate-800"><?= htmlspecialchars($w['name']) ?></div>
                                        <div class="text-xs text-slate-400">ID: #<?= $w['id'] ?></div>
                                    </div>
                                </div>
                            </td>

                            <td class="p-4">
                                <div class="flex items-center gap-2 text-slate-600">
                                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                    <?= htmlspecialchars($w['location']) ?>
                                </div>
                            </td>

                            <td class="p-4">
                                <?php if($w['staff_count'] > 0): ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-100">
                                        <?= $w['staff_count'] ?> Active Staff
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-500 border border-slate-200">
                                        Unassigned
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td class="p-4 text-right">
                                <a href="#" class="text-sm font-medium text-slate-400 hover:text-blue-600 transition">
                                    Edit
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        
        <?php else: ?>
            <div class="text-center py-12">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-slate-100 mb-4">
                    <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                </div>
                <h3 class="text-lg font-medium text-slate-900">No Warehouses Yet</h3>
                <p class="text-slate-500 mt-1 mb-6">Create your first warehouse to start tracking inventory.</p>
                <a href="add.php" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition">
                    Create Warehouse
                </a>
            </div>
        <?php endif; ?>

    </div>
</div>

</body>
</html>