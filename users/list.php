<?php
session_start();
require_once __DIR__ . '/../db.php';

// Access Control: Admins only
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    die("Access denied. Administrator permissions required.");
}

include '../sidebar.php';

// Fetch users
try {
    $stmt = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    die("Error fetching users: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - StockMaster</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-sans text-slate-800">

<div class="ml-64 p-10 transition-all duration-300">

    <!-- HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">User Management</h1>
            <p class="text-slate-500 text-sm">Manage system access, roles, and permissions.</p>
        </div>
        
        <a href="register.php" class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow-sm hover:shadow-md transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
            Add New User
        </a>
    </div>

    <!-- USERS TABLE -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">User Profile</th>
                    <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Role</th>
                    <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Joined Date</th>
                    <th class="p-4 text-xs font-semibold text-slate-500 uppercase tracking-wider text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($users as $u): 
                    // Initials for avatar
                    $initials = strtoupper(substr($u['name'], 0, 1));
                    
                    // Role Colors
                    $roleBadge = "bg-slate-100 text-slate-600 border-slate-200"; // Default Staff
                    if ($u['role'] === 'admin') {
                        $roleBadge = "bg-purple-100 text-purple-700 border-purple-200";
                    } elseif ($u['role'] === 'manager') {
                        $roleBadge = "bg-blue-100 text-blue-700 border-blue-200";
                    }
                ?>
                <tr class="hover:bg-slate-50 transition duration-150 group">
                    
                    <!-- Profile -->
                    <td class="p-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-slate-200 flex items-center justify-center text-slate-600 font-bold border-2 border-white shadow-sm">
                                <?= $initials ?>
                            </div>
                            <div>
                                <div class="font-semibold text-slate-800"><?= htmlspecialchars($u['name']) ?></div>
                                <div class="text-xs text-slate-500"><?= htmlspecialchars($u['email']) ?></div>
                            </div>
                        </div>
                    </td>

                    <!-- Role -->
                    <td class="p-4">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border <?= $roleBadge ?> capitalize">
                            <?= $u['role'] ?>
                        </span>
                    </td>

                    <!-- Date -->
                    <td class="p-4 text-sm text-slate-600">
                        <?= date('M j, Y', strtotime($u['created_at'])) ?>
                    </td>

                    <!-- Actions -->
                    <td class="p-4 text-right">
                        <div class="flex justify-end gap-2">
                            <!-- Edit -->
                            <a href="edit.php?id=<?= $u['id'] ?>" class="p-2 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Edit User">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                            </a>
                            
                            <!-- Delete (Prevent deleting self) -->
                            <?php if ($u['id'] != $_SESSION['user']['id']): ?>
                                <a href="delete.php?id=<?= $u['id'] ?>" class="p-2 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="Delete User" onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.');">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </a>
                            <?php else: ?>
                                <span class="p-2 text-slate-200 cursor-not-allowed" title="Cannot delete yourself">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                </span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    </div>

</div>

</body>
</html>