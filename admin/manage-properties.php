<?php
/**
 * Admin Vehicle Inventory Manager — Manga Automobiles
 * Supports multiple car images, car video upload/URL (MP4, Facebook, YouTube, TikTok),
 * and per-car social media links (Facebook, Instagram, TikTok, YouTube, WhatsApp).
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helper.php';
require_once __DIR__ . '/../includes/rbac_helper.php';

require_role(['admin', 'staff']);
require_permission('properties.view');
$user = get_logged_in_user();

$errors = [];

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "CSRF Verification Failed.";
    } else {
        // ADD VEHICLE
        if (isset($_POST['add_property'])) {
            require_permission('properties.create');

            $title = sanitize_input($_POST['title'] ?? '');
            $make = sanitize_input($_POST['make'] ?? '');
            $model = sanitize_input($_POST['model'] ?? '');
            $model_year = intval($_POST['model_year'] ?? date('Y'));
            $mileage = intval($_POST['mileage'] ?? 0);
            $transmission = sanitize_input($_POST['transmission'] ?? 'Automatic');
            $fuel_type = sanitize_input($_POST['fuel_type'] ?? 'Petrol');
            $engine_spec = sanitize_input($_POST['engine_spec'] ?? '');
            $exterior_color = sanitize_input($_POST['exterior_color'] ?? '');
            $interior_color = sanitize_input($_POST['interior_color'] ?? '');
            $car_condition = sanitize_input($_POST['car_condition'] ?? 'Foreign Used');
            $vin_number = sanitize_input($_POST['vin_number'] ?? '');
            $customs_cleared = isset($_POST['customs_cleared']) ? 1 : 0;

            $description = sanitize_input($_POST['description'] ?? '');
            $price = floatval($_POST['price'] ?? 0);
            $location = sanitize_input($_POST['location'] ?? 'Maitama Showroom, Abuja');
            $type = sanitize_input($_POST['type'] ?? 'sale');
            $category = sanitize_input($_POST['category'] ?? 'suv');
            $latitude = floatval($_POST['latitude'] ?? 9.0765);
            $longitude = floatval($_POST['longitude'] ?? 7.4986);

            // Cover Image: file upload takes priority, else optional URL, else logo fallback
            $cover_url_input = sanitize_url($_POST['image_url_input'] ?? '');
            $fallback_cover = $cover_url_input !== '' ? $cover_url_input : 'assets/images/logo.png';
            $image_url = handle_image_upload('image_file', $fallback_cover);

            // Multiple Gallery Images (uploaded files + optional comma-separated URLs)
            $uploaded_gallery = handle_multiple_image_uploads('gallery_files');
            $gallery_urls_input = trim($_POST['gallery_urls_input'] ?? '');
            $manual_gallery = [];
            if ($gallery_urls_input !== '') {
                foreach (preg_split('/[\r\n,]+/', $gallery_urls_input) as $raw_u) {
                    $clean_u = sanitize_url($raw_u);
                    if ($clean_u !== '') {
                        $manual_gallery[] = $clean_u;
                    }
                }
            }
            $all_gallery = array_values(array_unique(array_merge($uploaded_gallery, $manual_gallery)));
            $gallery_urls = !empty($all_gallery) ? implode(',', $all_gallery) : null;

            // Car Video: uploaded video file takes priority, else pasted video URL (Facebook / YouTube / TikTok / MP4)
            $video_url_input = sanitize_url($_POST['video_url'] ?? '');
            $video_url = handle_video_upload('video_file', $video_url_input);
            $video_url = $video_url !== '' ? $video_url : null;

            // Per-Car Social Media Links
            $facebook_url = sanitize_url($_POST['facebook_url'] ?? '') ?: null;
            $instagram_url = sanitize_url($_POST['instagram_url'] ?? '') ?: null;
            $tiktok_url = sanitize_url($_POST['tiktok_url'] ?? '') ?: null;
            $youtube_url = sanitize_url($_POST['youtube_url'] ?? '') ?: null;
            $whatsapp_url = sanitize_url($_POST['whatsapp_url'] ?? '') ?: null;

            if (empty($title)) $errors[] = "Vehicle title is required.";
            if ($price <= 0) $errors[] = "Please enter a valid price amount.";
            if (empty($location)) $errors[] = "Showroom location is required.";

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO properties
                        (landlord_id, title, make, model, model_year, mileage, transmission, fuel_type, engine_spec,
                         exterior_color, interior_color, car_condition, vin_number, customs_cleared,
                         description, price, location, latitude, longitude, type, category, status, listing_status,
                         image_url, gallery_urls, video_url, facebook_url, instagram_url, tiktok_url, youtube_url, whatsapp_url, agent_name)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', 'active', ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $user['id'], $title, $make, $model, $model_year, $mileage, $transmission, $fuel_type, $engine_spec,
                        $exterior_color, $interior_color, $car_condition, $vin_number, $customs_cleared,
                        $description, $price, $location, $latitude, $longitude, $type, $category,
                        $image_url, $gallery_urls, $video_url, $facebook_url, $instagram_url, $tiktok_url, $youtube_url, $whatsapp_url,
                        $user['name'] ?: 'Manga Muhammad'
                    ]);

                    $log = $pdo->prepare("INSERT INTO audit_logs (username, action, ip_address) VALUES (?, ?, ?)");
                    $log->execute([$user['email'], "Added Vehicle Listing: " . $title, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);

                    set_flash_message('success', 'Vehicle added to Manga Automobiles showroom successfully.');
                    redirect('manage-properties.php');
                } catch (Exception $e) {
                    error_log("Add Vehicle Error: " . $e->getMessage());
                    $errors[] = "Failed to add vehicle to database: " . $e->getMessage();
                }
            }
        }

        // UPDATE VEHICLE
        if (isset($_POST['update_property'])) {
            $prop_id = intval($_POST['property_id'] ?? 0);
            $title = sanitize_input($_POST['title'] ?? '');
            $make = sanitize_input($_POST['make'] ?? '');
            $model = sanitize_input($_POST['model'] ?? '');
            $model_year = intval($_POST['model_year'] ?? date('Y'));
            $mileage = intval($_POST['mileage'] ?? 0);
            $transmission = sanitize_input($_POST['transmission'] ?? 'Automatic');
            $fuel_type = sanitize_input($_POST['fuel_type'] ?? 'Petrol');
            $engine_spec = sanitize_input($_POST['engine_spec'] ?? '');
            $exterior_color = sanitize_input($_POST['exterior_color'] ?? '');
            $interior_color = sanitize_input($_POST['interior_color'] ?? '');
            $car_condition = sanitize_input($_POST['car_condition'] ?? 'Foreign Used');
            $vin_number = sanitize_input($_POST['vin_number'] ?? '');
            $customs_cleared = isset($_POST['customs_cleared']) ? 1 : 0;

            $description = sanitize_input($_POST['description'] ?? '');
            $price = floatval($_POST['price'] ?? 0);
            $location = sanitize_input($_POST['location'] ?? '');
            $type = sanitize_input($_POST['type'] ?? 'sale');
            $category = sanitize_input($_POST['category'] ?? 'suv');
            $listing_status = sanitize_input($_POST['listing_status'] ?? 'active');
            $status_val = ($listing_status === 'sold') ? 'sold' : 'active';
            $existing_image = sanitize_input($_POST['existing_image'] ?? 'assets/images/logo.png');

            $image_url = handle_image_upload('image_file', $existing_image);

            // Gallery: merge edited existing URLs + newly uploaded gallery files
            $existing_gallery_raw = trim($_POST['gallery_urls_input'] ?? '');
            $existing_gallery_list = [];
            if ($existing_gallery_raw !== '') {
                foreach (preg_split('/[\r\n,]+/', $existing_gallery_raw) as $item) {
                    $item = trim($item);
                    if ($item !== '') {
                        $existing_gallery_list[] = $item;
                    }
                }
            }
            $new_uploaded_gallery = handle_multiple_image_uploads('gallery_files');
            $merged_gallery = array_values(array_unique(array_merge($existing_gallery_list, $new_uploaded_gallery)));
            $gallery_urls = !empty($merged_gallery) ? implode(',', $merged_gallery) : null;

            // Video: uploaded file replaces URL, otherwise keep/update pasted URL
            $video_url_input = trim($_POST['video_url'] ?? '');
            if ($video_url_input !== '' && strpos($video_url_input, 'uploads/') !== 0) {
                $video_url_input = sanitize_url($video_url_input);
            }
            $video_url = handle_video_upload('video_file', $video_url_input);
            $video_url = $video_url !== '' ? $video_url : null;

            // Per-car social media links
            $facebook_url = sanitize_url($_POST['facebook_url'] ?? '') ?: null;
            $instagram_url = sanitize_url($_POST['instagram_url'] ?? '') ?: null;
            $tiktok_url = sanitize_url($_POST['tiktok_url'] ?? '') ?: null;
            $youtube_url = sanitize_url($_POST['youtube_url'] ?? '') ?: null;
            $whatsapp_url = sanitize_url($_POST['whatsapp_url'] ?? '') ?: null;

            if (empty($title)) $errors[] = "Vehicle title is required.";
            if ($price <= 0) $errors[] = "Invalid price amount.";
            if (empty($location)) $errors[] = "Location is required.";

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare("
                        UPDATE properties
                        SET title = ?, make = ?, model = ?, model_year = ?, mileage = ?, transmission = ?, fuel_type = ?,
                            engine_spec = ?, exterior_color = ?, interior_color = ?, car_condition = ?, vin_number = ?, customs_cleared = ?,
                            description = ?, price = ?, location = ?, type = ?, category = ?, status = ?, listing_status = ?,
                            image_url = ?, gallery_urls = ?, video_url = ?,
                            facebook_url = ?, instagram_url = ?, tiktok_url = ?, youtube_url = ?, whatsapp_url = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $title, $make, $model, $model_year, $mileage, $transmission, $fuel_type,
                        $engine_spec, $exterior_color, $interior_color, $car_condition, $vin_number, $customs_cleared,
                        $description, $price, $location, $type, $category, $status_val, $listing_status,
                        $image_url, $gallery_urls, $video_url,
                        $facebook_url, $instagram_url, $tiktok_url, $youtube_url, $whatsapp_url,
                        $prop_id
                    ]);

                    $log = $pdo->prepare("INSERT INTO audit_logs (username, action, ip_address) VALUES (?, ?, ?)");
                    $log->execute([$user['email'], "Updated Vehicle ID: " . $prop_id . " (" . $title . ")", $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);

                    set_flash_message('success', 'Vehicle listing updated successfully.');
                    redirect('manage-properties.php');
                } catch (Exception $e) {
                    error_log("Update Vehicle Error: " . $e->getMessage());
                    $errors[] = "Failed to update vehicle listing.";
                }
            }
        }

        // DELETE VEHICLE
        if (isset($_POST['delete_property'])) {
            require_permission('properties.delete');
            $prop_id = intval($_POST['property_id'] ?? 0);
            try {
                $stmt = $pdo->prepare("DELETE FROM properties WHERE id = ?");
                $stmt->execute([$prop_id]);

                $log = $pdo->prepare("INSERT INTO audit_logs (username, action, ip_address) VALUES (?, ?, ?)");
                $log->execute([$user['email'], "Deleted Vehicle Listing ID: " . $prop_id, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);

                set_flash_message('success', 'Vehicle listing deleted successfully.');
                redirect('manage-properties.php');
            } catch (Exception $e) {
                error_log("Delete Vehicle Error: " . $e->getMessage());
                $errors[] = "Database deletion query failed.";
            }
        }
    }
}

// Fetch active/non-archived vehicles
$vehicles = [];
try {
    $stmt = $pdo->query("SELECT * FROM properties WHERE listing_status != 'archived' ORDER BY id DESC");
    $vehicles = $stmt->fetchAll();
} catch (Exception $e) {
    $errors[] = "Vehicle inventory database table not initialized yet.";
    error_log("Fetch Vehicles Error: " . $e->getMessage());
}

$admin_page_title = 'Vehicle Inventory Manager';
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<?php echo display_flash_message(); ?>

<?php if (!empty($errors)): ?>
    <div class="mb-8 border-l-4 border-rose-500 bg-rose-50 dark:bg-rose-950/20 p-4 rounded-r-md">
        <ul class="list-disc pl-5 text-xs text-rose-800 dark:text-rose-300 space-y-1">
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 xl:grid-cols-12 gap-8">

    <!-- Vehicle Inventory Table -->
    <div class="xl:col-span-7 space-y-6">
        <div class="bg-white dark:bg-slate-900 border border-slate-200/50 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <i class="bi bi-car-front-fill text-amber-500"></i> Showroom Inventory (<?php echo count($vehicles); ?>)
                    </h3>
                    <p class="text-[11px] text-slate-400">Manage cars, galleries, walkaround videos, and per-car social media links.</p>
                </div>
                <a href="../cars.php" target="_blank" class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-amber-500 hover:text-slate-950 transition-colors">
                    <i class="bi bi-box-arrow-up-right mr-1"></i> View Public Showroom
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs min-w-[600px]">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-400 font-semibold uppercase tracking-widest text-[10px]">
                            <th class="py-3 pr-4">Vehicle</th>
                            <th class="py-3 px-3">Price</th>
                            <th class="py-3 px-3">Media & Social</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 pl-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                        <?php if (empty($vehicles)): ?>
                            <tr><td colspan="5" class="py-8 text-slate-400 text-center">No vehicles in inventory yet. Add your first car using the form.</td></tr>
                        <?php else: ?>
                            <?php foreach ($vehicles as $car): ?>
                                <?php
                                    $gal_count = !empty($car['gallery_urls']) ? count(array_filter(array_map('trim', explode(',', $car['gallery_urls'])))) : 0;
                                    $has_video = !empty($car['video_url']);
                                ?>
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-950/20 transition-colors">
                                    <td class="py-3.5 pr-4">
                                        <div class="flex items-center space-x-3">
                                            <img src="<?php echo htmlspecialchars(resolve_image_url($car['image_url'] ?? 'assets/images/logo.png')); ?>" alt="Car" class="h-12 w-16 rounded-xl object-cover border border-slate-200 dark:border-slate-800 shrink-0">
                                            <div class="min-w-0">
                                                <span class="font-bold text-slate-900 dark:text-white block truncate max-w-[200px]"><?php echo htmlspecialchars($car['title']); ?></span>
                                                <span class="text-[10px] text-slate-400 block">
                                                    <?php echo htmlspecialchars($car['car_condition'] ?: 'Foreign Used'); ?> &bull;
                                                    <?php echo intval($car['model_year'] ?: date('Y')); ?> &bull;
                                                    <?php echo number_format(intval($car['mileage'] ?? 0)); ?> km
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-3 font-extrabold text-amber-500 whitespace-nowrap">
                                        <?php echo format_currency($car['price']); ?>
                                        <span class="block text-[9px] uppercase text-slate-400 font-semibold"><?php echo htmlspecialchars($car['category']); ?> &bull; <?php echo htmlspecialchars($car['type']); ?></span>
                                    </td>
                                    <td class="py-3.5 px-3">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[9px] font-bold text-slate-600 dark:text-slate-300" title="Photos">
                                                <i class="bi bi-images text-amber-500"></i> <?php echo 1 + $gal_count; ?>
                                            </span>
                                            <?php if ($has_video): ?>
                                                <span class="px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-[9px] font-bold" title="Video Attached">
                                                    <i class="bi bi-play-circle-fill"></i> Video
                                                </span>
                                            <?php endif; ?>
                                            <?php if (!empty($car['facebook_url'])): ?>
                                                <a href="<?php echo htmlspecialchars($car['facebook_url']); ?>" target="_blank" class="text-blue-600 hover:scale-110 transition-transform" title="Facebook Post"><i class="bi bi-facebook"></i></a>
                                            <?php endif; ?>
                                            <?php if (!empty($car['instagram_url'])): ?>
                                                <a href="<?php echo htmlspecialchars($car['instagram_url']); ?>" target="_blank" class="text-pink-500 hover:scale-110 transition-transform" title="Instagram Post"><i class="bi bi-instagram"></i></a>
                                            <?php endif; ?>
                                            <?php if (!empty($car['tiktok_url'])): ?>
                                                <a href="<?php echo htmlspecialchars($car['tiktok_url']); ?>" target="_blank" class="text-slate-800 dark:text-white hover:scale-110 transition-transform" title="TikTok Video"><i class="bi bi-tiktok"></i></a>
                                            <?php endif; ?>
                                            <?php if (!empty($car['youtube_url'])): ?>
                                                <a href="<?php echo htmlspecialchars($car['youtube_url']); ?>" target="_blank" class="text-red-500 hover:scale-110 transition-transform" title="YouTube Video"><i class="bi bi-youtube"></i></a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-3">
                                        <?php
                                            $st = $car['listing_status'] ?? 'active';
                                            $st_cls = $st === 'active'
                                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                : ($st === 'sold' ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300');
                                        ?>
                                        <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase <?php echo $st_cls; ?>">
                                            <?php echo htmlspecialchars($st); ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 pl-3 text-right whitespace-nowrap space-x-2">
                                        <a href="../car-detail.php?id=<?php echo $car['id']; ?>" target="_blank" class="text-slate-500 hover:text-amber-500 font-bold text-[10px]" title="View Live Page">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <button type="button" onclick='openEditCarModal(<?php echo json_encode($car, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)' class="text-amber-600 dark:text-amber-400 font-bold hover:underline text-[10px] inline-flex items-center">
                                            <i class="bi bi-pencil-square mr-1"></i>Edit
                                        </button>
                                        <?php if (has_permission('properties.delete')): ?>
                                            <form action="manage-properties.php" method="POST" onsubmit="return confirm('Delete this vehicle permanently?');" class="inline">
                                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                <input type="hidden" name="delete_property" value="1">
                                                <input type="hidden" name="property_id" value="<?php echo $car['id']; ?>">
                                                <button type="submit" class="text-rose-500 font-bold hover:underline text-[10px]"><i class="bi bi-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add New Vehicle Form -->
    <div class="xl:col-span-5">
        <div class="bg-white dark:bg-slate-900 border border-slate-200/50 dark:border-slate-800 p-6 sm:p-8 rounded-3xl shadow-sm">
            <h3 class="text-base font-bold text-slate-900 dark:text-white mb-1 flex items-center gap-2">
                <i class="bi bi-plus-circle-fill text-amber-500"></i> Add New Car to Showroom
            </h3>
            <p class="text-[11px] text-slate-400 mb-6">Upload car photos, walkaround video, specs, and social media product links.</p>

            <form action="manage-properties.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="add_property" value="1">

                <div>
                    <label for="title" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Vehicle Listing Title *</label>
                    <input type="text" id="title" name="title" required placeholder="e.g. 2024 Mercedes-Benz G63 AMG" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label for="make" class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Make / Brand</label>
                        <input type="text" id="make" name="make" placeholder="Mercedes-Benz" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2.5 py-2 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                    </div>
                    <div>
                        <label for="model" class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Model</label>
                        <input type="text" id="model" name="model" placeholder="G63 AMG" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2.5 py-2 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                    </div>
                    <div>
                        <label for="model_year" class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Year</label>
                        <input type="number" id="model_year" name="model_year" value="<?php echo date('Y'); ?>" min="1990" max="2030" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2.5 py-2 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="price" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Price (₦) *</label>
                        <input type="number" id="price" name="price" required placeholder="245000000" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                    </div>
                    <div>
                        <label for="type" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Deal Type</label>
                        <select id="type" name="type" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                            <option value="sale">For Sale</option>
                            <option value="swap">Sale / Swap Accepted</option>
                            <option value="preorder">Pre-Order / Concierge</option>
                            <option value="rent">Executive Rental</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="category" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Body Type</label>
                        <select id="category" name="category" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                            <option value="suv">Luxury SUV</option>
                            <option value="sedan">Executive Sedan</option>
                            <option value="supercar">Supercar / Sports</option>
                            <option value="coupe">Coupe / Convertible</option>
                            <option value="pickup">Pickup / 4x4</option>
                            <option value="luxury">Ultra-Luxury</option>
                        </select>
                    </div>
                    <div>
                        <label for="car_condition" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Condition</label>
                        <select id="car_condition" name="car_condition" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                            <option value="Brand New">Brand New</option>
                            <option value="Foreign Used" selected>Foreign Used (Tokunbo)</option>
                            <option value="Nigerian Used">Nigerian Used (Verified)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label for="mileage" class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Mileage (km)</label>
                        <input type="number" id="mileage" name="mileage" value="0" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2.5 py-2 text-xs text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label for="transmission" class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Transmission</label>
                        <select id="transmission" name="transmission" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2 py-2 text-xs text-slate-900 dark:text-white">
                            <option value="Automatic">Automatic</option>
                            <option value="PDK / Dual-Clutch">PDK / Dual-Clutch</option>
                            <option value="Manual">Manual</option>
                        </select>
                    </div>
                    <div>
                        <label for="fuel_type" class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Fuel</label>
                        <select id="fuel_type" name="fuel_type" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2 py-2 text-xs text-slate-900 dark:text-white">
                            <option value="Petrol">Petrol</option>
                            <option value="Hybrid">Hybrid</option>
                            <option value="Electric">Electric</option>
                            <option value="Diesel">Diesel</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label for="engine_spec" class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Engine</label>
                        <input type="text" id="engine_spec" name="engine_spec" placeholder="4.0L V8 Biturbo" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2.5 py-2 text-xs text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label for="exterior_color" class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Exterior Color</label>
                        <input type="text" id="exterior_color" name="exterior_color" placeholder="Obsidian Black" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2.5 py-2 text-xs text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label for="interior_color" class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Interior</label>
                        <input type="text" id="interior_color" name="interior_color" placeholder="Red Leather" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2.5 py-2 text-xs text-slate-900 dark:text-white">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="location" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Showroom Location *</label>
                        <input type="text" id="location" name="location" required value="Maitama Showroom, Abuja" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label for="vin_number" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">VIN / Chassis (Optional)</label>
                        <input type="text" id="vin_number" name="vin_number" placeholder="W1NYC7HJ..." class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-white">
                    </div>
                </div>

                <label class="flex items-center space-x-2 text-xs text-slate-600 dark:text-slate-300 font-semibold">
                    <input type="checkbox" name="customs_cleared" value="1" checked class="rounded border-slate-300 text-amber-500 focus:ring-amber-500">
                    <span>Full Nigerian Customs Duty Cleared</span>
                </label>

                <div>
                    <label for="description" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Vehicle Description & Highlights *</label>
                    <textarea id="description" name="description" rows="3" required placeholder="Highlight trim, audio package, provenance, accident-free status, swap eligibility..." class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500"></textarea>
                </div>

                <!-- Media Upload Section: Cover, Multiple Images, and Video -->
                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-3">
                    <span class="block text-[10px] font-extrabold text-amber-500 uppercase tracking-widest">
                        <i class="bi bi-camera-video-fill mr-1"></i> Car Photos & Walkaround Video
                    </span>

                    <div>
                        <label for="image_file" class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Main Cover Photo</label>
                        <input type="file" id="image_file" name="image_file" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-amber-500 file:text-slate-950">
                        <input type="url" name="image_url_input" placeholder="Or paste Cover Image URL (https://...)" class="mt-1.5 w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-1.5 text-[11px] text-slate-900 dark:text-white">
                    </div>

                    <div>
                        <label for="gallery_files" class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Additional Car Photos (Select Multiple)</label>
                        <input type="file" id="gallery_files" name="gallery_files[]" multiple accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-slate-800 file:text-white">
                        <textarea name="gallery_urls_input" rows="2" placeholder="Or paste additional image URLs separated by commas" class="mt-1.5 w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-1.5 text-[11px] text-slate-900 dark:text-white"></textarea>
                    </div>

                    <div class="pt-2 border-t border-slate-200 dark:border-slate-800">
                        <label for="video_file" class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Upload Car Video (MP4 / WebM / MOV, max 60MB)</label>
                        <input type="file" id="video_file" name="video_file" accept=".mp4,.webm,.mov,.m4v" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-emerald-600 file:text-white">
                        <input type="url" id="video_url" name="video_url" placeholder="Or paste Facebook Video/Reel, YouTube, TikTok, or MP4 URL" class="mt-1.5 w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2 text-[11px] text-slate-900 dark:text-white">
                    </div>
                </div>

                <!-- Per-Car Social Media Links -->
                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-2.5">
                    <span class="block text-[10px] font-extrabold text-amber-500 uppercase tracking-widest">
                        <i class="bi bi-share-fill mr-1"></i> Social Media Links for This Car
                    </span>
                    <p class="text-[10px] text-slate-400">Link visitors directly to this specific car's post or reel on your social channels.</p>

                    <div class="flex items-center gap-2">
                        <i class="bi bi-facebook text-blue-600 text-base w-5 text-center"></i>
                        <input type="url" name="facebook_url" placeholder="Facebook Post / Reel URL for this car" class="flex-1 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2 text-[11px] text-slate-900 dark:text-white">
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="bi bi-instagram text-pink-500 text-base w-5 text-center"></i>
                        <input type="url" name="instagram_url" placeholder="Instagram Post / Reel URL for this car" class="flex-1 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2 text-[11px] text-slate-900 dark:text-white">
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="bi bi-tiktok text-slate-900 dark:text-white text-base w-5 text-center"></i>
                        <input type="url" name="tiktok_url" placeholder="TikTok Video URL for this car" class="flex-1 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2 text-[11px] text-slate-900 dark:text-white">
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="bi bi-youtube text-red-500 text-base w-5 text-center"></i>
                        <input type="url" name="youtube_url" placeholder="YouTube Walkaround URL (optional)" class="flex-1 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2 text-[11px] text-slate-900 dark:text-white">
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="bi bi-whatsapp text-emerald-500 text-base w-5 text-center"></i>
                        <input type="url" name="whatsapp_url" placeholder="Custom WhatsApp Link (leave blank for auto pre-filled chat)" class="flex-1 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2 text-[11px] text-slate-900 dark:text-white">
                    </div>
                </div>

                <button type="submit" class="w-full bg-amber-500 text-slate-950 font-extrabold uppercase tracking-wider text-xs py-3.5 rounded-xl hover:bg-amber-600 transition-colors shadow-md">
                    <i class="bi bi-plus-lg mr-1"></i> Publish Vehicle to Showroom
                </button>
            </form>
        </div>
    </div>

</div>

<!-- Edit Vehicle Modal -->
<div id="editCarModal" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4 hidden">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 max-w-2xl w-full shadow-2xl relative max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-200 dark:border-slate-800">
            <div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Edit Vehicle Listing</h3>
                <p class="text-xs text-slate-400">Update car specs, gallery images, walkaround video, and product social links.</p>
            </div>
            <button type="button" onclick="closeEditCarModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-white" aria-label="Close modal">
                <i class="bi bi-x-lg text-lg"></i>
            </button>
        </div>

        <form action="manage-properties.php" method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="update_property" value="1">
            <input type="hidden" id="edit_property_id" name="property_id" value="">
            <input type="hidden" id="edit_existing_image" name="existing_image" value="">

            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Vehicle Title</label>
                <input type="text" id="edit_title" name="title" required class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white">
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Make</label>
                    <input type="text" id="edit_make" name="make" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2.5 py-2 text-xs text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Model</label>
                    <input type="text" id="edit_model" name="model" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2.5 py-2 text-xs text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Year</label>
                    <input type="number" id="edit_model_year" name="model_year" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2.5 py-2 text-xs text-slate-900 dark:text-white">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Price (₦)</label>
                    <input type="number" id="edit_price" name="price" required class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Deal Type</label>
                    <select id="edit_type" name="type" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-white">
                        <option value="sale">For Sale</option>
                        <option value="swap">Sale / Swap</option>
                        <option value="preorder">Pre-Order</option>
                        <option value="rent">Executive Rental</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Status</label>
                    <select id="edit_listing_status" name="listing_status" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-white">
                        <option value="active">Active (In Stock)</option>
                        <option value="pending">Reserved</option>
                        <option value="sold">Sold</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Body Type</label>
                    <select id="edit_category" name="category" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-white">
                        <option value="suv">Luxury SUV</option>
                        <option value="sedan">Executive Sedan</option>
                        <option value="supercar">Supercar / Sports</option>
                        <option value="coupe">Coupe / Convertible</option>
                        <option value="pickup">Pickup / 4x4</option>
                        <option value="luxury">Ultra-Luxury</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Condition</label>
                    <select id="edit_car_condition" name="car_condition" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-white">
                        <option value="Brand New">Brand New</option>
                        <option value="Foreign Used">Foreign Used</option>
                        <option value="Nigerian Used">Nigerian Used</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Mileage (km)</label>
                    <input type="number" id="edit_mileage" name="mileage" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-white">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Transmission</label>
                    <input type="text" id="edit_transmission" name="transmission" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2.5 py-2 text-xs text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Fuel Type</label>
                    <input type="text" id="edit_fuel_type" name="fuel_type" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2.5 py-2 text-xs text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Engine Spec</label>
                    <input type="text" id="edit_engine_spec" name="engine_spec" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2.5 py-2 text-xs text-slate-900 dark:text-white">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Exterior Color</label>
                    <input type="text" id="edit_exterior_color" name="exterior_color" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2.5 py-2 text-xs text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Interior Color</label>
                    <input type="text" id="edit_interior_color" name="interior_color" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2.5 py-2 text-xs text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">VIN / Chassis</label>
                    <input type="text" id="edit_vin_number" name="vin_number" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-2.5 py-2 text-xs text-slate-900 dark:text-white">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 items-center">
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Location</label>
                    <input type="text" id="edit_location" name="location" required class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-900 dark:text-white">
                </div>
                <label class="flex items-center space-x-2 text-xs text-slate-600 dark:text-slate-300 font-semibold pt-4">
                    <input type="checkbox" id="edit_customs_cleared" name="customs_cleared" value="1" class="rounded border-slate-300 text-amber-500">
                    <span>Customs Duty Cleared</span>
                </label>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Description</label>
                <textarea id="edit_description" name="description" rows="3" required class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 dark:text-white"></textarea>
            </div>

            <!-- Edit Media -->
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-3">
                <span class="block text-[10px] font-extrabold text-amber-500 uppercase tracking-widest">Media: Cover, Gallery & Video</span>
                <div class="flex items-center space-x-3">
                    <img id="edit_image_preview" src="" alt="Preview" class="h-14 w-20 object-cover rounded-xl border border-slate-700">
                    <input type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp" class="flex-1 text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-amber-500 file:text-slate-950">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Add More Gallery Images</label>
                    <input type="file" name="gallery_files[]" multiple accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-slate-800 file:text-white">
                    <textarea id="edit_gallery_urls" name="gallery_urls_input" rows="2" placeholder="Existing gallery URLs (comma-separated)" class="mt-1.5 w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-1.5 text-[11px] text-slate-900 dark:text-white"></textarea>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Upload New Video OR Edit Video URL</label>
                    <input type="file" name="video_file" accept=".mp4,.webm,.mov,.m4v" class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-emerald-600 file:text-white">
                    <input type="text" id="edit_video_url" name="video_url" placeholder="Facebook Video/Reel, YouTube, TikTok, or MP4 URL" class="mt-1.5 w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2 text-[11px] text-slate-900 dark:text-white">
                </div>
            </div>

            <!-- Edit Per-Car Social Links -->
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-2">
                <span class="block text-[10px] font-extrabold text-amber-500 uppercase tracking-widest">Product Social Media Links</span>
                <input type="url" id="edit_facebook_url" name="facebook_url" placeholder="Facebook Post / Reel URL" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2 text-[11px] text-slate-900 dark:text-white">
                <input type="url" id="edit_instagram_url" name="instagram_url" placeholder="Instagram Post / Reel URL" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2 text-[11px] text-slate-900 dark:text-white">
                <input type="url" id="edit_tiktok_url" name="tiktok_url" placeholder="TikTok Video URL" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2 text-[11px] text-slate-900 dark:text-white">
                <input type="url" id="edit_youtube_url" name="youtube_url" placeholder="YouTube Walkaround URL" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2 text-[11px] text-slate-900 dark:text-white">
                <input type="url" id="edit_whatsapp_url" name="whatsapp_url" placeholder="Custom WhatsApp Link (optional)" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-2 text-[11px] text-slate-900 dark:text-white">
            </div>

            <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-200 dark:border-slate-800">
                <button type="button" onclick="closeEditCarModal()" class="px-5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300">
                    Cancel
                </button>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs uppercase tracking-wider shadow-md">
                    Save Vehicle Changes
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const APP_BASE_PATH = <?php echo json_encode(app_base_path()); ?>;

function resolveImageUrl(url) {
    if (!url) return APP_BASE_PATH + '/assets/images/logo.png';
    if (url.indexOf('http://') === 0 || url.indexOf('https://') === 0 || url.indexOf('data:') === 0) return url;
    return APP_BASE_PATH + '/' + url.replace(/^\/+/, '');
}

function openEditCarModal(car) {
    document.getElementById('edit_property_id').value = car.id;
    document.getElementById('edit_title').value = car.title || '';
    document.getElementById('edit_make').value = car.make || '';
    document.getElementById('edit_model').value = car.model || '';
    document.getElementById('edit_model_year').value = car.model_year || '';
    document.getElementById('edit_price').value = car.price || 0;
    document.getElementById('edit_type').value = car.type || 'sale';
    document.getElementById('edit_category').value = car.category || 'suv';
    document.getElementById('edit_listing_status').value = car.listing_status || 'active';
    document.getElementById('edit_car_condition').value = car.car_condition || 'Foreign Used';
    document.getElementById('edit_mileage').value = car.mileage || 0;
    document.getElementById('edit_transmission').value = car.transmission || 'Automatic';
    document.getElementById('edit_fuel_type').value = car.fuel_type || 'Petrol';
    document.getElementById('edit_engine_spec').value = car.engine_spec || '';
    document.getElementById('edit_exterior_color').value = car.exterior_color || '';
    document.getElementById('edit_interior_color').value = car.interior_color || '';
    document.getElementById('edit_vin_number').value = car.vin_number || '';
    document.getElementById('edit_location').value = car.location || '';
    document.getElementById('edit_customs_cleared').checked = String(car.customs_cleared) === '1';
    document.getElementById('edit_description').value = car.description || '';
    document.getElementById('edit_existing_image').value = car.image_url || '';
    document.getElementById('edit_image_preview').src = resolveImageUrl(car.image_url);
    document.getElementById('edit_gallery_urls').value = car.gallery_urls || '';
    document.getElementById('edit_video_url').value = car.video_url || '';
    document.getElementById('edit_facebook_url').value = car.facebook_url || '';
    document.getElementById('edit_instagram_url').value = car.instagram_url || '';
    document.getElementById('edit_tiktok_url').value = car.tiktok_url || '';
    document.getElementById('edit_youtube_url').value = car.youtube_url || '';
    document.getElementById('edit_whatsapp_url').value = car.whatsapp_url || '';

    document.getElementById('editCarModal').classList.remove('hidden');
}

function closeEditCarModal() {
    document.getElementById('editCarModal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
