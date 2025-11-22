<?php
session_start();
require_once __DIR__ . '/../db.php';

// Check login
if (!isset($_SESSION['user'])) {
    die("Access Denied");
}

include '../sidebar.php';

// Fetch History
$query = "
    SELECT 
        m.id,
        m.type,
        m.qty,
        m.created_at,
        p.name AS product_name,
        p.sku AS product_sku,
        p.image AS product_image,
        u.name AS user_name,
        w1.name AS from_wh,
        w2.name AS to_wh
    FROM stock_moves m
    LEFT JOIN products p ON p.id = m.product_id
    LEFT JOIN users u ON u.id = m.created_by
    LEFT JOIN warehouses w1 ON w1.id = m.from_warehouse
    LEFT JOIN warehouses w2 ON w2.id = m.to_warehouse
    ORDER BY m.id DESC
";

$history = $conn->query($query)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction History - StockMaster</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-sans text-slate-800">

<div class="ml-64 p-10 transition-all duration-300">

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Transaction History</h1>
            <p class="text-slate-500 text-sm">Complete audit trail of all inventory movements.</p>
        </div>
        
        <div class="flex gap-2">
            <button onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 rounded-lg text-slate-600 hover:bg-slate-50 transition shadow-sm font-medium text-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                Print Log
            </button>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        
        <?php if (count($history) > 0): ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Transaction</th>
                        <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Product</th>
                        <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Movement Path</th>
                        <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Quantity</th>
                        <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider text-right">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($history as $h): 
                        // Determine Badge Colors & Logic
                        $typeClass = "bg-slate-100 text-slate-600";
                        $icon = "";
                        
                        if ($h['type'] === 'receipt') {
                            $typeClass = "bg-green-100 text-green-700 border border-green-200";
                            $icon = '<svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path></svg>';
                        } elseif ($h['type'] === 'delivery') {
                            $typeClass = "bg-indigo-100 text-indigo-700 border border-indigo-200";
                            $icon = '<svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"></path></svg>';
                        } elseif ($h['type'] === 'transfer') {
                            $typeClass = "bg-orange-100 text-orange-700 border border-orange-200";
                            $icon = '<svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>';
                        } elseif ($h['type'] === 'adjustment') {
                            $typeClass = "bg-red-50 text-red-600 border border-red-100";
                            $icon = '<svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path></svg>';
                        }
                    ?>
                    <tr class="hover:bg-slate-50 transition duration-150">
                        
                        <td class="p-4">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium <?= $typeClass ?>">
                                <?= $icon ?>
                                <?= ucfirst($h['type']) ?>
                            </span>
                            <div class="text-xs text-slate-400 mt-1 ml-1">#<?= $h['id'] ?></div>
                        </td>

                        <td class="p-4">
                            <div class="font-medium text-slate-800"><?= htmlspecialchars($h['product_name']) ?></div>
                            <div class="text-xs text-slate-500 font-mono"><?= htmlspecialchars($h['product_sku']) ?></div>
                        </td>

                        <td class="p-4">
                            <div class="flex items-center gap-2 text-sm">
                                <?php if($h['from_wh']): ?>
                                    <span class="text-slate-700 font-medium"><?= htmlspecialchars($h['from_wh']) ?></span>
                                <?php else: ?>
                                    <span class="text-slate-400 italic text-xs">Supplier / External</span>
                                <?php endif; ?>

                                <svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>

                                <?php if($h['to_wh']): ?>
                                    <span class="text-slate-700 font-medium"><?= htmlspecialchars($h['to_wh']) ?></span>
                                <?php else: ?>
                                    <span class="text-slate-400 italic text-xs">Customer / Consumed</span>
                                <?php endif; ?>
                            </div>
                        </td>

                        <td class="p-4">
                            <span class="font-bold text-slate-700 text-lg">
                                <?= $h['qty'] ?>
                            </span>
                        </td>

                        <td class="p-4 text-right">
                            <div class="text-sm font-medium text-slate-800">
                                <?= date('M j, Y', strtotime($h['created_at'])) ?>
                            </div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                by <?= htmlspecialchars($h['user_name']) ?>
                            </div>
                        </td>

                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php else: ?>
            <div class="text-center py-12">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-slate-100 mb-4">
                    <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <h3 class="text-lg font-medium text-slate-900">No History Found</h3>
                <p class="text-slate-500 mt-1">Transactions will appear here once you start moving stock.</p>
            </div>
        <?php endif; ?>

    </div>
</div>

</body>
</html>