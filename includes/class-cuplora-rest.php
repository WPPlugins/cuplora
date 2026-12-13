<?php
/**
 * REST endpoint the quiz calls.
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

/**
 * POST /wp-json/cuplora/v1/recommend
 */
final class Cuplora_Rest {

	const NAMESPACE_V1 = 'cuplora/v1';

	/**
	 * Advisor.
	 *
	 * @var Cuplora_Advisor
	 */
	private $advisor;

	/**
	 * Constructor.
	 *
	 * @param Cuplora_Advisor $advisor Advisor.
	 */
	public function __construct( Cuplora_Advisor $advisor ) {
		$this->advisor = $advisor;
	}

	/**
	 * Hooks.
	 */
	public function register_hooks() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers the route. Every answer must be one of the allowed values.
	 */
	public function register_routes() {
		$args = array();
		foreach ( Cuplora_Quiz::allowed_answers() as $id => $values ) {
			$args[ $id ] = array(
				'type'              => 'string',
				'enum'              => $values,
				'default'           => 'any',
				'sanitize_callback' => 'sanitize_key',
				'validate_callback' => 'rest_validate_request_arg',
			);
		}

		register_rest_route(
			self::NAMESPACE_V1,
			'/recommend',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'recommend' ),
				// Public on purpose: shoppers are usually logged out and pages are
				// often cached, so a nonce would go stale. Input is limited to
				// fixed values and requests are rate-limited per visitor.
				'permission_callback' => '__return_true',
				'args'                => $args,
			)
		);
	}

	/**
	 * Handles a recommendation request.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function recommend( WP_REST_Request $request ) {
		if ( ! $this->within_rate_limit() ) {
			return new WP_Error(
				'cuplora_rate_limited',
				__( 'You have asked for a lot of recommendations. Please try again in a little while.', 'cuplora' ),
				array( 'status' => 429 )
			);
		}

		$answers = array();
		foreach ( array_keys( Cuplora_Quiz::allowed_answers() ) as $id ) {
			$answers[ $id ] = (string) $request->get_param( $id );
		}

		$items = array();
		$picks = $this->advisor->recommend( $answers );

		Cuplora_DB::log(
			'quiz_complete',
			array(
				'quantity' => $this->advisor->last_strong,
				'mode'     => $this->advisor->last_mode,
				'answers'  => $answers,
			)
		);

		foreach ( $picks as $pick ) {
			$product = wc_get_product( $pick['id'] );
			if ( ! $product || ! $product->is_visible() || ! $product->is_in_stock() ) {
				continue;
			}

			$image_id = $product->get_image_id();
			$image    = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : wc_placeholder_img_src( 'woocommerce_thumbnail' );

			$items[] = array(
				'id'         => $product->get_id(),
				'name'       => wp_strip_all_tags( $product->get_name() ),
				'price_html' => wp_kses_post( $product->get_price_html() ),
				'permalink'  => esc_url_raw( add_query_arg( Cuplora_Tracking::QUERY_ARG, $product->get_id(), $product->get_permalink() ) ),
				'image'      => $image ? esc_url_raw( $image ) : '',
				'reason'     => sanitize_text_field( $pick['reason'] ),
				'cart_url'   => ( $product->is_type( 'simple' ) && $product->is_purchasable() ) ? esc_url_raw(
					add_query_arg(
						array(
							'add-to-cart'               => $product->get_id(),
							Cuplora_Tracking::QUERY_ARG => $product->get_id(),
						),
						wc_get_cart_url()
					)
				) : '',
			);

			Cuplora_DB::log( 'rec_shown', array( 'product_id' => $product->get_id() ) );
		}

		return rest_ensure_response( array( 'products' => $items ) );
	}

	/**
	 * Counts requests per visitor per hour. The IP address is hashed and
	 * never stored in readable form.
	 *
	 * @return bool
	 */
	private function within_rate_limit() {
		$settings = Cuplora_Settings::get();
		$limit    = (int) $settings['rate_limit'];
		if ( $limit <= 0 ) {
			return true; // 0 = no limit.
		}
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key   = 'cuplora_rl_' . md5( $ip . wp_salt( 'nonce' ) );
		$count = (int) get_transient( $key );

		if ( $count >= $limit ) {
			return false;
		}

		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return true;
	}
}
