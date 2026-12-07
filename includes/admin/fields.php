<?php
if ( ! defined( "ABSPATH" ) ) {
	exit;
}

function get_dnapayments_admin_fields($is_subscriptions_enabled = false) {
    return [
        "enabled" => [
            "title" => __("Enable Gateway", 'dna-payments-gateway-for-woocommerce'),
            "label" => __("Enable the DNA Payments Gateway", 'dna-payments-gateway-for-woocommerce'),
            "type" => "checkbox",
            "description" => "",
            "default" => "no",
        ],
        "hide_for_non_admin_users" => array(
            "type"    => "checkbox",
            "label"   => __( 'Hide this payment method at checkout for Customers, and display it only to site admins and DNA Payments staff (for debugging purposes)', 'dna-payments-gateway-for-woocommerce' ),
            "default" => "no",
        ),
        "title" => [
            "title" => __("Title", 'dna-payments-gateway-for-woocommerce'),
            "type" => "text",
            "description" => __(
                "This controls the title which the user sees during checkout.",
                'dna-payments-gateway-for-woocommerce'
            ),
            "default" => "Card Payment",
            "desc_tip" => true,
        ],
        "description" => [
            "title" => __("Description", 'dna-payments-gateway-for-woocommerce'),
            "type" => "text",
            "desc_tip" => true,
            "description" => __(
                "This controls the description which the user sees during checkout.",
                'dna-payments-gateway-for-woocommerce'
            ),
            "default" => "Accept card payments via DNA Payments.",
        ],
        "client_id" => [
            "title" => __("LIVE Client ID", 'dna-payments-gateway-for-woocommerce'),
            "type" => "text",
        ],
        "client_secret" => [
            "title" => __("LIVE Secret ", 'dna-payments-gateway-for-woocommerce'),
            "type" => "password",
        ],
        "terminal" => [
            "title" => __("LIVE Terminal ID", 'dna-payments-gateway-for-woocommerce'),
            "type" => "text",
        ],
        "transactionType" => [
            "title" => __("Transaction type", 'dna-payments-gateway-for-woocommerce'),
            "type" => "select",
            "class" => "wc-enhanced-select",
            "description" => __(
                "Choose whether you wish to capture funds immediately or authorize payment only.",
                'dna-payments-gateway-for-woocommerce'
            ),
            "default" => "SALE",
            "desc_tip" => true,
            "options" => [
                "SALE" => __("Sale", 'dna-payments-gateway-for-woocommerce'),
                "AUTH" => __("Authorisation", 'dna-payments-gateway-for-woocommerce'),
            ],
        ],
        "integration_type" => [
            "title" => __("Payment form integration type", 'dna-payments-gateway-for-woocommerce'),
            "type" => "select",
            "class" => "wc-enhanced-select",
            "default" => "hosted",
            "desc_tip" => true,
            "options" => [
                "hosted" => __("Full Redirect", 'dna-payments-gateway-for-woocommerce'),
                "embedded" => __("iFrame LightBox", 'dna-payments-gateway-for-woocommerce'),
                "seamless" => __("Hosted Fields", 'dna-payments-gateway-for-woocommerce'),
            ],
        ],
        "enabled_saved_cards" => [
            "title" => __("Enable saved cards", 'dna-payments-gateway-for-woocommerce'),
            "label" => __("Enable payment via saved cards", 'dna-payments-gateway-for-woocommerce'),
            "type" => "checkbox",
            "description" => $is_subscriptions_enabled ? __("Subscriptions require saved cards for renewals.", 'dna-payments-gateway-for-woocommerce') : "",
            "default" => $is_subscriptions_enabled ? "yes" : "no",
            "custom_attributes" => $is_subscriptions_enabled ? ["disabled" => "disabled"] : [],
        ],
        "enable_ajax_order_status_update" => array(
            "title"   => __( 'Enable frontend order status update (AJAX)', 'dna-payments-gateway-for-woocommerce' ),
            "type"    => "checkbox",
            "label"   => __( 'If enabled, the plugin will update the order status via AJAX following frontend payment confirmation.', 'dna-payments-gateway-for-woocommerce' ),
            "description" => __( 'This setting is intended for exceptional cases, such as when webhook delivery is not possible due to infrastructure limitations. In standard configurations where webhook processing functions as expected, enabling this option may lead to duplicate order completion events and is therefore not recommended.', 'dna-payments-gateway-for-woocommerce' ),
            "default" => "no",
        ),
        "enable_order_complete" => [
            "title" => __(
                "Order status upon successful payment",
                'dna-payments-gateway-for-woocommerce'
            ),
            "label" => __('Set to "Completed"', 'dna-payments-gateway-for-woocommerce'),
            "type" => "checkbox",
            "description" => 'Mark this checkbox to automatically set order status to "Completed" upon successful payment. Valid only for "Sale" transactions.',
            "default" => "no",
        ],
        "autoRedirectDelayInMs" => [
            "title"       => __( "Redirect delay after payment (ms)", 'dna-payments-gateway-for-woocommerce' ),
            "type"        => "number",
            "description" => __( "Delay in milliseconds before the customer is automatically redirected back to the merchant site after a successful or failed payment. This setting applies only to iFrame Lightbox and Full Redirect integration modes. Minimum value: 1000 ms.", 'dna-payments-gateway-for-woocommerce' ),
            "default"     => "",
            "custom_attributes" => [
                "min" => "1000",
            ],
        ],
        "failed_attempts_limit" => [
            "title" => __(
                "Failed payment attempts limit (Hosted Fields only)",
                'dna-payments-gateway-for-woocommerce'
            ),
            "type" => "number",
            "description" => 'Specify the number of unsuccessful payment attempts allowed before the system automatically clears the shopping basket and marks the order as failed. A value of "0" or an empty field indicates no limit.',
        ],
        "is_test_mode" => [
            "title" => __("Test mode", 'dna-payments-gateway-for-woocommerce'),
            "label" => "Enable Test Mode",
            "type" => "checkbox",
            "description" => __(
                "Place the payment gateway in test mode using test API keys.", 'dna-payments-gateway-for-woocommerce'),
            "default" => "no",
            "desc_tip" => true,
        ],
        "test_client_id" => [
            "title" => __("Test Client ID", 'dna-payments-gateway-for-woocommerce'),
            "type" => "text",
        ],
        "test_client_secret" => [
            "title" => __("Test Client secret", 'dna-payments-gateway-for-woocommerce'),
            "type" => "password",
        ],
        "test_terminal" => [
            "title" => __("Test Terminal ID", 'dna-payments-gateway-for-woocommerce'),
            "type" => "text",
        ],
        "backLink" => [
            "title" => __("Back link", 'dna-payments-gateway-for-woocommerce'),
            "type" => "textarea",
            "description" => __("URL for success page.", 'dna-payments-gateway-for-woocommerce'), //: TODO: change
            "desc_tip" => true,
        ],
        "failureBackLink" => [
            "title" => __("Failure back link", 'dna-payments-gateway-for-woocommerce'),
            "type" => "textarea",
            "description" => __("URL for failure page.", 'dna-payments-gateway-for-woocommerce'), //: TODO: change
            "desc_tip" => true,
        ],
        "gatewayOrderDescription" => [
            "title" => __("Gateway order description", 'dna-payments-gateway-for-woocommerce'),
            "type" => "textarea",
            "default" => "Pay with your credit card via our payment gateway",
        ],
        "placeOrderButtonText" => [
            "title"       => __( "Place order button text", 'dna-payments-gateway-for-woocommerce' ),
            "type"        => "text",
            "description" => __( "Overrides the checkout “Place order” button label when DNA Payments is selected. Leave empty to use the default WooCommerce label.", 'dna-payments-gateway-for-woocommerce' ),
            "default"     => "",
        ],
    ];
}
