<?php
if ( ! defined( "ABSPATH" ) ) {
	exit;
}

function get_dnapayments_admin_fields($is_subscriptions_enabled = false) {
    return [
        "enabled" => [
            "title" => __("Enable Gateway", \WC_DNA_Payments::$text_domain),
            "label" => __("Enable the DNA Payments Gateway", \WC_DNA_Payments::$text_domain),
            "type" => "checkbox",
            "description" => "",
            "default" => "no",
        ],
        "hide_for_non_admin_users" => array(
            "type"    => "checkbox",
            "label"   => __( 'Hide this payment method at checkout for Customers, and display it only to site admins and DNA Payments staff (for debugging purposes)', \WC_DNA_Payments::$text_domain ),
            "default" => "no",
        ),
        "title" => [
            "title" => __("Title", \WC_DNA_Payments::$text_domain),
            "type" => "text",
            "description" => __(
                "This controls the title which the user sees during checkout.",
                \WC_DNA_Payments::$text_domain
            ),
            "default" => "Card Payment",
            "desc_tip" => true,
        ],
        "description" => [
            "title" => __("Description", \WC_DNA_Payments::$text_domain),
            "type" => "text",
            "desc_tip" => true,
            "description" => __(
                "This controls the description which the user sees during checkout.",
                \WC_DNA_Payments::$text_domain
            ),
            "default" => "Accept card payments via DNA Payments.",
        ],
        "client_id" => [
            "title" => __("LIVE Client ID", \WC_DNA_Payments::$text_domain),
            "type" => "text",
        ],
        "client_secret" => [
            "title" => __("LIVE Secret ", \WC_DNA_Payments::$text_domain),
            "type" => "password",
        ],
        "terminal" => [
            "title" => __("LIVE Terminal ID", \WC_DNA_Payments::$text_domain),
            "type" => "text",
        ],
        "transactionType" => [
            "title" => __("Transaction type", \WC_DNA_Payments::$text_domain),
            "type" => "select",
            "class" => "wc-enhanced-select",
            "description" => __(
                "Choose whether you wish to capture funds immediately or authorize payment only.",
                \WC_DNA_Payments::$text_domain
            ),
            "default" => "SALE",
            "desc_tip" => true,
            "options" => [
                "SALE" => __("Sale", \WC_DNA_Payments::$text_domain),
                "AUTH" => __("Authorisation", \WC_DNA_Payments::$text_domain),
            ],
        ],
        "integration_type" => [
            "title" => __("Payment form integration type", \WC_DNA_Payments::$text_domain),
            "type" => "select",
            "class" => "wc-enhanced-select",
            "default" => "hosted",
            "desc_tip" => true,
            "options" => [
                "hosted" => __("Full Redirect", \WC_DNA_Payments::$text_domain),
                "embedded" => __("iFrame LightBox", \WC_DNA_Payments::$text_domain),
                "seamless" => __("Hosted Fields", \WC_DNA_Payments::$text_domain),
            ],
        ],
        "enable_ajax_order_status_update" => array(
            "title"   => __( 'Enable frontend order status update (AJAX)', \WC_DNA_Payments::$text_domain ),
            "type"    => "checkbox",
            "label"   => __( 'If enabled, the plugin will update the order status via AJAX following frontend payment confirmation.', \WC_DNA_Payments::$text_domain ),
            "description" => __( 'This setting is intended for exceptional cases, such as when webhook delivery is not possible due to infrastructure limitations. In standard configurations where webhook processing functions as expected, enabling this option may lead to duplicate order completion events and is therefore not recommended.', \WC_DNA_Payments::$text_domain ),
            "default" => "no",
        ),
        "enable_order_complete" => [
            "title" => __(
                "Order status upon successful payment",
                \WC_DNA_Payments::$text_domain
            ),
            "label" => __('Set to "Completed"', \WC_DNA_Payments::$text_domain),
            "type" => "checkbox",
            "description" => 'Mark this checkbox to automatically set order status to "Completed" upon successful payment. Valid only for "Sale" transactions.',
            "default" => "no",
        ],
        "autoRedirectDelayInMs" => [
            "title"       => __( "Redirect delay after payment (ms)", \WC_DNA_Payments::$text_domain ),
            "type"        => "number",
            "description" => __( "Delay in milliseconds before the customer is automatically redirected back to the merchant site after a successful or failed payment. This setting applies only to iFrame Lightbox and Full Redirect integration modes. Minimum value: 1000 ms.", \WC_DNA_Payments::$text_domain ),
            "default"     => "",
            "custom_attributes" => [
                "min" => "1000",
            ],
        ],
        "failed_attempts_limit" => [
            "title" => __(
                "Failed payment attempts limit (Hosted Fields only)",
                \WC_DNA_Payments::$text_domain
            ),
            "type" => "number",
            "description" => 'Specify the number of unsuccessful payment attempts allowed before the system automatically clears the shopping basket and marks the order as failed. A value of "0" or an empty field indicates no limit.',
        ],
        "is_test_mode" => [
            "title" => __("Test mode", \WC_DNA_Payments::$text_domain),
            "label" => "Enable Test Mode",
            "type" => "checkbox",
            "description" => __(
                "Place the payment gateway in test mode using test API keys.", \WC_DNA_Payments::$text_domain),
            "default" => "no",
            "desc_tip" => true,
        ],
        "test_client_id" => [
            "title" => __("Test Client ID", \WC_DNA_Payments::$text_domain),
            "type" => "text",
        ],
        "test_client_secret" => [
            "title" => __("Test Client secret", \WC_DNA_Payments::$text_domain),
            "type" => "password",
        ],
        "test_terminal" => [
            "title" => __("Test Terminal ID", \WC_DNA_Payments::$text_domain),
            "type" => "text",
        ],
        "backLink" => [
            "title" => __("Back link", \WC_DNA_Payments::$text_domain),
            "type" => "textarea",
            "description" => __("URL for success page.", \WC_DNA_Payments::$text_domain), //: TODO: change
            "desc_tip" => true,
        ],
        "failureBackLink" => [
            "title" => __("Failure back link", \WC_DNA_Payments::$text_domain),
            "type" => "textarea",
            "description" => __("URL for failure page.", \WC_DNA_Payments::$text_domain), //: TODO: change
            "desc_tip" => true,
        ],
        "gatewayOrderDescription" => [
            "title" => __("Gateway order description", \WC_DNA_Payments::$text_domain),
            "type" => "textarea",
            "default" => "Pay with your credit card via our payment gateway",
        ],
        "placeOrderButtonText" => [
            "title"       => __( "Place order button text", \WC_DNA_Payments::$text_domain ),
            "type"        => "text",
            "description" => __( "Overrides the checkout “Place order” button label when DNA Payments is selected. Leave empty to use the default WooCommerce label.", \WC_DNA_Payments::$text_domain ),
            "default"     => "",
        ],
        // Keep this section last: every field after a "title" field is shown under it.
        "saved_cards_section" => [
            "title" => __("Saved cards", \WC_DNA_Payments::$text_domain),
            "type" => "title",
            "description" => __("Settings for customers' saved cards and for card verification requests.", \WC_DNA_Payments::$text_domain),
        ],
        "enabled_saved_cards" => [
            "title" => __("Enable saved cards", \WC_DNA_Payments::$text_domain),
            "label" => __("Enable payment via saved cards", \WC_DNA_Payments::$text_domain),
            "type" => "checkbox",
            "description" => $is_subscriptions_enabled ? __("Subscriptions require saved cards for renewals.", \WC_DNA_Payments::$text_domain) : "",
            "default" => $is_subscriptions_enabled ? "yes" : "no",
            "custom_attributes" => $is_subscriptions_enabled ? ["disabled" => "disabled"] : [],
        ],
        "add_payment_method_access" => [
            "title" => __("Who can add cards in My Account", \WC_DNA_Payments::$text_domain),
            "type" => "select",
            "class" => "wc-enhanced-select",
            "description" => __(
                "Card verification on this page could be misused for card testing, so consider restricting access if you notice suspicious attempts. This setting does not affect saving a card at checkout or updating a subscription's payment method.",
                \WC_DNA_Payments::$text_domain
            ),
            "default" => "all",
            "options" => [
                "nobody" => __("Nobody", \WC_DNA_Payments::$text_domain),
                "all" => __("All logged-in customers", \WC_DNA_Payments::$text_domain),
                "paid_order" => __("Customers with at least one paid order", \WC_DNA_Payments::$text_domain),
                "account_age" => __("Customers registered at least 24 hours ago", \WC_DNA_Payments::$text_domain),
            ],
        ],
        "add_card_attempts_limit" => [
            "title" => __("Card verification attempts limit (per customer, 24 hours)", \WC_DNA_Payments::$text_domain),
            "type" => "number",
            "description" => __(
                "Maximum number of times a customer can try to add a card in My Account or change the card of a subscription within 24 hours. Both pages share this limit. A lower value makes card testing harder. A value of 0 or an empty field means no limit.",
                \WC_DNA_Payments::$text_domain
            ),
            "default" => "5",
            "custom_attributes" => [
                "min" => "0",
                "step" => "1",
            ],
        ],
    ];
}
