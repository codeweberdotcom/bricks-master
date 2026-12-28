<?php
/**
 * CodeWeber Forms User Consents
 * 
 * Functions for saving and managing user consents in user meta
 * Stores consents with document revisions and revocation dates for GDPR compliance
 * 
 * @package Codeweber
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Clean phone number - remove all non-digit characters
 * 
 * @param string $phone Phone number
 * @return string Cleaned phone number (digits only)
 */
function codeweber_forms_clean_phone($phone) {
    if (empty($phone)) {
        return '';
    }
    // Remove all non-digit characters
    return preg_replace('/[^0-9]/', '', $phone);
}

/**
 * Get site domain for phone-based email generation
 * 
 * @return string Site domain (e.g., 'example.ru')
 */
function codeweber_forms_get_site_domain() {
    $home_url = home_url();
    $parsed = parse_url($home_url);
    $domain = !empty($parsed['host']) ? $parsed['host'] : $_SERVER['HTTP_HOST'] ?? 'example.ru';
    
    // Remove www. prefix if present
    $domain = preg_replace('/^www\./', '', $domain);
    
    return $domain;
}

/**
 * Get or create user by email or phone
 * 
 * Новая логика:
 * 1. Если email НЕ найден в форме:
 *    - Ищем phone -> очищаем -> ищем по email phone@{домен}.ru -> если нашли записываем данные, если нет создаем нового
 * 2. Если email найден в форме:
 *    - Ищем phone -> ищем пользователя по email -> записываем данные -> сохраняем телефон в очищенном формате в поле phone
 * 
 * @param string|null $email Email address (может быть пустым)
 * @param array $user_data Additional user data (first_name, last_name, phone)
 * @return WP_User|WP_Error User object or error
 */
function codeweber_forms_get_or_create_user($email = null, $user_data = []) {
    $phone = !empty($user_data['phone']) ? $user_data['phone'] : '';
    $cleaned_phone = codeweber_forms_clean_phone($phone);
    
    // ЛОГИКА 1: Email НЕ найден в форме
    if (empty($email) || !is_email($email)) {
        // Если email не валиден, проверяем phone
        if (empty($cleaned_phone)) {
            return new WP_Error('no_contact', __('Email or phone is required', 'codeweber'));
        }
        
        // Генерируем email из телефона: 79285632563@{домен}.ru
        $domain = codeweber_forms_get_site_domain();
        $phone_email = $cleaned_phone . '@' . $domain;
        
        // Ищем пользователя по сгенерированному email
        $user = get_user_by('email', $phone_email);
        
        if ($user) {
            // Пользователь найден - обновляем данные
            if (!empty($user_data['first_name'])) {
                update_user_meta($user->ID, 'first_name', sanitize_text_field($user_data['first_name']));
            }
            if (!empty($user_data['last_name'])) {
                update_user_meta($user->ID, 'last_name', sanitize_text_field($user_data['last_name']));
            }
            // Сохраняем телефон в очищенном формате
            if (!empty($cleaned_phone)) {
                update_user_meta($user->ID, 'phone', $cleaned_phone);
            }
            return $user;
        }
        
        // Пользователь не найден - создаем нового
        $username = sanitize_user($phone_email, true);
        
        // Generate unique username if taken
        $original_username = $username;
        $counter = 1;
        while (username_exists($username)) {
            $username = $original_username . $counter;
            $counter++;
        }
        
        // Generate random password
        $password = wp_generate_password(12, false);
        
        // Create user with phone-based email
        $user_id = wp_create_user($username, $password, $phone_email);
        
        if (is_wp_error($user_id)) {
            return $user_id;
        }
        
        // Get user object
        $user = get_userdata($user_id);
        if (!$user) {
            return new WP_Error('user_creation_failed', __('Failed to create user', 'codeweber'));
        }
        
        // Set role (subscriber by default)
        $user->set_role('subscriber');
        
        // Save additional data
        if (!empty($user_data['first_name'])) {
            update_user_meta($user_id, 'first_name', sanitize_text_field($user_data['first_name']));
        }
        if (!empty($user_data['last_name'])) {
            update_user_meta($user_id, 'last_name', sanitize_text_field($user_data['last_name']));
        }
        // Сохраняем телефон в очищенном формате
        if (!empty($cleaned_phone)) {
            update_user_meta($user_id, 'phone', $cleaned_phone);
        }
        
        return $user;
    }
    
    // ЛОГИКА 2: Email найден в форме
    // Ищем пользователя по email
    $user = get_user_by('email', $email);
    
    if ($user) {
        // Пользователь найден - обновляем данные
        if (!empty($user_data['first_name'])) {
            update_user_meta($user->ID, 'first_name', sanitize_text_field($user_data['first_name']));
        }
        if (!empty($user_data['last_name'])) {
            update_user_meta($user->ID, 'last_name', sanitize_text_field($user_data['last_name']));
        }
        // Сохраняем телефон в очищенном формате (79285632563)
        if (!empty($cleaned_phone)) {
            update_user_meta($user->ID, 'phone', $cleaned_phone);
        }
        return $user;
    }
    
    // Пользователь не найден - создаем нового с указанным email
    $username = sanitize_user($email, true);
    
    // Generate unique username if taken
    $original_username = $username;
    $counter = 1;
    while (username_exists($username)) {
        $username = $original_username . $counter;
        $counter++;
    }
    
    // Generate random password
    $password = wp_generate_password(12, false);
    
    // Create user
    $user_id = wp_create_user($username, $password, $email);
    
    if (is_wp_error($user_id)) {
        return $user_id;
    }
    
    // Get user object
    $user = get_userdata($user_id);
    if (!$user) {
        return new WP_Error('user_creation_failed', __('Failed to create user', 'codeweber'));
    }
    
    // Set role (subscriber by default)
    $user->set_role('subscriber');
    
    // Save additional data
    if (!empty($user_data['first_name'])) {
        update_user_meta($user_id, 'first_name', sanitize_text_field($user_data['first_name']));
    }
    if (!empty($user_data['last_name'])) {
        update_user_meta($user_id, 'last_name', sanitize_text_field($user_data['last_name']));
    }
    // Сохраняем телефон в очищенном формате (79285632563)
    if (!empty($cleaned_phone)) {
        update_user_meta($user_id, 'phone', $cleaned_phone);
    }
    
    return $user;
}

/**
 * Save user consents to user meta
 * 
 * @param int $user_id User ID
 * @param array $consents Array of consents with document versions
 * @param array $context Context data (form_id, submission_id, ip_address, user_agent)
 * @return bool|WP_Error True on success, error on failure
 */
function codeweber_forms_save_user_consents($user_id, $consents, $context = []) {
    if (!$user_id || !get_userdata($user_id)) {
        return new WP_Error('invalid_user', __('Invalid user ID', 'codeweber'));
    }
    
    if (empty($consents) || !is_array($consents)) {
        return new WP_Error('invalid_consents', __('Invalid consents data', 'codeweber'));
    }
    
    // Get existing consents history
    $existing_consents = get_user_meta($user_id, '_codeweber_user_consents', true);
    if (!is_array($existing_consents)) {
        $existing_consents = [];
    }
    
    // Process consents and find document revisions
    $processed_consents = [];
    
    foreach ($consents as $doc_id => $consent_data) {
        $doc_id = intval($doc_id);
        
        // Skip if not a valid consent
        if (empty($consent_data['value']) || $consent_data['value'] !== '1') {
            continue;
        }
        
        // Get document
        $doc = get_post($doc_id);
        if (!$doc) {
            continue;
        }
        
        // Get document version
        $document_version = $consent_data['document_version'] ?? $doc->post_modified;
        $document_version_timestamp = $consent_data['document_version_timestamp'] ?? strtotime($doc->post_modified);
        
        // Find revision ID for this version
        $document_revision_id = null;
        if (function_exists('codeweber_forms_find_revision_by_version')) {
            $document_revision_id = codeweber_forms_find_revision_by_version($doc_id, $document_version);
        }

        // Ревизии нет, а человек согласился с текущей редакцией документа (например, документ
        // создан скриптом и ни разу не обновлялся) — сохраняем ревизию текущего текста
        $consented_ts = is_numeric($document_version) ? (int) $document_version : strtotime((string) $document_version);
        if (!$document_revision_id && $consented_ts && abs(strtotime($doc->post_modified) - $consented_ts) <= 1
            && function_exists('codeweber_forms_ensure_document_revision')) {
            $document_revision_id = codeweber_forms_ensure_document_revision($doc_id);
        }
        
        // Build consent record
        $processed_consents[$doc_id] = [
            'value' => '1',
            'document_id' => $doc_id,
            'document_version' => $document_version,
            'document_version_timestamp' => $document_version_timestamp,
            'document_revision_id' => $document_revision_id, // ID ревизии или null
            'revoked_at' => null, // Дата отзыва (заполняется при отзыве)
            'revoked_at_gmt' => null, // Дата отзыва GMT
        ];
    }
    
    if (empty($processed_consents)) {
        return new WP_Error('no_valid_consents', __('No valid consents to save', 'codeweber'));
    }
    
    // Build new consent record
    $new_consent_record = [
        'consents' => $processed_consents,
        'context' => [
            'form_id' => $context['form_id'] ?? 0,
            'form_name' => sanitize_text_field($context['form_name'] ?? ''),
            'submission_id' => $context['submission_id'] ?? 0,
            'ip_address' => sanitize_text_field($context['ip_address'] ?? ''),
            'user_agent' => sanitize_textarea_field($context['user_agent'] ?? ''),
            'timestamp' => current_time('mysql'),
            'timestamp_gmt' => current_time('mysql', true),
        ]
    ];
    
    // Add to history
    $existing_consents[] = $new_consent_record;
    
    // Save to user meta
    $result = update_user_meta($user_id, '_codeweber_user_consents', $existing_consents);
    
    if ($result === false) {
        return new WP_Error('save_failed', __('Failed to save consents to user meta', 'codeweber'));
    }
    
    return true;
}

/**
 * Revoke user consent for a specific document
 * 
 * @param int $user_id User ID
 * @param int $document_id Document ID
 * @return bool|WP_Error True on success, error on failure
 */
function codeweber_forms_revoke_user_consent($user_id, $document_id) {
    if (!$user_id || !get_userdata($user_id)) {
        return new WP_Error('invalid_user', __('Invalid user ID', 'codeweber'));
    }
    
    $document_id = intval($document_id);
    
    // Get existing consents
    $consents_history = get_user_meta($user_id, '_codeweber_user_consents', true);
    if (!is_array($consents_history) || empty($consents_history)) {
        return new WP_Error('no_consents', __('No consents found for this user', 'codeweber'));
    }
    
    // Find and revoke consent in the most recent record
    $revoked = false;
    $current_time = current_time('mysql');
    $current_time_gmt = current_time('mysql', true);
    
    // Process from newest to oldest
    $consents_history = array_reverse($consents_history);
    
    foreach ($consents_history as $index => $record) {
        if (isset($record['consents'][$document_id])) {
            // Check if already revoked
            if (!empty($record['consents'][$document_id]['revoked_at'])) {
                continue; // Already revoked, skip
            }
            
            // Revoke consent
            $consents_history[$index]['consents'][$document_id]['revoked_at'] = $current_time;
            $consents_history[$index]['consents'][$document_id]['revoked_at_gmt'] = $current_time_gmt;
            $revoked = true;
            break; // Revoke only the most recent active consent
        }
    }
    
    if (!$revoked) {
        return new WP_Error('consent_not_found', __('Active consent not found for this document', 'codeweber'));
    }
    
    // Reverse back to original order
    $consents_history = array_reverse($consents_history);
    
    // Save updated consents
    $result = update_user_meta($user_id, '_codeweber_user_consents', $consents_history);
    
    if ($result === false) {
        return new WP_Error('save_failed', __('Failed to save revoked consent', 'codeweber'));
    }
    
    return true;
}

/**
 * Clean up old revoked consents (older than 3 years)
 * 
 * @param int $user_id Optional. User ID. If not provided, cleans for all users
 * @return array Statistics: ['users_processed' => int, 'records_removed' => int]
 */
function codeweber_forms_cleanup_old_consents($user_id = null) {
    global $wpdb;
    
    $three_years_ago = date('Y-m-d H:i:s', strtotime('-3 years'));
    $three_years_ago_timestamp = strtotime('-3 years');
    
    $users_processed = 0;
    $records_removed = 0;
    
    // Get users to process
    if ($user_id) {
        $users = [get_userdata($user_id)];
        if (!$users[0]) {
            return ['users_processed' => 0, 'records_removed' => 0];
        }
    } else {
        // Get all users with consents
        $users = get_users([
            'meta_key' => '_codeweber_user_consents',
            'number' => -1,
        ]);
    }
    
    foreach ($users as $user) {
        if (!$user) {
            continue;
        }
        
        $consents_history = get_user_meta($user->ID, '_codeweber_user_consents', true);
        if (!is_array($consents_history) || empty($consents_history)) {
            continue;
        }
        
        $updated_history = [];
        $removed_count = 0;
        
        foreach ($consents_history as $record) {
            $should_keep = false;
            
            // Check if record has any non-revoked consents
            if (!empty($record['consents']) && is_array($record['consents'])) {
                foreach ($record['consents'] as $doc_id => $consent) {
                    // Keep if consent is not revoked
                    if (empty($consent['revoked_at'])) {
                        $should_keep = true;
                        break;
                    }
                    
                    // Keep if revoked less than 3 years ago
                    $revoked_timestamp = !empty($consent['revoked_at_gmt']) 
                        ? strtotime($consent['revoked_at_gmt']) 
                        : strtotime($consent['revoked_at']);
                    
                    if ($revoked_timestamp && $revoked_timestamp > $three_years_ago_timestamp) {
                        $should_keep = true;
                        break;
                    }
                }
            }
            
            if ($should_keep) {
                $updated_history[] = $record;
            } else {
                $removed_count++;
            }
        }
        
        if ($removed_count > 0) {
            if (empty($updated_history)) {
                // Remove meta if no records left
                delete_user_meta($user->ID, '_codeweber_user_consents');
            } else {
                // Update with cleaned history
                update_user_meta($user->ID, '_codeweber_user_consents', $updated_history);
            }
            $records_removed += $removed_count;
        }
        
        $users_processed++;
    }
    
    return [
        'users_processed' => $users_processed,
        'records_removed' => $records_removed
    ];
}

/**
 * Hook: Save consents when form is submitted
 * Support both hooks for compatibility
 */
add_action('codeweber_form_saved', 'codeweber_forms_save_consents_on_submit', 10, 3);
add_action('codeweber_form_after_saved', 'codeweber_forms_save_consents_on_submit', 10, 3);

function codeweber_forms_save_consents_on_submit($submission_id, $form_id, $form_data) {
    // Check if form has consents (проверяем form_consents с приоритетом)
    $consents_to_save = null;
    
    // ПРИОРИТЕТ 1: form_consents (универсальный префикс)
    if (!empty($form_data['form_consents']) && is_array($form_data['form_consents'])) {
        $consents_to_save = $form_data['form_consents'];
    }
    // ПРИОРИТЕТ 2: newsletter_consents (обратная совместимость)
    elseif (!empty($form_data['newsletter_consents']) && is_array($form_data['newsletter_consents'])) {
        $consents_to_save = $form_data['newsletter_consents'];
    }
    
    if (empty($consents_to_save)) {
        return; // No consents in this form submission
    }
    
    // Get email from form data (может быть пустым)
    $email = $form_data['email'] ?? 
             $form_data['email-address'] ?? 
             $form_data['EMAIL'] ?? 
             '';
    
    // Валидируем email только если он указан
    if (!empty($email) && !is_email($email)) {
        $email = ''; // Сбрасываем невалидный email, будем использовать phone
    }
    
    // Get phone from form data
    $phone = $form_data['phone'] ?? 
             $form_data['tel'] ?? 
             $form_data['phone-number'] ?? 
             '';
    
    // Проверяем, что есть хотя бы email или phone
    if (empty($email) && empty($phone)) {
        return;
    }
    
    // Get user data from form
    $user_data = [
        'first_name' => $form_data['first_name'] ?? $form_data['text-name'] ?? $form_data['name'] ?? '',
        'last_name' => $form_data['last_name'] ?? $form_data['text-surname'] ?? $form_data['surname'] ?? '',
        'phone' => $phone,
    ];
    
    // Get or create user (email может быть пустым, тогда будет использован phone)
    $user = codeweber_forms_get_or_create_user($email ?: null, $user_data);
    
    if (is_wp_error($user)) {
        return;
    }
    
    // Получаем название формы
    $form_name = '';
    
    // 1) Из служебного поля _form_name (приходит из шорткода name)
    if (!empty($form_data['_form_name'])) {
        $form_name = sanitize_text_field($form_data['_form_name']);
    }
    // 2) Из submission в базе данных
    elseif ($submission_id && class_exists('CodeweberFormsDatabase')) {
        $db = new CodeweberFormsDatabase();
        $submission = $db->get_submission($submission_id);
        if ($submission && !empty($submission->form_name)) {
            $form_name = $submission->form_name;
        }
    }
    // 3) НОВОЕ: Используем единую функцию для получения названия формы
    if (empty($form_name)) {
        // Если это числовой ID, получаем название из CPT
        if (is_numeric($form_id) && $form_id > 0) {
            $form_post = get_post($form_id);
            if ($form_post && $form_post->post_type === 'codeweber_form') {
                $form_name = $form_post->post_title;
            }
        }
        
        // Если название не получено, используем get_form_type() для определения типа
        if (empty($form_name) && class_exists('CodeweberFormsCore')) {
            $form_type = CodeweberFormsCore::get_form_type($form_id);
            
            $type_labels = [
                'form' => __('Regular Form', 'codeweber'),
                'newsletter' => __('Newsletter Subscription', 'codeweber'),
                'testimonial' => __('Testimonial Form', 'codeweber'),
                'resume' => __('Resume Form', 'codeweber'),
                'callback' => __('Callback Request', 'codeweber'),
                'faq' => __('FAQ Question', 'codeweber'),
                'event-registration' => __('Event Registration', 'codeweber'),
            ];

            if (isset($type_labels[$form_type])) {
                $form_name = $type_labels[$form_type];
            }
        }
        
        // LEGACY: Fallback для обратной совместимости
        if (empty($form_name) && is_string($form_id) && !empty($form_id)) {
            $builtin_labels = [
                'testimonial' => __('Testimonial Form', 'codeweber'),
                'newsletter' => __('Newsletter Subscription', 'codeweber'),
                'resume' => __('Resume Form', 'codeweber'),
                'callback' => __('Callback Request', 'codeweber'),
            ];
            if (isset($builtin_labels[$form_id])) {
                $form_name = $builtin_labels[$form_id];
            }
        }
    }
    
    // Prepare context
    $context = [
        'form_id' => $form_id,
        'form_name' => $form_name,
        'submission_id' => $submission_id,
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
    ];
    
    // Save consents (используем преобразованные согласия)
    $result = codeweber_forms_save_user_consents($user->ID, $consents_to_save, $context);
}

