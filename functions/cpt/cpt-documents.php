<?php

function register_my_cpt_documents()
{
   $labels = [
      "name" => esc_html__("Documents", "codeweber"),
      "singular_name" => esc_html__("Document", "codeweber"),
      "menu_name" => esc_html__("Documents", "codeweber"),
      "all_items" => esc_html__("All Documents", "codeweber"),
      "add_new" => esc_html__("Add Document", "codeweber"),
      "add_new_item" => esc_html__("Add New Document", "codeweber"),
      "edit_item" => esc_html__("Edit Document", "codeweber"),
      "new_item" => esc_html__("New Document", "codeweber"),
      "view_item" => esc_html__("View Document", "codeweber"),
      "view_items" => esc_html__("View Documents", "codeweber"),
      "search_items" => esc_html__("Search Document", "codeweber"),
      "not_found" => esc_html__("No documents found", "codeweber"),
      "not_found_in_trash" => esc_html__("No documents found in Trash", "codeweber"),
      "parent_item_colon" => esc_html__("Parent Document", "codeweber"),
      "featured_image" => esc_html__("Featured Image", "codeweber"),
      "set_featured_image" => esc_html__("Set featured image", "codeweber"),
      "remove_featured_image" => esc_html__("Remove featured image", "codeweber"),
      "use_featured_image" => esc_html__("Use as featured image", "codeweber"),
      "archives" => esc_html__("Document Archives", "codeweber"),
      "items_list" => esc_html__("Documents List", "codeweber"),
      "name_admin_bar" => esc_html__("Document", "codeweber"),
      "item_published" => esc_html__("Document Published", "codeweber"),
      "item_reverted_to_draft" => esc_html__("Document Reverted to Draft", "codeweber"),
      "item_scheduled" => esc_html__("Document Scheduled", "codeweber"),
      "item_updated" => esc_html__("Document Updated", "codeweber"),
   ];

   $args = [
      "label" => __("Documents", "codeweber"),
      "labels" => $labels,
      "public" => true,
      "publicly_queryable" => true,
      "show_ui" => true,
      "show_in_rest" => true,
      "rest_base" => "",
      "rest_controller_class" => "WP_REST_Posts_Controller",
      "has_archive" => false,
      "show_in_menu" => true,
      "show_in_nav_menus" => true,
      "delete_with_user" => false,
      "exclude_from_search" => true,
      "capability_type" => "post",
      "map_meta_cap" => true,
      "hierarchical" => true,
      "can_export" => true,
      "rewrite" => ["slug" => "documents", "with_front" => true],
      "query_var" => true,
      "supports" => ["title", "revisions", "author", "thumbnail"],
      "taxonomies" => ["document_category", "document_type"],
   ];

   register_post_type("documents", $args);
}
add_action('init', 'register_my_cpt_documents');

function register_taxonomy_document_category()
{
   $labels = [
      "name" => __("Document Categories", "codeweber"),
      "singular_name" => __("Document Category", "codeweber"),
   ];

   $args = [
      "label" => __("Document Categories", "codeweber"),
      "labels" => $labels,
      // Закрыта на фронтенде: страниц архивов терминов нет, термины доступны в админке и REST.
      "public" => false,
      "publicly_queryable" => false,
      "hierarchical" => false,
      "show_ui" => true,
      "show_in_menu" => true,
      "show_in_nav_menus" => false,
      "query_var" => false,
      "rewrite" => false,
      "show_admin_column" => false,
      "show_in_rest" => true,
      "show_tagcloud" => false,
      "rest_base" => "document_category",
      "rest_controller_class" => "WP_REST_Terms_Controller",
   ];

   register_taxonomy("document_category", ["documents"], $args);
}
add_action('init', 'register_taxonomy_document_category');

function register_taxonomy_document_type()
{
   $labels = [
      "name" => __("Document Types", "codeweber"),
      "singular_name" => __("Document Type", "codeweber"),
   ];

   $args = [
      "label" => __("Document Types", "codeweber"),
      "labels" => $labels,
      // Закрыта на фронтенде: страниц архивов терминов нет, термины доступны в админке и REST.
      "public" => false,
      "publicly_queryable" => false,
      "hierarchical" => false,
      "show_ui" => true,
      "show_in_menu" => true,
      "show_in_nav_menus" => false,
      "query_var" => false,
      "rewrite" => false,
      "show_admin_column" => false,
      "show_in_rest" => true,
      "show_tagcloud" => false,
      "rest_base" => "document_type",
      "rest_controller_class" => "WP_REST_Terms_Controller",
   ];

   register_taxonomy("document_type", ["documents"], $args);
}
add_action('init', 'register_taxonomy_document_type');


add_filter('use_block_editor_for_post_type', 'disable_gutenberg_for_documents', 10, 2);
function disable_gutenberg_for_documents($current_status, $post_type)
{
   if ($post_type === 'documents') {
      return false;
   }
   return $current_status;
}




/**
 * Adds meta box for file uploads to custom post type 'documents'
 * 
 * Function creates meta box in document editing interface
 * для загрузки и управления файлами документов.
 * 
 * @hook add_meta_boxes
 * @return void
 * 
 * Примеры использования в child теме:
 * 
 * 1. ПЕРЕОПРЕДЕЛЕНИЕ РАЗРЕШЕННЫХ ТИПОВ ФАЙЛОВ:
 * 
 * function modify_allowed_document_types($default_types) {
 *     $new_types = array(
 *         'pdf'  => 'application/pdf',
 *         'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
 *         'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
 *         'jpg'  => 'image/jpeg',
 *         'png'  => 'image/png',
 *         'zip'  => 'application/zip'
 *     );
 *     return $new_types;
 * }
 * 
 * 2. ДОБАВЛЕНИЕ НОВЫХ ТИПОВ К СУЩЕСТВУЮЩИМ:
 * 
 * function modify_allowed_document_types($default_types) {
 *     $additional_types = array(
 *         'jpg' => 'image/jpeg',
 *         'png' => 'image/png',
 *         'mp4' => 'video/mp4'
 *     );
 *     return array_merge($default_types, $additional_types);
 * }
 * 
 * 3. УДАЛЕНИЕ ОПРЕДЕЛЕННЫХ ТИПОВ:
 * 
 * function modify_allowed_document_types($default_types) {
 *     unset($default_types['rar']);
 *     unset($default_types['ppt']);
 *     return $default_types;
 * }
 * 
 * 4. ИСПОЛЬЗОВАНИЕ ФИЛЬТРА (альтернативный способ):
 * 
 * add_filter('allowed_document_types', 'my_custom_document_types');
 * function my_custom_document_types($types) {
 *     $types['psd'] = 'image/vnd.adobe.photoshop';
 *     $types['ai'] = 'application/postscript';
 *     return $types;
 * }
 * 
 * 5. УТИЛИТНЫЕ ФУНКЦИИ ДЛЯ CHILD ТЕМЫ:
 * 
 * // Добавить один тип файла
 * add_document_type('psd', 'image/vnd.adobe.photoshop');
 * 
 * // Удалить тип файла
 * remove_document_type('rar');
 * 
 * // Получить текущие разрешенные типы
 * $current_types = get_current_allowed_document_types();
 */
function add_documents_file_meta_box()
{
   add_meta_box(
      'documents_file_meta',
      'Файл документа',
      'render_documents_file_meta_box',
      'documents',
      'normal',
      'high'
   );
}
add_action('add_meta_boxes', 'add_documents_file_meta_box');

/**
 * Возвращает массив разрешенных типов файлов с возможностью переопределения в child теме
 * 
 * @return array Ассоциативный массив в формате 'расширение' => 'MIME-тип'
 * 
 * @example
 * // В child теме можно переопределить эту функцию:
 * function modify_allowed_document_types($default_types) {
 *     // Ваша кастомизация здесь
 *     return $custom_types;
 * }
 */
function get_allowed_document_types()
{
   $default_types = array(
      'pdf'  => 'application/pdf',
      'doc'  => 'application/msword',
      'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
      'xls'  => 'application/vnd.ms-excel',
      'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
      'csv'  => 'text/csv',
      'ppt'  => 'application/vnd.ms-powerpoint',
      'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
      'txt'  => 'text/plain',
      'zip'  => 'application/zip',
      'rar'  => 'application/x-rar-compressed'
   );

   // Позволяем переопределить в child теме
   if (function_exists('modify_allowed_document_types')) {
      $default_types = modify_allowed_document_types($default_types);
   }

   // Также можно использовать фильтр для большей гибкости
   return apply_filters('allowed_document_types', $default_types);
}

/**
 * Возвращает строку с разрешенными расширениями файлов для отображения
 * 
 * @return string Строка с расширениями через запятую
 */
function get_allowed_document_extensions()
{
   $types = get_allowed_document_types();
   return implode(', ', array_keys($types));
}

/**
 * Отображает содержимое мета-бокса для загрузки файлов
 * 
 * @param WP_Post $post Объект текущего поста
 * @return void
 */
function render_documents_file_meta_box($post)
{
   $file_meta = get_post_meta($post->ID, '_document_file', true);
   $file_url = is_numeric($file_meta) ? wp_get_attachment_url((int) $file_meta) : $file_meta;
   $file_name = $file_url ? basename($file_url) : '';
   $allowed_extensions = get_allowed_document_extensions();
   $is_spreadsheet = codeweber_document_is_spreadsheet($post->ID);

   wp_nonce_field('save_document_file', 'document_file_nonce');

   echo '<div class="document-file-upload">';

   if ($file_url) {
      echo '<p>' . esc_html__('Current file:', 'codeweber') . ' <strong>' . esc_html($file_name) . '</strong></p>';
      echo '<p><a href="' . esc_url($file_url) . '" target="_blank">' . esc_html__('View file', 'codeweber') . '</a></p>';
      echo '<p><label><input type="checkbox" name="remove_document_file" value="1"> ' . esc_html__('Remove file', 'codeweber') . '</label></p>';
      if ($is_spreadsheet && $post->ID > 0) {
         $ext = $file_url ? strtolower(pathinfo($file_url, PATHINFO_EXTENSION)) : '';
         $writable = in_array($ext, ['csv', 'xlsx'], true);
         echo '<div class="codeweber-doc-edit-tabulator-wrap" style="margin-top:15px;" data-writable="' . ($writable ? '1' : '0') . '">';
         echo '<div class="codeweber-doc-edit-toolbar">';
         echo '<button type="button" class="button button-primary codeweber-doc-edit-save"' . ($writable ? '' : ' disabled title="' . esc_attr__('XLS is read-only. Use CSV or XLSX.', 'codeweber') . '"') . '><span class="dashicons dashicons-saved"></span> ' . esc_html__('Save to file', 'codeweber') . '</button> ';
         if ($writable) {
            echo ' <button type="button" class="button button-small codeweber-doc-edit-add-row"><span class="dashicons dashicons-plus-alt"></span> ' . esc_html__('Add row', 'codeweber') . '</button> ';
            echo ' <button type="button" class="button button-small codeweber-doc-edit-add-col"><span class="dashicons dashicons-plus-alt2"></span> ' . esc_html__('Add column', 'codeweber') . '</button> ';
         }
         echo '<button type="button" class="button button-small codeweber-doc-edit-settings-toggle"><span class="dashicons dashicons-admin-generic"></span> ' . esc_html__('Table settings', 'codeweber') . '</button>';
         echo '<div class="codeweber-doc-edit-settings" style="display:none; margin-top:8px; padding:10px; background:#f6f7f7; border-radius:4px;">';
         echo '<label><input type="checkbox" class="codeweber-edit-tab-resizable" checked> ' . esc_html__('Resize columns', 'codeweber') . '</label> ';
         echo '<label><input type="checkbox" class="codeweber-edit-tab-sortable" checked> ' . esc_html__('Sort', 'codeweber') . '</label> ';
         echo '<label><input type="number" class="codeweber-edit-tab-minwidth" value="80" min="40" max="500" style="width:55px;"> ' . esc_html__('min. px', 'codeweber') . '</label> ';
         echo '<label><input type="number" class="codeweber-edit-tab-maxwidth" value="400" min="0" max="1000" style="width:55px;"> ' . esc_html__('max. px', 'codeweber') . '</label> ';
         echo '<button type="button" class="button button-small codeweber-doc-edit-apply">' . esc_html__('Apply', 'codeweber') . '</button>';
         echo '</div></div>';
         echo '<div id="codeweber-doc-edit-tabulator" data-doc-id="' . (int) $post->ID . '" class="codeweber-doc-edit-tabulator"></div>';
         echo '</div>';
      }
   }

   echo '<p style="margin-top:10px;">';
   echo '<button type="button" class="button" id="document_file_media_btn">' . esc_html__('Select from Media Library', 'codeweber') . '</button>';
   echo '</p>';
   echo '<input type="hidden" name="document_file_media_url" id="document_file_media_url" value="">';
   echo '<p id="document_file_media_name" style="margin-top:4px;color:#2271b1;display:none;"></p>';
   echo '<p class="description">' . esc_html__('Select a file from the media library', 'codeweber') . ' (' . esc_html($allowed_extensions) . ')</p>';
   echo '</div>';
   ?>
   <script>
   jQuery(document).ready(function($) {
      var mediaFrame;
      var allowedMimeTypes = <?php echo wp_json_encode(array_values(get_allowed_document_types())); ?>;
      $('#document_file_media_btn').on('click', function(e) {
         e.preventDefault();
         if (mediaFrame) { mediaFrame.open(); return; }
         mediaFrame = wp.media({
            title: '<?php echo esc_js(__('Select Document File', 'codeweber')); ?>',
            button: { text: '<?php echo esc_js(__('Use this file', 'codeweber')); ?>' },
            multiple: false,
            library: { type: allowedMimeTypes }
         });
         mediaFrame.on('select', function() {
            var attachment = mediaFrame.state().get('selection').first().toJSON();
            $('#document_file_media_url').val(attachment.url);
            $('#document_file_media_name').text(attachment.filename).show();
            $('#document_file').val('');
         });
         mediaFrame.open();
      });
   });
   </script>
   <?php
}

/**
 * Сохраняет мета-данные файла документа
 * 
 * @param int $post_id ID поста
 * @return void
 */
function save_documents_file_meta($post_id)
{
   if (
      !isset($_POST['document_file_nonce']) ||
      !wp_verify_nonce($_POST['document_file_nonce'], 'save_document_file')
   ) {
      return;
   }

   if (!current_user_can('edit_post', $post_id)) {
      return;
   }

   // Обработка удаления файла
   if (isset($_POST['remove_document_file']) && $_POST['remove_document_file'] == '1') {
      delete_post_meta($post_id, '_document_file');
      return;
   }

   // Обработка выбора из медиатеки
   if (!empty($_POST['document_file_media_url'])) {
      $media_url = esc_url_raw($_POST['document_file_media_url']);
      if ($media_url) {
         update_post_meta($post_id, '_document_file', $media_url);
         return;
      }
   }
}
add_action('save_post_documents', 'save_documents_file_meta');

/**
 * Добавляет стили и скрипты для работы с загрузкой файлов в админке
 * 
 * @return void
 */
function allow_file_upload_in_admin()
{
   echo '<style type="text/css">
        .document-file-upload input[type="file"] {
            margin: 10px 0;
            padding: 5px;
        }
        .document-file-upload .description {
            font-style: italic;
            color: #666;
            margin-top: 5px;
        }
        .codeweber-doc-edit-tabulator { border: 1px solid #ddd; border-radius: 4px; overflow: hidden; }
   .codeweber-doc-edit-toolbar { margin-bottom: 8px; }
   .codeweber-doc-edit-settings label { margin-right: 12px; }
   .codeweber-tab-del-row { cursor: pointer; color: #a00; font-size: 18px; }
   .codeweber-tab-del-row:hover { color: #d00; }
   .tabulator .tabulator-header .tabulator-col .tabulator-col-content .tabulator-col-title .tabulator-title-editor { background: #666; color: #fff; }
    </style>';

}
add_action('admin_head', 'allow_file_upload_in_admin');

/**
 * Добавляет колонку с файлом в список документов
 * 
 * @param array $columns Массив колонок
 * @return array Измененный массив колонок
 */
function add_documents_file_column($columns)
{
   $columns['document_file'] = __('File', 'codeweber');
   return $columns;
}
add_filter('manage_documents_posts_columns', 'add_documents_file_column');

/**
 * Проверяет, является ли файл документа CSV/XLS/XLSX
 * 
 * @param int $post_id ID поста документа
 * @return bool
 */
function codeweber_document_is_spreadsheet($post_id)
{
   $file_meta = get_post_meta($post_id, '_document_file', true);
   if (!$file_meta) return false;
   $file_url = is_numeric($file_meta) ? wp_get_attachment_url((int) $file_meta) : $file_meta;
   if (!$file_url) return false;
   $ext = strtolower(pathinfo($file_url, PATHINFO_EXTENSION));
   return in_array($ext, ['csv', 'xls', 'xlsx'], true);
}

/**
 * Заполняет колонку с файлом данными
 * 
 * @param string $column Название колонки
 * @param int $post_id ID поста
 * @return void
 */
function display_documents_file_column($column, $post_id)
{
   if ($column === 'document_file') {
      $file_meta = get_post_meta($post_id, '_document_file', true);
      if ($file_meta) {
         $file_url = is_numeric($file_meta) ? wp_get_attachment_url((int) $file_meta) : $file_meta;
         $file_name = $file_url ? basename($file_url) : '';
         echo '<a href="' . esc_url($file_url) . '" target="_blank">' . esc_html($file_name) . '</a>';
         if (codeweber_document_is_spreadsheet($post_id)) {
            echo ' <a href="#" class="codeweber-doc-preview" data-doc-id="' . (int) $post_id . '" title="' . esc_attr__('View in table', 'codeweber') . '">[' . esc_html__('Table', 'codeweber') . ']</a>';
         }
      } else {
         echo '—';
      }
   }
}
add_action('manage_documents_posts_custom_column', 'display_documents_file_column', 10, 2);

/**
 * Подключает Tabulator на странице документов в админке
 * Требует активный плагин codeweber-gutenberg-blocks для REST API
 */
function codeweber_documents_enqueue_tabulator()
{
   $screen = get_current_screen();
   if (!$screen || $screen->post_type !== 'documents') {
      return;
   }
   if (!class_exists('Codeweber\Blocks\Plugin') || !defined('GUTENBERG_BLOCKS_URL')) {
      return;
   }
   $tabulator_version = '6.3.0';
   $tabulator_base = GUTENBERG_BLOCKS_URL . 'assets/vendor/tabulator/';
   wp_enqueue_style(
      'tabulator',
      $tabulator_base . 'tabulator_midnight.min.css',
      [],
      $tabulator_version
   );
   wp_enqueue_script(
      'tabulator',
      $tabulator_base . 'tabulator.min.js',
      [],
      $tabulator_version,
      true
   );
   wp_add_inline_script('tabulator', codeweber_documents_tabulator_script(), 'after');
}
add_action('admin_enqueue_scripts', 'codeweber_documents_enqueue_tabulator');

/**
 * Возвращает JS для Tabulator превью документов
 * 
 * @return string
 */
/**
 * Возвращает настройки Tabulator по умолчанию (можно переопределить через фильтр)
 *
 * Доступные опции:
 * - layout: 'fitColumns' | 'fitData' | 'fitDataFill' — режим раскладки колонок
 * - resizableColumnFit: bool — при изменении ширины колонки подстраивать соседнюю
 * - columnMinWidth: int — минимальная ширина колонки (px)
 * - columnMaxWidth: int — максимальная ширина колонки (px), 0 = без ограничения
 * - columnResizable: bool — разрешить изменять ширину колонок перетаскиванием
 * - movableColumns: bool — разрешить перетаскивание колонок
 * - sortable: bool — разрешить сортировку по клику на заголовок
 *
 * Пример в functions.php темы:
 * add_filter('codeweber_documents_tabulator_options', function($opts) {
 *    $opts['columnMinWidth'] = 100;
 *    $opts['columnMaxWidth'] = 600;
 *    return $opts;
 * });
 *
 * @return array
 */
function codeweber_documents_tabulator_default_options()
{
   $defaults = [
      'layout' => 'fitColumns',
      'resizableColumnFit' => true,
      'columnMinWidth' => 80,
      'columnMaxWidth' => 400,
      'columnResizable' => true,
      'movableColumns' => true,
      'sortable' => true,
   ];
   return apply_filters('codeweber_documents_tabulator_options', $defaults);
}

function codeweber_documents_tabulator_script()
{
   $api_root = esc_url(rest_url('codeweber-gutenberg-blocks/v1'));
   $nonce = wp_create_nonce('wp_rest');
   $opts = codeweber_documents_tabulator_default_options();
   $opts_json = wp_json_encode($opts);
   return <<<JS
(function() {
   var tabulatorOpts = {$opts_json};

   function getTabulatorOptsFromUI() {
      var resizable = document.getElementById('codeweber-tab-resizable');
      var sortable = document.getElementById('codeweber-tab-sortable');
      var movable = document.getElementById('codeweber-tab-movable');
      var minW = document.getElementById('codeweber-tab-minwidth');
      var maxW = document.getElementById('codeweber-tab-maxwidth');
      var opts = Object.assign({}, tabulatorOpts);
      if (resizable) opts.columnResizable = resizable.checked;
      if (sortable) opts.sortable = sortable.checked;
      if (movable) opts.movableColumns = movable.checked;
      if (minW) opts.columnMinWidth = parseInt(minW.value, 10) || 80;
      if (maxW) opts.columnMaxWidth = parseInt(maxW.value, 10);
      return opts;
   }

   function buildHeaderMenu(tableRef, colIndex) {
      return [
         {
            label: 'Удалить колонку',
            action: function(e, column) {
               var tbl = column.getTable();
               var cols = tbl.getColumns().filter(function(c) { var f = c.getField(); return f && f.indexOf('col') === 0; });
               if (cols.length <= 1) { alert('Нельзя удалить последнюю колонку'); return; }
               tbl.deleteColumn(column.getField());
            }
         }
      ];
   }

   function loadTableData(docId, containerEl, height, tableRef, optsOverride, editable) {
      if (!containerEl) return;
      var opts = optsOverride || tabulatorOpts;
      if (tableRef && tableRef.table) { tableRef.table.destroy(); tableRef.table = null; }
      if (tableRef) tableRef.headers = null;
      containerEl.innerHTML = '<div class="codeweber-tabulator-loading">Загрузка...</div>';
      fetch('{$api_root}/documents/' + docId + '/csv', {
         headers: { 'X-WP-Nonce': '{$nonce}' }
      })
      .then(function(r) { return r.json(); })
      .then(function(data) {
         containerEl.innerHTML = '';
         if (data.rows && data.rows.length > 0) {
            var headers = data.rows[0];
            var rows = data.rows.slice(1);
            var minW = opts.columnMinWidth || 80;
            var maxW = opts.columnMaxWidth;
            if (maxW === undefined) maxW = 400;
            var resizable = opts.columnResizable !== false;
            var dataColumns = headers.map(function(h, i) {
               var col = {
                  title: String(h || 'Col' + (i+1)),
                  field: 'col' + i,
                  minWidth: minW,
                  resizable: resizable,
                  headerFilter: 'input',
                  headerFilterPlaceholder: 'Поиск...'
               };
               if (maxW > 0) col.maxWidth = maxW;
               if (editable) {
                  col.editor = 'input';
                  col.editableTitle = true;
                  col.headerMenu = buildHeaderMenu(tableRef, i);
               }
               return col;
            });
            var columns = dataColumns.slice();
            if (editable) {
               columns.push({
                  title: '',
                  field: '_del',
                  width: 44,
                  minWidth: 44,
                  maxWidth: 44,
                  resizable: false,
                  sortable: false,
                  formatter: function() { return '<span class="dashicons dashicons-trash codeweber-tab-del-row" title="Удалить строку"></span>'; },
                  cellClick: function(e, cell) {
                     if (e.target.closest('.codeweber-tab-del-row')) { cell.getRow().delete(); }
                  }
               });
            }
            var tableData = rows.map(function(row) {
               var obj = {};
               row.forEach(function(cell, i) { obj['col' + i] = cell; });
               return obj;
            });
            if (typeof Tabulator !== 'undefined') {
               var config = {
                  data: tableData,
                  columns: columns,
                  layout: opts.layout || 'fitColumns',
                  height: height || '400px',
                  resizableColumnFit: opts.resizableColumnFit !== false,
                  movableColumns: opts.movableColumns !== false,
                  sortable: opts.sortable !== false
               };
               var t = new Tabulator(containerEl, config);
               if (tableRef) {
                  tableRef.table = t;
                  tableRef.headers = headers;
                  tableRef.docId = docId;
               }
            }
         } else {
            containerEl.innerHTML = '<p>Нет данных</p>';
         }
      })
      .catch(function() {
         containerEl.innerHTML = '<p class="codeweber-tabulator-error">Ошибка загрузки</p>';
      });
   }

   function saveTableToFile(tableRef) {
      if (!tableRef || !tableRef.table || !tableRef.docId) return;
      var table = tableRef.table;
      var docId = tableRef.docId;
      var cols = table.getColumns().filter(function(c) { var f = c.getField(); return f && f.indexOf('col') === 0; });
      var headers = cols.map(function(c) { return c.getDefinition().title || ''; });
      var fields = cols.map(function(c) { return c.getField(); });
      var dataRows = table.getData().map(function(row) {
         return fields.map(function(f) { return row[f] != null ? String(row[f]) : ''; });
      });
      var rows = [headers].concat(dataRows);
      var btn = document.querySelector('.codeweber-doc-edit-save');
      if (btn) { btn.disabled = true; btn.textContent = 'Сохранение...'; }
      fetch('{$api_root}/documents/' + docId + '/spreadsheet', {
         method: 'POST',
         headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': '{$nonce}'
         },
         body: JSON.stringify({ rows: rows })
      })
      .then(function(r) { return r.json(); })
      .then(function(res) {
         if (btn) { btn.disabled = false; btn.innerHTML = '<span class="dashicons dashicons-saved"></span> Сохранить в файл'; }
         if (res.success) {
            alert('Сохранено');
         } else {
            alert(res.message || 'Ошибка сохранения');
         }
      })
      .catch(function(err) {
         if (btn) { btn.disabled = false; btn.innerHTML = '<span class="dashicons dashicons-saved"></span> Сохранить в файл'; }
         alert('Ошибка: ' + (err.message || 'Не удалось сохранить'));
      });
   }

   function getEditPageOpts() {
      var wrap = document.querySelector('.codeweber-doc-edit-tabulator-wrap');
      if (!wrap) return tabulatorOpts;
      var r = wrap.querySelector('.codeweber-edit-tab-resizable');
      var s = wrap.querySelector('.codeweber-edit-tab-sortable');
      var minW = wrap.querySelector('.codeweber-edit-tab-minwidth');
      var maxW = wrap.querySelector('.codeweber-edit-tab-maxwidth');
      var opts = Object.assign({}, tabulatorOpts);
      if (r) opts.columnResizable = r.checked;
      if (s) opts.sortable = s.checked;
      opts.movableColumns = false;
      if (minW) opts.columnMinWidth = parseInt(minW.value, 10) || 80;
      if (maxW) opts.columnMaxWidth = parseInt(maxW.value, 10);
      return opts;
   }

   document.addEventListener('DOMContentLoaded', function() {
      var editTableEl = document.getElementById('codeweber-doc-edit-tabulator');
      var editWrap = document.querySelector('.codeweber-doc-edit-tabulator-wrap');
      var editTableRef = { table: null, headers: null, docId: null };
      if (editTableEl && editWrap) {
         var docId = editTableEl.getAttribute('data-doc-id');
         var toggleBtn = editWrap.querySelector('.codeweber-doc-edit-settings-toggle');
         var settingsDiv = editWrap.querySelector('.codeweber-doc-edit-settings');
         var applyBtn = editWrap.querySelector('.codeweber-doc-edit-apply');
         var saveBtn = editWrap.querySelector('.codeweber-doc-edit-save');
         if (toggleBtn && settingsDiv) {
            toggleBtn.addEventListener('click', function() {
               settingsDiv.style.display = settingsDiv.style.display === 'none' ? 'block' : 'none';
            });
         }
         if (saveBtn) {
            saveBtn.addEventListener('click', function() { saveTableToFile(editTableRef); });
         }
         var addRowBtn = editWrap.querySelector('.codeweber-doc-edit-add-row');
         if (addRowBtn) {
            addRowBtn.addEventListener('click', function() {
               if (editTableRef.table) {
                  var cols = editTableRef.table.getColumns().filter(function(c) { var f = c.getField(); return f && f.indexOf('col') === 0; });
                  var row = {};
                  cols.forEach(function(c) { row[c.getField()] = ''; });
                  editTableRef.table.addRow(row);
               }
            });
         }
         var addColBtn = editWrap.querySelector('.codeweber-doc-edit-add-col');
         if (addColBtn) {
            addColBtn.addEventListener('click', function() {
               if (editTableRef.table) {
                  var cols = editTableRef.table.getColumns().filter(function(c) { var f = c.getField(); return f && f.indexOf('col') === 0; });
                  var maxIdx = -1;
                  cols.forEach(function(c) {
                     var m = c.getField().match(/^col(\d+)$/);
                     if (m) maxIdx = Math.max(maxIdx, parseInt(m[1], 10));
                  });
                  var nextIdx = maxIdx + 1;
                  var opts = getEditPageOpts();
                  var minW = opts.columnMinWidth || 80;
                  var maxW = opts.columnMaxWidth;
                  if (maxW === undefined) maxW = 400;
                  var colDef = {
                     title: 'Col' + (nextIdx + 1),
                     field: 'col' + nextIdx,
                     minWidth: minW,
                     resizable: opts.columnResizable !== false,
                     editor: 'input',
                     editableTitle: true,
                     headerMenu: buildHeaderMenu(editTableRef, nextIdx),
                     headerFilter: 'input',
                     headerFilterPlaceholder: 'Поиск...'
                  };
                  if (maxW > 0) colDef.maxWidth = maxW;
                  editTableRef.table.addColumn(colDef, true, '_del');
               }
            });
         }
         if (applyBtn && docId) {
            applyBtn.addEventListener('click', function() {
               var opts = getEditPageOpts();
               loadTableData(docId, editTableEl, '300px', editTableRef, opts, true);
            });
         }
         if (docId) {
            var opts = getEditPageOpts();
            loadTableData(docId, editTableEl, '300px', editTableRef, opts, true);
         }
      }

      var modal = document.getElementById('codeweber-doc-tabulator-modal');
      if (!modal) return;
      var tableEl = document.getElementById('codeweber-doc-tabulator-table');
      var closeBtn = modal.querySelector('.codeweber-doc-modal-close');
      var settingsPanel = modal.querySelector('.codeweber-doc-tabulator-settings');
      var toolbarToggle = modal.querySelector('.codeweber-doc-toolbar-toggle');
      var applyBtn = modal.querySelector('.codeweber-doc-apply-settings');
      var modalTableRef = { table: null };
      var currentDocId = null;

      if (toolbarToggle && settingsPanel) {
         toolbarToggle.addEventListener('click', function() {
            settingsPanel.style.display = settingsPanel.style.display === 'none' ? 'flex' : 'none';
         });
      }
      if (applyBtn && tableEl) {
         applyBtn.addEventListener('click', function() {
            if (currentDocId) {
               var opts = getTabulatorOptsFromUI();
               loadTableData(currentDocId, tableEl, '400px', modalTableRef, opts);
            }
         });
      }

      document.body.addEventListener('click', function(e) {
         var link = e.target.closest('.codeweber-doc-preview');
         if (link) {
            e.preventDefault();
            var docId = link.getAttribute('data-doc-id');
            if (docId) {
               currentDocId = docId;
               modal.classList.add('active');
               document.body.classList.add('codeweber-modal-open');
               var opts = getTabulatorOptsFromUI();
               loadTableData(docId, tableEl, '400px', modalTableRef, opts);
            }
         }
         if (e.target === modal || (closeBtn && e.target === closeBtn)) {
            modal.classList.remove('active');
            document.body.classList.remove('codeweber-modal-open');
         }
      });
   });
})();
JS;
}

/**
 * Выводит модальное окно для превью таблицы документов
 */
function codeweber_documents_tabulator_modal()
{
   $screen = get_current_screen();
   if (!$screen || $screen->post_type !== 'documents') {
      return;
   }
   ?>
   <div id="codeweber-doc-tabulator-modal" class="codeweber-doc-tabulator-modal">
      <div class="codeweber-doc-tabulator-modal-content">
         <button type="button" class="codeweber-doc-modal-close" aria-label="<?php esc_attr_e('Close', 'codeweber'); ?>">&times;</button>
         <div class="codeweber-doc-tabulator-toolbar">
            <button type="button" class="button codeweber-doc-toolbar-toggle" title="<?php esc_attr_e('Table settings', 'codeweber'); ?>">
               <span class="dashicons dashicons-admin-generic"></span> <?php esc_html_e('Settings', 'codeweber'); ?>
            </button>
            <div class="codeweber-doc-tabulator-settings" style="display:none;">
               <label><input type="checkbox" id="codeweber-tab-resizable" checked> <?php esc_html_e('Resize columns', 'codeweber'); ?></label>
               <label><input type="checkbox" id="codeweber-tab-sortable" checked> <?php esc_html_e('Sort', 'codeweber'); ?></label>
               <label><input type="checkbox" id="codeweber-tab-movable" checked> <?php esc_html_e('Drag columns', 'codeweber'); ?></label>
               <label><?php esc_html_e('Min. width:', 'codeweber'); ?> <input type="number" id="codeweber-tab-minwidth" value="80" min="40" max="500" style="width:60px;"> px</label>
               <label><?php esc_html_e('Max. width:', 'codeweber'); ?> <input type="number" id="codeweber-tab-maxwidth" value="400" min="0" max="1000" style="width:60px;"> px</label>
               <button type="button" class="button button-small codeweber-doc-apply-settings"><?php esc_html_e('Apply', 'codeweber'); ?></button>
            </div>
         </div>
         <div id="codeweber-doc-tabulator-table" class="codeweber-doc-tabulator-table"></div>
      </div>
   </div>
   <style>
   .codeweber-doc-tabulator-modal { display:none; position:fixed; z-index:100000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); }
   .codeweber-doc-tabulator-modal.active { display:flex; align-items:center; justify-content:center; }
   .codeweber-doc-tabulator-modal-content { position:relative; background:#fff; padding:20px; border-radius:8px; max-width:95%; max-height:90vh; overflow:auto; box-shadow:0 4px 20px rgba(0,0,0,0.3); }
   .codeweber-doc-modal-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:12px; padding-bottom:12px; border-bottom:1px solid #ddd; }
   .codeweber-doc-modal-close { font-size:28px; background:none; border:none; cursor:pointer; color:#666; line-height:1; padding:0 8px; }
   .codeweber-doc-modal-close:hover { color:#000; }
   .codeweber-doc-tabulator-toolbar { margin-bottom:12px; }
   .codeweber-doc-toolbar-toggle { display:inline-flex; align-items:center; gap:4px; }
   .codeweber-doc-tabulator-settings { margin-top:10px; padding:10px; background:#f6f7f7; border-radius:4px; display:flex; flex-wrap:wrap; gap:12px 20px; align-items:center; }
   .codeweber-doc-tabulator-settings label { display:inline-flex; align-items:center; gap:4px; white-space:nowrap; }
   .codeweber-doc-tabulator-table { min-width:400px; min-height:200px; }
   .codeweber-tabulator-loading, .codeweber-tabulator-error { padding:20px; text-align:center; color:#666; }
   body.codeweber-modal-open { overflow:hidden; }
   </style>
   <?php
}
add_action('admin_footer', 'codeweber_documents_tabulator_modal');

/**
 * Регистрирует метаполе _document_file в REST API для типа записи documents
 */
function register_document_file_rest_field() {
	register_rest_field('documents', '_document_file', [
		'get_callback' => function($post) {
			return get_post_meta($post['id'], '_document_file', true);
		},
		'schema' => [
			'type' => 'string',
			'context' => ['view', 'edit'],
		],
	]);

	// Расширение файла (например "PDF") — для превью карточки в редакторе.
	register_rest_field('documents', '_document_file_ext', [
		'get_callback' => function($post) {
			$file = get_post_meta($post['id'], '_document_file', true);
			if (!$file) {
				return '';
			}
			$url = is_numeric($file) ? wp_get_attachment_url((int) $file) : $file;
			if (!$url) {
				return '';
			}
			return strtoupper(pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
		},
		'schema' => ['type' => 'string', 'context' => ['view', 'edit']],
	]);

	// Размер файла в человекочитаемом виде (например "1,8 МБ") — для превью в редакторе.
	register_rest_field('documents', '_document_file_size', [
		'get_callback' => function($post) {
			$file = get_post_meta($post['id'], '_document_file', true);
			if (!$file) {
				return '';
			}
			$attachment_id = is_numeric($file) ? (int) $file : attachment_url_to_postid($file);
			if (!$attachment_id) {
				return '';
			}
			$path = get_attached_file($attachment_id);
			if ($path && file_exists($path)) {
				return size_format(filesize($path), 1);
			}
			return '';
		},
		'schema' => ['type' => 'string', 'context' => ['view', 'edit']],
	]);

	// Название первого термина таксономии document_type — для превью в редакторе.
	register_rest_field('documents', '_document_type_name', [
		'get_callback' => function($post) {
			$terms = get_the_terms($post['id'], 'document_type');
			if ($terms && !is_wp_error($terms)) {
				return $terms[0]->name;
			}
			return '';
		},
		'schema' => ['type' => 'string', 'context' => ['view', 'edit']],
	]);
}
add_action('rest_api_init', 'register_document_file_rest_field');

/**
 * REST API endpoint для получения URL файла документа для AJAX загрузки
 */
function register_document_download_endpoint() {
	register_rest_route('codeweber/v1', '/documents/(?P<id>\d+)/download-url', [
		'methods' => 'GET',
		'callback' => 'get_document_download_url',
		'permission_callback' => '__return_true',
		'args' => [
			'id' => [
				'required' => true,
				'type' => 'integer',
				'validate_callback' => function($param) {
					return is_numeric($param);
				}
			]
		]
	]);
}
add_action('rest_api_init', 'register_document_download_endpoint');

/**
 * REST API endpoint для модального окна отправки документа на email
 */
function register_document_email_modal_endpoint() {
	register_rest_route('wp/v2', '/modal/doc-(?P<id>\d+)', [
		'methods' => 'GET',
		'callback' => 'get_document_email_modal',
		'permission_callback' => '__return_true',
		'args' => [
			'id' => [
				'required' => true,
				'type' => 'integer',
				'validate_callback' => function($param) {
					return is_numeric($param);
				}
			]
		]
	]);
}
add_action('rest_api_init', 'register_document_email_modal_endpoint');

/**
 * Callback для получения HTML модального окна отправки документа на email
 * 
 * @param WP_REST_Request $request
 * @return WP_REST_Response|WP_Error
 */
function get_document_email_modal($request) {
	$post_id = $request->get_param('id');
	
	// Проверяем, что пост существует и это documents
	$post = get_post($post_id);
	if (!$post || $post->post_type !== 'documents') {
		return new WP_Error(
			'invalid_post',
			__('Document not found', 'codeweber'),
			['status' => 404]
		);
	}
	
	// Получаем URL файла
	$file_url = get_post_meta($post_id, '_document_file', true);
	
	if (empty($file_url)) {
		return new WP_Error(
			'no_file',
			__('File not found for this document', 'codeweber'),
			['status' => 404]
		);
	}
	
	$document_title = get_the_title($post_id);
	
	$doc_consents = function_exists('codeweber_documents_settings_get')
		? (array) codeweber_documents_settings_get('consents', [])
		: [];

	ob_start();
	?>
	<div class="document-email-modal-wrap text-start">
		<h5 class="modal-title mb-4"><?php esc_html_e('Send Document by Email', 'codeweber'); ?></h5>
		<form id="document-email-form" class="document-email-form needs-validation" novalidate>
			<input type="hidden" name="document_id" value="<?php echo esc_attr($post_id); ?>">

			<div class="mb-4">
				<p class="mb-2"><strong><?php esc_html_e('Document:', 'codeweber'); ?></strong> <?php echo esc_html($document_title); ?></p>
			</div>

			<div class="form-floating mb-4">
				<input
					type="email"
					class="form-control<?php echo Codeweber_Options::style('form-radius'); ?>"
					name="email"
					id="document_email"
					placeholder="<?php esc_attr_e('Your email', 'codeweber'); ?>"
					required
				>
				<label for="document_email"><?php esc_html_e('Your Email *', 'codeweber'); ?></label>
			</div>

			<?php if (!empty($doc_consents) && function_exists('codeweber_forms_render_consent_checkbox')) : ?>
			<div class="mb-4">
				<?php foreach ($doc_consents as $consent) : ?>
					<?php echo codeweber_forms_render_consent_checkbox($consent, 'form_consents', 0); ?>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>

			<div class="document-email-form-messages text-danger small mt-2" style="display:none;"></div>

			<div class="modal-footer text-center justify-content-center mt-4 pt-0 pb-0">
				<button type="submit" class="btn btn-primary<?php echo Codeweber_Options::style('button'); ?>" data-loading-text="<?php esc_attr_e('Sending...', 'codeweber'); ?>">
					<?php esc_html_e('Send Document', 'codeweber'); ?>
				</button>
			</div>
		</form>
	</div>
	<?php
	$form_html = ob_get_clean();
	
	return rest_ensure_response([
		'id' => $post_id,
		'content' => [
			'rendered' => $form_html
		],
		'modal_size' => 'modal-md'
	]);
}

/**
 * REST API endpoint для отправки документа на email
 */
function register_document_email_send_endpoint() {
	register_rest_route('codeweber/v1', '/documents/send-email', [
		'methods' => 'POST',
		'callback' => 'send_document_email',
		'permission_callback' => '__return_true',
		'args' => [
			'document_id' => [
				'required' => true,
				'type' => 'integer',
				'validate_callback' => function($param) {
					return is_numeric($param);
				}
			],
			'email' => [
				'required' => true,
				'sanitize_callback' => 'sanitize_email',
				'validate_callback' => function($param) {
					return is_email($param);
				}
			],
			'consents' => [
				'required' => false,
				'type'     => 'object',
				'default'  => [],
			],
		]
	]);
}
add_action('rest_api_init', 'register_document_email_send_endpoint');

/**
 * Callback для отправки документа на email
 * 
 * @param WP_REST_Request $request
 * @return WP_REST_Response|WP_Error
 */
function send_document_email($request) {
	// Загружаем переводы темы для REST API контекста
	// В REST API контексте переводы могут не загружаться автоматически
	$locale = get_locale();
	if (!$locale || $locale === 'en_US') {
		$locale = get_option('WPLANG') ?: 'ru_RU';
	}
	
	// Принудительно устанавливаем локаль
	if (function_exists('switch_to_locale') && $locale && $locale !== 'en_US') {
		switch_to_locale($locale);
	}
	
	// Принудительно загружаем переводы
	unload_textdomain('codeweber');
	load_theme_textdomain('codeweber', get_template_directory() . '/languages');
	
	// Принудительно загружаем .mo файл
	$mofile = get_template_directory() . '/languages/' . $locale . '.mo';
	if (file_exists($mofile)) {
		load_textdomain('codeweber', $mofile);
	}
	
	// Также пробуем загрузить ru_RU если локаль не совпадает
	if ($locale !== 'ru_RU') {
		$ru_mofile = get_template_directory() . '/languages/ru_RU.mo';
		if (file_exists($ru_mofile)) {
			load_textdomain('codeweber', $ru_mofile);
		}
	}
	
	// Проверка REST API nonce из заголовка
	$nonce = $request->get_header('X-WP-Nonce');
	
	// Проверяем REST API nonce
	if (!$nonce || !wp_verify_nonce($nonce, 'wp_rest')) {
		return new WP_Error(
			'invalid_nonce',
			__('Security check failed.', 'codeweber'),
			['status' => 403]
		);
	}
	
	$post_id = $request->get_param('document_id');
	$email = $request->get_param('email');
	
	// Проверяем документ
	$post = get_post($post_id);
	if (!$post || $post->post_type !== 'documents') {
		return new WP_Error(
			'invalid_post',
			__('Document not found', 'codeweber'),
			['status' => 404]
		);
	}
	
	// Получаем URL файла
	$file_url = get_post_meta($post_id, '_document_file', true);
	if (empty($file_url)) {
		return new WP_Error(
			'no_file',
			__('File not found for this document', 'codeweber'),
			['status' => 404]
		);
	}
	
	// Validate required consents
	$submitted_consents = (array) $request->get_param('consents');
	$doc_consents = function_exists('codeweber_documents_settings_get')
		? (array) codeweber_documents_settings_get('consents', [])
		: [];
	if (!empty($doc_consents) && function_exists('codeweber_forms_validate_consents')) {
		$required_ids = [];
		foreach ($doc_consents as $c) {
			if (!empty($c['required'])) {
				$required_ids[] = (int) $c['document_id'];
			}
		}
		if (!empty($required_ids)) {
			$validation = codeweber_forms_validate_consents($submitted_consents, $required_ids);
			if (!$validation['valid']) {
				return new WP_Error(
					'consent_required',
					__('Please accept all required consents.', 'codeweber'),
					['status' => 400]
				);
			}
		}
	}

	// Rate limits
	$rl_period    = function_exists('codeweber_documents_settings_get') ? (int) codeweber_documents_settings_get('rl_period', 10)    : 10;
	$rl_per_email = function_exists('codeweber_documents_settings_get') ? (int) codeweber_documents_settings_get('rl_per_email', 0) : 0;
	$rl_ttl = $rl_period * MINUTE_IN_SECONDS;

	if ($rl_per_email > 0) {
		$email_key   = 'doc_rl_em_' . md5($email);
		$email_count = (int) get_transient($email_key);
		if ($email_count >= $rl_per_email) {
			return new WP_Error(
				'rate_limit',
				__('Please wait before requesting more documents.', 'codeweber'),
				['status' => 429]
			);
		}
	}


	$document_title = get_the_title($post_id);
	$locale         = get_locale();
	$is_russian     = ($locale === 'ru_RU' || strpos($locale, 'ru') === 0);

	$doc_link  = '<a href="' . esc_url($file_url) . '">' . esc_html($document_title) . '</a>';
	$site_name = get_bloginfo('name');

	// Document thumbnail linked to file download
	$thumb_url   = get_the_post_thumbnail_url($post_id, 'full');
	$doc_image   = $thumb_url
		? '<a href="' . esc_url($file_url) . '" style="display:block;text-align:center;margin:16px 15% 16px;"><img src="' . esc_url($thumb_url) . '" alt="' . esc_attr($document_title) . '" style="max-width:100%;height:auto;border:1px solid #ddd;border-radius:4px;display:inline-block;"></a>'
		: '';

	$tpl_options = get_option('codeweber_forms_email_templates', []);
	$use_custom  = !empty($tpl_options['document_email_enabled']);

	if ($use_custom && !empty($tpl_options['document_email_template'])) {
		$tpl_subject = !empty($tpl_options['document_email_subject'])
			? $tpl_options['document_email_subject']
			: '{site_name} — {document_title}';
		$subject = str_replace(
			['{site_name}', '{document_title}'],
			[$site_name, $document_title],
			$tpl_subject
		);
		$email_message = str_replace(
			['{document_title}', '{document_link}', '{document_image}', '{site_name}', '{site_url}'],
			[$document_title, $doc_link, $doc_image, esc_html($site_name), esc_url(home_url())],
			$tpl_options['document_email_template']
		);
	} elseif ($is_russian) {
		$subject       = sprintf('%s — %s', $site_name, $document_title);
		$email_message = sprintf('Вы запросили %s на сайте %s<br><br>С уважением,<br>%s', $doc_link, esc_html($site_name), esc_html($site_name));
	} else {
		$subject       = sprintf('%s — %s', $site_name, $document_title);
		$email_message = sprintf(__('You requested %s on %s', 'codeweber') . '<br><br>' . __('Best regards,', 'codeweber') . '<br>%s', $doc_link, esc_html($site_name), esc_html($site_name));
	}

	if (class_exists('CodeweberFormsMailer')) {
		$email_message = CodeweberFormsMailer::replace_site_variables($email_message);
		$email_message = CodeweberFormsMailer::apply_wrapper($email_message);
	}

	$headers = array('Content-Type: text/html; charset=UTF-8');

	$sent = wp_mail($email, $subject, $email_message, $headers);

	if (!$sent) {
		error_log('Document email send failed. Post ID: ' . $post_id . ', Email: ' . $email);
	}

	if ($sent) {
		// Increment rate limit counters
		if ($rl_per_email > 0) {
			$email_key   = 'doc_rl_em_' . md5($email);
			$email_count = (int) get_transient($email_key);
			set_transient($email_key, $email_count + 1, $rl_ttl);
		}

		// Log submission
		if ( class_exists( 'CodeweberFormsDatabase' ) ) {
			$db = new CodeweberFormsDatabase();
			$db->save_submission( [
				'form_id'         => 'document-email',
				'form_name'       => __( 'Document Email', 'codeweber' ),
				'form_type'       => 'document-email',
				'submission_data' => wp_json_encode( [
					'email'          => $email,
					'document_id'    => $post_id,
					'document_title' => $document_title,
					'document_url'   => $file_url,
					'consents'       => $submitted_consents,
				] ),
				'ip_address'       => sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '' ),
				'user_agent'       => sanitize_text_field( $_SERVER['HTTP_USER_AGENT'] ?? '' ),
				'email_sent'       => 0,
				'auto_reply_sent'  => 1,
			] );
		}

		$success_msg = function_exists('codeweber_documents_settings_get')
			? codeweber_documents_settings_get('success_message', '')
			: '';

		return new WP_REST_Response([
			'success' => true,
			'message' => $success_msg ?: __('Document sent successfully to your email.', 'codeweber'),
		], 200);
	} else {
		return new WP_Error(
			'email_failed',
			__('Failed to send email. Please try again.', 'codeweber'),
			['status' => 500]
		);
	}
}

/**
 * Callback для получения URL файла документа
 * 
 * @param WP_REST_Request $request
 * @return WP_REST_Response|WP_Error
 */
function get_document_download_url($request) {
	$post_id = $request->get_param('id');
	
	// Проверяем, что пост существует и это documents
	$post = get_post($post_id);
	if (!$post || $post->post_type !== 'documents') {
		return new WP_Error(
			'invalid_post',
			__('Document not found', 'codeweber'),
			['status' => 404]
		);
	}
	
	// Получаем URL файла
	$file_url = get_post_meta($post_id, '_document_file', true);
	
	if (empty($file_url)) {
		return new WP_Error(
			'no_file',
			__('File not found for this document', 'codeweber'),
			['status' => 404]
		);
	}
	
	// Опционально: логирование загрузки
	do_action('document_downloaded', $post_id);
	
	return new WP_REST_Response([
		'success' => true,
		'file_url' => esc_url_raw($file_url),
		'file_name' => basename($file_url),
		'post_id' => $post_id
	], 200);
}


/**
 * Отключаем single Documents страницы - возвращаем 404
 */
add_action('template_redirect', function() {
	if (is_singular('documents') || is_post_type_archive('documents')) {
		global $wp_query;
		$wp_query->set_404();
		status_header(404);
	}
});