<?php
/**
 * Vehicle Detail Showcase — Manga Automobiles
 * Displays multi-photo gallery, walkaround video, per-car social media links, specs, financing estimator & inspection booking.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_helper.php';

$car_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$car = null;
$similar_cars = [];
$errors = [];

// Handle Test Drive / Inspection Booking POST Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_inspection'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "CSRF Verification Failed. Please try submitting again.";
    } else {
        $name = sanitize_input($_POST['name'] ?? '');
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL) ? sanitize_input($_POST['email']) : '';
        $phone = sanitize_input($_POST['phone'] ?? '');
        $booking_date = sanitize_input($_POST['booking_date'] ?? '');
        $booking_time = sanitize_input($_POST['booking_time'] ?? '');
        $inspection_type = sanitize_input($_POST['inspection_type'] ?? 'in_person');
        $user_id = is_logged_in() ? $_SESSION['user_id'] : null;

        if (empty($name)) $errors[] = "Please provide your full name.";
        if (empty($email)) $errors[] = "Please provide a valid email address.";
        if (empty($phone)) $errors[] = "Please provide your contact phone number.";
        if (empty($booking_date)) $errors[] = "Please select a preferred date.";
        if (empty($booking_time)) $errors[] = "Please select a preferred time.";

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO inspection_requests (property_id, user_id, name, email, phone, preferred_date, preferred_time, inspection_type, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'requested')
                ");
                $stmt->execute([$car_id, $user_id, $name, $email, $phone, $booking_date, $booking_time, $inspection_type]);

                try {
                    $log = $pdo->prepare("INSERT INTO audit_logs (username, action, ip_address) VALUES (?, ?, ?)");
                    $log->execute([$email, "Requested Vehicle Inspection ID: {$car_id}", $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
                } catch (Exception $e) {}

                set_flash_message('success', 'Vehicle inspection / test drive request submitted! Manga Automobiles will confirm your appointment shortly.');
                redirect("car-detail.php?id={$car_id}&booked=1");
                exit;
            } catch (Exception $e) {
                error_log("Inspection Booking Error: " . $e->getMessage());
                $errors[] = "Failed to submit booking request. Please try again.";
            }
        }
    }
}

// Fetch vehicle from database
try {
    $is_staff_admin = is_logged_in() && (is_admin() || is_super_admin() || has_permission('properties.manage'));
    if ($is_staff_admin) {
        $stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ?");
        $stmt->execute([$car_id]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM properties WHERE id = ? AND listing_status = 'active'");
        $stmt->execute([$car_id]);
    }
    $car = $stmt->fetch();
} catch (Exception $e) {
    error_log("Car Detail Fetch Error: " . $e->getMessage());
}

if (!$car) {
    set_flash_message('danger', 'The requested vehicle could not be found in our showroom.');
    redirect('cars.php');
    exit;
}

$car['agent_name'] = $car['agent_name'] ?: 'Manga Muhammad';
$car['latitude'] = !empty($car['latitude']) ? floatval($car['latitude']) : 9.0765;
$car['longitude'] = !empty($car['longitude']) ? floatval($car['longitude']) : 7.4986;

// Build combined gallery (cover + additional photos)
$cover_url = resolve_image_url($car['image_url'] ?? 'assets/images/logo.png');
$gallery = [];
if (!empty($car['gallery_urls'])) {
    foreach (explode(',', $car['gallery_urls']) as $img) {
        $img = trim($img);
        if ($img !== '') {
            $gallery[] = resolve_image_url($img);
        }
    }
}
$all_photos = array_values(array_unique(array_merge([$cover_url], $gallery)));

// Similar vehicles
try {
    $sim_stmt = $pdo->prepare("SELECT * FROM properties WHERE listing_status = 'active' AND id != ? ORDER BY (category = ?) DESC, id DESC LIMIT 3");
    $sim_stmt->execute([$car_id, $car['category']]);
    $similar_cars = $sim_stmt->fetchAll();
} catch (Exception $e) {}

$deal_label = $car['type'] === 'swap' ? 'SALE / SWAP ACCEPTED' : ($car['type'] === 'preorder' ? 'PRE-ORDER' : ($car['type'] === 'rent' ? 'EXECUTIVE RENTAL' : 'FOR SALE'));
$whatsapp_link = get_car_whatsapp_url($car);

$page_title = htmlspecialchars($car['title']) . " — " . setting('company_name', 'Manga Automobiles');
require_once __DIR__ . '/includes/header.php';
?>

<section class="py-8 sm:py-12 bg-slate-50 dark:bg-slate-950 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Breadcrumb -->
        <nav aria-label="Breadcrumb" class="flex mb-6 text-xs text-slate-400 space-x-2 items-center">
            <a href="index.php" class="hover:text-amber-500 transition-colors">Home</a>
            <span>/</span>
            <a href="cars.php" class="hover:text-amber-500 transition-colors">Showroom</a>
            <span>/</span>
            <span class="text-slate-900 dark:text-white font-bold truncate max-w-xs sm:max-w-md"><?php echo htmlspecialchars($car['title']); ?></span>
        </nav>

        <?php echo display_flash_message(); ?>
        <?php if (!empty($errors)): ?>
            <div class="mb-6 border-l-4 border-rose-500 bg-rose-50 dark:bg-rose-950/30 p-4 rounded-r-xl shadow-sm">
                <ul class="list-disc pl-5 text-xs text-rose-700 dark:text-rose-300 space-y-1 font-semibold">
                    <?php foreach ($errors as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Vehicle Header Card -->
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8 bg-white dark:bg-slate-900 p-6 sm:p-8 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-sm">
            <div>
                <div class="flex flex-wrap gap-2 mb-3">
                    <span class="inline-block px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider bg-amber-500/15 text-amber-600 dark:text-amber-400 rounded-full border border-amber-500/30">
                        <?php echo htmlspecialchars($deal_label); ?>
                    </span>
                    <span class="inline-block px-3 py-1 text-[10px] font-bold uppercase tracking-wider bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-full">
                        <?php echo htmlspecialchars(strtoupper($car['category'] ?: 'SUV')); ?>
                    </span>
                    <span class="inline-block px-3 py-1 text-[10px] font-bold uppercase tracking-wider bg-blue-500/10 text-blue-600 dark:text-blue-400 rounded-full">
                        <?php echo htmlspecialchars($car['car_condition'] ?: 'Foreign Used'); ?>
                    </span>
                    <?php if (!empty($car['customs_cleared'])): ?>
                        <span class="inline-block px-3 py-1 text-[10px] font-bold uppercase tracking-wider bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 rounded-full">
                            <i class="bi bi-patch-check-fill mr-1"></i> Customs Cleared
                        </span>
                    <?php endif; ?>
                </div>
                <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900 dark:text-white tracking-tight leading-tight mb-2">
                    <?php echo htmlspecialchars($car['title']); ?>
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 flex items-center font-medium">
                    <i class="bi bi-geo-alt-fill text-amber-500 mr-2 text-base"></i> <?php echo htmlspecialchars($car['location']); ?>
                </p>
            </div>
            <div class="text-left md:text-right shrink-0 border-t md:border-t-0 pt-4 md:pt-0 border-slate-100 dark:border-slate-800">
                <span class="text-2xl sm:text-4xl font-extrabold text-amber-500 block tracking-tight"><?php echo format_currency($car['price']); ?></span>
                <span class="text-[10px] text-slate-400 uppercase tracking-widest font-bold">
                    <?php echo ($car['type'] === 'rent') ? 'executive daily/charter rate' : 'negotiable &bull; swap options available'; ?>
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 sm:gap-10">

            <!-- Main Column: Interactive Gallery, Video, Social Links, Specs & Financing -->
            <div class="lg:col-span-2 space-y-8">

                <!-- Main Interactive Car Photo Showcase -->
                <div class="space-y-3">
                    <div class="h-[300px] sm:h-[460px] rounded-3xl overflow-hidden border border-slate-200/80 dark:border-slate-800 shadow-md bg-slate-900 relative">
                        <img id="main-car-photo" src="<?php echo htmlspecialchars($cover_url); ?>" alt="<?php echo htmlspecialchars($car['title']); ?>" class="w-full h-full object-cover transition-opacity duration-300">
                        <span class="absolute bottom-4 right-4 bg-slate-950/80 text-white text-[10px] font-bold px-3 py-1.5 rounded-full backdrop-blur-md">
                            <i class="bi bi-images text-amber-400 mr-1"></i> <?php echo count($all_photos); ?> Photos
                        </span>
                    </div>

                    <?php if (count($all_photos) > 1): ?>
                        <div class="grid grid-cols-4 sm:grid-cols-5 gap-2.5">
                            <?php foreach ($all_photos as $idx => $photo): ?>
                                <button type="button" onclick="swapMainPhoto('<?php echo htmlspecialchars($photo, ENT_QUOTES); ?>', this)" class="car-thumb h-20 sm:h-24 rounded-2xl overflow-hidden border-2 <?php echo $idx === 0 ? 'border-amber-500' : 'border-transparent hover:border-amber-400'; ?> bg-slate-900 transition-all focus:outline-none">
                                    <img src="<?php echo htmlspecialchars($photo); ?>" alt="Vehicle angle <?php echo $idx + 1; ?>" class="w-full h-full object-cover">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Per-Car Social Media Showcase Links -->
                <?php if (!empty($car['facebook_url']) || !empty($car['instagram_url']) || !empty($car['tiktok_url']) || !empty($car['youtube_url'])): ?>
                    <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 rounded-3xl shadow-sm">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <span class="text-[10px] font-extrabold text-amber-500 uppercase tracking-widest block mb-1">Verified Social Listing</span>
                                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">View This Exact Car on Our Social Media</h3>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <?php if (!empty($car['facebook_url'])): ?>
                                    <a href="<?php echo htmlspecialchars($car['facebook_url']); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition-colors shadow-sm">
                                        <i class="bi bi-facebook"></i> Facebook Post
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($car['instagram_url'])): ?>
                                    <a href="<?php echo htmlspecialchars($car['instagram_url']); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-pink-600 to-purple-600 hover:opacity-90 text-white text-xs font-bold transition-opacity shadow-sm">
                                        <i class="bi bi-instagram"></i> Instagram
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($car['tiktok_url'])): ?>
                                    <a href="<?php echo htmlspecialchars($car['tiktok_url']); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-900 dark:bg-black hover:bg-slate-800 text-white text-xs font-bold border border-slate-700 transition-colors shadow-sm">
                                        <i class="bi bi-tiktok"></i> TikTok
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($car['youtube_url'])): ?>
                                    <a href="<?php echo htmlspecialchars($car['youtube_url']); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition-colors shadow-sm">
                                        <i class="bi bi-youtube"></i> YouTube
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Vehicle Video Walkthrough -->
                <?php if (!empty($car['video_url'])): ?>
                    <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 sm:p-8 rounded-3xl shadow-sm">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                                <i class="bi bi-camera-video-fill text-amber-500"></i> Vehicle Video Walkaround
                            </h3>
                            <span class="text-[10px] font-bold text-emerald-500 uppercase tracking-wider">HD Showcase</span>
                        </div>
                        <?php echo render_car_video_player($car['video_url'], $car['image_url'] ?? '', $car['title']); ?>
                    </div>
                <?php endif; ?>

                <!-- Technical Specifications Grid -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 sm:p-8 rounded-3xl shadow-sm">
                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white uppercase tracking-wider mb-6">Vehicle Specifications</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
                        <div class="p-4 bg-slate-50 dark:bg-slate-950 rounded-2xl border border-slate-100 dark:border-slate-800 text-center">
                            <i class="bi bi-calendar3 text-amber-500 text-lg block mb-1"></i>
                            <span class="text-slate-400 block text-[9px] uppercase font-bold">Model Year</span>
                            <span class="font-extrabold text-slate-900 dark:text-white text-sm"><?php echo intval($car['model_year'] ?: date('Y')); ?></span>
                        </div>
                        <div class="p-4 bg-slate-50 dark:bg-slate-950 rounded-2xl border border-slate-100 dark:border-slate-800 text-center">
                            <i class="bi bi-speedometer2 text-amber-500 text-lg block mb-1"></i>
                            <span class="text-slate-400 block text-[9px] uppercase font-bold">Mileage</span>
                            <span class="font-extrabold text-slate-900 dark:text-white text-sm"><?php echo number_format(intval($car['mileage'] ?? 0)); ?> km</span>
                        </div>
                        <div class="p-4 bg-slate-50 dark:bg-slate-950 rounded-2xl border border-slate-100 dark:border-slate-800 text-center">
                            <i class="bi bi-gear-fill text-amber-500 text-lg block mb-1"></i>
                            <span class="text-slate-400 block text-[9px] uppercase font-bold">Transmission</span>
                            <span class="font-extrabold text-slate-900 dark:text-white text-xs"><?php echo htmlspecialchars($car['transmission'] ?: 'Automatic'); ?></span>
                        </div>
                        <div class="p-4 bg-slate-50 dark:bg-slate-950 rounded-2xl border border-slate-100 dark:border-slate-800 text-center">
                            <i class="bi bi-fuel-pump-fill text-amber-500 text-lg block mb-1"></i>
                            <span class="text-slate-400 block text-[9px] uppercase font-bold">Fuel Type</span>
                            <span class="font-extrabold text-slate-900 dark:text-white text-sm"><?php echo htmlspecialchars($car['fuel_type'] ?: 'Petrol'); ?></span>
                        </div>
                        <?php if (!empty($car['engine_spec'])): ?>
                            <div class="p-4 bg-slate-50 dark:bg-slate-950 rounded-2xl border border-slate-100 dark:border-slate-800 text-center">
                                <i class="bi bi-cpu-fill text-amber-500 text-lg block mb-1"></i>
                                <span class="text-slate-400 block text-[9px] uppercase font-bold">Engine</span>
                                <span class="font-extrabold text-slate-900 dark:text-white text-xs"><?php echo htmlspecialchars($car['engine_spec']); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($car['exterior_color'])): ?>
                            <div class="p-4 bg-slate-50 dark:bg-slate-950 rounded-2xl border border-slate-100 dark:border-slate-800 text-center">
                                <i class="bi bi-palette-fill text-amber-500 text-lg block mb-1"></i>
                                <span class="text-slate-400 block text-[9px] uppercase font-bold">Exterior</span>
                                <span class="font-extrabold text-slate-900 dark:text-white text-xs"><?php echo htmlspecialchars($car['exterior_color']); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($car['interior_color'])): ?>
                            <div class="p-4 bg-slate-50 dark:bg-slate-950 rounded-2xl border border-slate-100 dark:border-slate-800 text-center">
                                <i class="bi bi-stars text-amber-500 text-lg block mb-1"></i>
                                <span class="text-slate-400 block text-[9px] uppercase font-bold">Interior</span>
                                <span class="font-extrabold text-slate-900 dark:text-white text-xs"><?php echo htmlspecialchars($car['interior_color']); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($car['vin_number'])): ?>
                            <div class="p-4 bg-slate-50 dark:bg-slate-950 rounded-2xl border border-slate-100 dark:border-slate-800 text-center">
                                <i class="bi bi-upc-scan text-amber-500 text-lg block mb-1"></i>
                                <span class="text-slate-400 block text-[9px] uppercase font-bold">VIN / Chassis</span>
                                <span class="font-mono font-bold text-slate-900 dark:text-white text-[11px] break-all"><?php echo htmlspecialchars($car['vin_number']); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Vehicle Overview -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 sm:p-8 rounded-3xl shadow-sm space-y-5">
                    <h3 class="text-lg font-extrabold text-slate-900 dark:text-white tracking-tight">Vehicle Overview & Provenance</h3>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed whitespace-pre-line">
                        <?php echo htmlspecialchars($car['description']); ?>
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-4 border-t border-slate-100 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300">
                        <span class="flex items-center"><i class="bi bi-shield-check text-amber-500 mr-2.5 text-sm"></i> Verified Chassis & Accident-Free Report</span>
                        <span class="flex items-center"><i class="bi bi-file-earmark-check text-amber-500 mr-2.5 text-sm"></i> Authentic Nigerian Customs Duty Papers</span>
                        <span class="flex items-center"><i class="bi bi-arrow-left-right text-amber-500 mr-2.5 text-sm"></i> Trade-In & Upgrade Swap Welcome</span>
                        <span class="flex items-center"><i class="bi bi-truck text-amber-500 mr-2.5 text-sm"></i> Insured Nationwide Flatbed Delivery</span>
                    </div>
                </div>

                <!-- Auto Financing Estimator -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 sm:p-8 rounded-3xl shadow-sm">
                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white uppercase tracking-wider mb-1">Auto Financing Estimator</h3>
                    <p class="text-xs text-slate-400 mb-6">Estimate your monthly payment plan with our partner banks.</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs mb-6">
                        <div>
                            <label for="calc-price" class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Vehicle Price (₦)</label>
                            <input type="number" id="calc-price" value="<?php echo floatval($car['price']); ?>" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl p-3 text-xs font-semibold text-slate-900 dark:text-white">
                        </div>
                        <div>
                            <label for="calc-down-pct" class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Down Payment (%)</label>
                            <input type="number" id="calc-down-pct" value="30" min="0" max="90" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl p-3 text-xs font-semibold text-slate-900 dark:text-white">
                        </div>
                        <div>
                            <label for="calc-rate" class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Annual Rate (%)</label>
                            <input type="number" id="calc-rate" value="18" step="0.5" min="1" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl p-3 text-xs font-semibold text-slate-900 dark:text-white">
                        </div>
                        <div>
                            <label for="calc-months" class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Tenure (Months)</label>
                            <input type="number" id="calc-months" value="36" min="6" max="72" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl p-3 text-xs font-semibold text-slate-900 dark:text-white">
                        </div>
                    </div>
                    <div class="p-4 bg-slate-50 dark:bg-slate-950 border border-slate-200/80 dark:border-slate-800 rounded-2xl flex justify-between items-center">
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider">Est. Monthly Payment:</span>
                        <span id="monthly-payment-res" class="text-lg sm:text-xl font-extrabold text-emerald-600 dark:text-emerald-400">₦0.00</span>
                    </div>
                </div>
            </div>

            <!-- Sidebar: Direct WhatsApp, Showroom Advisor & Test Drive / Inspection Form -->
            <div class="space-y-6">
                <div class="lg:sticky lg:top-24 space-y-6">

                    <!-- Direct Dealership Desk -->
                    <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 sm:p-7 rounded-3xl shadow-sm space-y-3.5">
                        <div class="flex items-center space-x-3 pb-4 border-b border-slate-100 dark:border-slate-800">
                            <div class="w-11 h-11 rounded-full bg-amber-500/15 text-amber-500 flex items-center justify-center font-bold text-xl">
                                <i class="bi bi-person-badge-fill"></i>
                            </div>
                            <div>
                                <span class="block text-[9px] uppercase font-bold text-slate-400 tracking-wider">Manga Automobiles Desk</span>
                                <span class="font-extrabold text-slate-900 dark:text-white text-sm"><?php echo htmlspecialchars($car['agent_name']); ?></span>
                            </div>
                        </div>

                        <a href="<?php echo htmlspecialchars($whatsapp_link); ?>" target="_blank" rel="noopener noreferrer" class="w-full py-3.5 bg-emerald-600 text-white font-extrabold uppercase tracking-wider text-xs rounded-xl hover:bg-emerald-700 transition-colors shadow-md flex items-center justify-center space-x-2">
                            <i class="bi bi-whatsapp text-lg"></i>
                            <span>Chat on WhatsApp</span>
                        </a>

                        <a href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', setting('company_phone', '+2348099999915'))); ?>" class="w-full py-3 bg-slate-900 dark:bg-slate-800 hover:bg-amber-500 hover:text-slate-950 text-white font-bold uppercase tracking-wider text-xs rounded-xl transition-colors flex items-center justify-center space-x-2">
                            <i class="bi bi-telephone-fill"></i>
                            <span>Call <?php echo htmlspecialchars(setting('company_phone')); ?></span>
                        </a>
                    </div>

                    <!-- Book Inspection / Test Drive Form -->
                    <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 sm:p-7 rounded-3xl shadow-sm">
                        <h3 class="text-lg font-extrabold text-slate-900 dark:text-white tracking-tight mb-1">Book Inspection / Test Drive</h3>
                        <p class="text-xs text-slate-400 mb-5">Visit our Maitama showroom or request a live WhatsApp video walkaround.</p>

                        <form action="car-detail.php?id=<?php echo $car_id; ?>" method="POST" class="space-y-3.5">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <input type="hidden" name="book_inspection" value="1">

                            <div>
                                <label for="insp_name" class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Full Name</label>
                                <input type="text" id="insp_name" name="name" required placeholder="Your full name" value="<?php echo is_logged_in() ? htmlspecialchars($_SESSION['user_name'] ?? '') : ''; ?>" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2.5 text-xs text-slate-900 dark:text-white">
                            </div>

                            <div>
                                <label for="insp_email" class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Email Address</label>
                                <input type="email" id="insp_email" name="email" required placeholder="you@example.com" value="<?php echo is_logged_in() ? htmlspecialchars($_SESSION['user_email'] ?? '') : ''; ?>" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2.5 text-xs text-slate-900 dark:text-white">
                            </div>

                            <div>
                                <label for="insp_phone" class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Phone / WhatsApp</label>
                                <input type="text" id="insp_phone" name="phone" required placeholder="+234 800 000 0000" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2.5 text-xs text-slate-900 dark:text-white">
                            </div>

                            <div>
                                <label for="insp_type" class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Inspection Format</label>
                                <select id="insp_type" name="inspection_type" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2.5 text-xs text-slate-900 dark:text-white">
                                    <option value="in_person">Showroom Physical Inspection & Test Drive</option>
                                    <option value="virtual">Live Video Call Walkaround</option>
                                </select>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="insp_date" class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Date</label>
                                    <input type="date" id="insp_date" name="booking_date" required min="<?php echo date('Y-m-d'); ?>" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2.5 text-xs text-slate-900 dark:text-white">
                                </div>
                                <div>
                                    <label for="insp_time" class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Time</label>
                                    <input type="time" id="insp_time" name="booking_time" required class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2.5 text-xs text-slate-900 dark:text-white">
                                </div>
                            </div>

                            <button type="submit" class="w-full bg-amber-500 text-slate-950 font-extrabold uppercase tracking-wider text-xs py-3.5 rounded-xl hover:bg-amber-600 transition-colors shadow-md">
                                Confirm Inspection Request
                            </button>
                        </form>
                    </div>

                </div>
            </div>
        </div>

        <!-- Similar Vehicles -->
        <?php if (!empty($similar_cars)): ?>
            <div class="mt-16 pt-12 border-t border-slate-200/80 dark:border-slate-800">
                <h3 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight mb-8">More Vehicles in Our Showroom</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-8">
                    <?php foreach ($similar_cars as $sim): ?>
                        <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-3xl overflow-hidden shadow-sm hover:shadow-md transition-shadow">
                            <div class="h-48 overflow-hidden bg-slate-900">
                                <img src="<?php echo htmlspecialchars(resolve_image_url($sim['image_url'] ?? 'assets/images/logo.png')); ?>" alt="<?php echo htmlspecialchars($sim['title']); ?>" class="w-full h-full object-cover">
                            </div>
                            <div class="p-6">
                                <span class="text-[9px] font-bold text-amber-500 uppercase tracking-wider block mb-1"><?php echo htmlspecialchars(strtoupper($sim['category'] ?: 'SUV')); ?> &bull; <?php echo intval($sim['model_year'] ?: date('Y')); ?></span>
                                <h4 class="font-bold text-slate-900 dark:text-white text-sm mb-2 truncate"><?php echo htmlspecialchars($sim['title']); ?></h4>
                                <span class="text-sm font-extrabold text-slate-900 dark:text-white block mb-4"><?php echo format_currency($sim['price']); ?></span>
                                <a href="car-detail.php?id=<?php echo $sim['id']; ?>" class="inline-flex items-center text-xs font-bold text-amber-500 hover:text-amber-600 uppercase tracking-wider">
                                    Inspect Vehicle <i class="bi bi-arrow-right ml-1.5"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</section>

<script>
function swapMainPhoto(src, btn) {
    const main = document.getElementById('main-car-photo');
    if (main) main.src = src;
    document.querySelectorAll('.car-thumb').forEach(el => {
        el.classList.remove('border-amber-500');
        el.classList.add('border-transparent');
    });
    if (btn) {
        btn.classList.remove('border-transparent');
        btn.classList.add('border-amber-500');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const priceInput = document.getElementById('calc-price');
    const downInput = document.getElementById('calc-down-pct');
    const rateInput = document.getElementById('calc-rate');
    const monthsInput = document.getElementById('calc-months');
    const resOutput = document.getElementById('monthly-payment-res');

    if (priceInput && downInput && rateInput && monthsInput && resOutput) {
        const calculateAutoLoan = () => {
            const principal = (+priceInput.value || 0) * (1 - ((+downInput.value || 0) / 100));
            const monthlyRate = ((+rateInput.value || 0) / 100) / 12;
            const totalMonths = +monthsInput.value || 0;
            if (principal <= 0 || monthlyRate <= 0 || totalMonths <= 0) {
                resOutput.innerText = '₦0.00';
                return;
            }
            const payment = principal * (monthlyRate * Math.pow(1 + monthlyRate, totalMonths)) / (Math.pow(1 + monthlyRate, totalMonths) - 1);
            resOutput.innerText = '₦' + payment.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        };
        [priceInput, downInput, rateInput, monthsInput].forEach(inp => inp.addEventListener('input', calculateAutoLoan));
        calculateAutoLoan();
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
