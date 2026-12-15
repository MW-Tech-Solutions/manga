<?php
/**
 * Services & Car Swaps — Manga Automobiles
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
$page_title = "Services & Car Swaps — " . setting('company_name', 'Manga Automobiles');
require_once __DIR__ . '/includes/header.php';
$wa_num = preg_replace('/[^0-9]/', '', setting('whatsapp_number', '2348099999915'));
?>

<section class="py-16 sm:py-20 bg-[#070a12] text-white relative overflow-hidden">
    <div class="absolute inset-0 bg-[url('uploads/cars/cadillac-escalade-2023.jpg')] bg-cover bg-center opacity-25"></div>
    <div class="absolute inset-0 bg-gradient-to-t from-[#070a12] via-[#070a12]/70 to-[#070a12]/40"></div>
    <div class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="text-xs font-bold uppercase tracking-[0.2em] text-amber-500 mb-3 block">Bespoke Automotive Services</span>
        <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight mb-4">Sales, Swaps & Concierge Delivery</h1>
        <p class="max-w-2xl mx-auto text-sm text-slate-300 text-justify sm:text-center">Everything you need to buy, trade in, pre-order, or ship your next luxury vehicle anywhere in Nigeria.</p>
    </div>
</section>

<section class="py-20 bg-slate-50 dark:bg-slate-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        <div class="bg-white dark:bg-slate-900 p-8 rounded-3xl border border-slate-200/70 dark:border-slate-800 shadow-sm">
            <span class="h-12 w-12 rounded-2xl bg-amber-500/15 text-amber-500 flex items-center justify-center text-2xl mb-5"><i class="bi bi-car-front-fill"></i></span>
            <h3 class="text-lg font-extrabold text-slate-900 dark:text-white mb-2">Direct Showroom Sales</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">Inspect and drive home brand-new and foreign-used luxury SUVs, sedans, and supercars straight from our Maitama, Abuja showroom.</p>
        </div>
        <div class="bg-white dark:bg-slate-900 p-8 rounded-3xl border border-slate-200/70 dark:border-slate-800 shadow-sm">
            <span class="h-12 w-12 rounded-2xl bg-emerald-500/15 text-emerald-500 flex items-center justify-center text-2xl mb-5"><i class="bi bi-arrow-left-right"></i></span>
            <h3 class="text-lg font-extrabold text-slate-900 dark:text-white mb-2">Car Swaps & Trade-Ins</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">Upgrade your current ride effortlessly. Bring your clean vehicle for instant valuation and top up for any car in our inventory.</p>
        </div>
        <div class="bg-white dark:bg-slate-900 p-8 rounded-3xl border border-slate-200/70 dark:border-slate-800 shadow-sm">
            <span class="h-12 w-12 rounded-2xl bg-blue-500/15 text-blue-500 flex items-center justify-center text-2xl mb-5"><i class="bi bi-globe2"></i></span>
            <h3 class="text-lg font-extrabold text-slate-900 dark:text-white mb-2">Global Bespoke Sourcing</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">Want a specific trim, color, or bespoke edition? We source directly from Europe, Dubai, Canada, and the US with full port clearing.</p>
        </div>
        <div class="bg-white dark:bg-slate-900 p-8 rounded-3xl border border-slate-200/70 dark:border-slate-800 shadow-sm">
            <span class="h-12 w-12 rounded-2xl bg-amber-500/15 text-amber-500 flex items-center justify-center text-2xl mb-5"><i class="bi bi-truck"></i></span>
            <h3 class="text-lg font-extrabold text-slate-900 dark:text-white mb-2">Nationwide Flatbed Delivery</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">Insured door-to-door vehicle logistics from Abuja to Lagos, Kano, Kaduna, Port Harcourt, Enugu, and every state in Nigeria.</p>
        </div>
        <div class="bg-white dark:bg-slate-900 p-8 rounded-3xl border border-slate-200/70 dark:border-slate-800 shadow-sm">
            <span class="h-12 w-12 rounded-2xl bg-emerald-500/15 text-emerald-500 flex items-center justify-center text-2xl mb-5"><i class="bi bi-shield-check"></i></span>
            <h3 class="text-lg font-extrabold text-slate-900 dark:text-white mb-2">VIN & Customs Verification</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">Complete diagnostic scans, Carfax/chassis provenance verification, and genuine Nigerian Customs duty paperwork on every sale.</p>
        </div>
        <div class="bg-white dark:bg-slate-900 p-8 rounded-3xl border border-slate-200/70 dark:border-slate-800 shadow-sm">
            <span class="h-12 w-12 rounded-2xl bg-blue-500/15 text-blue-500 flex items-center justify-center text-2xl mb-5"><i class="bi bi-camera-video-fill"></i></span>
            <h3 class="text-lg font-extrabold text-slate-900 dark:text-white mb-2">Live Video Inspections</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">Buying from outside Abuja? Schedule a live WhatsApp or FaceTime walkaround covering engine bay, interior, and test drive.</p>
        </div>
    </div>

    <div class="max-w-3xl mx-auto px-4 text-center mt-14">
        <a href="https://wa.me/<?php echo htmlspecialchars($wa_num); ?>?text=<?php echo rawurlencode('Hello Manga Automobiles, I want to request a car swap / sourcing quote.'); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-8 py-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs uppercase tracking-wider shadow-lg">
            <i class="bi bi-whatsapp text-lg"></i> Request a Swap or Sourcing Quote on WhatsApp
        </a>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
