<?php
/**
 * MeetingGenius Subscription Tiers
 *
 * Defines all subscription tiers with their Odoo product IDs, pricing,
 * and feature sets. Update the product IDs and prices to match your
 * Odoo instance once confirmed by the client.
 *
 * To update prices: either edit the defaults here OR override them in
 * WordPress Admin → Settings → ASC Plugin Settings → Tiers
 */

if (!defined('ABSPATH')) exit;

/**
 * Returns all tier definitions.
 * Prices are pulled from WP options first (admin override),
 * then fall back to the defaults defined here.
 */
function asc_get_tiers() {
    $overrides = get_option('asc_tier_config', []);

    $tiers = [
        'starter' => [
            'key'               => 'starter',
            'name'              => 'Starter',
            'description'       => 'Perfect for individual property managers',
            'buildings_label'   => '1 Building',
            'buildings_min'     => 1,
            'buildings_max'     => 1,
            // Odoo product details — update these once client confirms
            'product_id'        => !empty($overrides['starter_product_id'])   ? (int)$overrides['starter_product_id']   : 2648,
            'product_code'      => !empty($overrides['starter_product_code'])  ? $overrides['starter_product_code']      : 'MG-STARTER',
            // Pricing — update once client confirms
            'price_monthly'     => !empty($overrides['starter_monthly'])       ? (float)$overrides['starter_monthly']    : 79.00,
            'price_annual'      => !empty($overrides['starter_annual'])        ? (float)$overrides['starter_annual']     : 790.00,
            // Recurrence code IDs in Odoo
            'recurrence_monthly_id' => !empty($overrides['starter_rec_monthly']) ? (int)$overrides['starter_rec_monthly'] : 6,
            'recurrence_annual_id'  => !empty($overrides['starter_rec_annual'])  ? (int)$overrides['starter_rec_annual']  : 7,
            'features'          => [
                'Unlimited Meetings',
                'Create/Manage Agendas & Tasks',
                'Create Minutes & Generate PDFs',
                'Open Task Rollover',
                'Activity Stream Dashboard',
                'Real-time Note Taking',
                'Comprehensive Task Tracking',
                'Generate Minutes Instantly',
                'Building & Statutes',
                'Multi-Device Access',
                'Canadian Hosted Servers',
                'Encrypted Transmission',
                'Task Audit',
                'Email Support',
                'Team Management',
                'Powerful Search',
            ],
            'highlight'         => false,
        ],

        'standard' => [
            'key'               => 'standard',
            'name'              => 'Standard',
            'description'       => 'For growing property management teams',
            'buildings_label'   => '2–10 Buildings',
            'buildings_min'     => 2,
            'buildings_max'     => 10,
            'product_id'        => !empty($overrides['standard_product_id'])   ? (int)$overrides['standard_product_id']  : 2649,
            'product_code'      => !empty($overrides['standard_product_code']) ? $overrides['standard_product_code']     : 'MG-STANDARD',
            'price_monthly'     => !empty($overrides['standard_monthly'])      ? (float)$overrides['standard_monthly']   : 149.00,
            'price_annual'      => !empty($overrides['standard_annual'])       ? (float)$overrides['standard_annual']    : 1490.00,
            'recurrence_monthly_id' => !empty($overrides['standard_rec_monthly']) ? (int)$overrides['standard_rec_monthly'] : 6,
            'recurrence_annual_id'  => !empty($overrides['standard_rec_annual'])  ? (int)$overrides['standard_rec_annual']  : 7,
            'features'          => [
                'Everything in Starter',
                'AI-Infused Topic Card',
                'Third Party Communications',
                'Corporate Admin Functions',
                'User & Building Management',
                'Customizable Minute Layout',
                'Standard Onboarding Support',
            ],
            'highlight'         => true, // Most popular
        ],

        'pro' => [
            'key'               => 'pro',
            'name'              => 'Pro',
            'description'       => 'For established property management firms',
            'buildings_label'   => '11–99 Buildings',
            'buildings_min'     => 11,
            'buildings_max'     => 99,
            'product_id'        => !empty($overrides['pro_product_id'])        ? (int)$overrides['pro_product_id']       : 2650,
            'product_code'      => !empty($overrides['pro_product_code'])      ? $overrides['pro_product_code']          : 'MG-PRO',
            'price_monthly'     => !empty($overrides['pro_monthly'])           ? (float)$overrides['pro_monthly']        : 299.00,
            'price_annual'      => !empty($overrides['pro_annual'])            ? (float)$overrides['pro_annual']         : 2990.00,
            'recurrence_monthly_id' => !empty($overrides['pro_rec_monthly'])   ? (int)$overrides['pro_rec_monthly']      : 6,
            'recurrence_annual_id'  => !empty($overrides['pro_rec_annual'])    ? (int)$overrides['pro_rec_annual']       : 7,
            'features'          => [
                'Everything in Standard',
                'Custom Branding (Logo)',
                'Data Integration',
                'Priority Onboarding Support',
            ],
            'highlight'         => false,
        ],

        'max' => [
            'key'               => 'max',
            'name'              => 'Max',
            'description'       => 'For large property management portfolios',
            'buildings_label'   => '100–200 Buildings',
            'buildings_min'     => 100,
            'buildings_max'     => 200,
            'product_id'        => !empty($overrides['max_product_id'])        ? (int)$overrides['max_product_id']       : 2651,
            'product_code'      => !empty($overrides['max_product_code'])      ? $overrides['max_product_code']          : 'MG-MAX',
            'price_monthly'     => !empty($overrides['max_monthly'])           ? (float)$overrides['max_monthly']        : 499.00,
            'price_annual'      => !empty($overrides['max_annual'])            ? (float)$overrides['max_annual']         : 4990.00,
            'recurrence_monthly_id' => !empty($overrides['max_rec_monthly'])   ? (int)$overrides['max_rec_monthly']      : 6,
            'recurrence_annual_id'  => !empty($overrides['max_rec_annual'])    ? (int)$overrides['max_rec_annual']       : 7,
            'features'          => [
                'Everything in Pro',
                'Priority Onboarding Support',
                'Dedicated Account Manager',
            ],
            'highlight'         => false,
        ],

        'enterprise' => [
            'key'               => 'enterprise',
            'name'              => 'Enterprise',
            'description'       => 'For enterprise-scale property management',
            'buildings_label'   => '201+ Buildings',
            'buildings_min'     => 201,
            'buildings_max'     => 9999,
            'product_id'        => !empty($overrides['enterprise_product_id'])   ? (int)$overrides['enterprise_product_id']  : 2652,
            'product_code'      => !empty($overrides['enterprise_product_code']) ? $overrides['enterprise_product_code']     : 'MG-ENTERPRISE',
            'price_monthly'     => !empty($overrides['enterprise_monthly'])      ? (float)$overrides['enterprise_monthly']   : 0, // 0 = Contact Us
            'price_annual'      => !empty($overrides['enterprise_annual'])       ? (float)$overrides['enterprise_annual']    : 0, // 0 = Contact Us
            'recurrence_monthly_id' => !empty($overrides['enterprise_rec_monthly']) ? (int)$overrides['enterprise_rec_monthly'] : 6,
            'recurrence_annual_id'  => !empty($overrides['enterprise_rec_annual'])  ? (int)$overrides['enterprise_rec_annual']  : 7,
            'features'          => [
                'Everything in Max',
                'Dedicated Onboarding Support',
                'Custom SLA',
                'Custom Integrations',
            ],
            'highlight'         => false,
        ],
    ];

    return $tiers;
}

/**
 * Get a single tier by key
 */
function asc_get_tier($tier_key) {
    $tiers = asc_get_tiers();
    return $tiers[$tier_key] ?? null;
}

/**
 * Get tier by product ID (used when processing subscription)
 */
function asc_get_tier_by_product_id($product_id) {
    foreach (asc_get_tiers() as $tier) {
        if ($tier['product_id'] === (int)$product_id) {
            return $tier;
        }
    }
    return null;
}

/**
 * Format a price for display
 * Returns "Contact Us" if price is 0
 */
function asc_format_tier_price($price, $period = 'month') {
    if ($price <= 0) {
        return 'Contact Us';
    }
    return '$' . number_format($price, 2) . '/' . $period;
}

/**
 * Get annual savings label (e.g. "Save $158/yr")
 */
function asc_get_annual_savings($tier) {
    $monthly_annual_cost = $tier['price_monthly'] * 12;
    $actual_annual = $tier['price_annual'];
    if ($actual_annual <= 0 || $monthly_annual_cost <= $actual_annual) return '';
    $savings = $monthly_annual_cost - $actual_annual;
    return 'Save $' . number_format($savings, 0) . '/yr';
}
