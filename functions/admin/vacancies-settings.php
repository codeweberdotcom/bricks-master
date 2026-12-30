<?php
/**
 * Vacancies Settings Page
 *
 * Страница «Вакансии → Настройки».
 * Опция: codeweber_vacancies_settings
 * Согласия формы отклика синхронизируются в builtin_form_consents['resume'].
 *
 * Разделы:
 * - форма отклика (встроенная форма для вакансий без своей формы, файл резюме, e-mail для заявок);
 * - согласия формы отклика;
 * - виджет в сайдбаре архива вакансий (контактное лицо по подбору персонала и форма резюме).
 *
 * @package Codeweber
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---------------------------------------------------------------------------
// Menu
// ---------------------------------------------------------------------------

function codeweber_vacancies_settings_register_page(): void {
	add_submenu_page(
		'edit.php?post_type=vacancies',
		__( 'Vacancies Settings', 'codeweber' ),
		__( 'Settings', 'codeweber' ),
		'manage_options',
		'codeweber-vacancies-settings',
		'codeweber_vacancies_settings_render_page'
	);
}
add_action( 'admin_menu', 'codeweber_vacancies_settings_register_page' );

/**
 * Media library for the contact photo field.
 *
 * @param string $hook Admin page hook.
 */
function codeweber_vacancies_settings_enqueue( $hook ): void {
	if ( $hook !== 'vacancies_page_codeweber-vacancies-settings' ) {
		return;
	}
	wp_enqueue_media();
}
add_action( 'admin_enqueue_scripts', 'codeweber_vacancies_settings_enqueue' );

// ---------------------------------------------------------------------------
// Settings registration
// ---------------------------------------------------------------------------

function codeweber_vacancies_settings_register(): void {
	register_setting(
		'codeweber_vacancies_settings_group',
		'codeweber_vacancies_settings',
		[
			'sanitize_callback' => 'codeweber_vacancies_settings_sanitize',
			'default'           => [],
		]
	);

	$page = 'codeweber-vacancies-settings';

	// Section: Application form
	add_settings_section(
		'codeweber_vacancies_apply_form',
		__( 'Application Form', 'codeweber' ),
		static function () {
			echo '<p class="description">'
				. esc_html__( 'The built-in form is stored in the theme code and cannot be deleted. Applications are saved in Forms → Form Submissions with the type "Resume"; the vacancy name and the page are recorded in each application.', 'codeweber' )
				. '</p>';
		},
		$page
	);

	add_settings_field( 'apply_form', __( 'Built-in application form', 'codeweber' ), 'codeweber_vacancies_field_apply_form', $page, 'codeweber_vacancies_apply_form' );
	add_settings_field( 'file_required', __( 'Resume file', 'codeweber' ), 'codeweber_vacancies_field_file_required', $page, 'codeweber_vacancies_apply_form' );
	add_settings_field( 'notify_email', __( 'Email for applications', 'codeweber' ), 'codeweber_vacancies_field_notify_email', $page, 'codeweber_vacancies_apply_form' );

	// Section: Consents
	add_settings_section(
		'codeweber_vacancies_form_consents',
		__( 'Application Form — Consents', 'codeweber' ),
		static function () {
			echo '<p class="description">'
				. esc_html__( 'Consent checkboxes shown in the application and resume form.', 'codeweber' )
				. '</p>';
		},
		$page
	);

	add_settings_field( 'form_consents', __( 'Documents / Consents', 'codeweber' ), 'codeweber_vacancies_field_form_consents', $page, 'codeweber_vacancies_form_consents' );

	// Section: Archive sidebar widget
	add_settings_section(
		'codeweber_vacancies_archive_widget',
		__( 'Vacancies Archive — Sidebar Widget', 'codeweber' ),
		static function () {
			echo '<p class="description">'
				. esc_html__( 'A card with the recruiting contact and a resume form in the sidebar of the vacancies archive. The sidebar side is set in Theme Settings (sidebar position for the vacancies archive); "None" hides the widget.', 'codeweber' )
				. '</p>';
		},
		$page
	);

	add_settings_field( 'archive_widget', __( 'Show widget', 'codeweber' ), 'codeweber_vacancies_field_archive_widget', $page, 'codeweber_vacancies_archive_widget' );
	add_settings_field( 'archive_form_mode', __( 'Resume form', 'codeweber' ), 'codeweber_vacancies_field_archive_form_mode', $page, 'codeweber_vacancies_archive_widget' );
	add_settings_field( 'widget_title', __( 'Widget title', 'codeweber' ), 'codeweber_vacancies_field_widget_title', $page, 'codeweber_vacancies_archive_widget' );
	add_settings_field( 'widget_text', __( 'Widget text', 'codeweber' ), 'codeweber_vacancies_field_widget_text', $page, 'codeweber_vacancies_archive_widget' );
	add_settings_field( 'hr_contact', __( 'Contact person', 'codeweber' ), 'codeweber_vacancies_field_hr_contact', $page, 'codeweber_vacancies_archive_widget' );
}
add_action( 'admin_init', 'codeweber_vacancies_settings_register' );

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

/**
 * Get one vacancies setting.
 *
 * @param string $key     Setting key.
 * @param mixed  $default Default value.
 * @return mixed
 */
function codeweber_vacancies_settings_get( string $key, $default = '' ) {
	$options = get_option( 'codeweber_vacancies_settings', [] );
	return ( is_array( $options ) && isset( $options[ $key ] ) ) ? $options[ $key ] : $default;
}

/**
 * Recruiting contact from the settings.
 *
 * @return array{name:string,position:string,photo_id:int,phone:string,email:string}
 */
function codeweber_vacancies_get_hr_contact(): array {
	return [
		'name'     => (string) codeweber_vacancies_settings_get( 'hr_name', '' ),
		'position' => (string) codeweber_vacancies_settings_get( 'hr_position', '' ),
		'photo_id' => absint( codeweber_vacancies_settings_get( 'hr_photo_id', 0 ) ),
		'phone'    => (string) codeweber_vacancies_settings_get( 'hr_phone', '' ),
		'email'    => (string) codeweber_vacancies_settings_get( 'hr_email', '' ),
	];
}

// ---------------------------------------------------------------------------
// Field renderers
// ---------------------------------------------------------------------------

function codeweber_vacancies_field_apply_form(): void {
	$val = codeweber_vacancies_settings_get( 'apply_form', '0' );
	echo '<label><input type="checkbox" name="codeweber_vacancies_settings[apply_form]" value="1" ' . checked( $val, '1', false ) . '> ';
	esc_html_e( 'Show the "Apply" button with the built-in form in vacancies that have no form of their own', 'codeweber' );
	echo '</label>';
	echo '<p class="description">' . esc_html__( 'A form chosen in the vacancy itself (CodeWeber Form or Contact Form 7) takes priority.', 'codeweber' ) . '</p>';
}

function codeweber_vacancies_field_file_required(): void {
	$val = codeweber_vacancies_settings_get( 'file_required', '0' );
	echo '<label><input type="checkbox" name="codeweber_vacancies_settings[file_required]" value="1" ' . checked( $val, '1', false ) . '> ';
	esc_html_e( 'Resume file is required', 'codeweber' );
	echo '</label>';
	echo '<p class="description">' . esc_html__( 'PDF, DOC, DOCX, RTF or ODT, up to 10 MB. Files are available only to administrators: direct links do not work.', 'codeweber' ) . '</p>';
}

function codeweber_vacancies_field_notify_email(): void {
	$val     = codeweber_vacancies_settings_get( 'notify_email', '' );
	$options = get_option( 'codeweber_forms_options', [] );
	$default = ! empty( $options['default_recipient_email'] ) ? $options['default_recipient_email'] : get_option( 'admin_email' );
	echo '<input type="text" name="codeweber_vacancies_settings[notify_email]" value="' . esc_attr( $val ) . '" class="regular-text" placeholder="' . esc_attr( $default ) . '">';
	echo '<p class="description">' . esc_html__( 'Several addresses can be separated by commas. Order: the "Application Email" of the vacancy, then this field, then the default recipient of the forms.', 'codeweber' ) . '</p>';
}

function codeweber_vacancies_field_archive_widget(): void {
	$val = codeweber_vacancies_settings_get( 'archive_widget', '0' );
	echo '<label><input type="checkbox" name="codeweber_vacancies_settings[archive_widget]" value="1" ' . checked( $val, '1', false ) . '> ';
	esc_html_e( 'Show the widget in the vacancies archive', 'codeweber' );
	echo '</label>';
}

function codeweber_vacancies_field_archive_form_mode(): void {
	$val = codeweber_vacancies_settings_get( 'archive_form_mode', 'modal' );
	echo '<select name="codeweber_vacancies_settings[archive_form_mode]">';
	echo '<option value="modal" ' . selected( $val, 'modal', false ) . '>' . esc_html__( 'Modal window (button in sidebar)', 'codeweber' ) . '</option>';
	echo '<option value="inline" ' . selected( $val, 'inline', false ) . '>' . esc_html__( 'Inline (in sidebar)', 'codeweber' ) . '</option>';
	echo '<option value="none" ' . selected( $val, 'none', false ) . '>' . esc_html__( 'No form (contact only)', 'codeweber' ) . '</option>';
	echo '</select>';
}

function codeweber_vacancies_field_widget_title(): void {
	$val = codeweber_vacancies_settings_get( 'widget_title', '' );
	echo '<input type="text" name="codeweber_vacancies_settings[widget_title]" value="' . esc_attr( $val ) . '" class="regular-text" placeholder="' . esc_attr__( 'Did not find a suitable vacancy?', 'codeweber' ) . '">';
}

function codeweber_vacancies_field_widget_text(): void {
	$val = codeweber_vacancies_settings_get( 'widget_text', '' );
	echo '<textarea name="codeweber_vacancies_settings[widget_text]" rows="3" class="large-text" placeholder="' . esc_attr__( 'Send us your resume — we will contact you when a suitable position opens.', 'codeweber' ) . '">' . esc_textarea( $val ) . '</textarea>';
}

function codeweber_vacancies_field_hr_contact(): void {
	$c         = codeweber_vacancies_get_hr_contact();
	$photo_src = $c['photo_id'] ? wp_get_attachment_image_url( $c['photo_id'], 'thumbnail' ) : '';
	?>
	<div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap;">
		<div id="cw-vac-hr-photo" style="text-align:center;">
			<img src="<?php echo esc_url( $photo_src ); ?>" alt="" style="width:96px;height:96px;object-fit:cover;border-radius:50%;background:#f0f0f1;<?php echo $photo_src ? '' : 'display:none;'; ?>">
			<input type="hidden" name="codeweber_vacancies_settings[hr_photo_id]" value="<?php echo esc_attr( $c['photo_id'] ?: '' ); ?>">
			<p style="margin:6px 0 0;">
				<button type="button" class="button cw-vac-hr-photo-select"><?php esc_html_e( 'Select photo', 'codeweber' ); ?></button>
				<button type="button" class="button-link cw-vac-hr-photo-remove" style="<?php echo $photo_src ? '' : 'display:none;'; ?>"><?php esc_html_e( 'Remove', 'codeweber' ); ?></button>
			</p>
		</div>
		<div style="display:grid;grid-template-columns:repeat(2,minmax(200px,1fr));gap:10px;flex:1;min-width:320px;">
			<label><?php esc_html_e( 'Name', 'codeweber' ); ?><br>
				<input type="text" name="codeweber_vacancies_settings[hr_name]" value="<?php echo esc_attr( $c['name'] ); ?>" class="regular-text" style="width:100%;">
			</label>
			<label><?php esc_html_e( 'Job title', 'codeweber' ); ?><br>
				<input type="text" name="codeweber_vacancies_settings[hr_position]" value="<?php echo esc_attr( $c['position'] ); ?>" class="regular-text" style="width:100%;" placeholder="<?php esc_attr_e( 'HR manager', 'codeweber' ); ?>">
			</label>
			<label><?php esc_html_e( 'Phone', 'codeweber' ); ?><br>
				<input type="text" name="codeweber_vacancies_settings[hr_phone]" value="<?php echo esc_attr( $c['phone'] ); ?>" class="regular-text" style="width:100%;">
			</label>
			<label><?php esc_html_e( 'Email', 'codeweber' ); ?><br>
				<input type="email" name="codeweber_vacancies_settings[hr_email]" value="<?php echo esc_attr( $c['email'] ); ?>" class="regular-text" style="width:100%;">
			</label>
		</div>
	</div>
	<p class="description"><?php esc_html_e( 'Empty fields are not shown. Without a name the widget shows only the title, the text and the form.', 'codeweber' ); ?></p>
	<script>
	(function () {
		var box = document.getElementById('cw-vac-hr-photo');
		if (!box || typeof wp === 'undefined' || !wp.media) { return; }
		var img = box.querySelector('img');
		var input = box.querySelector('input[type="hidden"]');
		var remove = box.querySelector('.cw-vac-hr-photo-remove');
		var frame;
		box.querySelector('.cw-vac-hr-photo-select').addEventListener('click', function (e) {
			e.preventDefault();
			if (!frame) {
				frame = wp.media({ title: '<?php echo esc_js( __( 'Select photo', 'codeweber' ) ); ?>', multiple: false, library: { type: 'image' } });
				frame.on('select', function () {
					var a = frame.state().get('selection').first().toJSON();
					input.value = a.id;
					img.src = (a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url;
					img.style.display = '';
					remove.style.display = '';
				});
			}
			frame.open();
		});
		remove.addEventListener('click', function (e) {
			e.preventDefault();
			input.value = '';
			img.style.display = 'none';
			remove.style.display = 'none';
		});
	})();
	</script>
	<?php
}

function codeweber_vacancies_field_form_consents(): void {
	$consents = codeweber_vacancies_settings_get( 'form_consents', [] );
	if ( ! is_array( $consents ) ) {
		$consents = [];
	}
	$all_docs = function_exists( 'codeweber_forms_get_all_documents' ) ? codeweber_forms_get_all_documents() : [];
	?>
	<div id="vacancy-form-consents-list">
		<?php foreach ( $consents as $ci => $consent ) : ?>
		<div class="vacancy-form-consent-row" style="border:1px solid #ddd;padding:12px;margin-bottom:10px;background:#fff;border-radius:4px;">
			<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
				<strong><?php esc_html_e( 'Consent', 'codeweber' ); ?> #<?php echo absint( $ci + 1 ); ?></strong>
				<button type="button" class="button vacancy-form-remove-consent"><?php esc_html_e( 'Remove', 'codeweber' ); ?></button>
			</div>
			<div style="margin-bottom:8px;">
				<label><strong><?php esc_html_e( 'Label', 'codeweber' ); ?>:</strong><br>
					<input type="text"
						name="codeweber_vacancies_settings[form_consents][<?php echo absint( $ci ); ?>][label]"
						value="<?php echo esc_attr( $consent['label'] ?? '' ); ?>"
						class="large-text"
						placeholder="<?php esc_attr_e( 'I agree to the {document_title_url}', 'codeweber' ); ?>">
				</label>
			</div>
			<div style="margin-bottom:8px;">
				<label><strong><?php esc_html_e( 'Document', 'codeweber' ); ?>:</strong><br>
					<select name="codeweber_vacancies_settings[form_consents][<?php echo absint( $ci ); ?>][document_id]" style="width:100%;">
						<option value=""><?php esc_html_e( '— Select —', 'codeweber' ); ?></option>
						<?php foreach ( $all_docs as $doc ) : ?>
						<option value="<?php echo esc_attr( $doc['id'] ); ?>" <?php selected( $consent['document_id'] ?? '', $doc['id'] ); ?>>
							<?php echo esc_html( $doc['title'] ); ?> (<?php echo esc_html( $doc['type'] ); ?>)
						</option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
			<label>
				<input type="checkbox"
					name="codeweber_vacancies_settings[form_consents][<?php echo absint( $ci ); ?>][required]"
					value="1" <?php checked( ! empty( $consent['required'] ) ); ?>>
				<?php esc_html_e( 'Required', 'codeweber' ); ?>
			</label>
		</div>
		<?php endforeach; ?>
	</div>

	<button type="button" id="vacancy-form-add-consent" class="button button-secondary" style="margin-top:4px;">
		<?php esc_html_e( '+ Add Consent', 'codeweber' ); ?>
	</button>

	<script>
	(function() {
		var list   = document.getElementById('vacancy-form-consents-list');
		var addBtn = document.getElementById('vacancy-form-add-consent');
		var allDocs = <?php echo wp_json_encode( array_values( $all_docs ) ); ?>;
		var idx = list.querySelectorAll('.vacancy-form-consent-row').length;

		function escHtml(s) {
			return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
		}

		function buildOptions() {
			var opts = '<option value=""><?php echo esc_js( __( '— Select —', 'codeweber' ) ); ?></option>';
			allDocs.forEach(function(doc) {
				opts += '<option value="' + escHtml(doc.id) + '">' + escHtml(doc.title) + ' (' + escHtml(doc.type) + ')</option>';
			});
			return opts;
		}

		function makeRow(i) {
			return '<div class="vacancy-form-consent-row" style="border:1px solid #ddd;padding:12px;margin-bottom:10px;background:#fff;border-radius:4px;">'
				+ '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">'
				+ '<strong><?php echo esc_js( __( 'Consent', 'codeweber' ) ); ?> #' + (i + 1) + '</strong>'
				+ '<button type="button" class="button vacancy-form-remove-consent"><?php echo esc_js( __( 'Remove', 'codeweber' ) ); ?></button>'
				+ '</div>'
				+ '<div style="margin-bottom:8px;">'
				+ '<label><strong><?php echo esc_js( __( 'Label', 'codeweber' ) ); ?>:</strong><br>'
				+ '<input type="text" name="codeweber_vacancies_settings[form_consents][' + i + '][label]" class="large-text" placeholder="<?php echo esc_js( __( 'I agree to the {document_title_url}', 'codeweber' ) ); ?>">'
				+ '</label></div>'
				+ '<div style="margin-bottom:8px;">'
				+ '<label><strong><?php echo esc_js( __( 'Document', 'codeweber' ) ); ?>:</strong><br>'
				+ '<select name="codeweber_vacancies_settings[form_consents][' + i + '][document_id]" style="width:100%;">' + buildOptions() + '</select>'
				+ '</label></div>'
				+ '<label><input type="checkbox" name="codeweber_vacancies_settings[form_consents][' + i + '][required]" value="1"> <?php echo esc_js( __( 'Required', 'codeweber' ) ); ?></label>'
				+ '</div>';
		}

		var consentLabelNonce = '<?php echo esc_js( wp_create_nonce( 'codeweber_forms_default_label' ) ); ?>';

		function bindDocSelect(row) {
			var sel = row.querySelector('select[name*="[document_id]"]');
			var inp = row.querySelector('input[name*="[label]"]');
			if (!sel || !inp) return;
			sel.addEventListener('change', function() {
				if (!sel.value) return;
				inp.disabled = true;
				var body = new URLSearchParams({ action: 'codeweber_forms_get_default_label', document_id: sel.value, nonce: consentLabelNonce });
				fetch(ajaxurl, { method: 'POST', body: body })
					.then(function(r) { return r.json(); })
					.then(function(data) { if (data.success && data.data && data.data.label) { inp.value = data.data.label; } })
					.finally(function() { inp.disabled = false; });
			});
		}

		function attachRemove(btn) {
			btn.addEventListener('click', function() { btn.closest('.vacancy-form-consent-row').remove(); });
		}

		list.querySelectorAll('.vacancy-form-consent-row').forEach(function(row) {
			attachRemove(row.querySelector('.vacancy-form-remove-consent'));
			bindDocSelect(row);
		});

		addBtn.addEventListener('click', function() {
			list.insertAdjacentHTML('beforeend', makeRow(idx++));
			var newRow = list.querySelector('.vacancy-form-consent-row:last-child');
			attachRemove(newRow.querySelector('.vacancy-form-remove-consent'));
			bindDocSelect(newRow);
		});
	})();
	</script>

	<p class="description" style="margin-top:8px;">
		<?php esc_html_e( 'Use {document_title_url} in the label to auto-insert a link to the document.', 'codeweber' ); ?>
	</p>
	<?php
}

// ---------------------------------------------------------------------------
// Sanitize
// ---------------------------------------------------------------------------

/**
 * Comma-separated list of valid emails.
 *
 * @param string $value Raw value.
 * @return string
 */
function codeweber_vacancies_sanitize_email_list( $value ): string {
	$emails = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', (string) $value ) ) ), 'is_email' );
	return implode( ', ', $emails );
}

/**
 * @param mixed $input Raw settings.
 * @return array
 */
function codeweber_vacancies_settings_sanitize( $input ): array {
	$input = is_array( $input ) ? $input : [];
	$clean = [];

	$clean['apply_form']        = ! empty( $input['apply_form'] ) ? '1' : '0';
	$clean['file_required']     = ! empty( $input['file_required'] ) ? '1' : '0';
	$clean['notify_email']      = codeweber_vacancies_sanitize_email_list( $input['notify_email'] ?? '' );
	$clean['archive_widget']    = ! empty( $input['archive_widget'] ) ? '1' : '0';
	$clean['archive_form_mode'] = in_array( $input['archive_form_mode'] ?? '', [ 'modal', 'inline', 'none' ], true ) ? $input['archive_form_mode'] : 'modal';
	$clean['widget_title']      = sanitize_text_field( $input['widget_title'] ?? '' );
	$clean['widget_text']       = sanitize_textarea_field( $input['widget_text'] ?? '' );
	$clean['hr_name']           = sanitize_text_field( $input['hr_name'] ?? '' );
	$clean['hr_position']       = sanitize_text_field( $input['hr_position'] ?? '' );
	$clean['hr_photo_id']       = absint( $input['hr_photo_id'] ?? 0 );
	$clean['hr_phone']          = sanitize_text_field( $input['hr_phone'] ?? '' );
	$clean['hr_email']          = sanitize_email( $input['hr_email'] ?? '' );

	// Consents
	$consents = [];
	if ( ! empty( $input['form_consents'] ) && is_array( $input['form_consents'] ) ) {
		foreach ( $input['form_consents'] as $c ) {
			$doc_id = absint( $c['document_id'] ?? 0 );
			$label  = wp_kses_post( $c['label'] ?? '' );
			if ( $doc_id && $label ) {
				$consents[] = [
					'document_id' => $doc_id,
					'label'       => $label,
					'required'    => ! empty( $c['required'] ) ? '1' : '0',
				];
			}
		}
	}
	$clean['form_consents'] = $consents;

	// Sync to builtin_form_consents['resume'] — the form reads consents from there
	$all_builtin           = get_option( 'builtin_form_consents', [] );
	$all_builtin           = is_array( $all_builtin ) ? $all_builtin : [];
	$all_builtin['resume'] = $consents;
	update_option( 'builtin_form_consents', $all_builtin );

	return $clean;
}

// ---------------------------------------------------------------------------
// Page render
// ---------------------------------------------------------------------------

function codeweber_vacancies_settings_render_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Vacancies Settings', 'codeweber' ); ?></h1>
		<form method="post" action="options.php">
			<?php
			settings_fields( 'codeweber_vacancies_settings_group' );
			do_settings_sections( 'codeweber-vacancies-settings' );
			submit_button();
			?>
		</form>
	</div>
	<?php
}
