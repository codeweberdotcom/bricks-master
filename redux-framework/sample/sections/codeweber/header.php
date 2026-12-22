<?php

/**
 * Redux Framework header config.
 * For full documentation, please visit: https://devs.redux.io/
 *
 * @package Redux Framework
 */

defined('ABSPATH') || exit;

// Путь к файлу colors.json
$colors_file = get_template_directory() . '/components/colors.json';

// Инициализируем переменные по умолчанию
$color_options = array();
$soft_color_options = array();

// Проверяем, существует ли файл
if (file_exists($colors_file)) {
	// Загружаем содержимое файла и декодируем его в массив
	$colors_data = json_decode(file_get_contents($colors_file), true);

	// Проверяем, успешно ли декодирован JSON
	if ($colors_data && is_array($colors_data)) {
		// Преобразуем массив цветов в формат для Redux
		foreach ($colors_data as $color) {
			$color_options[$color['value']] = esc_html__($color['label'], 'codeweber');
		}
		foreach ($colors_data as $color) {
			$soft_color_options['soft-'. $color['value']] = esc_html__('Soft-'. $color['label'], 'codeweber');
		}
	}
}

// Проверка наличия записей типа "header"
$header_posts = get_posts(array(
	'post_type'      => 'header',
	'posts_per_page' => 1, // Проверяем только наличие хотя бы одной записи
));

$no_headers_message = '';
if (empty($header_posts)) {
	// Если записей нет, выводим сообщение с предложением создать новый "Custom Header"
	$no_headers_message = sprintf(
		esc_html__('No custom headers found. You can create one by visiting the following link: %s', 'codeweber'),
		'<a href="' . esc_url(admin_url('edit.php?post_type=header')) . '" target="_blank">' . esc_html__('Create Custom Header', 'codeweber') . '</a>'
	);
}

// Родительская секция "Настройки Хедер" (без полей, только контейнер для дочерних пунктов)
Redux::set_section(
	$opt_name,
	array(
		'title'            => esc_html__("Settings Header", "codeweber"),
		'id'               => 'header',
		'customizer_width' => '300px',
		'icon'             => 'el el-home',
		'fields'           => array(),
	)
);

// Дочерняя подсекция: Хедер
Redux::set_section(
	$opt_name,
	array(
		'title'            => esc_html__('Header', 'codeweber'),
		'id'               => 'header-main',
		'subsection'       => true,
		'fields'           => array(
			// Выбор типа Header
			array(
				'id'       => 'global-header-type',
				'type'     => 'button_set',
				'title'    => esc_html__('Select Header Type', 'codeweber'),
				'options'  => array(
					'1' => esc_html__('Base', 'codeweber'),
					'2' => esc_html__('Custom', 'codeweber'),
				),
				'default'  => '1',
			),

			array(
				'id'       => 'header-rounded',
				'type'     => 'button_set',
				'title'    => esc_html__('Header rounded', 'codeweber'),
				'options'  => array(
					'1' => esc_html__('rounded', 'codeweber'),
					'2' => esc_html__('rounded-pill', 'codeweber'),
					'3' => esc_html__('none', 'codeweber'),
				),
				'default'  => '1',
				'required' => array('global-header-type', '=', '1'),
			),

			// Custom Header List
			array(
				'id'       => 'custom-header',
				'type'     => 'select',
				'title'    => esc_html__('Select Custom Header', 'codeweber'),
				'data'     => 'posts',
				'args'     => array(
					'post_type' => 'header',
					'posts_per_page' => -1,
				),
				'required' => array('global-header-type', '=', '2'),
				'desc'     => $no_headers_message,
			),

			array(
				'id'       => 'header-color-text',
				'type'     => 'button_set',
				'title'    => esc_html__('Header text color', 'codeweber'),
				'options'  => array(
					'1' =>  esc_html__('Dark', 'codeweber'),
					'2' =>  esc_html__('Light', 'codeweber'),
				),
				'default'  => '1',
				'required' => array('global-header-type', '=', '1'),
			),

			// Выбор типа фона
			array(
				'id'       => 'header-background',
				'type'     => 'button_set',
				'title'    => esc_html__('Select type Header background', 'codeweber'),
				'options'  => array(
					'1' => esc_html__('Solid-Color', 'codeweber'),
					'2' => esc_html__('Soft-Color', 'codeweber'),
					'3' => esc_html__('Transparent', 'codeweber'),
				),
				'default'  => '1',
				'required' => array('global-header-type', '=', '1'),
			),

			// Выбор Solid-Color с динамическими цветами
			array(
				'id'       => 'solid-color-header',
				'type'     => 'select',
				'title'    => esc_html__('Select Header Background Solid Color', 'codeweber'),
				'options'  => $color_options,
				'default'  => 'light',
				'required' => array(
					array('header-background', '=', '1'),
					array('global-header-type', '=', '1')
				),
			),

			// Выбор Soft-Color
			array(
				'id'       => 'soft-color-header',
				'type'     => 'select',
				'title'    => esc_html__('Select Header Background Soft Color', 'codeweber'),
				'options'  => $soft_color_options,
				'default'  => 'soft-red',
				'required' => array(
					array('header-background', '=', '2'),
					array('global-header-type', '=', '1')
				),
			),

			// Base Header Models
			array(
				'id'       => 'global-header-model',
				'type'     => 'image_select',
				'title'    => esc_html__('Base Header Models', 'codeweber'),
				'options'  => array(
					'1' => array(
						'title' => esc_html__('Header Type 1', 'codeweber'),
						'img'   => get_template_directory_uri() . '/redux-framework/sample/patterns/header_1.jpg',
						'class' => 'header_viewport',
					),
					'2' => array(
						'title' => esc_html__('Header Type 2', 'codeweber'),
						'img'   => get_template_directory_uri() . '/redux-framework/sample/patterns/header_3.jpg',
						'class' => 'header_viewport',
					),
					'3' => array(
						'title' => esc_html__('Header Type 3', 'codeweber'),
						'img'   => get_template_directory_uri() . '/redux-framework/sample/patterns/header_5.jpg',
						'class' => 'header_viewport',
					),
					'4' => array(
						'title' => esc_html__('Header Type 4', 'codeweber'),
						'img'   => get_template_directory_uri() . '/redux-framework/sample/patterns/header_6.jpg',
						'class' => 'header_viewport',
					),
					'5' => array(
						'title' => esc_html__('Header Type 5', 'codeweber'),
						'img'   => get_template_directory_uri() . '/redux-framework/sample/patterns/header_2.jpg',
						'class' => 'header_viewport',
					),
					'6' => array(
						'title' => esc_html__('Header Type 6', 'codeweber'),
						'img'   => get_template_directory_uri() . '/redux-framework/sample/patterns/header_8.jpg',
						'class' => 'header_viewport',
					),
					'7' => array(
						'title' => esc_html__('Header Type 7', 'codeweber'),
						'img'   => get_template_directory_uri() . '/redux-framework/sample/patterns/header_4.jpg',
						'class' => 'header_viewport',
					),
					'8' => array(
						'title' => esc_html__('Header Type 8', 'codeweber'),
						'img'   => get_template_directory_uri() . '/redux-framework/sample/patterns/header_7.jpg',
						'class' => 'header_viewport',
					),
				),
				'default'  => '1',
				'required' => array('global-header-type', '=', '1'),
			),
		),
	)
);

// Дочерняя подсекция: Мобильное меню
Redux::set_section(
	$opt_name,
	array(
		'title'            => esc_html__('Mobile Menu', 'codeweber'),
		'id'               => 'header-mobile',
		'subsection'       => true,
		'fields'           => array(
			array(
				'id'       => 'header-menu-breakpoint',
				'type'     => 'button_set',
				'title'    => esc_html__('Mobile Menu Breakpoint', 'codeweber'),
				'subtitle' => esc_html__('Below this screen width the main menu collapses into the hamburger button.', 'codeweber'),
				'desc'     => esc_html__('Default: 992px. Choose a wider value if the menu items do not fit on tablets and small laptops.', 'codeweber'),
				'options'  => array(
					'lg'  => esc_html__('992px (lg)', 'codeweber'),
					'xl'  => esc_html__('1200px (xl)', 'codeweber'),
					'xxl' => esc_html__('1400px (xxl)', 'codeweber'),
				),
				'default'  => 'lg',
				'required' => array('global-header-type', '=', '1'),
			),

			array(
				'id'       => 'social-icon-type-mobile-menu',
				'type'     => 'button_set',
				'title'    => esc_html__('Social Icon Type Mobile Menu', 'codeweber'),
				'options'  => array(
					'1' => esc_html__('Type 1', 'codeweber'),
					'2' => esc_html__('Type 2', 'codeweber'),
					'3' => esc_html__('Type 3', 'codeweber'),
					'4' => esc_html__('Type 4', 'codeweber'),
					'5' => esc_html__('Type 5', 'codeweber'),
					'6' => esc_html__('Type 6', 'codeweber'),
					'7' => esc_html__('Type 7', 'codeweber'),
					'8' => esc_html__('Type 8', 'codeweber'),
					'9' => esc_html__('Type 9', 'codeweber'),
				),
				'default'  => '1',
				'required' => array('global-header-type', '=', '1'),
			),

			array(
				'id'       => 'social-button-style-mobile-menu',
				'type'     => 'button_set',
				'title'    => esc_html__('Social Button Style', 'codeweber'),
				'options'  => array(
					'circle' => esc_html__('Circle', 'codeweber'),
					'block'  => esc_html__('Block', 'codeweber'),
				),
				'default'  => 'circle',
				'required' => array('global-header-type', '=', '1'),
			),

			array(
				'id'       => 'social-button-size-mobile-menu',
				'type'     => 'button_set',
				'title'    => esc_html__('Social Button Size', 'codeweber'),
				'options'  => array(
					'sm' => esc_html__('Small', 'codeweber'),
					'md' => esc_html__('Medium', 'codeweber'),
					'lg' => esc_html__('Large', 'codeweber'),
				),
				'default'  => 'md',
				'required' => array('global-header-type', '=', '1'),
			),

			array(
				'id'       => 'mobile-menu-background',
				'type'     => 'button_set',
				'title'    => esc_html__('Mobile Menu Background', 'codeweber'),
				'options'  => array(
					'1' => esc_html__('Dark', 'codeweber'),
					'2' => esc_html__('Light', 'codeweber'),
				),
				'default'  => '1',
				'required' => array('global-header-type', '=', '1'),
			),
		),
	)
);

// Дочерняя подсекция: Боковое Дополнительное Меню (Offcanvas Right)
Redux::set_section(
	$opt_name,
	array(
		'title'            => esc_html__('Offcanvas Right Menu', 'codeweber'),
		'id'               => 'header-offcanvas',
		'subsection'       => true,
		'fields'           => array(
			array(
				'id'       => 'global-header-offcanvas-right',
				'type'     => 'switch',
				'title'    => esc_html__('Offcanvas Right Menu', 'codeweber'),
				'default'  => 1,
				'required' => array('global-header-type', '=', '1'),
			),

			array(
				'id'       => 'social-icon-type',
				'type'     => 'button_set',
				'title'    => esc_html__('Social Icon Type', 'codeweber'),
				'options'  => array(
					'1' => esc_html__('Type 1', 'codeweber'),
					'2' => esc_html__('Type 2', 'codeweber'),
					'3' => esc_html__('Type 3', 'codeweber'),
					'4' => esc_html__('Type 4', 'codeweber'),
					'5' => esc_html__('Type 5', 'codeweber'),
					'6' => esc_html__('Type 6', 'codeweber'),
					'7' => esc_html__('Type 7', 'codeweber'),
					'8' => esc_html__('Type 8', 'codeweber'),
					'9' => esc_html__('Type 9', 'codeweber'),
				),
				'default'  => '1',
				'required' => array('global-header-offcanvas-right', '=', '1'),
			),

			array(
				'id'       => 'social-button-style-offcanvas',
				'type'     => 'button_set',
				'title'    => esc_html__('Social Button Style', 'codeweber'),
				'options'  => array(
					'circle' => esc_html__('Circle', 'codeweber'),
					'block'  => esc_html__('Block', 'codeweber'),
				),
				'default'  => 'circle',
				'required' => array('global-header-offcanvas-right', '=', '1'),
			),

			array(
				'id'       => 'social-button-size-offcanvas',
				'type'     => 'button_set',
				'title'    => esc_html__('Social Button Size', 'codeweber'),
				'options'  => array(
					'sm' => esc_html__('Small', 'codeweber'),
					'md' => esc_html__('Medium', 'codeweber'),
					'lg' => esc_html__('Large', 'codeweber'),
				),
				'default'  => 'md',
				'required' => array('global-header-offcanvas-right', '=', '1'),
			),

			array(
				'id'       => 'sort-offcanvas-right',
				'type'     => 'sorter',
				'title'    => esc_html__('Order items in side menu', 'codeweber'),
				'compiler' => 'true',
				'required' => array('global-header-offcanvas-right', '=', '1'),
				'options'  => array(
					'enabled'  => array(
						'description'             => esc_html__('Description', 'codeweber'),
						'phones'                  => esc_html__('Phones', 'codeweber'),
						'map'                     => esc_html__('Map', 'codeweber'),
						'socials'                 => esc_html__('Socials', 'codeweber'),
					),
					'disabled' => array(
						'menu'                    => esc_html__('Menu', 'codeweber'),
						'address'                 => esc_html__('Address', 'codeweber'),
						'widget_offcanvas_1'       => esc_html__('Widget 1', 'codeweber'),
						'widget_offcanvas_2'     => esc_html__('Widget 2', 'codeweber'),
						'widget_offcanvas_3'      => esc_html__('Widget 3', 'codeweber'),
					),
				),
			),
		),
	)
);

// Дочерняя подсекция: ТопХедер (Topbar)
Redux::set_section(
	$opt_name,
	array(
		'title'            => esc_html__('Topbar', 'codeweber'),
		'id'               => 'header-topbar',
		'subsection'       => true,
		'fields'           => array(
			array(
				'id'       => 'header-topbar-enable',
				'type'     => 'switch',
				'title'    => esc_html__('Header Topbar', 'codeweber'),
				'desc'     => esc_html__('For Base header — shows topbar above navbar. For Custom header use the "Top Header" block in the editor.', 'codeweber'),
				'default'  => 1,
				'required' => array('global-header-type', '=', '1'),
			),
		),
	)
);
