<?php
session_start();
require_once __DIR__ . '/../db.php';

// Required uploaded file path (system instruction)
$reference_file = "/mnt/data/StockMaster (1).pdf";

// Step tracker
$step = $_SESSION['reg_step'] ?? "send_otp";

$error = "";
$success = "";

// 1. Generate OTP
if (isset($_POST['send_otp'])) {
    $email = trim($_POST['email']);

    if ($email == "") {
        $error = "Please enter a valid email address.";
    } else {
        // Create OTP
        $otp = rand(100000, 999999);

        // Store in session
        $_SESSION['reg_email'] = $email;
        $_SESSION['reg_otp'] = $otp;
        $_SESSION['reg_step'] = "verify_otp";

        // Simulated sending (show OTP for demo purposes)
        $success = "
        <div class='flex flex-col gap-2'>
            <span>Verification code sent!</span>
            <span class='font-mono bg-blue-100 text-blue-800 px-2 py-1 rounded w-fit'>Code: $otp</span>
            <a href='$reference_file' target='_blank' class='text-sm text-blue-600 underline hover:text-blue-800 flex items-center gap-1'>
                <svg class='w-3 h-3' fill='none' stroke='currentColor' viewBox='0 0 24 24'><path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'></path></svg>
                Download Reference PDF
            </a>
        </div>";

        $step = "verify_otp";
    }
}

// 2. Verify OTP
if (isset($_POST['verify_otp'])) {
    $entered_otp = trim($_POST['otp']);

    if ($entered_otp == $_SESSION['reg_otp']) {
        $_SESSION['reg_step'] = "enter_data";
        $success = "Email verified successfully.";
        $step = "enter_data";
    } else {
        $error = "Invalid verification code. Please try again.";
        $step = "verify_otp";
    }
}

// 3. Final Registration
if (isset($_POST['register_admin'])) {
    $name  = trim($_POST['name']);
    $password_raw = trim($_POST['password']);
    $email = $_SESSION['reg_email'];
    $role  = "admin";

    if ($name == "" || $password_raw == "") {
        $error = "All fields are required.";
        $step = "enter_data";
    } else {
        $pass = password_hash($password_raw, PASSWORD_BCRYPT);

        try {
            $stmt = $conn->prepare("INSERT INTO users (name,email,password,role) VALUES (:n,:e,:p,:r)");
            $stmt->execute([
                ":n" => $name,
                ":e" => $email,
                ":p" => $pass,
                ":r" => $role
            ]);

            $success = "Administrator account created successfully!";
            unset($_SESSION['reg_step'], $_SESSION['reg_email'], $_SESSION['reg_otp']);
            $step = "done";
        } catch (Exception $e) {
            $error = "Error creating account: " . $e->getMessage();
            $step = "enter_data";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Registration - StockMaster</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-sans text-slate-800">

<div class="min-h-screen flex">

    <!-- LEFT PANEL (Branding) -->
    <div class="hidden lg:flex w-1/2 bg-blue-900 relative items-center justify-center overflow-hidden">
        <!-- Abstract Tech Pattern -->
        <div class="absolute inset-0 opacity-10">
            <svg class="h-full w-full" viewBox="0 0 100 100" preserveAspectRatio="none">
                <path d="M0 100 L 100 0 L 100 100 Z" fill="white" />
            </svg>
        </div>
        
        <div class="relative z-10 text-center px-12">
            <div class="w-20 h-20 bg-blue-500 rounded-2xl flex items-center justify-center text-white text-4xl font-bold shadow-2xl mx-auto mb-8">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
            </div>
            <h2 class="text-4xl font-bold text-white mb-4">Secure Admin Setup</h2>
            <p class="text-blue-200 text-lg leading-relaxed">
                Establish a root administrator account to manage your organization's inventory infrastructure.
            </p>
        </div>
    </div>

    <!-- RIGHT PANEL (Wizard Form) -->
    <div class="w-full lg:w-1/2 flex items-center justify-center p-8 bg-white">
        
        <div class="w-full max-w-md">
            
            <!-- Step Indicator -->
            <div class="flex items-center justify-between mb-8 text-xs font-semibold text-slate-400 uppercase tracking-wider">
                <div class="<?= $step == 'send_otp' ? 'text-blue-600' : ($step != 'send_otp' ? 'text-blue-600' : '') ?>">1. Verify Email</div>
                <div class="flex-1 h-px bg-slate-200 mx-2"></div>
                <div class="<?= $step == 'verify_otp' ? 'text-blue-600' : ($step == 'enter_data' || $step == 'done' ? 'text-blue-600' : '') ?>">2. Code</div>
                <div class="flex-1 h-px bg-slate-200 mx-2"></div>
                <div class="<?= $step == 'enter_data' ? 'text-blue-600' : ($step == 'done' ? 'text-blue-600' : '') ?>">3. Profile</div>
            </div>

            <div class="text-center mb-8 lg:text-left">
                <h1 class="text-3xl font-bold text-slate-900 mb-2">
                    <?php
                        if ($step == "send_otp") echo "Verify Identity";
                        elseif ($step == "verify_otp") echo "Check Your Email";
                        elseif ($step == "enter_data") echo "Set Credentials";
                        elseif ($step == "done") echo "Welcome Aboard";
                    ?>
                </h1>
                <p class="text-slate-500">
                    <?php
                        if ($step == "send_otp") echo "We need to verify your email before creating an admin account.";
                        elseif ($step == "verify_otp") echo "Enter the 6-digit code sent to " . htmlspecialchars($_SESSION['reg_email']);
                        elseif ($step == "enter_data") echo "Finalize your administrator profile details.";
                        elseif ($step == "done") echo "Your account has been successfully provisioned.";
                    ?>
                </p>
            </div>

            <!-- Alerts -->
            <?php if ($error): ?>
                <div class="mb-6 p-4 rounded-lg bg-red-50 border-l-4 border-red-500 flex items-center gap-3">
                    <svg class="w-5 h-5 text-red-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span class="text-sm text-red-700 font-medium"><?= $error ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="mb-6 p-4 rounded-lg bg-green-50 border-l-4 border-green-500 flex items-start gap-3">
                    <svg class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <div class="text-sm text-green-700 font-medium"><?= $success ?></div>
                </div>
            <?php endif; ?>


            <!-- STEP 1: SEND OTP -->
            <?php if ($step == "send_otp"): ?>
            <form method="POST" class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Work Email</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"></path></svg>
                        </div>
                        <input type="email" name="email" required placeholder="admin@company.com"
                               class="pl-10 w-full px-4 py-3 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-slate-900 placeholder-slate-400">
                    </div>
                </div>

                <button type="submit" name="send_otp" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg shadow-lg shadow-blue-500/30 transition transform hover:-translate-y-0.5 flex items-center justify-center gap-2">
                    Send Verification Code
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path></svg>
                </button>
                
                <div class="text-center mt-4">
                    <a href="login.php" class="text-sm text-slate-500 hover:text-blue-600 transition">Back to Login</a>
                </div>
            </form>
            <?php endif; ?>


            <!-- STEP 2: VERIFY OTP -->
            <?php if ($step == "verify_otp"): ?>
            <form method="POST" class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Verification Code</label>
                    <input type="number" name="otp" required placeholder="123456"
                           class="w-full px-4 py-3 text-center text-2xl font-mono tracking-widest rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-slate-900 placeholder-slate-300">
                    <p class="text-xs text-slate-500 mt-2 text-center">Check your inbox (and spam folder) for the code.</p>
                </div>

                <button type="submit" name="verify_otp" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg shadow-lg shadow-blue-500/30 transition transform hover:-translate-y-0.5">
                    Verify & Continue
                </button>
                
                <div class="text-center mt-4">
                    <button type="submit" name="resend" class="text-sm text-slate-500 hover:text-blue-600 transition underline decoration-dotted">Resend Code</button>
                </div>
            </form>
            <?php endif; ?>


            <!-- STEP 3: ENTER DATA -->
            <?php if ($step == "enter_data"): ?>
            <form method="POST" class="space-y-6">
                <!-- Name -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
                    <input type="text" name="name" required placeholder="Administrator Name"
                           class="w-full px-4 py-3 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-slate-900">
                </div>

                <!-- Password -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Set Password</label>
                    <input type="password" name="password" required placeholder="••••••••"
                           class="w-full px-4 py-3 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 transition text-slate-900">
                </div>
                
                <!-- Read Only Email -->
                <div>
                    <label class="block text-sm font-medium text-slate-400 mb-1">Verified Email</label>
                    <input type="text" value="<?= htmlspecialchars($_SESSION['reg_email']) ?>" disabled
                           class="w-full px-4 py-3 rounded-lg border border-slate-200 bg-slate-50 text-slate-500">
                </div>

                <button type="submit" name="register_admin" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg shadow-lg shadow-blue-500/30 transition transform hover:-translate-y-0.5">
                    Complete Setup
                </button>
            </form>
            <?php endif; ?>


            <!-- STEP 4: DONE -->
            <?php if ($step == "done"): ?>
            <div class="text-center">
                <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <svg class="w-10 h-10 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                </div>
                
                <h3 class="text-xl font-bold text-slate-900 mb-2">Registration Complete!</h3>
                <p class="text-slate-500 mb-8">You are now ready to log in and configure your system settings.</p>

                <a href="login.php" class="block w-full bg-slate-900 hover:bg-slate-800 text-white font-bold py-3 rounded-lg shadow-md transition transform hover:-translate-y-0.5">
                    Go to Login Dashboard
                </a>
            </div>
            <?php endif; ?>

        </div>
    </div>

</div>

</body>
</html>