<?php
/**
 * Manga Automobiles — Database Reset & Real Showroom Vehicle Seeder
 * Purges ALL non-car / land / farm / real-estate rows and seeds the 7 authentic Manga Automobiles vehicles.
 * Run via CLI: php database/seed_manga_automobiles.php
 */
require_once __DIR__ . '/../config/db.php';

echo "=== Manga Automobiles Clean Showroom Sync ===\n";

// 1. Ensure schema columns exist
$pdo->exec("
    ALTER TABLE properties
        MODIFY COLUMN type VARCHAR(50) NOT NULL DEFAULT 'sale',
        MODIFY COLUMN category VARCHAR(50) NOT NULL DEFAULT 'suv',
        MODIFY COLUMN video_url VARCHAR(500) NULL DEFAULT NULL
");

$existing = $pdo->query("DESCRIBE properties")->fetchAll(PDO::FETCH_COLUMN);
$addCols = [
    'make' => "VARCHAR(100) NULL AFTER title",
    'model' => "VARCHAR(100) NULL AFTER make",
    'model_year' => "INT NULL AFTER model",
    'mileage' => "INT DEFAULT 0 AFTER model_year",
    'transmission' => "VARCHAR(50) DEFAULT 'Automatic' AFTER mileage",
    'fuel_type' => "VARCHAR(50) DEFAULT 'Petrol' AFTER transmission",
    'engine_spec' => "VARCHAR(100) NULL AFTER fuel_type",
    'exterior_color' => "VARCHAR(60) NULL AFTER engine_spec",
    'interior_color' => "VARCHAR(60) NULL AFTER exterior_color",
    'car_condition' => "VARCHAR(50) DEFAULT 'Foreign Used' AFTER interior_color",
    'vin_number' => "VARCHAR(100) NULL AFTER car_condition",
    'customs_cleared' => "TINYINT(1) DEFAULT 1 AFTER vin_number",
    'facebook_url' => "VARCHAR(500) NULL AFTER video_url",
    'instagram_url' => "VARCHAR(500) NULL AFTER facebook_url",
    'tiktok_url' => "VARCHAR(500) NULL AFTER instagram_url",
    'youtube_url' => "VARCHAR(500) NULL AFTER tiktok_url",
    'whatsapp_url' => "VARCHAR(500) NULL AFTER youtube_url"
];
foreach ($addCols as $col => $def) {
    if (!in_array($col, $existing, true)) {
        $pdo->exec("ALTER TABLE properties ADD COLUMN {$col} {$def}");
    }
}

// 2. Purge ALL old real-estate / land / farm / stock-Unsplash rows so ONLY real Manga Automobiles cars exist
$pdo->exec("DELETE FROM properties");
$pdo->exec("ALTER TABLE properties AUTO_INCREMENT = 1");

// Also purge old MANGA AUTOMOBILES non-car news/projects/careers if present
try { $pdo->exec("DELETE FROM projects"); } catch (Exception $e) {}
try { $pdo->exec("DELETE FROM news"); } catch (Exception $e) {}

// 3. Seed the 7 REAL Manga Automobiles Showroom Vehicles (using verified local images in uploads/cars/)
$fb_profile = 'https://web.facebook.com/search/top?q=manga%20muhammad';

$cars = [
    [
        'title' => '2023 Lamborghini Urus',
        'make' => 'Lamborghini',
        'model' => 'Urus',
        'model_year' => 2023,
        'mileage' => 3800,
        'transmission' => '8-Speed Automatic',
        'fuel_type' => 'Petrol',
        'engine_spec' => '4.0L Twin-Turbo V8 (657 HP)',
        'exterior_color' => 'Giallo Auge Yellow',
        'interior_color' => 'Nero Ade Alcantara & Leather',
        'car_condition' => 'Foreign Used',
        'vin_number' => 'ZPBUA1ZL4PLA24019',
        'customs_cleared' => 1,
        'description' => "Flagship 2023 Lamborghini Urus finished in iconic Giallo Auge Yellow, physically parked at our Manga Automobiles Maitama showroom in Abuja. Features full gloss-black styling accents, carbon-ceramic braking system, Bang & Olufsen Advanced 3D Audio, adaptive air suspension with ANIMA drive modes, and verified Nigerian Customs clearance. Available for immediate showroom inspection or nationwide flatbed delivery.",
        'price' => 560000000.00,
        'location' => 'No. 34 Shehu Shagari Way, Maitama, Abuja',
        'latitude' => 9.0765,
        'longitude' => 7.4986,
        'type' => 'sale',
        'category' => 'supercar',
        'image_url' => 'uploads/cars/lamborghini-urus-2023.jpg',
        'gallery_urls' => 'uploads/cars/lamborghini-urus-2023.jpg,uploads/cars/dodge-challenger-srt-392-2022.jpg,uploads/cars/cadillac-escalade-2023.jpg',
        'video_url' => 'assets/videos/hero_background.mp4',
        'facebook_url' => $fb_profile,
        'instagram_url' => 'https://www.instagram.com/',
        'tiktok_url' => 'https://www.tiktok.com/',
        'youtube_url' => '',
        'agent_name' => 'Manga Muhammad'
    ],
    [
        'title' => '2025 Zeekr 9X Luxury Flagship SUV',
        'make' => 'Zeekr',
        'model' => '9X Flagship',
        'model_year' => 2025,
        'mileage' => 450,
        'transmission' => 'Automatic AWD',
        'fuel_type' => 'Plug-In Hybrid / EV',
        'engine_spec' => 'Dual-Motor AWD Performance Hybrid',
        'exterior_color' => 'Obsidian Black & Chrome',
        'interior_color' => 'Executive Nappa Lounge Leather',
        'car_condition' => 'Brand New',
        'vin_number' => 'L6T79X2E5SN018422',
        'customs_cleared' => 1,
        'description' => "Ultra-luxury 2025 Zeekr 9X Flagship SUV freshly arrived at Manga Automobiles Abuja. Command presence with a sculpted chrome waterfall grille, roof-mounted LiDAR autonomous driving suite, multi-spoke turbine alloys, zero-gravity executive captain chairs, and whisper-quiet hybrid-electric refinement. Full customs papers in hand.",
        'price' => 285000000.00,
        'location' => 'No. 34 Shehu Shagari Way, Maitama, Abuja',
        'latitude' => 9.0765,
        'longitude' => 7.4986,
        'type' => 'sale',
        'category' => 'suv',
        'image_url' => 'uploads/cars/zeekr-9x-2025.jpg',
        'gallery_urls' => 'uploads/cars/zeekr-9x-2025.jpg,uploads/cars/cadillac-escalade-2023.jpg',
        'video_url' => 'assets/videos/hero_background.mp4',
        'facebook_url' => $fb_profile,
        'instagram_url' => 'https://www.instagram.com/',
        'tiktok_url' => 'https://www.tiktok.com/',
        'youtube_url' => '',
        'agent_name' => 'Manga Muhammad'
    ],
    [
        'title' => '2023 Cadillac Escalade Sport Platinum',
        'make' => 'Cadillac',
        'model' => 'Escalade Sport Platinum',
        'model_year' => 2023,
        'mileage' => 8200,
        'transmission' => '10-Speed Automatic',
        'fuel_type' => 'Petrol',
        'engine_spec' => '6.2L V8 (420 HP)',
        'exterior_color' => 'Black Raven',
        'interior_color' => 'Jet Black Semi-Aniline Leather',
        'car_condition' => 'Foreign Used',
        'vin_number' => '1GYS4GKL6PR204918',
        'customs_cleared' => 1,
        'description' => "Commanding 2023 Cadillac Escalade Sport Platinum in Black Raven, available at our Abuja showroom near Transcorp Hilton. Features the 38-inch curved OLED cockpit display, AKG Studio Reference 36-speaker audio, Magnetic Ride Control, panoramic sunroof, power-retractable assist steps, and full duty clearance. Trade-in and car swap welcome.",
        'price' => 215000000.00,
        'location' => 'By Transcorp Hilton, Maitama, Abuja',
        'latitude' => 9.0765,
        'longitude' => 7.4986,
        'type' => 'swap',
        'category' => 'suv',
        'image_url' => 'uploads/cars/cadillac-escalade-2023.jpg',
        'gallery_urls' => 'uploads/cars/cadillac-escalade-2023.jpg,uploads/cars/zeekr-9x-2025.jpg',
        'video_url' => 'assets/videos/hero_background.mp4',
        'facebook_url' => $fb_profile,
        'instagram_url' => 'https://www.instagram.com/',
        'tiktok_url' => '',
        'youtube_url' => '',
        'agent_name' => 'Manga Muhammad'
    ],
    [
        'title' => '2022 Dodge Challenger SRT 392 Widebody Shaker',
        'make' => 'Dodge',
        'model' => 'Challenger SRT 392 Widebody',
        'model_year' => 2022,
        'mileage' => 11400,
        'transmission' => '8-Speed TorqueFlite Automatic',
        'fuel_type' => 'Petrol',
        'engine_spec' => '6.4L HEMI V8 (485 HP)',
        'exterior_color' => 'Smoke Show Grey / Satin Hood',
        'interior_color' => 'Black Alcantara SRT Performance',
        'car_condition' => 'Foreign Used',
        'vin_number' => '2C3CDZFJ2NH183920',
        'customs_cleared' => 1,
        'description' => "Head-turning 2022 Dodge Challenger SRT 392 Widebody Shaker finished in Smoke Show Grey with satin black hood, signature yellow center stripe, functional Shaker hood scoop, custom red halo LED headlights, Brembo 6-piston brakes, and widebody forged wheels. Pure V8 muscle verified by Manga Automobiles.",
        'price' => 98000000.00,
        'location' => 'No. 34 Shehu Shagari Way, Maitama, Abuja',
        'latitude' => 9.0765,
        'longitude' => 7.4986,
        'type' => 'swap',
        'category' => 'coupe',
        'image_url' => 'uploads/cars/dodge-challenger-srt-392-2022.jpg',
        'gallery_urls' => 'uploads/cars/dodge-challenger-srt-392-2022.jpg,uploads/cars/lamborghini-urus-2023.jpg',
        'video_url' => 'assets/videos/hero_background.mp4',
        'facebook_url' => $fb_profile,
        'instagram_url' => 'https://www.instagram.com/',
        'tiktok_url' => 'https://www.tiktok.com/',
        'youtube_url' => '',
        'agent_name' => 'Manga Muhammad'
    ],
    [
        'title' => '2022 Toyota Camry XSE Sport',
        'make' => 'Toyota',
        'model' => 'Camry XSE',
        'model_year' => 2022,
        'mileage' => 19500,
        'transmission' => '8-Speed Automatic',
        'fuel_type' => 'Petrol',
        'engine_spec' => '2.5L 4-Cylinder Dynamic Force',
        'exterior_color' => 'Predawn Gray Mica',
        'interior_color' => 'Cockpit Leather Sport Trim',
        'car_condition' => 'Foreign Used',
        'vin_number' => '4T1K61AK8NU648210',
        'customs_cleared' => 1,
        'description' => "Sharp foreign-used 2022 Toyota Camry XSE in Predawn Gray Mica with gloss-black 19-inch alloy wheels, aggressive honeycomb sport grille, full LED headlamps, panoramic glass roof, Apple CarPlay / Android Auto, and blind-spot monitoring. Accident-free and duty fully paid.",
        'price' => 42500000.00,
        'location' => 'By Transcorp Hilton, Maitama, Abuja',
        'latitude' => 9.0765,
        'longitude' => 7.4986,
        'type' => 'sale',
        'category' => 'sedan',
        'image_url' => 'uploads/cars/toyota-camry-xse-2022.jpg',
        'gallery_urls' => 'uploads/cars/toyota-camry-xse-2022.jpg,uploads/cars/honda-accord-sport-2020.jpg',
        'video_url' => '',
        'facebook_url' => $fb_profile,
        'instagram_url' => 'https://www.instagram.com/',
        'tiktok_url' => '',
        'youtube_url' => '',
        'agent_name' => 'Manga Muhammad'
    ],
    [
        'title' => '2020 Honda Accord Sport Edition',
        'make' => 'Honda',
        'model' => 'Accord Sport',
        'model_year' => 2020,
        'mileage' => 28400,
        'transmission' => 'Automatic CVT with Paddle Shifters',
        'fuel_type' => 'Petrol',
        'engine_spec' => '1.5L VTEC Turbocharged',
        'exterior_color' => 'Platinum White Pearl',
        'interior_color' => 'Black Sport Leather & Cloth',
        'car_condition' => 'Foreign Used',
        'vin_number' => '1HGCV1F30LA092841',
        'customs_cleared' => 1,
        'description' => "Pristine 2020 Honda Accord Sport finished in Platinum White Pearl with upgraded matte black concave performance wheels, full LED headlights, sunroof, lane-keep assist, adaptive cruise control, and clean foreign-used history. Ready for immediate delivery from Abuja.",
        'price' => 31500000.00,
        'location' => 'By Transcorp Hilton, Maitama, Abuja',
        'latitude' => 9.0765,
        'longitude' => 7.4986,
        'type' => 'swap',
        'category' => 'sedan',
        'image_url' => 'uploads/cars/honda-accord-sport-2020.jpg',
        'gallery_urls' => 'uploads/cars/honda-accord-sport-2020.jpg,uploads/cars/toyota-camry-xse-2022.jpg',
        'video_url' => '',
        'facebook_url' => $fb_profile,
        'instagram_url' => 'https://www.instagram.com/',
        'tiktok_url' => '',
        'youtube_url' => '',
        'agent_name' => 'Manga Muhammad'
    ],
    [
        'title' => '2017 Honda Accord Sport Special Edition',
        'make' => 'Honda',
        'model' => 'Accord Sport',
        'model_year' => 2017,
        'mileage' => 46200,
        'transmission' => 'Automatic',
        'fuel_type' => 'Petrol',
        'engine_spec' => '2.4L i-VTEC 4-Cylinder',
        'exterior_color' => 'Crystal Black Pearl',
        'interior_color' => 'Black Leather Interior',
        'car_condition' => 'Foreign Used',
        'vin_number' => '1HGCR2F59HA148209',
        'customs_cleared' => 1,
        'description' => "Freshly cleared foreign-used (Tokunbo) 2017 Honda Accord Sport in Crystal Black Pearl with factory two-tone alloy wheels, LED daytime running lights, reverse camera, Bluetooth audio, and super-clean engine & gear performance. Full Lagos-to-Abuja customs clearance verified.",
        'price' => 19500000.00,
        'location' => 'By Transcorp Hilton, Maitama, Abuja',
        'latitude' => 9.0765,
        'longitude' => 7.4986,
        'type' => 'sale',
        'category' => 'sedan',
        'image_url' => 'uploads/cars/honda-accord-sport-2017.jpg',
        'gallery_urls' => 'uploads/cars/honda-accord-sport-2017.jpg,uploads/cars/honda-accord-sport-2020.jpg',
        'video_url' => '',
        'facebook_url' => $fb_profile,
        'instagram_url' => 'https://www.instagram.com/',
        'tiktok_url' => '',
        'youtube_url' => '',
        'agent_name' => 'Manga Muhammad'
    ]
];

$ins = $pdo->prepare("
    INSERT INTO properties
    (title, make, model, model_year, mileage, transmission, fuel_type, engine_spec, exterior_color, interior_color, car_condition, vin_number, customs_cleared, description, price, location, latitude, longitude, type, category, status, listing_status, image_url, gallery_urls, video_url, facebook_url, instagram_url, tiktok_url, youtube_url, agent_name)
    VALUES
    (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', 'active', ?, ?, ?, ?, ?, ?, ?, ?)
");

foreach ($cars as $c) {
    $ins->execute([
        $c['title'], $c['make'], $c['model'], $c['model_year'], $c['mileage'],
        $c['transmission'], $c['fuel_type'], $c['engine_spec'], $c['exterior_color'], $c['interior_color'],
        $c['car_condition'], $c['vin_number'], $c['customs_cleared'], $c['description'], $c['price'],
        $c['location'], $c['latitude'], $c['longitude'], $c['type'], $c['category'],
        $c['image_url'], $c['gallery_urls'], $c['video_url'], $c['facebook_url'], $c['instagram_url'],
        $c['tiktok_url'], $c['youtube_url'], $c['agent_name']
    ]);
}
echo "[+] Purged all legacy real-estate/land/farm rows and seeded " . count($cars) . " authentic Manga Automobiles vehicles.\n";

// 4. Update global settings to use local logo & reliable local video
$settings = [
    ['company_name', 'Manga Automobiles', 'text', 'general'],
    ['company_short_name', 'Manga Autos', 'text', 'general'],
    ['company_tagline', "Abuja's Premier Luxury, Performance & Executive Car Dealership", 'text', 'general'],
    ['company_logo', 'assets/images/logo.png', 'image', 'branding'],
    ['company_logo_dark', 'assets/images/logo.png', 'image', 'branding'],
    ['company_email', 'sales@mangaautos.com', 'text', 'general'],
    ['company_phone', '+234 809 999 9915', 'text', 'general'],
    ['company_address', 'No. 34 Shehu Shagari Way, By Transcorp Hilton, Maitama, Abuja, Nigeria', 'text', 'general'],
    ['website_url', 'http://localhost/MangaAutos', 'text', 'general'],
    ['hero_video_url', 'assets/videos/hero_background.mp4', 'text', 'branding'],
    ['hero_facebook_video_url', $fb_profile, 'text', 'branding'],
    ['social_facebook', $fb_profile, 'text', 'general'],
    ['whatsapp_number', '2348099999915', 'text', 'general']
];
$stmt = $pdo->prepare("
    INSERT INTO system_settings (setting_key, setting_value, setting_type, setting_group, is_public, updated_by)
    VALUES (?, ?, ?, ?, 1, 'Migration')
    ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = 'Migration'
");
foreach ($settings as $s) {
    $stmt->execute($s);
}
echo "[+] Global branding & hero video settings synced.\n";
