<?php
/**
 * CodeWeber Yandex Maps Class
 * 
 * Класс для работы с Яндекс картами в теме
 * Поддерживает множество настроек для использования в шаблонах и Гутенберг блоках
 * 
 * @package Codeweber
 * @version 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Codeweber_Yandex_Maps {
    
    /**
     * @var Codeweber_Yandex_Maps Экземпляр класса (Singleton)
     */
    private static $instance = null;
    
    /**
     * @var string Версия модуля
     */
    private $version = '1.3.13';
    
    /**
     * @var string Путь к модулю
     */
    private $path;
    
    /**
     * @var string URL модуля
     */
    private $url;
    
    /**
     * @var string API ключ Яндекс карт
     */
    private $api_key;
    
    /**
     * @var array Настройки по умолчанию
     */
    private $default_settings = array(
        'api_key' => '',
        'center' => array(55.76, 37.64), // Москва
        'zoom' => 10,
        'language' => 'ru_RU',
        'controls' => array('zoomControl', 'searchControl', 'typeSelector', 'fullscreenControl'),
        // Поведение карты
        'enable_dbl_click_zoom' => true,
        'enable_multi_touch' => true,
        // Дополнительные контролы
        'geolocation_control' => false,
        'route_button' => false,
        'search_control' => false, // По умолчанию скрыт
        'marker_type' => 'default', // v2: default, custom, logo; v3: dot, pin, icon, logo
        'marker_preset' => 'islands#redDotIcon',
        'marker_color' => '#FF0000',
        'marker_logo' => '',
        'marker_logo_size' => 40,
        'marker_icon' => '',   // v3: URL кастомной картинки маркера
        'marker_size' => 0,    // v3: 0 = авторазмер по типу маркера
        'show_sidebar' => false,
        'sidebar_position' => 'left', // left, right
        'sidebar_style' => 'default', // default, compact
        'sidebar_title' => '',
        'show_filters' => false,
        'filter_by_city' => false,
        'filter_by_category' => false,
        'show_route' => false,
        'route_type' => 'auto', // auto, pedestrian, masstransit, bicycle
        'route_start_point' => '',
        'auto_fit_bounds' => true,
        'clusterer' => false,
        'clusterer_preset' => 'islands#invertedVioletClusterIcons',
        'balloon_template' => 'default',
        'balloon_max_width' => 460,
        'map_type' => 'yandex#map', // yandex#map, yandex#satellite, yandex#hybrid
        'height' => 500,
        'height_mobile' => 0, // 0 = как на десктопе; >0 — высота (px) на экранах < 768px
        'width' => '100%',
        'border_radius' => 8,
        'enable_scroll_zoom' => true,
        'enable_drag' => true,
        // Маркеры и балуны
        'marker_open_balloon_on_click' => true,
        'marker_auto_open_balloon' => false,
        'marker_hint_auto_pan' => true,
        'marker_balloon_auto_pan' => true,
        'balloon_close_button' => true,
        'balloon_auto_pan' => true,
        'balloon_layout' => 'default',
        'balloon_content_layout' => 'default',
        // Оптимизация и адаптивность
        'lazy_load' => false,
        'screen_reader_support' => true,
        'style_json' => '',
        'responsive' => true,
        'mobile_optimized' => true,
        'touch_optimized' => true,
        'desktop_optimized' => true,
        // v3-only
        'api_version' => 2,
        'color_scheme' => 'light',
        'color_scheme_custom' => '',
    );
    
    /**
     * Получить экземпляр класса (Singleton)
     * 
     * @return Codeweber_Yandex_Maps
     */
    public static function get_instance(): Codeweber_Yandex_Maps {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Конструктор
     */
    private function __construct() {
        $this->path = __DIR__;
        $this->url = get_template_directory_uri() . '/functions/integrations/yandex-maps';
        
        // Получаем API ключ и настройки из Redux
        global $opt_name;
        if (empty($opt_name)) {
            $opt_name = 'redux_demo';
        }
        
        if (class_exists('Redux')) {
            $this->api_key = Redux::get_option($opt_name, 'yandexapi');
            // Загружаем настройки из Redux
            $this->load_redux_settings($opt_name);
        }
        
        $this->init();
    }
    
    /**
     * Загрузка настроек из Redux
     */
    private function load_redux_settings($opt_name): void {
        if (!class_exists('Redux')) {
            return;
        }
        // Основные настройки
        $default_center = Redux::get_option($opt_name, 'yandex_maps_default_center');
        if (!empty($default_center)) {
            $coords = explode(',', $default_center);
            if (count($coords) === 2) {
                $this->default_settings['center'] = array(
                    floatval(trim($coords[0])),
                    floatval(trim($coords[1]))
                );
            }
        }
        
        $default_zoom = Redux::get_option($opt_name, 'yandex_maps_default_zoom');
        if (!empty($default_zoom)) {
            $this->default_settings['zoom'] = intval($default_zoom);
        }
        
        $default_type = Redux::get_option($opt_name, 'yandex_maps_default_type');
        if (!empty($default_type)) {
            $this->default_settings['map_type'] = $default_type;
        }
        
        $default_height = Redux::get_option($opt_name, 'yandex_maps_default_height');
        if (!empty($default_height)) {
            $this->default_settings['height'] = intval($default_height);
        }
        
        // Настройки маркеров
        $marker_type = Redux::get_option($opt_name, 'yandex_maps_marker_type');
        if (!empty($marker_type)) {
            $this->default_settings['marker_type'] = $marker_type;
        }
        
        $marker_preset = Redux::get_option($opt_name, 'yandex_maps_marker_preset');
        if (!empty($marker_preset)) {
            $this->default_settings['marker_preset'] = $marker_preset;
        }
        
        $marker_color = Redux::get_option($opt_name, 'yandex_maps_marker_color');
        if (!empty($marker_color)) {
            $this->default_settings['marker_color'] = $marker_color;
        }
        
        $marker_logo = Redux::get_option($opt_name, 'yandex_maps_marker_logo');
        if (!empty($marker_logo) && is_array($marker_logo) && !empty($marker_logo['url'])) {
            $this->default_settings['marker_logo'] = $marker_logo['url'];
        }
        
        $marker_logo_size = Redux::get_option($opt_name, 'yandex_maps_marker_logo_size');
        if (!empty($marker_logo_size)) {
            $this->default_settings['marker_logo_size'] = intval($marker_logo_size);
        }
        
        // Настройки кластеризации
        $clusterer_enabled = Redux::get_option($opt_name, 'yandex_maps_clusterer_enabled');
        $this->default_settings['clusterer'] = !empty($clusterer_enabled);
        
        $clusterer_preset = Redux::get_option($opt_name, 'yandex_maps_clusterer_preset');
        if (!empty($clusterer_preset)) {
            $this->default_settings['clusterer_preset'] = $clusterer_preset;
        }
        
        // Настройки сайдбара
        $sidebar_enabled = Redux::get_option($opt_name, 'yandex_maps_sidebar_enabled');
        $this->default_settings['show_sidebar'] = !empty($sidebar_enabled);

        $sidebar_position = Redux::get_option($opt_name, 'yandex_maps_sidebar_position');
        if (!empty($sidebar_position)) {
            $this->default_settings['sidebar_position'] = $sidebar_position;
        }
        
        $sidebar_title = Redux::get_option($opt_name, 'yandex_maps_sidebar_title');
        if (!empty($sidebar_title)) {
            $this->default_settings['sidebar_title'] = $sidebar_title;
        }
        
        // Настройки фильтров
        $filters_enabled = Redux::get_option($opt_name, 'yandex_maps_filters_enabled');
        $this->default_settings['show_filters'] = !empty($filters_enabled);
        
        $filter_by_city = Redux::get_option($opt_name, 'yandex_maps_filter_by_city');
        $this->default_settings['filter_by_city'] = !empty($filter_by_city);
        
        $filter_by_category = Redux::get_option($opt_name, 'yandex_maps_filter_by_category');
        $this->default_settings['filter_by_category'] = !empty($filter_by_category);
        
        // Настройки маршрутов
        $route_enabled = Redux::get_option($opt_name, 'yandex_maps_route_enabled');
        $this->default_settings['show_route'] = !empty($route_enabled);
        
        $route_type = Redux::get_option($opt_name, 'yandex_maps_route_type');
        if (!empty($route_type)) {
            $this->default_settings['route_type'] = $route_type;
        }
        
        // Настройки балунов
        $balloon_max_width = Redux::get_option($opt_name, 'yandex_maps_balloon_max_width');
        if (!empty($balloon_max_width)) {
            $this->default_settings['balloon_max_width'] = intval($balloon_max_width);
        }
        
        // Дополнительные настройки маркеров и балунов
        $marker_open_on_click = Redux::get_option($opt_name, 'yandex_maps_marker_open_balloon_on_click');
        if ($marker_open_on_click !== null) {
            $this->default_settings['marker_open_balloon_on_click'] = (bool) $marker_open_on_click;
        }
        $marker_auto_open = Redux::get_option($opt_name, 'yandex_maps_marker_auto_open_balloon');
        if ($marker_auto_open !== null) {
            $this->default_settings['marker_auto_open_balloon'] = (bool) $marker_auto_open;
        }
        $balloon_close_button = Redux::get_option($opt_name, 'yandex_maps_balloon_close_button');
        if ($balloon_close_button !== null) {
            $this->default_settings['balloon_close_button'] = (bool) $balloon_close_button;
        }
        $balloon_auto_pan = Redux::get_option($opt_name, 'yandex_maps_balloon_auto_pan');
        if ($balloon_auto_pan !== null) {
            $this->default_settings['balloon_auto_pan'] = (bool) $balloon_auto_pan;
        }
        
        // Поведение карты
        $dbl_click_zoom = Redux::get_option($opt_name, 'yandex_maps_enable_dbl_click_zoom');
        if ($dbl_click_zoom !== null) {
            $this->default_settings['enable_dbl_click_zoom'] = (bool) $dbl_click_zoom;
        }
        $multi_touch = Redux::get_option($opt_name, 'yandex_maps_enable_multi_touch');
        if ($multi_touch !== null) {
            $this->default_settings['enable_multi_touch'] = (bool) $multi_touch;
        }
        
        // Элементы управления картой
        $geolocation_control = Redux::get_option($opt_name, 'yandex_maps_geolocation_control');
        if ($geolocation_control !== null) {
            $this->default_settings['geolocation_control'] = (bool) $geolocation_control;
        }
        $route_button = Redux::get_option($opt_name, 'yandex_maps_route_button');
        if ($route_button !== null) {
            $this->default_settings['route_button'] = (bool) $route_button;
        }
        $search_control = Redux::get_option($opt_name, 'yandex_maps_search_control');
        if ($search_control !== null) {
            $this->default_settings['search_control'] = (bool) $search_control;
        }
        
        // Advanced / UI
        $lazy_load = Redux::get_option($opt_name, 'yandex_maps_lazy_load');
        if ($lazy_load !== null) {
            $this->default_settings['lazy_load'] = (bool) $lazy_load;
        }
        $screen_reader = Redux::get_option($opt_name, 'yandex_maps_screen_reader_support');
        if ($screen_reader !== null) {
            $this->default_settings['screen_reader_support'] = (bool) $screen_reader;
        }
        $responsive = Redux::get_option($opt_name, 'yandex_maps_responsive');
        if ($responsive !== null) {
            $this->default_settings['responsive'] = (bool) $responsive;
        }
        $mobile_optimized = Redux::get_option($opt_name, 'yandex_maps_mobile_optimized');
        if ($mobile_optimized !== null) {
            $this->default_settings['mobile_optimized'] = (bool) $mobile_optimized;
        }
        $touch_optimized = Redux::get_option($opt_name, 'yandex_maps_touch_optimized');
        if ($touch_optimized !== null) {
            $this->default_settings['touch_optimized'] = (bool) $touch_optimized;
        }
        $desktop_optimized = Redux::get_option($opt_name, 'yandex_maps_desktop_optimized');
        if ($desktop_optimized !== null) {
            $this->default_settings['desktop_optimized'] = (bool) $desktop_optimized;
        }
        $style_json = Redux::get_option($opt_name, 'yandex_maps_style_json');
        if (!empty($style_json)) {
            $this->default_settings['style_json'] = $style_json;
        }
        $color_scheme = Redux::get_option($opt_name, 'yandex_maps_color_scheme');
        if (!empty($color_scheme)) {
            $this->default_settings['color_scheme'] = $color_scheme;
        }
    }
    
    /**
     * Инициализация
     */
    private function init(): void {
        // Подключаем скрипты и стили
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // Хук для регистрации настроек
        do_action('codeweber_yandex_maps_init', $this);
    }
    
    /**
     * Подключение скриптов и стилей на фронтенде
     */
    public function enqueue_scripts(): void {
        // Если API ключ не задан — не грузим ничего
        if (!$this->has_api_key()) {
            return;
        }

        // v2: только регистрируем — render_map() подключает API, скрипт и стили
        // на страницах, где карта реально выводится (API 2.1 весит ~700 КБ и раньше
        // грузился на всех страницах сайта).
        wp_register_script(
            'yandex-maps-api',
            'https://api-maps.yandex.ru/2.1/?apikey=' . esc_attr($this->api_key) . '&lang=' . esc_attr($this->default_settings['language']),
            [],
            null,
            true
        );
        wp_register_script(
            'codeweber-yandex-maps',
            $this->url . '/assets/js/yandex-maps.js',
            array('yandex-maps-api'),
            $this->version,
            true
        );
        wp_localize_script( 'codeweber-yandex-maps', 'codeweberYandexMaps', $this->get_i18n_data() );
        wp_register_style(
            'codeweber-yandex-maps',
            $this->url . '/assets/css/yandex-maps.css',
            [],
            $this->version
        );

        // v3: на фронте API не является зависимостью — yandex-maps-v3.js сам загружает его
        // (apiV3Url), когда карта подходит к экрану или открывается её offcanvas.
        // Хэндл API оставлен зарегистрированным для совместимости.
        wp_register_script(
            'yandex-maps-api-v3',
            $this->get_api_v3_url(),
            [],
            null,
            true
        );
        wp_register_script(
            'codeweber-yandex-maps-v3',
            $this->url . '/assets/js/yandex-maps-v3.js',
            [],
            $this->version,
            true
        );
    }

    /**
     * URL JS API Яндекс Карт v3 с ключом и языком.
     *
     * @return string
     */
    private function get_api_v3_url(): string {
        return 'https://api-maps.yandex.ru/v3/?apikey=' . urlencode( $this->api_key ) . '&lang=' . urlencode( $this->default_settings['language'] );
    }
    
    /**
     * Подключение скриптов и стилей в админке (в т.ч. в редакторе блоков для превью карты)
     */
    public function enqueue_admin_scripts(string $hook_suffix): void {
        if ( ! $this->has_api_key() || empty( $this->api_key ) ) {
            return;
        }

        // Inject config for Gutenberg blocks — wp-blocks is always enqueued in the block editor,
        // so this inline script fires only there, without relying on is_block_editor() check.
        $json = wp_json_encode( $this->get_i18n_data() );
        wp_add_inline_script( 'wp-blocks', 'window.codeweberYandexMaps = ' . $json . ';', 'before' );

        // Register v3 scripts so they can be enqueued on demand (render_map or block preview)
        wp_register_script(
            'yandex-maps-api-v3',
            'https://api-maps.yandex.ru/v3/?apikey=' . urlencode( $this->api_key ) . '&lang=' . urlencode( $this->default_settings['language'] ),
            [],
            null,
            true
        );
        wp_register_script(
            'codeweber-yandex-maps-v3',
            $this->url . '/assets/js/yandex-maps-v3.js',
            [ 'yandex-maps-api-v3' ],
            $this->version,
            true
        );

        // v2 scripts — only needed when the block editor is actually open
        $screen          = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        $is_block_editor = $screen && method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor();
        if ( ! $is_block_editor ) {
            return;
        }

        // Enqueue v3 scripts for ServerSideRender preview in block editor
        wp_enqueue_script( 'yandex-maps-api-v3' );
        wp_enqueue_script( 'codeweber-yandex-maps-v3' );
        wp_enqueue_style(
            'codeweber-yandex-maps-v3',
            $this->url . '/assets/css/yandex-maps.css',
            [],
            $this->version
        );
    }
    
    /**
     * i18n данные для wp_localize_script (используется обоими JS-скриптами)
     */
    private function get_i18n_data(): array {
        return array(
            'apiKey'        => $this->api_key,
            'apiV3Url'      => $this->get_api_v3_url(),
            'language'      => $this->default_settings['language'],
            'defaultCenter' => $this->default_settings['center'],
            'defaultZoom'   => $this->default_settings['zoom'],
            'editorStyles'  => array(
                get_template_directory_uri() . '/dist/assets/css/plugins.css',
                get_template_directory_uri() . '/dist/assets/css/style.css',
                $this->url . '/assets/css/yandex-maps.css',
            ),
            // Lightweight preset list (slug + label + swatch) for the block
            // editor — the full customization arrays are resolved server-side.
            'stylePresets'  => function_exists( 'codeweber_yandex_map_style_presets' )
                ? codeweber_yandex_map_style_presets()
                : array(),
            'i18n'          => array(
                'route'         => __( 'Route', 'codeweber' ),
                'buildRoute'    => __( 'Build Route', 'codeweber' ),
                'from'          => __( 'From', 'codeweber' ),
                'to'            => __( 'To', 'codeweber' ),
                'filterByCity'  => __( 'Filter by City', 'codeweber' ),
                'allCities'     => __( 'All Cities', 'codeweber' ),
                'offices'       => __( 'Offices', 'codeweber' ),
                'city'          => __( 'City', 'codeweber' ),
                'address'       => __( 'Address', 'codeweber' ),
                'landmark'      => __( 'Landmark', 'codeweber' ),
                'phone'         => __( 'Phone', 'codeweber' ),
                'workingHours'  => __( 'Working Hours', 'codeweber' ),
                'viewDetails'   => __( 'Go', 'codeweber' ),
                // Office open/closed status. %s is the state or the time left.
                'statusNow'        => __( 'Today: %s', 'codeweber' ),
                'statusOpen'       => _x( 'Open', 'office status', 'codeweber' ),
                'statusClosed'     => _x( 'Closed', 'office status', 'codeweber' ),
                'statusDayOff'     => _x( 'Day off', 'office status', 'codeweber' ),
                'statusBreakUntil' => __( 'Break until %s', 'codeweber' ),
                'statusOpensIn'    => __( 'Opens in %s', 'codeweber' ),
                'statusClosesIn'   => __( 'Closes in %s', 'codeweber' ),
                'statusBreakIn'    => __( 'Break in %s', 'codeweber' ),
                'statusTomorrow'      => __( 'Tomorrow: %s', 'codeweber' ),
                'statusOpensTomorrow' => __( 'Opens tomorrow at %s', 'codeweber' ),
                'statusOpensAt'       => __( 'Opens at %s', 'codeweber' ),
                // Plural forms picked in JS through Intl.PluralRules: [one, few, many].
                'minuteForms'      => array(
                    _x( '%d minute', 'plural form for 1, 21, 31…', 'codeweber' ),
                    _x( '%d minutes', 'plural form for 2-4, 22-24…', 'codeweber' ),
                    _x( '%d minutes', 'plural form for 5-20, 25-30…', 'codeweber' ),
                ),
            ),
        );
    }

    /**
     * Получить API ключ
     * 
     * @return string
     */
    public function get_api_key(): string {
        return $this->api_key;
    }
    
    /**
     * Проверить, есть ли API ключ
     * 
     * @return bool
     */
    public function has_api_key(): bool {
        // Перепроверяем ключ на случай, если Redux инициализировался позже конструктора
        if (empty($this->api_key) && class_exists('Redux')) {
            global $opt_name;
            if (empty($opt_name)) {
                $opt_name = 'redux_demo';
            }
            $this->api_key = Redux::get_option($opt_name, 'yandexapi');
        }
        return !empty($this->api_key);
    }
    
    /**
     * Рендеринг карты
     * 
     * @param array $args Настройки карты
     * @param array $markers Массив маркеров
     * @return string HTML код карты
     */
    public function render_map(array $args = [], array $markers = []): string {
        if (!$this->has_api_key()) {
            return '<div class="alert alert-warning">' . __('Yandex Maps API key is not configured.', 'codeweber') . '</div>';
        }
        
        // Объединяем настройки с дефолтными
        $settings    = wp_parse_args( $args, $this->default_settings );
        $api_version = isset( $settings['api_version'] ) ? intval( $settings['api_version'] ) : 2;

        // Генерируем уникальный ID для карты (или используем переданный)
        $map_id = ! empty( $settings['map_id'] ) ? $settings['map_id'] : 'yandex-map-' . uniqid();

        // Удаляем searchControl из массива controls, если опция отключена
        $controls = $settings['controls'];
        if ( ! $settings['search_control'] ) {
            $key = array_search( 'searchControl', $controls );
            if ( $key !== false ) {
                unset( $controls[ $key ] );
                $controls = array_values( $controls );
            }
        }

        // Подготавливаем маркеры
        $prepared_markers = $this->prepare_markers( $markers, $settings );

        // Центр карты: v3 использует [longitude, latitude], v2 — [latitude, longitude]
        $center = $settings['center'];
        if ( $api_version === 3 ) {
            $center = array( $settings['center'][1], $settings['center'][0] );
        }

        // Подготавливаем данные для JavaScript
        $map_data = array(
            'id' => $map_id,
            'center' => $center,
            'zoom' => $settings['zoom'],
            'mapType' => $settings['map_type'],
            'controls' => $controls,
            'enableScrollZoom' => $settings['enable_scroll_zoom'],
            'enableDrag' => $settings['enable_drag'],
            'enableDblClickZoom' => $settings['enable_dbl_click_zoom'],
            'enableMultiTouch' => $settings['enable_multi_touch'],
            'geolocationControl' => $settings['geolocation_control'],
            'routeButton' => $settings['route_button'],
            'autoFitBounds' => $settings['auto_fit_bounds'],
            'markers' => $prepared_markers,
            'markerSettings' => array(
                'type' => $settings['marker_type'],
                'preset' => $settings['marker_preset'],
                'color' => $settings['marker_color'],
                'logo' => $settings['marker_logo'],
                'logoSize' => $settings['marker_logo_size'],
                'icon' => $settings['marker_icon'],
                'size' => intval($settings['marker_size']),
            ),
            'sidebar' => array(
                'show' => $settings['show_sidebar'],
                'position' => $settings['sidebar_position'],
                'style' => isset($settings['sidebar_style']) && $settings['sidebar_style'] === 'compact' ? 'compact' : 'default',
                'title' => $settings['sidebar_title'],
                'showFilters' => $settings['show_filters'],
                'filterByCity' => $settings['filter_by_city'],
                'filterByCategory' => $settings['filter_by_category'],
                'fields' => wp_parse_args(isset($settings['sidebar_fields']) && is_array($settings['sidebar_fields']) ? $settings['sidebar_fields'] : array(), array(
                    'showTitle' => true,
                    'showCity' => true,
                    'showAddress' => false,
                    'showLandmark' => false,
                    'showStatus' => false,
                    'showPhone' => false,
                    'showWorkingHours' => true,
                    'showDescription' => true,
                )),
            ),
            'route' => array(
                'show' => $settings['show_route'],
                'type' => $settings['route_type'],
                'startPoint' => $settings['route_start_point'],
            ),
            'clusterer' => array(
                'enabled' => $settings['clusterer'],
                'preset' => $settings['clusterer_preset'],
            ),
            'balloon' => array(
                'template' => $settings['balloon_template'],
                'maxWidth' => $settings['balloon_max_width'],
                'minWidth' => isset($settings['balloon_min_width']) ? intval($settings['balloon_min_width']) : 0,
                'closeButton' => $settings['balloon_close_button'],
                'autoPan' => $settings['balloon_auto_pan'],
                'layout' => $settings['balloon_layout'],
                'contentLayout' => $settings['balloon_content_layout'],
                'fields' => !empty($settings['balloon_fields']) && is_array($settings['balloon_fields']) 
                    ? $settings['balloon_fields'] 
                    : array(
                        'showCity' => true,
                        'showAddress' => true,
                        'showPhone' => true,
                        'showWorkingHours' => true,
                        'showLink' => true,
                        'showDescription' => false,
                    ),
            ),
            'markerBehavior' => array(
                'openBalloonOnClick' => $settings['marker_open_balloon_on_click'],
                'autoOpenBalloon' => $settings['marker_auto_open_balloon'],
                'hintAutoPan' => $settings['marker_hint_auto_pan'],
                'balloonAutoPan' => $settings['marker_balloon_auto_pan'],
            ),
            'ui' => array(
                'responsive' => $settings['responsive'],
                'mobileOptimized' => $settings['mobile_optimized'],
                'touchOptimized' => $settings['touch_optimized'],
                'desktopOptimized' => $settings['desktop_optimized'],
                'screenReaderSupport' => $settings['screen_reader_support'],
            ),
            'lazyLoad'  => $settings['lazy_load'],
            'styleJson' => $settings['style_json'],
        );

        // v3-специфичные поля
        if ( $api_version === 3 ) {
            $map_data['apiVersion'] = 3;

            $scheme = isset( $settings['color_scheme'] ) ? $settings['color_scheme'] : 'light';
            $custom = isset( $settings['color_scheme_custom'] ) ? $settings['color_scheme_custom'] : '';

            // Приоритет: ручной JSON > именованный пресет из реестра.
            // Если схема — слаг пресета и ручной JSON не задан, подставляем
            // полный customization-массив пресета через существующий путь
            // colorSchemeCustom (scheme = 'custom') в yandex-maps-v3.js.
            if ( empty( $custom ) && function_exists( 'codeweber_yandex_map_load_preset' ) ) {
                $preset = codeweber_yandex_map_load_preset( (string) $scheme );
                if ( ! empty( $preset ) ) {
                    $scheme = 'custom';
                    $custom = wp_json_encode( $preset );
                }
            }

            $map_data['colorScheme']       = $scheme;
            $map_data['colorSchemeCustom'] = $custom;
            $marker_click_zoom = class_exists( 'Redux' ) ? Redux::get_option( 'redux_demo', 'yandex_maps_marker_zoom' ) : null;
            $map_data['markerClickZoom'] = $marker_click_zoom ? (int) $marker_click_zoom : 15;
        }

        // Подключаем нужные скрипты. v3: API грузит сам yandex-maps-v3.js по требованию.
        if ( $api_version === 3 ) {
            wp_enqueue_script( 'codeweber-yandex-maps-v3' );
            wp_localize_script( 'codeweber-yandex-maps-v3', 'codeweberYandexMaps', $this->get_i18n_data() );
            wp_enqueue_style( 'codeweber-yandex-maps' );
        } else {
            wp_enqueue_script( 'yandex-maps-api' );
            wp_enqueue_script( 'codeweber-yandex-maps' );
            wp_enqueue_style( 'codeweber-yandex-maps' );
        }

        // Стили для карты
        $map_style = sprintf(
            'width: %s; height: %spx; border-radius: %spx;',
            esc_attr( $settings['width'] ),
            esc_attr( $settings['height'] ),
            esc_attr( $settings['border_radius'] )
        );

        // Мобильная высота: перебивает инлайн-высоту на экранах < 768px (Bootstrap md)
        $height_mobile = isset($settings['height_mobile']) ? intval($settings['height_mobile']) : 0;

        ob_start();
        if ($height_mobile > 0) {
            printf(
                '<style>@media (max-width: 767.98px){#%s{height:%dpx !important;}}</style>',
                esc_attr($map_id),
                $height_mobile
            );
        }
        ?>
        <div class="codeweber-yandex-map-wrapper position-relative w-100" data-map-config="<?php echo esc_attr(wp_json_encode($map_data)); ?>">
            <div class="spinner spinner-overlay" id="<?php echo esc_attr($map_id); ?>-loader"></div>
            <div id="<?php echo esc_attr($map_id); ?>" class="codeweber-yandex-map w-100 overflow-hidden" style="<?php echo $map_style; ?>"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Подготовка маркеров для карты
     * 
     * @param array $markers Массив маркеров
     * @param array $settings Настройки
     * @return array Подготовленные маркеры
     */
    private function prepare_markers(array $markers, array $settings): array {
        $prepared = [];

        foreach ($markers as $marker) {
            // Проверяем обязательные поля
            if (empty($marker['latitude']) || empty($marker['longitude'])) {
                continue;
            }
            
            $prepared_marker = array(
                'id' => isset($marker['id']) ? $marker['id'] : uniqid(),
                'latitude' => floatval($marker['latitude']),
                'longitude' => floatval($marker['longitude']),
                'title' => isset($marker['title']) ? $marker['title'] : '',
                'balloonContent' => isset($marker['balloonContent']) ? $marker['balloonContent'] : '',
                'balloonContentHeader' => isset($marker['balloonContentHeader']) ? $marker['balloonContentHeader'] : '',
                'hintContent' => isset($marker['hintContent']) ? $marker['hintContent'] : '',
                'city' => isset($marker['city']) ? $marker['city'] : '',
                'category' => isset($marker['category']) ? $marker['category'] : '',
                'link' => isset($marker['link']) ? $marker['link'] : '',
                // Дополнительные поля для балуна офиса
                'address' => isset($marker['address']) ? $marker['address'] : '',
                'landmark' => isset($marker['landmark']) ? $marker['landmark'] : '',
                'phone' => isset($marker['phone']) ? $marker['phone'] : '',
                'phones' => isset($marker['phones']) && is_array($marker['phones']) ? array_values($marker['phones']) : [],
                'workingHours' => isset($marker['workingHours']) ? $marker['workingHours'] : '',
                'description' => isset($marker['description']) ? $marker['description'] : '',
                'image' => isset($marker['image']) ? $marker['image'] : '',
            );

            $office_id = isset($marker['id']) ? absint($marker['id']) : 0;
            if ($office_id && get_post_type($office_id) === 'offices' && function_exists('codeweber_get_office_hours')) {
                $prepared_marker['officeHours'] = codeweber_get_office_hours($office_id);

                // The structured repeater is the canonical schedule storage.
                // Older offices may also have _office_working_hours, but newly
                // created offices should not need that legacy text field.
                if (empty($prepared_marker['workingHours']) && function_exists('codeweber_format_office_hours')) {
                    $prepared_marker['workingHours'] = codeweber_format_office_hours($office_id);
                }

                $prepared_marker['timezone'] = wp_timezone_string();
                $prepared_marker['landmark'] = get_post_meta($office_id, '_office_landmark', true);
                $office_phones = get_post_meta($office_id, '_office_phones', true);
                if (is_array($office_phones) && !empty($office_phones)) {
                    $prepared_marker['phones'] = array_values(array_filter(array_map('sanitize_text_field', $office_phones)));
                }
            }
            
            // Если используется кастомный маркер или логотип
            if ($settings['marker_type'] === 'custom' || $settings['marker_type'] === 'logo') {
                $prepared_marker['icon'] = array(
                    'type' => $settings['marker_type'],
                    'preset' => $settings['marker_preset'],
                    'color' => $settings['marker_color'],
                    'logo' => $settings['marker_logo'],
                    'logoSize' => $settings['marker_logo_size'],
                );
            }
            
            $prepared[] = $prepared_marker;
        }

        return $prepared;
    }
    
    /**
     * Получить настройки по умолчанию
     * 
     * @return array
     */
    public function get_default_settings(): array {
        return $this->default_settings;
    }
    
    /**
     * Получить путь к модулю
     * 
     * @return string
     */
    public function get_path(): string {
        return $this->path;
    }
    
    /**
     * Получить URL модуля
     * 
     * @return string
     */
    public function get_url(): string {
        return $this->url;
    }
    
    /**
     * Получить версию модуля
     * 
     * @return string
     */
    public function get_version(): string {
        return $this->version;
    }
}
