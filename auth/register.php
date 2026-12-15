<?php
/**
 * Luxury VIP Client Registration Portal — Manga Automobiles
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_helper.php';

$errors = [];
if (is_logged_in()) {
    redirect(app_url('auth/dashboard.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "Security token expired. Please try submitting again.";
    } else {
        $name = sanitize_input($_POST['name'] ?? '');
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL) ? sanitize_input($_POST['email']) : '';
        $role = 'client'; // Public registration strictly provisions automotive VIP buyer/client accounts
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($name)) $errors[] = "Please enter your full name.";
        if (empty($email)) $errors[] = "Please enter a valid email address.";
        if (strlen($password) < 8) $errors[] = "Password must be at least 8 characters long.";
        if ($password !== $confirm_password) $errors[] = "Passwords do not match.";

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $errors[] = "An account with this email address already exists.";
                    $pdo->rollBack();
                } else {
                    $password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, ?, 'active')");
                    $stmt->execute([$name, $email, $password_hash, $role]);
                    $user_id = $pdo->lastInsertId();

                    $role_stmt = $pdo->prepare("SELECT id FROM roles WHERE name = ?");
                    $role_stmt->execute([$role]);
                    $role_id = $role_stmt->fetchColumn();
                    if ($role_id) {
                        $ur_stmt = $pdo->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
                        $ur_stmt->execute([$user_id, $role_id]);
                    }

                    try {
                        $log_stmt = $pdo->prepare("INSERT INTO audit_logs (username, action, ip_address) VALUES (?, ?, ?)");
                        $log_stmt->execute([$email, "New VIP Buyer Account Registered", $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
                    } catch (Exception $e) {}

                    $pdo->commit();

                    set_flash_message('success', "Welcome to Manga Automobiles! Your VIP Buyer account has been created. Please sign in.");
                    redirect(app_url('auth/login.php'));
                }
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log("Registration Error: " . $e->getMessage());
                $errors[] = "Failed to create account. Please try again later.";
            }
        }
    }
}

$page_title = "Create Account — " . setting('company_name', 'Manga Automobiles');
require_once __DIR__ . '/../includes/header.php';
?>

<section class="min-h-[calc(100vh-5rem)] bg-slate-50 dark:bg-[#070a12] flex items-center justify-center py-8 sm:py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-5xl w-full bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-3xl shadow-2xl overflow-hidden grid grid-cols-1 lg:grid-cols-12">

        <!-- Left Editorial Showcase Panel (Desktop) -->
        <div class="hidden lg:flex lg:col-span-6 relative bg-[#070a12] text-white flex-col justify-between p-10 overflow-hidden">
            <img src="../uploads/cars/zeekr-9x-2025.jpg" alt="Manga Automobiles Flagship Showroom" class="absolute inset-0 w-full h-full object-cover opacity-50 scale-105">
            <div class="absolute inset-0 bg-gradient-to-t from-[#070a12] via-[#070a12]/65 to-[#070a12]/40"></div>

            <div class="relative z-10 flex items-center gap-3">
                <img src="../<?php echo htmlspecialchars(setting('company_logo', 'assets/images/manga-logo.png')); ?>?v2026" alt="Manga Automobiles" class="h-11 w-11 rounded-xl object-cover border border-amber-500/40 shadow-lg">
                <div class="flex flex-col leading-none">
                    <span class="text-base font-extrabold tracking-[0.08em] uppercase text-white">MANGA</span>
                    <span class="text-[9px] font-bold uppercase tracking-[0.26em] text-amber-400 mt-1">AUTOMOBILES</span>
                </div>
            </div>

            <div class="relative z-10 space-y-4">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-400 text-[10px] font-bold uppercase tracking-[0.2em]">
                    <i class="bi bi-stars"></i> VIP Buyer Membership
                </span>
                <h1 class="text-3xl xl:text-4xl font-extrabold leading-tight tracking-tight text-white">
                    Join Abuja's Elite<br><span class="text-gradient-gold">Auto Concierge.</span>
                </h1>
                <p class="text-xs text-slate-300 leading-relaxed text-justify">
                    Create your personal Manga Automobiles account to schedule private Maitama showroom inspections, request live video walkarounds, track car swap valuations, and receive priority alerts on new arrivals.
                </p>
                <ul class="space-y-2 text-[11px] text-slate-300 pt-2">
                    <li class="flex items-center gap-2"><i class="bi bi-check-circle-fill text-amber-400"></i> Priority Showroom Test Drives & Live Inspections</li>
                    <li class="flex items-center gap-2"><i class="bi bi-check-circle-fill text-amber-400"></i> Verified VIN History & Nigerian Customs Documentation</li>
                    <li class="flex items-center gap-2"><i class="bi bi-check-circle-fill text-amber-400"></i> Nationwide Flatbed Delivery Tracking</li>
                </ul>
            </div>
        </div>

        <!-- Right Registration Form Panel -->
        <div class="lg:col-span-6 p-6 sm:p-10 lg:p-12 flex flex-col justify-center">
            <!-- Mobile Brand Header -->
            <div class="lg:hidden flex items-center gap-3 mb-6">
                <img src="../<?php echo htmlspecialchars(setting('company_logo', 'assets/images/manga-logo.png')); ?>?v2026" alt="Manga Automobiles" class="h-10 w-10 rounded-xl object-cover border border-amber-500/40">
                <div class="flex flex-col leading-none">
                    <span class="text-sm font-extrabold uppercase tracking-[0.08em] text-slate-900 dark:text-white">MANGA</span>
                    <span class="text-[8px] font-bold uppercase tracking-[0.24em] text-amber-500 mt-1">AUTOMOBILES</span>
                </div>
            </div>

            <div class="mb-6">
                <span class="text-[10px] font-extrabold text-amber-500 uppercase tracking-[0.2em] block mb-1.5">VIP Registration</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">Create Your Account</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 text-justify">Register in seconds to book showroom inspections, request swap quotes, and connect directly with our sales desk.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="mb-6 border-l-4 border-rose-500 bg-rose-50 dark:bg-rose-950/30 p-4 rounded-r-xl">
                    <ul class="list-disc pl-4 text-xs text-rose-700 dark:text-rose-300 space-y-1 font-medium">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="register.php" method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

                <div>
                    <label for="name" class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-1.5">Full Name</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                            <i class="bi bi-person text-sm"></i>
                        </span>
                        <input type="text" id="name" name="name" required autocomplete="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" placeholder="e.g. Ibrahim Suleiman" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl pl-10 pr-4 py-3 text-xs font-medium text-slate-900 dark:text-white focus:outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all">
                    </div>
                </div>

                <div>
                    <label for="email" class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-1.5">Email Address</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                            <i class="bi bi-envelope text-sm"></i>
                        </span>
                        <input type="email" id="email" name="email" required autocomplete="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" placeholder="you@example.com" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl pl-10 pr-4 py-3 text-xs font-medium text-slate-900 dark:text-white focus:outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-1.5">Password (Min. 8 Characters)</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                            <i class="bi bi-lock text-sm"></i>
                        </span>
                        <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Create a strong password" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl pl-10 pr-11 py-3 text-xs font-medium text-slate-900 dark:text-white focus:outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all">
                        <button type="button" onclick="toggleRegPassword('password', 'reg-eye-1')" aria-label="Toggle password visibility" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-amber-500">
                            <i id="reg-eye-1" class="bi bi-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="confirm_password" class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-1.5">Confirm Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                            <i class="bi bi-shield-check text-sm"></i>
                        </span>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password" placeholder="Re-enter your password" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl pl-10 pr-11 py-3 text-xs font-medium text-slate-900 dark:text-white focus:outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 transition-all">
                        <button type="button" onclick="toggleRegPassword('confirm_password', 'reg-eye-2')" aria-label="Toggle confirm password visibility" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-amber-500">
                            <i id="reg-eye-2" class="bi bi-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="w-full bg-gradient-to-r from-amber-500 to-amber-400 hover:from-amber-400 hover:to-amber-300 text-slate-950 font-extrabold uppercase tracking-wider text-xs py-3.5 rounded-xl shadow-lg shadow-amber-500/20 transition-all flex items-center justify-center gap-2 mt-2 whitespace-nowrap">
                    <span>Create VIP Account</span>
                    <i class="bi bi-arrow-right text-sm"></i>
                </button>
            </form>

            <div class="mt-7 pt-6 border-t border-slate-200/70 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs">
                <span class="text-slate-500 dark:text-slate-400">Already have an account?</span>
                <a href="login.php" class="text-amber-600 dark:text-amber-400 font-bold hover:underline whitespace-nowrap">Sign In to Portal &rarr;</a>
            </div>
        </div>

    </div>
</section>

<script>
function toggleRegPassword(inputId, iconId) {
    const inp = document.getElementById(inputId);
    const ico = document.getElementById(iconId);
    if (!inp || !ico) return;
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.className = 'bi bi-eye-slash text-sm';
    } else {
        inp.type = 'password';
        ico.className = 'bi bi-eye text-sm';
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
