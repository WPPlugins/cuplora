<?php
/**
 * AI access through the WordPress AI Client (Settings → Connectors).
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sends prompts through the WordPress AI Client and returns decoded JSON.
 *
 * Cuplora never stores API keys and never contacts an AI provider itself.
 * The provider and its key are chosen by the site owner under
 * Settings → Connectors, and requests are only sent when the owner has
 * turned on "Use AI" in Cuplora's settings.
 */
final class Cuplora_AI {

	/**
	 * Whether the WordPress AI Client (Settings → Connectors) can generate text.
	 *
	 * @return bool
	 */
	public static function available() {
		if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
			return false;
		}
		try {
			return (bool) wp_ai_client_prompt( 'ping' )->is_supported_for_text_generation();
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * Human-readable description of the connection.
	 *
	 * @return string
	 */
	public static function source_label() {
		return self::available()
			? __( 'Connected through WordPress Connectors', 'cuplora' )
			: __( 'Not connected', 'cuplora' );
	}

	/**
	 * Sends a prompt and returns the decoded JSON reply.
	 *
	 * @param string $system System instruction.
	 * @param string $prompt User prompt.
	 * @param array  $schema JSON schema of the expected reply.
	 * @return array|WP_Error
	 */
	public static function generate_json( $system, $prompt, array $schema ) {
		if ( ! self::available() ) {
			return new WP_Error( 'cuplora_ai_off', __( 'No AI connection is set up.', 'cuplora' ) );
		}

		try {
			$text = wp_ai_client_prompt( $prompt )
				->using_system_instruction( $system )
				->as_json_response( $schema )
				->generate_text();
		} catch ( \Throwable $e ) {
			return new WP_Error( 'cuplora_ai', $e->getMessage() );
		}

		if ( is_wp_error( $text ) ) {
			return $text;
		}

		$data = self::decode( (string) $text );
		if ( null === $data ) {
			return new WP_Error( 'cuplora_ai_json', __( 'The AI reply was not valid JSON.', 'cuplora' ) );
		}
		return $data;
	}

	/**
	 * Small request to check that the connection works.
	 *
	 * @return true|WP_Error
	 */
	public static function test() {
		$result = self::generate_json(
			'You are a connection test.',
			'Return the JSON object {"ok": true}.',
			array(
				'type'       => 'object',
				'properties' => array( 'ok' => array( 'type' => 'boolean' ) ),
				'required'   => array( 'ok' ),
			)
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return empty( $result['ok'] ) ? new WP_Error( 'cuplora_ai_test', __( 'The provider answered, but not as expected.', 'cuplora' ) ) : true;
	}

	/**
	 * Decodes JSON, tolerating code fences or text around the object.
	 *
	 * @param string $text Raw text.
	 * @return array|null
	 */
	private static function decode( $text ) {
		$data = json_decode( $text, true );
		if ( is_array( $data ) ) {
			return $data;
		}
		$start = strpos( $text, '{' );
		$end   = strrpos( $text, '}' );
		if ( false === $start || false === $end || $end <= $start ) {
			return null;
		}
		$data = json_decode( substr( $text, $start, $end - $start + 1 ), true );
		return is_array( $data ) ? $data : null;
	}
}
