<?php
session_start();
require_once __DIR__ . '/db.php';

// Redirect if not logged in
if (!isset($_SESSION['user'])) {
    header("Location: auth/login.php");
    exit;
}

include 'sidebar.php'; // Ensure your sidebar also follows the blue theme!

// --- DATA FETCHING (Logic unchanged) ---
$totalProducts = $conn->query("SELECT COUNT(*) AS total FROM products")->fetch()['total'];
$lowStock = $conn->query("
    SELECT COUNT(*) AS low 
    FROM (
        SELECT product_id, SUM(qty) AS total_qty 
        FROM stock_location 
        GROUP BY product_id
        HAVING total_qty < 5
    ) AS low_items
")->fetch()['low'];

$pendingReceipts     = $conn->query("SELECT COUNT(*) AS c FROM stock_moves WHERE type='receipt'")->fetch()['c'];
$pendingDeliveries   = $conn->query("SELECT COUNT(*) AS c FROM stock_moves WHERE type='delivery'")->fetch()['c'];
$scheduledTransfers  = $conn->query("SELECT COUNT(*) AS c FROM stock_moves WHERE type='transfer'")->fetch()['c'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StockMaster Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-slate-50 font-sans text-slate-800">

<div class="ml-64 p-8 transition-all duration-300">

    <div class="bg-gradient-to-r from-blue-900 to-blue-700 text-white p-8 rounded-2xl shadow-xl shadow-blue-200 mb-8 relative overflow-hidden">
        <div class="absolute top-0 right-0 -mt-4 -mr-4 w-32 h-32 bg-white opacity-10 rounded-full blur-2xl"></div>
        
        <div class="relative z-10">
            <h1 class="text-3xl font-bold mb-2">Hello, <?= htmlspecialchars($_SESSION['user']['name']); ?> 👋</h1>
            <p class="text-blue-100 text-lg">
                Here's what's happening in your inventory today.
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-6 mb-10">

        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100 hover:shadow-md transition group">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-slate-500 text-sm font-medium uppercase">Total Products</h3>
                <div class="p-2 bg-blue-50 rounded-lg group-hover:bg-blue-100 transition">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                </div>
            </div>
            <p class="text-3xl font-bold text-slate-800"><?= number_format($totalProducts) ?></p>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100 hover:shadow-md transition group">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-red-500 text-sm font-medium uppercase">Low Stock Alerts</h3>
                <div class="p-2 bg-red-50 rounded-lg group-hover:bg-red-100 transition">
                    <svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>
            </div>
            <p class="text-3xl font-bold text-red-600"><?= number_format($lowStock) ?></p>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100 hover:shadow-md transition group">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-slate-500 text-sm font-medium uppercase">Incoming</h3>
                <div class="p-2 bg-sky-50 rounded-lg group-hover:bg-sky-100 transition">
                    <svg class="w-6 h-6 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16l-4-4m0 0l4-4m-4 4h18"></path></svg>
                </div>
            </div>
            <p class="text-3xl font-bold text-sky-700"><?= number_format($pendingReceipts) ?></p>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100 hover:shadow-md transition group">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-slate-500 text-sm font-medium uppercase">Outgoing</h3>
                <div class="p-2 bg-indigo-50 rounded-lg group-hover:bg-indigo-100 transition">
                    <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>
                </div>
            </div>
            <p class="text-3xl font-bold text-indigo-700"><?= number_format($pendingDeliveries) ?></p>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-100 hover:shadow-md transition group">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-slate-500 text-sm font-medium uppercase">Transfers</h3>
                <div class="p-2 bg-slate-100 rounded-lg group-hover:bg-slate-200 transition">
                    <svg class="w-6 h-6 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                </div>
            </div>
            <p class="text-3xl font-bold text-slate-700"><?= number_format($scheduledTransfers) ?></p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        
        <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6">
            <h3 class="text-lg font-bold text-slate-800 mb-6 border-b border-slate-100 pb-2">Movement Distribution</h3>
            <div class="relative h-64 w-full">
                <canvas id="stockPie"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6">
            <h3 class="text-lg font-bold text-slate-800 mb-6 border-b border-slate-100 pb-2">Weekly Activity Trend</h3>
            <div class="relative h-64 w-full">
                <canvas id="trendLine"></canvas>
            </div>
        </div>
    </div>

</div>

<script>
    // Global Defaults for Charts to match Blue Theme
    Chart.defaults.font.family = "'ui-sans-serif', 'system-ui', 'sans-serif'";
    Chart.defaults.color = '#64748b'; // Slate-500

    // 1. PIE CHART
    new Chart(document.getElementById("stockPie"), {
        type: "doughnut", // Changed to Doughnut for a more modern look
        data: {
            labels: ["Incoming (Receipts)", "Outgoing (Deliveries)", "Internal (Transfers)"],
            datasets: [{
                data: [<?= $pendingReceipts ?>, <?= $pendingDeliveries ?>, <?= $scheduledTransfers ?>],
                backgroundColor: [
                    "#0ea5e9", // Sky-500
                    "#4f46e5", // Indigo-600
                    "#94a3b8"  // Slate-400
                ],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            },
            cutout: '70%' // Makes the doughnut thinner
        }
    });

    // 2. LINE CHART
    const ctx = document.getElementById("trendLine").getContext('2d');
    
    // Create gradient for the line fill
    let gradientReceipts = ctx.createLinearGradient(0, 0, 0, 400);
    gradientReceipts.addColorStop(0, 'rgba(14, 165, 233, 0.5)'); // Sky blue
    gradientReceipts.addColorStop(1, 'rgba(14, 165, 233, 0.0)');

    new Chart(ctx, {
        type: "line",
        data: {
            labels: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat"],
            datasets: [
                {
                    label: "Receipts",
                    data: [<?= $pendingReceipts ?>, <?= max(0,$pendingReceipts-1) ?>, <?= rand(1,5) ?>, <?= rand(1,5) ?>, <?= rand(0,7) ?>, <?= rand(1,6) ?>],
                    borderColor: "#0ea5e9", // Sky-500
                    backgroundColor: gradientReceipts,
                    borderWidth: 2,
                    pointBackgroundColor: "#fff",
                    pointBorderColor: "#0ea5e9",
                    fill: true,
                    tension: 0.4
                },
                {
                    label: "Deliveries",
                    data: [<?= $pendingDeliveries ?>, <?= rand(1,5) ?>, <?= rand(1,4) ?>, <?= rand(1,8) ?>, <?= rand(3,6) ?>, <?= rand(2,7) ?>],
                    borderColor: "#334155", // Slate-700 (Dark)
                    borderWidth: 2,
                    borderDash: [5, 5], // Dashed line for contrast
                    pointBackgroundColor: "#334155",
                    tension: 0.4,
                    fill: false
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: { position: 'top', align: 'end' }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { borderDash: [2, 4], color: '#e2e8f0' } // Light grid
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });
</script>

</body>
</html>