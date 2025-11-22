<?php
session_start();
require_once __DIR__ . '/../db.php';

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = trim($_POST['role'] ?? 'staff');

    if ($name === "" || $email === "" || $password === "") {
        $error = "All fields are required.";
    } else {

        try {
            // Check if email already exists
            $check = $conn->prepare("SELECT id FROM users WHERE email = :email");
            $check->execute([':email' => $email]);

            if ($check->rowCount() > 0) {
                $error = "Email address is already registered.";
            } else {
                // Hash password
                $hashed = password_hash($password, PASSWORD_DEFAULT);

                $insert = $conn->prepare("
                    INSERT INTO users (name, email, password, role)
                    VALUES (:name, :email, :password, :role)
                ");

                $insert->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':password' => $hashed,
                    ':role' => $role
                ]);

                $success = "Account created successfully! You can now login.";
            }

        } catch (Exception $e) {
            $error = "System Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Register - StockMaster</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-sans text-slate-800">

<div class="min-h-screen flex">

    <!-- LEFT PANEL (Branding) -->
    <div class="hidden lg:flex w-1/2 bg-blue-900 relative items-center justify-center overflow-hidden">
        <!-- Abstract Background Pattern -->
        <div class="absolute inset-0 opacity-10">
            <svg class="h-full w-full" viewBox="0 0 100 100" preserveAspectRatio="none">
                <path d="M0 0 C 50 100 80 100 100 0 Z" fill="white" />
            </svg>
        </div>
        
        <div class="relative z-10 text-center px-12">
            <div class="w-20 h-20 bg-blue-500 rounded-2xl flex items-center justify-center text-white text-4xl font-bold shadow-2xl mx-auto mb-8">
                S
            </div>
            <h2 class="text-4xl font-bold text-white mb-4">Join StockMaster</h2>
            <p class="text-blue-200 text-lg leading-relaxed">
                Empower your team with tools to track, manage, and optimize inventory from day one.
            </p>
        </div>
    </div>

    <!-- RIGHT PANEL (Register Form) -->
    <div class="w-full lg:w-1/2 flex items-center justify-center p-8 bg-white">
        
        <div class="w-full max-w-md">
            
            <div class="text-center mb-8 lg:text-left">
                <h1 class="text-3xl font-bold text-slate-900 mb-2">Create an Account</h1>
                <p class="text-slate-500">Get started with your free account today.</p>
            </div>

            <!-- Error Alert -->
            <?php if ($error): ?>
                <div class="mb-6 p-4 rounded-lg bg-red-50 border-l-4 border-red-500 flex items-center gap-3">
                    <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span class="text-sm text-red-700 font-medium"><?= htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <!-- Success Alert -->
            <?php if ($success): ?>
                <div class="mb-6 p-4 rounded-lg bg-green-50 border-l-4 border-green-500 flex items-center gap-3">
                    <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <span class="text-sm text-green-700 font-medium"><?= htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">

                <!-- Name -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
                    <input type="text" name="name" required placeholder="John Doe"
                           class="w-full px-4 py-3 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition text-slate-900 placeholder-slate-400">
                </div>

                <!-- Email -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Email Address</label>
                    <input type="email" name="email" required placeholder="you@company.com"
                           class="w-full px-4 py-3 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition text-slate-900 placeholder-slate-400">
                </div>

                <!-- Password -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                    <input type="password" name="password" required placeholder="Create a strong password"
                           class="w-full px-4 py-3 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition text-slate-900 placeholder-slate-400">
                </div>

                <!-- Role -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Role</label>
                    <div class="relative">
                        <select name="role" class="w-full appearance-none px-4 py-3 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition text-slate-900 bg-white">
                            <option value="staff" selected>Staff Member</option>
                            <option value="manager">Manager</option>
                            <option value="admin">Administrator</option>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-slate-500">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </div>
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Admins have full access. Staff can only view/move stock.</p>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg shadow-lg shadow-blue-500/30 transition transform hover:-translate-y-0.5 mt-2">
                    Create Account
                </button>

            </form>

            <div class="mt-8 text-center border-t border-slate-100 pt-6">
                <p class="text-slate-500 text-sm">
                    Already have an account? 
                    <a href="login.php" class="text-blue-600 font-semibold hover:text-blue-700 transition">Sign in</a>
                </p>
            </div>

        </div>
    </div>

</div>

</body>
</html>