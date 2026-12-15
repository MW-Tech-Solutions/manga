<?php
/**
 * About Manga Automobiles — Abuja, Nigeria
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
$page_title = "About Us — " . setting('company_name', 'Manga Automobiles');
require_once __DIR__ . '/includes/header.php';
$social_fb = setting('social_facebook', 'https://web.facebook.com/search/top?q=manga%20muhammad');
?>

<section class="py-16 sm:py-20 bg-[#070a12] text-white relative overflow-hidden">
    <div class="absolute inset-0 bg-[url('uploads/cars/zeekr-9x-2025.jpg')] bg-cover bg-center opacity-25"></div>
    <div class="absolute inset-0 bg-gradient-to-t from-[#070a12] via-[#070a12]/70 to-[#070a12]/40"></div>
    <div class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="text-xs font-bold uppercase tracking-[0.2em] text-amber-500 mb-3 block">Who We Are</span>
        <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight mb-4">About Manga Automobiles</h1>
        <p class="max-w-2xl mx-auto text-sm text-slate-300 text-justify sm:text-center">Curating Abuja's finest supercars, luxury SUVs, and executive sedans with transparent provenance, verified customs clearance, and white-glove concierge service.</p>
    </div>
</section>

<section class="py-20 bg-white dark:bg-slate-950">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
        <div class="space-y-5">
            <span class="text-xs font-bold uppercase tracking-widest text-amber-500">Driven by Excellence</span>
            <h2 class="text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">Nigeria's Trusted Luxury Car Dealership</h2>
            <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                Headquartered in the heart of Maitama, Abuja (<strong class="text-slate-900 dark:text-white"><?php echo htmlspecialchars(setting('company_address')); ?></strong>), <strong class="text-slate-900 dark:text-white">Manga Automobiles</strong> — led by <strong class="text-amber-500">Manga Muhammad</strong> — specializes in sourcing, inspecting, and delivering brand-new and pristine foreign-used automobiles across Nigeria.
            </p>
            <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                Whether you are acquiring a Mercedes-AMG G63, Range Rover Autobiography, Toyota Land Cruiser 300, Lexus LX 600, or Lamborghini Urus, every car in our showroom is backed by full VIN verification, authentic Nigerian Customs documentation, HD video walkarounds, and direct social showcase transparency.
            </p>
            <div class="flex flex-wrap gap-3 pt-2">
                <a href="cars.php" class="px-6 py-3 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold text-xs uppercase tracking-wider">Browse Showroom</a>
                <a href="<?php echo htmlspecialchars($social_fb); ?>" target="_blank" rel="noopener noreferrer" class="px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs uppercase tracking-wider flex items-center gap-2">
                    <i class="bi bi-facebook"></i> Manga Muhammad on Facebook
                </a>
            </div>
        </div>
        <div class="rounded-3xl overflow-hidden border border-slate-200 dark:border-slate-800 shadow-xl">
            <img src="uploads/cars/lamborghini-urus-2023.jpg" alt="Manga Automobiles Abuja Showroom" class="w-full h-[340px] sm:h-[400px] object-cover">
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
