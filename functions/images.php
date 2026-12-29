<?php

/**
 * https://developer.wordpress.org/reference/functions/add_image_size/
 * add_image_size( $name:string, $width:integer, $height:integer, $crop:boolean|array )
 * array( 'x_crop_position', 'y_crop_position' )
 * x_crop_position > left center right
 * y_crop_position > top center bottom
 */

if (! function_exists('codeweber_image_settings')) {
	function codeweber_image_settings()
	{
		// Squares
		add_image_size('cw_square_xs',     100,  100, true);
		add_image_size('cw_square_sm',     200,  200, true);
		add_image_size('cw_square_md',     400,  400, true);
		add_image_size('cw_square_lg',     600,  600, true);
		add_image_size('cw_square_xl',     900,  900, true);

		// Landscape
		add_image_size('cw_landscape_xs',  140,   88, true);
		add_image_size('cw_landscape_sm',  383,  250, true);
		add_image_size('cw_landscape_md',  560,  350, true);
		add_image_size('cw_landscape_lg',  960,  600, true);
		add_image_size('cw_landscape_xl', 1070,  668, true);
		add_image_size('cw_landscape_hd', 1600,  900, true);
		// Landscape (specific ratios, near-square but still wider than tall)
		add_image_size('cw_landscape_9x7',  900,  718, true);
		add_image_size('cw_landscape_9x8',  900,  800, true);

		// Wide (4:3 / 16:9 large)
		add_image_size('cw_wide_4x3_xl',  1600, 1200, true);
		add_image_size('cw_wide_2k',      2560, 1440, true);

		// Card (3:2 landscape)
		add_image_size('cw_card_3x2',      400,  267, true);

		// Portrait (H > W, ratio 3:4 — универсальная вертикаль, не постерная)
		add_image_size('cw_portrait_3x4_sm',  450,  600, true);
		add_image_size('cw_portrait_3x4_md',  600,  800, true);
		add_image_size('cw_portrait_3x4_lg',  900, 1200, true);

		// Clients (no crop — preserve logo proportions)
		add_image_size('cw_client_sm',     115,   60, false);
		add_image_size('cw_client_md',     200,   60, false);
		add_image_size('cw_client_lg',     300,  200, false);

		// Legacy aliases — required by horizons child theme templates.
		// Same physical dimensions as cw_wide_4x3_xl / cw_square_md, so WP reuses the generated files.
		add_image_size('codeweber_extralarge', 1600, 1200, true);
		add_image_size('codeweber_staff',       400,  400, true);
	}
}
add_action('after_setup_theme', 'codeweber_image_settings');

// Enable crop for built-in 'medium' and 'large' sizes
add_filter('intermediate_image_sizes_advanced', function ($sizes) {
	if (isset($sizes['medium'])) {
		$sizes['medium']['crop'] = true;
	}
	if (isset($sizes['large'])) {
		$sizes['large']['crop'] = true;
	}
	return $sizes;
});


// --- Set image compression value ---
// https://developer.wordpress.org/reference/hooks/jpeg_quality/

function codeweber_image_quality()
{
	return 80;
}
add_filter('jpeg_quality', 'codeweber_image_quality');

// Big image auto-scale threshold (WP default is 2560px).
// Long screenshots (aspect ratio 3:1 or more) keep their original size — returning
// false disables the -scaled copy. Regular photos are still capped at 5120px.
add_filter(
	'big_image_size_threshold',
	function ( $threshold, $imagesize ) {
		if ( ! empty( $imagesize[0] ) && ! empty( $imagesize[1] ) ) {
			$ratio = max( $imagesize[0], $imagesize[1] ) / min( $imagesize[0], $imagesize[1] );

			if ( $ratio >= 3 ) {
				return false;
			}
		}

		return 5120;
	},
	10,
	2
);


/**
 * Универсальная функция для получения разрешённых размеров изображений с кэшированием
 * Использует WordPress Object Cache (wp_cache_*) для кроссзапросной кэширования.
 *
 * @param string $post_type Тип записи
 * @param int $post_id ID записи (опционально)
 * @return array Массив разрешённых размеров
 */
function codeweber_get_allowed_image_sizes($post_type = '', $post_id = 0)
{
	$cache_key = 'allowed_sizes_' . md5($post_type . '_' . $post_id);
	$cache_group = 'codeweber_image_sizes';

	// Проверяем кэш (работает и в памяти, и в Redis/Memcached)
	$cached_result = wp_cache_get($cache_key, $cache_group);
	if ($cached_result !== false) {
		return $cached_result;
	}

	// Универсальный набор: одни и те же размеры доступны любому типу записи.
	$cw_universal = [
		'thumbnail', 'medium', 'medium_large', 'large',
		'cw_square_xs', 'cw_square_sm', 'cw_square_md', 'cw_square_lg', 'cw_square_xl',
		'cw_landscape_xs', 'cw_landscape_sm', 'cw_landscape_md', 'cw_landscape_lg', 'cw_landscape_xl', 'cw_landscape_hd',
		'cw_wide_4x3_xl', 'cw_wide_2k',
		'cw_card_3x2', 'cw_landscape_9x7', 'cw_landscape_9x8',
		'cw_portrait_3x4_sm', 'cw_portrait_3x4_md', 'cw_portrait_3x4_lg',
		'cw_client_sm', 'cw_client_md', 'cw_client_lg',
		'codeweber_extralarge', 'codeweber_staff', // legacy aliases for horizons
	];

	$default_sizes = [
		'default' => $cw_universal,
		'product' => array_merge(['woocommerce_thumbnail', 'woocommerce_single', 'woocommerce_gallery_thumbnail'], $cw_universal),
	];

	// Фильтр для изменения базовых настроек
	$sizes = apply_filters('codeweber_allowed_image_sizes', $default_sizes, $post_type, $post_id);

	// Определяем какие размеры использовать
	$result = [];
	if ($post_type && isset($sizes[$post_type])) {
		$result = apply_filters("codeweber_allowed_image_sizes_{$post_type}", $sizes[$post_type], $post_id);
	} else {
		$result = apply_filters("codeweber_allowed_image_sizes_default", $sizes['default'], $post_id);
	}

	// Сохраняем в кэш с TTL 1 час
	wp_cache_set($cache_key, $result, $cache_group, HOUR_IN_SECONDS);
	return $result;
}

/**
 * Безопасное удаление файла с проверкой прав доступа
 * 
 * @param string $file_path Путь к файлу
 * @return bool Успешность операции
 */
function codeweber_safe_file_delete($file_path)
{
	// Проверяем что файл существует и доступен для записи
	if (!file_exists($file_path) || !is_writable($file_path)) {
		return false;
	}

	// Дополнительная проверка безопасности - убеждаемся что файл находится в uploads директории
	$upload_dir = wp_upload_dir();
	$upload_basedir = $upload_dir['basedir'];

	if (strpos($file_path, $upload_basedir) !== 0) {
		return false;
	}

	// Проверяем права пользователя
	if (!current_user_can('upload_files')) {
		return false;
	}

	return unlink($file_path);
}

/**
 * Получает ID родительского поста для вложения с использованием транзиентов для временного хранения
 * 
 * @param int $attachment_id ID вложения
 * @return int ID родительского поста или 0 если не найден
 */
function codeweber_get_attachment_parent_id($attachment_id)
{
	$parent_id = get_post_field('post_parent', $attachment_id);

	if ($parent_id) {
		return $parent_id;
	}

	// Проверяем временное хранилище для загрузок через Redux
	$temp_parent_id = get_transient('codeweber_current_upload_parent');
	if ($temp_parent_id) {
		// Устанавливаем родителя и очищаем временное значение
		wp_update_post([
			'ID' => $attachment_id,
			'post_parent' => $temp_parent_id
		]);
		delete_transient('codeweber_current_upload_parent');
		return $temp_parent_id;
	}

	// Альтернативные методы определения родителя (с проверкой безопасности)
	if (!empty($_REQUEST['post_id']) && is_numeric($_REQUEST['post_id'])) {
		$request_parent_id = intval($_REQUEST['post_id']);
		if (get_post($request_parent_id)) { // Проверяем что пост существует
			wp_update_post([
				'ID' => $attachment_id,
				'post_parent' => $request_parent_id
			]);
			return $request_parent_id;
		}
	}

	return 0;
}

/**
 * Фильтрует созданные размеры изображений по типу родительской записи.
 * Оставляет только разрешённые размеры для каждого типа записи.
 *
 * @param array $metadata      Метаданные вложения (изображения).
 * @param int   $attachment_id ID вложения.
 * @return array Отфильтрованные метаданные.
 */
function codeweber_filter_attachment_sizes_by_post_type($metadata, $attachment_id)
{
	if (empty($metadata['sizes']) || !is_array($metadata['sizes'])) {
		return $metadata;
	}

	$parent_id = codeweber_get_attachment_parent_id($attachment_id);

	// Если нет родителя, выходим
	if (!$parent_id) {
		return $metadata;
	}

	// Определяем тип записи
	$parent_type = get_post_type($parent_id);

	// Специальная обработка для WooCommerce
	if (!$parent_type && function_exists('wc_get_product')) {
		$product = wc_get_product($parent_id);
		if ($product) {
			$parent_type = 'product';
		}
	}

	// Если тип записи не определен, используем по умолчанию
	if (!$parent_type) {
		$parent_type = 'default';
	}

	// Получаем разрешённые размеры через универсальную функцию
	$allowed_sizes = codeweber_get_allowed_image_sizes($parent_type, $parent_id);

	// Фильтрация размеров изображений (только если есть разрешённые размеры)
	if (!empty($allowed_sizes)) {
		$upload_dir = wp_upload_dir();
		$base_dir   = $upload_dir['basedir'] . '/' . dirname($metadata['file']);

		// Список файлов, используемых разрешёнными размерами — их нельзя удалять.
		// Алиас codeweber_extralarge генерирует тот же файл, что и cw_wide_4x3_xl;
		// codeweber_staff — тот же, что и cw_square_md. Удаление одного из пары
		// без защиты уничтожит файл, нужный второму.
		$protected_files = [];
		foreach ($metadata['sizes'] as $size_name => $size_info) {
			if (in_array($size_name, $allowed_sizes, true)) {
				$protected_files[] = $size_info['file'];
			}
		}

		foreach ($metadata['sizes'] as $size_name => $size_info) {
			if (!in_array($size_name, $allowed_sizes, true)) {
				// Удаляем файл только если ни один разрешённый размер его не использует
				if (!in_array($size_info['file'], $protected_files, true)) {
					codeweber_safe_file_delete( path_join($base_dir, $size_info['file']) );
				}
				unset($metadata['sizes'][$size_name]);
			}
		}
	}

	return $metadata;
}
add_filter('wp_generate_attachment_metadata', 'codeweber_filter_attachment_sizes_by_post_type', 10, 2);

/**
 * Устанавливает временного родителя для загрузок через Redux
 */
add_filter('redux/metaboxes/upload/prefilter', 'codeweber_set_parent_for_redux_uploads', 10, 3);
function codeweber_set_parent_for_redux_uploads($file, $field_id, $redux)
{
	// Получаем ID текущего поста безопасным способом
	global $post;

	if (!empty($post->ID) && current_user_can('edit_post', $post->ID)) {
		// Сохраняем ID поста во временном хранилище на 5 минут
		set_transient('codeweber_current_upload_parent', $post->ID, 5 * MINUTE_IN_SECONDS);
	}

	return $file;
}

/**
 * Обрабатывает установку родителя для вложения через стандартный механизм WordPress
 */
add_action('add_attachment', 'codeweber_set_attachment_parent_on_upload');
function codeweber_set_attachment_parent_on_upload($attachment_id)
{
	$temp_parent_id = get_transient('codeweber_current_upload_parent');

	if ($temp_parent_id && current_user_can('edit_post', $temp_parent_id)) {
		wp_update_post([
			'ID' => $attachment_id,
			'post_parent' => $temp_parent_id
		]);
		delete_transient('codeweber_current_upload_parent');
	}
}

/**
 * Резервный метод для установки родителя (сохраняет совместимость)
 */
add_filter('wp_insert_attachment_data', 'codeweber_force_attachment_parent_before_upload', 10, 2);
function codeweber_force_attachment_parent_before_upload($data, $postarr)
{
	// Используем только как резервный метод
	$temp_parent_id = get_transient('codeweber_current_upload_parent');

	if ($temp_parent_id && empty($data['post_parent']) && current_user_can('edit_post', $temp_parent_id)) {
		$data['post_parent'] = $temp_parent_id;
	}

	return $data;
}

// ── SVG ───────────────────────────────────────────────────────────────────────

/**
 * Разрешает загрузку файлов форматов SVG и SVGZ в WordPress.
 *
 * По умолчанию WordPress запрещает загрузку SVG из соображений безопасности.
 * Эта функция добавляет поддержку MIME-типов для SVG и SVGZ.
 *
 * @param array $mimes Массив разрешенных типов файлов.
 * @return array Обновленный массив MIME-типов с добавленной поддержкой SVG.
 */
function codeweber_svg_upload($mimes)
{
	$mimes['svg']  = 'image/svg+xml';
	$mimes['svgz'] = 'image/svg+xml';

	return $mimes;
}
add_filter('upload_mimes', 'codeweber_svg_upload');


/**
 * Устанавливает корректный MIME-тип для SVG-файлов.
 *
 * WordPress по умолчанию блокирует загрузку SVG из соображений безопасности.
 * Эта функция исправляет MIME-тип, чтобы разрешить загрузку SVG и SVGZ файлов.
 *
 * @param array|null  $data     Данные о файле (тип, расширение).
 * @param string|null $file     Полный путь к файлу (необязательно).
 * @param string|null $filename Имя файла.
 * @param array|null  $mimes    Список разрешенных MIME-типов.
 * @return array|null Массив данных о файле с исправленным MIME-типом.
 */
function codeweber_svg_mimetype($data = null, $file = null, $filename = null, $mimes = null)
{
	$ext = isset($data['ext']) ? $data['ext'] : '';
	if (strlen($ext) < 1) {
		$exploded = explode('.', $filename);
		$ext      = strtolower(end($exploded));
	}
	if ('svg' === $ext) {
		$data['type'] = 'image/svg+xml';
		$data['ext']  = 'svg';
	} elseif ('svgz' === $ext) {
		$data['type'] = 'image/svg+xml';
		$data['ext']  = 'svgz';
	}

	return $data;
}
add_filter('wp_check_filetype_and_ext', 'codeweber_svg_mimetype', 10, 4);


/**
 * Читает собственные размеры SVG-файла (ширину и высоту).
 *
 * WordPress не хранит width/height в метаданных SVG, а SEO-плагины
 * (Rank Math — логотип в разметке) читают «сырые» метаданные через
 * wp_get_attachment_metadata( $id, true ) в обход фильтров и получают
 * PHP Warning «Undefined array key width/height».
 *
 * Корневой тег <svg> разбирается регулярными выражениями, без XML-парсера
 * (нет риска XXE). Приоритет: атрибуты width/height в px или без единиц,
 * иначе — размеры из viewBox. Проценты, em, mm и т.п. игнорируются.
 *
 * @param string $file Абсолютный путь к SVG/SVGZ-файлу.
 * @return int[]|null [ширина, высота] или null, если размеры не определить.
 */
function codeweber_svg_get_dimensions($file)
{
	if (!is_string($file) || $file === '' || !is_readable($file)) {
		return null;
	}

	if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'svgz') {
		if (filesize($file) > 5 * MB_IN_BYTES || !function_exists('gzdecode')) {
			return null;
		}
		$data = @gzdecode((string) file_get_contents($file));
		$data = is_string($data) ? substr($data, 0, 8192) : '';
	} else {
		$data = (string) file_get_contents($file, false, null, 0, 8192);
	}

	if (!preg_match('/<svg\b[^>]*>/is', $data, $tag)) {
		return null;
	}
	$tag = $tag[0];

	$width  = 0.0;
	$height = 0.0;
	if (
		preg_match('/\swidth\s*=\s*["\']\s*([0-9]*\.?[0-9]+)\s*(?:px)?\s*["\']/i', $tag, $w)
		&& preg_match('/\sheight\s*=\s*["\']\s*([0-9]*\.?[0-9]+)\s*(?:px)?\s*["\']/i', $tag, $h)
	) {
		$width  = (float) $w[1];
		$height = (float) $h[1];
	}

	if (($width <= 0 || $height <= 0)
		&& preg_match('/\sviewBox\s*=\s*["\']\s*[-+]?[0-9]*\.?[0-9]+[\s,]+[-+]?[0-9]*\.?[0-9]+[\s,]+([0-9]*\.?[0-9]+)[\s,]+([0-9]*\.?[0-9]+)/i', $tag, $vb)
	) {
		$width  = (float) $vb[1];
		$height = (float) $vb[2];
	}

	$width  = (int) round($width);
	$height = (int) round($height);

	return ($width > 0 && $height > 0) ? [$width, $height] : null;
}


/**
 * Дописывает width/height в метаданные SVG-вложения, если их нет.
 *
 * @param mixed $metadata      Метаданные вложения.
 * @param int   $attachment_id ID вложения.
 * @return mixed Метаданные с размерами (или без изменений).
 */
function codeweber_svg_fill_metadata($metadata, $attachment_id)
{
	if (get_post_mime_type($attachment_id) !== 'image/svg+xml') {
		return $metadata;
	}

	$metadata = is_array($metadata) ? $metadata : [];
	if (!empty($metadata['width']) && !empty($metadata['height'])) {
		return $metadata;
	}

	$dimensions = codeweber_svg_get_dimensions(get_attached_file($attachment_id, true));
	if (!$dimensions) {
		return $metadata;
	}

	$metadata['width']  = $dimensions[0];
	$metadata['height'] = $dimensions[1];

	return $metadata;
}
// Приоритет 15: до выгрузки в S3 (модуль S3 Storage, приоритет 20), пока файл локально.
add_filter('wp_generate_attachment_metadata', 'codeweber_svg_fill_metadata', 15, 2);


/**
 * Разово дописывает размеры уже загруженным SVG без width/height.
 *
 * Запускается один раз при заходе в админку пользователя с правом
 * upload_files. Пишет мета напрямую, без wp_update_attachment_metadata,
 * чтобы не запускать повторную выгрузку файлов в S3. Файлы, которых нет
 * локально (уже выгружены в S3 и удалены), пропускаются.
 */
function codeweber_svg_backfill_dimensions()
{
	if (get_option('codeweber_svg_dims_backfilled') || !current_user_can('upload_files')) {
		return;
	}

	$ids = get_posts([
		'post_type'      => 'attachment',
		'post_mime_type' => 'image/svg+xml',
		'post_status'    => 'any',
		'numberposts'    => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	]);

	foreach ($ids as $id) {
		$raw = wp_get_attachment_metadata($id, true);
		if (is_array($raw) && !empty($raw['width']) && !empty($raw['height'])) {
			continue;
		}
		$filled = codeweber_svg_fill_metadata($raw, $id);
		if (is_array($filled) && !empty($filled['width'])) {
			update_post_meta($id, '_wp_attachment_metadata', $filled);
		}
	}

	update_option('codeweber_svg_dims_backfilled', 1, false);
}
add_action('admin_init', 'codeweber_svg_backfill_dimensions');
