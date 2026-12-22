<?php
/**
 * Floating Elements — HTML-блоки (CPT html_blocks), закреплённые на экране.
 *
 * Настройки: Redux «Floating Elements» (redux-framework/sample/sections/codeweber/floating-elements.php),
 * ключи floating_elements_enabled и floating_elements_items (повторитель с group_values,
 * поля элемента с приставкой fe_: fe_html_block, fe_position, fe_screens…).
 *
 * Как устроено:
 * - видимость по ширине экрана — классы Bootstrap d-none / d-{bp}-block / d-{bp}-none;
 * - позиция — класс codeweber-floating-element--{position};
 * - отступы для десктопа (≥992), планшета (768–991) и телефона (<768) — CSS-переменные
 *   элемента, активная пара выбирается медиазапросами;
 * - немного CSS выводится в странице один раз и только при наличии элементов —
 *   пересборка dist (и дочерних тем) не нужна.
 * Вывод — в wp_footer (приоритет 5: стили блоков, подключённые при рендере, успевают
 * попасть в «поздние» стили футера).
 *
 * @package Codeweber
 */

defined('ABSPATH') || exit;

if (!function_exists('codeweber_floating_elements_breakpoints')) {
	/**
	 * Диапазоны ширины экрана (ключи Bootstrap) по возрастанию.
	 *
	 * @return string[]
	 */
	function codeweber_floating_elements_breakpoints() {
		return array('xs', 'sm', 'md', 'lg', 'xl', 'xxl');
	}
}

if (!function_exists('codeweber_floating_elements_positions')) {
	/**
	 * Допустимые позиции элемента.
	 *
	 * @return string[]
	 */
	function codeweber_floating_elements_positions() {
		return array('bottom-right', 'bottom-left', 'bottom-center', 'top-right', 'top-left', 'top-center', 'middle-right', 'middle-left');
	}
}

if (!function_exists('codeweber_floating_elements_sanitize_length')) {
	/**
	 * Приводит значение к CSS-длине: число без единиц → px («0» → «0px», «15» → «15px»),
	 * разрешены px, rem, em, %, vw, vh, svh, dvh; для ширины — ещё «auto».
	 *
	 * @param mixed $value      Значение из настроек.
	 * @param bool  $allow_auto Разрешить «auto».
	 * @return string CSS-длина или '' если значение недопустимо.
	 */
	function codeweber_floating_elements_sanitize_length($value, $allow_auto = false) {
		$value = strtolower(trim((string) $value));
		if ($value === '') {
			return '';
		}
		if (is_numeric($value)) {
			return (0 + $value) . 'px';
		}
		if ($allow_auto && $value === 'auto') {
			return 'auto';
		}
		if (preg_match('/^-?(\d+|\d*\.\d+)(px|rem|em|%|vw|vh|svh|dvh)$/', $value)) {
			return $value;
		}
		return '';
	}
}

if (!function_exists('codeweber_floating_elements_sanitize_classes')) {
	/**
	 * Очищает список CSS-классов, разделённых пробелами.
	 *
	 * @param mixed $value Строка классов.
	 * @return string
	 */
	function codeweber_floating_elements_sanitize_classes($value) {
		$classes = array();
		foreach (preg_split('/\s+/', trim((string) $value)) as $class) {
			$class = sanitize_html_class($class);
			if ($class !== '') {
				$classes[] = $class;
			}
		}
		return implode(' ', array_unique($classes));
	}
}

if (!function_exists('codeweber_floating_elements_display_classes')) {
	/**
	 * Классы Bootstrap, которые показывают элемент только на выбранных ширинах экрана.
	 * Пример: видим на md и lg → «d-none d-md-block d-xl-none».
	 *
	 * @param string[] $visible Ключи видимых диапазонов (xs…xxl).
	 * @return string
	 */
	function codeweber_floating_elements_display_classes(array $visible) {
		$classes = array();
		$prev    = true; // Без классов элемент виден.
		foreach (codeweber_floating_elements_breakpoints() as $bp) {
			$state = in_array($bp, $visible, true);
			if ($state !== $prev) {
				$classes[] = $bp === 'xs' ? 'd-none' : 'd-' . $bp . '-' . ($state ? 'block' : 'none');
				$prev      = $state;
			}
		}
		return implode(' ', $classes);
	}
}

if (!function_exists('codeweber_floating_elements_get_items')) {
	/**
	 * Элементы из настроек темы в виде списка (ключи без приставки fe_);
	 * пустые значения заменены значениями по умолчанию.
	 *
	 * @return array[]
	 */
	function codeweber_floating_elements_get_items() {
		if (!class_exists('Codeweber_Options') || !Codeweber_Options::get('floating_elements_enabled', false)) {
			return array();
		}

		$raw = Codeweber_Options::get('floating_elements_items', array());
		if (!is_array($raw) || empty($raw['fe_html_block']) || !is_array($raw['fe_html_block'])) {
			return array();
		}

		$defaults = array(
			'status'           => 'on',
			'position'         => 'bottom-right',
			'screens'          => array_fill_keys(codeweber_floating_elements_breakpoints(), '1'),
			'offset_x_desktop' => '30px',
			'offset_y_desktop' => '30px',
			'offset_x_tablet'  => '20px',
			'offset_y_tablet'  => '20px',
			'offset_x_mobile'  => '15px',
			'offset_y_mobile'  => '15px',
			'width'            => 'auto',
			'z_index'          => '999',
			'css_class'        => '',
		);

		$items = array();
		foreach ($raw['fe_html_block'] as $i => $block_id) {
			$item = array(
				'index'      => count($items) + 1,
				'html_block' => absint($block_id),
			);
			foreach ($defaults as $key => $default) {
				$value      = isset($raw['fe_' . $key][$i]) ? $raw['fe_' . $key][$i] : null;
				$item[$key] =($value === null || $value === '') ? $default : $value;
			}
			$items[] = $item;
		}

		return $items;
	}
}

if (!function_exists('codeweber_floating_elements_css')) {
	/**
	 * Общий CSS позиционирования (выводится один раз).
	 *
	 * @return string
	 */
	function codeweber_floating_elements_css() {
		return '.codeweber-floating-element{position:fixed;--cwfe-x:var(--cwfe-x-desktop);--cwfe-y:var(--cwfe-y-desktop)}'
			. '@media (max-width:991.98px){.codeweber-floating-element{--cwfe-x:var(--cwfe-x-tablet);--cwfe-y:var(--cwfe-y-tablet)}}'
			. '@media (max-width:767.98px){.codeweber-floating-element{--cwfe-x:var(--cwfe-x-mobile);--cwfe-y:var(--cwfe-y-mobile)}}'
			. '.codeweber-floating-element--bottom-right{right:var(--cwfe-x);bottom:var(--cwfe-y)}'
			. '.codeweber-floating-element--bottom-left{left:var(--cwfe-x);bottom:var(--cwfe-y)}'
			. '.codeweber-floating-element--bottom-center{left:50%;bottom:var(--cwfe-y);transform:translateX(-50%)}'
			. '.codeweber-floating-element--top-right{right:var(--cwfe-x);top:var(--cwfe-y)}'
			. '.codeweber-floating-element--top-left{left:var(--cwfe-x);top:var(--cwfe-y)}'
			. '.codeweber-floating-element--top-center{left:50%;top:var(--cwfe-y);transform:translateX(-50%)}'
			. '.codeweber-floating-element--middle-right{right:var(--cwfe-x);top:50%;transform:translateY(-50%)}'
			. '.codeweber-floating-element--middle-left{left:var(--cwfe-x);top:50%;transform:translateY(-50%)}';
	}
}

if (!function_exists('codeweber_floating_elements_render')) {
	/**
	 * Выводит включённые плавающие элементы.
	 */
	function codeweber_floating_elements_render() {
		$items = codeweber_floating_elements_get_items();
		if (empty($items) || !function_exists('codeweber_html_block_shortcode')) {
			return;
		}

		$tiers  = array('desktop', 'tablet', 'mobile');
		$output = '';

		foreach ($items as $item) {
			if ($item['status'] !== 'on' || !$item['html_block']) {
				continue;
			}

			$visible = array();
			foreach (codeweber_floating_elements_breakpoints() as $bp) {
				if (is_array($item['screens']) && isset($item['screens'][$bp]) && (string) $item['screens'][$bp] === '1') {
					$visible[] = $bp;
				}
			}
			if (empty($visible)) {
				continue;
			}

			$content = codeweber_html_block_shortcode(array('id' => $item['html_block']));
			if (trim((string) $content) === '') {
				continue;
			}

			$position = in_array($item['position'], codeweber_floating_elements_positions(), true) ? $item['position'] : 'bottom-right';

			$classes = array('codeweber-floating-element', 'codeweber-floating-element--' . $position);
			$display = codeweber_floating_elements_display_classes($visible);
			if ($display !== '') {
				$classes[] = $display;
			}
			$extra = codeweber_floating_elements_sanitize_classes($item['css_class']);
			if ($extra !== '') {
				$classes[] = $extra;
			}

			$fallback = array('desktop' => '30px', 'tablet' => '20px', 'mobile' => '15px');
			$styles   = array();
			foreach ($tiers as $tier) {
				$x = codeweber_floating_elements_sanitize_length($item['offset_x_' . $tier]);
				$y = codeweber_floating_elements_sanitize_length($item['offset_y_' . $tier]);
				$styles[] = '--cwfe-x-' . $tier . ':' . ($x !== '' ? $x : $fallback[$tier]);
				$styles[] = '--cwfe-y-' . $tier . ':' . ($y !== '' ? $y : $fallback[$tier]);
			}
			$width    = codeweber_floating_elements_sanitize_length($item['width'], true);
			$styles[] = 'width:' . ($width !== '' ? $width : 'auto');
			$z_index  = trim((string) $item['z_index']);
			$styles[] = 'z-index:' . (preg_match('/^\d+$/', $z_index) ? min(99999, (int) $z_index) : 999);

			$output .= '<div id="codeweber-floating-element-' . (int) $item['index'] . '"'
				. ' class="' . esc_attr(implode(' ', $classes)) . '"'
				. ' style="' . esc_attr(implode(';', $styles)) . '"'
				. ' data-html-block="' . (int) $item['html_block'] . '">'
				. $content // Содержимое HTML-блока — как в шорткоде [html_block].
				. '</div>' . "\n";
		}

		if ($output === '') {
			return;
		}

		echo '<style id="codeweber-floating-elements-css">' . codeweber_floating_elements_css() . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- статичный CSS.
		echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- атрибуты экранированы выше, контент — HTML-блок.
	}
}
add_action('wp_footer', 'codeweber_floating_elements_render', 5);
