<?php
/**
 * Quiz questions and the product attributes they map to.
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

/**
 * Holds the quiz definition and the allowed values for each answer.
 */
final class Cuplora_Quiz {

	/**
	 * Allowed values for each product attribute stored in product meta.
	 *
	 * @return array<string, array<string, string>> Attribute key => ( value => label ).
	 */
	public static function attribute_options() {
		return array(
			'type'     => array(
				'coffee' => __( 'Coffee', 'cuplora' ),
				'tea'    => __( 'Tea', 'cuplora' ),
			),
			'flavor'   => array(
				'fruity'    => __( 'Fruity', 'cuplora' ),
				'chocolaty' => __( 'Chocolaty & nutty', 'cuplora' ),
				'floral'    => __( 'Floral', 'cuplora' ),
				'spicy'     => __( 'Spicy', 'cuplora' ),
				'earthy'    => __( 'Earthy & smoky', 'cuplora' ),
				'sweet'     => __( 'Sweet & caramel', 'cuplora' ),
			),
			'strength' => array(
				'mild'   => __( 'Mild', 'cuplora' ),
				'medium' => __( 'Medium', 'cuplora' ),
				'strong' => __( 'Strong', 'cuplora' ),
			),
			'caffeine' => array(
				'none'   => __( 'Caffeine-free', 'cuplora' ),
				'low'    => __( 'Low', 'cuplora' ),
				'medium' => __( 'Medium', 'cuplora' ),
				'high'   => __( 'High', 'cuplora' ),
			),
			'brew'     => array(
				'espresso'     => __( 'Espresso machine', 'cuplora' ),
				'filter'       => __( 'Filter / pour-over', 'cuplora' ),
				'french_press' => __( 'French press', 'cuplora' ),
				'cold_brew'    => __( 'Cold brew', 'cuplora' ),
				'loose_leaf'   => __( 'Loose-leaf teapot', 'cuplora' ),
				'tea_bag'      => __( 'Tea bags', 'cuplora' ),
			),
		);
	}

	/**
	 * Built-in questions with their default wording, before any change.
	 *
	 * Every question has an id, a label and options (value => label). The
	 * value "any" always means "no preference".
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function defaults() {
		$attr = self::attribute_options();

		$questions = array(
			array(
				'id'      => 'type',
				'label'   => __( 'What would you like to drink?', 'cuplora' ),
				'options' => array_merge( $attr['type'], array( 'any' => __( 'Surprise me', 'cuplora' ) ) ),
			),
			array(
				'id'      => 'flavor',
				'label'   => __( 'Which flavours do you enjoy most?', 'cuplora' ),
				'options' => array_merge( $attr['flavor'], array( 'any' => __( 'Not sure', 'cuplora' ) ) ),
			),
			array(
				'id'      => 'strength',
				'label'   => __( 'How strong do you like it?', 'cuplora' ),
				'options' => array_merge( $attr['strength'], array( 'any' => __( 'No preference', 'cuplora' ) ) ),
			),
			array(
				'id'      => 'caffeine',
				'label'   => __( 'How much caffeine?', 'cuplora' ),
				'options' => array_merge( $attr['caffeine'], array( 'any' => __( 'No preference', 'cuplora' ) ) ),
			),
			array(
				'id'      => 'brew',
				'label'   => __( 'How will you make it?', 'cuplora' ),
				'options' => array_merge( $attr['brew'], array( 'any' => __( 'Not sure', 'cuplora' ) ) ),
			),
			array(
				'id'      => 'budget',
				'label'   => __( 'What is your budget per pack?', 'cuplora' ),
				'options' => array(
					'low'  => __( 'Budget-friendly', 'cuplora' ),
					'mid'  => __( 'Mid-range', 'cuplora' ),
					'high' => __( 'Treat myself', 'cuplora' ),
					'any'  => __( 'Any price', 'cuplora' ),
				),
			),
		);

		return $questions;
	}

	/**
	 * Every question, with wording the shop owner changed in Settings → Quiz texts.
	 * Includes hidden questions.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function all() {
		/**
		 * Filters the quiz questions.
		 *
		 * Option values must stay within the keys of Cuplora_Quiz::attribute_options()
		 * (plus "any"), otherwise answers are rejected by the REST endpoint.
		 *
		 * @param array $questions Quiz questions.
		 */
		$questions = apply_filters( 'cuplora_quiz_questions', self::defaults() );
		$settings  = Cuplora_Settings::get();
		$texts     = $settings['texts'];

		foreach ( $questions as $i => $question ) {
			$id = $question['id'];
			if ( ! empty( $texts[ 'q_' . $id ] ) ) {
				$questions[ $i ]['label'] = $texts[ 'q_' . $id ];
			}
			foreach ( array_keys( $question['options'] ) as $value ) {
				if ( ! empty( $texts[ 'o_' . $id . '_' . $value ] ) ) {
					$questions[ $i ]['options'][ $value ] = $texts[ 'o_' . $id . '_' . $value ];
				}
			}
		}

		// The shop owner's own questions go before or after the built-in ones.
		$start = array();
		$end   = array();
		foreach ( self::custom() as $custom ) {
			if ( 'start' === $custom['position'] ) {
				$start[] = $custom;
			} else {
				$end[] = $custom;
			}
		}

		return array_merge( $start, $questions, $end );
	}

	/**
	 * The shop owner's own questions in quiz format.
	 *
	 * Each has id, label, options (value => label, plus "any"), position,
	 * custom = true and terms (value => product category/tag IDs).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function custom() {
		$out = array();
		foreach ( Cuplora_Settings::get()['custom_questions'] as $question ) {
			$options = array();
			$terms   = array();
			foreach ( $question['options'] as $option ) {
				$options[ $option['value'] ] = $option['label'];
				$terms[ $option['value'] ]   = $option['terms'];
			}
			if ( ! $options ) {
				continue;
			}
			$options['any'] = '' !== $question['any_label'] ? $question['any_label'] : __( 'No preference', 'cuplora' );

			$out[] = array(
				'id'       => $question['id'],
				'enabled'  => ! empty( $question['enabled'] ),
				'label'    => $question['label'],
				'options'  => $options,
				'position' => $question['position'],
				'custom'   => true,
				'terms'    => $terms,
			);
		}
		return $out;
	}

	/**
	 * Category/tag IDs for each answer of each custom question.
	 *
	 * @return array<string, array<string, int[]>> Question id => ( answer => term IDs ).
	 */
	public static function custom_terms() {
		$map = array();
		foreach ( self::custom() as $question ) {
			$map[ $question['id'] ] = $question['terms'];
		}
		return $map;
	}

	/**
	 * The questions shoppers see: all() without the ones hidden in Settings.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function questions() {
		$hidden = Cuplora_Settings::get()['hidden_questions'];
		return array_values(
			array_filter(
				self::all(),
				static function ( $question ) use ( $hidden ) {
					if ( ! empty( $question['custom'] ) ) {
						return ! empty( $question['enabled'] );
					}
					return ! in_array( $question['id'], $hidden, true );
				}
			)
		);
	}

	/**
	 * Allowed answer values per question id, used to validate REST input.
	 *
	 * @return array<string, string[]>
	 */
	public static function allowed_answers() {
		$allowed = array();
		$attr    = self::attribute_options();
		foreach ( self::questions() as $question ) {
			$id     = $question['id'];
			$values = array_keys( $question['options'] );
			if ( isset( $attr[ $id ] ) ) {
				$values = array_values( array_intersect( $values, array_merge( array_keys( $attr[ $id ] ), array( 'any' ) ) ) );
			}
			$allowed[ $id ] = $values;
		}
		return $allowed;
	}
}
