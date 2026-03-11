<?php
/**
 * Purchase Form View
 * Renders the signup form with dynamic tier selection and pricing.
 * Reads tier from URL ?tier=starter&billing=monthly if coming from pricing page.
 */

$mg_enabled = asc_meeting_genius_is_enabled();
$tiers      = asc_get_tiers();

// Read pre-selected tier and billing from URL
$selected_tier_key = isset($_GET['tier'])    ? sanitize_key($_GET['tier'])    : 'starter';
$selected_billing  = isset($_GET['billing']) ? sanitize_key($_GET['billing']) : 'monthly';

if (!isset($tiers[$selected_tier_key])) $selected_tier_key = 'starter';
if (!in_array($selected_billing, ['monthly', 'annual'])) $selected_billing = 'monthly';

$selected_tier = $tiers[$selected_tier_key];
?>

<div class="asc-purchase-wrapper">

    <div class="asc-steps">
        <div class="asc-step asc-step-active"><span class="asc-step-num">1</span><span class="asc-step-label">Choose Plan</span></div>
        <div class="asc-step-divider"></div>
        <div class="asc-step"><span class="asc-step-num">2</span><span class="asc-step-label">Create Account</span></div>
        <div class="asc-step-divider"></div>
        <div class="asc-step"><span class="asc-step-num">3</span><span class="asc-step-label">Payment</span></div>
    </div>

    <div class="asc-purchase-layout">

        <div class="asc-plan-selector">
            <h2>Choose Your Plan</h2>

            <div class="asc-billing-choice">
                <label class="asc-billing-option <?php echo $selected_billing === 'monthly' ? 'asc-billing-selected' : ''; ?>">
                    <input type="radio" name="billing_period" value="monthly" <?php checked($selected_billing, 'monthly'); ?>>
                    Monthly billing
                </label>
                <label class="asc-billing-option <?php echo $selected_billing === 'annual' ? 'asc-billing-selected' : ''; ?>">
                    <input type="radio" name="billing_period" value="annual" <?php checked($selected_billing, 'annual'); ?>>
                    Annual billing
                    <span class="asc-billing-save-badge">Save ~2 months</span>
                </label>
            </div>

            <div class="asc-tier-options">
                <?php foreach ($tiers as $tier_key => $tier):
                    $monthly_display = $tier['price_monthly'] > 0 ? '$' . number_format($tier['price_monthly'], 0) . '/mo' : 'Contact Us';
                    $annual_display  = $tier['price_annual']  > 0 ? '$' . number_format($tier['price_annual'] / 12, 0) . '/mo' : 'Contact Us';
                    $is_enterprise   = $tier['price_monthly'] <= 0;
                ?>
                    <label class="asc-tier-option <?php echo $tier_key === $selected_tier_key ? 'asc-tier-selected' : ''; ?> <?php echo $tier['highlight'] ? 'asc-tier-popular' : ''; ?> <?php echo $is_enterprise ? 'asc-tier-enterprise' : ''; ?>"
                           data-tier="<?php echo esc_attr($tier_key); ?>"
                           data-monthly="<?php echo esc_attr($monthly_display); ?>"
                           data-annual="<?php echo esc_attr($annual_display); ?>"
                           data-price-monthly="<?php echo esc_attr($tier['price_monthly']); ?>"
                           data-price-annual="<?php echo esc_attr($tier['price_annual']); ?>"
                           data-product-id-monthly="<?php echo esc_attr($tier['product_id']); ?>"
                           data-product-id-annual="<?php echo esc_attr($tier['product_id']); ?>"
                           data-recurrence-monthly="<?php echo esc_attr($tier['recurrence_monthly_id']); ?>"
                           data-recurrence-annual="<?php echo esc_attr($tier['recurrence_annual_id']); ?>">

                        <?php if ($tier['highlight']): ?><span class="asc-tier-popular-badge">Most Popular</span><?php endif; ?>
                        <?php if (!$is_enterprise): ?>
                            <input type="radio" name="tier_select_radio" value="<?php echo esc_attr($tier_key); ?>" <?php checked($tier_key, $selected_tier_key); ?> style="display:none;">
                        <?php endif; ?>

                        <div class="asc-tier-option-header">
                            <div>
                                <strong class="asc-tier-option-name"><?php echo esc_html($tier['name']); ?></strong>
                                <span class="asc-tier-option-buildings"><?php echo esc_html($tier['buildings_label']); ?></span>
                            </div>
                            <div class="asc-tier-option-price">
                                <span class="asc-tier-price-monthly <?php echo $selected_billing === 'monthly' ? 'asc-visible' : ''; ?>"><?php echo esc_html($monthly_display); ?></span>
                                <span class="asc-tier-price-annual <?php echo $selected_billing === 'annual' ? 'asc-visible' : ''; ?>"><?php echo esc_html($annual_display); ?></span>
                            </div>
                        </div>
                        <?php if ($is_enterprise): ?>
                            <p class="asc-tier-enterprise-note">Please <a href="/contact-us/">contact our sales team</a> for Enterprise pricing.</p>
                        <?php endif; ?>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="asc-plan-summary" id="asc-plan-summary">
                <h3>Your Selected Plan</h3>
                <div class="asc-summary-row"><span>Plan:</span><strong id="asc-summary-name"><?php echo esc_html($selected_tier['name']); ?></strong></div>
                <div class="asc-summary-row"><span>Buildings:</span><strong id="asc-summary-buildings"><?php echo esc_html($selected_tier['buildings_label']); ?></strong></div>
                <div class="asc-summary-row"><span>Billing:</span><strong id="asc-summary-billing"><?php echo ucfirst($selected_billing); ?></strong></div>
                <div class="asc-summary-row asc-summary-total"><span>Price:</span>
                    <strong id="asc-summary-price">
                        <?php
                        if ($selected_tier['price_monthly'] <= 0) echo 'Contact Us';
                        elseif ($selected_billing === 'annual') echo '$' . number_format($selected_tier['price_annual'] / 12, 0) . '/mo (billed annually)';
                        else echo '$' . number_format($selected_tier['price_monthly'], 0) . '/month';
                        ?>
                    </strong>
                </div>
                <p class="asc-trial-note">&#10003; 30-day free trial. No credit card required to start.</p>
            </div>
        </div>

        <div class="asc-account-form">
            <h2>Create Your Account</h2>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="asc-purchase-form" id="asc-purchase-form">
                <input type="hidden" name="action" value="asc_purchase_form">
                <?php wp_nonce_field('asc_purchase_action', 'asc_purchase_nonce'); ?>

                <input type="hidden" name="selected_tier"         id="asc_selected_tier"         value="<?php echo esc_attr($selected_tier_key); ?>">
                <input type="hidden" name="billing_period_hidden" id="asc_billing_period_hidden"  value="<?php echo esc_attr($selected_billing); ?>">
                <input type="hidden" name="product_id_hidden"     id="asc_product_id_hidden"      value="<?php echo esc_attr($selected_tier['product_id']); ?>">
                <input type="hidden" name="recurrence_id_hidden"  id="asc_recurrence_id_hidden"   value="<?php echo esc_attr($selected_billing === 'annual' ? $selected_tier['recurrence_annual_id'] : $selected_tier['recurrence_monthly_id']); ?>">
                <?php if ($mg_enabled): ?>
                <input type="hidden" name="subscription_type_hidden" id="subscription_type_hidden" value="Corporate">
                <?php endif; ?>

                <?php if ($mg_enabled): ?>
                <div class="asc-form-group">
                    <label for="company_name">Company / Organization <small>(optional)</small></label>
                    <input type="text" name="company_name" id="company_name" placeholder="Your company name">
                </div>
                <?php endif; ?>

                <div class="asc-form-row">
                    <div class="asc-form-group">
                        <label for="first_name">First Name <span class="asc-required">*</span></label>
                        <input type="text" name="first_name" id="first_name" required placeholder="Jane">
                    </div>
                    <div class="asc-form-group">
                        <label for="last_name">Last Name <span class="asc-required">*</span></label>
                        <input type="text" name="last_name" id="last_name" required placeholder="Smith">
                    </div>
                </div>

                <div class="asc-form-group">
                    <label for="email">Email Address <span class="asc-required">*</span></label>
                    <input type="email" name="email" id="email" required placeholder="jane@company.com">
                </div>

                <div class="asc-form-group">
                    <label for="password">Password <span class="asc-required">*</span></label>
                    <input type="password" name="password" id="password" required placeholder="Minimum 8 characters">
                </div>

                <div class="asc-form-group">
                    <label for="confirm_password">Confirm Password <span class="asc-required">*</span></label>
                    <input type="password" name="confirm_password" id="confirm_password" required placeholder="Repeat your password">
                </div>

                <button type="submit" name="asc_purchase_form_submitted" value="1" class="asc-submit-btn" id="asc-submit-btn">
                    Continue to Payment &#8594;
                </button>

                <p class="asc-form-note">By signing up you agree to our Terms of Service and Privacy Policy.</p>
            </form>
        </div>

    </div>
</div>

<style>
.asc-purchase-wrapper{font-family:inherit;max-width:1100px;margin:0 auto}
.asc-steps{display:flex;align-items:center;justify-content:center;gap:0;margin-bottom:40px}
.asc-step{display:flex;align-items:center;gap:8px}
.asc-step-num{width:32px;height:32px;border-radius:50%;background:#e5e7eb;color:#6b7280;font-weight:700;font-size:14px;display:flex;align-items:center;justify-content:center}
.asc-step-active .asc-step-num{background:#2271b1;color:#fff}
.asc-step-label{font-size:14px;color:#6b7280;font-weight:500}
.asc-step-active .asc-step-label{color:#2271b1;font-weight:600}
.asc-step-divider{width:60px;height:2px;background:#e5e7eb;margin:0 8px}
.asc-purchase-layout{display:grid;grid-template-columns:1fr 1fr;gap:40px;align-items:start}
@media(max-width:768px){.asc-purchase-layout{grid-template-columns:1fr}}
.asc-billing-choice{display:flex;gap:12px;margin-bottom:16px}
.asc-billing-option{flex:1;border:2px solid #e5e7eb;border-radius:8px;padding:12px 16px;cursor:pointer;font-size:14px;font-weight:500;transition:all .2s;position:relative}
.asc-billing-option:hover{border-color:#2271b1}
.asc-billing-selected{border-color:#2271b1;background:#eff6ff;color:#2271b1}
.asc-billing-save-badge{display:block;font-size:11px;color:#15803d;font-weight:600;margin-top:2px}
.asc-tier-options{display:flex;flex-direction:column;gap:10px;margin-bottom:20px}
.asc-tier-option{border:2px solid #e5e7eb;border-radius:10px;padding:14px 16px;cursor:pointer;transition:all .2s;position:relative}
.asc-tier-option:hover{border-color:#2271b1}
.asc-tier-selected{border-color:#2271b1;background:#eff6ff}
.asc-tier-popular{border-color:#2271b1}
.asc-tier-enterprise{cursor:default;opacity:.8}
.asc-tier-popular-badge{position:absolute;top:-10px;right:16px;background:#2271b1;color:#fff;font-size:11px;font-weight:700;padding:2px 10px;border-radius:20px}
.asc-tier-option-header{display:flex;justify-content:space-between;align-items:center}
.asc-tier-option-name{font-size:16px;font-weight:700;display:block}
.asc-tier-option-buildings{font-size:12px;color:#6b7280}
.asc-tier-option-price{font-size:15px;font-weight:700;color:#2271b1}
.asc-tier-price-monthly,.asc-tier-price-annual{display:none}
.asc-visible{display:inline!important}
.asc-tier-enterprise-note{font-size:13px;color:#6b7280;margin:8px 0 0}
.asc-plan-summary{background:#f8fafc;border:1px solid #e5e7eb;border-radius:10px;padding:20px;margin-top:4px}
.asc-plan-summary h3{margin:0 0 14px;font-size:16px}
.asc-summary-row{display:flex;justify-content:space-between;font-size:14px;padding:6px 0;border-bottom:1px solid #e5e7eb}
.asc-summary-row:last-of-type{border-bottom:none}
.asc-summary-total{font-size:16px;padding-top:12px}
.asc-trial-note{font-size:13px;color:#15803d;margin:12px 0 0;font-weight:500}
.asc-account-form h2{margin-top:0}
.asc-form-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.asc-form-group{margin-bottom:16px}
.asc-form-group label{display:block;font-size:14px;font-weight:600;margin-bottom:6px;color:#374151}
.asc-form-group input[type=text],.asc-form-group input[type=email],.asc-form-group input[type=password]{width:100%;padding:10px 14px;border:2px solid #e5e7eb;border-radius:8px;font-size:15px;box-sizing:border-box;transition:border-color .2s}
.asc-form-group input:focus{border-color:#2271b1;outline:none}
.asc-required{color:#ef4444}
.asc-submit-btn{width:100%;padding:14px;background:#2271b1;color:#fff;border:none;border-radius:8px;font-size:16px;font-weight:700;cursor:pointer;transition:background .2s}
.asc-submit-btn:hover{background:#1a5c96}
.asc-submit-btn:disabled{background:#9ca3af;cursor:not-allowed}
.asc-form-note{font-size:12px;color:#9ca3af;text-align:center;margin-top:12px}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var billingOptions   = document.querySelectorAll('.asc-billing-option');
    var tierOptions      = document.querySelectorAll('.asc-tier-option:not(.asc-tier-enterprise)');
    var billingHidden    = document.getElementById('asc_billing_period_hidden');
    var tierHidden       = document.getElementById('asc_selected_tier');
    var productIdHidden  = document.getElementById('asc_product_id_hidden');
    var recurrenceHidden = document.getElementById('asc_recurrence_id_hidden');
    var submitBtn        = document.getElementById('asc-submit-btn');
    var summaryName      = document.getElementById('asc-summary-name');
    var summaryBuildings = document.getElementById('asc-summary-buildings');
    var summaryBilling   = document.getElementById('asc-summary-billing');
    var summaryPrice     = document.getElementById('asc-summary-price');

    function updateSummary() {
        var activeTier = document.querySelector('.asc-tier-selected');
        var billing    = billingHidden.value;
        if (!activeTier) return;

        summaryName.textContent      = activeTier.querySelector('.asc-tier-option-name').textContent;
        summaryBuildings.textContent = activeTier.querySelector('.asc-tier-option-buildings').textContent;
        summaryBilling.textContent   = billing.charAt(0).toUpperCase() + billing.slice(1);

        var pm = parseFloat(activeTier.dataset.priceMonthly);
        var pa = parseFloat(activeTier.dataset.priceAnnual);

        if (billing === 'annual' && pa > 0)
            summaryPrice.textContent = '$' + Math.round(pa/12) + '/mo (billed $' + Math.round(pa) + '/yr)';
        else if (pm > 0)
            summaryPrice.textContent = '$' + Math.round(pm) + '/month';
        else
            summaryPrice.textContent = 'Contact Us';

        tierHidden.value       = activeTier.dataset.tier;
        productIdHidden.value  = activeTier.dataset.productIdMonthly;
        recurrenceHidden.value = billing === 'annual' ? activeTier.dataset.recurrenceAnnual : activeTier.dataset.recurrenceMonthly;

        submitBtn.disabled    = false;
        submitBtn.textContent = 'Continue to Payment \u2192';
    }

    billingOptions.forEach(function(opt) {
        opt.addEventListener('click', function() {
            var radio = this.querySelector('input[type=radio]');
            if (radio) radio.checked = true;
            billingOptions.forEach(function(o) { o.classList.remove('asc-billing-selected'); });
            this.classList.add('asc-billing-selected');
            billingHidden.value = radio.value;
            var isAnnual = radio.value === 'annual';
            document.querySelectorAll('.asc-tier-price-monthly').forEach(function(el) { el.classList.toggle('asc-visible', !isAnnual); });
            document.querySelectorAll('.asc-tier-price-annual').forEach(function(el) { el.classList.toggle('asc-visible', isAnnual); });
            updateSummary();
        });
    });

    tierOptions.forEach(function(opt) {
        opt.addEventListener('click', function() {
            tierOptions.forEach(function(o) { o.classList.remove('asc-tier-selected'); });
            this.classList.add('asc-tier-selected');
            var radio = this.querySelector('input[type=radio]');
            if (radio) radio.checked = true;
            updateSummary();
        });
    });

    updateSummary();
});
</script>
