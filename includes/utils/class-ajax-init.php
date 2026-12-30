<?php

namespace WCPG_DNA_Payments\Utils;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use WCPG_DNA_Payments\Utils\Helper;

class AjaxInit {
	/**
     * @var \WC_DNA_Payments_Gateway
     */
    public $gateway;

    private static $hooks_initialized = false;

    public function __construct( $gateway ) {
        $this->gateway = $gateway;
        $this->init_hooks();
    }

    private function init_hooks() {
        if ( self::$hooks_initialized ) {
            return;
        }

		add_action('wc_ajax_' . $this->get_payment_and_auth_data_for_saving_card_action(), array($this, 'handle_get_payment_and_auth_data_for_saving_card'));

		add_action('wc_ajax_' . $this->get_payment_and_auth_data_action(), array($this, 'handle_get_payment_and_auth_data'));

		add_action('wc_ajax_' . $this->get_payment_data_from_cart_action(), array($this, 'handle_get_payment_data_from_cart'));

        add_action('wc_ajax_' . $this->get_update_order_status_action(), array($this, 'handle_update_order_status'));

        self::$hooks_initialized = true;
    }

    public function get_nonces() {
        return [
            $this->get_update_order_status_action() => wp_create_nonce( $this->get_update_order_status_action() ),
            $this->get_payment_and_auth_data_action() => wp_create_nonce( $this->get_payment_and_auth_data_action() ),
            $this->get_payment_data_from_cart_action() => wp_create_nonce( $this->get_payment_data_from_cart_action() ),
            $this->get_payment_and_auth_data_for_saving_card_action() => wp_create_nonce( $this->get_payment_and_auth_data_for_saving_card_action() ),
        ];
    }

    private function get_update_order_status_action() {
        return $this->gateway->id . '_update_order_status';
    }

    private function get_payment_and_auth_data_action() {
        return $this->gateway->id . '_get_payment_and_auth_data';
    }

    private function get_payment_data_from_cart_action() {
        return $this->gateway->id . '_get_payment_data_from_cart';
    }

    private function get_payment_and_auth_data_for_saving_card_action() {
        return $this->gateway->id . '_get_payment_and_auth_data_for_saving_card';
    }

    private function get_nonce_field() {
        return '_' . $this->gateway->id . '_nonce';
    }

	public function handle_get_payment_and_auth_data() {
        check_ajax_referer($this->get_payment_and_auth_data_action(), $this->get_nonce_field(), true);

        $order_id = isset( $_POST['order_id'] ) ? sanitize_text_field( wp_unslash( $_POST['order_id'] ) ) : '';
        $page = isset( $_POST['page'] ) ? sanitize_text_field( wp_unslash( $_POST['page'] ) ) : 'checkout';
        // "0" when the page only draws the payment components. The token is requested when the customer pays.
        $is_token_required = ! isset( $_POST['is_token_required'] ) || $_POST['is_token_required'] !== '0';

		try {
			$order = wc_get_order( $order_id );

            if ( ! $order instanceof \WC_Order ) {
                wp_send_json_error( array(
                    'errors' => array( __( 'Order not found.', \WC_DNA_Payments::$text_domain ) ),
                ), 404 );
            }

            if ( ! $this->current_user_can_access_order( $order ) ) {
                if ( isset( $this->gateway->logger ) ) {
                    $this->gateway->logger->error(
                        'Unauthorized get_payment_and_auth_data attempt for order ' . $order_id . ' by user ' . get_current_user_id()
                    );
                }
                wp_send_json_error( array(
                    'errors' => array( __( 'You are not allowed to access this order.', \WC_DNA_Payments::$text_domain ) ),
                ), 403 );
            }

            // "page" comes from the browser. Without this check any order could get a zero-amount card verification.
            if ( $page === 'change_payment_method' && ! $this->gateway->permissionHelper->can_change_payment_method( $order ) ) {
                $this->gateway->logger->warning( 'Change payment method request rejected', array(
                    'order_id' => $order->get_id(),
                    'user_id'  => get_current_user_id(),
                ) );
                wp_send_json_error( array(
                    'errors' => array( __( 'You cannot change the payment method of this order.', \WC_DNA_Payments::$text_domain ) ),
                ), 403 );
            }

            $invoice_id = Helper::build_invoice_id_with_prefix($order->get_order_number());

			$payment_data = $this->gateway->paymentDataHelper->get_payment_data_from_order( $order, array(
                'invoice_id' => $invoice_id,
                'page' => $page,
            ) );

            $auth_data = null;

            if ( $is_token_required ) {
                // Mirror the veto applied in process_payment(); this flow bypasses it entirely.
                $can_process = apply_filters(
                    'dnapayments_can_process_payment',
                    true,
                    $order,
                    array(
                        'gateway_id'        => $this->gateway->id,
                        'page'              => $page,
                        'is_block_checkout' => false,
                    )
                );

                if ( is_wp_error( $can_process ) ) {
                    throw new \Exception( $can_process->get_error_message() );
                }

                // Same limit as "Add payment method": both pages verify a card with a zero amount.
                if ( $page === 'change_payment_method' && ! $this->gateway->permissionHelper->register_card_attempt() ) {
                    wp_send_json_error( array(
                        'errors' => array( __( 'You have tried to add a card too many times. Please try again later.', \WC_DNA_Payments::$text_domain ) ),
                    ), 429 );
                }

                $auth_data = $page === 'change_payment_method'
                    ? $this->gateway->authDataHelper->get_auth_data( $invoice_id, 0.0, $order->get_currency() )
                    : $this->gateway->authDataHelper->get_auth_data_from_order( $order );

                // A failed order is paid again: "failed" must describe this attempt, not the previous one.
                if ( $page === 'pay_for_order' && $order->has_status( 'failed' ) ) {
                    $order->update_meta_data( '_dnapayments_state', 'initiated' );
                    $order->update_status( 'pending', __( 'DNA Payments: Order status changed to pending during payment initiation.', \WC_DNA_Payments::$text_domain ) );
                }

                $order->add_order_note( sprintf( __( 'DNA Payments: Fetched payment and auth data', \WC_DNA_Payments::$text_domain )) );
                $order->save();
            }

			wp_send_json_success( array(
				'auth'			=> $auth_data,
				'paymentData'	=> $payment_data,
				'paymentMethodsSettings' => $this->gateway->get_payment_methods_settings( array(
					'source' => 'order',
					'order'  => $order,
					'page'   => $page,
				) ),
			) );
		} catch (\Exception $e) {
            // Log the error
            if ( isset( $this->gateway->logger ) ) {
                $this->gateway->logger->error( 'Error in handle_get_payment_and_auth_data for order ' . $order_id . ': ' . $e->getMessage() );
            }
			wp_send_json_error([
                'errors' => [ $e->getMessage() ]
            ], 500);
		}
    }

	public function handle_get_payment_data_from_cart() {
        check_ajax_referer($this->get_payment_data_from_cart_action(), $this->get_nonce_field(), true);

        try {
            $cart = WC()->cart;
            $customer = WC()->customer;
            $checkout = WC()->checkout();

            $errors = $this->gateway->checkoutValidation->validate_checkout_data( $checkout, $cart );

            if ( ! is_null( $errors ) ) {
                wp_send_json_error([
                    'errors' => $errors->get_error_messages(),
                ], 400);
            }

            wp_send_json_success( array(
                'paymentData' => $this->gateway->paymentDataHelper->get_payment_data_from_cart( $checkout, $cart, $customer ),
                'paymentMethodsSettings' => $this->gateway->get_payment_methods_settings( array(
                    'source' => 'cart',
                    'cart'   => $cart,
                ) ),
            ) );
        } catch (\Exception $e) {
            // Log the error
            if ( isset( $this->gateway->logger ) ) {
                $this->gateway->logger->error( 'Error in handle_get_payment_data_from_cart: ' . $e->getMessage() );
            }
            wp_send_json_error([
                'errors' => [ $e->getMessage() ]
            ], 500);
        }
    }

	public function handle_get_payment_and_auth_data_for_saving_card() {
        check_ajax_referer($this->get_payment_and_auth_data_for_saving_card_action(), $this->get_nonce_field(), true);

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array(
                'errors' => array( __( 'Authentication required.', \WC_DNA_Payments::$text_domain ) ),
            ), 403 );
        }

        $user_id    = get_current_user_id();

        if ( ! $this->gateway->permissionHelper->can_add_payment_method() ) {
            $this->gateway->logger->warning( 'Add-card request rejected by add_payment_method_access setting', array(
                'user_id' => $user_id,
                'access'  => $this->gateway->permissionHelper->get_add_card_access(),
            ) );
            wp_send_json_error( array(
                'errors' => array( __( 'You cannot add a new payment method at this time.', \WC_DNA_Payments::$text_domain ) ),
            ), 403 );
        }

        if ( ! $this->gateway->permissionHelper->register_card_attempt() ) {
            wp_send_json_error( array(
                'errors' => array( __( 'You have tried to add a card too many times. Please try again later.', \WC_DNA_Payments::$text_domain ) ),
            ), 429 );
        }

        $invoice_id = Helper::build_invoice_id_with_prefix($user_id);
		$customer 	= new \WC_Customer( $user_id );

		try {
            wp_send_json_success( array(
				'auth'			=> $this->gateway->authDataHelper->get_auth_data( $invoice_id, 0, 'GBP', 'handle_get_payment_and_auth_data_for_saving_card' ),
				'paymentData'	=> $this->gateway->paymentDataHelper->get_payment_data_from_customer( $customer, $invoice_id )
			) );
		} catch (\Exception $e) {
            // Log the error
            if ( isset( $this->gateway->logger ) ) {
                $this->gateway->logger->error( 'Error in handle_get_payment_and_auth_data_for_saving_card: ' . $e->getMessage() );
            }
            wp_send_json_error([
                'errors' => [ $e->getMessage() ]
            ], 500);
        }
    }

    public function handle_update_order_status() {
	    check_ajax_referer($this->get_update_order_status_action(), $this->get_nonce_field(), true);

        $order_id = isset( $_POST['order_id'] ) ? sanitize_text_field( wp_unslash( $_POST['order_id'] ) ) : '';
        $page = isset( $_POST['page'] ) ? sanitize_text_field( wp_unslash( $_POST['page'] ) ) : 'checkout';

        $result_string = Helper::get_posted_value('wc-' . $this->gateway->id . '-result');

        // Check if AJAX order status update is enabled
        $is_ajax_update = $this->is_ajax_update_enabled() && $page === 'checkout';

		try {
            if ( ! $is_ajax_update ) {
                // Give the webhook time to update the order. Wait before loading the order:
                // WooCommerce caches it, so loading it again in this request returns the old status.
                sleep(2);
            }

			$order 	= wc_get_order( $order_id );

            if ( ! $order instanceof \WC_Order ) {
                wp_send_json_error( array(
                    'errors' => array( __( 'Order not found.', \WC_DNA_Payments::$text_domain ) ),
                ), 404 );
            }

            if ( ! $this->current_user_can_access_order( $order ) ) {
                wp_send_json_error( array(
                    'errors' => array( __( 'You are not allowed to access this order.', \WC_DNA_Payments::$text_domain ) ),
                ), 403 );
            }

            if ( $is_ajax_update ) {
                $result = $this->gateway->orderHelper->process_payment_using_payment_result( $order, $result_string, Helper::get_current_user_id(), 'update_order_status' );
                $status = $result['status'];
                $message = $result['message'];
            } else {
                $status = $order->get_status();
                $message = __( 'Refreshed order data', \WC_DNA_Payments::$text_domain );
            }

            $success = $status !== 'failed';
            $redirect = $this->gateway->paymentDataHelper->get_payment_return_url( $order, $page, $success );

			wp_send_json_success( array(
                'status'    => $status,
                'redirect'  => $redirect,
                'message'   => $message,
			) );
		} catch (\Exception $e) {
            // Log the error
            if ( isset( $this->gateway->logger ) ) {
                $this->gateway->logger->error( 'Error in handle_update_order_status for order ' . $order_id . ': ' . $e->getMessage() );
            }
			wp_send_json_error([
                'errors' => [ $e->getMessage() ]
            ], 500);
		}
    }

	private function is_ajax_update_enabled(): bool {
		$raw = (string) ($this->gateway->enable_ajax_order_status_update ?? '');

		return wc_string_to_bool($raw);
	}

	/**
	 * Determines whether the current request may access the given order.
	 *
	 *
	 * @param \WC_Order $order
	 * @return bool
	 */
	private function current_user_can_access_order( \WC_Order $order ): bool {
		$order_key = Helper::get_posted_value( 'order_key' );
		return $this->gateway->permissionHelper->can_access_order( $order, $order_key );
	}
}
