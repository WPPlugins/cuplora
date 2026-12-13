<?php
/**
 * Connects quiz recommendations to clicks, carts and paid orders.
 *
 * Everything is stored in this site's database. No data is sent anywhere.
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

/**
 * Attribution and event logging.
 */
final class Cuplora_Tracking {

	const QUERY_ARG   = 'cuplora_rec';
	const SESSION_KEY = 'cuplora_recs';
	const ITEM_META   = '_cuplora_recommended';
	const ORDER_META  = '_cuplora_tracked';

	/**
	 * Hooks.
	 */
	public function register_hooks() {
		// Before WooCommerce handles ?add-to-cart= (priority 20).
		add_action( 'wp_loaded', array( $this, 'remember_recommendation' ), 5 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'flag_cart_item' ), 10, 2 );
		add_action( 'woocommerce_add_to_cart', array( $this, 'log_add_to_cart' ), 10, 6 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'flag_order_item' ), 10, 3 );
		add_action( 'woocommerce_order_status_changed', array( $this, 'log_purchase' ), 10, 4 );
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_action( 'cuplora_cleanup', array( 'Cuplora_DB', 'cleanup' ) );
	}

	/**
	 * Remembers, in the WooCommerce session, products the shopper reached
	 * from a Cuplora recommendation.
	 */
	public function remember_recommendation() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only attribution marker; it changes nothing but a session list.
		if ( ! isset( $_GET[ self::QUERY_ARG ] ) || is_admin() || ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- See above.
		$product_id = absint( wp_unslash( $_GET[ self::QUERY_ARG ] ) );
		if ( ! $product_id || ! wc_get_product( $product_id ) ) {
			return;
		}

		if ( ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}

		$recs   = (array) WC()->session->get( self::SESSION_KEY, array() );
		$recs[] = $product_id;
		WC()->session->set( self::SESSION_KEY, array_slice( array_values( array_unique( array_map( 'absint', $recs ) ) ), -20 ) );
	}

	/**
	 * Whether a product was reached from a recommendation in this session.
	 *
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	private function is_recommended( $product_id ) {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return false;
		}
		return in_array( (int) $product_id, array_map( 'intval', (array) WC()->session->get( self::SESSION_KEY, array() ) ), true );
	}

	/**
	 * Marks cart items that came from a recommendation.
	 *
	 * @param array $cart_item_data Cart item data.
	 * @param int   $product_id     Product ID.
	 * @return array
	 */
	public function flag_cart_item( $cart_item_data, $product_id ) {
		if ( $this->is_recommended( $product_id ) ) {
			$cart_item_data['cuplora_rec'] = 1;
		}
		return $cart_item_data;
	}

	/**
	 * Logs an add-to-cart that came from a recommendation.
	 *
	 * @param string $cart_item_key  Key.
	 * @param int    $product_id     Product ID.
	 * @param int    $quantity       Quantity.
	 * @param int    $variation_id   Variation ID.
	 * @param array  $variation      Variation.
	 * @param array  $cart_item_data Cart item data.
	 */
	public function log_add_to_cart( $cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data ) {
		if ( ! empty( $cart_item_data['cuplora_rec'] ) ) {
			Cuplora_DB::log(
				'add_to_cart',
				array(
					'product_id' => $product_id,
					'quantity'   => $quantity,
				)
			);
		}
	}

	/**
	 * Copies the marker onto the order line item.
	 *
	 * @param WC_Order_Item_Product $item          Order item.
	 * @param string                $cart_item_key Key.
	 * @param array                 $values        Cart item.
	 */
	public function flag_order_item( $item, $cart_item_key, $values ) {
		if ( ! empty( $values['cuplora_rec'] ) ) {
			$item->add_meta_data( self::ITEM_META, 'yes', true );
		}
	}

	/**
	 * Logs recommended items once, when the order is paid (processing or completed).
	 *
	 * @param int      $order_id Order ID.
	 * @param string   $from     Old status.
	 * @param string   $to       New status.
	 * @param WC_Order $order    Order.
	 */
	public function log_purchase( $order_id, $from, $to, $order ) {
		if ( ! in_array( $to, array( 'processing', 'completed' ), true ) || ! $order instanceof WC_Order ) {
			return;
		}
		if ( $order->get_meta( self::ORDER_META ) ) {
			return;
		}

		$found = false;
		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product || 'yes' !== $item->get_meta( self::ITEM_META ) ) {
				continue;
			}
			$found = true;
			Cuplora_DB::log(
				'purchase',
				array(
					'product_id' => $item->get_product_id(),
					'order_id'   => $order->get_id(),
					'quantity'   => $item->get_quantity(),
					'revenue'    => (float) $item->get_total(),
				)
			);
		}

		if ( $found ) {
			$order->update_meta_data( self::ORDER_META, 'yes' );
			$order->save_meta_data();
		}
	}

	/**
	 * Small public endpoint for quiz starts and result clicks.
	 */
	public function register_routes() {
		register_rest_route(
			Cuplora_Rest::NAMESPACE_V1,
			'/event',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'record_event' ),
				// Public on purpose, like /recommend: only two fixed event names are accepted.
				'permission_callback' => '__return_true',
				'args'                => array(
					'event'      => array(
						'type'     => 'string',
						'enum'     => array( 'quiz_start', 'rec_click' ),
						'required' => true,
					),
					'product_id' => array(
						'type'    => 'integer',
						'minimum' => 0,
						'default' => 0,
					),
				),
			)
		);
	}

	/**
	 * Stores a front-end event.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function record_event( WP_REST_Request $request ) {
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key   = 'cuplora_ev_' . md5( $ip . wp_salt( 'nonce' ) );
		$count = (int) get_transient( $key );

		if ( $count < 100 ) {
			set_transient( $key, $count + 1, HOUR_IN_SECONDS );

			$event      = (string) $request->get_param( 'event' );
			$product_id = absint( $request->get_param( 'product_id' ) );

			if ( 'quiz_start' === $event ) {
				Cuplora_DB::log( 'quiz_start' );
			} elseif ( $product_id && wc_get_product( $product_id ) ) {
				Cuplora_DB::log( 'rec_click', array( 'product_id' => $product_id ) );
			}
		}

		return rest_ensure_response( array( 'ok' => true ) );
	}
}
