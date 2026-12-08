<?php

namespace WCPG_DNA_Payments\Utils;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ConfigHelper {

	/**
     * @var WC_DNA_Payments_Gateway
     */
    public $gateway;

    /**
     * List of available payment card schemes
     * @var array
     */
    public $available_schemes = ['visa', 'mastercard', 'amex', 'diners', 'discover', 'unionpay', 'maestro'];

    /**
     * Constructor
     * 
     * @param WC_DNA_Payments_Gateway $gateway The gateway instance
     */
    public function __construct( $gateway ) {
        $this->gateway = $gateway;
    }

    /**
     * Get terminal configuration from the API with caching
     * 
     * @return array|null Terminal configuration or null on error
     */
    public function get_terminal_config() {
        $is_test_mode = $this->gateway->is_test_mode;
        $terminal = $this->gateway->terminal;
        
        // Create a unique cache key based on test mode and terminal ID
        $cache_key = $this->gateway->id . '_terminal_config_' . ($is_test_mode ? 'test_' : 'live_') . $terminal;
        
        // Try to get cached config
        $cached_config = get_transient($cache_key);
        
        if (false !== $cached_config) {
            return $cached_config;
        }
        
        // Log the request to fetch terminal config
        $this->gateway->logger->info('Fetching terminal config for terminal: ' . $terminal . ' (test mode: ' . ($is_test_mode ? 'yes' : 'no') . ')');
        
        try {
            $config = $this->gateway->requestHelper->get('/payments/settings/terminals/' . $terminal, false);
            
            if ($config) {
                // Cache the config for 1 hour (3600 seconds)
                set_transient($cache_key, $config, HOUR_IN_SECONDS);
            }
            
            return $config;
        } catch (\Exception $e) {
            $this->gateway->logger->error('Error in get_terminal_config; Code: ' . $e->getCode() . '; Message: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get card schemes to display on payment gateway
     * 
     * @return array List of enabled scheme names, limited to max 3
     */
    public function get_payment_gateway_schemes(): array
    {
        $default_schemes = $this->available_schemes;
        $enabled_schemes = $this->get_normalized_enabled_schemes();
        $display_schemes = [];
        $max_icons = 3;

        foreach ($enabled_schemes as $scheme) {
            if (count($display_schemes) >= $max_icons) {
                break;
            }
            if (in_array($scheme, $default_schemes)) {
                $display_schemes[] = $scheme;
            }
        }

        return $display_schemes;
    }

    /**
     * Get card scheme icon URLs
     * 
     * @return array List of icon URLs for enabled schemes
     */
    public function get_payment_gateway_icon_urls(): array
    {
        $schemes = $this->get_payment_gateway_schemes();
        $urls = [];

        foreach ($schemes as $scheme) {
            $urls[] = $this->get_scheme_icon_url($scheme);
        }

        return $urls;
    }

    /**
     * Get payment gateway icons as HTML string
     * 
     * @return string HTML string containing payment gateway icons
     */
    public function get_payment_gateway_icons(): string
    {
        $schemes = $this->get_payment_gateway_schemes();
        $icon_str = '';

        foreach ($schemes as $scheme) {
            $icon_str = $this->get_scheme_icon($scheme) . $icon_str;
        }

        return $icon_str;
    }

     /**
     * Get enabled card schemes from terminal configuration
     *
     * @return array List of enabled card schemes
     */
    public function get_enabled_schemes() {
        $config = $this->get_terminal_config() ?? [];
        $schemes = [];

        if (
            isset($config['paymentMethodsSettings']['bankCard']['acceptedCardSchemes']) &&
            is_array($config['paymentMethodsSettings']['bankCard']['acceptedCardSchemes'])
        ) {
            $schemes = array_map(
                fn($scheme) => $scheme['cardSchemeName'] ?? null,
                $config['paymentMethodsSettings']['bankCard']['acceptedCardSchemes']
            );

            // Filter out nulls in case some entries don't have cardSchemeName
            $schemes = array_filter($schemes, fn($name) => $name !== null);
        }

        return $schemes;
    }

    /**
     * Get normalized enabled card schemes
     *
     * @return array List of normalized enabled card schemes
     */
    public function get_normalized_enabled_schemes(): array {
        $schemes = $this->get_enabled_schemes();
        $normalized = [];

        foreach ($schemes as $scheme) {
            $converted = Helper::normalize_card_scheme_name($scheme);
            if ($converted !== null) {
                $normalized[] = $converted;
            }
        }

        return array_unique($normalized);
    }

    /**
     * Get the URL for a payment scheme icon
     *
     * @param string $scheme The payment scheme identifier (e.g. 'visa', 'mastercard')
     * @return string The complete URL to the scheme's SVG icon
     */
    public function get_scheme_icon_url($scheme) {
        return \WC_DNA_Payments::plugin_url() . '/assets/img/schemes/' . $scheme . '.svg';
    }

    /**
     * Generate HTML markup for a payment scheme icon
     *
     * @param string $scheme The payment scheme identifier (e.g. 'visa', 'mastercard')
     * @return string HTML img tag with the scheme icon
     */
    public function get_scheme_icon($scheme) {
        return sprintf(
            '<img src="%s" class="wc-%s-scheme-icon" alt="%s" />',
            esc_url($this->get_scheme_icon_url($scheme)),
            \WC_DNA_Payments::$id,
            esc_attr($scheme)
        );
    }

    /**
     * Get transaction type from gateway configuration
     * 
     * @return string Transaction type or empty string if default
     */
    public function get_transaction_type() {        
        $transactionType = $this->gateway->get_option('transactionType');
        if ( isset($transactionType) && !empty($transactionType) && $transactionType != 'default' ) {
            return strtoupper($transactionType);
        }

        // Fallback to terminal config if available
        $terminal_config = $this->get_terminal_config();
        if (!is_null($terminal_config) && isset($terminal_config['transactionType'])) {
            return strtoupper($terminal_config['transactionType']);
        }

        return '';
    }

    /**
     * Wallet gateways that can save a card on the "Add payment method" page,
     * keyed by the matching key in the terminal's paymentMethodsSettings.
     *
     * @var array<string, string>
     */
    public const ADD_CARD_WALLETS = array(
        'dnapayments_google_pay' => 'googlepay',
        'dnapayments_apple_pay'  => 'applepay',
    );

    /**
     * Whether the terminal allows a card to be saved through the given wallet.
     *
     * A wallet qualifies only when its own terminal settings are active and allow
     * verification; the bankCard settings are not used as a fallback.
     *
     * @param string $method Key in paymentMethodsSettings: 'googlepay' or 'applepay'.
     * @return bool
     */
    public function is_wallet_verification_allowed( string $method ): bool {
        $config   = $this->get_terminal_config();
        $settings = $config['paymentMethodsSettings'][ $method ] ?? null;

        return is_array( $settings )
            && ( $settings['status'] ?? '' ) === 'active'
            && ( $settings['allowVerification'] ?? false ) === true;
    }

    /**
     * Whether the wallet's own WooCommerce gateway is enabled in WooCommerce > Settings > Payments.
     *
     * @param string $gateway_id Wallet gateway ID, e.g. 'dnapayments_google_pay'.
     * @return bool
     */
    public function is_wallet_gateway_enabled( string $gateway_id ): bool {
        $gateways = WC()->payment_gateways()->payment_gateways();

        return isset( $gateways[ $gateway_id ] ) && 'yes' === $gateways[ $gateway_id ]->enabled;
    }

    /**
     * Wallet gateway IDs that may be offered on the "Add payment method" page.
     *
     * A wallet is offered only when both hold: the terminal allows verification through it
     * (see is_wallet_verification_allowed()) and the merchant has enabled its gateway in WooCommerce.
     *
     * @return string[] Subset of the keys of ADD_CARD_WALLETS.
     */
    public function get_add_card_wallets(): array {
        $wallets = array();

        foreach ( self::ADD_CARD_WALLETS as $gateway_id => $method ) {
            if ( $this->is_wallet_verification_allowed( $method ) && $this->is_wallet_gateway_enabled( $gateway_id ) ) {
                $wallets[] = $gateway_id;
            }
        }

        return $wallets;
    }
}
