<?php

/**
 * Redux: Floating Elements — любые HTML-блоки (CPT html_blocks), закреплённые на экране.
 *
 * Повторитель хранит значения сгруппированно (group_values):
 * $opts['floating_elements_items'][<поле>][<номер элемента>].
 *
 * Имена: повторитель не должен быть началом id другого поля, а поля внутри него — иметь
 * приставку fe_: JS повторителя Redux ищет зависимые поля по началу id ([id^=…]) и иначе
 * прячет чужие поля (например, переключатель floating_elements_enabled).
 * Вывод на сайте — functions/floating-elements.php.
 *
 * Внутри повторителя Redux показывает значение по умолчанию вместо пустого
 * ('' или '0'), поэтому статус — кнопки со строками on/off, а числовые отступы
 * при сохранении приводятся к виду «0px» (см. codeweber_floating_elements_validate()).
 *
 * @package Codeweber
 */

defined('ABSPATH') || exit;

if (!function_exists('codeweber_floating_elements_html_block_options')) {
	/**
	 * Список опубликованных HTML-блоков для выбора в элементе.
	 * Запрос к базе — только в админке: на сайте список не нужен.
	 *
	 * @return array<string, string> ID блока => название.
	 */
	function codeweber_floating_elements_html_block_options() {
		$options = array('' => esc_html__('-- Select HTML Block --', 'codeweber'));

		if (!is_admin()) {
			return $options;
		}

		$posts = get_posts(array(
			'post_type'      => 'html_blocks',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		));

		foreach ($posts as $post) {
			$title = $post->post_title !== ''
				/* translators: %d: HTML block ID. */
				? $post->post_title : sprintf(esc_html__('(no title) #%d', 'codeweber'), $post->ID);
			$options[(string) $post->ID] = $title;
		}

		return $options;
	}
}

Redux::set_section(
	$opt_name,
	array(
		'title'            => esc_html__('Floating Elements', 'codeweber'),
		'id'               => 'floating-elements',
		'desc'             => esc_html__('Pin any HTML block to the screen. Each element has its own position, offsets and screen widths where it is shown. The content is created in Html Blocks.', 'codeweber'),
		'customizer_width' => '300px',
		'icon'             => 'el el-website',
		'fields'           => array(
			array(
				'id'      => 'floating_elements_enabled',
				'type'    => 'switch',
				'title'   => esc_html__('Enable Floating Elements', 'codeweber'),
				'default' => false,
			),
			array(
				'id'            => 'floating_elements_items',
				'type'          => 'repeater',
				'title'         => esc_html__('Elements', 'codeweber'),
				'subtitle'      => esc_html__('Each element shows one HTML block. Elements appear on the site only when Floating Elements are enabled.', 'codeweber'),
				'group_values'  => true,
				'item_name'     => esc_html__('Element', 'codeweber'),
				'bind_title'    => 'fe_html_block',
				'panels_closed' => true,
				'limit'         => 10,
				'default'       => array(),
				// Без 'required': скрытый при загрузке повторитель Redux не показывает обратно
				// после включения переключателя (только после сохранения и перезагрузки).
				'fields'        => array(
					array(
						'id'      => 'fe_status',
						'type'    => 'button_set',
						'title'   => esc_html__('Status', 'codeweber'),
						'options' => array(
							'on'  => esc_html__('Shown', 'codeweber'),
							'off' => esc_html__('Hidden', 'codeweber'),
						),
						'default' => 'on',
					),
					array(
						'id'       => 'fe_html_block',
						'type'     => 'select',
						'title'    => esc_html__('HTML Block', 'codeweber'),
						'subtitle' => esc_html__('Content of the element. Blocks are created and edited in Html Blocks.', 'codeweber'),
						'options'  => codeweber_floating_elements_html_block_options(),
						'default'  => '',
					),
					array(
						'id'      => 'fe_position',
						'type'    => 'select',
						'title'   => esc_html_x('Position', 'floating element', 'codeweber'),
						'options' => array(
							'bottom-right'  => esc_html_x('Bottom right', 'floating element', 'codeweber'),
							'bottom-left'   => esc_html_x('Bottom left', 'floating element', 'codeweber'),
							'bottom-center' => esc_html_x('Bottom center', 'floating element', 'codeweber'),
							'top-right'     => esc_html_x('Top right', 'floating element', 'codeweber'),
							'top-left'      => esc_html_x('Top left', 'floating element', 'codeweber'),
							'top-center'    => esc_html_x('Top center', 'floating element', 'codeweber'),
							'middle-right'  => esc_html_x('Middle right', 'floating element', 'codeweber'),
							'middle-left'   => esc_html_x('Middle left', 'floating element', 'codeweber'),
						),
						'default' => 'bottom-right',
					),
					array(
						'id'       => 'fe_screens',
						'type'     => 'checkbox',
						'title'    => esc_html__('Show on screens', 'codeweber'),
						'subtitle' => esc_html__('Uncheck the screen widths where the element must be hidden.', 'codeweber'),
						'options'  => array(
							'xs'  => esc_html__('Phones: < 576px', 'codeweber'),
							'sm'  => esc_html__('Large phones: 576–767px', 'codeweber'),
							'md'  => esc_html__('Tablets: 768–991px', 'codeweber'),
							'lg'  => esc_html__('Small laptops: 992–1199px', 'codeweber'),
							'xl'  => esc_html__('Laptops: 1200–1399px', 'codeweber'),
							'xxl' => esc_html__('Large screens: ≥ 1400px', 'codeweber'),
						),
						'default'  => array(
							'xs'  => '1',
							'sm'  => '1',
							'md'  => '1',
							'lg'  => '1',
							'xl'  => '1',
							'xxl' => '1',
						),
					),
					array(
						'id'       => 'fe_offset_x_desktop',
						'type'     => 'text',
						'title'    => esc_html__('Desktop (≥ 992px): horizontal offset', 'codeweber'),
						'subtitle' => esc_html__('Distance from the side edge of the screen, e.g. 30px. Not used for the top and bottom center positions.', 'codeweber'),
						'default'  => '30px',
					),
					array(
						'id'       => 'fe_offset_y_desktop',
						'type'     => 'text',
						'title'    => esc_html__('Desktop (≥ 992px): vertical offset', 'codeweber'),
						'subtitle' => esc_html__('Distance from the top or bottom edge of the screen, e.g. 30px. Not used for the middle positions.', 'codeweber'),
						'default'  => '30px',
					),
					array(
						'id'      => 'fe_offset_x_tablet',
						'type'    => 'text',
						'title'   => esc_html__('Tablet (768–991px): horizontal offset', 'codeweber'),
						'default' => '20px',
					),
					array(
						'id'      => 'fe_offset_y_tablet',
						'type'    => 'text',
						'title'   => esc_html__('Tablet (768–991px): vertical offset', 'codeweber'),
						'default' => '20px',
					),
					array(
						'id'      => 'fe_offset_x_mobile',
						'type'    => 'text',
						'title'   => esc_html__('Mobile (< 768px): horizontal offset', 'codeweber'),
						'default' => '15px',
					),
					array(
						'id'      => 'fe_offset_y_mobile',
						'type'    => 'text',
						'title'   => esc_html__('Mobile (< 768px): vertical offset', 'codeweber'),
						'default' => '15px',
					),
					array(
						'id'       => 'fe_width',
						'type'     => 'text',
						'title'    => esc_html__('Width', 'codeweber'),
						'subtitle' => esc_html__('auto, 320px, 100%… Default: auto.', 'codeweber'),
						'default'  => 'auto',
					),
					array(
						'id'       => 'fe_z_index',
						'type'     => 'text',
						'title'    => esc_html__('Z-Index', 'codeweber'),
						'subtitle' => esc_html__('Higher values appear on top. Default: 999 — below the sticky header, the mobile menu and modal windows.', 'codeweber'),
						'default'  => '999',
					),
					array(
						'id'       => 'fe_css_class',
						'type'     => 'text',
						'title'    => esc_html__('Additional CSS Classes', 'codeweber'),
						'subtitle' => esc_html__('Separated by spaces, e.g. shadow-lg rounded.', 'codeweber'),
						'default'  => '',
					),
				),
			),
		),
	)
);

/*
 * Нормализация значений при сохранении. 'redux/options/{opt_name}/validate' — это action,
 * массив настроек передаётся по ссылке: менять его нужно через &$plugin_options.
 */
add_action('redux/options/' . $opt_name . '/validate', 'codeweber_floating_elements_validate', 10, 1);

if (!function_exists('codeweber_floating_elements_validate')) {
	/**
	 * Приводит отступы, ширину, z-index и классы элементов к допустимому виду.
	 * Число без единиц получает «px»: «0» → «0px» (пустое и «0» Redux заменил бы значением по умолчанию).
	 *
	 * @param array $plugin_options Настройки темы (по ссылке).
	 */
	function codeweber_floating_elements_validate(&$plugin_options) {
		if (empty($plugin_options['floating_elements_items']) || !is_array($plugin_options['floating_elements_items'])) {
			return;
		}
		if (!function_exists('codeweber_floating_elements_sanitize_length')) {
			return;
		}

		$elements = &$plugin_options['floating_elements_items'];

		$lengths = array('fe_offset_x_desktop', 'fe_offset_y_desktop', 'fe_offset_x_tablet', 'fe_offset_y_tablet', 'fe_offset_x_mobile', 'fe_offset_y_mobile', 'fe_width');
		foreach ($lengths as $key) {
			if (empty($elements[$key]) || !is_array($elements[$key])) {
				continue;
			}
			foreach ($elements[$key] as $i => $value) {
				$elements[$key][$i] = codeweber_floating_elements_sanitize_length($value, $key === 'fe_width');
			}
		}

		if (!empty($elements['fe_z_index']) && is_array($elements['fe_z_index'])) {
			foreach ($elements['fe_z_index'] as $i => $value) {
				$value                   = trim((string) $value);
				$elements['fe_z_index'][$i] = preg_match('/^\d+$/', $value) ? (string) min(99999, (int) $value) : '';
			}
		}

		if (!empty($elements['fe_css_class']) && is_array($elements['fe_css_class'])) {
			foreach ($elements['fe_css_class'] as $i => $value) {
				$elements['fe_css_class'][$i] = codeweber_floating_elements_sanitize_classes($value);
			}
		}

		unset($elements);
	}
}
