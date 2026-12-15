<?php
require_once __DIR__ . '/settings_helper.php';

function default_divisions() {
    return [
        [
            'slug' => 'agriculture',
            'name' => 'Agriculture Consulting',
            'tagline' => 'Pioneering precision agronomy, agribusiness valuation, and sustainable food supply advisory in West Africa.',
            'description' => 'Agribusiness & Agronomy consulting and commercial farm estate development.',
            'content' => "Our Agriculture division provides comprehensive consulting services across precision agronomy, commercial farm layouts, irrigation network planning, climate-smart cultivation, and agricultural credit feasibility audits.\n\nWe assist institutional investors, state agricultural boards, and commercial farm owners to optimize yield, protect soil fertility, and structure profitable agribusiness ventures.",
            'banner_image' => 'https://images.unsplash.com/photo-1500937386664-56d1dfef3854?auto=format&fit=crop&w=1200&q=80',
            'icon' => 'bi-tree-fill',
            'active' => true,
            'sort_order' => 0
        ],
        [
            'slug' => 'estate-management',
            'name' => 'Estate & Property Management',
            'tagline' => 'Comprehensive property valuation, asset management, and commercial real estate advisory.',
            'description' => 'Valuations, brokerage, facility management & asset protection.',
            'content' => "MANGA AUTOMOBILES Estate & Property Management division delivers certified property valuations, estate brokerage, facility management, and real estate investment portfolio audits.\n\nOur team supervises residential, commercial, and industrial property assets, ensuring maximum returns, tenant retention, and structural compliance.",
            'banner_image' => 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1200&q=80',
            'icon' => 'bi-building',
            'active' => true,
            'sort_order' => 1
        ],
        [
            'slug' => 'environmental',
            'name' => 'Environmental Consulting',
            'tagline' => 'Environmental Impact Assessment (EIA), eco-audits, and sustainable conservation strategies.',
            'description' => 'EIA audits, waste management & environmental conservation.',
            'content' => "Providing FMEnv and state-compliant Environmental Impact Assessments (EIA), post-impact ecological audits, waste management plans, and carbon offset advisory.\n\nWe protect corporate projects against environmental liabilities while championing ecological sustainability.",
            'banner_image' => 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=1200&q=80',
            'icon' => 'bi-flower1',
            'active' => true,
            'sort_order' => 2
        ],
        [
            'slug' => 'development',
            'name' => 'Development Consulting',
            'tagline' => 'Urban planning, infrastructure development, and master plan consulting.',
            'description' => 'Urban planning, master layout design & capacity consulting.',
            'content' => "Guiding sustainable urban infrastructure, municipal land-use master plans, zoning compliance, and regional development projects.\n\nOur consultants bridge regulatory frameworks and modern engineering to create vibrant, resilient urban spaces.",
            'banner_image' => 'https://images.unsplash.com/photo-1503387762-592deb58ef4e?auto=format&fit=crop&w=1200&q=80',
            'icon' => 'bi-bricks',
            'active' => true,
            'sort_order' => 3
        ]
    ];
}

function get_divisions($active_only = false) {
    $raw = setting('corporate_divisions', 'null');
    $items = json_decode($raw, true);
    if (!is_array($items) || empty($items)) {
        $items = default_divisions();
    } else {
        $defaults_by_slug = array_column(default_divisions(), null, 'slug');
        foreach ($items as &$item) {
            $slug = $item['slug'] ?? '';
            if (isset($defaults_by_slug[$slug])) {
                $item = array_merge($defaults_by_slug[$slug], $item);
            }
        }
    }
    if ($active_only) {
        $items = array_values(array_filter($items, function ($item) { return !empty($item['active']); }));
    }
    usort($items, function ($a, $b) { return ($a['sort_order'] <=> $b['sort_order']) ?: strcmp($a['name'], $b['name']); });
    return $items;
}

function division_url($division) {
    $existing = array_column(default_divisions(), 'slug');
    if (in_array($division['slug'], $existing, true)) {
        return 'divisions/' . $division['slug'] . '.php';
    }
    return 'divisions/view.php?slug=' . rawurlencode($division['slug']);
}
