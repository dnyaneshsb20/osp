<?php
session_start();
require_once __DIR__ . '/../db.php';

// Only admin + manager can assign staff
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin','manager'])) {
    die("Access Denied");
}

// Include sidebar
include '../sidebar.php';

$error = "";
$success = "";

// Fetch staff users
$staff = $conn->query("SELECT id, name FROM users WHERE role = 'staff' ORDER BY name")->fetchAll();

// Fetch warehouses
$warehouses = $conn->query("SELECT id, name FROM warehouses ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'] ?? "";
    $warehouse_id = $_POST['warehouse_id'] ?? "";

    if ($user_id === "" || $warehouse_id === "") {
        $error = "Please select both a staff member and a warehouse.";
    } else {
        try {
            // Check if already assigned (optional helpful check)
            $check = $conn->prepare("SELECT id FROM warehouse_staff WHERE user_id = ? AND warehouse_id = ?");
            $check->execute([$user_id, $warehouse_id]);
            
            if($check->rowCount() > 0) {
                $error = "This staff member is already assigned to this warehouse.";
            } else {
                $stmt = $conn->prepare("INSERT INTO warehouse_staff (user_id, warehouse_id) VALUES (:uid, :wid)");
                $stmt->execute([
                    ':uid' => $user_id,
                    ':wid' => $warehouse_id
                ]);
                $success = "Staff assigned successfully!";
            }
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
    <title>Assign Staff - StockMaster</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-sans text-slate-800">

<div class="ml-64 p-10 transition-all duration-300">

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Assign Staff Permissions</h1>
            <p class="text-slate-500 text-sm">Grant staff members access to manage specific warehouses.</p>
        </div>
        
        <a href="list.php" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-800 transition shadow-sm font-medium text-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Warehouses
        </a>
    </div>

    <?php if ($error): ?>
        <div class="max-w-2xl bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-r shadow-sm mb-6 flex items-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <?= $error ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="max-w-2xl bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded-r shadow-sm mb-6 flex items-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            <?= $success ?>
        </div>
    <?php endif; ?>

    <div class="max-w-2xl bg-white rounded-xl shadow-sm border border-slate-200">
        
        <form method="POST" class="p-8">
            
            <div class="space-y-8">
                
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2 flex items-center gap-2">
                        <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        1. Select Staff Member
                    </label>
                    <div class="relative">
                        <select name="user_id" required class="w-full appearance-none border border-slate-300 px-4 py-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition shadow-sm bg-white text-slate-700">
                            <option value="">-- Choose an employee --</option>
                            <?php foreach ($staff as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-slate-500">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </div>
                    </div>
                </div>

                <div class="flex justify-center -my-2">
                    <div class="bg-slate-100 p-2 rounded-full border border-slate-200 text-slate-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path></svg>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2 flex items-center gap-2">
                        <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                        2. Select Target Warehouse
                    </label>
                    <div class="relative">
                        <select name="warehouse_id" required class="w-full appearance-none border border-slate-300 px-4 py-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition shadow-sm bg-white text-slate-700">
                            <option value="">-- Choose a location --</option>
                            <?php foreach ($warehouses as $w): ?>
                                <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-slate-500">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </div>
                    </div>
                </div>

            </div>

            <div class="mt-10 pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <button type="submit" class="w-full md:w-auto px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow-lg shadow-blue-500/30 hover:shadow-blue-500/40 transition flex items-center justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    Confirm Assignment
                </button>
            </div>

        </form>
    </div>

</div>

</body>
</html>