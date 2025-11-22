<?php
// Determine the relative path to root based on current file depth
// If we are in a subfolder (e.g., /products/list.php), we go up one level.
$inSubfolder = count(explode('/', $_SERVER['PHP_SELF'])) > 3; // Adjust '3' based on your localhost folder depth if needed
$base = $inSubfolder ? '../' : './';

$role = $_SESSION['user']['role'] ?? 'staff';
?>

<aside class="h-screen w-64 bg-slate-900 text-slate-300 flex flex-col fixed top-0 left-0 shadow-2xl z-50 transition-all duration-300">
    
    <div class="h-20 flex items-center gap-3 px-6 border-b border-slate-800 bg-slate-950">
        <div class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center text-white font-bold shadow-lg shadow-blue-500/30">
            S
        </div>
        <span class="text-xl font-bold text-white tracking-wide">StockMaster</span>
    </div>

    <nav class="flex-1 overflow-y-auto py-6 px-3 space-y-1">
        
        <p class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2 mt-2">General</p>
        
        <a href="<?= $base ?>index.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-800 hover:text-blue-400 transition-colors group">
            <svg class="w-5 h-5 text-slate-400 group-hover:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
            <span class="font-medium">Dashboard</span>
        </a>

        <a href="<?= $base ?>products/list.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-800 hover:text-blue-400 transition-colors group">
            <svg class="w-5 h-5 text-slate-400 group-hover:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
            <span class="font-medium">Products</span>
        </a>

        <?php if ($role !== 'staff'): ?>
            <p class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2 mt-6">Operations</p>
            
            <a href="<?= $base ?>warehouses/list.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-800 hover:text-blue-400 transition-colors group">
                <svg class="w-5 h-5 text-slate-400 group-hover:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                <span class="font-medium">Warehouses</span>
            </a>
            
            <a href="<?= $base ?>operations/receipts.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-800 hover:text-blue-400 transition-colors group">
                <svg class="w-5 h-5 text-slate-400 group-hover:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span class="font-medium">Receipts (In)</span>
            </a>

            <a href="<?= $base ?>operations/deliveries.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-800 hover:text-blue-400 transition-colors group">
                <svg class="w-5 h-5 text-slate-400 group-hover:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m-4-4v12"></path></svg>
                <span class="font-medium">Deliveries (Out)</span>
            </a>
            
            <div class="pt-2 pb-2">
                 <a href="<?= $base ?>operations/transfers.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-slate-400 hover:text-white hover:bg-slate-800 transition">
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-600"></span> Transfers
                 </a>
                 <a href="<?= $base ?>operations/adjustments.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-slate-400 hover:text-white hover:bg-slate-800 transition">
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-600"></span> Adjustments
                 </a>
            </div>
        <?php endif; ?>
        
        <a href="<?= $base ?>operations/history.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-800 hover:text-blue-400 transition-colors group">
            <svg class="w-5 h-5 text-slate-400 group-hover:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span class="font-medium">History Log</span>
        </a>

        <?php if ($role === 'admin'): ?>
            <p class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2 mt-6">Administration</p>
            <a href="<?= $base ?>users/list.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-800 hover:text-purple-400 transition-colors group">
                <svg class="w-5 h-5 text-slate-400 group-hover:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                <span class="font-medium">Manage Users</span>
            </a>
        <?php endif; ?>

    </nav>

    <div class="border-t border-slate-800 p-4 bg-slate-950">
        <div class="flex items-center gap-3 mb-3">
            <div class="w-10 h-10 rounded-full bg-slate-700 flex items-center justify-center text-white font-bold">
                <?= strtoupper(substr($_SESSION['user']['name'] ?? 'U', 0, 1)) ?>
            </div>
            <div>
                <p class="text-sm font-medium text-white"><?= htmlspecialchars($_SESSION['user']['name'] ?? 'User') ?></p>
                <p class="text-xs text-slate-500 capitalize"><?= $role ?></p>
            </div>
        </div>
        <a href="<?= $base ?>auth/logout.php" class="flex items-center justify-center gap-2 w-full py-2 rounded-md bg-slate-800 text-slate-400 text-sm hover:bg-red-900/30 hover:text-red-400 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            Sign Out
        </a>
    </div>

</aside>