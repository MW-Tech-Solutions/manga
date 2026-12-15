<?php
/**
 * Global Utility and Security Helper Functions
 * MANGA AUTOMOBILES Enterprise Edition
 */
require_once __DIR__ . '/settings_helper.php';

// Start session securely if not already started
function start_secure_session() {
    if (ob_get_level() == 0) {
        ob_start();
    }
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_samesite', 'Lax');
        
        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
            ini_set('session.cookie_secure', 1);
        }
        
        session_start();
        
        if (!isset($_SESSION['created_time'])) {
            $_SESSION['created_time'] = time();
        } elseif (time() - $_SESSION['created_time'] > 1800) { // every 30 mins
            session_regenerate_id(true);
            $_SESSION['created_time'] = time();
        }
    }
}

// Clean and sanitize string inputs for HTML context
function sanitize_input($data) {
    if ($data === null) return '';
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Generate CSRF Token for Forms
function generate_csrf_token() {
    start_secure_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF Token
function verify_csrf_token($token) {
    start_secure_session();
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// Format Currency to Naira (NGN) or USD
function format_currency($amount, $currency = '₦') {
    return $currency . number_format(floatval($amount), 2);
}

// Highlight navbar links dynamically
function is_active_page($page_name) {
    $current_page = basename($_SERVER['PHP_SELF']);
    return ($current_page === $page_name) ? 'text-amber-500 font-semibold' : 'text-slate-600 dark:text-slate-300 hover:text-amber-500 dark:hover:text-amber-400 transition-colors';
}

// Limit words for summaries
function limit_words($text, $limit = 20) {
    $words = explode(' ', trim($text ?? ''));
    if (count($words) > $limit) {
        return implode(' ', array_slice($words, 0, $limit)) . '...';
    }
    return $text;
}

// Auto-detect application base path (returns '' on root domain like mangaautos.kisprojectslab.com, or '/MangaAutos' on XAMPP subfolder)
function app_base_path() {
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $doc_root = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $app_root = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');
    if ($doc_root !== '' && $app_root !== '' && stripos($app_root, $doc_root) === 0) {
        $rel = trim(substr($app_root, strlen($doc_root)), '/');
        $base = ($rel === '') ? '' : '/' . $rel;
        return $base;
    }
    $app_url = env('APP_URL', '');
    $parsed_path = $app_url ? parse_url($app_url, PHP_URL_PATH) : '';
    $base = rtrim($parsed_path ?: '', '/');
    return $base;
}

function app_url($path = '') {
    $clean = ltrim((string)$path, '/');
    $base = app_base_path();
    return ($base === '' ? '' : $base) . '/' . $clean;
}

// Safe Redirect Helper (auto-adapts /MangaAutos/... paths for root domain deployments)
function redirect($url) {
    if (strpos($url, '/MangaAutos/') === 0) {
        $url = app_url(substr($url, strlen('/MangaAutos/')));
    }
    if (!headers_sent()) {
        header("Location: " . $url);
        exit;
    } else {
        echo "<script>window.location.href='" . addslashes($url) . "';</script>";
        echo "<noscript><meta http-equiv='refresh' content='0;url=" . htmlspecialchars($url) . "'></noscript>";
        exit;
    }
}

// Set alert messages in session
function set_flash_message($type, $message) {
    start_secure_session();
    $_SESSION['flash_message'] = [
        'type' => $type, // 'success', 'danger', 'info', 'warning'
        'message' => $message
    ];
}

// Display alert messages
function display_flash_message() {
    start_secure_session();
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        
        $bg_color = 'bg-blue-100 dark:bg-blue-950/20 border-blue-400 text-blue-700 dark:text-blue-300';
        $icon = 'info-circle';
        if ($flash['type'] === 'success') {
            $icon = 'check-circle';
            $bg_color = 'bg-emerald-50 dark:bg-emerald-950/20 border-emerald-500 text-emerald-800 dark:text-emerald-300';
        } elseif ($flash['type'] === 'danger' || $flash['type'] === 'error') {
            $icon = 'x-circle';
            $bg_color = 'bg-rose-50 dark:bg-rose-950/20 border-rose-500 text-rose-800 dark:text-rose-300';
        } elseif ($flash['type'] === 'warning') {
            $icon = 'exclamation-triangle';
            $bg_color = 'bg-amber-50 dark:bg-amber-950/20 border-amber-500 text-amber-800 dark:text-amber-300';
        }
        
        return '
        <div class="border-l-4 p-4 mb-6 rounded-r-md ' . $bg_color . '" role="alert">
            <p class="text-sm font-medium"><i class="bi bi-' . $icon . ' ui-icon" aria-hidden="true"></i>' . htmlspecialchars($flash['message']) . '</p>
        </div>';
    }
    return '';
}

/**
 * Secure Public Image Upload Processing (F10 Resolution)
 * Validates MIME type, file signatures, disallows SVG, re-encodes raster images, and generates random unguessable filenames.
 */
function handle_image_upload($file_input_name, $fallback_url = '') {
    if (isset($_FILES[$file_input_name]) && $_FILES[$file_input_name]['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES[$file_input_name]['tmp_name'];
        $file_name = $_FILES[$file_input_name]['name'];
        $file_size = $_FILES[$file_input_name]['size'];
        
        // Size check (Max 5MB)
        if ($file_size > 5 * 1024 * 1024) {
            return $fallback_url;
        }

        // Strict extension check (SVG explicitly prohibited for XSS prevention)
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($file_ext, $allowed_exts)) {
            return $fallback_url;
        }

        // Validate actual MIME type using finfo
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file_tmp);
        finfo_close($finfo);

        $allowed_mimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!array_key_exists($mime_type, $allowed_mimes)) {
            return $fallback_url;
        }

        $target_dir = __DIR__ . '/../uploads/';
        if (!file_exists($target_dir)) {
            @mkdir($target_dir, 0755, true);
        }

        $new_filename = 'img_' . bin2hex(random_bytes(16)) . '.' . $allowed_mimes[$mime_type];
        $target_filepath = $target_dir . $new_filename;

        // Re-encode image to strip potential embedded malicious payload
        $img = null;
        if ($mime_type === 'image/jpeg') {
            $img = @imagecreatefromjpeg($file_tmp);
        } elseif ($mime_type === 'image/png') {
            $img = @imagecreatefrompng($file_tmp);
        } elseif ($mime_type === 'image/webp') {
            $img = @imagecreatefromwebp($file_tmp);
        }

        if ($img) {
            if ($mime_type === 'image/jpeg') {
                imagejpeg($img, $target_filepath, 85);
            } elseif ($mime_type === 'image/png') {
                imagepng($img, $target_filepath, 8);
            } elseif ($mime_type === 'image/webp') {
                imagewebp($img, $target_filepath, 85);
            }
            imagedestroy($img);
            return 'uploads/' . $new_filename;
        } else {
            if (move_uploaded_file($file_tmp, $target_filepath)) {
                return 'uploads/' . $new_filename;
            }
        }
    }
    return $fallback_url;
}

/**
 * Secure Private Document Upload Processing (CVs, Resumes, Private Contracts)
 * Stores files outside public web root in storage/uploads/private/
 */
function handle_document_upload($file_input_name) {
    if (isset($_FILES[$file_input_name]) && $_FILES[$file_input_name]['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES[$file_input_name]['tmp_name'];
        $file_name = $_FILES[$file_input_name]['name'];
        $file_size = $_FILES[$file_input_name]['size'];

        if ($file_size > 10 * 1024 * 1024) {
            return null;
        }

        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_exts = ['pdf', 'doc', 'docx'];
        if (!in_array($file_ext, $allowed_exts)) {
            return null;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file_tmp);
        finfo_close($finfo);

        $allowed_mimes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];

        if (!in_array($mime_type, $allowed_mimes)) {
            return null;
        }

        $private_dir = __DIR__ . '/../storage/uploads/private/';
        if (!file_exists($private_dir)) {
            @mkdir($private_dir, 0750, true);
        }

        $new_filename = 'doc_' . bin2hex(random_bytes(20)) . '.' . $file_ext;
        $target_filepath = $private_dir . $new_filename;

        if (move_uploaded_file($file_tmp, $target_filepath)) {
            return $new_filename;
        }
    }
    return null;
}

/**
 * Universal Image / Media URL Resolver
 * Guarantees correct relative/absolute URL resolution across web root and admin pages.
 */
function resolve_image_url($url, $fallback = 'assets/images/logo.png') {
    $url = trim($url ?? '');
    if (empty($url)) {
        $url = $fallback;
    }

    // Return untouched if already absolute URL or Data URI
    if (strpos($url, 'http://') === 0 || strpos($url, 'https://') === 0 || strpos($url, 'data:') === 0) {
        return $url;
    }

    // Clean leading slashes
    $clean_path = ltrim($url, '/');

    // Auto-detect base path ('' on root domain, '/MangaAutos' on XAMPP subfolder)
    $base_path = app_base_path();

    return ($base_path === '' ? '' : $base_path) . '/' . $clean_path;
}

/**
 * Sanitize and validate an external http(s) URL (returns empty string if invalid).
 */
function sanitize_url($url) {
    $url = trim((string)($url ?? ''));
    if ($url === '') {
        return '';
    }
    if (!preg_match('#^https?://#i', $url)) {
        $url = 'https://' . $url;
    }
    $valid = filter_var($url, FILTER_VALIDATE_URL);
    return $valid ? $valid : '';
}

/**
 * Secure Multiple Image Upload Handler for Car Photo Galleries.
 * Accepts <input type="file" name="gallery_files[]" multiple>.
 */
function handle_multiple_image_uploads($file_input_name) {
    $uploaded = [];
    if (!isset($_FILES[$file_input_name]) || !is_array($_FILES[$file_input_name]['name'])) {
        return $uploaded;
    }

    $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
    $allowed_mimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    $target_dir = __DIR__ . '/../uploads/';
    if (!file_exists($target_dir)) {
        @mkdir($target_dir, 0755, true);
    }

    $count = count($_FILES[$file_input_name]['name']);
    for ($i = 0; $i < $count; $i++) {
        if (($_FILES[$file_input_name]['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            continue;
        }
        $file_tmp = $_FILES[$file_input_name]['tmp_name'][$i];
        $file_name = $_FILES[$file_input_name]['name'][$i];
        $file_size = $_FILES[$file_input_name]['size'][$i];

        if ($file_size > 8 * 1024 * 1024) {
            continue;
        }

        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        if (!in_array($file_ext, $allowed_exts, true)) {
            continue;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file_tmp);
        finfo_close($finfo);

        if (!array_key_exists($mime_type, $allowed_mimes)) {
            continue;
        }

        $new_filename = 'car_' . bin2hex(random_bytes(16)) . '.' . $allowed_mimes[$mime_type];
        $target_filepath = $target_dir . $new_filename;

        $img = null;
        if ($mime_type === 'image/jpeg') {
            $img = @imagecreatefromjpeg($file_tmp);
        } elseif ($mime_type === 'image/png') {
            $img = @imagecreatefrompng($file_tmp);
        } elseif ($mime_type === 'image/webp') {
            $img = @imagecreatefromwebp($file_tmp);
        }

        if ($img) {
            if ($mime_type === 'image/jpeg') {
                imagejpeg($img, $target_filepath, 86);
            } elseif ($mime_type === 'image/png') {
                imagepng($img, $target_filepath, 8);
            } elseif ($mime_type === 'image/webp') {
                imagewebp($img, $target_filepath, 86);
            }
            imagedestroy($img);
            $uploaded[] = 'uploads/' . $new_filename;
        } elseif (move_uploaded_file($file_tmp, $target_filepath)) {
            $uploaded[] = 'uploads/' . $new_filename;
        }
    }

    return $uploaded;
}

/**
 * Secure Video Upload Handler for Car Walkarounds & Hero Videos.
 * Supports MP4, WebM, MOV up to 60MB.
 */
function handle_video_upload($file_input_name, $fallback_url = '') {
    if (!isset($_FILES[$file_input_name]) || $_FILES[$file_input_name]['error'] !== UPLOAD_ERR_OK) {
        return $fallback_url;
    }

    $file_tmp = $_FILES[$file_input_name]['tmp_name'];
    $file_name = $_FILES[$file_input_name]['name'];
    $file_size = $_FILES[$file_input_name]['size'];

    if ($file_size > 60 * 1024 * 1024) {
        return $fallback_url;
    }

    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $allowed_exts = ['mp4', 'webm', 'mov', 'm4v'];
    if (!in_array($file_ext, $allowed_exts, true)) {
        return $fallback_url;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file_tmp);
    finfo_close($finfo);

    $allowed_mimes = [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/quicktime' => 'mov',
        'video/x-m4v' => 'm4v',
        'application/octet-stream' => $file_ext
    ];

    if (!array_key_exists($mime_type, $allowed_mimes)) {
        return $fallback_url;
    }

    $target_dir = __DIR__ . '/../uploads/videos/';
    if (!file_exists($target_dir)) {
        @mkdir($target_dir, 0755, true);
    }

    $new_filename = 'vid_' . bin2hex(random_bytes(16)) . '.' . $allowed_mimes[$mime_type];
    $target_filepath = $target_dir . $new_filename;

    if (move_uploaded_file($file_tmp, $target_filepath)) {
        return 'uploads/videos/' . $new_filename;
    }

    return $fallback_url;
}

/**
 * Determine if a video URL is a direct HTML5 playable video file.
 */
function is_direct_video_url($url) {
    $url = trim((string)$url);
    if ($url === '') return false;
    $path = parse_url($url, PHP_URL_PATH) ?: $url;
    return (bool) preg_match('/\.(mp4|webm|mov|m4v|ogg)$/i', $path);
}

/**
 * Render an adaptive video player for local uploads, direct MP4s, YouTube, Facebook Reels/Videos, TikTok, or Instagram.
 */
function render_car_video_player($video_url, $poster_url = '', $title = 'Vehicle Showcase Video') {
    $video_url = trim((string)$video_url);
    if ($video_url === '') return '';

    $safe_title = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $safe_poster = htmlspecialchars(resolve_image_url($poster_url ?: 'assets/images/logo.png'), ENT_QUOTES, 'UTF-8');

    // 1. Direct MP4/WebM/MOV or local upload
    if (is_direct_video_url($video_url) || strpos($video_url, 'uploads/videos/') === 0) {
        $src = htmlspecialchars(resolve_image_url($video_url), ENT_QUOTES, 'UTF-8');
        return '<div class="rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-800 shadow-md bg-slate-950 aspect-video">'
            . '<video controls playsinline preload="metadata" poster="' . $safe_poster . '" class="w-full h-full object-cover">'
            . '<source src="' . $src . '" type="video/mp4">'
            . 'Your browser does not support HTML5 video.'
            . '</video></div>';
    }

    // 2. YouTube Embed
    if (preg_match('#(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([a-zA-Z0-9_-]{11})#i', $video_url, $m)) {
        $yt_id = htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8');
        return '<div class="rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-800 shadow-md bg-slate-950 aspect-video">'
            . '<iframe class="w-full h-full" src="https://www.youtube.com/embed/' . $yt_id . '" title="' . $safe_title . '" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>'
            . '</div>';
    }

    // 3. Facebook Direct Video / Reel / Watch Embed
    if (preg_match('#(?:facebook\.com/.*/(?:videos|reel)/|facebook\.com/watch|fb\.watch/)#i', $video_url)) {
        $encoded = urlencode($video_url);
        $safe_url = htmlspecialchars($video_url, ENT_QUOTES, 'UTF-8');
        return '<div class="space-y-3">'
            . '<div class="rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-800 shadow-md bg-slate-950 aspect-video">'
            . '<iframe class="w-full h-full" src="https://www.facebook.com/plugins/video.php?href=' . $encoded . '&show_text=false&t=0" title="' . $safe_title . '" style="border:none;overflow:hidden" scrolling="no" frameborder="0" allowfullscreen="true" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"></iframe>'
            . '</div>'
            . '<a href="' . $safe_url . '" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline">'
            . '<i class="bi bi-facebook"></i> Open Video Directly on Facebook <i class="bi bi-box-arrow-up-right text-[10px]"></i></a>'
            . '</div>';
    }

    // 4. External Social Video Card (Facebook search/page, Instagram, TikTok, etc.)
    $platform = 'External Video';
    $icon = 'bi-play-circle-fill';
    $btn_class = 'bg-amber-500 hover:bg-amber-600 text-slate-950';
    if (stripos($video_url, 'facebook.com') !== false || stripos($video_url, 'fb.watch') !== false) {
        $platform = 'Facebook';
        $icon = 'bi-facebook';
        $btn_class = 'bg-blue-600 hover:bg-blue-700 text-white';
    } elseif (stripos($video_url, 'instagram.com') !== false) {
        $platform = 'Instagram';
        $icon = 'bi-instagram';
        $btn_class = 'bg-pink-600 hover:bg-pink-700 text-white';
    } elseif (stripos($video_url, 'tiktok.com') !== false) {
        $platform = 'TikTok';
        $icon = 'bi-tiktok';
        $btn_class = 'bg-slate-900 hover:bg-black text-white border border-slate-700';
    }
    $safe_url = htmlspecialchars($video_url, ENT_QUOTES, 'UTF-8');
    return '<div class="relative rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-800 shadow-md bg-slate-950 aspect-video group">'
        . '<img src="' . $safe_poster . '" alt="' . $safe_title . '" class="w-full h-full object-cover opacity-50 group-hover:scale-105 transition-transform duration-500">'
        . '<div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/40 to-transparent flex flex-col items-center justify-center p-6 text-center">'
        . '<span class="h-16 w-16 rounded-full bg-amber-500/90 text-slate-950 flex items-center justify-center text-2xl shadow-xl mb-4"><i class="bi bi-play-fill"></i></span>'
        . '<p class="text-white font-bold text-sm sm:text-base mb-3">' . $safe_title . '</p>'
        . '<a href="' . $safe_url . '" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider shadow-lg transition-all ' . $btn_class . '">'
        . '<i class="bi ' . $icon . '"></i> Watch Video on ' . $platform . ' <i class="bi bi-box-arrow-up-right text-[10px]"></i></a>'
        . '</div></div>';
}

/**
 * Build a pre-filled WhatsApp inquiry link for a specific vehicle.
 */
function get_car_whatsapp_url($car) {
    if (!empty($car['whatsapp_url'])) {
        return $car['whatsapp_url'];
    }
    $wa_num = preg_replace('/[^0-9]/', '', setting('whatsapp_number', '2348099999915'));
    $title = $car['title'] ?? 'Vehicle Listing';
    $price = isset($car['price']) ? format_currency($car['price']) : '';
    $msg = "Hello Manga Automobiles, I am interested in the {$title}" . ($price ? " listed at {$price}" : "") . ". Is it still available for inspection?";
    return 'https://wa.me/' . $wa_num . '?text=' . rawurlencode($msg);
}


