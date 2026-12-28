<?php
/**
 * CodeWeber Forms Mailer
 * 
 * Email sending functionality with SMTP integration
 * 
 * @package Codeweber
 */

if (!defined('ABSPATH')) {
    exit;
}

class CodeweberFormsMailer {
    /**
     * Send email
     */
    public static function send($form_id, $form_data, $recipient, $subject, $message, $files_data = null) {
        global $opt_name;

        // Получатели: строка через запятую/точку с запятой или массив → массив валидных адресов
        $recipients = self::parse_recipients($recipient);
        if (empty($recipients)) {
            do_action(
                'wp_mail_failed',
                new WP_Error(
                    'wp_mail_failed',
                    __('No valid recipient email address.', 'codeweber'),
                    array(
                        'to'      => $recipient,
                        'subject' => $subject,
                    )
                )
            );
            return false;
        }
        $recipient = $recipients;

        // Получаем SMTP настройки из Redux
        $smtp_enabled = class_exists('Redux') ? Redux::get_option($opt_name, 'smtp_enabled') : false;

        if ($smtp_enabled) {
            // Используем SMTP
            return self::send_via_smtp($form_id, $form_data, $recipient, $subject, $message, $files_data);
        } else {
            // Используем стандартный wp_mail (не поддерживает вложения напрямую)
            // Для wp_mail нужно использовать фильтр wp_mail
            if (!empty($files_data)) {
                add_filter('wp_mail', function($args) use ($files_data) {
                    // Для wp_mail файлы нужно обрабатывать через фильтр
                    // Пока оставляем без вложений для wp_mail
                    return $args;
                });
            }
            return wp_mail($recipient, $subject, $message, ['Content-Type: text/html; charset=UTF-8']);
        }
    }
    
    /**
     * Send via SMTP
     */
    private static function send_via_smtp($form_id, $form_data, $recipient, $subject, $message, $files_data = null) {
        global $opt_name;
        
        if (!class_exists('Redux')) {
            // Fallback to wp_mail if Redux not available
            return wp_mail($recipient, $subject, $message, ['Content-Type: text/html; charset=UTF-8']);
        }
        
        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
            require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
            require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
        }
        
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        
        try {
            $mail->isSMTP();
            $mail->Host = Redux::get_option($opt_name, 'smtp_host');
            $mail->Port = Redux::get_option($opt_name, 'smtp_port');
            $mail->SMTPAuth = true;
            $mail->Username = Redux::get_option($opt_name, 'smtp_username');
            $mail->Password = Redux::get_option($opt_name, 'smtp_password');
            
            $encryption = Redux::get_option($opt_name, 'smtp_encryption');
            if ($encryption === 'ssl') {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($encryption === 'tls') {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            }
            
            // Отправитель из настроек формы или Redux
            $from_email = !empty($form_data['senderEmail']) 
                ? $form_data['senderEmail'] 
                : Redux::get_option($opt_name, 'smtp_from_email');
            $from_name = !empty($form_data['senderName']) 
                ? $form_data['senderName'] 
                : Redux::get_option($opt_name, 'smtp_from_name');
            
            $mail->setFrom($from_email, $from_name);
            foreach ((array) $recipient as $recipient_address) {
                $mail->addAddress($recipient_address);
            }
            $mail->Subject = $subject;
            $mail->Body = $message;
            $mail->isHTML(true);
            $mail->CharSet  = 'UTF-8';
            $mail->Encoding = 'base64';
            
            // Прикрепляем файлы если есть
            // files_data может быть массивом файлов или JSON строкой
            $files_to_attach = [];
            if (!empty($files_data)) {
                if (is_string($files_data)) {
                    $files_to_attach = json_decode($files_data, true);
                } elseif (is_array($files_data)) {
                    $files_to_attach = $files_data;
                }
            }
            
            if (!empty($files_to_attach)) {
                foreach ($files_to_attach as $file) {
                    // Поддержка разных форматов: file_path или file_url
                    $file_path = null;
                    if (isset($file['file_path']) && file_exists($file['file_path'])) {
                        $file_path = $file['file_path'];
                    } elseif (isset($file['file_url'])) {
                        // Конвертируем URL в путь
                        $upload_dir = wp_upload_dir();
                        $file_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $file['file_url']);
                        if (!file_exists($file_path)) {
                            continue;
                        }
                    } elseif (isset($file['path']) && file_exists($file['path'])) {
                        $file_path = $file['path'];
                    }
                    
                    if ($file_path && file_exists($file_path)) {
                        $file_name = $file['file_name'] ?? $file['name'] ?? basename($file_path);
                        $mail->addAttachment($file_path, $file_name);
                    }
                }
            }
            
            return $mail->send();
        } catch (\Exception $e) {
            do_action(
                'wp_mail_failed',
                new WP_Error(
                    'wp_mail_failed',
                    $e->getMessage(),
                    array(
                        'to'      => $recipient,
                        'subject' => $subject,
                    )
                )
            );
            return false;
        }
    }
    
    /**
     * Parse a recipient list into unique valid email addresses.
     *
     * Accepts a string separated by commas, semicolons or whitespace, or an array.
     *
     * @param string|array $recipients Recipient list.
     * @return string[] Valid email addresses.
     */
    public static function parse_recipients($recipients) {
        $items  = is_array($recipients) ? $recipients : preg_split('/[\s,;]+/', (string) $recipients);
        $emails = [];
        $seen   = [];

        foreach ((array) $items as $item) {
            if (!is_scalar($item)) {
                continue;
            }
            $email = sanitize_email(trim((string) $item));
            if ($email === '' || !is_email($email)) {
                continue;
            }
            $key = strtolower($email);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $emails[]   = $email;
        }

        return $emails;
    }

    /**
     * Replace variables in an email subject.
     *
     * Supported: {form_name}, {page_title}, {page_url}, {site_name}, {date},
     * {time}, {submission_date}, {submission_time}, {user_name}, {user_email}
     * and any submitted field by its name, e.g. {phone}, {city}. A field value
     * wins over a built-in variable with the same name. Unknown or empty
     * variables are removed together with the separator next to them.
     *
     * @param string $subject   Subject template.
     * @param string $form_name Form title.
     * @param array  $fields    Submitted fields (field name => value).
     * @return string
     */
    public static function process_subject($subject, $form_name, $fields = []) {
        $subject = (string) $subject;
        if (strpos($subject, '{') === false) {
            return $subject;
        }

        $fields    = is_array($fields) ? $fields : [];
        $timestamp = strtotime(current_time('mysql'));
        $date      = date_i18n(get_option('date_format'), $timestamp);
        $time      = date_i18n('H:i', $timestamp);

        $to_text = function ($value) {
            if (is_array($value)) {
                $parts = [];
                foreach ($value as $item) {
                    if (is_scalar($item) && trim((string) $item) !== '') {
                        $parts[] = trim((string) $item);
                    }
                }
                $value = implode(', ', $parts);
            } elseif (!is_scalar($value)) {
                return null;
            }
            return trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags((string) $value)));
        };

        $page = self::get_page_info($fields);

        $replacements = [
            '{form_name}'       => (string) $form_name,
            '{page_title}'      => $page['title'],
            '{page_url}'        => $page['url'],
            '{site_name}'       => get_bloginfo('name'),
            '{date}'            => $date,
            '{time}'            => $time,
            '{submission_date}' => $date,
            '{submission_time}' => $time,
            '{user_name}'       => isset($fields['name']) ? (string) $to_text($fields['name']) : '',
            '{user_email}'      => isset($fields['email']) ? (string) $to_text($fields['email']) : '',
        ];

        // Служебные поля (согласия, UTM, внутренние ключи) в тему не подставляем
        $service_keys = ['newsletter_consents', 'testimonial_consents', 'form_consents', 'utm_params', 'tracking_data'];
        foreach ($fields as $key => $value) {
            if (!is_string($key) || $key === '' || $key[0] === '_' || in_array($key, $service_keys, true) || strpos($key, 'form_consents_') === 0) {
                continue;
            }
            $text = $to_text($value);
            if ($text === null) {
                continue;
            }
            $replacements['{' . $key . '}'] = $text;
        }

        // Разделитель между переменными: , ; | / — – или дефис с пробелами
        $sep = '(?:[,;|\/—–]|-(?=\s))';

        // Пустая или неизвестная переменная убирается вместе с соседним разделителем:
        // «{page_title} — {name}, {phone}» без телефона → «… — Иван», без имени → «… — +7 …»
        if (preg_match_all('/\{[A-Za-z0-9_\-]+\}/', $subject, $found)) {
            foreach (array_unique($found[0]) as $placeholder) {
                if (isset($replacements[$placeholder]) && $replacements[$placeholder] !== '') {
                    continue;
                }
                $quoted = preg_quote($placeholder, '/');
                // Сначала вместе с разделителем после переменной, иначе — с разделителем перед ней
                $subject = preg_replace('/' . $quoted . '\s*' . $sep . '\s*/u', '', $subject);
                $subject = preg_replace('/\s*' . $sep . '\s*' . $quoted . '/u', '', $subject);
                $subject = str_replace($placeholder, '', $subject);
            }
        }

        $subject = strtr($subject, array_filter($replacements, function ($value) {
            return $value !== '';
        }));
        $subject = preg_replace('/\s{2,}/u', ' ', $subject);
        // Разделители, оставшиеся в начале или в конце темы
        $subject = preg_replace('/^(?:\s*' . $sep . ')+\s*|(?:\s*' . $sep . ')+\s*$/u', '', $subject);

        return trim($subject);
    }

    /**
     * Page the form was submitted from: title and URL.
     *
     * Taken from the referrer saved with the submission (_utm_data). Only URLs
     * of this site are accepted. When the URL is not a single post or page
     * (archive, search), the URL itself is used as the title.
     *
     * @param array $fields Submitted fields.
     * @return array{title:string,url:string}
     */
    public static function get_page_info($fields) {
        $empty = ['title' => '', 'url' => ''];
        $utm   = (is_array($fields) && isset($fields['_utm_data']) && is_array($fields['_utm_data'])) ? $fields['_utm_data'] : [];
        $url   = (isset($utm['referrer']) && is_string($utm['referrer'])) ? trim($utm['referrer']) : '';
        if ($url === '') {
            return $empty;
        }

        $url       = preg_replace('/#.*$/', '', $url);
        $scheme    = strtolower((string) wp_parse_url($url, PHP_URL_SCHEME));
        $host      = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
        $site_host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
        if ($host === '' || $host !== $site_host || !in_array($scheme, ['http', 'https'], true)) {
            return $empty;
        }
        $url = esc_url_raw($url);
        if ($url === '') {
            return $empty;
        }

        $post_id = url_to_postid($url);
        if (!$post_id && get_option('show_on_front') === 'page') {
            // Главная страница со статической страницей
            $path      = untrailingslashit((string) wp_parse_url($url, PHP_URL_PATH));
            $home_path = untrailingslashit((string) wp_parse_url(home_url('/'), PHP_URL_PATH));
            if ($path === $home_path) {
                $post_id = (int) get_option('page_on_front');
            }
        }

        $title = '';
        if ($post_id) {
            $title = html_entity_decode(wp_strip_all_tags((string) get_post_field('post_title', $post_id)), ENT_QUOTES, 'UTF-8');
            $title = trim(preg_replace('/\s+/u', ' ', $title));
        }
        if ($title === '') {
            $title = rawurldecode($url);
        }

        return ['title' => $title, 'url' => $url];
    }

    /**
     * Apply email wrapper if enabled. Extracts body content from full HTML documents.
     */
    public static function apply_wrapper($message) {
        if (!class_exists('CodeweberFormsEmailTemplates')) {
            return $message;
        }
        if (!CodeweberFormsEmailTemplates::is_wrapper_enabled()) {
            return $message;
        }
        $wrapper_html = CodeweberFormsEmailTemplates::get_wrapper_html();
        if (empty($wrapper_html) || strpos($wrapper_html, '{content}') === false) {
            return $message;
        }
        // Extract body content if message is a full HTML document
        $content = $message;
        if (preg_match('/<body[^>]*>(.*?)<\/body>/is', $message, $m)) {
            $content = trim($m[1]);
        }
        $social_html = CodeweberFormsEmailTemplates::get_social_links_html();
        $site_name   = get_bloginfo('name');
        $dark_logo   = self::get_logo_html('dark', $site_name);
        $light_logo  = self::get_logo_html('light', $site_name);
        return str_replace(
            ['{content}', '{social_links}', '{site_logo}', '{site_logo_dark}', '{site_logo_light}', '{site_name}', '{site_url}'],
            [$content, $social_html, $dark_logo, $dark_logo, $light_logo, esc_html($site_name), esc_url(home_url())],
            $wrapper_html
        );
    }

    /**
     * Replace site-level variables (contacts, requisites, offices) in any email content.
     */
    public static function replace_site_variables($content) {
        $redux = get_option('redux_demo', []);

        $replacements = [
            '{contact_email}'      => esc_html(!empty($redux['e-mail'])    ? $redux['e-mail']    : ''),
            '{contact_phone_1}'    => esc_html(!empty($redux['phone_01'])  ? $redux['phone_01']  : ''),
            '{contact_phone_2}'    => esc_html(!empty($redux['phone_02'])  ? $redux['phone_02']  : ''),
            '{contact_phone_3}'    => esc_html(!empty($redux['phone_03'])  ? $redux['phone_03']  : ''),
            '{contact_phone_4}'    => esc_html(!empty($redux['phone_04'])  ? $redux['phone_04']  : ''),
            '{contact_phone_5}'    => esc_html(!empty($redux['phone_05'])  ? $redux['phone_05']  : ''),
            '{legal_entity}'       => esc_html(!empty($redux['legal_entity'])       ? $redux['legal_entity']       : ''),
            '{legal_entity_short}' => esc_html(!empty($redux['legal_entity_short']) ? $redux['legal_entity_short'] : ''),
            '{legal_inn}'          => esc_html(!empty($redux['taxpayer_identification_number']) ? $redux['taxpayer_identification_number'] : ''),
            '{legal_ogrn}'         => esc_html(!empty($redux['legal_ogrnip']) ? $redux['legal_ogrnip'] : ''),
            '{legal_kpp}'          => esc_html(!empty($redux['legal_kpp'])    ? $redux['legal_kpp']    : ''),
            '{offices_contacts}'   => self::build_offices_contacts_html(),
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $content);
    }

    /**
     * Build HTML table of all published offices (name, phone, address) for emails.
     */
    private static function build_offices_contacts_html() {
        if (!post_type_exists('offices')) {
            return '';
        }
        $offices = get_posts([
            'post_type'      => 'offices',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'menu_order',
            'order'          => 'ASC',
        ]);
        if (empty($offices)) {
            return '';
        }
        $rows = '';
        foreach ($offices as $office) {
            $name    = esc_html(get_the_title($office->ID));
            $phone   = esc_html(get_post_meta($office->ID, '_office_phone', true));
            $phone2  = esc_html(get_post_meta($office->ID, '_office_phone_2', true));
            $address = esc_html(get_post_meta($office->ID, '_office_full_address', true));
            $phones  = implode(', ', array_filter([$phone, $phone2]));
            $rows .= '<tr>'
                . '<td style="padding:6px 12px;border:1px solid #ddd;">' . $name . '</td>'
                . '<td style="padding:6px 12px;border:1px solid #ddd;">' . $phones . '</td>'
                . '<td style="padding:6px 12px;border:1px solid #ddd;">' . $address . '</td>'
                . '</tr>';
        }
        return '<table style="width:100%;border-collapse:collapse;font-size:13px;">'
            . '<thead><tr style="background:#f5f5f5;">'
            . '<th style="padding:6px 12px;border:1px solid #ddd;text-align:left;">' . __('Office', 'codeweber') . '</th>'
            . '<th style="padding:6px 12px;border:1px solid #ddd;text-align:left;">' . __('Phone', 'codeweber') . '</th>'
            . '<th style="padding:6px 12px;border:1px solid #ddd;text-align:left;">' . __('Address', 'codeweber') . '</th>'
            . '</tr></thead>'
            . '<tbody>' . $rows . '</tbody>'
            . '</table>';
    }

    /**
     * Returns logo <img> tag for the given type (dark/light), with fallbacks.
     */
    private static function get_logo_html($type = 'dark', $site_name = '') {
        if (!$site_name) {
            $site_name = get_bloginfo('name');
        }
        // Redux dark/light logo
        $redux     = get_option('redux_demo', []);
        $dark_url  = !empty($redux['opt-dark-logo']['url'])  ? $redux['opt-dark-logo']['url']  : '';
        $light_url = !empty($redux['opt-light-logo']['url']) ? $redux['opt-light-logo']['url'] : '';
        // 3. WP custom_logo
        if (!$dark_url && !$light_url) {
            $wp_logo_id = get_theme_mod('custom_logo');
            if ($wp_logo_id) {
                $src = wp_get_attachment_image_src($wp_logo_id, 'full');
                if ($src) {
                    $dark_url = $light_url = $src[0];
                }
            }
        }
        $logo_url = ($type === 'light') ? ($light_url ?: $dark_url) : ($dark_url ?: $light_url);
        if ($logo_url) {
            return '<img src="' . esc_url($logo_url) . '" alt="' . esc_attr($site_name) . '" style="max-height:60px;max-width:200px;display:block;margin:0 auto;">';
        }
        return '<a href="' . esc_url(home_url()) . '" style="color:#ffffff;text-decoration:none;font-size:22px;font-weight:bold;font-family:Arial,Helvetica,sans-serif;">' . esc_html($site_name) . '</a>';
    }

    /**
     * Process email template
     */
    public static function process_template($template, $data) {
        // Заменяем переменные в шаблоне
        $submission_timestamp = strtotime($data['submission_date'] ?? 'now');
        
        // Форматируем поля формы (подписи полей — из самой формы, если переданы)
        $form_fields_html = self::format_form_fields($data['fields'] ?? [], $data['field_labels'] ?? []);
        
        // Добавляем UTM данные, если есть
        $utm_data = [];
        if (isset($data['fields']['_utm_data']) && is_array($data['fields']['_utm_data'])) {
            $utm_data = $data['fields']['_utm_data'];
        }
        
        $utm_html = '';
        if (!empty($utm_data)) {
            $utm_html = CodeweberFormsUTM::format_utm_for_email($utm_data);
        }
        
        // Страница, с которой отправлена форма: название — ссылка на неё
        $page_url   = (string) ($data['page_url'] ?? '');
        $page_title = (string) ($data['page_title'] ?? '');
        $page_link  = $page_url !== ''
            ? '<a href="' . esc_url($page_url) . '">' . esc_html($page_title !== '' ? $page_title : $page_url) . '</a>'
            : '';

        $replacements = [
            '{form_name}'        => $data['form_name'] ?? '',
            '{page_title}'       => esc_html($page_title),
            '{page_url}'         => esc_url($page_url),
            '{page_link}'        => $page_link,
            '{form_fields}'      => $form_fields_html . $utm_html,
            '{user_name}'        => $data['user_name'] ?? '',
            '{user_email}'       => $data['user_email'] ?? '',
            '{submission_date}'  => date_i18n(get_option('date_format'), $submission_timestamp),
            '{submission_time}'  => date('H:i', $submission_timestamp), // 24-часовой формат
            '{user_ip}'          => $data['ip_address'] ?? '',
            '{user_agent}'       => $data['user_agent'] ?? '',
            '{site_name}'        => get_bloginfo('name'),
            '{site_url}'         => home_url(),
            // Для newsletter шаблонов может быть передан URL для отписки
            '{unsubscribe_url}'  => $data['unsubscribe_url'] ?? '',
        ];
        
        $content = $template;
        // Email не указан (в форме нет такого поля) — убираем пустые скобки после имени: «Иван ()» → «Иван»
        if ((string) ($data['user_email'] ?? '') === '') {
            $content = str_replace([' ({user_email})', '({user_email})'], '', $content);
        }
        // Страница не определена — убираем строку «Страница:» стандартных шаблонов целиком
        if ($page_link === '') {
            $content = preg_replace('#<p>\s*<strong>[^<]*</strong>\s*\{page_link\}\s*</p>\s*#u', '', $content);
            $content = preg_replace('#\s*<strong>[^<]*</strong>\s*\{page_link\}\s*<br\s*/?>#u', '', $content);
        }
        foreach ($replacements as $key => $value) {
            $content = str_replace($key, $value, $content);
        }

        return self::apply_wrapper($content);
    }

    /**
     * Field labels of a CPT form: fieldName => fieldLabel from its form-field blocks.
     *
     * @param int|string $form_id Form ID (codeweber_form post).
     * @return array<string,string>
     */
    public static function get_form_field_labels($form_id) {
        if (!is_numeric($form_id)) {
            return [];
        }
        $post = get_post((int) $form_id);
        if (!$post || $post->post_type !== 'codeweber_form' || !has_blocks($post->post_content)) {
            return [];
        }

        $labels = [];
        $walk   = function ($blocks) use (&$walk, &$labels) {
            foreach ($blocks as $block) {
                if (($block['blockName'] ?? '') === 'codeweber-blocks/form-field') {
                    $name  = (string) ($block['attrs']['fieldName'] ?? '');
                    $label = trim(wp_strip_all_tags((string) ($block['attrs']['fieldLabel'] ?? '')));
                    if ($name !== '' && $label !== '' && !isset($labels[$name])) {
                        $labels[$name] = $label;
                    }
                }
                if (!empty($block['innerBlocks'])) {
                    $walk($block['innerBlocks']);
                }
            }
        };
        $walk(parse_blocks($post->post_content));

        return $labels;
    }
    
    /**
     * Format form fields for email
     */
    private static function format_form_fields($fields, $labels = []) {
        $labels = is_array($labels) ? $labels : [];
        if (empty($fields) || !is_array($fields)) {
            return '<p>' . __('No fields provided.', 'codeweber') . '</p>';
        }

        // Паттерны для файловых полей (FilePond UUID), которые уже отправлены как вложения
        $file_field_keys = ['file', 'File', 'file[]', 'File[]', 'files', 'Files'];
        $is_uuid = function($v) {
            return is_string($v) && preg_match('/^[a-f0-9\\-]{36}$/i', trim($v));
        };
        
        $html = '<table style="width: 100%; border-collapse: collapse; margin: 20px 0;">';
        $html .= '<thead><tr style="background-color: #f5f5f5;"><th style="padding: 10px; text-align: left; border: 1px solid #ddd;">' . __('Field', 'codeweber') . '</th>';
        $html .= '<th style="padding: 10px; text-align: left; border: 1px solid #ddd;">' . __('Value', 'codeweber') . '</th></tr></thead>';
        $html .= '<tbody>';
        
        foreach ($fields as $field_name => $field_value) {
            // Пропускаем служебные поля (_utm_data выводится отдельно, _form_name — уже в шапке письма)
            if (is_string($field_name) && strpos($field_name, '_') === 0) {
                continue;
            }

            // form_consents_<ID> = 1 дублируют строку «Согласия» со ссылками на документы
            if (is_string($field_name) && preg_match('/^form_consents_\d+$/', $field_name) && !empty($fields['newsletter_consents'])) {
                continue;
            }

            // Пропускаем FilePond UUID (они уже отправлены как вложения)
            if (in_array($field_name, $file_field_keys, true)) {
                if (is_array($field_value)) {
                    $all_uuid = true;
                    foreach ($field_value as $v) {
                        if (!$is_uuid($v)) { $all_uuid = false; break; }
                    }
                    if ($all_uuid) {
                        continue;
                    }
                } elseif (is_string($field_value)) {
                    $parts = array_map('trim', explode(',', $field_value));
                    $all_uuid = true;
                    foreach ($parts as $p) {
                        if ($p === '') continue;
                        if (!$is_uuid($p)) { $all_uuid = false; break; }
                    }
                    if ($all_uuid) {
                        continue;
                    }
                }
            }
            
            // Специальная обработка для newsletter_consents
            if ($field_name === 'newsletter_consents' && is_array($field_value)) {
                $consent_links = [];
                
                foreach ($field_value as $doc_id => $value) {
                    // Проверяем, является ли value массивом с информацией о версии
                    if (is_array($value) && isset($value['document_id'])) {
                        $doc_id = intval($value['document_id']);
                        $doc_version = $value['document_version'] ?? $value['document_version_timestamp'] ?? null;
                    } else {
                        $doc_id = intval($doc_id);
                        $doc_version = null;
                    }
                    
                    // Проверяем, что согласие дано (value === '1' или в массиве)
                    $is_consented = false;
                    if (is_array($value)) {
                        $is_consented = isset($value['value']) && ($value['value'] === '1' || $value['value'] === 1);
                    } else {
                        $is_consented = ($value === '1' || $value === 1);
                    }
                    
                    if ($is_consented) {
                        // Используем существующую функцию для получения URL документа с версией
                        if (function_exists('codeweber_forms_get_document_url')) {
                            $doc_url = codeweber_forms_get_document_url($doc_id, $doc_version);
                            $doc_title = codeweber_forms_get_document_title($doc_id);
                            
                            if ($doc_url && $doc_title) {
                                $consent_links[] = '<a href="' . esc_url($doc_url) . '" style="color: #0073aa; text-decoration: underline;">' . esc_html($doc_title) . '</a>';
                        } else {
                            // Fallback: пытаемся получить напрямую
                            $doc = get_post($doc_id);
                            if ($doc && $doc->post_status === 'publish') {
                                // Пытаемся найти ревизию, если указана версия
                                if ($doc_version && function_exists('codeweber_forms_find_revision_by_version')) {
                                    $revision_id = codeweber_forms_find_revision_by_version($doc_id, $doc_version);
                                    if ($revision_id) {
                                        $doc_url = admin_url('revision.php?revision=' . $revision_id);
                                    } else {
                                        // Ревизия не найдена - простая ссылка без параметра version
                                        $doc_url = get_permalink($doc_id);
                                    }
                                } else {
                                    $doc_url = get_permalink($doc_id);
                                }
                                $consent_links[] = '<a href="' . esc_url($doc_url) . '" style="color: #0073aa; text-decoration: underline;">' . esc_html($doc->post_title) . '</a>';
                            } else {
                                $consent_links[] = esc_html(sprintf(__('Document ID: %d (not found)', 'codeweber'), $doc_id));
                            }
                        }
                    } else {
                        // Fallback без функции
                        $doc = get_post($doc_id);
                        if ($doc && $doc->post_status === 'publish') {
                            // Пытаемся найти ревизию, если указана версия
                            if ($doc_version && function_exists('codeweber_forms_find_revision_by_version')) {
                                $revision_id = codeweber_forms_find_revision_by_version($doc_id, $doc_version);
                                if ($revision_id) {
                                    $doc_url = admin_url('revision.php?revision=' . $revision_id);
                                } else {
                                    // Ревизия не найдена - простая ссылка без параметра version
                                    $doc_url = get_permalink($doc_id);
                                }
                            } else {
                                $doc_url = get_permalink($doc_id);
                            }
                            $consent_links[] = '<a href="' . esc_url($doc_url) . '" style="color: #0073aa; text-decoration: underline;">' . esc_html($doc->post_title) . '</a>';
                        }
                    }
                    }
                }
                
                if (!empty($consent_links)) {
                    // Здесь все согласия формы (персональные данные, рассылка...), не только рассылка
                    $label = __('Consents', 'codeweber');
                    // Выводим каждое согласие с новой строки
                    $value = implode('<br>', $consent_links);
                    // Для newsletter_consents значение уже содержит HTML-ссылки, не экранируем
                    $display_value = $value;
                    $is_html = true; // Флаг, что это HTML
                } else {
                    continue; // Пропускаем, если нет согласий
                }
            } else {
                // Получаем переведенный label для поля
                // Подпись поля из формы («Вид страхования»), иначе — встроенный перевод / имя поля
                $label = (is_string($field_name) && !empty($labels[$field_name]))
                    ? $labels[$field_name]
                    : self::get_field_label($field_name);
                $value = is_array($field_value) ? implode(', ', $field_value) : $field_value;
                $is_html = false; // Обычное текстовое поле
            }
            
            // Для ссылок (view_testimonial, edit_testimonial, view_post и т.д.) выводим как HTML-ссылку
            if (!$is_html) {
                $display_value = $value;
                if (in_array($field_name, ['view_testimonial', 'edit_testimonial', 'view_post', 'view_submission']) && filter_var($value, FILTER_VALIDATE_URL)) {
                    $link_text = $value;
                    // Для edit_testimonial используем более понятный текст
                    if ($field_name === 'edit_testimonial') {
                        $link_text = __('Edit in admin', 'codeweber');
                    }
                    $display_value = '<a href="' . esc_url($value) . '" style="color: #0073aa; text-decoration: underline;">' . esc_html($link_text) . '</a>';
                    $is_html = true;
                } else {
                    $display_value = esc_html($value);
                }
            }
            
            $html .= '<tr>';
            $html .= '<td style="padding: 10px; border: 1px solid #ddd; font-weight: bold;">' . esc_html($label) . ':</td>';
            $html .= '<td style="padding: 10px; border: 1px solid #ddd;">' . $display_value . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody></table>';
        return $html;
    }
    
    /**
     * Get translated field label
     * 
     * @param string $field_name Field name
     * @return string Translated label
     */
    private static function get_field_label($field_name) {
        // Маппинг полей на переводы
        $labels = [
            'name' => __('Name', 'codeweber'),
            'email' => __('Email', 'codeweber'),
            'role' => __('Role', 'codeweber'),
            'company' => __('Company', 'codeweber'),
            'testimonial_text' => __('Testimonial text', 'codeweber'),
            'rating' => __('Rating', 'codeweber'),
            'edit_testimonial' => __('Edit testimonial', 'codeweber'),
            'view_testimonial' => __('View testimonial', 'codeweber'),
            'testimonial_id' => __('Testimonial id', 'codeweber'),
            'message' => __('Message', 'codeweber'),
            'phone' => __('Phone', 'codeweber'),
            'subject' => __('Subject', 'codeweber'),
        ];
        
        // Если есть перевод, используем его
        if (isset($labels[$field_name])) {
            return $labels[$field_name];
        }
        
        // Иначе используем ucfirst с заменой подчеркиваний и дефисов
        return ucfirst(str_replace(['_', '-'], ' ', $field_name));
    }
}

