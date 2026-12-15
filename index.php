<?php
/**
 * Homepage — Manga Automobiles
 * Luxury & Performance Car Dealership — Maitama, Abuja, Nigeria
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';

// Fetch all active showroom vehicles dynamically from DB
$featured_cars = [];
$total_cars = 0;
try {
    $total_cars = (int) $pdo->query("SELECT COUNT(*) FROM properties WHERE listing_status = 'active'")->fetchColumn();
    $stmt = $pdo->query("SELECT * FROM properties WHERE listing_status = 'active' ORDER BY id ASC LIMIT 6");
    $featured_cars = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Homepage Cars Fetch Error: " . $e->getMessage());
}

$spotlight_car = $featured_cars[0] ?? null;
$hero_video_url = setting('hero_video_url', 'assets/videos/manga_hero.mp4');
$hero_fb_url = setting('hero_facebook_video_url', 'https://web.facebook.com/search/top?q=manga%20muhammad');
$social_fb = setting('social_facebook', 'https://web.facebook.com/search/top?q=manga%20muhammad');
$wa_num = preg_replace('/[^0-9]/', '', setting('whatsapp_number', '2348099999915'));
?>

<!-- Redesigned Editorial Luxury Automotive Hero Section -->
<section class="relative min-h-[88vh] flex items-center overflow-hidden bg-[#070a12] text-white py-14 sm:py-20 lg:py-24">
    <!-- Full-Bleed Local HD Showroom Video -->
    <video id="hero-bg-video" autoplay muted loop playsinline poster="<?php echo htmlspecialchars(resolve_image_url($spotlight_car['image_url'] ?? 'uploads/cars/lamborghini-urus-2023.jpg')); ?>" class="absolute inset-0 w-full h-full object-cover opacity-40 scale-105">
        <source src="<?php echo htmlspecialchars(resolve_image_url($hero_video_url)); ?>" type="video/mp4">
    </video>

    <!-- Multi-Layer Luxury Obsidian Vignette -->
    <div class="absolute inset-0 bg-gradient-to-r from-[#070a12]/95 via-[#070a12]/80 to-[#070a12]/45"></div>
    <div class="absolute inset-0 bg-gradient-to-t from-[#070a12] via-transparent to-[#070a12]/50"></div>

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">

            <!-- Left Column: Editorial Brand Statement & Precision Single-Line CTAs -->
            <div class="lg:col-span-7 space-y-6">
                <div class="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-white/5 border border-amber-500/30 backdrop-blur-md">
                    <span class="h-2 w-2 rounded-full bg-amber-400 animate-pulse"></span>
                    <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-[0.2em] text-amber-400 whitespace-nowrap">Maitama, Abuja &bull; Curated by Manga Muhammad</span>
                </div>

                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-[1.06] text-white">
                    Drive Extraordinary.<br>
                    <span class="text-gradient-gold">Manga Automobiles.</span>
                </h1>

                <p class="text-sm sm:text-base text-slate-300 leading-relaxed max-w-xl text-justify">
                    Abuja's premier destination for verified supercars, flagship luxury SUVs, and pristine foreign-used executive vehicles. Every automobile in our showroom is hand-inspected with verified VIN history, authentic Nigerian Customs duty clearance, HD video walkarounds, and direct social showcase links.
                </p>

                <!-- Precision Non-Wrapping Action Bar -->
                <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3 pt-2">
                    <a href="cars.php" class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-gradient-to-r from-amber-500 to-amber-400 hover:from-amber-400 hover:to-amber-300 text-slate-950 font-bold text-xs uppercase tracking-wider shadow-lg shadow-amber-500/20 transition-all whitespace-nowrap">
                        <i class="bi bi-car-front-fill text-sm"></i>
                        <span>Explore Showroom</span>
                        <i class="bi bi-arrow-right text-xs"></i>
                    </a>

                    <a href="<?php echo htmlspecialchars($hero_fb_url); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-white/10 hover:bg-blue-600 border border-white/20 hover:border-blue-500 text-white font-semibold text-xs uppercase tracking-wider backdrop-blur-md transition-all whitespace-nowrap">
                        <i class="bi bi-facebook text-sm text-blue-400 group-hover:text-white"></i>
                        <span>Facebook Videos</span>
                    </a>

                    <a href="https://wa.me/<?php echo htmlspecialchars($wa_num); ?>?text=<?php echo rawurlencode('Hello Manga Automobiles, I would like to inquire about your available vehicles in Abuja.'); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-full bg-emerald-600/20 hover:bg-emerald-600 border border-emerald-500/40 text-emerald-300 hover:text-white font-semibold text-xs uppercase tracking-wider backdrop-blur-md transition-all whitespace-nowrap">
                        <i class="bi bi-whatsapp text-sm"></i>
                        <span>WhatsApp Sales</span>
                    </a>
                </div>

                <!-- Trust Micro-Strip -->
                <div class="grid grid-cols-3 gap-4 pt-6 border-t border-white/10 max-w-lg">
                    <div>
                        <span class="block text-xl sm:text-2xl font-extrabold text-white"><?php echo max(7, $total_cars); ?>+</span>
                        <span class="block text-[10px] uppercase tracking-widest text-slate-400 font-semibold">Live In Stock</span>
                    </div>
                    <div>
                        <span class="block text-xl sm:text-2xl font-extrabold text-amber-400">100%</span>
                        <span class="block text-[10px] uppercase tracking-widest text-slate-400 font-semibold">Duty Cleared</span>
                    </div>
                    <div>
                        <span class="block text-xl sm:text-2xl font-extrabold text-white">36 States</span>
                        <span class="block text-[10px] uppercase tracking-widest text-slate-400 font-semibold">VIP Delivery</span>
                    </div>
                </div>
            </div>

            <!-- Right Column: Dynamic Showroom Spotlight Card + Video Reel Trigger -->
            <div class="lg:col-span-5">
                <?php if ($spotlight_car): ?>
                    <div class="rounded-3xl bg-white/[0.06] border border-white/15 backdrop-blur-xl p-3 sm:p-4 shadow-2xl">
                        <div class="relative rounded-2xl overflow-hidden aspect-[4/3] bg-slate-900">
                            <img src="<?php echo htmlspecialchars(resolve_image_url($spotlight_car['image_url'])); ?>" alt="<?php echo htmlspecialchars($spotlight_car['title']); ?>" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-transparent to-transparent"></div>

                            <button type="button" onclick="openHeroVideoModal()" class="absolute top-3.5 right-3.5 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-slate-950/80 hover:bg-amber-500 text-white hover:text-slate-950 border border-white/15 text-[11px] font-bold backdrop-blur-md transition-all whitespace-nowrap">
                                <i class="bi bi-play-fill text-sm"></i>
                                <span>Play Reel</span>
                            </button>

                            <span class="absolute top-3.5 left-3.5 px-3 py-1 rounded-full bg-amber-500 text-slate-950 text-[10px] font-extrabold uppercase tracking-wider">
                                Spotlight Arrival
                            </span>

                            <div class="absolute bottom-3.5 left-4 right-4 flex items-end justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="block text-[10px] font-bold uppercase tracking-widest text-amber-400">
                                        <?php echo htmlspecialchars($spotlight_car['car_condition'] ?: 'Foreign Used'); ?> &bull; <?php echo intval($spotlight_car['model_year']); ?>
                                    </span>
                                    <h2 class="text-base sm:text-lg font-extrabold text-white truncate">
                                        <?php echo htmlspecialchars($spotlight_car['title']); ?>
                                    </h2>
                                </div>
                                <span class="text-sm sm:text-base font-extrabold text-amber-400 whitespace-nowrap">
                                    <?php echo format_currency($spotlight_car['price']); ?>
                                </span>
                            </div>
                        </div>

                        <div class="pt-3.5 px-1 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 text-[11px] text-slate-300 truncate">
                                <span><i class="bi bi-speedometer2 text-amber-400 mr-1"></i><?php echo number_format(intval($spotlight_car['mileage'] ?? 0)); ?> km</span>
                                <span class="hidden sm:inline"><i class="bi bi-fuel-pump text-amber-400 mr-1"></i><?php echo htmlspecialchars($spotlight_car['fuel_type'] ?: 'Petrol'); ?></span>
                            </div>
                            <a href="car-detail.php?id=<?php echo $spotlight_car['id']; ?>" class="inline-flex items-center gap-1.5 text-xs font-bold text-amber-400 hover:text-amber-300 whitespace-nowrap">
                                <span>Inspect Car</span>
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</section>

<!-- Live Showroom Vehicles (100% Dynamic from Database) -->
<section class="py-16 sm:py-24 bg-slate-50 dark:bg-gray-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-12">
            <div>
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-amber-500 mb-2 block">Live Abuja Showroom</span>
                <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-slate-900 dark:text-white">Available Vehicles</h2>
            </div>
            <a href="cars.php" class="text-xs font-bold text-amber-500 hover:underline uppercase tracking-wider inline-flex items-center gap-1.5 whitespace-nowrap">
                View All <?php echo $total_cars; ?> Vehicles <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <?php if (empty($featured_cars)): ?>
            <div class="text-center py-16 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 px-6">
                <i class="bi bi-car-front text-4xl text-slate-300 dark:text-slate-700 mb-3 block"></i>
                <p class="text-sm text-slate-500 max-w-md mx-auto">Showroom inventory is currently being updated. Contact Manga Automobiles on WhatsApp for immediate stock availability.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
                <?php foreach ($featured_cars as $car): ?>
                    <?php
                        $gal_list = !empty($car['gallery_urls']) ? array_filter(array_map('trim', explode(',', $car['gallery_urls']))) : [];
                        $photo_count = max(1, count(array_unique(array_merge([$car['image_url']], $gal_list))));
                        $deal_label = $car['type'] === 'swap' ? 'SALE / SWAP' : ($car['type'] === 'preorder' ? 'PRE-ORDER' : ($car['type'] === 'rent' ? 'RENTAL' : 'FOR SALE'));
                    ?>
                    <div class="bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 rounded-3xl overflow-hidden shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col justify-between group">
                        <div>
                            <div class="relative aspect-[4/3] overflow-hidden bg-slate-900">
                                <a href="car-detail.php?id=<?php echo $car['id']; ?>">
                                    <img src="<?php echo htmlspecialchars(resolve_image_url($car['image_url'])); ?>" alt="<?php echo htmlspecialchars($car['title']); ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                </a>
                                <span class="absolute top-3.5 left-3.5 bg-amber-500 text-slate-950 text-[10px] font-extrabold px-3 py-1 rounded-full uppercase tracking-wider shadow">
                                    <?php echo htmlspecialchars($deal_label); ?>
                                </span>
                                <div class="absolute top-3.5 right-3.5 flex items-center gap-1.5">
                                    <?php if (!empty($car['video_url'])): ?>
                                        <span class="bg-slate-950/85 text-emerald-400 text-[10px] font-bold px-2.5 py-1 rounded-full backdrop-blur-md flex items-center gap-1">
                                            <i class="bi bi-play-circle-fill"></i> Video
                                        </span>
                                    <?php endif; ?>
                                    <span class="bg-slate-950/85 text-white text-[10px] font-bold px-2.5 py-1 rounded-full backdrop-blur-md">
                                        <i class="bi bi-images text-amber-400"></i> <?php echo $photo_count; ?>
                                    </span>
                                </div>
                                <span class="absolute bottom-3 left-3.5 bg-slate-950/80 text-slate-100 text-[10px] font-semibold px-2.5 py-1 rounded-lg backdrop-blur-md">
                                    <?php echo htmlspecialchars($car['car_condition'] ?: 'Foreign Used'); ?>
                                </span>
                            </div>

                            <div class="p-5 sm:p-6">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <span class="text-lg font-extrabold text-amber-500"><?php echo format_currency($car['price']); ?></span>
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                        <?php echo htmlspecialchars(strtoupper($car['category'] ?: 'SUV')); ?>
                                    </span>
                                </div>

                                <h3 class="text-base font-extrabold text-slate-900 dark:text-white mb-2 line-clamp-1">
                                    <a href="car-detail.php?id=<?php echo $car['id']; ?>" class="hover:text-amber-500 transition-colors">
                                        <?php echo htmlspecialchars($car['title']); ?>
                                    </a>
                                </h3>

                                <p class="no-justify text-xs text-slate-500 dark:text-slate-400 flex items-center gap-1.5 mb-4 truncate">
                                    <i class="bi bi-geo-alt-fill text-amber-500 shrink-0"></i>
                                    <span class="truncate"><?php echo htmlspecialchars($car['location']); ?></span>
                                </p>

                                <div class="grid grid-cols-3 gap-2 text-[11px] text-slate-600 dark:text-slate-300 border-t border-slate-100 dark:border-slate-800 pt-3.5">
                                    <span class="flex items-center gap-1 truncate"><i class="bi bi-calendar3 text-amber-500"></i> <?php echo intval($car['model_year'] ?: date('Y')); ?></span>
                                    <span class="flex items-center gap-1 truncate"><i class="bi bi-speedometer2 text-amber-500"></i> <?php echo number_format(intval($car['mileage'] ?? 0)); ?> km</span>
                                    <span class="flex items-center gap-1 truncate"><i class="bi bi-gear-fill text-amber-500"></i> <?php echo htmlspecialchars(explode(' ', $car['transmission'] ?: 'Auto')[0]); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="px-5 sm:px-6 pb-5 sm:pb-6 pt-1 space-y-3">
                            <?php if (!empty($car['facebook_url']) || !empty($car['instagram_url']) || !empty($car['tiktok_url']) || !empty($car['youtube_url'])): ?>
                                <div class="flex items-center justify-between pt-2.5 border-t border-slate-100 dark:border-slate-800">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Social Post:</span>
                                    <div class="flex items-center gap-2">
                                        <?php if (!empty($car['facebook_url'])): ?>
                                            <a href="<?php echo htmlspecialchars($car['facebook_url']); ?>" target="_blank" rel="noopener noreferrer" class="h-7 w-7 rounded-full bg-blue-600/10 text-blue-600 hover:bg-blue-600 hover:text-white flex items-center justify-center transition-colors" title="View on Facebook"><i class="bi bi-facebook text-xs"></i></a>
                                        <?php endif; ?>
                                        <?php if (!empty($car['instagram_url'])): ?>
                                            <a href="<?php echo htmlspecialchars($car['instagram_url']); ?>" target="_blank" rel="noopener noreferrer" class="h-7 w-7 rounded-full bg-pink-500/10 text-pink-500 hover:bg-pink-500 hover:text-white flex items-center justify-center transition-colors" title="View on Instagram"><i class="bi bi-instagram text-xs"></i></a>
                                        <?php endif; ?>
                                        <?php if (!empty($car['tiktok_url'])): ?>
                                            <a href="<?php echo htmlspecialchars($car['tiktok_url']); ?>" target="_blank" rel="noopener noreferrer" class="h-7 w-7 rounded-full bg-slate-200 dark:bg-slate-800 text-slate-800 dark:text-white hover:bg-amber-500 hover:text-slate-950 flex items-center justify-center transition-colors" title="View on TikTok"><i class="bi bi-tiktok text-xs"></i></a>
                                        <?php endif; ?>
                                        <?php if (!empty($car['youtube_url'])): ?>
                                            <a href="<?php echo htmlspecialchars($car['youtube_url']); ?>" target="_blank" rel="noopener noreferrer" class="h-7 w-7 rounded-full bg-red-500/10 text-red-500 hover:bg-red-500 hover:text-white flex items-center justify-center transition-colors" title="Watch on YouTube"><i class="bi bi-youtube text-xs"></i></a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="grid grid-cols-2 gap-2">
                                <a href="car-detail.php?id=<?php echo $car['id']; ?>" class="text-center py-2.5 bg-slate-900 dark:bg-slate-800 hover:bg-amber-500 hover:text-slate-950 text-white font-bold text-[11px] rounded-xl uppercase tracking-wider transition-colors whitespace-nowrap">
                                    View Details
                                </a>
                                <a href="<?php echo htmlspecialchars(get_car_whatsapp_url($car)); ?>" target="_blank" rel="noopener noreferrer" class="text-center py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] rounded-xl uppercase tracking-wider transition-colors flex items-center justify-center gap-1 whitespace-nowrap">
                                    <i class="bi bi-whatsapp"></i> Inquire
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Why Manga Automobiles -->
<section class="py-16 sm:py-24 bg-white dark:bg-slate-900 border-t border-slate-200/60 dark:border-slate-800/60">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-3xl mx-auto mb-14 sm:text-center">
            <span class="text-xs font-bold uppercase tracking-[0.2em] text-amber-500 mb-2 block">The Manga Autos Standard</span>
            <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-slate-900 dark:text-white mb-4">Built on Trust, Speed & Provenance</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400 text-justify sm:text-center">From sourcing flagship supercars to seamless Abuja-to-Lagos doorstep delivery, every vehicle at Manga Automobiles is verified end-to-end for total buyer peace of mind.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="p-6 sm:p-7 rounded-3xl bg-slate-50 dark:bg-slate-950 border border-slate-200/60 dark:border-slate-800">
                <span class="h-12 w-12 rounded-2xl bg-amber-500/15 text-amber-500 flex items-center justify-center text-2xl mb-4"><i class="bi bi-shield-check"></i></span>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white mb-2">Verified VIN & Duty</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed text-justify">Every vehicle undergoes comprehensive chassis provenance checks, accident history verification, and genuine Nigerian Customs clearance before entering our showroom.</p>
            </div>
            <div class="p-6 sm:p-7 rounded-3xl bg-slate-50 dark:bg-slate-950 border border-slate-200/60 dark:border-slate-800">
                <span class="h-12 w-12 rounded-2xl bg-emerald-500/15 text-emerald-500 flex items-center justify-center text-2xl mb-4"><i class="bi bi-arrow-left-right"></i></span>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white mb-2">Instant Car Swaps</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed text-justify">Upgrade effortlessly by trading in your current vehicle with transparent market valuation, fast inspection, and same-day showroom handover.</p>
            </div>
            <div class="p-6 sm:p-7 rounded-3xl bg-slate-50 dark:bg-slate-950 border border-slate-200/60 dark:border-slate-800">
                <span class="h-12 w-12 rounded-2xl bg-blue-500/15 text-blue-500 flex items-center justify-center text-2xl mb-4"><i class="bi bi-camera-video-fill"></i></span>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white mb-2">HD Video & Reels</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed text-justify">Inspect real cold-starts, interior walkthroughs, and direct Facebook, Instagram, and TikTok reels linked to each specific automobile in stock.</p>
            </div>
            <div class="p-6 sm:p-7 rounded-3xl bg-slate-50 dark:bg-slate-950 border border-slate-200/60 dark:border-slate-800">
                <span class="h-12 w-12 rounded-2xl bg-amber-500/15 text-amber-500 flex items-center justify-center text-2xl mb-4"><i class="bi bi-truck"></i></span>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white mb-2">Concierge Delivery</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed text-justify">Insured flatbed vehicle delivery from our Maitama, Abuja showroom to Lagos, Kano, Port Harcourt, Kaduna, and all 36 states nationwide.</p>
            </div>
        </div>
    </div>
</section>

<!-- Connect with Manga Muhammad / Showroom CTA -->
<section class="py-16 sm:py-20 bg-[#070a12] text-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="rounded-3xl bg-gradient-to-br from-slate-900 to-[#0b101d] border border-slate-800 p-6 sm:p-12 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-8 shadow-2xl">
            <div class="max-w-2xl">
                <span class="inline-block text-[10px] font-extrabold uppercase tracking-[0.2em] text-amber-400 mb-3">Visit Our Abuja Showroom</span>
                <h2 class="text-2xl sm:text-4xl font-extrabold tracking-tight mb-4">Experience Manga Automobiles Live</h2>
                <p class="text-xs sm:text-sm text-slate-300 leading-relaxed mb-4 text-justify">
                    Visit our flagship lot at <strong class="text-white"><?php echo htmlspecialchars(setting('company_address')); ?></strong> or connect with <strong class="text-amber-400">Manga Muhammad</strong> on Facebook for daily new arrivals, walkaround reels, and exclusive Abuja showroom offers.
                </p>
                <p class="no-justify text-xs text-slate-400 flex flex-wrap gap-x-4 gap-y-1">
                    <span><i class="bi bi-telephone-fill text-amber-500 mr-1.5"></i> <?php echo htmlspecialchars(setting('company_phone')); ?></span>
                    <span><i class="bi bi-envelope-fill text-amber-500 mr-1.5"></i> <?php echo htmlspecialchars(setting('company_email')); ?></span>
                </p>
            </div>
            <div class="flex flex-col sm:flex-row gap-3 shrink-0 w-full lg:w-auto">
                <a href="<?php echo htmlspecialchars($social_fb); ?>" target="_blank" rel="noopener noreferrer" class="px-6 py-3.5 rounded-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs uppercase tracking-wider text-center flex items-center justify-center gap-2 whitespace-nowrap">
                    <i class="bi bi-facebook text-base"></i> Follow on Facebook
                </a>
                <a href="contact.php" class="px-6 py-3.5 rounded-full bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold text-xs uppercase tracking-wider text-center whitespace-nowrap">
                    Book VIP Visit
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Hero Showcase Video Modal -->
<div id="heroVideoModal" class="fixed inset-0 z-50 bg-slate-950/90 backdrop-blur-md flex items-center justify-center p-4 hidden">
    <div class="bg-slate-900 border border-slate-700 rounded-3xl p-4 sm:p-6 max-w-4xl w-full shadow-2xl">
        <div class="flex items-center justify-between gap-3 mb-4">
            <h3 class="text-sm sm:text-base font-extrabold text-white flex items-center gap-2 truncate">
                <i class="bi bi-play-circle-fill text-amber-500"></i> Manga Automobiles — Showroom Reel
            </h3>
            <div class="flex items-center gap-3 shrink-0">
                <a href="<?php echo htmlspecialchars($hero_fb_url); ?>" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-blue-400 hover:underline flex items-center gap-1 whitespace-nowrap">
                    <i class="bi bi-facebook"></i> Open on Facebook
                </a>
                <button type="button" onclick="closeHeroVideoModal()" class="text-slate-400 hover:text-white p-1" aria-label="Close video">
                    <i class="bi bi-x-lg text-lg"></i>
                </button>
            </div>
        </div>
        <div>
            <?php echo render_car_video_player($hero_video_url, $spotlight_car['image_url'] ?? 'uploads/cars/lamborghini-urus-2023.jpg', 'Manga Automobiles Showroom Reel'); ?>
        </div>
    </div>
</div>

<script>
function openHeroVideoModal() {
    const modal = document.getElementById('heroVideoModal');
    if (modal) modal.classList.remove('hidden');
}
function closeHeroVideoModal() {
    const modal = document.getElementById('heroVideoModal');
    if (modal) modal.classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
