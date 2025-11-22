<?php
session_start();
require_once __DIR__ . '/../db.php';

// Access Control
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin', 'manager'])) {
    die("Access Denied");
}

// Include Sidebar
include '../sidebar.php';

// Get user ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<script>window.location.href='list.php';</script>";
    exit;
}

$userId = (int) $_GET['id'];
$error = "";
$success = "";

// Fetch user info
try {
    $stmt = $conn->prepare("SELECT id, name, email, role FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();

    if (!$user) {
        die("User not found");
    }
} catch (Exception $e) {
    die("Error fetching user: " . $e->getMessage());
}

// ROLE LOGIC:
// Admin → can assign admin, manager, staff
// Manager → can assign ONLY staff (cannot promote to manager/admin)
$allowedRoles = ($_SESSION['user']['role'] === 'admin')
    ? ['admin', 'manager', 'staff']
    : ['staff'];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newRole = $_POST['role'] ?? '';

    if (!in_array($newRole, $allowedRoles)) {
        $error = "You do not have permission to assign this role.";
    } else {
        try {
            $update = $conn->prepare("UPDATE users SET role = :role WHERE id = :id");
            $update->execute([
                ':role' => $newRole,
                ':id'   => $userId
            ]);
            $success = "User role updated successfully.";
            $user['role'] = $newRole; // Update local variable for display
        } catch (Exception $e) {
            $error = "Error updating role: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Role - StockMaster</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-sans text-slate-800">

<div class="ml-64 p-10 transition-all duration-300">

    <!-- HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit User Permissions</h1>
            <p class="text-slate-500 text-sm">Modify system access levels for this user.</p>
        </div>
        
        <a href="list.php" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-800 transition shadow-sm font-medium text-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to User List
        </a>
    </div>

    <!-- NOTIFICATIONS -->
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- MAIN FORM CARD -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex items-center gap-4">
                    <!-- Avatar -->
                    <div class="w-14 h-14 rounded-full bg-slate-200 flex items-center justify-center text-slate-600 text-xl font-bold border-2 border-white shadow-sm">
                        <?= strtoupper(substr($user['name'], 0, 1)) ?>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-800"><?= htmlspecialchars($user['name']) ?></h2>
                        <p class="text-slate-500 text-sm"><?= htmlspecialchars($user['email']) ?></p>
                    </div>
                </div>
                
                <form method="POST" class="p-8 space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Assign Role</label>
                        <div class="relative">
                            <select name="role" required class="w-full appearance-none border border-slate-300 px-4 py-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-slate-700">
                                <?php foreach ($allowedRoles as $role): ?>
                                    <option value="<?= $role ?>" <?= $role == $user['role'] ? 'selected' : '' ?>>
                                        <?= ucfirst($role) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-slate-500">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-50 flex justify-end">
                        <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow-sm hover:shadow transition flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ROLE INFO SIDEBAR -->
        <div class="lg:col-span-1">
            <div class="bg-slate-100 rounded-xl p-6 border border-slate-200">
                <h3 class="text-sm font-bold text-slate-700 uppercase tracking-wide mb-4">Access Level Guide</h3>
                
                <div class="space-y-4">
                    <!-- Admin -->
                    <div class="flex gap-3">
                        <div class="mt-1 w-2 h-2 rounded-full bg-purple-500 flex-shrink-0"></div>
                        <div>
                            <p class="text-sm font-semibold text-slate-800">Administrator</p>
                            <p class="text-xs text-slate-500 leading-relaxed">Full access to all settings, user management, and sensitive data.</p>
                        </div>
                    </div>

                    <!-- Manager -->
                    <div class="flex gap-3">
                        <div class="mt-1 w-2 h-2 rounded-full bg-blue-500 flex-shrink-0"></div>
                        <div>
                            <p class="text-sm font-semibold text-slate-800">Manager</p>
                            <p class="text-xs text-slate-500 leading-relaxed">Can manage products, warehouses, and assign staff, but cannot create new managers/admins.</p>
                        </div>
                    </div>

                    <!-- Staff -->
                    <div class="flex gap-3">
                        <div class="mt-1 w-2 h-2 rounded-full bg-slate-400 flex-shrink-0"></div>
                        <div>
                            <p class="text-sm font-semibold text-slate-800">Staff</p>
                            <p class="text-xs text-slate-500 leading-relaxed">Restricted to viewing stock levels and performing basic inventory movements.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

</div>

</body>
</html>