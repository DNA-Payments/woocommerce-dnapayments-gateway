<?php

namespace WCPG_DNA_Payments\Utils;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * What the current visitor may do: open an order, add a card in My Account or
 * change the card of a subscription.
 *
 * Zero-amount card verification can be abused to test stolen cards, so the settings
 * limit who may add a card and how many times one customer may try.
 */
class PermissionHelper {

    public const ACCESS_NOBODY      = 'nobody';
    public const ACCESS_ALL         = 'all';
    public const ACCESS_PAID_ORDER  = 'paid_order';
    public const ACCESS_ACCOUNT_AGE = 'account_age';

    public const MIN_ACCOUNT_AGE_SECONDS = DAY_IN_SECONDS;
    public const PAID_ORDERS_TO_CHECK    = 20;

    public const META_CARD_ATTEMPTS           = '_dnapayments_add_card_attempts';
    public const CARD_ATTEMPTS_PERIOD_SECONDS = DAY_IN_SECONDS;

    /**
     * @var \WC_DNA_Payments_Gateway
     */
    public $gateway;

    /**
     * @param \WC_DNA_Payments_Gateway $gateway The gateway instance
     */
    public function __construct( \WC_DNA_Payments_Gateway $gateway ) {
        $this->gateway = $gateway;
    }

    /**
     * Authorize browser access to an order without reading request globals.
     * Logged-in users cannot use a key to open another customer's order; a valid key
     * is accepted from logged-out visitors, and from anyone when the order has no owner.
     */
    public function can_access_order( \WC_Order $order, string $order_key = '' ): bool {
        $current_user_id = get_current_user_id();

        if ( $current_user_id > 0 ) {
            $customer_id = (int) $order->get_customer_id();

            if ( $customer_id === $current_user_id || current_user_can( 'manage_woocommerce' ) ) {
                return true;
            }

            if ( $customer_id > 0 ) {
                return false;
            }
        }

        if ( $order_key === '' ) {
            return false;
        }

        return $order->key_is_valid( $order_key );
    }

    /**
     * Value of the "add_payment_method_access" setting.
     *
     * @return string
     */
    public function get_add_card_access(): string {
        return (string) $this->gateway->get_option( 'add_payment_method_access', self::ACCESS_ALL );
    }

    /**
     * Whether the current customer may add a card on the My Account > Payment methods page.
     *
     * @return bool
     */
    public function can_add_payment_method(): bool {
        $user_id = get_current_user_id();
        $access  = $this->get_add_card_access();

        // The AJAX action can be called directly, even when saved cards are disabled.
        if ( $user_id === 0 || ! $this->gateway->enabled_saved_cards ) {
            $allowed = false;
        } else {
            switch ( $access ) {
                case self::ACCESS_NOBODY:
                    $allowed = false;
                    break;
                case self::ACCESS_PAID_ORDER:
                    $allowed = $this->user_has_paid_order( $user_id );
                    break;
                case self::ACCESS_ACCOUNT_AGE:
                    $allowed = $this->user_registered_before( $user_id, self::MIN_ACCOUNT_AGE_SECONDS );
                    break;
                default:
                    $allowed = true;
            }
        }

        if ( ! $allowed ) {
            return false;
        }

        /**
         * Filter to block an allowed customer from adding a card in My Account.
         * It is not called for customers who are already rejected, so it cannot allow them.
         *
         * @since 4.4.5
         *
         * @param bool   $allowed Always true here. Return false to block the customer.
         * @param int    $user_id WordPress user ID.
         * @param string $access  Value of the "add_payment_method_access" setting.
         */
        return (bool) apply_filters( 'dnapayments_can_add_payment_method', true, $user_id, $access );
    }

    /**
     * Whether the current customer may change the card of this order.
     * Only the owner of a real subscription may do it; an order key is not enough.
     *
     * @param \WC_Order $order Order or subscription
     * @return bool
     */
    public function can_change_payment_method( \WC_Order $order ): bool {
        return $this->gateway->subscriptionHelper->order_is_subscription( $order )
            && $this->can_access_order( $order );
    }

    /**
     * Count one card verification attempt of the current customer.
     * Call it once, right before requesting an auth token.
     *
     * Each attempt is a separate user meta row that is added before counting, so
     * parallel requests cannot pass the limit together.
     *
     * @return bool False when the customer has reached the limit or is logged out.
     */
    public function register_card_attempt(): bool {
        $user_id = get_current_user_id();
        if ( $user_id === 0 ) {
            return false;
        }

        $limit = absint( $this->gateway->get_option( 'add_card_attempts_limit' ) );
        if ( $limit === 0 ) {
            return true;
        }

        // The value starts with the attempt time; the rest makes it unique.
        $attempt = uniqid( time() . ':', true );
        add_user_meta( $user_id, self::META_CARD_ATTEMPTS, $attempt );

        $active_count = 0;
        foreach ( get_user_meta( $user_id, self::META_CARD_ATTEMPTS ) as $saved_attempt ) {
            if ( (int) $saved_attempt > time() - self::CARD_ATTEMPTS_PERIOD_SECONDS ) {
                $active_count++;
            } else {
                delete_user_meta( $user_id, self::META_CARD_ATTEMPTS, $saved_attempt );
            }
        }

        if ( $active_count <= $limit ) {
            return true;
        }

        // Rejected attempts are not kept, so they do not extend the waiting time.
        delete_user_meta( $user_id, self::META_CARD_ATTEMPTS, $attempt );
        $this->gateway->logger->warning( 'Card verification attempts limit reached', array(
            'user_id' => $user_id,
            'limit'   => $limit,
        ) );

        return false;
    }

    /**
     * Whether one of the customer's latest orders was really paid.
     *
     * The status alone is not enough: free orders and unpaid cash on delivery orders
     * can be "processing" too. So the total must be above zero, and the order must have
     * a transaction ID or be completed.
     */
    private function user_has_paid_order( int $user_id ): bool {
        $orders = wc_get_orders( array(
            'type'        => 'shop_order',
            'customer_id' => $user_id,
            'status'      => wc_get_is_paid_statuses(),
            'limit'       => self::PAID_ORDERS_TO_CHECK,
            'orderby'     => 'date',
            'order'       => 'DESC',
        ) );

        foreach ( $orders as $order ) {
            $is_paid = $order->get_transaction_id() || $order->has_status( 'completed' );

            if ( $is_paid && $order->get_total() > 0 ) {
                return true;
            }
        }

        return false;
    }

    private function user_registered_before( int $user_id, int $min_age_seconds ): bool {
        $user = get_userdata( $user_id );
        if ( ! $user || empty( $user->user_registered ) ) {
            return false;
        }

        // user_registered is stored in UTC.
        $registered = strtotime( $user->user_registered . ' UTC' );

        return $registered && ( time() - $registered ) >= $min_age_seconds;
    }
}
