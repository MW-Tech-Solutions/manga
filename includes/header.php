<?php
/**
 * Global Luxury Automotive Header — Manga Automobiles
 * Flash-free theme initialization, cache-busted Manga crest logo, and sleek single-row navigation.
 */
$path_depth = '';
$current_uri = $_SERVER['PHP_SELF'] ?? '';
if (strpos($current_uri, '/divisions/') !== false || strpos($current_uri, '/auth/') !== false || strpos($current_uri, '/admin/') !== false || strpos($current_uri, '/hr/') !== false || strpos($current_uri, '/error_pages/') !== false) {
    $path_depth = '../';
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/settings_helper.php';

start_secure_session();
$user = get_logged_in_user();

$company_name = setting('company_name', 'Manga Automobiles');
$company_short = setting('company_short_name', 'Manga Autos');
$company_tagline = setting('company_tagline', "Abuja's Premier Luxury & Performance Car Dealership");
$company_logo = setting('company_logo', 'assets/images/manga-logo.png');
$company_logo_dark = setting('company_logo_dark', 'assets/images/manga-logo.png');
$favicon_path = setting('favicon', 'assets/images/manga-favicon.png');
$default_theme_setting = setting('default_theme', 'light');
$logo_ver = 'v2026b';

$page_title_text = isset($page_title) ? $page_title : $company_name . ' | Luxury & Performance Car Dealership';
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth" data-default-theme="<?php echo htmlspecialchars($default_theme_setting); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Zero-Flash Theme & Surface Initialization (Runs Before First Paint) -->
    <script>
        (function() {
            const fallback = '<?php echo htmlspecialchars($default_theme_setting); ?>';
            const theme = localStorage.getItem('manga_theme') || fallback || 'light';
            let effectiveTheme = theme;
            if (theme === 'system') {
                effectiveTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            const root = document.documentElement;
            root.setAttribute('data-theme', effectiveTheme);
            root.style.colorScheme = effectiveTheme;
            if (effectiveTheme === 'dark') {
                root.classList.add('dark');
                root.style.backgroundColor = '#020617';
            } else {
                root.classList.remove('dark');
                root.style.backgroundColor = '#f8fafc';
            }
        })();
    </script>
    <style>
        html[data-theme="light"] body { background-color: #f8fafc; color: #0f172a; }
        html[data-theme="dark"] body { background-color: #020617; color: #f8fafc; }
    </style>

    <title><?php echo htmlspecialchars($page_title_text); ?></title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?php echo $path_depth . htmlspecialchars($favicon_path) . '?' . $logo_ver; ?>">

    <!-- Meta Descriptions for SEO -->
    <meta name="description" content="<?php echo htmlspecialchars($company_tagline); ?> — Luxury Cars, SUVs, Supercars, Swaps & Concierge Delivery in Abuja, Nigeria.">
    <meta name="keywords" content="Manga Automobiles, Manga Autos, Manga Muhammad, Luxury Cars Abuja, Buy Cars Nigeria, Car Swap Abuja">
    <meta name="author" content="<?php echo htmlspecialchars($company_name); ?>">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo htmlspecialchars(setting('website_url')); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($page_title_text); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($company_tagline); ?>">
    <meta property="og:image" content="<?php echo $path_depth . htmlspecialchars($company_logo) . '?' . $logo_ver; ?>">

    <!-- Google Fonts: Luxury Automotive Typography (Syne + Outfit + Plus Jakarta Sans) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Syne:wght@600;700;800&display=swap" rel="stylesheet">
    <?php require_once __DIR__ . '/icon_assets.php'; ?>

    <!-- Stylesheets & Tailwind CSS -->
    <link rel="stylesheet" href="<?php echo $path_depth; ?>assets/css/style.css?<?php echo $logo_ver; ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        amber: { 500: '<?php echo setting("primary_color", "#f59e0b"); ?>', 600: '<?php echo setting("primary_hover_color", "#d97706"); ?>' },
                        gold: { 500: '<?php echo setting("primary_color", "#f59e0b"); ?>', 600: '<?php echo setting("primary_hover_color", "#d97706"); ?>' }
                    }
                }
            }
        }
    </script>

    <!-- Dynamic Centralized Brand CSS Variables Engine -->
    <style id="global-brand-styles">
        <?php echo generate_brand_css(); ?>
    </style>

    <!-- Global Base Path & Theme JS Engine -->
    <script>window.APP_BASE_PATH = <?php echo json_encode(app_base_path()); ?>;</script>
    <script src="<?php echo $path_depth; ?>assets/js/theme.js?<?php echo $logo_ver; ?>" defer></script>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 flex flex-col min-h-screen">

<!-- Accessibility Skip Link -->
<a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 bg-amber-500 text-slate-950 px-4 py-2 rounded-md font-bold z-50">Skip to Main Content</a>

<?php
$is_portal_view = isset($is_portal_page) && $is_portal_page === true;
if (!$is_portal_view) {
    $script_path = $_SERVER['PHP_SELF'] ?? '';
    if (strpos($script_path, '/admin/') !== false || strpos($script_path, '/hr/') !== false || strpos($script_path, 'dashboard.php') !== false) {
        $is_portal_view = true;
    }
}
if (!$is_portal_view):
    $cur_file = basename($_SERVER['PHP_SELF'] ?? '');
?>
<!-- Unified Sleek Luxury Automotive Header -->
<header class="bg-[#090d16]/95 backdrop-blur-xl sticky top-0 z-40 border-b border-white/10 shadow-lg">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between gap-4">

        <!-- Brand Crest & Clean Wordmark -->
        <a href="<?php echo $path_depth; ?>index.php" class="flex items-center gap-3 shrink-0 group">
            <img src="<?php echo $path_depth . htmlspecialchars($company_logo) . '?' . $logo_ver; ?>" alt="<?php echo htmlspecialchars($company_name); ?> Logo" class="h-10 w-10 sm:h-11 sm:w-11 rounded-xl object-cover border border-amber-500/40 shadow-md group-hover:border-amber-400 transition-colors shrink-0">
            <div class="flex flex-col leading-none">
                <span class="text-base sm:text-lg font-extrabold text-white tracking-[0.06em] uppercase whitespace-nowrap">MANGA</span>
                <span class="text-[9px] sm:text-[10px] font-bold uppercase tracking-[0.26em] text-amber-400 whitespace-nowrap mt-1">AUTOMOBILES</span>
            </div>
        </a>

        <!-- Centered Clean Navigation -->
        <nav class="hidden lg:flex items-center gap-7 text-xs font-semibold uppercase tracking-[0.12em]">
            <a href="<?php echo $path_depth; ?>index.php" class="whitespace-nowrap transition-colors <?php echo $cur_file === 'index.php' ? 'text-amber-400 font-bold' : 'text-slate-300 hover:text-white'; ?>">Home</a>
            <a href="<?php echo $path_depth; ?>cars.php" class="whitespace-nowrap transition-colors <?php echo ($cur_file === 'cars.php' || $cur_file === 'properties.php' || $cur_file === 'car-detail.php' || $cur_file === 'property-detail.php') ? 'text-amber-400 font-bold' : 'text-slate-300 hover:text-white'; ?>">Showroom</a>
            <a href="<?php echo $path_depth; ?>services.php" class="whitespace-nowrap transition-colors <?php echo $cur_file === 'services.php' ? 'text-amber-400 font-bold' : 'text-slate-300 hover:text-white'; ?>">Services & Swaps</a>
            <a href="<?php echo $path_depth; ?>about.php" class="whitespace-nowrap transition-colors <?php echo $cur_file === 'about.php' ? 'text-amber-400 font-bold' : 'text-slate-300 hover:text-white'; ?>">About</a>
            <a href="<?php echo $path_depth; ?>contact.php" class="whitespace-nowrap transition-colors <?php echo $cur_file === 'contact.php' ? 'text-amber-400 font-bold' : 'text-slate-300 hover:text-white'; ?>">Contact</a>
        </nav>

        <!-- Right Utility Cluster -->
        <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
            <!-- Theme Switcher -->
            <?php if (setting('allow_theme_switching', '1') === '1'): ?>
                <div class="relative inline-block text-left">
                    <button type="button" onclick="toggleThemeDropdown('header-theme-dropdown')" aria-label="Toggle Theme Menu" class="theme-dropdown-btn h-9 w-9 rounded-full bg-white/5 hover:bg-white/15 border border-white/10 text-slate-200 hover:text-amber-400 flex items-center justify-center transition-colors">
                        <i class="bi bi-sun single-theme-toggle-icon text-sm"></i>
                    </button>
                    <div id="header-theme-dropdown" class="theme-dropdown-menu hidden absolute right-0 mt-2 w-36 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-2xl z-[999] p-1 space-y-0.5 text-xs font-semibold">
                        <button type="button" onclick="setThemeMode('light'); toggleThemeDropdown('header-theme-dropdown');" class="theme-switcher-btn w-full text-left px-3 py-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 flex items-center space-x-2.5" data-theme-mode="light">
                            <i class="bi bi-sun text-amber-500 text-sm"></i><span>Light</span>
                        </button>
                        <button type="button" onclick="setThemeMode('dark'); toggleThemeDropdown('header-theme-dropdown');" class="theme-switcher-btn w-full text-left px-3 py-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 flex items-center space-x-2.5" data-theme-mode="dark">
                            <i class="bi bi-moon-stars text-indigo-400 text-sm"></i><span>Dark</span>
                        </button>
                        <button type="button" onclick="setThemeMode('system'); toggleThemeDropdown('header-theme-dropdown');" class="theme-switcher-btn w-full text-left px-3 py-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 flex items-center space-x-2.5" data-theme-mode="system">
                            <i class="bi bi-circle-half text-slate-400 text-sm"></i><span>Auto</span>
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Account Menu -->
            <div class="relative inline-block text-left">
                <button type="button" onclick="toggleAccountMenu()" aria-label="Account Options" class="h-9 w-9 rounded-full bg-white/5 hover:bg-white/15 border border-white/10 text-slate-200 hover:text-amber-400 flex items-center justify-center transition-colors">
                    <i aria-hidden="true" class="bi bi-person text-base"></i>
                </button>
                <div id="header-account-menu" class="hidden absolute right-0 mt-2 w-52 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl z-[999] p-2 space-y-1 text-xs font-semibold">
                    <?php if ($user): ?>
                        <div class="px-3 py-2 border-b border-slate-100 dark:border-slate-800">
                            <span class="block font-bold text-slate-900 dark:text-white truncate"><?php echo htmlspecialchars($user['name']); ?></span>
                            <span class="block text-[10px] text-amber-500 font-bold uppercase tracking-wider"><?php echo htmlspecialchars($user['role']); ?></span>
                        </div>
                        <a href="<?php echo $path_depth; ?>auth/dashboard.php" class="block px-3 py-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200">
                            <i class="bi bi-speedometer2 mr-2 text-amber-500"></i> Portal Dashboard
                        </a>
                        <a href="<?php echo $path_depth; ?>auth/logout.php" class="block px-3 py-2 rounded-xl hover:bg-rose-50 dark:hover:bg-rose-950/40 text-rose-600 dark:text-rose-400">
                            <i class="bi bi-box-arrow-right mr-2"></i> Sign Out
                        </a>
                    <?php else: ?>
                        <a href="<?php echo $path_depth; ?>auth/login.php" class="block px-3 py-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200">
                            <i class="bi bi-box-arrow-in-right mr-2 text-amber-500"></i> Sign In
                        </a>
                        <a href="<?php echo $path_depth; ?>auth/register.php" class="block px-3 py-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200">
                            <i class="bi bi-person-plus mr-2 text-amber-500"></i> Create Account
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Primary Showroom CTA (Desktop) -->
            <a href="<?php echo $path_depth; ?>cars.php" class="hidden md:inline-flex items-center gap-1.5 bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs px-4 py-2.5 rounded-full uppercase tracking-wider transition-colors shadow-md whitespace-nowrap">
                <i class="bi bi-car-front-fill text-xs"></i>
                <span>Showroom</span>
            </a>

            <!-- Mobile Hamburger -->
            <button type="button" onclick="toggleMobileNav(true)" aria-label="Open Navigation Drawer" class="lg:hidden h-9 w-9 rounded-full bg-white/5 hover:bg-white/15 border border-white/10 text-white flex items-center justify-center">
                <i aria-hidden="true" class="bi bi-list text-xl"></i>
            </button>
        </div>
    </div>
</header>

<!-- Mobile Off-Canvas Drawer Backdrop (Outside header so backdrop-blur never clips fixed positioning) -->
<div id="mobile-nav-backdrop" onclick="toggleMobileNav(false)" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md z-[9998] hidden lg:hidden"></div>

<!-- Mobile Navigation Drawer -->
<div id="mobile-nav" class="fixed top-0 right-0 bottom-0 h-[100dvh] w-80 max-w-[85vw] bg-[#090d16] text-white border-l border-white/10 z-[9999] overflow-y-auto p-6 flex flex-col justify-between shadow-2xl transform translate-x-full transition-transform duration-300 ease-in-out lg:hidden">
        <div>
            <div class="pb-5 border-b border-white/10 flex items-center justify-between mb-6">
                <div class="flex items-center gap-2.5">
                    <img src="<?php echo $path_depth . htmlspecialchars($company_logo) . '?' . $logo_ver; ?>" alt="<?php echo htmlspecialchars($company_name); ?>" class="h-9 w-9 rounded-xl object-cover border border-amber-500/40 shrink-0">
                    <div class="flex flex-col leading-none">
                        <span class="text-sm font-extrabold uppercase tracking-[0.06em]">MANGA</span>
                        <span class="text-[8px] font-bold uppercase tracking-[0.24em] text-amber-400 mt-1">AUTOMOBILES</span>
                    </div>
                </div>
                <button type="button" onclick="toggleMobileNav(false)" aria-label="Close Mobile Menu" class="h-9 w-9 rounded-full bg-white/10 text-slate-300 hover:text-white flex items-center justify-center">
                    <i aria-hidden="true" class="bi bi-x-lg text-sm"></i>
                </button>
            </div>

            <nav class="space-y-1.5 text-xs font-bold uppercase tracking-wider">
                <a href="<?php echo $path_depth; ?>index.php" onclick="toggleMobileNav(false)" class="block px-3.5 py-3 rounded-xl hover:bg-white/10 text-slate-200">Home</a>
                <a href="<?php echo $path_depth; ?>cars.php" onclick="toggleMobileNav(false)" class="block px-3.5 py-3 rounded-xl hover:bg-white/10 text-slate-200">Car Showroom</a>
                <a href="<?php echo $path_depth; ?>services.php" onclick="toggleMobileNav(false)" class="block px-3.5 py-3 rounded-xl hover:bg-white/10 text-slate-200">Services & Swaps</a>
                <a href="<?php echo $path_depth; ?>about.php" onclick="toggleMobileNav(false)" class="block px-3.5 py-3 rounded-xl hover:bg-white/10 text-slate-200">About Us</a>
                <a href="<?php echo $path_depth; ?>contact.php" onclick="toggleMobileNav(false)" class="block px-3.5 py-3 rounded-xl hover:bg-white/10 text-slate-200">Contact Showroom</a>
                <a href="<?php echo htmlspecialchars(setting('social_facebook', 'https://web.facebook.com/search/top?q=manga%20muhammad')); ?>" target="_blank" rel="noopener noreferrer" onclick="toggleMobileNav(false)" class="block px-3.5 py-3 rounded-xl bg-blue-600/20 text-blue-400 border border-blue-500/30 mt-3">
                    <i class="bi bi-facebook mr-2"></i> Manga Muhammad on Facebook
                </a>
            </nav>
        </div>

        <div class="pt-6 border-t border-white/10 space-y-4">
            <div>
                <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2">Appearance</span>
                <div class="grid grid-cols-3 gap-2">
                    <button type="button" onclick="setThemeMode('light');" class="theme-switcher-btn py-2 px-2 rounded-xl border border-white/15 text-slate-200 text-xs font-semibold flex items-center justify-center gap-1" data-theme-mode="light">
                        <i class="bi bi-sun text-amber-400 text-xs"></i><span>Light</span>
                    </button>
                    <button type="button" onclick="setThemeMode('dark');" class="theme-switcher-btn py-2 px-2 rounded-xl border border-white/15 text-slate-200 text-xs font-semibold flex items-center justify-center gap-1" data-theme-mode="dark">
                        <i class="bi bi-moon-stars text-indigo-400 text-xs"></i><span>Dark</span>
                    </button>
                    <button type="button" onclick="setThemeMode('system');" class="theme-switcher-btn py-2 px-2 rounded-xl border border-white/15 text-slate-200 text-xs font-semibold flex items-center justify-center gap-1" data-theme-mode="system">
                        <i class="bi bi-circle-half text-slate-400 text-xs"></i><span>Auto</span>
                    </button>
                </div>
            </div>
            <?php if ($user): ?>
                <a href="<?php echo $path_depth; ?>auth/dashboard.php" onclick="toggleMobileNav(false)" class="block w-full text-center py-3 bg-amber-500 text-slate-950 font-bold text-xs uppercase tracking-wider rounded-xl">Portal Dashboard</a>
                <a href="<?php echo $path_depth; ?>auth/logout.php" onclick="toggleMobileNav(false)" class="block w-full text-center py-2 text-rose-400 font-semibold text-xs uppercase tracking-wider">Sign Out</a>
            <?php else: ?>
                <div class="grid grid-cols-2 gap-2">
                    <a href="<?php echo $path_depth; ?>auth/login.php" onclick="toggleMobileNav(false)" class="text-center py-2.5 bg-white/10 text-white font-bold text-xs uppercase tracking-wider rounded-xl">Sign In</a>
                    <a href="<?php echo $path_depth; ?>auth/register.php" onclick="toggleMobileNav(false)" class="text-center py-2.5 bg-amber-500 text-slate-950 font-bold text-xs uppercase tracking-wider rounded-xl">Register</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<script>
function toggleMobileNav(open) {
    const nav = document.getElementById('mobile-nav');
    const backdrop = document.getElementById('mobile-nav-backdrop');
    if (nav && backdrop) {
        if (open) {
            nav.classList.remove('translate-x-full');
            backdrop.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        } else {
            nav.classList.add('translate-x-full');
            backdrop.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }
}

function toggleAccountMenu() {
    const menu = document.getElementById('header-account-menu');
    if (menu) menu.classList.toggle('hidden');
}

document.addEventListener('click', function(e) {
    const accountBtn = e.target.closest('[onclick="toggleAccountMenu()"]');
    const accountMenu = document.getElementById('header-account-menu');
    if (!accountBtn && accountMenu && !accountMenu.contains(e.target)) {
        accountMenu.classList.add('hidden');
    }
});
</script>

<main id="main-content" class="flex-grow">
