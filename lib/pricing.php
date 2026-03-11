<?php
/**
 * Dynamic Pricing Module
 *
 * Handles fetching prices from Odoo and rendering the pricing table
 * on the front-end via the [asc_pricing_table] shortcode.
 *
 * Usage: Add [asc_pricing_table] to any WordPress page to show the
 * live pricing table. Replace the static table on /pricing/ with this.
 *
 * Optionally: [asc_pricing_table highlight="standard"] to pre-select a tier.
 */

if (!defined('ABSPATH')) exit;

// Register shortcode
add_shortcode('asc_pricing_table', 'asc_render_pricing_table');

/**
 * Render the full pricing table shortcode
 */
function asc_render_pricing_table($atts) {
    $atts = shortcode_atts(['highlight' => 'standard'], $atts);
    $tiers = asc_get_tiers();

    // Try to get live prices from Odoo — updates tiers if successful
    $tiers = asc_maybe_update_prices_from_odoo($tiers);

    ob_start();
    ?>
    <div class="asc-pricing-wrapper">

        <!-- Monthly / Annual Toggle -->
        <div class="asc-billing-toggle">
            <span class="asc-toggle-label">Monthly</span>
            <label class="asc-toggle-switch">
                <input type="checkbox" id="asc-billing-toggle">
                <span class="asc-toggle-slider"></span>
            </label>
            <span class="asc-toggle-label">
                Annual
                <span class="asc-save-badge">Save up to 2 months</span>
            </span>
        </div>

        <!-- Pricing Cards -->
        <div class="asc-pricing-cards">
            <?php foreach ($tiers as $tier): ?>
                <div class="asc-pricing-card <?php echo $tier['highlight'] ? 'asc-card-highlight' : ''; ?>">

                    <?php if ($tier['highlight']): ?>
                        <div class="asc-popular-badge">Most Popular</div>
                    <?php endif; ?>

                    <div class="asc-card-header">
                        <h3 class="asc-tier-name"><?php echo esc_html($tier['name']); ?></h3>
                        <p class="asc-tier-buildings"><?php echo esc_html($tier['buildings_label']); ?></p>
                        <p class="asc-tier-description"><?php echo esc_html($tier['description']); ?></p>
                    </div>

                    <div class="asc-card-price">
                        <?php if ($tier['price_monthly'] <= 0): ?>
                            <!-- Enterprise: Contact Us -->
                            <div class="asc-price-display asc-price-monthly asc-price-active">
                                <span class="asc-price-contact">Contact Us</span>
                            </div>
                            <div class="asc-price-display asc-price-annual">
                                <span class="asc-price-contact">Contact Us</span>
                            </div>
                        <?php else: ?>
                            <!-- Monthly price -->
                            <div class="asc-price-display asc-price-monthly asc-price-active">
                                <span class="asc-price-amount">$<?php echo number_format($tier['price_monthly'], 0); ?></span>
                                <span class="asc-price-period">/month</span>
                            </div>
                            <!-- Annual price -->
                            <div class="asc-price-display asc-price-annual">
                                <span class="asc-price-amount">$<?php echo number_format($tier['price_annual'] / 12, 0); ?></span>
                                <span class="asc-price-period">/month</span>
                                <span class="asc-price-billed-note">billed $<?php echo number_format($tier['price_annual'], 0); ?>/yr</span>
                                <?php $savings = asc_get_annual_savings($tier); if ($savings): ?>
                                    <span class="asc-price-savings"><?php echo esc_html($savings); ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="asc-card-cta">
                        <?php if ($tier['price_monthly'] <= 0): ?>
                            <a href="/contact-us/" class="asc-btn asc-btn-secondary">Contact Sales</a>
                        <?php else: ?>
                            <a href="/signup/?tier=<?php echo esc_attr($tier['key']); ?>&billing=monthly"
                               class="asc-btn <?php echo $tier['highlight'] ? 'asc-btn-primary' : 'asc-btn-outline'; ?> asc-cta-monthly asc-cta-active"
                               data-tier="<?php echo esc_attr($tier['key']); ?>"
                               data-billing="monthly">
                                Start Free Trial
                            </a>
                            <a href="/signup/?tier=<?php echo esc_attr($tier['key']); ?>&billing=annual"
                               class="asc-btn <?php echo $tier['highlight'] ? 'asc-btn-primary' : 'asc-btn-outline'; ?> asc-cta-annual"
                               data-tier="<?php echo esc_attr($tier['key']); ?>"
                               data-billing="annual">
                                Start Free Trial
                            </a>
                        <?php endif; ?>
                    </div>

                    <ul class="asc-feature-list">
                        <?php foreach ($tier['features'] as $feature): ?>
                            <li><span class="asc-check">✓</span> <?php echo esc_html($feature); ?></li>
                        <?php endforeach; ?>
                    </ul>

                </div>
            <?php endforeach; ?>
        </div>

        <p class="asc-pricing-note">All plans include a 30-day free trial. No credit card required to start. Canadian data hosting included.</p>

    </div>

    <style>
    .asc-pricing-wrapper { font-family: inherit; max-width: 1200px; margin: 0 auto; padding: 20px; }
    .asc-billing-toggle { display: flex; align-items: center; justify-content: center; gap: 12px; margin-bottom: 40px; }
    .asc-toggle-label { font-size: 16px; font-weight: 500; }
    .asc-toggle-switch { position: relative; display: inline-block; width: 52px; height: 28px; }
    .asc-toggle-switch input { opacity: 0; width: 0; height: 0; }
    .asc-toggle-slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background: #ccc; border-radius: 28px; transition: .3s; }
    .asc-toggle-slider:before { position: absolute; content: ""; height: 20px; width: 20px; left: 4px; bottom: 4px; background: white; border-radius: 50%; transition: .3s; }
    input:checked + .asc-toggle-slider { background: #2271b1; }
    input:checked + .asc-toggle-slider:before { transform: translateX(24px); }
    .asc-save-badge { background: #22c55e; color: white; font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 20px; margin-left: 6px; }

    .asc-pricing-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; align-items: start; }
    .asc-pricing-card { border: 2px solid #e5e7eb; border-radius: 12px; padding: 28px 24px; position: relative; background: #fff; transition: box-shadow 0.2s; }
    .asc-pricing-card:hover { box-shadow: 0 8px 30px rgba(0,0,0,0.1); }
    .asc-card-highlight { border-color: #2271b1; box-shadow: 0 4px 20px rgba(34,113,177,0.15); }
    .asc-popular-badge { position: absolute; top: -14px; left: 50%; transform: translateX(-50%); background: #2271b1; color: white; font-size: 12px; font-weight: 700; padding: 4px 16px; border-radius: 20px; white-space: nowrap; }

    .asc-tier-name { font-size: 22px; font-weight: 700; margin: 0 0 4px; }
    .asc-tier-buildings { font-size: 13px; color: #6b7280; font-weight: 500; margin: 0 0 8px; }
    .asc-tier-description { font-size: 14px; color: #6b7280; margin: 0 0 20px; }

    .asc-price-display { display: none; }
    .asc-price-active { display: block; }
    .asc-price-amount { font-size: 36px; font-weight: 800; color: #111827; }
    .asc-price-period { font-size: 16px; color: #6b7280; }
    .asc-price-billed-note { display: block; font-size: 13px; color: #6b7280; margin-top: 2px; }
    .asc-price-savings { display: inline-block; background: #dcfce7; color: #15803d; font-size: 12px; font-weight: 600; padding: 2px 8px; border-radius: 20px; margin-top: 6px; }
    .asc-price-contact { font-size: 26px; font-weight: 700; color: #111827; }

    .asc-card-cta { margin: 20px 0; }
    .asc-btn { display: block; text-align: center; padding: 12px 20px; border-radius: 8px; font-weight: 600; font-size: 15px; text-decoration: none; transition: all 0.2s; }
    .asc-btn-primary { background: #2271b1; color: white; }
    .asc-btn-primary:hover { background: #1a5c96; color: white; }
    .asc-btn-outline { background: transparent; color: #2271b1; border: 2px solid #2271b1; }
    .asc-btn-outline:hover { background: #2271b1; color: white; }
    .asc-btn-secondary { background: #f3f4f6; color: #374151; border: 2px solid #e5e7eb; }
    .asc-btn-secondary:hover { background: #e5e7eb; }
    .asc-cta-active { display: block; }
    .asc-cta-monthly, .asc-cta-annual { display: none; }
    .asc-cta-monthly.asc-cta-active, .asc-cta-annual.asc-cta-active { display: block; }

    .asc-feature-list { list-style: none; padding: 0; margin: 0; }
    .asc-feature-list li { font-size: 14px; color: #374151; padding: 6px 0; border-bottom: 1px solid #f3f4f6; display: flex; gap: 8px; }
    .asc-feature-list li:last-child { border-bottom: none; }
    .asc-check { color: #22c55e; font-weight: 700; flex-shrink: 0; }

    .asc-pricing-note { text-align: center; font-size: 14px; color: #6b7280; margin-top: 30px; }

    @media (max-width: 768px) {
        .asc-pricing-cards { grid-template-columns: 1fr; }
    }
    </style>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var toggle = document.getElementById('asc-billing-toggle');
        if (!toggle) return;

        toggle.addEventListener('change', function() {
            var isAnnual = this.checked;

            // Swap price displays
            document.querySelectorAll('.asc-price-monthly').forEach(function(el) {
                el.classList.toggle('asc-price-active', !isAnnual);
            });
            document.querySelectorAll('.asc-price-annual').forEach(function(el) {
                el.classList.toggle('asc-price-active', isAnnual);
            });

            // Swap CTA buttons
            document.querySelectorAll('.asc-cta-monthly').forEach(function(el) {
                el.classList.toggle('asc-cta-active', !isAnnual);
            });
            document.querySelectorAll('.asc-cta-annual').forEach(function(el) {
                el.classList.toggle('asc-cta-active', isAnnual);
            });
        });
    });
    </script>
    <?php
    return ob_get_clean();
}

/**
 * Try to fetch live prices from Odoo via the REST API.
 * Uses a 6-hour transient cache to avoid hammering the API.
 * Falls back gracefully to the default prices if Odoo is unavailable.
 *
 * @param array $tiers  The tiers array from asc_get_tiers()
 * @return array        Updated tiers (with Odoo prices if available)
 */
function asc_maybe_update_prices_from_odoo($tiers) {
    $cache_key = 'asc_odoo_prices';
    $cached    = get_transient($cache_key);

    if ($cached !== false) {
        return asc_apply_odoo_prices($tiers, $cached);
    }

    // Validate API config before attempting
    if (asc_validate_api_config() !== true) {
        return $tiers; // Not configured yet — use defaults
    }

    $api_domain = asc_get_api_domain();
    $api_key    = asc_get_api_key();
    $rest       = new Rest_Library($api_domain, $api_key);

    if (!$rest->authenticate()) {
        error_log('ASC Pricing: Could not authenticate with Odoo API — using default prices');
        return $tiers;
    }

    // Fetch prices for each tier product from Odoo
    $odoo_prices = [];
    foreach ($tiers as $tier_key => $tier) {
        if ($tier['product_id'] <= 0) continue;

        $response = $rest->get('products/quotemagic/' . $tier['product_id']);

        if ($response['success'] && !empty($response['body'])) {
            $product = $response['body'];

            // Map Odoo response fields — adjust field names to match your Odoo setup
            $odoo_prices[$tier_key] = [
                'price_monthly' => $product['price_monthly'] ?? $product['list_price'] ?? $tier['price_monthly'],
                'price_annual'  => $product['price_annual']  ?? ($product['list_price'] * 12 ?? $tier['price_annual']),
            ];
        }
    }

    if (!empty($odoo_prices)) {
        // Cache for 6 hours
        set_transient($cache_key, $odoo_prices, 6 * HOUR_IN_SECONDS);
        return asc_apply_odoo_prices($tiers, $odoo_prices);
    }

    return $tiers;
}

/**
 * Apply fetched Odoo prices to tiers array
 */
function asc_apply_odoo_prices($tiers, $odoo_prices) {
    foreach ($odoo_prices as $tier_key => $prices) {
        if (isset($tiers[$tier_key])) {
            if (!empty($prices['price_monthly'])) {
                $tiers[$tier_key]['price_monthly'] = (float)$prices['price_monthly'];
            }
            if (!empty($prices['price_annual'])) {
                $tiers[$tier_key]['price_annual'] = (float)$prices['price_annual'];
            }
        }
    }
    return $tiers;
}

/**
 * Clear the Odoo price cache.
 * Call this when prices are updated in Odoo admin settings.
 */
function asc_clear_price_cache() {
    delete_transient('asc_odoo_prices');
}
