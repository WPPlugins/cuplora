<?php
/**
 * Elementor widget: Cuplora Advisor.
 *
 * Loaded only from Cuplora_Elementor::register_widget(), when Elementor is active.
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

/**
 * The coffee & tea quiz as an Elementor widget, with full style controls.
 */
class Cuplora_Elementor_Widget extends Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'cuplora_advisor';
	}

	/**
	 * Panel title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Cuplora Advisor', 'cuplora' );
	}

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-favorite';
	}

	/**
	 * Panel categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'cuplora', 'woocommerce-elements' );
	}

	/**
	 * Search keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'cuplora', 'quiz', 'coffee', 'tea', 'advisor', 'recommendation', 'product finder' );
	}

	/**
	 * Script handles.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'cuplora-advisor' );
	}

	/**
	 * Style handles.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'cuplora-advisor' );
	}

	/**
	 * Registers all controls.
	 */
	protected function register_controls() {
		$this->content_controls();
		$this->box_style_controls();
		$this->header_style_controls();
		$this->question_style_controls();
		$this->option_style_controls();
		$this->card_style_controls();
		$this->button_style_controls();
	}

	/**
	 * Content tab.
	 */
	private function content_controls() {
		$settings = Cuplora_Settings::get();

		$this->start_controls_section(
			'section_content',
			array( 'label' => __( 'Content', 'cuplora' ) )
		);

		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'cuplora' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => $settings['title'],
				'description' => __( 'Leave empty to use the title from Cuplora → Settings.', 'cuplora' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'intro',
			array(
				'label'       => __( 'Intro text', 'cuplora' ),
				'type'        => Controls_Manager::TEXTAREA,
				'placeholder' => $settings['intro'],
				'rows'        => 3,
			)
		);

		$this->add_control(
			'badge',
			array(
				'label'       => __( 'Badge text', 'cuplora' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Coffee & tea advisor', 'cuplora' ),
			)
		);

		foreach ( array(
			'show_badge'    => __( 'Show badge', 'cuplora' ),
			'show_title'    => __( 'Show title', 'cuplora' ),
			'show_intro'    => __( 'Show intro text', 'cuplora' ),
			'show_progress' => __( 'Show progress bar', 'cuplora' ),
			'show_icons'    => __( 'Show answer icons', 'cuplora' ),
		) as $key => $label ) {
			$this->add_control(
				$key,
				array(
					'label'        => $label,
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => 'yes',
					'default'      => 'yes',
				)
			);
		}

		$this->end_controls_section();

		$this->start_controls_section(
			'section_texts',
			array( 'label' => __( 'Button & message texts', 'cuplora' ) )
		);

		$this->add_control(
			'texts_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Leave empty to use the texts from Cuplora → Settings → Quiz texts. Questions and answers are edited there too, so every page stays the same.', 'cuplora' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		foreach ( Cuplora_Frontend::ui_strings() as $key => $current ) {
			$labels = Cuplora_Frontend::ui_defaults();
			$this->add_control(
				'text_' . $key,
				array(
					'label'       => $labels[ $key ]['label'],
					'type'        => Controls_Manager::TEXT,
					'placeholder' => $current,
					'label_block' => true,
				)
			);
		}

		$this->end_controls_section();

		$this->start_controls_section(
			'section_layout',
			array( 'label' => __( 'Layout', 'cuplora' ) )
		);

		$this->add_control(
			'style_preset',
			array(
				'label'   => __( 'Style', 'cuplora' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'card',
				'options' => array(
					'card'    => __( 'Card', 'cuplora' ),
					'minimal' => __( 'Minimal (no box)', 'cuplora' ),
					'dark'    => __( 'Dark', 'cuplora' ),
				),
			)
		);

		$this->add_control(
			'icon_style',
			array(
				'label'   => __( 'Answer icons', 'cuplora' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''      => __( 'Same as Cuplora settings', 'cuplora' ),
					'line'  => __( 'Line icons', 'cuplora' ),
					'emoji' => __( 'Emoji', 'cuplora' ),
					'none'  => __( 'No icons', 'cuplora' ),
				),
			)
		);

		$this->add_control(
			'align',
			array(
				'label'   => __( 'Alignment', 'cuplora' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'left',
				'toggle'  => false,
				'options' => array(
					'left'   => array(
						'title' => __( 'Left', 'cuplora' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Center', 'cuplora' ),
						'icon'  => 'eicon-text-align-center',
					),
				),
			)
		);

		$this->add_control(
			'columns',
			array(
				'label'   => __( 'Result columns', 'cuplora' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''  => __( 'Same as Cuplora settings', 'cuplora' ),
					'1' => '1',
					'2' => '2',
					'3' => '3',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style: container.
	 */
	private function box_style_controls() {
		$this->start_controls_section(
			'section_style_box',
			array(
				'label' => __( 'Box & colours', 'cuplora' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'accent',
			array(
				'label'       => __( 'Accent colour', 'cuplora' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'Used for buttons, progress and highlights.', 'cuplora' ),
				'selectors'   => array( '{{WRAPPER}} .cuplora-advisor' => '--cuplora-accent: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'accent_text',
			array(
				'label'     => __( 'Text on accent', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cuplora-advisor' => '--cuplora-accent-contrast: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'box_bg',
			array(
				'label'     => __( 'Background', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cuplora-advisor' => '--cuplora-bg: {{VALUE}}; background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'box_text',
			array(
				'label'     => __( 'Text colour', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cuplora-advisor' => '--cuplora-text: {{VALUE}}; color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'box_width',
			array(
				'label'      => __( 'Max width', 'cuplora' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 320,
						'max' => 1600,
					),
					'%'  => array(
						'min' => 30,
						'max' => 100,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .cuplora-advisor' => '--cuplora-max-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'box_padding',
			array(
				'label'      => __( 'Padding', 'cuplora' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array( '{{WRAPPER}} .cuplora-advisor' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'box_radius',
			array(
				'label'     => __( 'Corner radius', 'cuplora' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 0,
						'max' => 48,
					),
				),
				'selectors' => array( '{{WRAPPER}} .cuplora-advisor' => '--cuplora-radius: {{SIZE}}px;' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} .cuplora-advisor',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .cuplora-advisor',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style: badge, title, intro.
	 */
	private function header_style_controls() {
		$this->start_controls_section(
			'section_style_header',
			array(
				'label' => __( 'Header', 'cuplora' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'badge_heading',
			array(
				'label' => __( 'Badge', 'cuplora' ),
				'type'  => Controls_Manager::HEADING,
			)
		);
		$this->add_control(
			'badge_color',
			array(
				'label'     => __( 'Text colour', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cuplora-badge' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'badge_bg',
			array(
				'label'     => __( 'Background', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cuplora-badge' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'title_heading',
			array(
				'label'     => __( 'Title', 'cuplora' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Colour', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cuplora-title' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .cuplora-title',
			)
		);

		$this->add_control(
			'intro_heading',
			array(
				'label'     => __( 'Intro text', 'cuplora' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->add_control(
			'intro_color',
			array(
				'label'     => __( 'Colour', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cuplora-intro' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'intro_typography',
				'selector' => '{{WRAPPER}} .cuplora-intro',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style: question text and progress.
	 */
	private function question_style_controls() {
		$this->start_controls_section(
			'section_style_question',
			array(
				'label' => __( 'Questions & progress', 'cuplora' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'question_color',
			array(
				'label'     => __( 'Question colour', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cuplora-question' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'question_typography',
				'selector' => '{{WRAPPER}} .cuplora-question',
			)
		);
		$this->add_control(
			'progress_color',
			array(
				'label'     => __( 'Progress bar', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .cuplora-progress span' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'progress_track',
			array(
				'label'     => __( 'Progress track', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cuplora-progress' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'progress_text',
			array(
				'label'     => __( 'Progress text', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cuplora-step-head' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style: answer buttons.
	 */
	private function option_style_controls() {
		$this->start_controls_section(
			'section_style_options',
			array(
				'label' => __( 'Answer buttons', 'cuplora' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'option_typography',
				'selector' => '{{WRAPPER}} .cuplora-advisor .cuplora-option',
			)
		);

		$this->add_responsive_control(
			'option_min_width',
			array(
				'label'     => __( 'Button min width', 'cuplora' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 100,
						'max' => 400,
					),
				),
				'selectors' => array( '{{WRAPPER}} .cuplora-options' => 'grid-template-columns: repeat(auto-fill, minmax({{SIZE}}px, 1fr));' ),
			)
		);

		$this->add_responsive_control(
			'option_padding',
			array(
				'label'      => __( 'Padding', 'cuplora' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .cuplora-advisor .cuplora-option' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'option_radius',
			array(
				'label'     => __( 'Corner radius', 'cuplora' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'selectors' => array( '{{WRAPPER}} .cuplora-advisor' => '--cuplora-option-radius: {{SIZE}}px;' ),
			)
		);

		$this->start_controls_tabs( 'option_tabs' );

		$states = array(
			'normal'   => array( __( 'Normal', 'cuplora' ), '{{WRAPPER}} .cuplora-advisor .cuplora-option' ),
			'hover'    => array( __( 'Hover', 'cuplora' ), '{{WRAPPER}} .cuplora-advisor .cuplora-option:hover' ),
			'selected' => array( __( 'Selected', 'cuplora' ), '{{WRAPPER}} .cuplora-advisor .cuplora-option[aria-pressed="true"]' ),
		);

		foreach ( $states as $state => $data ) {
			$this->start_controls_tab( 'option_tab_' . $state, array( 'label' => $data[0] ) );

			$this->add_control(
				'option_color_' . $state,
				array(
					'label'     => __( 'Text colour', 'cuplora' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $data[1] => 'color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				'option_bg_' . $state,
				array(
					'label'     => __( 'Background', 'cuplora' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $data[1] => 'background-color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				'option_border_' . $state,
				array(
					'label'     => __( 'Border colour', 'cuplora' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $data[1] => 'border-color: {{VALUE}};' ),
				)
			);

			$this->end_controls_tab();
		}

		$this->end_controls_tabs();

		$this->add_control(
			'option_icon_color',
			array(
				'label'     => __( 'Icon colour', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .cuplora-option-icon' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'option_icon_bg',
			array(
				'label'     => __( 'Icon background', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cuplora-option-icon' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style: result cards.
	 */
	private function card_style_controls() {
		$this->start_controls_section(
			'section_style_cards',
			array(
				'label' => __( 'Result cards', 'cuplora' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Background', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cuplora-advisor .cuplora-card' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'card_border',
			array(
				'label'     => __( 'Border colour', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cuplora-advisor .cuplora-card' => 'border-color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'card_gap',
			array(
				'label'     => __( 'Gap between cards', 'cuplora' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 0,
						'max' => 48,
					),
				),
				'selectors' => array( '{{WRAPPER}} .cuplora-advisor' => '--cuplora-gap: {{SIZE}}px;' ),
			)
		);

		$this->add_control(
			'card_name_heading',
			array(
				'label'     => __( 'Product name', 'cuplora' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->add_control(
			'card_name_color',
			array(
				'label'     => __( 'Colour', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cuplora-advisor .cuplora-card-name' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'card_name_typography',
				'selector' => '{{WRAPPER}} .cuplora-advisor .cuplora-card-name',
			)
		);

		$this->add_control(
			'card_price_color',
			array(
				'label'     => __( 'Price colour', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .cuplora-card-price' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'card_reason_heading',
			array(
				'label'     => __( 'Reason box', 'cuplora' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->add_control(
			'card_reason_color',
			array(
				'label'     => __( 'Text colour', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cuplora-advisor .cuplora-card-reason' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'card_reason_bg',
			array(
				'label'     => __( 'Background', 'cuplora' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cuplora-advisor .cuplora-card-reason' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'card_reason_typography',
				'selector' => '{{WRAPPER}} .cuplora-advisor .cuplora-card-reason',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style: Add to cart button.
	 */
	private function button_style_controls() {
		$this->start_controls_section(
			'section_style_button',
			array(
				'label' => __( 'Add to cart button', 'cuplora' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .cuplora-advisor .cuplora-button',
			)
		);

		$this->add_control(
			'button_radius',
			array(
				'label'     => __( 'Corner radius', 'cuplora' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'selectors' => array( '{{WRAPPER}} .cuplora-advisor .cuplora-button' => 'border-radius: {{SIZE}}px;' ),
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		foreach ( array(
			'normal' => array( __( 'Normal', 'cuplora' ), '{{WRAPPER}} .cuplora-advisor .cuplora-button' ),
			'hover'  => array( __( 'Hover', 'cuplora' ), '{{WRAPPER}} .cuplora-advisor .cuplora-button:hover' ),
		) as $state => $data ) {
			$this->start_controls_tab( 'button_tab_' . $state, array( 'label' => $data[0] ) );
			$this->add_control(
				'button_color_' . $state,
				array(
					'label'     => __( 'Text colour', 'cuplora' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $data[1] => 'color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				'button_bg_' . $state,
				array(
					'label'     => __( 'Background', 'cuplora' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $data[1] => 'background-color: {{VALUE}}; filter: none;' ),
				)
			);
			$this->end_controls_tab();
		}

		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	/**
	 * Front-end and editor output.
	 */
	protected function render() {
		$s        = $this->get_settings_for_display();
		$defaults = Cuplora_Frontend::default_args();
		$plugin   = \Elementor\Plugin::$instance;
		$preview  = ( isset( $plugin->editor ) && $plugin->editor->is_edit_mode() ) || ( isset( $plugin->preview ) && $plugin->preview->is_preview_mode() );

		$args = array(
			'title'         => '' !== (string) $s['title'] ? $s['title'] : $defaults['title'],
			'intro'         => '' !== (string) $s['intro'] ? $s['intro'] : $defaults['intro'],
			'badge'         => '' !== (string) $s['badge'] ? $s['badge'] : $defaults['badge'],
			// Let Elementor's accent control win when it is set.
			'accent'        => empty( $s['accent'] ) ? $defaults['accent'] : '',
			'style'         => $s['style_preset'],
			'align'         => $s['align'],
			'columns'       => '' !== (string) $s['columns'] ? (int) $s['columns'] : $defaults['columns'],
			'show_badge'    => 'yes' === $s['show_badge'],
			'show_title'    => 'yes' === $s['show_title'],
			'show_intro'    => 'yes' === $s['show_intro'],
			'show_progress' => 'yes' === $s['show_progress'],
			'show_icons'    => 'yes' === $s['show_icons'],
			'icon_style'    => isset( $s['icon_style'] ) ? (string) $s['icon_style'] : '',
			'texts'         => array(),
		);

		foreach ( array_keys( Cuplora_Frontend::ui_defaults() ) as $key ) {
			if ( isset( $s[ 'text_' . $key ] ) && '' !== trim( (string) $s[ 'text_' . $key ] ) ) {
				$args['texts'][ $key ] = $s[ 'text_' . $key ];
			}
		}

		// All parts of the markup are escaped inside Cuplora_Frontend::render().
		echo Cuplora_Frontend::render( $args, $preview ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
