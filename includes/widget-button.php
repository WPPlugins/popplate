<?php
/**
 * "Popplate Button": an Elementor widget that opens a popup chosen from a list,
 * so nobody has to type "#popup-name" by hand.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Popplate_Button_Widget extends \Elementor\Widget_Base {

	public function get_name(): string {
		return 'popplate_button';
	}

	public function get_title(): string {
		return esc_html__( 'Popplate Button', 'popplate' );
	}

	public function get_icon(): string {
		return 'eicon-button';
	}

	public function get_categories(): array {
		return array( 'basic' );
	}

	public function get_keywords(): array {
		return array( 'popup', 'popplate', 'modal', 'button' );
	}

	protected function register_controls(): void {
		$options = array( '' => esc_html__( '— Select popup —', 'popplate' ) );
		foreach ( popplate_get_popups( false ) as $p ) {
			$options[ $p['name'] ] = $p['title'] . ' (#popup-' . $p['name'] . ')';
		}

		$this->start_controls_section(
			'content',
			array(
				'label' => esc_html__( 'Button', 'popplate' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'text',
			array(
				'label'   => esc_html__( 'Text', 'popplate' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => esc_html__( 'Open popup', 'popplate' ),
			)
		);
		$this->add_control(
			'popup',
			array(
				'label'       => esc_html__( 'Popup', 'popplate' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'options'     => $options,
				'default'     => '',
				'description' => esc_html__( 'Manage popups under Popplate > Popups.', 'popplate' ),
			)
		);
		$this->add_responsive_control(
			'button_align',
			array(
				'label'     => esc_html__( 'Alignment', 'popplate' ),
				'type'      => \Elementor\Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array(
						'title' => esc_html__( 'Left', 'popplate' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => esc_html__( 'Center', 'popplate' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => esc_html__( 'Right', 'popplate' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .popplate-button-wrap' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'style',
			array(
				'label' => esc_html__( 'Button', 'popplate' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography',
				'selector' => '{{WRAPPER}} .popplate-button',
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => esc_html__( 'Text color', 'popplate' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .popplate-button' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'background',
			array(
				'label'     => esc_html__( 'Background color', 'popplate' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .popplate-button' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'padding',
			array(
				'label'      => esc_html__( 'Padding', 'popplate' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array( '{{WRAPPER}} .popplate-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'radius',
			array(
				'label'      => esc_html__( 'Border radius', 'popplate' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .popplate-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	protected function render(): void {
		$s    = $this->get_settings_for_display();
		$name = popplate_clean_name( isset( $s['popup'] ) ? $s['popup'] : '' );
		$text = isset( $s['text'] ) ? $s['text'] : '';
		echo '<div class="popplate-button-wrap"><a class="popplate-button elementor-button" href="' . esc_attr( $name ? '#popup-' . $name : '#' ) . '">' . esc_html( $text ) . '</a></div>';
	}
}
