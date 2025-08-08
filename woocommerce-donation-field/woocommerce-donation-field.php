<?php
/*
Plugin Name: WooCommerce Donation Field
Description: Adds a custom donation field to WooCommerce checkout.
Version: 1.0
Author: Cryptoball cryptoball7@gmail.com
*/

if (!defined('ABSPATH')) exit;

// Add the donation field to the checkout
add_action('woocommerce_after_order_notes', 'wcdonation_add_checkout_field');
function wcdonation_add_checkout_field($checkout) {
    echo '<div id="wcdonation_checkout_field"><h3>' . __('Add a Donation') . '</h3>';

    woocommerce_form_field('wcdonation_amount', array(
        'type'        => 'number',
        'class'       => array('form-row-wide'),
        'label'       => __('Donation Amount (optional)'),
        'placeholder' => __('Enter a donation amount'),
        'required'    => false,
        'custom_attributes' => array(
            'step' => '0.01',
            'min'  => '0'
        )
    ), $checkout->get_value('wcdonation_amount'));

    echo '</div>';
}

// Validate the field (optional, in this case not required)
add_action('woocommerce_checkout_process', 'wcdonation_checkout_field_process');
function wcdonation_checkout_field_process() {
    if (isset($_POST['wcdonation_amount']) && floatval($_POST['wcdonation_amount']) < 0) {
        wc_add_notice(__('Donation amount cannot be negative.'), 'error');
    }
}

// Add the fee to the cart total
add_action('woocommerce_cart_calculate_fees', 'wcdonation_add_fee');
function wcdonation_add_fee($cart) {
    if (is_admin() && !defined('DOING_AJAX')) return;

    if (isset($_POST['wcdonation_amount']) && is_numeric($_POST['wcdonation_amount'])) {
        $donation = floatval($_POST['wcdonation_amount']);
        if ($donation > 0) {
            $cart->add_fee(__('Donation'), $donation);
        }
    }
}

// Save donation to order meta
add_action('woocommerce_checkout_update_order_meta', 'wcdonation_save_order_meta');
function wcdonation_save_order_meta($order_id) {
    if (isset($_POST['wcdonation_amount'])) {
        update_post_meta($order_id, '_wcdonation_amount', sanitize_text_field($_POST['wcdonation_amount']));
    }
}

// Display donation in admin order page
add_action('woocommerce_admin_order_data_after_billing_address', 'wcdonation_display_admin_order_meta', 10, 1);
function wcdonation_display_admin_order_meta($order) {
    $donation = get_post_meta($order->get_id(), '_wcdonation_amount', true);
    if ($donation) {
        echo '<p><strong>' . __('Donation') . ':</strong> ' . wc_price($donation) . '</p>';
    }
}
