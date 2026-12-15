<?php
/**
 * Contact & Showroom Appointment — Manga Automobiles
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
$page_title = "Contact Showroom — " . setting('company_name', 'Manga Automobiles');
require_once __DIR__ . '/includes/header.php';

$errors = [];
$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "CSRF Token Validation Failed. Please retry.";
    } else {
        $name = sanitize_input($_POST['name'] ?? '');
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL) ? sanitize_input($_POST['email']) : '';
        $phone = sanitize_input($_POST['phone'] ?? '');
        $subject = sanitize_input($_POST['subject'] ?? '');
        $message = sanitize_input($_POST['message'] ?? '');
        $booking_date = !empty($_POST['booking_date']) ? sanitize_input($_POST['booking_date']) : null;
        $booking_time = !empty($_POST['booking_time']) ? sanitize_input($_POST['booking_time']) : null;

        if (empty($name)) $errors[] = "Please provide your name.";
        if (empty($email)) $errors[] = "Please provide a valid email address.";
        if (empty($subject)) $errors[] = "Please provide an inquiry subject.";
        if (empty($message)) $errors[] = "Please write your message.";

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO contacts (name, email, phone, subject, message, booking_date, booking_time) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $phone, $subject, $message, $booking_date, $booking_time]);

                try {
                    $log_stmt = $pdo->prepare("INSERT INTO audit_logs (username, action, ip_address) VALUES (?, ?, ?)");
                    $log_stmt->execute([$email, 'Showroom Contact Inquiry Submitted', $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
                } catch (Exception $e) {}

                $success_msg = "Thank you! Your message has been received by Manga Automobiles. Our Abuja sales team will respond shortly.";
            } catch (Exception $e) {
                $errors[] = "Failed to send inquiry. Please contact us directly via WhatsApp or phone.";
            }
        }
    }
}

$wa_num = preg_replace('/[^0-9]/', '', setting('whatsapp_number', '2348099999915'));
$social_fb = setting('social_facebook', 'https://web.facebook.com/search/top?q=manga%20muhammad');
?>

<section class="py-20 bg-slate-950 text-white text-center">
    <div class="max-w-4xl mx-auto px-4">
        <span class="text-xs font-bold uppercase tracking-widest text-amber-500 mb-3 block">Manga Automobiles Concierge</span>
        <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight mb-4">Contact Our Abuja Showroom</h1>
        <p class="text-sm text-slate-400">Inquire about any vehicle, request a car swap valuation, or book a VIP showroom visit.</p>
    </div>
</section>

<section class="py-20 bg-white dark:bg-slate-950">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <?php if (!empty($success_msg)): ?>
            <div class="mb-8 border-l-4 border-emerald-500 bg-emerald-50 dark:bg-emerald-950/20 p-4 rounded-r-xl">
                <p class="text-sm font-semibold text-emerald-800 dark:text-emerald-300"><?php echo htmlspecialchars($success_msg); ?></p>
            </div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="mb-8 border-l-4 border-rose-500 bg-rose-50 dark:bg-rose-950/20 p-4 rounded-r-xl">
                <ul class="list-disc pl-5 text-xs text-rose-700 dark:text-rose-300 space-y-1">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-10">
            <div class="lg:col-span-2 space-y-6">
                <div class="p-8 rounded-3xl bg-slate-50 dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 space-y-5">
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">Showroom Details</h2>
                    <p class="text-xs text-slate-600 dark:text-slate-300 flex items-start gap-3">
                        <i class="bi bi-geo-alt-fill text-amber-500 text-base"></i>
                        <span><?php echo htmlspecialchars(setting('company_address')); ?></span>
                    </p>
                    <p class="text-xs text-slate-600 dark:text-slate-300 flex items-center gap-3">
                        <i class="bi bi-telephone-fill text-amber-500 text-base"></i>
                        <span><?php echo htmlspecialchars(setting('company_phone')); ?></span>
                    </p>
                    <p class="text-xs text-slate-600 dark:text-slate-300 flex items-center gap-3">
                        <i class="bi bi-envelope-fill text-amber-500 text-base"></i>
                        <span><?php echo htmlspecialchars(setting('company_email')); ?></span>
                    </p>
                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-2.5">
                        <a href="https://wa.me/<?php echo htmlspecialchars($wa_num); ?>" target="_blank" rel="noopener noreferrer" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs uppercase tracking-wider flex items-center justify-center gap-2">
                            <i class="bi bi-whatsapp text-base"></i> WhatsApp Sales Desk
                        </a>
                        <a href="<?php echo htmlspecialchars($social_fb); ?>" target="_blank" rel="noopener noreferrer" class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs uppercase tracking-wider flex items-center justify-center gap-2">
                            <i class="bi bi-facebook text-base"></i> Manga Muhammad on Facebook
                        </a>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-3">
                <form action="contact.php" method="POST" class="p-8 rounded-3xl bg-slate-50 dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 space-y-4">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-white mb-2">Send a Direct Inquiry</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Full Name *</label>
                            <input type="text" name="name" required class="w-full bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Email *</label>
                            <input type="email" name="email" required class="w-full bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Phone / WhatsApp</label>
                            <input type="text" name="phone" class="w-full bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Subject *</label>
                            <input type="text" name="subject" required placeholder="Car Inquiry / Swap / Inspection" class="w-full bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Message *</label>
                        <textarea name="message" rows="4" required placeholder="Tell us which vehicle you are interested in or details of the car you want to swap..." class="w-full bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white"></textarea>
                    </div>
                    <button type="submit" class="w-full py-3.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold text-xs uppercase tracking-wider shadow-md">
                        Send Inquiry to Manga Automobiles
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
