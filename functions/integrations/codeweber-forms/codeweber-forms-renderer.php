<?php
/**
 * CodeWeber Forms Renderer
 * 
 * Form rendering on frontend
 * 
 * @package Codeweber
 */

if (!defined('ABSPATH')) {
    exit;
}

class CodeweberFormsRenderer {
    /**
     * Render form
     */
    public function render($form_id, $form_config) {
        // Если передан объект поста CPT
        if (is_object($form_config) && $form_config instanceof WP_Post) {
            return $this->render_from_cpt($form_config);
        }
        
        // Если передан массив конфигурации
        if (is_array($form_config)) {
            return $this->render_from_config($form_id, $form_config);
        }
        
        return '<p>' . __('Invalid form configuration.', 'codeweber') . '</p>';
    }
    
    /**
     * Render form from CPT post
     */
    private function render_from_cpt($post) {
        // Парсим Gutenberg блоки из post_content
        $blocks = parse_blocks($post->post_content);
        
        $form_block = null;
        foreach ($blocks as $block) {
            if ($block['blockName'] === 'codeweber-blocks/form') {
                $form_block = $block;
                break;
            }
        }
        
        if (!$form_block) {
            return '<p>' . __('Form block not found.', 'codeweber') . '</p>';
        }
        
        // Определяем режим: multi-page (есть form-page блоки) или single-page
        $has_pages = false;
        if (!empty($form_block['innerBlocks'])) {
            foreach ($form_block['innerBlocks'] as $inner_block) {
                if (($inner_block['blockName'] ?? '') === 'codeweber-blocks/form-page') {
                    $has_pages = true;
                    break;
                }
            }
        }

        // Извлекаем поля и кнопки из innerBlocks
        // Также рендерим другие блоки (например, heading-subtitle)
        $fields = [];
        $pages = [];
        $submit_buttons = [];
        $other_blocks_html = '';
        $has_filepond = false;
        if (!empty($form_block['innerBlocks'])) {
            foreach ($form_block['innerBlocks'] as $inner_block) {
                $block_name = $inner_block['blockName'] ?? '';

                if ($has_pages && $block_name === 'codeweber-blocks/form-page') {
                    // Multi-page: собираем поля каждой страницы
                    $page_attrs   = $inner_block['attrs'] ?? [];
                    $page_fields  = [];
                    $page_buttons = [];
                    foreach ($inner_block['innerBlocks'] ?? [] as $page_block) {
                        $pbn = $page_block['blockName'] ?? '';
                        if ($pbn === 'codeweber-blocks/form-field') {
                            $fa = $page_block['attrs'] ?? [];
                            if (($fa['fieldType'] ?? '') === 'file') {
                                $has_filepond = true;
                            }
                            $page_fields[] = $fa;
                        } elseif ($pbn === 'codeweber-blocks/submit-button') {
                            $page_buttons[] = $page_block['attrs'] ?? [];
                        }
                    }
                    $pages[] = array_merge($page_attrs, [
                        'fields'         => $page_fields,
                        'submit_buttons' => $page_buttons,
                    ]);
                } elseif (!$has_pages && $block_name === 'codeweber-blocks/form-field') {
                    $field_attrs = $inner_block['attrs'] ?? [];
                    if (($field_attrs['fieldType'] ?? '') === 'file') {
                        $has_filepond = true;
                    }
                    $fields[] = $field_attrs;
                } elseif (!$has_pages && $block_name === 'codeweber-blocks/submit-button') {
                    $submit_buttons[] = $inner_block['attrs'];
                } else {
                    // Рендерим все остальные блоки (например, heading-subtitle)
                    $other_blocks_html .= render_block($inner_block);
                }
            }
        }

        // Enqueue FilePond if needed
        if ($has_filepond) {
            if (class_exists('\Codeweber\Blocks\Plugin')) {
                \Codeweber\Blocks\Plugin::enqueue_filepond();
            }
        }

        // Извлекаем все атрибуты блока (включая formGap*)
        $block_attrs = $form_block['attrs'] ?? [];

        $form_config = [
            'fields'         => $fields,
            'pages'          => $pages,
            'submit_buttons' => $submit_buttons,
            'settings'       => array_merge(
                $block_attrs,
                [
                    'cptTitle'       => $post->post_title,
                    'recipientEmail' => get_post_meta($post->ID, '_form_recipient_email', true),
                    'senderEmail'    => get_post_meta($post->ID, '_form_sender_email', true),
                    'senderName'     => get_post_meta($post->ID, '_form_sender_name', true),
                    'subject'        => get_post_meta($post->ID, '_form_subject', true),
                ]
            ),
        ];
        
        // НОВОЕ: Извлекаем тип формы из блока или метаполя
        if (!empty($block_attrs['formType'])) {
            $form_config['type'] = sanitize_text_field($block_attrs['formType']);
        } else {
            $form_type = get_post_meta($post->ID, '_form_type', true);
            if (!empty($form_type)) {
                $form_config['type'] = $form_type;
            }
        }
        
        // Рендерим другие блоки (например, heading-subtitle) перед формой
        $output = '';
        if (!empty($other_blocks_html)) {
            $output .= $other_blocks_html;
        }
        
        // Рендерим форму (заголовок теперь добавляется в render_from_config())
        $output .= $this->render_from_config($post->ID, $form_config);
        
        return $output;
    }
    
    /**
     * Render form from configuration array
     */
    private function render_from_config($form_id, $config) {
        $fields = $config['fields'] ?? [];
        $pages  = $config['pages']  ?? [];
        $settings = $config['settings'] ?? [];

        // Прочие блоки (например, heading-subtitle), переданные через конфиг.
        // Рендерятся перед формой — так же, как в render_from_cpt().
        // Ключ отсутствует в конфиге render_from_cpt(), поэтому двойного вывода нет.
        $other_blocks_html = $config['other_blocks_html'] ?? '';

        // Multi-page mode
        if (!empty($pages)) {
            return $other_blocks_html . $this->render_multipage($form_id, $config);
        }
        
        // Check for FilePond fields and enqueue scripts if needed
        // FilePond всегда используется для полей типа file
        $has_filepond = false;
        foreach ($fields as $field) {
            if (($field['fieldType'] ?? '') === 'file') {
                $has_filepond = true;
                break;
            }
        }
        
        if ($has_filepond) {
            if (class_exists('\Codeweber\Blocks\Plugin')) {
                \Codeweber\Blocks\Plugin::enqueue_filepond();
            }
        }
        
        // Получаем кнопки из блоков submit-button
        $submit_buttons = $config['submit_buttons'] ?? [];
        
        // Получаем form_id из конфигурации, если не передан
        // form_id может быть как числом (CPT формы), так и строкой (встроенные формы)
        if (empty($form_id) && !empty($config['id'])) {
            $form_id = is_numeric($config['id']) ? intval($config['id']) : $config['id'];
        }
        
        // Генерируем уникальный ID формы для каждого экземпляра на странице
        // Используем статический счетчик, чтобы гарантировать уникальность
        static $form_instance_counter = 0;
        $form_instance_counter++;
        $form_unique_id = 'form-' . ($form_id ?: uniqid()) . '-' . $form_instance_counter;
        
        // Настройки формы
        // internalName — логическое имя формы (если задано через шорткод name).
        // formTitle — заголовок формы (берётся из CPT title / настроек).
        $form_name = $settings['internalName'] ?? ($settings['cptTitle'] ?? ($settings['formTitle'] ?? 'Contact Form'));
        $recipient_email = $settings['recipientEmail'] ?? get_option('admin_email');
        $success_message = $settings['successMessage'] ?? __('Thank you! Your message has been sent.', 'codeweber');
        $error_message = $settings['errorMessage'] ?? __('An error occurred. Please try again.', 'codeweber');
        
        // НОВОЕ: Получаем тип формы через единую функцию
        $form_type = CodeweberFormsCore::get_form_type($form_id, $config);
        $is_newsletter_form = ($form_type === 'newsletter');
        
        // Для newsletter формы используем "Join" с переводом (fallback, если нет блоков submit-button)
        if ($is_newsletter_form) {
            // Всегда переводим "Join", даже если он указан в настройках
            if (!empty($settings['submitButtonText'])) {
                $button_text = trim($settings['submitButtonText']);
                // Если текст "Join" (в любом регистре), переводим его
                if (strtolower($button_text) === 'join') {
                    $submit_button_text = __('Join', 'codeweber');
                } else {
                    // Иначе используем как есть (может быть уже переведен или кастомный текст)
                    $submit_button_text = $button_text;
                }
            } else {
                $submit_button_text = __('Join', 'codeweber');
            }
        } else {
            $submit_button_text = $settings['submitButtonText'] ?? __('Send Message', 'codeweber');
        }
        $submit_button_class = $settings['submitButtonClass'] ?? 'btn btn-primary';
        
        // Honeypot для защиты от спама (не для newsletter форм)
        $honeypot_field = '';
        if (!$is_newsletter_form && !empty($settings['enableCaptcha']) && $settings['captchaType'] === 'honeypot') {
            $honeypot_field = '<input type="text" name="form_honeypot" value="" style="display:none !important; visibility:hidden !important;" tabindex="-1" autocomplete="off">';
        }
        
        // Получаем blockClass, blockData, blockId из настроек
        $block_class = $settings['blockClass'] ?? '';
        $block_data = $settings['blockData'] ?? '';
        $block_id = $settings['blockId'] ?? '';
        
        // Формируем классы для формы
        $form_classes = ['codeweber-form', 'needs-validation'];
        if ($is_newsletter_form) {
            $form_classes[] = 'newsletter-subscription-form';
        }
        if ($block_class) {
            $form_classes[] = $block_class;
        }
        
        // Формируем ID для формы (приоритет: blockId > form_unique_id)
        $form_element_id = $block_id ?: $form_unique_id;
        
        // Формируем data-атрибуты
        // data-form-name: используем internalName приоритетно, иначе formTitle, иначе дефолт
        $data_form_name = $settings['internalName'] ?? $form_name;

        $form_data_attrs = [
            'data-form-id' => $form_id,
            'data-form-type' => $form_type, // НОВОЕ: Добавляем тип формы
            'data-form-name' => $data_form_name,
            'data-handled-by' => 'codeweber-forms-universal',
        ];
        
        // Добавляем blockData как data-атрибуты
        if ($block_data) {
            // Пробуем распарсить как JSON
            $parsed_data = json_decode($block_data, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($parsed_data)) {
                // Если это валидный JSON массив, добавляем каждый ключ как data-атрибут
                foreach ($parsed_data as $key => $value) {
                    $form_data_attrs['data-' . sanitize_key($key)] = esc_attr($value);
                }
            } else {
                // Если не JSON, добавляем как data-custom
                $form_data_attrs['data-custom'] = esc_attr($block_data);
            }
        }
        
        ob_start();
        echo $other_blocks_html;
        ?>
        <form
            id="<?php echo esc_attr($form_element_id); ?>" 
            class="<?php echo esc_attr(implode(' ', $form_classes)); ?>"
            <?php foreach ($form_data_attrs as $attr_name => $attr_value): ?>
                <?php echo esc_attr($attr_name); ?>="<?php echo esc_attr($attr_value); ?>"
            <?php endforeach; ?>
            method="post"
            enctype="multipart/form-data"
            novalidate
        >
            <?php wp_nonce_field('codeweber_form_submit', 'form_nonce'); ?>
            <?php echo $honeypot_field; ?>
            
            <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">
            <input type="hidden" name="cwf_token" value="<?php echo esc_attr( CodeweberFormsToken::generate( $form_id ) ); ?>">
            <?php if (!$is_newsletter_form): ?>
                <input type="hidden" name="form_honeypot" value="">
            <?php endif; ?>
            <div class="form-messages" style="display: none;"></div>
            
            <?php 
            // Проверяем, есть ли поле типа newsletter (которое рендерится с кнопкой внутри)
            $has_newsletter_field = false;
            foreach ($fields as $field) {
                if (($field['fieldType'] ?? '') === 'newsletter') {
                    $has_newsletter_field = true;
                    break;
                }
            }
            
            // Для newsletter формы с одним email полем (БЕЗ newsletter типа) используем специальную верстку
            // Проверяем как тип 'email', но НЕ 'newsletter' (newsletter рендерится через render.php с кнопкой)
            $has_single_email = count($fields) === 1 && !empty($fields[0]) && 
                ($fields[0]['fieldType'] ?? '') === 'email' && !$has_newsletter_field;
            
            // Если newsletter форма, но поля не найдены, создаем дефолтное email поле
            if ($is_newsletter_form && empty($fields) && !$has_newsletter_field) {
                $fields = [[
                    'fieldType' => 'email',
                    'fieldName' => 'email',
                    'fieldLabel' => __('Email Address', 'codeweber'),
                    'placeholder' => __('Email Address', 'codeweber'),
                    'isRequired' => true
                ]];
                $has_single_email = true;
            }
            
            // Если есть поле newsletter, НЕ используем специальную верстку - поле само рендерится с кнопкой
            // УБРАНО: Специальная верстка для newsletter формы больше не используется
            // Теперь newsletter поле рендерится через render.php с кнопкой внутри
            // Кнопка рендерится ТОЛЬКО если:
            // 1. Добавлена через блок submit-button в редакторе Gutenberg
            // 2. Или используется поле типа newsletter (которое содержит кнопку внутри)
            
            // Все формы (включая newsletter) рендерятся через стандартную верстку
            // Кнопка добавляется только через блок submit-button или поле newsletter
            ?>
                <!-- Стандартная верстка для всех форм -->
                <?php
                // Генерируем классы Gap (логика соответствует helpers.js getGapClasses)
                // getGapClasses генерирует классы для всех трех типов одновременно (g, gx, gy)
                $gap_classes = [];
                
                // Функция для генерации классов gap для одного типа (соответствует getGapClassesForType из helpers.js)
                $get_gap_classes_for_type = function($settings, $gap_type_prefix) {
                    $classes = [];
                    $suffix = $gap_type_prefix === 'g' ? '' : ($gap_type_prefix === 'gx' ? 'X' : 'Y');
                    
                    // Получаем значения для текущего типа (соответствует helpers.js строка 66-74)
                    $gap_default = $settings["formGap{$suffix}"] ?? '';
                    $gap_xs = $settings["formGap{$suffix}Xs"] ?? '';
                    $gap_sm = $settings["formGap{$suffix}Sm"] ?? '';
                    $gap_md = $settings["formGap{$suffix}Md"] ?? '';
                    $gap_lg = $settings["formGap{$suffix}Lg"] ?? '';
                    $gap_xl = $settings["formGap{$suffix}Xl"] ?? '';
                    $gap_xxl = $settings["formGap{$suffix}Xxl"] ?? '';
                    
                    // Базовое значение (default breakpoint) - соответствует helpers.js строка 77-79
                    // Важно: проверяем !== '', чтобы "0" обрабатывалось корректно
                    if ($gap_default !== '' && $gap_default !== null) {
                        $classes[] = "{$gap_type_prefix}-{$gap_default}";
                    }
                    // XS breakpoint - соответствует helpers.js строка 81-83
                    if ($gap_xs !== '' && $gap_xs !== null) {
                        $classes[] = "{$gap_type_prefix}-{$gap_xs}";
                    }
                    // Остальные breakpoints - соответствует helpers.js строка 85-99
                    if ($gap_sm !== '' && $gap_sm !== null) {
                        $classes[] = "{$gap_type_prefix}-sm-{$gap_sm}";
                    }
                    if ($gap_md !== '' && $gap_md !== null) {
                        $classes[] = "{$gap_type_prefix}-md-{$gap_md}";
                    }
                    if ($gap_lg !== '' && $gap_lg !== null) {
                        $classes[] = "{$gap_type_prefix}-lg-{$gap_lg}";
                    }
                    if ($gap_xl !== '' && $gap_xl !== null) {
                        $classes[] = "{$gap_type_prefix}-xl-{$gap_xl}";
                    }
                    if ($gap_xxl !== '' && $gap_xxl !== null) {
                        $classes[] = "{$gap_type_prefix}-xxl-{$gap_xxl}";
                    }
                    
                    return $classes;
                };
                
                // Собираем классы для всех трех типов одновременно (соответствует getGapClasses из helpers.js)
                $gap_classes = array_merge(
                    $get_gap_classes_for_type($settings, 'g'),   // General (g-*)
                    $get_gap_classes_for_type($settings, 'gx'),  // Horizontal (gx-*)
                    $get_gap_classes_for_type($settings, 'gy')   // Vertical (gy-*)
                );
                
                // Формируем классы для row (как в save.js)
                $row_classes = ['row'];
                if (!empty($gap_classes)) {
                    $row_classes = array_merge($row_classes, $gap_classes);
                } else {
                    // Если нет классов gap, проверяем formGap
                    // Важно: проверяем !== '', чтобы "0" обрабатывалось корректно
                    $form_gap_value = $settings['formGap'] ?? '';
                    if ($form_gap_value !== '' && $form_gap_value !== null) {
                        $row_classes[] = "g-{$form_gap_value}";
                    } else {
                        // Дефолт из block.json (не сохраняется, если не было изменено)
                        $row_classes[] = 'g-4';
                    }
                }
                
                // Добавляем классы выравнивания к элементу с row (для фронтенда)
                $alignment_classes = [];
                if (!empty($settings['formAlignItems'])) {
                    $alignment_classes[] = trim($settings['formAlignItems']);
                }
                if (!empty($settings['formJustifyContent'])) {
                    $alignment_classes[] = 'd-flex';
                    $alignment_classes[] = trim($settings['formJustifyContent']);
                }
                if (!empty($settings['formTextAlign'])) {
                    $alignment_classes[] = trim($settings['formTextAlign']);
                }
                if (!empty($settings['formPosition'])) {
                    $alignment_classes[] = trim($settings['formPosition']);
                }
                
                // Объединяем все классы
                $row_classes = array_merge($row_classes, $alignment_classes);
                $row_class = implode(' ', array_filter($row_classes));
                
                ?>
                <div class="<?php echo esc_attr($row_class); ?>">
                    <?php foreach ($fields as $field): ?>
                        <?php 
                        // Временная отладка для newsletter
                        if (current_user_can('manage_options') && !empty($_GET['debug_form']) && ($field['fieldType'] ?? '') === 'newsletter') {
                            echo '<!-- DEBUG: Rendering newsletter field: ' . print_r($field, true) . ' -->';
                        }
                        echo $this->render_field($field, $form_id); 
                        ?>
                    <?php endforeach; ?>
                </div>
                
                <?php
                // Получаем класс скругления кнопки из темы
                $button_radius_class = class_exists('Codeweber_Options') ? Codeweber_Options::style('button') : '';
                
                // Рендерим кнопки из блоков submit-button (добавленных в редакторе Gutenberg)
                // $submit_buttons уже получены из $config в начале метода render_from_config
                if (!empty($submit_buttons)) {
                    foreach ($submit_buttons as $button_attrs) {
                        $button_text = $button_attrs['buttonText'] ?? __('Send Message', 'codeweber');
                        $block_class = $button_attrs['blockClass'] ?? '';

                        // styleMode 'custom' — свободные классы из buttonClass (легаси-поведение).
                        // В комменте блока атрибуты с дефолтными значениями опускаются, поэтому
                        // легаси-блок без пересохранения распознаём по кастомному buttonClass.
                        $raw_button_class = trim($button_attrs['buttonClass'] ?? '');
                        $style_mode = $button_attrs['styleMode'] ?? null;
                        $is_custom = $style_mode === 'custom'
                            || ($style_mode === null && $raw_button_class !== '' && $raw_button_class !== 'btn btn-primary');

                        $left_icon = '';
                        $right_icon = '';

                        if ($is_custom) {
                            $button_class = $raw_button_class !== '' ? $raw_button_class : 'btn btn-primary';
                            // Легаси: скругление темы + btn-icon btn-icon-start как раньше
                            $final_button_class = trim($button_class . ' ' . $button_radius_class . ' btn-icon btn-icon-start');
                        } else {
                            // PHP-порт getClassNames() из блока Button для подмножества submit
                            // (solid / icon / expand); классы совпадают с save.js блока
                            $type     = $button_attrs['ButtonType'] ?? 'solid';
                            $style    = $button_attrs['ButtonStyle'] ?? 'solid';
                            $color    = $button_attrs['ButtonColor'] ?? 'primary';
                            $shape    = $button_attrs['ButtonShape'] ?? 'theme';
                            $size     = $button_attrs['ButtonSize'] ?? '';
                            $gradient = $button_attrs['ButtonGradientColor'] ?? '';
                            $icon_pos = $button_attrs['ButtonIconPosition'] ?? 'left';
                            $left_icon  = $button_attrs['LeftIcon'] ?? '';
                            $right_icon = $button_attrs['RightIcon'] ?? '';

                            $classes = ['btn'];
                            if (in_array($type, ['solid', 'icon'], true)) {
                                $classes[] = 'has-ripple';
                                if ($size !== '') {
                                    $classes[] = $size;
                                }
                            }
                            if ($type === 'expand') {
                                $classes[] = 'btn-expand';
                                $classes[] = 'rounded-pill';
                            }
                            if ($type === 'icon') {
                                $classes[] = $icon_pos === 'right' ? 'btn-icon btn-icon-end' : 'btn-icon btn-icon-start';
                            }

                            if (in_array($style, ['solid', 'outline', 'soft'], true)) {
                                $prefix    = $style === 'solid' ? 'btn-' : 'btn-' . $style . '-';
                                $classes[] = $prefix . $color;
                            } elseif (in_array($style, ['gradient', 'outline-gradient'], true) && $gradient !== '') {
                                $classes[] = $style === 'gradient' ? 'btn-gradient' : 'btn-outline-gradient';
                                $classes[] = strpos($gradient, 'gradient-') === 0 ? $gradient : 'gradient-' . $gradient;
                            }

                            // Форма: theme → скругление из настроек темы; иначе — свой класс
                            if (in_array($type, ['solid', 'icon'], true)) {
                                if ($shape === 'theme') {
                                    if ($button_radius_class !== '') {
                                        $classes[] = trim($button_radius_class);
                                    }
                                } elseif ($shape !== '') {
                                    $classes[] = $shape;
                                }
                            }

                            $final_button_class = implode(' ', array_filter($classes));
                        }
                        ?>
                        <div class="form-submit-wrapper mt-4 <?php echo esc_attr($block_class); ?>">
                            <button
                                type="submit"
                                class="<?php echo esc_attr($final_button_class); ?>"
                                data-loading-text="<?php echo esc_attr(__('Sending', 'codeweber')); ?>"
                            >
                                <?php if ($left_icon !== '') : ?><i class="<?php echo esc_attr($left_icon); ?>"></i><?php endif; ?>
                                <span><?php echo esc_html($button_text); ?></span>
                                <?php if ($right_icon !== '') : ?><i class="<?php echo esc_attr($right_icon); ?>"></i><?php endif; ?>
                            </button>
                        </div>
                        <?php
                    }
                }
                // УБРАНО: Fallback кнопка больше не рендерится автоматически
                // Кнопка рендерится ТОЛЬКО если:
                // 1. Добавлена через блок submit-button в редакторе Gutenberg
                // 2. Или используется поле типа newsletter (которое содержит кнопку внутри через render.php)
                ?>
        </form>
        <?php
        $rendered_form = ob_get_clean();
        
        // Заголовок теперь управляется через блок Title, поэтому не выводим его здесь
        return $rendered_form;
    }
    
    /**
     * Проверяет, является ли форма newsletter формой
     */
    private function is_newsletter_form($form_id, $form_name) {
        // 1) Встроенная форма по строковому идентификатору (НЕ переводим, это технический ключ)
        if (is_string($form_id)) {
            $id_lower = strtolower($form_id);
            if ($id_lower === 'newsletter') {
                return true;
            }
        }

        // 2) Формы‑записи CPT: определяем по метаполю `_form_type = newsletter`
        if ($form_id && is_numeric($form_id)) {
            $form_type = get_post_meta((int) $form_id, '_form_type', true);
            if ($form_type === 'newsletter') {
                return true;
            }
        }

        // Название формы (`form_name`) в определении типа НЕ участвует,
        // чтобы переводы названия никак не влияли на логику.
        return false;
    }
    
    /**
     * Render single form field
     */
    private function render_field($field, $form_id = 0) {
        // Check for inline button BEFORE other processing
        $enable_inline_button = isset($field['enableInlineButton']) && ($field['enableInlineButton'] === true || $field['enableInlineButton'] === 'true' || $field['enableInlineButton'] === 1);
        $field_type = $field['fieldType'] ?? 'text';
        $inline_button_supported_types = ['text', 'email', 'tel', 'url', 'number', 'date', 'time', 'author_role', 'company'];
        $inline_button_enabled = $enable_inline_button && in_array($field_type, $inline_button_supported_types) && $field_type !== 'newsletter';
        
        
        // For fields with inline button, use render.php (like newsletter)
        if ($inline_button_enabled) {
            
            // Use render.php for inline button fields
            $render_path = WP_PLUGIN_DIR . '/codeweber-gutenberg-blocks/build/blocks/form-field/render.php';
            if (file_exists($render_path)) {
                // Create a mock block object for render.php
                $block_instance = (object) [
                    'context' => ['codeweber/formId' => $form_id]
                ];
                
                // Pass variables to render.php scope
                $attributes = $field;
                $content = '';
                $block = $block_instance;
                $context = ['codeweber/formId' => $form_id];
                
                ob_start();
                require $render_path;
                $rendered = ob_get_clean();
                
                
                return $rendered;
            }
        }
        
        $field_name = $field['fieldName'] ?? '';
        
        $field_label = $field['fieldLabel'] ?? '';
        $placeholder = $field['placeholder'] ?? '';

        // Fallback labels for known field types when label is empty
        if ($field_label === '') {
            $type_label_defaults = [
                'company'     => __('Company', 'codeweber'),
                'author_role' => __('Position', 'codeweber'),
            ];
            if (isset($type_label_defaults[$field_type])) {
                $field_label = $type_label_defaults[$field_type];
            }
        }
        // Fallback placeholders for known field types when placeholder is empty
        if ($placeholder === '') {
            $type_placeholder_defaults = [
                'company'     => __('Company name', 'codeweber'),
                'author_role' => __('Your position', 'codeweber'),
            ];
            if (isset($type_placeholder_defaults[$field_type])) {
                $placeholder = $type_placeholder_defaults[$field_type];
            }
        }

        $is_required = !empty($field['isRequired']);
        $width = $field['width'] ?? 'col-12';
        $help_text = $field['helpText'] ?? '';
        $default_value = $field['defaultValue'] ?? '';
        $max_length = !empty($field['maxLength']) ? intval($field['maxLength']) : 0;
        $min_length = !empty($field['minLength']) ? intval($field['minLength']) : 0;
        
        // Получаем класс скругления формы из темы
        $form_radius_class = class_exists('Codeweber_Options') ? Codeweber_Options::style('form-radius') : '';

        // Класс скругления кнопок из темы — для radio/checkbox в режиме "Display as buttons"
        $button_radius_class = class_exists('Codeweber_Options') ? Codeweber_Options::style('button') : '';

        // Генерируем классы col-* из fieldColumns* атрибутов
        $get_col_classes = function($field) {
            $col_classes = [];
            $field_columns = $field['fieldColumns'] ?? '';
            $field_columns_xs = $field['fieldColumnsXs'] ?? '';
            $field_columns_sm = $field['fieldColumnsSm'] ?? '';
            $field_columns_md = $field['fieldColumnsMd'] ?? '';
            $field_columns_lg = $field['fieldColumnsLg'] ?? '';
            $field_columns_xl = $field['fieldColumnsXl'] ?? '';
            $field_columns_xxl = $field['fieldColumnsXxl'] ?? '';
            
            // Если есть fieldColumns* атрибуты, используем их
            if ($field_columns || $field_columns_xs || $field_columns_sm || $field_columns_md || $field_columns_lg || $field_columns_xl || $field_columns_xxl) {
                if ($field_columns) $col_classes[] = 'col-' . $field_columns;
                if ($field_columns_xs) $col_classes[] = 'col-' . $field_columns_xs;
                if ($field_columns_sm) $col_classes[] = 'col-sm-' . $field_columns_sm;
                if ($field_columns_md) $col_classes[] = 'col-md-' . $field_columns_md;
                if ($field_columns_lg) $col_classes[] = 'col-lg-' . $field_columns_lg;
                if ($field_columns_xl) $col_classes[] = 'col-xl-' . $field_columns_xl;
                if ($field_columns_xxl) $col_classes[] = 'col-xxl-' . $field_columns_xxl;
                
                return !empty($col_classes) ? implode(' ', $col_classes) : 'col-12';
            }
            
            // Fallback на старый атрибут width для обратной совместимости
            return $field['width'] ?? 'col-12';
        };
        
        $width_classes = $get_col_classes($field);

        // Получаем blockClass из атрибутов поля
        $block_class = !empty($field['blockClass']) ? esc_attr($field['blockClass']) : '';

        // Conditional logic data attributes
        $cond_attrs = '';
        if (!empty($field['conditionalLogic']) && !empty($field['conditionalRules']) && is_array($field['conditionalRules']) && count($field['conditionalRules']) > 0) {
            $raw_action  = $field['conditionalAction'] ?? 'show';
            $raw_match   = $field['conditionalMatch'] ?? 'all';
            $cond_action = in_array($raw_action, ['show', 'hide'], true) ? $raw_action : 'show';
            $cond_match  = in_array($raw_match, ['all', 'any'], true) ? $raw_match : 'all';
            $cond_rules  = wp_json_encode($field['conditionalRules']);
            $cond_attrs  = ' data-cond-action="' . esc_attr($cond_action) . '"'
                         . ' data-cond-match="' . esc_attr($cond_match) . '"'
                         . ' data-cond-rules="' . esc_attr($cond_rules) . '"';
        }
        
        // Специальный тип поля: блок согласий, основанный на настройках блока (атрибут consents)
        // Для consents_block не требуется fieldName, поэтому проверяем его первым
        if ($field_type === 'consents_block') {
            // Получаем согласия из атрибутов блока
            // Атрибуты могут быть в разных местах в зависимости от того, как блок был сохранен
            $consents = [];
            
            // Способ 1: Прямо из массива $field (основной способ)
            if (isset($field['consents']) && is_array($field['consents'])) {
                $consents = $field['consents'];
            }
            
            // Способ 2: Если согласий нет в атрибутах, пробуем получить из метабокса (обратная совместимость)
            if (empty($consents)) {
                $numeric_form_id = is_numeric($form_id) ? (int) $form_id : 0;
                if ($numeric_form_id > 0) {
                    $meta_consents = get_post_meta($numeric_form_id, '_form_consents', true);
                    if (is_array($meta_consents) && !empty($meta_consents)) {
                        $consents = $meta_consents;
                    }
                }
            }
            
            
            if (!empty($consents) && function_exists('codeweber_forms_render_consent_checkbox')) {
                $numeric_form_id = is_numeric($form_id) ? (int) $form_id : 0;
                ob_start();
                ?>
                <div class="<?php echo esc_attr($width_classes); ?>"<?php echo $cond_attrs; ?>>
                    <div class="form-consents-block<?php echo $block_class ? ' ' . $block_class : ''; ?>">
                        <?php
                        foreach ($consents as $consent) {
                            // Пропускаем пустые согласия
                            if (empty($consent['label']) || empty($consent['document_id'])) {
                                continue;
                            }
                            // Рендерим чекбокс согласия на основе документа и текста метки
                            echo codeweber_forms_render_consent_checkbox(
                                $consent,
                                'form_consents', // Универсальный префикс для всех форм
                                $numeric_form_id
                            );
                        }
                        ?>
                    </div>
                </div>
                <?php
                return ob_get_clean();
            }
            
            // Если согласий нет — ничего не выводим
            return '';
        }
        
        // Для newsletter типа fieldName может быть пустым (по умолчанию 'email')
        // Для остальных типов полей требуется fieldName
        if ($field_type !== 'newsletter' && empty($field_name)) {
            return '';
        }
        
        // Для newsletter используем 'email' по умолчанию, если fieldName пустой
        if ($field_type === 'newsletter' && empty($field_name)) {
            $field_name = 'email';
        }
        
        // Генерируем уникальный ID поля с учетом form_id для избежания конфликтов на странице с несколькими формами
        $form_id_safe = $form_id ? sanitize_html_class($form_id) : 'default';
        $field_id = 'field-' . $form_id_safe . '-' . $field_name;
        $required_attr = $is_required ? 'required' : '';
        $required_mark = $is_required ? ' <span class="text-danger">*</span>' : '';
        
        ob_start();
        ?>
        <div class="<?php echo esc_attr($width_classes); ?>"<?php echo $cond_attrs; ?>>
            <?php
            switch ($field_type) {
                case 'textarea':
                    ?>
                    <div class="form-floating<?php echo $block_class ? ' ' . $block_class : ''; ?>">
                        <textarea
                            class="form-control<?php echo esc_attr($form_radius_class); ?>"
                            id="<?php echo esc_attr($field_id); ?>"
                            name="<?php echo esc_attr($field_name); ?>"
                            placeholder="<?php echo esc_attr($placeholder ?: $field_label); ?>"
                            <?php echo $required_attr; ?>
                            <?php echo $max_length > 0 ? 'maxlength="' . $max_length . '"' : ''; ?>
                            style="height: 120px;"
                        ><?php echo esc_textarea($default_value); ?></textarea>
                        <label for="<?php echo esc_attr($field_id); ?>">
                            <?php echo esc_html($field_label); ?><?php echo $required_mark; ?>
                        </label>
                    </div>
                    <?php
                    break;
                
                case 'select':
                    $options = $field['options'] ?? [];
                    ?>
                    <div class="form-select-wrapper mb-4<?php echo $block_class ? ' ' . $block_class : ''; ?>">
                        <select
                            class="form-select<?php echo esc_attr($form_radius_class); ?>"
                            id="<?php echo esc_attr($field_id); ?>"
                            name="<?php echo esc_attr($field_name); ?>"
                            aria-label="<?php echo esc_attr($field_label ?: __('Select option', 'codeweber')); ?>"
                            <?php echo $required_attr; ?>
                        >
                            <option value=""><?php echo esc_html($placeholder ?: $field_label ?: __('Select...', 'codeweber')); ?></option>
                            <?php foreach ($options as $option): ?>
                                <?php
                                // Пустое значение варианта → отправляется его подпись
                                $opt_value = (($option['value'] ?? '') !== '') ? $option['value'] : ($option['label'] ?? '');
                                ?>
                                <option value="<?php echo esc_attr($opt_value); ?>" <?php echo ($default_value && $default_value === $opt_value) ? 'selected' : ''; ?>>
                                    <?php echo esc_html($option['label'] ?? ''); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php
                    break;
                
                case 'radio':
                    $options = $field['options'] ?? [];
                    $options_columns = $field['optionsColumns'] ?? '';
                    $options_as_buttons = !empty($field['optionsAsButtons']);
                    $option_button_class = !empty($field['optionButtonClass']) ? $field['optionButtonClass'] : 'btn btn-outline-primary';
                    $option_button_class = trim($option_button_class . ' ' . $button_radius_class);
                    $radio_wrap_class = $options_columns ? 'row' : ($options_as_buttons ? 'd-flex flex-wrap gap-2' : '');
                    $radio_default = $field['defaultValue'] ?? '';
                    ?>
                    <div<?php echo $block_class ? ' class="' . $block_class . '"' : ''; ?>>
                        <label class="form-label">
                            <?php echo esc_html($field_label); ?><?php echo $required_mark; ?>
                        </label>
                        <?php if ($radio_wrap_class): ?><div class="<?php echo esc_attr($radio_wrap_class); ?>"><?php endif; ?>
                        <?php foreach ($options as $idx => $option): ?>
                            <?php
                            $opt_value = (($option['value'] ?? '') !== '') ? $option['value'] : ($option['label'] ?? '');
                            $opt_checked = checked($opt_value, $radio_default, false);
                            ?>
                            <?php if ($options_as_buttons): ?>
                                <?php if ($options_columns): ?><div class="<?php echo esc_attr($options_columns); ?>"><?php endif; ?>
                                <input
                                    class="btn-check"
                                    type="radio"
                                    id="<?php echo esc_attr($field_id . '-' . $idx); ?>"
                                    name="<?php echo esc_attr($field_name); ?>"
                                    value="<?php echo esc_attr($opt_value); ?>"
                                    autocomplete="off"
                                    <?php echo $opt_checked; ?>
                                    <?php echo $required_attr; ?>
                                />
                                <label class="<?php echo esc_attr($option_button_class); ?>" for="<?php echo esc_attr($field_id . '-' . $idx); ?>">
                                    <?php echo esc_html($option['label'] ?? ''); ?>
                                </label>
                                <?php if ($options_columns): ?></div><?php endif; ?>
                            <?php elseif ($options_columns): ?>
                            <div class="<?php echo esc_attr($options_columns); ?>">
                                <div class="form-check">
                                    <input
                                        class="form-check-input<?php echo esc_attr($form_radius_class); ?>"
                                        type="radio"
                                        id="<?php echo esc_attr($field_id . '-' . $idx); ?>"
                                        name="<?php echo esc_attr($field_name); ?>"
                                        value="<?php echo esc_attr($opt_value); ?>"
                                        <?php echo $opt_checked; ?>
                                        <?php echo $required_attr; ?>
                                    />
                                    <label class="form-check-label" for="<?php echo esc_attr($field_id . '-' . $idx); ?>">
                                        <?php echo esc_html($option['label'] ?? ''); ?>
                                    </label>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="form-check">
                                <input
                                    class="form-check-input<?php echo esc_attr($form_radius_class); ?>"
                                    type="radio"
                                    id="<?php echo esc_attr($field_id . '-' . $idx); ?>"
                                    name="<?php echo esc_attr($field_name); ?>"
                                    value="<?php echo esc_attr($opt_value); ?>"
                                    <?php echo $opt_checked; ?>
                                    <?php echo $required_attr; ?>
                                />
                                <label class="form-check-label" for="<?php echo esc_attr($field_id . '-' . $idx); ?>">
                                    <?php echo esc_html($option['label'] ?? ''); ?>
                                </label>
                            </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <?php if ($radio_wrap_class): ?></div><?php endif; ?>
                    </div>
                    <?php
                    break;
                
                case 'checkbox':
                    $options = $field['options'] ?? [];
                    $options_columns = $field['optionsColumns'] ?? '';
                    $options_as_buttons = !empty($field['optionsAsButtons']);
                    $option_button_class = !empty($field['optionButtonClass']) ? $field['optionButtonClass'] : 'btn btn-outline-primary';
                    $option_button_class = trim($option_button_class . ' ' . $button_radius_class);
                    $checkbox_wrap_class = $options_columns ? 'row' : ($options_as_buttons ? 'd-flex flex-wrap gap-2' : '');
                    $checkbox_defaults = isset($field['defaultValues']) && is_array($field['defaultValues']) ? $field['defaultValues'] : [];
                    if (!empty($options)) {
                        // Множественные чекбоксы
                        ?>
                        <div<?php echo $block_class ? ' class="' . $block_class . '"' : ''; ?>>
                            <label class="form-label">
                                <?php echo esc_html($field_label); ?><?php echo $required_mark; ?>
                            </label>
                            <?php if ($checkbox_wrap_class): ?><div class="<?php echo esc_attr($checkbox_wrap_class); ?>"><?php endif; ?>
                            <?php foreach ($options as $idx => $option): ?>
                                <?php
                                $opt_value = (($option['value'] ?? '') !== '') ? $option['value'] : ($option['label'] ?? '');
                                $opt_checked = in_array($opt_value, $checkbox_defaults, true) ? ' checked' : '';
                                ?>
                                <?php if ($options_as_buttons): ?>
                                    <?php if ($options_columns): ?><div class="<?php echo esc_attr($options_columns); ?>"><?php endif; ?>
                                    <input
                                        class="btn-check"
                                        type="checkbox"
                                        id="<?php echo esc_attr($field_id . '-' . $idx); ?>"
                                        name="<?php echo esc_attr($field_name); ?>[]"
                                        value="<?php echo esc_attr($opt_value); ?>"
                                        autocomplete="off"
                                        <?php echo $opt_checked; ?>
                                    />
                                    <label class="<?php echo esc_attr($option_button_class); ?>" for="<?php echo esc_attr($field_id . '-' . $idx); ?>">
                                        <?php echo esc_html($option['label'] ?? ''); ?>
                                    </label>
                                    <?php if ($options_columns): ?></div><?php endif; ?>
                                <?php elseif ($options_columns): ?>
                                <div class="<?php echo esc_attr($options_columns); ?>">
                                    <div class="form-check">
                                        <input
                                            class="form-check-input<?php echo esc_attr($form_radius_class); ?>"
                                            type="checkbox"
                                            id="<?php echo esc_attr($field_id . '-' . $idx); ?>"
                                            name="<?php echo esc_attr($field_name); ?>[]"
                                            value="<?php echo esc_attr($opt_value); ?>"
                                            <?php echo $opt_checked; ?>
                                        />
                                        <label class="form-check-label" for="<?php echo esc_attr($field_id . '-' . $idx); ?>">
                                            <?php echo esc_html($option['label'] ?? ''); ?>
                                        </label>
                                    </div>
                                </div>
                                <?php else: ?>
                                <div class="form-check">
                                    <input
                                        class="form-check-input<?php echo esc_attr($form_radius_class); ?>"
                                        type="checkbox"
                                        id="<?php echo esc_attr($field_id . '-' . $idx); ?>"
                                        name="<?php echo esc_attr($field_name); ?>[]"
                                        value="<?php echo esc_attr($opt_value); ?>"
                                        <?php echo $opt_checked; ?>
                                    />
                                    <label class="form-check-label" for="<?php echo esc_attr($field_id . '-' . $idx); ?>">
                                        <?php echo esc_html($option['label'] ?? ''); ?>
                                    </label>
                                </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <?php if ($checkbox_wrap_class): ?></div><?php endif; ?>
                        </div>
                        <?php
                    } else {
                        // Одиночный чекбокс
                        ?>
                        <div class="form-check<?php echo $block_class ? ' ' . $block_class : ''; ?>">
                            <input
                                class="form-check-input<?php echo esc_attr($form_radius_class); ?>"
                                type="checkbox"
                                id="<?php echo esc_attr($field_id); ?>"
                                name="<?php echo esc_attr($field_name); ?>"
                                value="1"
                                <?php echo $required_attr; ?>
                            />
                            <label class="form-check-label" for="<?php echo esc_attr($field_id); ?>">
                                <?php echo esc_html($field_label); ?><?php echo $required_mark; ?>
                            </label>
                        </div>
                        <?php
                    }
                    break;
                
                case 'file':
                    $accept = $field['accept'] ?? '';
                    $multiple = !empty($field['multiple']);
                    // FilePond всегда используется для полей типа file
                    $use_filepond = true; // Всегда true для полей типа file
                    $max_files = !empty($field['maxFiles']) ? intval($field['maxFiles']) : 0;
                    // Use default values from block.json if not set
                    $max_file_size = $field['maxFileSize'] ?? '10MB';
                    $max_total_file_size = $field['maxTotalFileSize'] ?? '100MB';
                    $no_file_text = __('No file selected', 'codeweber');
                    $browse_text = __('Browse', 'codeweber');
                    ?>
                    <div<?php echo $block_class ? ' class="' . $block_class . '"' : ''; ?>>
                        <label for="<?php echo esc_attr($field_id); ?>" class="form-label">
                            <?php echo esc_html($field_label); ?><?php echo $required_mark; ?>
                        </label>
                        <!-- FilePond для всех файлов - обычный дизайн -->
                        <input
                            type="file"
                            class="filepond"
                            id="<?php echo esc_attr($field_id); ?>"
                            name="<?php echo esc_attr($field_name); ?><?php echo $multiple ? '[]' : ''; ?>"
                            data-filepond="true"
                            data-max-files="<?php echo ($multiple && $max_files > 0) ? esc_attr($max_files) : ($multiple ? '' : '1'); ?>"
                            data-max-file-size="<?php echo $max_file_size ? esc_attr($max_file_size) : ''; ?>"
                            data-max-total-file-size="<?php echo $max_total_file_size ? esc_attr($max_total_file_size) : ''; ?>"
                            <?php echo $required_attr; ?>
                            <?php echo $accept ? 'accept="' . esc_attr($accept) . '"' : ''; ?>
                            <?php echo $multiple ? 'multiple' : ''; ?>
                        />
                    </div>
                    <?php
                    break;
                
                case 'hidden':
                    ?>
                    <input
                        type="hidden"
                        id="<?php echo esc_attr($field_id); ?>"
                        name="<?php echo esc_attr($field_name); ?>"
                        value="<?php echo esc_attr($default_value); ?>"
                    />
                    <?php
                    break;
                
                case 'newsletter':
                    // Поле newsletter рендерится с кнопкой внутри input-group
                    $field_name_newsletter = !empty($field_name) ? $field_name : 'email';
                    $field_id_newsletter = 'field-' . $form_id_safe . '-' . $field_name_newsletter;
                    $field_label_newsletter = !empty($field_label) ? $field_label : __('Email Address', 'codeweber');
                    $field_placeholder_newsletter = !empty($placeholder) ? $placeholder : $field_label_newsletter;
                    
                    // Получаем текст и класс кнопки из атрибутов
                    $button_text_newsletter = !empty($field['buttonText']) ? $field['buttonText'] : __('Join', 'codeweber');
                    $button_class_newsletter = !empty($field['buttonClass']) ? $field['buttonClass'] : 'btn btn-primary';
                    
                    // Получаем класс скругления кнопки из темы
                    $button_radius_class_newsletter = '';
                    if (class_exists('Codeweber_Options')) {
                        $button_radius_class_newsletter = Codeweber_Options::style('button');
                    }
                    $button_class_final = trim($button_class_newsletter . ' ' . $button_radius_class_newsletter);
                    
                    // Для newsletter типа: если стиль кнопки rounded-pill, применяем его к input полю
                    $input_radius_class = $form_radius_class;
                    if (strpos($button_radius_class_newsletter, 'rounded-pill') !== false) {
                        $input_radius_class = ' rounded-pill';
                    }
                    ?>
                    <div class="input-group form-floating<?php echo $block_class ? ' ' . $block_class : ''; ?>">
                        <input
                            type="email"
                            class="form-control required email <?php echo esc_attr($input_radius_class); ?>"
                            id="<?php echo esc_attr($field_id_newsletter); ?>"
                            name="<?php echo esc_attr($field_name_newsletter); ?>"
                            placeholder="<?php echo esc_attr($field_placeholder_newsletter); ?>"
                            <?php echo $required_attr; ?>
                            autocomplete="off"
                        >
                        <label for="<?php echo esc_attr($field_id_newsletter); ?>">
                            <?php echo esc_html($field_label_newsletter); ?><?php echo $required_mark; ?>
                        </label>
                        <input
                            type="submit"
                            value="<?php echo esc_attr($button_text_newsletter); ?>"
                            class="<?php echo esc_attr($button_class_final); ?>"
                            data-loading-text="<?php echo esc_attr(__('Sending...', 'codeweber')); ?>"
                        >
                    </div>
                    <?php
                    break;
                
                case 'rating':
                    $current_rating = !empty($default_value) ? intval($default_value) : 0;
                    if ($current_rating < 1 || $current_rating > 5) {
                        $current_rating = 0;
                    }
                    ?>
                    <div<?php echo $block_class ? ' class="' . $block_class . '"' : ''; ?>>
                        <?php if ($field_label) : ?>
                        <label class="form-label d-block mb-2">
                            <?php echo esc_html($field_label); ?>
                        </label>
                        <?php endif; ?>
                        <input
                            type="hidden"
                            id="<?php echo esc_attr($field_id); ?>"
                            name="<?php echo esc_attr($field_name); ?>"
                            value="<?php echo esc_attr($current_rating); ?>"
                            <?php echo $required_attr; ?>
                        />
                        <div class="rating-stars-wrapper d-flex gap-1 align-items-center p-0" data-rating-input="<?php echo esc_attr($field_id); ?>">
                            <?php for ($i = 1; $i <= 5; $i++): 
                                $is_active = $i <= $current_rating;
                            ?>
                                <span 
                                    class="rating-star-item <?php echo $is_active ? 'active' : ''; ?>" 
                                    data-rating="<?php echo esc_attr($i); ?>"
                                    style="cursor: pointer;"
                                >★</span>
                            <?php endfor; ?>
                            <?php echo $required_mark; ?>
                        </div>
                    </div>
                    <?php
                    break;
                
                default:
                    // text, email, tel, url, date, time, number
                    // Подготовка data-атрибутов для phone-mask (только для tel)
                    $mask_attrs = '';
                    if ($field_type === 'tel') {
                        $use_theme_mask = !empty($field['useThemeMask']);
                        if ($use_theme_mask) {
                            $phone_mask = class_exists('Codeweber_Options') ? Codeweber_Options::get('opt_phone_mask', '') : '';
                            $phone_mask_caret = '';
                            $phone_mask_soft_caret = '';
                        } else {
                            $phone_mask = $field['phoneMask'] ?? '';
                            if (empty($phone_mask)) {
                                $phone_mask = class_exists('Codeweber_Options') ? Codeweber_Options::get('opt_phone_mask', '') : '';
                            }
                            $phone_mask_caret = $field['phoneMaskCaret'] ?? '';
                            $phone_mask_soft_caret = $field['phoneMaskSoftCaret'] ?? '';
                        }
                        
                        if (!empty($phone_mask)) {
                            $mask_attrs .= ' data-mask="' . esc_attr($phone_mask) . '"';
                            
                            // Добавляем data-mask-caret, если указан
                            if (!empty($phone_mask_caret)) {
                                $caret_char = substr((string)$phone_mask_caret, 0, 1);
                                if ($caret_char) {
                                    $mask_attrs .= ' data-mask-caret="' . esc_attr($caret_char) . '"';
                                }
                            }
                            
                            // Добавляем data-mask-soft-caret, если указан
                            if (!empty($phone_mask_soft_caret)) {
                                $soft_caret_char = substr((string)$phone_mask_soft_caret, 0, 1);
                                if ($soft_caret_char) {
                                    $mask_attrs .= ' data-mask-soft-caret="' . esc_attr($soft_caret_char) . '"';
                                }
                            }
                            // data-mask-blur не добавляем (по умолчанию false)
                        }
                    }
                    ?>
                    <div class="form-floating<?php echo $block_class ? ' ' . $block_class : ''; ?>">
                        <input
                            type="<?php echo esc_attr($field_type); ?>"
                            class="form-control<?php echo esc_attr($form_radius_class); ?>"
                            id="<?php echo esc_attr($field_id); ?>"
                            name="<?php echo esc_attr($field_name); ?>"
                            placeholder="<?php echo esc_attr($placeholder ?: $field_label); ?>"
                            value="<?php echo esc_attr($default_value); ?>"
                            <?php echo $required_attr; ?>
                            <?php echo $max_length > 0 ? 'maxlength="' . $max_length . '"' : ''; ?>
                            <?php echo $min_length > 0 ? 'minlength="' . $min_length . '"' : ''; ?>
                            <?php echo $mask_attrs; ?>
                        />
                        <label for="<?php echo esc_attr($field_id); ?>">
                            <?php echo esc_html($field_label); ?><?php echo $required_mark; ?>
                        </label>
                    </div>
                    <?php
                    break;
            }
            ?>
            
            <?php if (!empty($help_text)): ?>
                <div class="form-text text-muted small">
                    <?php echo esc_html($help_text); ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render multi-page form
     */
    private function render_multipage($form_id, $config) {
        $pages    = $config['pages']    ?? [];
        $settings = $config['settings'] ?? [];

        $total_steps = count($pages);
        if ($total_steps === 0) {
            return '';
        }

        static $form_instance_counter = 0;
        $form_instance_counter++;
        $form_unique_id = 'form-' . ($form_id ?: uniqid()) . '-' . $form_instance_counter;

        $form_type     = CodeweberFormsCore::get_form_type($form_id, $config);
        $block_class   = $settings['blockClass'] ?? '';
        $block_data    = $settings['blockData']  ?? '';
        $block_id      = $settings['blockId']    ?? '';
        $success_msg   = $settings['successMessage'] ?? __('Thank you! Your message has been sent.', 'codeweber');
        $error_msg     = $settings['errorMessage']   ?? __('An error occurred. Please try again.', 'codeweber');

        $form_element_id = $block_id ?: $form_unique_id;

        $form_classes = ['codeweber-form', 'needs-validation', 'cwgb-form-multipage'];
        if ($block_class) {
            $form_classes[] = $block_class;
        }

        // Gap classes (same logic as single-page)
        $gap_classes = $this->get_gap_classes($settings);
        $row_classes = ['row'];
        if (!empty($gap_classes)) {
            $row_classes = array_merge($row_classes, $gap_classes);
        } else {
            $form_gap_value = $settings['formGap'] ?? '';
            $row_classes[] = ($form_gap_value !== '' && $form_gap_value !== null)
                ? "g-{$form_gap_value}"
                : 'g-4';
        }
        $row_class = implode(' ', array_filter($row_classes));

        $button_radius_class = class_exists('Codeweber_Options') ? Codeweber_Options::style('button') : '';

        // Collect page titles for progress indicator
        $page_titles = array_map(function ($p) {
            return $p['pageTitle'] ?? '';
        }, $pages);

        // Sidebar step navigation (left panel) instead of the top progress bar
        $sidebar_nav    = !empty($settings['sidebarStepNav']);
        $sidebar_mode   = $settings['sidebarStepNavMode'] ?? 'inline';
        $sidebar_inline = $sidebar_nav && $sidebar_mode !== 'shortcode';
        $sidebar_theme  = $settings['sidebarTheme'] ?? 'light';
        $sidebar_accent = $this->generate_color_class(
            ($settings['sidebarAccentColor'] ?? '') ?: 'primary',
            $settings['sidebarAccentColorType'] ?? 'solid',
            'text'
        );

        ob_start();
        ?>
        <form
            id="<?php echo esc_attr($form_element_id); ?>"
            class="<?php echo esc_attr(implode(' ', $form_classes)); ?>"
            data-form-id="<?php echo esc_attr($form_id); ?>"
            data-form-type="<?php echo esc_attr($form_type); ?>"
            data-form-name="<?php echo esc_attr($settings['internalName'] ?? ($settings['formTitle'] ?? 'Form')); ?>"
            data-handled-by="codeweber-forms-universal"
            data-total-steps="<?php echo esc_attr($total_steps); ?>"
            method="post"
            enctype="multipart/form-data"
            novalidate
        >
            <?php wp_nonce_field('codeweber_form_submit', 'form_nonce'); ?>
            <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">
            <input type="hidden" name="cwf_token" value="<?php echo esc_attr(CodeweberFormsToken::generate($form_id)); ?>">
            <input type="hidden" name="form_honeypot" value="">
            <div class="form-messages" style="display: none;"></div>

            <?php if ($sidebar_inline): ?>
            <div class="row">
                <div class="col-lg-4 col-xl-3 mb-4 mb-lg-0">
                    <?php echo $this->render_sidebar_steps_html($page_titles, $total_steps, $form_element_id, $sidebar_theme, $sidebar_accent); ?>
                </div>

                <div class="col-lg-8 col-xl-9">
            <?php elseif (!$sidebar_nav): ?>
            <?php // Progress indicator ?>
            <div class="cwgb-form-progress mb-4" aria-label="<?php echo esc_attr(sprintf(__('Step %d of %d', 'codeweber'), 1, $total_steps)); ?>">
                <div class="cwgb-form-progress-text mb-2">
                    <div class="text-muted"><span class="cwgb-form-progress-current">1</span> <?php esc_html_e('of', 'codeweber'); ?> <span class="cwgb-form-progress-total"><?php echo esc_html($total_steps); ?></span></div>
                    <?php
                    $first_title = $page_titles[0] ?? '';
                    if ($first_title): ?>
                        <h5 class="mb-0 text-primary"><span class="cwgb-form-progress-title"><?php echo esc_html($first_title); ?></span></h5>
                    <?php endif; ?>
                </div>
                <div class="progress" style="height:4px">
                    <div
                        class="progress-bar"
                        role="progressbar"
                        style="width:<?php echo esc_attr(round(100 / $total_steps)); ?>%"
                        data-step-width="<?php echo esc_attr(round(100 / $total_steps)); ?>"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-valuenow="<?php echo esc_attr(round(100 / $total_steps)); ?>"
                    ></div>
                </div>
            </div>
            <?php endif; // Shortcode mode: nothing rendered here, panel lives wherever [codeweber_form_steps] is placed ?>

            <?php // Hidden page titles for JS ?>
            <script type="application/json" class="cwgb-form-page-titles">
                <?php echo wp_json_encode($page_titles); ?>
            </script>

            <?php foreach ($pages as $step_idx => $page):
                $step_num    = $step_idx + 1;
                $is_last     = ($step_num === $total_steps);
                $is_first    = ($step_num === 1);
                $page_fields = $page['fields']         ?? [];
                $page_btns   = $page['submit_buttons'] ?? [];

                $next_text  = !empty($page['nextButtonText']) ? $page['nextButtonText'] : __('Next', 'codeweber');
                $next_class = !empty($page['nextButtonClass']) ? $page['nextButtonClass'] : 'btn btn-primary';
                $back_text  = !empty($page['backButtonText']) ? $page['backButtonText'] : __('Back', 'codeweber');
                $back_class = !empty($page['backButtonClass']) ? $page['backButtonClass'] : 'btn btn-outline-secondary';
                $show_back  = isset($page['showBackButton']) ? (bool) $page['showBackButton'] : true;

                $page_cond_attrs = '';
                if (!empty($page['pageConditionalLogic']) && !empty($page['pageConditionalRules']) && is_array($page['pageConditionalRules']) && count($page['pageConditionalRules']) > 0) {
                    $raw_action      = $page['pageConditionalAction'] ?? 'show';
                    $raw_match       = $page['pageConditionalMatch'] ?? 'all';
                    $cond_action     = in_array($raw_action, ['show', 'skip'], true) ? $raw_action : 'show';
                    $cond_match      = in_array($raw_match, ['all', 'any'], true) ? $raw_match : 'all';
                    $cond_rules      = wp_json_encode($page['pageConditionalRules']);
                    $page_cond_attrs = ' data-page-cond-action="' . esc_attr($cond_action) . '"'
                                     . ' data-page-cond-match="' . esc_attr($cond_match) . '"'
                                     . ' data-page-cond-rules="' . esc_attr($cond_rules) . '"';
                }
                ?>
                <div
                    class="cwgb-form-step<?php echo $is_first ? ' cwgb-form-step--active' : ''; ?>"
                    data-step="<?php echo esc_attr($step_num); ?>"
                    <?php if (!$is_first): ?>style="display:none"<?php endif; ?>
                    <?php echo $page_cond_attrs; // Already escaped via esc_attr above ?>
                >
                    <?php if ($sidebar_nav && !empty($page['pageTitle'])): ?>
                        <h5 class="mb-4 text-primary"><?php echo esc_html($page['pageTitle']); ?></h5>
                    <?php endif; ?>
                    <div class="<?php echo esc_attr($row_class); ?>">
                        <?php foreach ($page_fields as $field):
                            echo $this->render_field($field, $form_id);
                        endforeach; ?>
                    </div>

                    <div class="cwgb-form-step-nav d-flex gap-2 mt-4 align-items-center">
                        <?php if (!$is_first && $show_back): ?>
                            <button type="button" class="cwgb-form-back <?php echo esc_attr($back_class . ' ' . $button_radius_class); ?>">
                                <span><?php echo esc_html($back_text); ?></span>
                            </button>
                        <?php endif; ?>

                        <?php if (!$is_last): ?>
                            <button type="button" class="cwgb-form-next <?php echo esc_attr($next_class . ' ' . $button_radius_class); ?>">
                                <span><?php echo esc_html($next_text); ?></span>
                            </button>
                        <?php endif; ?>

                        <?php if ($is_last && !empty($page_btns)):
                            foreach ($page_btns as $btn_attrs):
                                $btn_text  = $btn_attrs['buttonText'] ?? __('Send Message', 'codeweber');
                                $btn_class = trim(($btn_attrs['buttonClass'] ?? 'btn btn-primary') . ' ' . $button_radius_class);
                                ?>
                                <button type="submit" class="<?php echo esc_attr($btn_class); ?> btn-icon btn-icon-start"
                                    data-loading-text="<?php echo esc_attr(__('Sending', 'codeweber')); ?>">
                                    <span><?php echo esc_html($btn_text); ?></span>
                                </button>
                            <?php endforeach;
                        endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if ($sidebar_inline): ?>
                </div>
            </div>
            <?php endif; ?>
        </form>
        <?php
        return ob_get_clean();
    }

    /**
     * Render the sidebar step navigation panel (progress % + numbered step list).
     *
     * Shared between the inline sidebar (rendered next to the form) and the
     * standalone [codeweber_form_steps] shortcode. JS (form-multipage.js)
     * locates it via data-cwgb-step-target, matched against the target
     * form's id attribute — this works whether the panel is nested inside
     * the <form> or placed elsewhere on the page.
     */
    public function render_sidebar_steps_html($page_titles, $total_steps, $step_target, $theme = 'light', $accent_class = '') {
        if ($total_steps <= 0) {
            return '';
        }

        $accent_class    = $accent_class !== '' ? $accent_class : 'text-primary';
        $accent_bg_class = preg_replace('/^text-/', 'bg-', $accent_class);
        $is_dark         = $theme === 'dark';
        // Full-opacity base color (not Bootstrap's semi-transparent "muted")
        // so pending/done steps stay legible on any background the panel is placed on.
        $base_class      = $is_dark ? 'text-white' : 'text-dark';

        $wrapper_class = 'cwgb-form-sidebar';
        if ($is_dark) {
            $wrapper_class .= ' cwgb-form-sidebar--dark';
        }

        $pct = round(100 / $total_steps);

        ob_start();
        ?>
        <div class="<?php echo esc_attr($wrapper_class); ?>" data-cwgb-step-target="<?php echo esc_attr($step_target); ?>" data-cwgb-accent-class="<?php echo esc_attr($accent_class); ?>">
                <div class="cwgb-form-progress mb-3" aria-label="<?php echo esc_attr(sprintf(__('Step %d of %d', 'codeweber'), 1, $total_steps)); ?>">
                    <div class="cwgb-form-progress-text d-flex justify-content-between align-items-center mb-2">
                        <span class="<?php echo esc_attr($base_class); ?> small"><span class="cwgb-form-progress-current">1</span> <?php esc_html_e('of', 'codeweber'); ?> <span class="cwgb-form-progress-total"><?php echo esc_html($total_steps); ?></span></span>
                        <span class="cwgb-form-sidebar-percent small fw-semibold <?php echo esc_attr($accent_class); ?>"><?php echo esc_html($pct); ?>%</span>
                    </div>
                    <div class="progress" style="height:4px">
                        <div
                            class="progress-bar <?php echo esc_attr($accent_bg_class); ?>"
                            role="progressbar"
                            style="width:<?php echo esc_attr($pct); ?>%"
                            data-step-width="<?php echo esc_attr($pct); ?>"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="<?php echo esc_attr($pct); ?>"
                        ></div>
                    </div>
                </div>

                <ul class="cwgb-form-sidebar-steps list-unstyled mb-0">
                    <?php foreach ($page_titles as $pt_idx => $pt_title): $pt_num = $pt_idx + 1; $is_active = $pt_num === 1; ?>
                        <li class="cwgb-form-sidebar-step py-1<?php echo $is_active ? ' cwgb-form-sidebar-step--active' : ''; ?>" data-step="<?php echo esc_attr($pt_num); ?>">
                            <span class="cwgb-form-sidebar-step-num<?php echo $is_active ? ' fw-semibold ' . $accent_class : ' ' . $base_class; ?>"><?php echo esc_html(sprintf('%02d.', $pt_num)); ?></span>
                            <span class="cwgb-form-sidebar-step-title<?php echo $is_active ? ' fw-semibold ' . $accent_class : ' ' . $base_class; ?>"><?php echo esc_html($pt_title !== '' ? $pt_title : sprintf(__('Step %d', 'codeweber'), $pt_num)); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Build a text/bg color class from a theme palette color + type
     * (solid|soft|pale), mirroring the plugin's generateColorClass() JS
     * utility (src/utilities/class-generators.js) so PHP and editor stay
     * in sync.
     */
    public function generate_color_class($color, $color_type, $prefix = 'text') {
        if (empty($color)) {
            return '';
        }
        if ($color_type === 'soft') {
            return "{$prefix}-soft-{$color}";
        }
        if ($color_type === 'pale') {
            return "{$prefix}-pale-{$color}";
        }
        return "{$prefix}-{$color}";
    }

    /**
     * Build Bootstrap gap classes from form settings (shared between single/multi page)
     */
    private function get_gap_classes($settings) {
        $classes = [];
        $types   = ['g' => '', 'gx' => 'X', 'gy' => 'Y'];
        $bps     = ['Xs' => '', 'Sm' => 'sm', 'Md' => 'md', 'Lg' => 'lg', 'Xl' => 'xl', 'Xxl' => 'xxl'];

        foreach ($types as $prefix => $suffix) {
            $base = $settings["formGap{$suffix}"] ?? '';
            if ($base !== '' && $base !== null) {
                $classes[] = "{$prefix}-{$base}";
            }
            foreach ($bps as $bp_key => $bp_str) {
                $val = $settings["formGap{$suffix}{$bp_key}"] ?? '';
                if ($val !== '' && $val !== null) {
                    $classes[] = $bp_str ? "{$prefix}-{$bp_str}-{$val}" : "{$prefix}-{$val}";
                }
            }
        }

        return $classes;
    }
}

