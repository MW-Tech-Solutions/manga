<?php
/**
 * Vehicle Showroom Catalog — Manga Automobiles
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/pagination_helper.php';

$search_query = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$type_filter = isset($_GET['type']) ? sanitize_input($_GET['type']) : '';
$cat_filter = isset($_GET['category']) ? sanitize_input($_GET['category']) : '';
$condition_filter = isset($_GET['condition']) ? sanitize_input($_GET['condition']) : '';
$price_filter = isset($_GET['price_range']) ? sanitize_input($_GET['price_range']) : '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

$cars_meta = ['data' => [], 'total' => 0, 'page' => 1, 'last_page' => 1];
try {
    $sql = "SELECT * FROM properties WHERE listing_status = 'active'";
    $params = [];

    if (!empty($search_query)) {
        $sql .= " AND (title LIKE ? OR make LIKE ? OR model LIKE ? OR location LIKE ? OR description LIKE ?)";
        $like = "%$search_query%";
        array_push($params, $like, $like, $like, $like, $like);
    }

    if (!empty($type_filter)) {
        $sql .= " AND type = ?";
        $params[] = $type_filter;
    }

    if (!empty($cat_filter)) {
        $sql .= " AND category = ?";
        $params[] = $cat_filter;
    }

    if (!empty($condition_filter)) {
        $sql .= " AND car_condition = ?";
        $params[] = $condition_filter;
    }

    if (!empty($price_filter)) {
        if ($price_filter === 'under_50m') {
            $sql .= " AND price < 50000000";
        } elseif ($price_filter === '50m_150m') {
            $sql .= " AND price BETWEEN 50000000 AND 150000000";
        } elseif ($price_filter === '150m_350m') {
            $sql .= " AND price BETWEEN 150000000 AND 350000000";
        } elseif ($price_filter === 'over_350m') {
            $sql .= " AND price > 350000000";
        }
    }

    $sql .= " ORDER BY id DESC";
    $cars_meta = paginate_query($pdo, $sql, $params, $page, 9);
} catch (Exception $e) {
    error_log("Car Catalog Query Error: " . $e->getMessage());
}

$page_title = "Car Showroom Inventory — " . setting('company_name', 'Manga Automobiles');
require_once __DIR__ . '/includes/header.php';
?>

<!-- Showroom Banner -->
<section class="py-16 sm:py-20 bg-[#070a12] text-white relative overflow-hidden">
    <div class="absolute inset-0 bg-[url('uploads/cars/lamborghini-urus-2023.jpg')] bg-cover bg-center opacity-25"></div>
    <div class="absolute inset-0 bg-gradient-to-t from-[#070a12] via-[#070a12]/70 to-[#070a12]/40"></div>
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="text-xs font-bold uppercase tracking-[0.2em] text-amber-500 mb-3 block">Manga Automobiles &bull; Abuja Showroom</span>
        <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight mb-4">Vehicle Inventory</h1>
        <p class="max-w-2xl mx-auto text-sm text-slate-300 text-justify sm:text-center">Explore verified supercars, luxury SUVs, and executive sedans physically available at our Maitama showroom — complete with multi-angle photos, HD walkaround videos, and direct social showcase links.</p>
    </div>
</section>

<!-- Automotive Filter Panel -->
<section class="py-8 bg-slate-100 dark:bg-slate-900 border-b border-slate-200/60 dark:border-slate-800/60">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <form action="cars.php" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3.5">
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Search Make / Model</label>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search_query); ?>" placeholder="e.g. G63, Range Rover..." class="w-full bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Body Type</label>
                <select name="category" class="w-full bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2 text-xs text-slate-900 dark:text-white">
                    <option value="">All Body Types</option>
                    <option value="suv" <?php echo ($cat_filter === 'suv') ? 'selected' : ''; ?>>Luxury SUV</option>
                    <option value="sedan" <?php echo ($cat_filter === 'sedan') ? 'selected' : ''; ?>>Executive Sedan</option>
                    <option value="supercar" <?php echo ($cat_filter === 'supercar') ? 'selected' : ''; ?>>Supercar / Sports</option>
                    <option value="coupe" <?php echo ($cat_filter === 'coupe') ? 'selected' : ''; ?>>Coupe</option>
                    <option value="pickup" <?php echo ($cat_filter === 'pickup') ? 'selected' : ''; ?>>Pickup / 4x4</option>
                    <option value="luxury" <?php echo ($cat_filter === 'luxury') ? 'selected' : ''; ?>>Ultra-Luxury</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Deal Type</label>
                <select name="type" class="w-full bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2 text-xs text-slate-900 dark:text-white">
                    <option value="">All Deals</option>
                    <option value="sale" <?php echo ($type_filter === 'sale') ? 'selected' : ''; ?>>For Sale</option>
                    <option value="swap" <?php echo ($type_filter === 'swap') ? 'selected' : ''; ?>>Sale / Swap</option>
                    <option value="preorder" <?php echo ($type_filter === 'preorder') ? 'selected' : ''; ?>>Pre-Order</option>
                    <option value="rent" <?php echo ($type_filter === 'rent') ? 'selected' : ''; ?>>Executive Rental</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Condition</label>
                <select name="condition" class="w-full bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2 text-xs text-slate-900 dark:text-white">
                    <option value="">All Conditions</option>
                    <option value="Brand New" <?php echo ($condition_filter === 'Brand New') ? 'selected' : ''; ?>>Brand New</option>
                    <option value="Foreign Used" <?php echo ($condition_filter === 'Foreign Used') ? 'selected' : ''; ?>>Foreign Used</option>
                    <option value="Nigerian Used" <?php echo ($condition_filter === 'Nigerian Used') ? 'selected' : ''; ?>>Nigerian Used</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Price Range</label>
                <select name="price_range" class="w-full bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2 text-xs text-slate-900 dark:text-white">
                    <option value="">All Budgets</option>
                    <option value="under_50m" <?php echo ($price_filter === 'under_50m') ? 'selected' : ''; ?>>Under ₦50M</option>
                    <option value="50m_150m" <?php echo ($price_filter === '50m_150m') ? 'selected' : ''; ?>>₦50M – ₦150M</option>
                    <option value="150m_350m" <?php echo ($price_filter === '150m_350m') ? 'selected' : ''; ?>>₦150M – ₦350M</option>
                    <option value="over_350m" <?php echo ($price_filter === 'over_350m') ? 'selected' : ''; ?>>Above ₦350M</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="w-full bg-amber-500 text-slate-950 font-extrabold py-2 text-xs rounded-lg uppercase tracking-wider hover:bg-amber-600 transition-colors shadow">
                    Filter
                </button>
                <a href="cars.php" class="px-3 py-2 bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-lg text-xs font-bold hover:bg-slate-300 transition-colors">Reset</a>
            </div>
        </form>
    </div>
</section>

<!-- Vehicle Grid -->
<section class="py-16 sm:py-20 bg-white dark:bg-slate-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <?php if (empty($cars_meta['data'])): ?>
            <div class="text-center py-24 bg-slate-50 dark:bg-slate-900 border border-slate-200/60 dark:border-slate-800 rounded-3xl p-12 max-w-xl mx-auto">
                <i class="bi bi-car-front text-5xl text-slate-300 dark:text-slate-700 mb-4 block"></i>
                <h3 class="text-xl font-extrabold text-slate-900 dark:text-white mb-2">No Matching Vehicles Found</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-6">Try adjusting your filters or contact Manga Automobiles to source your exact specification.</p>
                <a href="cars.php" class="inline-block bg-amber-500 text-slate-950 text-xs font-extrabold px-6 py-3 rounded-xl uppercase tracking-wider">Reset Filters</a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($cars_meta['data'] as $car): ?>
                    <?php
                        $gal_count = !empty($car['gallery_urls']) ? count(array_filter(array_map('trim', explode(',', $car['gallery_urls'])))) : 0;
                        $deal_label = $car['type'] === 'swap' ? 'SALE / SWAP' : ($car['type'] === 'preorder' ? 'PRE-ORDER' : ($car['type'] === 'rent' ? 'RENTAL' : 'FOR SALE'));
                    ?>
                    <div class="bg-slate-50 dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 rounded-3xl overflow-hidden shadow-sm hover:shadow-xl transition-all flex flex-col justify-between group">
                        <div>
                            <div class="h-56 overflow-hidden relative bg-slate-900">
                                <a href="car-detail.php?id=<?php echo $car['id']; ?>">
                                    <img src="<?php echo htmlspecialchars(resolve_image_url($car['image_url'] ?? 'assets/images/logo.png')); ?>" alt="<?php echo htmlspecialchars($car['title']); ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                </a>
                                <span class="absolute top-4 left-4 bg-amber-500 text-slate-950 font-extrabold text-[9px] uppercase tracking-wider px-3 py-1 rounded-full shadow">
                                    <?php echo htmlspecialchars($deal_label); ?>
                                </span>
                                <div class="absolute top-4 right-4 flex items-center gap-1.5">
                                    <?php if (!empty($car['video_url'])): ?>
                                        <span class="bg-slate-950/85 text-emerald-400 text-[9px] font-bold px-2.5 py-1 rounded-full backdrop-blur-md">
                                            <i class="bi bi-play-circle-fill"></i> Video
                                        </span>
                                    <?php endif; ?>
                                    <span class="bg-slate-950/85 text-white text-[9px] font-bold px-2.5 py-1 rounded-full backdrop-blur-md">
                                        <i class="bi bi-images text-amber-400"></i> <?php echo 1 + $gal_count; ?>
                                    </span>
                                </div>
                            </div>

                            <div class="p-6">
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <span class="text-base font-extrabold text-amber-500"><?php echo format_currency($car['price']); ?></span>
                                    <span class="text-[10px] font-bold text-slate-400 uppercase"><?php echo htmlspecialchars($car['car_condition'] ?: 'Foreign Used'); ?></span>
                                </div>
                                <h3 class="text-base font-extrabold text-slate-900 dark:text-white mb-2 line-clamp-1">
                                    <a href="car-detail.php?id=<?php echo $car['id']; ?>" class="hover:text-amber-500"><?php echo htmlspecialchars($car['title']); ?></a>
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 flex items-center gap-1 mb-4">
                                    <i class="bi bi-geo-alt-fill text-amber-500"></i> <?php echo htmlspecialchars($car['location']); ?>
                                </p>

                                <div class="grid grid-cols-3 gap-2 text-[11px] text-slate-500 dark:text-slate-400 border-t border-slate-200/70 dark:border-slate-800 pt-3">
                                    <span><i class="bi bi-calendar3 text-amber-500"></i> <?php echo intval($car['model_year'] ?: date('Y')); ?></span>
                                    <span><i class="bi bi-speedometer2 text-amber-500"></i> <?php echo number_format(intval($car['mileage'] ?? 0)); ?> km</span>
                                    <span class="truncate"><i class="bi bi-fuel-pump text-amber-500"></i> <?php echo htmlspecialchars($car['fuel_type'] ?: 'Petrol'); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="px-6 pb-6 pt-2 space-y-3">
                            <?php if (!empty($car['facebook_url']) || !empty($car['instagram_url']) || !empty($car['tiktok_url']) || !empty($car['youtube_url'])): ?>
                                <div class="flex items-center justify-between pt-2 border-t border-slate-200/60 dark:border-slate-800">
                                    <span class="text-[10px] font-bold uppercase text-slate-400">Social Post:</span>
                                    <div class="flex items-center gap-1.5">
                                        <?php if (!empty($car['facebook_url'])): ?>
                                            <a href="<?php echo htmlspecialchars($car['facebook_url']); ?>" target="_blank" rel="noopener noreferrer" class="h-7 w-7 rounded-full bg-blue-600/10 text-blue-600 hover:bg-blue-600 hover:text-white flex items-center justify-center"><i class="bi bi-facebook text-xs"></i></a>
                                        <?php endif; ?>
                                        <?php if (!empty($car['instagram_url'])): ?>
                                            <a href="<?php echo htmlspecialchars($car['instagram_url']); ?>" target="_blank" rel="noopener noreferrer" class="h-7 w-7 rounded-full bg-pink-500/10 text-pink-500 hover:bg-pink-500 hover:text-white flex items-center justify-center"><i class="bi bi-instagram text-xs"></i></a>
                                        <?php endif; ?>
                                        <?php if (!empty($car['tiktok_url'])): ?>
                                            <a href="<?php echo htmlspecialchars($car['tiktok_url']); ?>" target="_blank" rel="noopener noreferrer" class="h-7 w-7 rounded-full bg-slate-200 dark:bg-slate-800 text-slate-800 dark:text-white hover:bg-amber-500 hover:text-slate-950 flex items-center justify-center"><i class="bi bi-tiktok text-xs"></i></a>
                                        <?php endif; ?>
                                        <?php if (!empty($car['youtube_url'])): ?>
                                            <a href="<?php echo htmlspecialchars($car['youtube_url']); ?>" target="_blank" rel="noopener noreferrer" class="h-7 w-7 rounded-full bg-red-500/10 text-red-500 hover:bg-red-500 hover:text-white flex items-center justify-center"><i class="bi bi-youtube text-xs"></i></a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <a href="car-detail.php?id=<?php echo $car['id']; ?>" class="block w-full text-center py-2.5 bg-slate-900 dark:bg-slate-800 hover:bg-amber-500 hover:text-slate-950 text-white font-bold text-xs rounded-xl uppercase tracking-wider transition-colors">
                                View Photos, Video & Inspection
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php echo render_pagination_links($cars_meta, "cars.php?search=" . urlencode($search_query) . "&type=" . urlencode($type_filter) . "&category=" . urlencode($cat_filter) . "&condition=" . urlencode($condition_filter) . "&price_range=" . urlencode($price_filter)); ?>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
