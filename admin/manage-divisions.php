<?php
/**
 * Corporate Divisions & Advisory Portfolios Manager
 * Manga Automobiles — Enterprise Edition
 */
require_once __DIR__ . '/../includes/auth_helper.php';
require_super_admin();
require_once __DIR__ . '/../includes/divisions_helper.php';
require_once __DIR__ . '/../includes/rbac_helper.php';

$items = get_divisions();
$default_slugs = array_column(default_divisions(), 'slug');

$error = '';
$success = isset($_GET['saved']) ? 'Division settings updated successfully.' : (isset($_GET['deleted']) ? 'Division deleted successfully.' : '');

$form = ['slug' => '', 'name' => '', 'description' => '', 'content' => '', 'active' => true, 'sort_order' => count($items)];
$editing = (string) ($_GET['edit'] ?? '');

foreach ($items as $item) {
    if ($item['slug'] === $editing) {
        $form = $item;
        break;
    }
}

$revision = hash('sha256', json_encode($items));

// Handle POST actions (Create, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf_token'] ?? null) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = 'CSRF validation failed. Please refresh and try again.';
    } else {
        $post_action = $_POST['post_action'] ?? 'save_division';

        // DELETE CUSTOM DIVISION
        if ($post_action === 'delete_division') {
            $slug_to_delete = trim(sanitize_input($_POST['delete_slug'] ?? ''));
            if (in_array($slug_to_delete, $default_slugs, true)) {
                $error = 'Default core system divisions cannot be deleted. You may unpublish them instead.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $pdo->exec("INSERT IGNORE INTO system_settings (setting_key, setting_value, updated_by) VALUES ('corporate_divisions', 'null', 'System')");
                    $locked = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'corporate_divisions' FOR UPDATE")->fetchColumn();
                    load_system_settings(true);

                    $updated = array_values(array_filter($items, fn($it) => $it['slug'] !== $slug_to_delete));
                    $json = json_encode($updated, JSON_THROW_ON_ERROR);

                    if (!update_setting('corporate_divisions', $json, get_logged_in_user()['email'])) {
                        throw new RuntimeException('Unable to delete division. Please try again.');
                    }
                    $pdo->commit();
                    redirect('manage-divisions.php?deleted=1');
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $error = $e->getMessage();
                }
            }
        } 
        
        // CREATE / UPDATE DIVISION
        else {
            $editing = is_string($_POST['original_slug'] ?? null) ? trim($_POST['original_slug']) : '';
            
            $form['name'] = is_string($_POST['name'] ?? null) ? trim(sanitize_input($_POST['name'])) : '';
            $form['slug'] = is_string($_POST['slug'] ?? null) ? strtolower(trim(sanitize_input($_POST['slug']))) : '';
            $form['tagline'] = is_string($_POST['tagline'] ?? null) ? trim(sanitize_input($_POST['tagline'])) : '';
            $form['icon'] = is_string($_POST['icon'] ?? null) ? trim(sanitize_input($_POST['icon'])) : 'bi-diagram-3-fill';
            $form['description'] = is_string($_POST['description'] ?? null) ? trim(sanitize_input($_POST['description'])) : '';
            $form['content'] = is_string($_POST['content'] ?? null) ? trim($_POST['content']) : '';
            $form['active'] = isset($_POST['active']);
            $form['sort_order'] = filter_var($_POST['sort_order'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 9999]]);

            $existing_banner = is_string($_POST['existing_banner'] ?? null) ? trim(sanitize_input($_POST['existing_banner'])) : '';
            $form['banner_image'] = handle_image_upload('banner_file', $existing_banner ?: 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1200&q=80');

            if ($form['sort_order'] === false) $form['sort_order'] = 0;

            if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $form['slug']) || strlen($form['slug']) > 80) {
                $error = 'Slug must be up to 80 lowercase letters, numbers, and hyphens (e.g., renewable-energy).';
            } elseif (empty($form['name']) || strlen($form['name']) > 120) {
                $error = 'Please enter a valid division name (up to 120 characters).';
            } elseif (strlen($form['description']) > 300) {
                $error = 'Short summary cannot exceed 300 characters.';
            } elseif (strlen($form['content']) > 12000) {
                $error = 'Page content cannot exceed 12,000 characters.';
            } elseif ($editing !== '' && $editing !== $form['slug']) {
                $error = 'Existing URL slugs cannot be changed once created.';
            } elseif ($editing === '' && in_array($form['slug'], array_column($items, 'slug'), true)) {
                $error = 'A division with that URL slug already exists. Please choose a unique slug.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $pdo->exec("INSERT IGNORE INTO system_settings (setting_key, setting_value, updated_by) VALUES ('corporate_divisions', 'null', 'System')");
                    $locked = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'corporate_divisions' FOR UPDATE")->fetchColumn();
                    load_system_settings(true);

                    if (!is_string($_POST['revision'] ?? null) || !hash_equals(hash('sha256', json_encode(get_divisions())), $_POST['revision'])) {
                        throw new RuntimeException('Another administrator updated divisions. Reload this page before saving.');
                    }

                    $updated = [];
                    $found = false;
                    foreach ($items as $item) {
                        if ($item['slug'] === $editing) {
                            $updated[] = $form;
                            $found = true;
                        } else {
                            $updated[] = $item;
                        }
                    }
                    if (!$found && $editing === '') {
                        $updated[] = $form;
                    }

                    $json = json_encode($updated, JSON_THROW_ON_ERROR);
                    if (strlen($json) > 60000) {
                        throw new RuntimeException('Division storage limit reached. Please shorten existing page content.');
                    }

                    if (!update_setting('corporate_divisions', $json, get_logged_in_user()['email'])) {
                        throw new RuntimeException('Unable to save division. Please try again.');
                    }

                    $pdo->commit();
                    redirect('manage-divisions.php?saved=1');
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    load_system_settings(true);
                    $error = $e->getMessage();
                }
            }
        }
    }
}

// Stats metrics
$total_count = count($items);
$active_count = count(array_filter($items, fn($it) => !empty($it['active'])));
$core_count = count(array_filter($items, fn($it) => in_array($it['slug'], $default_slugs, true)));
$custom_count = $total_count - $core_count;

$admin_page_title = 'Corporate Divisions Management';
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>

<div class="space-y-6">

    <!-- Flash Messages -->
    <?php if (!empty($success)): ?>
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-bold flex items-center justify-between shadow-sm">
            <div class="flex items-center space-x-2">
                <i aria-hidden="true" class="bi bi-check-circle-fill text-emerald-500 text-base"></i>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700" aria-label="Dismiss notification" title="Dismiss">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-xs font-bold flex items-center justify-between shadow-sm">
            <div class="flex items-center space-x-2">
                <i aria-hidden="true" class="bi bi-exclamation-triangle-fill text-rose-500 text-base"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700" aria-label="Dismiss notification" title="Dismiss">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    <?php endif; ?>

    <!-- Action Header & Banner -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 rounded-3xl shadow-sm">
        <div>
            <div class="flex items-center space-x-2 mb-1">
                <span class="px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-amber-500/10 text-amber-500 rounded-full border border-amber-500/20">
                    Corporate Architecture
                </span>
                <span class="text-xs text-slate-400 font-semibold">• Menu & Page Management</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white">Corporate Divisions & Portfolios</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Configure front-end corporate divisions, menu display ordering, URL routing, and custom page content.</p>
        </div>

        <button type="button" onclick="scrollToForm()" class="inline-flex items-center justify-center space-x-2 px-5 py-3 bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold text-xs uppercase tracking-wider rounded-2xl transition-all shadow-md hover:shadow-lg hover:-translate-y-0.5 shrink-0">
            <i aria-hidden="true" class="bi bi-plus-circle-fill text-sm"></i>
            <span>Add New Division</span>
        </button>
    </div>

    <!-- Analytics Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 rounded-3xl shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Total Divisions</span>
                    <h3 class="text-2xl font-black text-slate-900 dark:text-white mt-1"><?php echo $total_count; ?></h3>
                </div>
                <div class="h-12 w-12 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-xl font-bold">
                    <i aria-hidden="true" class="bi bi-diagram-3-fill"></i>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 rounded-3xl shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Published in Menu</span>
                    <h3 class="text-2xl font-black text-slate-900 dark:text-white mt-1"><?php echo $active_count; ?> / <?php echo $total_count; ?></h3>
                </div>
                <div class="h-12 w-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-xl font-bold">
                    <i aria-hidden="true" class="bi bi-eye-fill"></i>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 rounded-3xl shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Core Built-in</span>
                    <h3 class="text-2xl font-black text-slate-900 dark:text-white mt-1"><?php echo $core_count; ?></h3>
                </div>
                <div class="h-12 w-12 rounded-2xl bg-indigo-500/10 text-indigo-500 flex items-center justify-center text-xl font-bold">
                    <i aria-hidden="true" class="bi bi-shield-check"></i>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 rounded-3xl shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Custom Dynamic</span>
                    <h3 class="text-2xl font-black text-slate-900 dark:text-white mt-1"><?php echo $custom_count; ?></h3>
                </div>
                <div class="h-12 w-12 rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center text-xl font-bold">
                    <i aria-hidden="true" class="bi bi-folder-plus"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Workspace Content Grid: Left List + Right Form -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- Left Column: Division List (7 Cols) -->
        <div class="lg:col-span-7 space-y-4">
            <div class="flex items-center justify-between px-2">
                <h2 class="text-base font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                    <i aria-hidden="true" class="bi bi-list-nested text-amber-500"></i>
                    <span>Configured Divisions (<?php echo count($items); ?>)</span>
                </h2>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Sorted by Display Order</span>
            </div>

            <?php if (empty($items)): ?>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-12 text-center text-slate-400 shadow-sm">
                    <i aria-hidden="true" class="bi bi-diagram-3 text-4xl block mb-2 text-slate-300"></i>
                    No corporate divisions configured yet. Use the form to create your first division.
                </div>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($items as $item): ?>
                        <?php 
                        $is_core = in_array($item['slug'], $default_slugs, true);
                        $is_editing_this = ($editing === $item['slug']);
                        $icon = match($item['slug']) {
                            'agriculture' => 'bi-tree-fill text-emerald-500 bg-emerald-500/10',
                            'estate-management' => 'bi-building text-amber-500 bg-amber-500/10',
                            'environmental' => 'bi-flower1 text-teal-500 bg-teal-500/10',
                            'development' => 'bi-bricks text-indigo-500 bg-indigo-500/10',
                            default => 'bi-diagram-3-fill text-blue-500 bg-blue-500/10'
                        };
                        ?>
                        <div class="bg-white dark:bg-slate-900 border <?php echo $is_editing_this ? 'border-amber-500 ring-2 ring-amber-500/20' : 'border-slate-200 dark:border-slate-800'; ?> p-5 rounded-3xl shadow-sm hover:shadow-md transition-all">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-start space-x-3.5">
                                    <div class="h-10 w-10 rounded-2xl flex items-center justify-center font-bold text-lg shrink-0 <?php echo $icon; ?>">
                                        <i aria-hidden="true" class="bi <?php echo strtok($icon, ' '); ?>"></i>
                                    </div>
                                    <div>
                                        <div class="flex items-center space-x-2 flex-wrap">
                                            <h3 class="font-extrabold text-slate-900 dark:text-white text-base">
                                                <?php echo htmlspecialchars($item['name']); ?>
                                            </h3>
                                            
                                            <?php if ($item['active']): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[9px] font-extrabold bg-emerald-500/10 text-emerald-500 border border-emerald-500/20 uppercase tracking-wider">
                                                    <i aria-hidden="true" class="bi bi-check-circle-fill mr-1"></i> Published
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[9px] font-extrabold bg-slate-100 dark:bg-slate-800 text-slate-400 border border-slate-200 dark:border-slate-700 uppercase tracking-wider">
                                                    <i aria-hidden="true" class="bi bi-eye-slash-fill mr-1"></i> Hidden
                                                </span>
                                            <?php endif; ?>

                                            <span class="px-2 py-0.5 rounded-md text-[9px] font-mono font-bold bg-slate-100 dark:bg-slate-800 text-slate-500">
                                                Order #<?php echo (int)$item['sort_order']; ?>
                                            </span>
                                        </div>

                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 line-clamp-2">
                                            <?php echo !empty($item['description']) ? htmlspecialchars($item['description']) : 'No summary set for this division.'; ?>
                                        </p>

                                        <div class="flex items-center space-x-2 mt-3 text-[10px] font-mono text-slate-400">
                                            <i aria-hidden="true" class="bi bi-link-45deg text-amber-500 text-sm"></i>
                                            <span>/<?php echo htmlspecialchars(division_url($item)); ?></span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="flex items-center space-x-1.5 shrink-0">
                                    <a href="?edit=<?php echo rawurlencode($item['slug']); ?>" 
                                       class="px-3 py-1.5 bg-slate-100 hover:bg-amber-500 hover:text-slate-950 dark:bg-slate-800 dark:hover:bg-amber-500 dark:hover:text-slate-950 text-slate-700 dark:text-slate-200 text-xs font-bold rounded-xl transition-all inline-flex items-center space-x-1">
                                        <i aria-hidden="true" class="bi bi-pencil-square"></i>
                                        <span>Edit</span>
                                    </a>

                                    <?php if ($item['active']): ?>
                                        <a href="../<?php echo htmlspecialchars(division_url($item)); ?>" target="_blank" 
                                           class="p-1.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 text-xs rounded-xl transition-all"
                                           title="Preview Page">
                                            <i aria-hidden="true" class="bi bi-box-arrow-up-right"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (!$is_core): ?>
                                        <button type="button" 
                                                onclick="confirmDeleteDivision('<?php echo htmlspecialchars(addslashes($item['slug'])); ?>', '<?php echo htmlspecialchars(addslashes($item['name'])); ?>')" 
                                                class="p-1.5 bg-rose-50 hover:bg-rose-600 hover:text-white dark:bg-rose-950/30 dark:hover:bg-rose-600 text-rose-600 dark:text-rose-300 text-xs rounded-xl transition-all"
                                                title="Delete Custom Division">
                                            <i aria-hidden="true" class="bi bi-trash-fill"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right Column: Division Form Editor (5 Cols) -->
        <div class="lg:col-span-5" id="divisionFormContainer">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6 sticky top-24">
                
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-4">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-amber-500">Division Editor</span>
                        <h3 class="text-lg font-extrabold text-slate-900 dark:text-white">
                            <?php echo $editing ? 'Edit Division' : 'Add New Division'; ?>
                        </h3>
                    </div>
                    <?php if ($editing): ?>
                        <a href="manage-divisions.php" class="text-xs font-bold text-rose-500 hover:text-rose-600 inline-flex items-center gap-1">
                            <i aria-hidden="true" class="bi bi-x-circle"></i> Reset / New
                        </a>
                    <?php endif; ?>
                </div>

                <form method="POST" action="manage-divisions.php" enctype="multipart/form-data" class="space-y-4">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="revision" value="<?php echo htmlspecialchars($revision); ?>">
                    <input type="hidden" name="original_slug" value="<?php echo htmlspecialchars($editing); ?>">
                    <input type="hidden" name="post_action" value="save_division">
                    <input type="hidden" name="existing_banner" value="<?php echo htmlspecialchars($form['banner_image'] ?? ''); ?>">

                    <div>
                        <label for="form_name" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                            Division Name <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="form_name" name="name" required maxlength="120"
                               oninput="onNameInput(this.value)"
                               value="<?php echo htmlspecialchars($form['name']); ?>" 
                               placeholder="e.g. Agriculture Consulting" 
                               class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-4 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                    </div>

                    <div>
                        <label for="form_slug" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                            URL Slug (Lowercase & Hyphens) <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="form_slug" name="slug" required maxlength="80"
                               value="<?php echo htmlspecialchars($form['slug']); ?>" 
                               placeholder="e.g. agriculture" 
                               <?php echo $editing ? 'readonly' : ''; ?>
                               class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-4 py-2.5 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:border-amber-500 <?php echo $editing ? 'opacity-70 cursor-not-allowed' : ''; ?>">
                    </div>

                    <div>
                        <label for="form_tagline" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                            Banner Subtitle / Tagline
                        </label>
                        <input type="text" id="form_tagline" name="tagline" maxlength="255"
                               value="<?php echo htmlspecialchars($form['tagline'] ?? ''); ?>" 
                               placeholder="e.g. Pioneering precision agronomy and agribusiness valuation..." 
                               class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-4 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="form_icon" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                Icon Class
                            </label>
                            <input type="text" id="form_icon" name="icon"
                                   value="<?php echo htmlspecialchars($form['icon'] ?? 'bi-diagram-3-fill'); ?>" 
                                   placeholder="e.g. bi-tree-fill" 
                                   class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-4 py-2.5 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                        </div>

                        <div>
                            <label for="form_sort_order" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                Sort Order <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" id="form_sort_order" name="sort_order" min="0" max="9999" required
                                   value="<?php echo (int)$form['sort_order']; ?>" 
                                   class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-4 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500">
                        </div>
                    </div>

                    <div>
                        <label for="form_description" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                            Short Summary Description
                        </label>
                        <textarea id="form_description" name="description" rows="2" maxlength="300"
                                  placeholder="Brief overview displayed in menu dropdowns and footer site maps..." 
                                  class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-4 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-amber-500"><?php echo htmlspecialchars($form['description']); ?></textarea>
                    </div>

                    <div>
                        <label for="form_content" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                            Detailed Division Body Content
                        </label>
                        <textarea id="form_content" name="content" rows="6" maxlength="12000"
                                  placeholder="Enter detailed division content, services, and overview..." 
                                  class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-4 py-2.5 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:border-amber-500"><?php echo htmlspecialchars($form['content'] ?? ''); ?></textarea>
                    </div>

                    <div>
                        <label for="banner_file" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                            Header Banner Photo Image
                        </label>
                        <input type="file" id="banner_file" name="banner_file" accept=".jpg,.jpeg,.png,.webp"
                               class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-amber-500 file:text-slate-950">
                    </div>

                    <div class="pt-2">
                        <label class="flex items-center space-x-3 cursor-pointer p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-2xl">
                            <input type="checkbox" name="active" value="1" <?php echo $form['active'] ? 'checked' : ''; ?> class="h-4 w-4 text-amber-500 focus:ring-amber-500 border-slate-300 rounded">
                            <div>
                                <span class="block text-xs font-extrabold text-slate-900 dark:text-white">Publish in Corporate Menus</span>
                                <span class="block text-[10px] text-slate-400">Make this division visible across website header and footer navigation menus.</span>
                            </div>
                        </label>
                    </div>

                    <div class="flex items-center space-x-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                        <button type="submit" class="w-full py-3 bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold text-xs uppercase tracking-wider rounded-2xl transition-all shadow-md hover:shadow-lg">
                            <i aria-hidden="true" class="bi bi-check-lg mr-1.5 text-sm"></i> Save Division Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<!-- Delete Custom Division Modal -->
<div id="deleteDivisionModal" class="fixed inset-0 bg-slate-950/70 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 w-full max-w-md rounded-3xl shadow-2xl p-6 sm:p-8 space-y-6">
        <div class="text-center space-y-3">
            <div class="h-16 w-16 bg-rose-500/10 text-rose-500 rounded-2xl flex items-center justify-center text-2xl font-bold mx-auto">
                <i aria-hidden="true" class="bi bi-trash-fill"></i>
            </div>
            <h3 class="text-lg font-extrabold text-slate-900 dark:text-white">Delete Custom Division</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Are you sure you want to remove <strong id="delete_div_name_span" class="text-slate-900 dark:text-white"></strong>?
            </p>
        </div>

        <form method="POST" action="manage-divisions.php" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="post_action" value="delete_division">
            <input type="hidden" id="delete_slug" name="delete_slug">

            <div class="flex items-center justify-center space-x-3 pt-2">
                <button type="button" onclick="closeDeleteModal()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 text-xs font-bold rounded-xl transition-colors">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold uppercase tracking-wider rounded-xl transition-colors shadow">
                    Confirm Delete
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function scrollToForm() {
    const el = document.getElementById('divisionFormContainer');
    if (el) {
        el.scrollIntoView({ behavior: 'smooth' });
    }
}

function onNameInput(nameVal) {
    const isEditing = <?php echo json_encode(!empty($editing)); ?>;
    if (!isEditing) {
        const slug = nameVal.toLowerCase()
                            .trim()
                            .replace(/[^a-z0-9\s-]/g, '')
                            .replace(/[\s-]+/g, '-');
        document.getElementById('form_slug').value = slug;
        document.getElementById('slugPreview').textContent = slug || 'renewable-energy';
    }
}

function confirmDeleteDivision(slug, name) {
    document.getElementById('delete_slug').value = slug;
    document.getElementById('delete_div_name_span').textContent = name;
    document.getElementById('deleteDivisionModal').classList.remove('hidden');
    document.getElementById('deleteDivisionModal').classList.add('flex');
}

function closeDeleteModal() {
    document.getElementById('deleteDivisionModal').classList.add('hidden');
    document.getElementById('deleteDivisionModal').classList.remove('flex');
}
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
