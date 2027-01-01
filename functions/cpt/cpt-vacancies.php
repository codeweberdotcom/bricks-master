<?php

function cptui_register_my_cpts_vacancies()
{
   /**
    * Post Type: Vacancies.
    */

   $labels = [
      "name" => esc_html__("Vacancies", "codeweber"),
      "singular_name" => esc_html__("Vacancy", "codeweber"),
      "menu_name" => esc_html__("Vacancies", "codeweber"),
      "all_items" => esc_html__("All Vacancies", "codeweber"),
      "add_new" => esc_html__("Add New Vacancy", "codeweber"),
      "add_new_item" => esc_html__("Add Vacancy", "codeweber"),
      "edit_item" => esc_html__("Edit Vacancy", "codeweber"),
      "new_item" => esc_html__("New Vacancy", "codeweber"),
      "view_item" => esc_html__("View Vacancy", "codeweber"),
      "view_items" => esc_html__("View Vacancies", "codeweber"),
      "search_items" => esc_html__("Search Vacancy", "codeweber"),
      "not_found" => esc_html__("No Vacancies found", "codeweber"),
      "not_found_in_trash" => esc_html__("No Vacancies found in trash", "codeweber"),
      "items_list" => esc_html__("Vacancies list", "codeweber"),
      "name_admin_bar" => esc_html__("Vacancy", "codeweber"),
      "item_published" => esc_html__("Vacancy published", "codeweber"),
      "item_updated" => esc_html__("Vacancy updated", "codeweber"),
   ];

   $args = [
      "label" => esc_html__("Vacancies", "codeweber"),
      "labels" => $labels,
      "description" => "",
      "public" => true,
      "publicly_queryable" => true,
      "show_ui" => true,
      "show_in_rest" => true,
      "rest_base" => "",
      "rest_controller_class" => "WP_REST_Posts_Controller",
      "rest_namespace" => "wp/v2",
      "has_archive" => "vacancies",
      "show_in_menu" => true,
      "show_in_nav_menus" => true,
      "delete_with_user" => false,
      "exclude_from_search" => false,
      "capability_type" => "post",
      "map_meta_cap" => true,
      "hierarchical" => false,
      "can_export" => true,
      "rewrite" => ["slug" => "vacancies", "with_front" => true],
      "query_var" => true,
      "supports" => ["title",  "thumbnail", "revisions", "author"],
      "show_in_graphql" => false,
      "menu_icon" => "dashicons-businessperson",
   ];

   register_post_type("vacancies", $args);
}

add_action('init', 'cptui_register_my_cpts_vacancies');

// Taxonomy: Employment Type
function cptui_register_my_taxes_vacancy_type()
{
   /**
    * Taxonomy: Employment Type.
    */

   $labels = [
      "name" => esc_html__("Employment Type", "codeweber"),
      "singular_name" => esc_html__("Employment Type", "codeweber"),
      "menu_name" => esc_html__("Employment Type", "codeweber"),
      "all_items" => esc_html__("All Employment Types", "codeweber"),
      "edit_item" => esc_html__("Edit Employment Type", "codeweber"),
      "view_item" => esc_html__("View Employment Type", "codeweber"),
      "update_item" => esc_html__("Update Employment Type", "codeweber"),
      "add_new_item" => esc_html__("Add Employment Type", "codeweber"),
      "new_item_name" => esc_html__("Employment Type Name", "codeweber"),
      "search_items" => esc_html__("Search Employment Types", "codeweber"),
      "popular_items" => esc_html__("Popular Items", "codeweber"),
      "separate_items_with_commas" => esc_html__("Separate items with commas", "codeweber"),
      "add_or_remove_items" => esc_html__("Add or remove items", "codeweber"),
      "choose_from_most_used" => esc_html__("Choose from the most used", "codeweber"),
      "not_found" => esc_html__("Not found", "codeweber"),
      "no_terms" => esc_html__("No employment types", "codeweber"),
      "items_list_navigation" => esc_html__("Items list navigation", "codeweber"),
      "items_list" => esc_html__("Employment types list", "codeweber"),
   ];

   $args = [
      "label" => esc_html__("Employment Type", "codeweber"),
      "labels" => $labels,
      "public" => false,
      "publicly_queryable" => false,
      "hierarchical" => false,
      "show_ui" => true,
      "show_in_menu" => true,
      "show_in_nav_menus" => false,
      "query_var" => false,
      "rewrite" => false,
      "show_admin_column" => true,
      "show_in_rest" => true,
      "show_tagcloud" => false,
      "rest_base" => "vacancy_type",
      "rest_controller_class" => "WP_REST_Terms_Controller",
      "rest_namespace" => "wp/v2",
      "show_in_quick_edit" => true,
      "sort" => true,
      "show_in_graphql" => false,
   ];

   register_taxonomy("vacancy_type", ["vacancies"], $args);
}

add_action('init', 'cptui_register_my_taxes_vacancy_type');

// Taxonomy: Work Schedule
function cptui_register_my_taxes_vacancy_schedule()
{
   $labels = [
      "name" => esc_html__("Work Schedule", "codeweber"),
      "singular_name" => esc_html__("Work Schedule", "codeweber"),
      "menu_name" => esc_html__("Work Schedule", "codeweber"),
      "all_items" => esc_html__("All Schedule Options", "codeweber"),
      "edit_item" => esc_html__("Edit", "codeweber"),
      "view_item" => esc_html__("View", "codeweber"),
      "update_item" => esc_html__("Update", "codeweber"),
      "add_new_item" => esc_html__("Add Schedule", "codeweber"),
      "new_item_name" => esc_html__("Schedule Name", "codeweber"),
      "search_items" => esc_html__("Search", "codeweber"),
      "popular_items" => esc_html__("Popular Items", "codeweber"),
      "separate_items_with_commas" => esc_html__("Separate items with commas", "codeweber"),
      "add_or_remove_items" => esc_html__("Add or remove items", "codeweber"),
      "choose_from_most_used" => esc_html__("Choose from the most used", "codeweber"),
      "not_found" => esc_html__("Not found", "codeweber"),
      "no_terms" => esc_html__("No schedule options", "codeweber"),
      "items_list_navigation" => esc_html__("Items list navigation", "codeweber"),
      "items_list" => esc_html__("Schedule list", "codeweber"),
   ];

   $args = [
      "label" => esc_html__("Work Schedule", "codeweber"),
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
      "show_admin_column" => true,
      "show_in_rest" => true,
      "show_tagcloud" => false,
      "rest_base" => "vacancy_schedule",
      "rest_controller_class" => "WP_REST_Terms_Controller",
      "rest_namespace" => "wp/v2",
      "show_in_quick_edit" => true,
      "sort" => true,
      "show_in_graphql" => false,
   ];

   register_taxonomy("vacancy_schedule", ["vacancies"], $args);
}

add_action('init', 'cptui_register_my_taxes_vacancy_schedule');

// Enable classic editor for Vacancies
function enable_classic_editor_for_vacancies($use_block_editor, $post_type)
{
   if ($post_type === 'vacancies') {
      return false;
   }
   return $use_block_editor;
}
add_filter('use_block_editor_for_post_type', 'enable_classic_editor_for_vacancies', 10, 2);

function disable_gutenberg_for_vacancies($can_edit, $post)
{
   if (empty($post->ID)) {
      return $can_edit;
   }

   if ('vacancies' === get_post_type($post->ID)) {
      return false;
   }

   return $can_edit;
}
add_filter('gutenberg_can_edit_post_type', 'disable_gutenberg_for_vacancies', 10, 2);
add_filter('use_block_editor_for_post', 'disable_gutenberg_for_vacancies', 10, 2);

// Connect classic editor
function add_classic_editor_support()
{
   add_filter('user_can_richedit', function ($can) {
      global $post;
      if ($post && $post->post_type === 'vacancies') {
         return true;
      }
      return $can;
   });
}
add_action('admin_init', 'add_classic_editor_support');

// Meta boxes for vacancies
function vacancies_meta_boxes()
{
   add_meta_box(
      'vacancy_basic_info',
      __('Basic Vacancy Information', 'codeweber'),
      'vacancy_basic_info_callback',
      'vacancies',
      'normal',
      'high'
   );

   add_meta_box(
      'vacancy_content',
      __('Vacancy Content', 'codeweber'),
      'vacancy_content_callback',
      'vacancies',
      'normal',
      'high'
   );

   add_meta_box(
      'vacancy_attributes',
      __('Vacancy Attributes', 'codeweber'),
      'vacancy_attributes_callback',
      'vacancies',
      'normal',
      'default'
   );

   add_meta_box(
      'vacancy_pdf',
      __('Vacancy PDF File', 'codeweber'),
      'vacancy_pdf_callback',
      'vacancies',
      'side',
      'default'
   );

   add_meta_box(
      'vacancy_status',
      __('Vacancy Status', 'codeweber'),
      'vacancy_status_callback',
      'vacancies',
      'side',
      'high'
   );

   if ( post_type_exists( 'offices' ) ) {
      add_meta_box(
         'vacancy_office',
         __('Office', 'codeweber'),
         'vacancy_office_callback',
         'vacancies',
         'side',
         'default'
      );
   }

   add_meta_box(
      'vacancy_map',
      __('Yandex Map Location', 'codeweber'),
      'vacancy_map_callback',
      'vacancies',
      'normal',
      'default'
   );

   add_meta_box(
      'vacancy_elements_toggle',
      __('Enable/disable elements', 'codeweber'),
      'vacancy_elements_toggle_callback',
      'vacancies',
      'normal',
      'default'
   );
}
add_action('add_meta_boxes', 'vacancies_meta_boxes');

// Remove standard taxonomy meta boxes from sidebar — selection only in "Vacancy Attributes"
function vacancy_remove_taxonomy_meta_boxes() {
   remove_meta_box('vacancy_typediv', 'vacancies', 'side');
   remove_meta_box('vacancy_schedulediv', 'vacancies', 'side');
}
add_action('add_meta_boxes', 'vacancy_remove_taxonomy_meta_boxes', 20);

// Callback for basic information
function vacancy_basic_info_callback($post)
{
   // Include plugin activity check function if we are in admin
   if (!function_exists('is_plugin_active') && is_admin()) {
      require_once ABSPATH . 'wp-admin/includes/plugin.php';
   }
   
   wp_nonce_field('vacancy_save_data', 'vacancy_nonce');

   $company = get_post_meta($post->ID, '_vacancy_company', true);
   $location = get_post_meta($post->ID, '_vacancy_location', true);
   $email = get_post_meta($post->ID, '_vacancy_email', true);
   $apply_url = get_post_meta($post->ID, '_vacancy_apply_url', true);
   $salary = get_post_meta($post->ID, '_vacancy_salary', true);
   $linkedin_url = get_post_meta($post->ID, '_vacancy_linkedin_url', true); // New LinkedIn field
   $cf7_form_id = get_post_meta($post->ID, '_vacancy_cf7_form_id', true); // Field for CF7 form selection
   $codeweber_form_id = get_post_meta($post->ID, '_vacancy_codeweber_form_id', true); // Field for codeweber_form selection

?>
   <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
      <div>
         <label for="vacancy_company" style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php _e('Company', 'codeweber'); ?>
         </label>
         <input type="text" id="vacancy_company" name="vacancy_company" value="<?php echo esc_attr($company); ?>"
            style="width: 100%; padding: 8px;" placeholder="Horizons Corporate Advisory">
      </div>

      <div>
         <label for="vacancy_location" style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php _e('Location', 'codeweber'); ?>
         </label>
         <input type="text" id="vacancy_location" name="vacancy_location" value="<?php echo esc_attr($location); ?>"
            style="width: 100%; padding: 8px;" placeholder="Shanghai">
      </div>

      <div>
         <label for="vacancy_salary" style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php _e('Salary', 'codeweber'); ?>
         </label>
         <input type="text" id="vacancy_salary" name="vacancy_salary" value="<?php echo esc_attr($salary); ?>"
            style="width: 100%; padding: 8px;" placeholder="€50,000 - €70,000 per year">
      </div>

      <div>
         <label for="vacancy_email" style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php _e('Application Email', 'codeweber'); ?>
         </label>
         <input type="email" id="vacancy_email" name="vacancy_email" value="<?php echo esc_attr($email); ?>"
            style="width: 100%; padding: 8px;" placeholder="careers@horizons-advisory.com">
      </div>

      <div>
         <label for="vacancy_apply_url" style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php _e('Application URL', 'codeweber'); ?>
         </label>
         <input type="url" id="vacancy_apply_url" name="vacancy_apply_url" value="<?php echo esc_attr($apply_url); ?>"
            style="width: 100%; padding: 8px;" placeholder="https://...">
      </div>

      <div>
         <label for="vacancy_linkedin_url" style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php _e('LinkedIn URL', 'codeweber'); ?>
         </label>
         <input type="url" id="vacancy_linkedin_url" name="vacancy_linkedin_url" value="<?php echo esc_attr($linkedin_url); ?>"
            style="width: 100%; padding: 8px;" placeholder="https://linkedin.com/...">
      </div>

      <div>
         <label for="vacancy_cf7_form_id" style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php _e('Contact Form 7', 'codeweber'); ?>
         </label>
         <?php
         // Check if CF7 plugin is activated
         $cf7_plugin_active = false;
         if (function_exists('is_plugin_active')) {
            $cf7_plugin_active = is_plugin_active('contact-form-7/wp-contact-form-7.php');
         } else {
            // If function is not available, check through class
            $cf7_plugin_active = class_exists('WPCF7_ContactForm');
         }
         
         // Get CF7 forms list only if plugin is activated
         $cf7_forms = [];
         if ($cf7_plugin_active && class_exists('WPCF7_ContactForm')) {
            $cf7_posts = get_posts(array(
               'post_type' => 'wpcf7_contact_form',
               'posts_per_page' => -1,
               'orderby' => 'title',
               'order' => 'ASC'
            ));
            foreach ($cf7_posts as $cf7_post) {
               $cf7_forms[$cf7_post->ID] = $cf7_post->post_title;
            }
         }
         ?>
         <?php if ($cf7_plugin_active): ?>
            <select id="vacancy_cf7_form_id" name="vacancy_cf7_form_id" style="width: 100%; padding: 8px;">
               <option value=""><?php _e('— Select Form —', 'codeweber'); ?></option>
               <?php foreach ($cf7_forms as $form_id => $form_title): ?>
                  <option value="<?php echo esc_attr($form_id); ?>" <?php selected($cf7_form_id, $form_id); ?>>
                     <?php echo esc_html($form_title); ?>
                  </option>
               <?php endforeach; ?>
            </select>
            <?php if (empty($cf7_forms)): ?>
               <p style="margin-top: 5px; color: #666; font-size: 12px;">
                  <?php _e('No Contact Form 7 forms found. Please create a form first.', 'codeweber'); ?>
               </p>
            <?php endif; ?>
         <?php else: ?>
            <p style="margin-top: 5px; color: #666; font-size: 12px;">
               <?php _e('Contact Form 7 plugin is not active. Please activate the plugin to use this feature.', 'codeweber'); ?>
            </p>
         <?php endif; ?>
      </div>

      <div>
         <label for="vacancy_codeweber_form_id" style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php _e('CodeWeber Form', 'codeweber'); ?>
         </label>
         <?php
         // Get list of published codeweber_form forms
         $codeweber_forms = [];
         $codeweber_posts = get_posts(array(
            'post_type' => 'codeweber_form',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
         ));
         foreach ($codeweber_posts as $codeweber_post) {
            $codeweber_forms[$codeweber_post->ID] = $codeweber_post->post_title;
         }
         ?>
         <select id="vacancy_codeweber_form_id" name="vacancy_codeweber_form_id" style="width: 100%; padding: 8px;">
            <option value=""><?php _e('— Select Form —', 'codeweber'); ?></option>
            <?php foreach ($codeweber_forms as $form_id => $form_title): ?>
               <option value="<?php echo esc_attr($form_id); ?>" <?php selected($codeweber_form_id, $form_id); ?>>
                  <?php echo esc_html($form_title); ?>
               </option>
            <?php endforeach; ?>
         </select>
         <?php if (empty($codeweber_forms)): ?>
            <p style="margin-top: 5px; color: #666; font-size: 12px;">
               <?php _e('No published CodeWeber forms found. Please create and publish a form first.', 'codeweber'); ?>
            </p>
         <?php endif; ?>
      </div>
   </div>
<?php
}

// Callback for vacancy content
function vacancy_content_callback($post)
{
   $introduction = get_post_meta($post->ID, '_vacancy_introduction', true);
   $additional_info = get_post_meta($post->ID, '_vacancy_additional_info', true);

   $responsibilities = get_post_meta($post->ID, '_vacancy_responsibilities', true);
   $requirements = get_post_meta($post->ID, '_vacancy_requirements', true);

   if (!is_array($responsibilities)) $responsibilities = [''];
   if (!is_array($requirements)) $requirements = [''];

?>
   <div style="margin-bottom: 20px;">
      <label for="vacancy_introduction" style="display: block; margin-bottom: 5px; font-weight: bold;">
         <?php _e('Introduction / Short Description', 'codeweber'); ?>
      </label>
      <?php
      wp_editor($introduction, 'vacancy_introduction', [
         'textarea_name' => 'vacancy_introduction',
         'textarea_rows' => 5,
         'media_buttons' => false,
         'teeny' => true
      ]);
      ?>
   </div>

   <div style="margin-bottom: 20px;">
      <h3><?php _e('Responsibilities', 'codeweber'); ?></h3>
      <div id="responsibilities-container">
         <?php foreach ($responsibilities as $index => $responsibility): ?>
            <div class="responsibility-item" style="margin-bottom: 10px;">
               <textarea name="vacancy_responsibilities[]"
                  placeholder="<?php _e('Enter responsibility...', 'codeweber'); ?>"
                  style="width: 100%; padding: 8px; min-height: 60px;"><?php echo esc_textarea($responsibility); ?></textarea>
               <button type="button" class="button remove-responsibility" style="margin-top: 5px;"><?php _e('Remove', 'codeweber'); ?></button>
            </div>
         <?php endforeach; ?>
      </div>
      <button type="button" id="add-responsibility" class="button"><?php _e('Add Responsibility', 'codeweber'); ?></button>
   </div>

   <div style="margin-bottom: 20px;">
      <h3><?php _e('Requirements', 'codeweber'); ?></h3>
      <div id="requirements-container">
         <?php foreach ($requirements as $index => $requirement): ?>
            <div class="requirement-item" style="margin-bottom: 10px;">
               <textarea name="vacancy_requirements[]"
                  placeholder="<?php _e('Enter requirement...', 'codeweber'); ?>"
                  style="width: 100%; padding: 8px; min-height: 60px;"><?php echo esc_textarea($requirement); ?></textarea>
               <button type="button" class="button remove-requirement" style="margin-top: 5px;"><?php _e('Remove', 'codeweber'); ?></button>
            </div>
         <?php endforeach; ?>
      </div>
      <button type="button" id="add-requirement" class="button"><?php _e('Add Requirement', 'codeweber'); ?></button>
   </div>

   <div>
      <label for="vacancy_additional_info" style="display: block; margin-bottom: 5px; font-weight: bold;">
         <?php _e('Additional Information', 'codeweber'); ?>
      </label>
      <?php
      wp_editor($additional_info, 'vacancy_additional_info', [
         'textarea_name' => 'vacancy_additional_info',
         'textarea_rows' => 5,
         'media_buttons' => false,
         'teeny' => true
      ]);
      ?>
   </div>

   <script>
      jQuery(document).ready(function($) {
         $('#add-responsibility').click(function() {
            var newItem = $('<div class="responsibility-item" style="margin-bottom: 10px;">' +
               '<textarea name="vacancy_responsibilities[]" placeholder="<?php _e('Enter responsibility...', 'codeweber'); ?>"' +
               ' style="width: 100%; padding: 8px; min-height: 60px;"></textarea>' +
               '<button type="button" class="button remove-responsibility" style="margin-top: 5px;"><?php _e('Remove', 'codeweber'); ?></button>' +
               '</div>');
            $('#responsibilities-container').append(newItem);
         });

         $('#add-requirement').click(function() {
            var newItem = $('<div class="requirement-item" style="margin-bottom: 10px;">' +
               '<textarea name="vacancy_requirements[]" placeholder="<?php _e('Enter requirement...', 'codeweber'); ?>"' +
               ' style="width: 100%; padding: 8px; min-height: 60px;"></textarea>' +
               '<button type="button" class="button remove-requirement" style="margin-top: 5px;"><?php _e('Remove', 'codeweber'); ?></button>' +
               '</div>');
            $('#requirements-container').append(newItem);
         });

         $(document).on('click', '.remove-responsibility, .remove-requirement', function() {
            if ($(this).closest('.responsibility-item, .requirement-item').siblings().length > 0) {
               $(this).closest('.responsibility-item, .requirement-item').remove();
            }
         });
      });
   </script>
<?php
}

// Callback for vacancy attributes
function vacancy_attributes_callback($post)
{
   $experience = get_post_meta($post->ID, '_vacancy_experience', true);
   $education = get_post_meta($post->ID, '_vacancy_education', true);
   $languages = get_post_meta($post->ID, '_vacancy_languages', true);
   $skills = get_post_meta($post->ID, '_vacancy_skills', true);

   if (!is_array($languages)) $languages = [''];
   if (!is_array($skills)) $skills = [''];

   $taxonomies = get_object_taxonomies('vacancies', 'objects');
   $type_terms = [];
   $schedule_terms = [];
   if (isset($taxonomies['vacancy_type'])) {
      $type_terms = get_terms(array('taxonomy' => 'vacancy_type', 'hide_empty' => false));
   }
   if (isset($taxonomies['vacancy_schedule'])) {
      $schedule_terms = get_terms(array('taxonomy' => 'vacancy_schedule', 'hide_empty' => false));
   }
   $current_type = wp_get_object_terms($post->ID, 'vacancy_type');
   $current_schedule = wp_get_object_terms($post->ID, 'vacancy_schedule');
   $current_type_id = !empty($current_type) && !is_wp_error($current_type) ? (int) $current_type[0]->term_id : 0;
   $current_schedule_id = !empty($current_schedule) && !is_wp_error($current_schedule) ? (int) $current_schedule[0]->term_id : 0;
?>
   <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
      <?php if (!empty($type_terms) && !is_wp_error($type_terms)) : ?>
      <div>
         <label for="vacancy_tax_type" style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php echo esc_html($taxonomies['vacancy_type']->labels->singular_name); ?>
         </label>
         <select id="vacancy_tax_type" name="tax_input[vacancy_type][]" style="width: 100%; padding: 8px;">
            <option value=""><?php _e('Select type', 'codeweber'); ?></option>
            <?php foreach ($type_terms as $term) : ?>
               <option value="<?php echo esc_attr($term->term_id); ?>" <?php selected($current_type_id, $term->term_id); ?>><?php echo esc_html($term->name); ?></option>
            <?php endforeach; ?>
         </select>
      </div>
      <?php endif; ?>

      <?php if (!empty($schedule_terms) && !is_wp_error($schedule_terms)) : ?>
      <div>
         <label for="vacancy_tax_schedule" style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php echo esc_html($taxonomies['vacancy_schedule']->labels->singular_name); ?>
         </label>
         <select id="vacancy_tax_schedule" name="tax_input[vacancy_schedule][]" style="width: 100%; padding: 8px;">
            <option value=""><?php _e('Select schedule', 'codeweber'); ?></option>
            <?php foreach ($schedule_terms as $term) : ?>
               <option value="<?php echo esc_attr($term->term_id); ?>" <?php selected($current_schedule_id, $term->term_id); ?>><?php echo esc_html($term->name); ?></option>
            <?php endforeach; ?>
         </select>
      </div>
      <?php endif; ?>

      <div>
         <label for="vacancy_experience" style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php _e('Work Experience', 'codeweber'); ?>
         </label>
         <input type="text" id="vacancy_experience" name="vacancy_experience" value="<?php echo esc_attr($experience); ?>"
            style="width: 100%; padding: 8px;" placeholder="1–3 years">
      </div>

      <div>
         <label for="vacancy_education" style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php _e('Education / Qualification', 'codeweber'); ?>
         </label>
         <textarea id="vacancy_education" name="vacancy_education"
            style="width: 100%; padding: 8px; min-height: 60px;"
            placeholder="University degree..."><?php echo esc_textarea($education); ?></textarea>
      </div>

      <div>
         <label style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php _e('Languages', 'codeweber'); ?>
         </label>
         <div id="languages-container">
            <?php foreach ($languages as $index => $language): ?>
               <div class="language-item" style="margin-bottom: 5px;">
                  <input type="text" name="vacancy_languages[]" value="<?php echo esc_attr($language); ?>"
                     placeholder="Chinese (native)" style="width: 100%; padding: 8px;">
               </div>
            <?php endforeach; ?>
         </div>
         <button type="button" id="add-language" class="button" style="margin-top: 5px;"><?php _e('Add Language', 'codeweber'); ?></button>
      </div>

      <div style="grid-column: 1 / -1;">
         <label style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php _e('Skills', 'codeweber'); ?>
         </label>
         <div id="skills-container">
            <?php foreach ($skills as $index => $skill): ?>
               <div class="skill-item" style="margin-bottom: 5px;">
                  <input type="text" name="vacancy_skills[]" value="<?php echo esc_attr($skill); ?>"
                     placeholder="Microsoft Excel" style="width: 100%; padding: 8px;">
               </div>
            <?php endforeach; ?>
         </div>
         <button type="button" id="add-skill" class="button" style="margin-top: 5px;"><?php _e('Add Skill', 'codeweber'); ?></button>
      </div>
   </div>

   <script>
      jQuery(document).ready(function($) {
         $('#add-language').click(function() {
            var newItem = $('<div class="language-item" style="margin-bottom: 5px;">' +
               '<input type="text" name="vacancy_languages[]" placeholder="<?php _e('Chinese (native)', 'codeweber'); ?>"' +
               ' style="width: 100%; padding: 8px;">' +
               '</div>');
            $('#languages-container').append(newItem);
         });

         $('#add-skill').click(function() {
            var newItem = $('<div class="skill-item" style="margin-bottom: 5px;">' +
               '<input type="text" name="vacancy_skills[]" placeholder="<?php _e('Microsoft Excel', 'codeweber'); ?>"' +
               ' style="width: 100%; padding: 8px;">' +
               '</div>');
            $('#skills-container').append(newItem);
         });
      });
   </script>
<?php
}

// Callback for PDF upload
function vacancy_pdf_callback($post)
{
   $pdf_id = get_post_meta($post->ID, '_vacancy_pdf', true);
   $pdf_url = $pdf_id ? wp_get_attachment_url($pdf_id) : '';
?>
   <div>
      <input type="hidden" id="vacancy_pdf_id" name="vacancy_pdf_id" value="<?php echo esc_attr($pdf_id); ?>">
      <input type="text" id="vacancy_pdf_url" value="<?php echo esc_url($pdf_url); ?>"
         style="width: 100%; margin-bottom: 10px;" readonly placeholder="<?php _e('No PDF selected', 'codeweber'); ?>">

      <button type="button" id="upload_pdf_button" class="button"><?php _e('Upload PDF', 'codeweber'); ?></button>
      <button type="button" id="remove_pdf_button" class="button" style="<?php echo empty($pdf_url) ? 'display: none;' : ''; ?>">
         <?php _e('Remove PDF', 'codeweber'); ?>
      </button>
   </div>

   <script>
      jQuery(document).ready(function($) {
         var frame;

         $('#upload_pdf_button').click(function(e) {
            e.preventDefault();

            if (frame) {
               frame.open();
               return;
            }

            frame = wp.media({
               title: '<?php _e('Select PDF File', 'codeweber'); ?>',
               button: {
                  text: '<?php _e('Use this PDF', 'codeweber'); ?>'
               },
               multiple: false,
               library: {
                  type: 'application/pdf'
               }
            });

            frame.on('select', function() {
               var attachment = frame.state().get('selection').first().toJSON();
               $('#vacancy_pdf_id').val(attachment.id);
               $('#vacancy_pdf_url').val(attachment.url);
               $('#remove_pdf_button').show();
            });

            frame.open();
         });

         $('#remove_pdf_button').click(function() {
            $('#vacancy_pdf_id').val('');
            $('#vacancy_pdf_url').val('');
            $(this).hide();
         });
      });
   </script>
<?php
}

// Callback for vacancy status
/**
 * Callback for office selection metabox on vacancy
 */
function vacancy_office_callback($post)
{
   $selected_office_id = get_post_meta($post->ID, '_vacancy_office', true);

   $offices = get_posts(array(
      'post_type'      => 'offices',
      'post_status'    => 'publish',
      'posts_per_page' => -1,
      'orderby'        => 'title',
      'order'          => 'ASC',
   ));
?>
   <div>
      <select id="vacancy_office" name="vacancy_office" style="width: 100%; padding: 6px;">
         <option value=""><?php echo esc_html__('— Select Office —', 'codeweber'); ?></option>
         <?php foreach ($offices as $office) :
            $town_terms = wp_get_post_terms($office->ID, 'towns', array('fields' => 'names'));
            $city = (!empty($town_terms) && !is_wp_error($town_terms)) ? ' (' . $town_terms[0] . ')' : '';
         ?>
            <option value="<?php echo esc_attr($office->ID); ?>" <?php selected($selected_office_id, $office->ID); ?>>
               <?php echo esc_html(get_the_title($office->ID) . $city); ?>
            </option>
         <?php endforeach; ?>
      </select>
      <?php if (empty($offices)) : ?>
         <p style="margin-top: 5px; color: #666; font-size: 12px;">
            <?php echo esc_html__('No offices found.', 'codeweber'); ?>
         </p>
      <?php endif; ?>
   </div>
<?php
}

function vacancy_status_callback($post)
{
   $status = get_post_meta($post->ID, '_vacancy_status', true);
   $publish_date = get_the_date('Y-m-d', $post->ID);
?>
   <div>
      <label for="vacancy_status" style="display: block; margin-bottom: 5px; font-weight: bold;">
         <?php _e('Vacancy Status', 'codeweber'); ?>
      </label>
      <select id="vacancy_status" name="vacancy_status" style="width: 100%; padding: 8px; margin-bottom: 15px;">
         <option value="open" <?php selected($status, 'open'); ?>><?php _e('Open', 'codeweber'); ?></option>
         <option value="closed" <?php selected($status, 'closed'); ?>><?php _e('Closed', 'codeweber'); ?></option>
      </select>

      <label for="vacancy_publish_date" style="display: block; margin-bottom: 5px; font-weight: bold;">
         <?php _e('Publish Date', 'codeweber'); ?>
      </label>
      <input type="date" id="vacancy_publish_date" value="<?php echo esc_attr($publish_date); ?>"
         style="width: 100%; padding: 8px;" readonly>
      <p style="font-size: 12px; color: #666; margin-top: 5px;">
         <?php _e('Use WordPress publish date', 'codeweber'); ?>
      </p>
   </div>
<?php
}

// Callback for Yandex map
function vacancy_map_callback($post)
{
   global $opt_name;
   $yandex_api_key = class_exists('Redux') ? Redux::get_option($opt_name, 'yandexapi') : '';
   $show_map = get_post_meta($post->ID, '_vacancy_show_map', true);

   $latitude = get_post_meta($post->ID, '_vacancy_latitude', true);
   $longitude = get_post_meta($post->ID, '_vacancy_longitude', true);
   $zoom = get_post_meta($post->ID, '_vacancy_zoom', true);
   $address = get_post_meta($post->ID, '_vacancy_yandex_address', true);

   if (empty($latitude)) $latitude = '55.7558';
   if (empty($longitude)) $longitude = '37.6173';
   if (empty($zoom)) $zoom = '15';

?>
   <?php if ($show_map !== '1') : ?>
   <p style="font-size: 13px; color: #856404; background: #fff3cd; padding: 10px; border-radius: 4px; margin-bottom: 15px;">
      <?php _e('Map is disabled for this vacancy. Enable "Show map on frontend" in the "Enable/disable elements" block to display the map here and on the frontend.', 'codeweber'); ?>
   </p>
   <?php else : ?>
   <div style="margin-bottom: 15px;">
      <label style="display: block; margin-bottom: 5px; font-weight: bold;">
         <?php echo esc_html__('Map', 'codeweber'); ?>
      </label>
      <?php if (!empty($yandex_api_key)) : ?>
      <div style="position:relative;margin-bottom:12px;">
         <input type="text" id="vacancy-map-search" placeholder="<?php esc_attr_e( 'Search address...', 'codeweber' ); ?>"
            style="width:100%;padding:8px;border:1px solid #8c8f94;border-radius:4px;box-sizing:border-box;">
      </div>
      <?php endif; ?>
      <div id="vacancy-yandex-map" style="width: 100%; height: 400px; margin-bottom: 15px;"></div>

      <?php if (!empty($yandex_api_key)) : ?>
         <script src="https://api-maps.yandex.ru/v3/?apikey=<?php echo esc_attr($yandex_api_key); ?>&lang=ru_RU"></script>
         <script>
         (function() {
            var apiKey = '<?php echo esc_js($yandex_api_key); ?>';
            var geocodeUrl = 'https://geocode-maps.yandex.ru/1.x/?apikey=' + encodeURIComponent(apiKey) + '&format=json&lang=ru_RU';
            ymaps3.ready.then(function() {
               var YMap = ymaps3.YMap, YMapDefaultSchemeLayer = ymaps3.YMapDefaultSchemeLayer,
                   YMapDefaultFeaturesLayer = ymaps3.YMapDefaultFeaturesLayer,
                   YMapMarker = ymaps3.YMapMarker, YMapListener = ymaps3.YMapListener;

               var latField     = document.getElementById('vacancy_latitude');
               var lngField     = document.getElementById('vacancy_longitude');
               var zoomField    = document.getElementById('vacancy_zoom');
               var addressField = document.getElementById('vacancy_yandex_address');
               var searchInput  = document.getElementById('vacancy-map-search');

               var lat = parseFloat(latField && latField.value ? latField.value : '55.7558') || 55.7558;
               var lng = parseFloat(lngField && lngField.value ? lngField.value : '37.6173') || 37.6173;
               var zoom = parseInt(zoomField && zoomField.value ? zoomField.value : '15') || 15;

               var map = new YMap(document.getElementById('vacancy-yandex-map'), {
                  location: { center: [lng, lat], zoom: zoom }
               });
               map.addChild(new YMapDefaultSchemeLayer());
               map.addChild(new YMapDefaultFeaturesLayer());

               var el = document.createElement('div');
               el.style.cssText = 'cursor:grab;width:28px;height:28px;transform:translate(-50%,-100%)';
               el.innerHTML = '<svg viewBox="0 0 24 24" fill="#d63638" xmlns="http://www.w3.org/2000/svg"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>';

               var marker = new YMapMarker({
                  coordinates: [lng, lat],
                  draggable: true,
                  onDragEnd: function(coords) { syncFields(coords[1], coords[0]); }
               }, el);
               map.addChild(marker);

               map.addChild(new YMapListener({
                  onClick: function(obj, event) {
                     var coords = event && event.coordinates ? event.coordinates : null;
                     if (!coords) return;
                     marker.update({ coordinates: coords });
                     syncFields(coords[1], coords[0]);
                  }
               }));

               map.addChild(new YMapListener({
                  onActionEnd: function() {
                     if (zoomField) { zoomField.value = Math.round(map.zoom); }
                  }
               }));

               function syncFields(latVal, lngVal) {
                  if (latField)     { latField.value = latVal.toFixed(6); }
                  if (lngField)     { lngField.value = lngVal.toFixed(6); }
                  if (zoomField)    { zoomField.value = Math.round(map.zoom); }
                  if (addressField) {
                     fetch('https://geocode-maps.yandex.ru/1.x/?apikey=' + encodeURIComponent(apiKey) + '&format=json&geocode=' + lngVal + ',' + latVal + '&results=1&lang=ru_RU')
                        .then(function(r) { return r.json(); })
                        .then(function(d) {
                           var fm = d.response && d.response.GeoObjectCollection && d.response.GeoObjectCollection.featureMember;
                           if (fm && fm.length) { addressField.value = fm[0].GeoObject.metaDataProperty.GeocoderMetaData.text; }
                        });
                  }
               }

               function geocodeAndMove(query) {
                  if (!query) return;
                  fetch(geocodeUrl + '&geocode=' + encodeURIComponent(query) + '&results=1')
                     .then(function(r) { return r.json(); })
                     .then(function(d) {
                        var fm = d.response && d.response.GeoObjectCollection && d.response.GeoObjectCollection.featureMember;
                        if (!fm || !fm.length) return;
                        var pos = fm[0].GeoObject.Point.pos.split(' ');
                        var fLng = parseFloat(pos[0]), fLat = parseFloat(pos[1]);
                        if (isNaN(fLat) || isNaN(fLng)) return;
                        marker.update({ coordinates: [fLng, fLat] });
                        map.update({ location: { center: [fLng, fLat], zoom: 15 } });
                        syncFields(fLat, fLng);
                     }).catch(function() {});
               }

               function initSuggest(input) {
                  var wrap = input.parentNode;
                  var drop = document.createElement('div');
                  drop.style.cssText = 'display:none;position:absolute;z-index:99999;left:0;right:0;top:100%;background:#fff;border:1px solid #c3c4c7;border-top:none;border-radius:0 0 4px 4px;box-shadow:0 4px 8px rgba(0,0,0,.12);max-height:220px;overflow-y:auto;font-size:13px;';
                  wrap.appendChild(drop);
                  var timer, active = -1;
                  function hide() { drop.style.display = 'none'; active = -1; }
                  function hl(i) { active = i; Array.from(drop.children).forEach(function(c,j){c.style.background=j===i?'#f0f7ff':'';});}
                  function pick(t, s) { input.value = t + (s ? ', '+s : ''); hide(); geocodeAndMove(input.value); }
                  function esc(s) { return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
                  input.addEventListener('input', function() {
                     clearTimeout(timer);
                     var q = input.value.trim();
                     if (q.length < 2) { hide(); return; }
                     timer = setTimeout(function() {
                        ymaps3.suggest({ text: q, lang: 'ru_RU', results: 5 })
                           .then(function(items) {
                              drop.innerHTML = '';
                              items = (items || []).filter(function(r) { return r.title && r.title.text; });
                              if (!items.length) { hide(); return; }
                              items.forEach(function(r, i) {
                                 var t = r.title.text, s = r.subtitle && r.subtitle.text ? r.subtitle.text : '';
                                 var div = document.createElement('div');
                                 div.style.cssText = 'padding:7px 12px;cursor:pointer;border-bottom:1px solid #f0f0f1;line-height:1.3;';
                                 div.innerHTML = '<span style="font-weight:600">'+esc(t)+'</span>'+(s?'<br><span style="color:#777;font-size:12px">'+esc(s)+'</span>':'');
                                 div.addEventListener('mousedown', function(e) { e.preventDefault(); pick(t, s); });
                                 div.addEventListener('mouseover', function() { hl(i); });
                                 drop.appendChild(div);
                              });
                              drop.style.display = 'block';
                           }).catch(function() {});
                     }, 250);
                  });
                  input.addEventListener('keydown', function(e) {
                     if (e.key === 'ArrowDown') { e.preventDefault(); hl(Math.min(active+1, drop.children.length-1)); }
                     else if (e.key === 'ArrowUp') { e.preventDefault(); hl(Math.max(active-1, 0)); }
                     else if (e.key === 'Enter') {
                        e.preventDefault();
                        if (active >= 0 && drop.children[active]) drop.children[active].dispatchEvent(new MouseEvent('mousedown',{bubbles:true}));
                        else geocodeAndMove(input.value.trim());
                        hide();
                     } else if (e.key === 'Escape') { hide(); }
                  });
                  input.addEventListener('blur', function() { setTimeout(hide, 200); });
               }

               if (searchInput) initSuggest(searchInput);
            });
         })();
         </script>
      <?php else : ?>
         <p style="color: #d32f2f; background: #ffebee; padding: 10px; border-radius: 4px;">
            <?php _e('Yandex API key is not set. Please configure it in Theme Options > API > Yandex API Key.', 'codeweber'); ?>
         </p>
      <?php endif; ?>
   </div>
   <?php endif; ?>

   <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
      <div>
         <label for="vacancy_latitude" style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php echo esc_html__('Latitude', 'codeweber'); ?>
         </label>
         <input type="number" step="any" id="vacancy_latitude" name="vacancy_latitude" value="<?php echo esc_attr($latitude); ?>" style="width: 100%; padding: 8px;" placeholder="55.7558">
      </div>

      <div>
         <label for="vacancy_longitude" style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php echo esc_html__('Longitude', 'codeweber'); ?>
         </label>
         <input type="number" step="any" id="vacancy_longitude" name="vacancy_longitude" value="<?php echo esc_attr($longitude); ?>" style="width: 100%; padding: 8px;" placeholder="37.6173">
      </div>

      <div>
         <label for="vacancy_zoom" style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php echo esc_html__('Zoom', 'codeweber'); ?>
         </label>
         <input type="number" step="1" min="1" max="19" id="vacancy_zoom" name="vacancy_zoom" value="<?php echo esc_attr($zoom); ?>" style="width: 100%; padding: 8px;" placeholder="15">
      </div>

      <div>
         <label for="vacancy_yandex_address" style="display: block; margin-bottom: 5px; font-weight: bold;">
            <?php echo esc_html__('Address (from map)', 'codeweber'); ?>
         </label>
         <input type="text" id="vacancy_yandex_address" name="vacancy_yandex_address" value="<?php echo esc_attr($address); ?>" style="width: 100%; padding: 8px;" readonly>
         <p style="font-size: 12px; color: #666; margin-top: 5px;">
            <?php _e('Address is automatically detected when you click on the map', 'codeweber'); ?>
         </p>
      </div>

   </div>
<?php
}

// Callback for "Enable/disable elements" metabox (Single vacancy)
function vacancy_elements_toggle_callback($post)
{
   $show_map = get_post_meta($post->ID, '_vacancy_show_map', true);
   $sidebar_hide_author = get_post_meta($post->ID, '_vacancy_sidebar_hide_author', true);
   $sidebar_disable_image = get_post_meta($post->ID, '_vacancy_sidebar_disable_image', true);
?>
   <div class="vacancy-elements-toggle" style="display: flex; flex-direction: column; gap: 12px;">
      <div style="padding: 12px; background: #f5f5f5; border-radius: 4px;">
         <label for="vacancy_show_map" style="display: flex; align-items: center; cursor: pointer;">
            <input type="checkbox" id="vacancy_show_map" name="vacancy_show_map" value="1" <?php checked($show_map, '1'); ?> style="margin-right: 10px;">
            <strong><?php echo esc_html__('Show map on frontend', 'codeweber'); ?></strong>
         </label>
         <p style="font-size: 12px; color: #666; margin: 5px 0 0 24px;">
            <?php _e('If disabled, the map is not displayed on the frontend and in the admin (in this vacancy\'s map block).', 'codeweber'); ?>
         </p>
      </div>
      <div style="padding: 12px; background: #f5f5f5; border-radius: 4px;">
         <label for="vacancy_sidebar_hide_author" style="display: flex; align-items: center; cursor: pointer;">
            <input type="checkbox" id="vacancy_sidebar_hide_author" name="vacancy_sidebar_hide_author" value="1" <?php checked($sidebar_hide_author, '1'); ?> style="margin-right: 10px;">
            <strong><?php echo esc_html__('Hide Author in sidebar on frontend', 'codeweber'); ?></strong>
         </label>
         <p style="font-size: 12px; color: #666; margin: 5px 0 0 24px;">
            <?php _e('When enabled, the author block is hidden in the vacancy sidebar on the frontend.', 'codeweber'); ?>
         </p>
      </div>
      <div style="padding: 12px; background: #f5f5f5; border-radius: 4px;">
         <label for="vacancy_sidebar_disable_image" style="display: flex; align-items: center; cursor: pointer;">
            <input type="checkbox" id="vacancy_sidebar_disable_image" name="vacancy_sidebar_disable_image" value="1" <?php checked($sidebar_disable_image, '1'); ?> style="margin-right: 10px;">
            <strong><?php echo esc_html__('Disable image in sidebar', 'codeweber'); ?></strong>
         </label>
         <p style="font-size: 12px; color: #666; margin: 5px 0 0 24px;">
            <?php _e('When enabled, the sidebar image (vacancy thumbnail) is hidden on the frontend.', 'codeweber'); ?>
         </p>
      </div>
   </div>
<?php
}

// Save meta fields
function save_vacancy_meta($post_id)
{
   if (!isset($_POST['vacancy_nonce']) || !wp_verify_nonce($_POST['vacancy_nonce'], 'vacancy_save_data')) {
      return;
   }

   if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
      return;
   }

   if (!current_user_can('edit_post', $post_id)) {
      return;
   }

   if ('vacancies' !== $_POST['post_type']) {
      return;
   }

   // Basic fields
   $fields = [
      'vacancy_company',
      'vacancy_location',
      'vacancy_email',
      'vacancy_apply_url',
      'vacancy_salary',
      'vacancy_linkedin_url',
      'vacancy_telegram_url',
      'vacancy_whatsapp_url',
      'vacancy_introduction',
      'vacancy_additional_info',
      'vacancy_employment_type',
      'vacancy_experience',
      'vacancy_education',
      'vacancy_status',
      'vacancy_cf7_form_id',
      'vacancy_codeweber_form_id',
      'vacancy_latitude',
      'vacancy_longitude',
      'vacancy_zoom',
      'vacancy_yandex_address',
      'vacancy_show_map'
   ];

   foreach ($fields as $field) {
      if (isset($_POST[$field])) {
         // For form IDs use intval
         if ($field === 'vacancy_cf7_form_id' || $field === 'vacancy_codeweber_form_id') {
            $value = isset($_POST[$field]) && !empty($_POST[$field]) ? intval($_POST[$field]) : '';
            if ($value) {
               update_post_meta($post_id, '_' . $field, $value);
            } else {
               delete_post_meta($post_id, '_' . $field);
            }
         // For map coordinates use floatval
         } elseif ($field === 'vacancy_latitude' || $field === 'vacancy_longitude' || $field === 'vacancy_zoom') {
            $value = isset($_POST[$field]) && !empty($_POST[$field]) ? floatval($_POST[$field]) : '';
            if ($value !== '') {
               update_post_meta($post_id, '_' . $field, $value);
            } else {
               delete_post_meta($post_id, '_' . $field);
            }
         } else {
            update_post_meta($post_id, '_' . $field, sanitize_text_field($_POST[$field]));
         }
      }
   }

   // Arrays
   $array_fields = [
      'vacancy_responsibilities',
      'vacancy_requirements',
      'vacancy_languages',
      'vacancy_skills'
   ];

   foreach ($array_fields as $field) {
      if (isset($_POST[$field])) {
         $values = array_map('sanitize_textarea_field', $_POST[$field]);
         $values = array_filter($values);
         update_post_meta($post_id, '_' . $field, $values);
      }
   }

   // Save office + bidirectional sync _office_vacancies.
   if ( post_type_exists( 'offices' ) ) {
      $old_office_id = (int) get_post_meta( $post_id, '_vacancy_office', true );
      $new_office_id = ! empty( $_POST['vacancy_office'] ) ? intval( $_POST['vacancy_office'] ) : 0;

      if ( $new_office_id ) {
         update_post_meta( $post_id, '_vacancy_office', $new_office_id );
      } else {
         delete_post_meta( $post_id, '_vacancy_office' );
      }

      if ( $old_office_id !== $new_office_id ) {
         // Remove from old office's _office_vacancies list.
         if ( $old_office_id ) {
            $old_list = get_post_meta( $old_office_id, '_office_vacancies', true );
            if ( is_array( $old_list ) ) {
               $old_list = array_values( array_diff( $old_list, [ $post_id ] ) );
               update_post_meta( $old_office_id, '_office_vacancies', $old_list );
            }
         }
         // Add to new office's _office_vacancies list.
         if ( $new_office_id ) {
            $new_list = get_post_meta( $new_office_id, '_office_vacancies', true );
            if ( ! is_array( $new_list ) ) {
               $new_list = [];
            }
            if ( ! in_array( $post_id, $new_list, true ) ) {
               $new_list[] = $post_id;
               update_post_meta( $new_office_id, '_office_vacancies', $new_list );
            }
         }
      }
   }

   // Checkboxes from "Enable/disable elements" metabox
   update_post_meta($post_id, '_vacancy_sidebar_hide_author', isset($_POST['vacancy_sidebar_hide_author']) ? '1' : '');
   update_post_meta($post_id, '_vacancy_sidebar_disable_image', isset($_POST['vacancy_sidebar_disable_image']) ? '1' : '');

   // Map display checkbox
   if (isset($_POST['vacancy_show_map']) && $_POST['vacancy_show_map'] == '1') {
      update_post_meta($post_id, '_vacancy_show_map', '1');
   } else {
      delete_post_meta($post_id, '_vacancy_show_map');
   }

   // PDF file
   if (isset($_POST['vacancy_pdf_id'])) {
      update_post_meta($post_id, '_vacancy_pdf', intval($_POST['vacancy_pdf_id']));
   }

   // Taxonomies: "Vacancy Attributes" (Employment Type, Work Schedule)
   if (!empty($_POST['tax_input']) && is_array($_POST['tax_input'])) {
      foreach (array('vacancy_type', 'vacancy_schedule') as $tax) {
         if (!taxonomy_exists($tax)) {
            continue;
         }
         $terms = isset($_POST['tax_input'][$tax]) ? $_POST['tax_input'][$tax] : [];
         $terms = array_map('intval', (array) $terms);
         $terms = array_filter($terms);
         // One term per taxonomy (if two fields with same name - take first)
         $terms = array_slice(array_values($terms), 0, 1);
         wp_set_object_terms($post_id, $terms, $tax);
      }
   }
}
add_action('save_post', 'save_vacancy_meta');

// Include scripts for media uploader
function vacancy_admin_scripts()
{
   global $post_type;

   if ($post_type === 'vacancies') {
      wp_enqueue_media();
      wp_enqueue_script('jquery');
   }
}
add_action('admin_enqueue_scripts', 'vacancy_admin_scripts');

function get_vacancy_data_array($post_id = null)
{
   if (!$post_id) {
      global $post;
      $post_id = $post->ID;
   }

   if (get_post_type($post_id) !== 'vacancies') {
      return false;
   }

   $cf7_form_id = get_post_meta($post_id, '_vacancy_cf7_form_id', true);
   $cf7_form_id = !empty($cf7_form_id) ? intval($cf7_form_id) : '';
   
   $codeweber_form_id = get_post_meta($post_id, '_vacancy_codeweber_form_id', true);
   $codeweber_form_id = !empty($codeweber_form_id) ? intval($codeweber_form_id) : '';
   
   return [
      'company' => get_post_meta($post_id, '_vacancy_company', true),
      'cf7_form_id' => $cf7_form_id,
      'codeweber_form_id' => $codeweber_form_id,
      'location' => get_post_meta($post_id, '_vacancy_location', true),
      'email' => get_post_meta($post_id, '_vacancy_email', true),
      'apply_url' => get_post_meta($post_id, '_vacancy_apply_url', true),
      'salary' => get_post_meta($post_id, '_vacancy_salary', true),
      'linkedin_url' => get_post_meta($post_id, '_vacancy_linkedin_url', true),
      'introduction' => get_post_meta($post_id, '_vacancy_introduction', true),
      'additional_info' => get_post_meta($post_id, '_vacancy_additional_info', true),
      'employment_type' => get_post_meta($post_id, '_vacancy_employment_type', true),
      'experience' => get_post_meta($post_id, '_vacancy_experience', true),
      'education' => get_post_meta($post_id, '_vacancy_education', true),
      'status' => get_post_meta($post_id, '_vacancy_status', true),
      'responsibilities' => get_post_meta($post_id, '_vacancy_responsibilities', true),
      'requirements' => get_post_meta($post_id, '_vacancy_requirements', true),
      'languages' => get_post_meta($post_id, '_vacancy_languages', true),
      'skills' => get_post_meta($post_id, '_vacancy_skills', true),
      'pdf_url' => get_post_meta($post_id, '_vacancy_pdf', true) ? wp_get_attachment_url(get_post_meta($post_id, '_vacancy_pdf', true)) : '',
      'vacancy_types' => get_the_terms($post_id, 'vacancy_type'),
      'vacancy_schedules' => get_the_terms($post_id, 'vacancy_schedule'),
      // Map data
      'latitude' => get_post_meta($post_id, '_vacancy_latitude', true),
      'longitude' => get_post_meta($post_id, '_vacancy_longitude', true),
      'zoom' => get_post_meta($post_id, '_vacancy_zoom', true),
      'yandex_address' => get_post_meta($post_id, '_vacancy_yandex_address', true),
      'show_map' => get_post_meta($post_id, '_vacancy_show_map', true),
      'sidebar_hide_author' => get_post_meta($post_id, '_vacancy_sidebar_hide_author', true),
      'sidebar_disable_image' => get_post_meta($post_id, '_vacancy_sidebar_disable_image', true),
   ];
}

/**
 * REST API endpoint for getting vacancy PDF file URL for AJAX download
 */
function register_vacancy_download_endpoint() {
   register_rest_route('codeweber/v1', '/vacancies/(?P<id>\d+)/download-url', [
      'methods' => 'GET',
      'callback' => 'get_vacancy_download_url',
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
add_action('rest_api_init', 'register_vacancy_download_endpoint');

/**
 * Callback for getting vacancy PDF file URL
 * 
 * @param WP_REST_Request $request
 * @return WP_REST_Response|WP_Error
 */
function get_vacancy_download_url($request) {
   $post_id = $request->get_param('id');
   
   // Check that post exists and it's vacancies
   $post = get_post($post_id);
   if (!$post || $post->post_type !== 'vacancies') {
      return new WP_Error(
         'invalid_post',
         __('Vacancy not found', 'codeweber'),
         ['status' => 404]
      );
   }
   
   // Get PDF file attachment ID
   $pdf_id = get_post_meta($post_id, '_vacancy_pdf', true);
   
   if (empty($pdf_id)) {
      return new WP_Error(
         'no_file',
         __('PDF file not found for this vacancy', 'codeweber'),
         ['status' => 404]
      );
   }
   
   // Get file URL
   $file_url = wp_get_attachment_url($pdf_id);
   
   if (empty($file_url)) {
      return new WP_Error(
         'no_file',
         __('PDF file not found for this vacancy', 'codeweber'),
         ['status' => 404]
      );
   }
   
   // Get file name
   $file_name = basename(get_attached_file($pdf_id));
   if (empty($file_name)) {
      $file_name = 'vacancy-' . $post_id . '.pdf';
   }
   
   // Optional: download logging
   do_action('vacancy_downloaded', $post_id);
   
   return new WP_REST_Response([
      'success' => true,
      'file_url' => esc_url_raw($file_url),
      'file_name' => $file_name,
      'post_id' => $post_id
   ], 200);
}
// Settings page «Vacancies → Settings» and the built-in application form
require_once get_template_directory() . '/functions/admin/vacancies-settings.php';
require_once get_template_directory() . '/functions/vacancies/vacancy-application.php';
