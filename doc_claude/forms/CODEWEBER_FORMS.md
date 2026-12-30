# CodeWeber Forms System

Complete guide to the native forms system for CodeWeber theme - a modern alternative to Contact Form 7.

---

## Overview

CodeWeber includes a built-in **form system** for handling contact forms, surveys, newsletter signups, testimonials, and more. The system features:

**Key capabilities:**
- Native form creation via Gutenberg blocks
- 12+ field types (text, email, textarea, select, radio, checkbox, file, date, time, number, hidden, etc.)
- All submissions saved to database
- SMTP email delivery integration
- Rate limiting and honeypot anti-spam
- Admin submissions management interface
- Email templates with customization
- REST API for programmatic access
- JavaScript and PHP hooks for customization
- Gutenberg block builder for form creation

**Architecture:**
- Form CPT (`codeweber_form`) for storing form definitions
- Database table (`wp_codeweber_forms_submissions`) for submissions
- Renderer class for frontend output
- Mailer class for email sending
- Validator class for input validation

---

## Form Lifecycle

### Step 1: Form Creation (Admin)

Forms created in WordPress admin:

1. **Navigate:** Forms → Add New Form
2. **Design form** using Gutenberg:
   - Add "Form" block from Codeweber category
   - Add "Form Field" blocks inside
   - Configure each field (type, label, validation, etc.)
   - Configure form settings (email, success message, etc.)
3. **Publish form** → Form now has Post ID (e.g., 123)

### Step 2: Form Display (Frontend)

Form rendered on frontend via:

```php
// Shortcode
[codeweber_form id="123"]

// Gutenberg block
// Add "Form" block, set Form ID = 123

// PHP
echo do_shortcode('[codeweber_form id="123"]');

// REST
GET /wp-json/codeweber-forms/v1/forms/123
```

Flow:
1. `CodeweberFormsRenderer::render()` loads form post
2. Extracts form block structure from post content
3. Generates HTML with fields
4. Enqueues JavaScript handler
5. Fires `codeweber_form_opened` hook

### Step 3: User Interaction

User fills and submits form:

1. **Form validation** (JavaScript):
   - Required field check
   - Email format validation
   - Custom validators
   - Fires `codeweberFormInvalid` event on error

2. **AJAX submission** (JavaScript `form-submit-universal.js`):
   - Collects form data
   - Fires `codeweberFormSubmitting` event (can cancel)
   - POST to `/wp-json/codeweber-forms/v1/submit`

### Step 4: Backend Processing

Server-side form handling:

```php
// REST endpoint: POST /wp-json/codeweber-forms/v1/submit

1. Verify nonce (X-WP-Nonce header)
2. Check honeypot field
3. Verify one-time token (cwf_token) — see Security section
4. Check rate limiting
5. Validate & sanitize input
6. Fire codeweber_form_before_send hook
7. Save submission to database
8. Fire codeweber_form_saved hook
9. Send email notification
10. Fire codeweber_form_after_send hook
11. Return success response
```

### Step 5: Response & Confirmation

Frontend receives response:

```javascript
// Success
{
    "success": true,
    "message": "Thank you! We'll be in touch.",
    "submissionId": "abc123",
    "redirectUrl": "https://..."  // Optional
}

// Fire codeweberFormSubmitted event
document.dispatchEvent(
    new CustomEvent('codeweberFormSubmitted', {
        detail: {
            formId: 123,
            submissionId: 'abc123',
            message: '...'
        }
    })
);
```

### Step 5а: Success в модале

Если форма была открыта в модальном окне, при успешной отправке вызывается:

```js
// form-submit-universal.js → replaceModalContentWithEnvelope(form, message)
// внутри:
window.codeweberModal.showSuccess(message || '');
```

Это запускает единый success-поток модальной системы:

1. Skeleton-loader заменяет форму мгновенно
2. Загружается шаблон из `codeweber/v1/success-message-template`
3. Модал автоматически закрывается через 3 секунды

Этот же путь используется во **всех** сценариях завершения:

- Успешная отправка обычной формы
- Успешная отправка newsletter-формы
- Ответ `already_subscribed` для newsletter-форм (пользователь уже подписан)

> **Важно:** `form-submit-universal.js` **не создаёт модальные окна самостоятельно** — никакого `#newsletter-success-modal`, `#codeweber-form-success-modal` и т.д. Вся логика открытия/показа делегируется в `replaceModalContentWithEnvelope` → `window.codeweberModal.showSuccess()`.

Подробнее: [MODAL_SYSTEM.md](../api/MODAL_SYSTEM.md#10-успешная-отправка-формы)

### Step 6: Admin Review

Admins review submissions:

- **Form Submissions → All Submissions** - view all
- Filter by form, status, date
- View individual submission details
- Mark as read/archived/deleted
- Download attachments
- Export to CSV

---

## Creating Forms

### Method 1: Gutenberg Blocks (Recommended)

**Step-by-step:**

1. Go to **Forms → Add New Form**
2. Click **"+"** to add block
3. Search for and add **"Form"** block (Codeweber Gutenberg Blocks category)
4. Configure form properties in sidebar:
   - **Form ID**: Unique identifier (auto-generated)
   - **Form Type**: form | newsletter | testimonial | callback | resume | faq | event-registration | questionnaire | brief
   - **Email Settings:**
     - Email to (recipient)
     - Email from (sender)
     - Subject line
   - **Messages:**
     - Success message
     - Error message
   - **Security:**
     - Enable honeypot
     - Enable rate limiting
     - Spam check

5. Add form fields by clicking **"+"** inside form block
6. For each field, add **"Form Field"** block
7. Configure field properties:
   - **Field Type**: text | email | textarea | select | radio | checkbox | file | date | time | number | hidden
   - **Label**: Display name
   - **Placeholder**: Helper text
   - **Required**: true/false
   - **Validation**: email | url | tel | number | custom regex
   - **Width**: Bootstrap grid (col-12, col-md-6, etc.)
   - **Field Name**: Identifier (auto-generated from label)

8. **Publish** form

### Form Types

All available form type values, admin labels, and badge colours:

| Value | Admin Label | Badge Colour |
|-------|-------------|--------------|
| `form` | Form | `#607d8b` (blue-grey) |
| `newsletter` | Newsletter | `#00897b` (teal) |
| `testimonial` | Testimonial | `#8e24aa` (purple) |
| `callback` | Callback | `#e53935` (red) |
| `resume` | Resume | `#1e88e5` (blue) |
| `faq` | FAQ | `#f4511e` (orange) |
| `event-registration` | Event | `#43a047` (green) |
| `questionnaire` | Questionnaire | `#00897b` (teal) |
| `brief` | Brief | `#6a1b9a` (deep purple) |

Type is set in the **Form** block Inspector sidebar → "Form Type" select. The value is stored in the `formType` block attribute and rendered in:

- Admin list column **"Type"** (`codeweber-forms-cpt.php` → `cwf_form_type_column`)
- Admin filter dropdown above the list (`restrict_manage_posts`)
- Email notification metadata

### Встроенная форма «Резюме» / отклик на вакансию

Форма хранится в коде темы (не CPT), строковый `form_id` = `resume`, тип `resume`. Отправки попадают в общую таблицу «Формы → Заполнение форм».

| Что | Где |
|-----|-----|
| HTML формы | `CodeweberFormsDefaultForms::get_default_vacancy_application_form_html($vacancy_id = 0)` (`codeweber-forms-default-forms.php`) |
| Серверная логика | `functions/vacancies/vacancy-application.php` |
| Настройки | «Вакансии → Настройки», опция `codeweber_vacancies_settings` (`functions/admin/vacancies-settings.php`) |
| Модалка | REST `wp/v2/modal/vacancy-apply-{id}` (`0` = общее резюме без вакансии) |

**Поля:** имя*, телефон* (маска), email, сообщение, файл резюме (FilePond, 1 файл, до 10 МБ, `pdf/doc/docx/rtf/odt` — фильтр `codeweber_vacancy_resume_extensions`), согласия из `builtin_form_consents['resume']`. Hidden: `form_id=resume`, `vacancy_id`, `cwf_token`, honeypot.

**Что делает сервер** (через [`codeweber_forms_submit_settings`](#codeweber_forms_submit_settings) / [`codeweber_forms_submit_fields`](#codeweber_forms_submit_fields), только для `form_id === 'resume'`):

1. Проверяет обязательные согласия → `consent_required`; файл, если включено «Файл резюме обязателен» → `file_required`; расширение временного файла → `invalid_file_type`.
2. Заголовок письма и `form_name` в БД = «Отклик на вакансию: {название}» или «Резюме» — название берётся из БД по `vacancy_id`, а не из браузера.
3. Получатель: «Электронная почта для резюме» вакансии (`_vacancy_email`) → поле «E-mail для откликов» в настройках → получатель форм по умолчанию.
4. Убирает `vacancy_id` и первым полем пишет `vacancy` = название вакансии или «Общее резюме (без вакансии)».

Закрытая (`_vacancy_status = closed`) или неопубликованная вакансия → модалка показывает «Вакансия закрыта.», формы нет.

### Method 2: Shortcode (Simple)

For quick testing or simple forms:

```php
[codeweber_form id="123"]

[codeweber_form id="123" title="Contact Us"]

[codeweber_form id="123" name="contact-form" title="Get in Touch"]
```

**Attributes:**
- `id` (required) - Form post ID
- `title` (optional) - Display above form
- `name` (optional) - Internal identifier for analytics

### Method 3: PHP (Developer)

```php
// Method 1: Shortcode
echo do_shortcode('[codeweber_form id="123"]');

// Method 2: Direct class usage
if (class_exists('CodeweberFormsRenderer')) {
    $renderer = new CodeweberFormsRenderer();
    $form_post = get_post(123);
    echo $renderer->render(123, $form_post);
}

// Method 3: Render from config array
$form_config = [
    'id' => 'inline-form',
    'type' => 'form',
    'fields' => [
        [
            'type' => 'text',
            'name' => 'name',
            'label' => 'Your Name',
            'required' => true,
        ],
        [
            'type' => 'email',
            'name' => 'email',
            'label' => 'Email Address',
            'required' => true,
        ],
    ],
    'settings' => [
        'successMessage' => 'Thanks for contacting us!',
    ]
];

if (class_exists('CodeweberFormsRenderer')) {
    $renderer = new CodeweberFormsRenderer();
    echo $renderer->render('inline-form', $form_config);
}
```

---

## Field Types

### Text Input Fields

```php
// Text
[
    'type' => 'text',
    'name' => 'first_name',
    'label' => 'First Name',
    'placeholder' => 'John',
    'required' => true,
    'validation' => 'text',  // No special validation
]

// Email
[
    'type' => 'email',
    'name' => 'email',
    'label' => 'Email Address',
    'validation' => 'email',  // Auto-validated
]

// Phone/Tel — с маской темы
[
    'type' => 'tel',
    'name' => 'phone',
    'label' => 'Phone Number',
    'validation' => 'tel',  // Phone format
    'useThemeMask' => true,  // использовать opt_phone_mask из Redux
]

// Phone/Tel — с кастомной маской
[
    'type' => 'tel',
    'name' => 'phone',
    'label' => 'Phone Number',
    'phoneMask' => '+7 (___) ___-__-__',  // символ _ — позиция цифры
    'phoneMaskCaret' => '_',              // символ курсора (по умолчанию _)
    'phoneMaskSoftCaret' => '_',          // символ-заглушка (по умолчанию _)
]

// URL
[
    'type' => 'url',
    'name' => 'website',
    'label' => 'Website',
    'validation' => 'url',
]

// Number
[
    'type' => 'number',
    'name' => 'quantity',
    'label' => 'Quantity',
    'min' => 1,
    'max' => 100,
]
```

### Phone Mask

Поле типа `tel` поддерживает два режима маски:

**1. Маска темы (`useThemeMask: true`)**

Берёт маску из Redux → Внешний вид → Phone mask (`opt_phone_mask`). При изменении настройки в Redux все формы с этим флагом автоматически подхватывают новую маску — без пересохранения блоков.

```php
[
    'type' => 'tel',
    'name' => 'phone',
    'label' => 'Phone Number',
    'useThemeMask' => true,
]
```

В Gutenberg-редакторе: Inspector → Phone mask → тоггл **"Use theme mask"**.

**2. Кастомная маска (атрибуты `phoneMask`)**

```php
[
    'type' => 'tel',
    'phoneMask' => '+7 (___) ___-__-__',  // _ — позиция для цифры
    'phoneMaskCaret' => '_',              // символ курсора (опционально)
    'phoneMaskSoftCaret' => '_',          // заглушка в маске (опционально)
]
```

**Приоритет:**

- `useThemeMask=true` → всегда берёт `opt_phone_mask` из Redux, `phoneMask` игнорируется
- `useThemeMask=false` + `phoneMask` задан → используется кастомная маска
- `useThemeMask=false` + `phoneMask` пустой → фоллбэк на `opt_phone_mask` (поведение по умолчанию для PHP-renderer)

**Где применяется:**

- `save.js` (статический HTML Gutenberg) — при `useThemeMask=true` записывает `data-mask-use-theme="true"`, тема JS (`addTelMask()`) подставляет значение из `window.codeweberTheme.phoneMask`
- `codeweber-forms-renderer.php` (shortcode / PHP-рендер) — напрямую читает `Codeweber_Options::get('opt_phone_mask')`
- `render.php` в плагине (inline button путь) — аналогично PHP

---

### Text Area

```php
[
    'type' => 'textarea',
    'name' => 'message',
    'label' => 'Message',
    'placeholder' => 'Your message here...',
    'rows' => 5,  // Number of visible rows
    'required' => true,
]
```

### Select/Option Fields

```php
// Select dropdown
[
    'type' => 'select',
    'name' => 'subject',
    'label' => 'Subject',
    'required' => true,
    'options' => [
        'support' => 'Support',
        'sales' => 'Sales',
        'feedback' => 'Feedback',
        'other' => 'Other',
    ],
]

// Radio buttons
[
    'type' => 'radio',
    'name' => 'contact_method',
    'label' => 'Preferred Contact Method',
    'options' => [
        'email' => 'Email',
        'phone' => 'Phone',
        'sms' => 'SMS',
    ],
]

// Checkboxes
[
    'type' => 'checkbox',
    'name' => 'interests',
    'label' => 'I am interested in:',
    'options' => [
        'news' => 'Newsletter',
        'events' => 'Events',
        'offers' => 'Special Offers',
    ],
    'required' => false,  // Can be optional
]
```

### Date & Time

```php
// Date picker
[
    'type' => 'date',
    'name' => 'appointment_date',
    'label' => 'Preferred Date',
]

// Time picker
[
    'type' => 'time',
    'name' => 'appointment_time',
    'label' => 'Preferred Time',
]
```

### File Upload

```php
[
    'type' => 'file',
    'name' => 'resume',
    'label' => 'Attach Resume',
    'accept' => '.pdf,.doc,.docx',  // Allowed file types
    'multiple' => false,  // Single or multiple files
    'maxSize' => 5242880,  // Max file size (5MB in bytes)
]
```

### Hidden Fields

```php
[
    'type' => 'hidden',
    'name' => 'source',
    'value' => 'contact-page',
    'label' => 'Source',  // Optional for hidden
]
```

### Consent Checkbox

```php
[
    'type' => 'consent',
    'name' => 'gdpr_consent',
    'label' => 'I agree to the privacy policy',
    'required' => true,
    'consentType' => 'gdpr',  // Types: gdpr, marketing, terms
]
```

---

## Form Settings

### Email Configuration

```php
[
    'settings' => [
        // Recipients
        'emailTo' => 'admin@example.com',      // Or list: 'admin@ex.com,support@ex.com'
        'emailFromName' => 'Contact Form',     // Sender name
        'emailFromAddress' => 'noreply@ex.com', // Sender email
        'emailSubject' => 'New Contact Form Submission',

        // Admin notification
        'adminEmailTemplate' => 'default',  // Template name

        // User confirmation
        'sendUserConfirmation' => true,
        'userConfirmationTemplate' => 'user-confirmation',

        // Messages
        'successMessage' => 'Thank you! We\'ll be in touch soon.',
        'errorMessage' => 'There was an error. Please try again.',
    ]
]
```

### Admin notification: recipients, sender, subject (CPT forms)

Block «Форма» → tab «Настройки электронной почты» (attributes `recipientEmail`, `senderEmail`, `senderName`, `subject`). Resolved in `CodeweberFormsAPI::get_form_settings()`: block attribute → post meta `_codeweber_form_*` → `codeweber_forms_options` (Формы → Настройки) → `admin_email`.

**Recipients.** `recipientEmail` (and `default_recipient_email`) may hold several addresses separated by commas, semicolons or spaces. `CodeweberFormsMailer::parse_recipients()` splits, validates (`is_email`) and dedupes them. `CodeweberFormsMailer::send()` sends to all addresses (SMTP path: one `addAddress()` per address; `wp_mail` path: array). If no valid address remains it fires `wp_mail_failed` ("No valid recipient email address.") and returns `false`. The admin setting `default_recipient_email` is saved as a normalized `a@x.ru, b@y.ru` list.

**Subject priority** (`send_email()`, type `admin`):
1. `customSubject` — subject set in the form itself (block `subject` or meta `_codeweber_form_subject`);
2. `codeweber_forms_email_templates['admin_notification_subject']` («Шаблоны писем»);
3. `codeweber_forms_options['default_subject']` → `New Form Submission`.

**Subject variables** — `CodeweberFormsMailer::process_subject($subject, $form_name, $fields)`, applied to every email type:

| Variable | Value |
|---|---|
| `{form_name}` | form title |
| `{page_title}` | title of the page the form was sent from (see «Page» below) |
| `{page_url}` | URL of that page |
| `{site_name}` | site name |
| `{date}`, `{submission_date}` | submission date (site `date_format`) |
| `{time}`, `{submission_time}` | submission time `H:i` |
| `{user_name}`, `{user_email}` | fields `name` / `email` |
| `{<fieldName>}` | any submitted field by its `fieldName`, e.g. `{phone}`, `{city}`, `{vid_insurance}`; arrays joined with `, ` |

A field value wins over a built-in variable with the same name (a field named `date` replaces `{date}`). Service keys (`_*`, `form_consents_*`, `newsletter_consents`, `testimonial_consents`, `utm_params`, `tracking_data`) are never substituted. Unknown or empty variables are removed together with the separator next to them (`, ; | / — –` or ` - `): first the separator after the variable, otherwise the one before it; leftover separators at the start/end are trimmed. Example: `Заявка: {page_title} — {name}, {phone}, {date}` → `Заявка: Автострахование ОСАГО РФ в Мариуполе — Иван, +7 (949) 000-00-03, 28.12.2026`; without a phone → `… — Иван, 28.12.2026`; without a name → `… — +7 (949) 000-00-03, 28.12.2026`.

The block editor shows the available variables under «Тема письма», built from the `fieldName` of the form's own `form-field` blocks (`edit.js`, `subjectVariables`).

**Page the form was sent from.** `CodeweberFormsMailer::get_page_info($fields)` → `['title' => …, 'url' => …]`. Source: `$fields['_utm_data']['referrer']` — the `HTTP_REFERER` of the submit REST request, i.e. the page with the form (for modal forms — the page where the modal was opened). Only URLs of this site (same host as `home_url()`, http/https) are accepted; the `#fragment` is dropped. Title: `url_to_postid()` → raw `post_title` (static front page via `page_on_front`); when the URL is not a single post/page (archive, search) the URL itself is the title. Used by `{page_title}` / `{page_url}` in subjects and by the email body variables `{page_link}` (`<a href="url">title</a>`), `{page_title}`, `{page_url}`. The default admin templates (`CodeweberFormsAPI::get_default_template()` and `CodeweberFormsEmailTemplates::get_default_admin_template()`) have a «Страница:» row with `{page_link}` after «Форма:»; when the page is unknown, `process_template()` removes that row (`<p><strong>…</strong> {page_link}</p>` or `<strong>…</strong> {page_link}<br>`). Saved templates do not get the row automatically — add `{page_link}` by hand («Шаблоны писем» lists it).

**IP / User Agent in the email.** The admin email is sent from WP Cron, where `$_SERVER` is the server itself. `send_email()` therefore takes `ip_address` / `user_agent` from the saved submission (`CodeweberFormsDatabase::get_submission($submission_id)`), falling back to the current request only when there is no record.

**Option values (select / radio / checkbox).** An option with an empty `value` submits its label — in the theme renderer (`codeweber-forms-renderer.php`, used for CPT forms on the frontend) and in the plugin block (`form-field/render.php`, `save.js`). Before the fix, forms whose options had `value: ""` rendered `value=""` for every option and submissions/emails got an empty value.

**Email body — field labels.** `send_email()` passes `field_labels` (from `CodeweberFormsMailer::get_form_field_labels($form_id)`: `fieldName => fieldLabel` of the CPT form's `form-field` blocks) to `process_template()`, so the fields table shows «Интересующий вид страхования» instead of «Vid insurance». Fallback for forms without blocks: `get_field_label()` map, then `ucfirst(fieldName)`. The table skips service keys starting with `_` (`_utm_data` is rendered separately, `_form_name` is already in the header) and `form_consents_<ID>` when `newsletter_consents` is present — that row (label «Согласия», all form consents, not only newsletter) lists the consent documents as links. If the submission has no email, ` ({user_email})` is removed from the template (no empty «()» after the name). UTM block: heading, «Referrer», «Landing Page» are translatable; `utm_*` labels stay English.

**Gotcha — saved templates freeze translations.** The default admin template is built with `__()` at send time. Once «Шаблоны писем» is saved, the already-translated HTML is stored in `codeweber_forms_email_templates`, and later fixes in `ru_RU.po` no longer reach it — re-save the template (or reset it) after translation fixes.

**Sender (SMTP gotcha).** With theme SMTP on, `send_via_smtp()` uses the form's `senderEmail` as From, falling back to Redux `smtp_from_email` only if empty — and `senderEmail` itself falls back to `default_sender_email` → `admin_email`. Many SMTP providers (e.g. Beget: `550 You can send from only local domains and existing mailboxes`) reject a From that is not a mailbox of the SMTP account. Set «Email отправителя по умолчанию» to the SMTP mailbox.

**Other theme mail.** Forms send through their own PHPMailer. Everything else (event registration notices, newsletter, testimonials, WordPress core mail) uses `wp_mail()`, which gets the same Redux SMTP settings and the SMTP sender from `functions/integrations/smtp/smtp-wp-mail.php` — see `doc_claude/settings/REDUX_OPTIONS.md` → Email (SMTP).

### Consent records and document revisions

After every submission `codeweber_form_after_saved` → `codeweber_forms_save_consents_on_submit()` (`codeweber-forms-user-consents.php`):

1. **User.** `codeweber_forms_get_or_create_user()`: with a valid `email` field the user is found/created by that email; without it — by a phone-based email `<digits of phone>@<site domain>` (`codeweber_forms_get_site_domain()`, `www.` stripped), e.g. `79490000004@donstrax.ru`. Role `subscriber`, meta `first_name` (field `name`), `phone` (digits only). A repeat submission with the same phone reuses the user.
2. **Consents.** `codeweber_forms_save_user_consents()` appends a record to user meta `_codeweber_user_consents` (list): `['consents' => [doc_id => ['value', 'document_id', 'document_version', 'document_version_timestamp', 'document_revision_id', 'revoked_at', 'revoked_at_gmt']], 'context' => ['form_id', 'form_name', 'submission_id', 'ip_address', 'user_agent', 'timestamp', 'timestamp_gmt']]`.
3. **Revision of the consented text.** `document_revision_id` comes from `codeweber_forms_find_revision_by_version()` (`codeweber-forms-consent-helper.php`): a revision whose `post_modified` equals the version (±1 s), otherwise the closest earlier one. The email «Согласия» row links to `wp-admin/revision.php?revision=<id>` when there is one, else to the document permalink.

**Gotcha — documents without revisions.** WordPress saves a revision only when a post is *updated*, so a document created by a script/import (`wp_insert_post`) and never edited has none; on its first edit the revision stores the *new* text and the consented text is lost. Therefore, when no revision is found and the consented version equals the document's current `post_modified`, `codeweber_forms_save_user_consents()` calls `codeweber_forms_ensure_document_revision()` (`wp_save_post_revision()`; if the text has not changed since the last revision, that revision is returned) and records its ID. A consent to an outdated version (document changed after the page was loaded) never gets a revision of the newer text. For documents created by scripts, also save a revision right away (`wp_save_post_revision( $id )`) so the history starts from the first published text.

### Security Settings

```php
[
    'settings' => [
        // Honeypot (hidden field to catch bots)
        'honeypot' => true,
        'honeypotField' => 'website',  // Field name

        // One-time token (see Security section below)
        'token_enabled' => true,

        // Rate limiting
        'rateLimit' => true,
        'rateLimitPerMinute' => 5,     // Submissions per minute per IP
        'rateLimitPerHour' => 50,      // Submissions per hour per IP

        // Nonce verification (automatic)
        'verifyNonce' => true,
    ]
]
```

### Behavior Settings

```php
[
    'settings' => [
        // Redirect after success
        'redirectOnSuccess' => false,
        'redirectUrl' => 'https://example.com/thank-you',

        // Auto-reply
        'autoReply' => true,
        'autoReplyTemplate' => 'confirmation',

        // Save submissions
        'saveSubmissions' => true,
        'submissionStatus' => 'new',  // Initial status
    ]
]
```

---

## Validation

### Built-in Validators

Field validation happens both frontend (JS) and backend (PHP):

```php
'validation' => 'email'      // Email format
'validation' => 'url'        // URL format
'validation' => 'tel'        // Phone format
'validation' => 'number'     // Numeric
'validation' => 'regex:/^\d{3}-\d{4}$/'  // Custom regex

// Required field
'required' => true

// Min/Max length
'minLength' => 3
'maxLength' => 100

// Min/Max value (for numbers)
'min' => 0
'max' => 100

// File size
'maxFileSize' => 5242880  // 5MB in bytes
```

### Custom Validation

Via PHP hook:

```php
add_action('codeweber_form_before_send', function($form_id, $form_data, $fields) {
    // Check custom field
    if (empty($fields['custom_field'])) {
        throw new Exception('Custom field is required!');
    }

    // Validate custom logic
    if ($fields['phone'] && !preg_match('/^\d{10}$/', $fields['phone'])) {
        throw new Exception('Phone must be 10 digits');
    }
}, 10, 3);
```

Via JavaScript hook:

```javascript
document.addEventListener('codeweberFormSubmitting', function(event) {
    const formData = event.detail.formData;

    // Custom validation
    if (formData.age < 18) {
        alert('You must be 18 or older');
        event.preventDefault();
    }
});
```

---

## Multipage Forms

### Overview

A multipage form splits a long form into sequential pages (steps). Each page is a separate **Form Page** block nested inside the **Form** block. Navigation is handled by JavaScript (`form-multipage.js`), which shows one step at a time, validates each step before advancing, and persists progress in `localStorage`.

**Architecture:**

```
Form block (cwgb-form-multipage data-total-steps="N")
├── Form Page block (cwgb-form-step data-step="1")
│   ├── Form Field blocks…
│   └── Navigation: Next button (.cwgb-form-next)
├── Form Page block (cwgb-form-step data-step="2")
│   ├── Form Field blocks…
│   └── Navigation: Back + Next buttons
└── Form Page block (cwgb-form-step data-step="N")
    ├── Form Field blocks…
    └── Navigation: Back + Submit button
```

The PHP renderer (`codeweber-forms-renderer.php`) generates all pages in one pass. Only the active step is `display:block`; others are `display:none`. This means the entire form is submitted as one `<form>` element — **no AJAX between steps**.

### Form Page Block Attributes (`block.json`)

| Attribute | Type | Default | Description |
|-----------|------|---------|-------------|
| `pageTitle` | string | `''` | Step title shown in progress indicator |
| `nextButtonText` | string | `'Next'` | Label for the Next button |
| `backButtonText` | string | `'Back'` | Label for the Back button |
| `nextButtonClass` | string | `'btn btn-primary'` | CSS classes for Next button |
| `backButtonClass` | string | `'btn btn-outline-secondary'` | CSS classes for Back button |
| `pageConditionalLogic` | boolean | `false` | Enable page-level conditional logic |
| `pageConditionalAction` | string | `'show'` | `show` or `skip` |
| `pageConditionalMatch` | string | `'all'` | `all` (AND) or `any` (OR) |
| `pageConditionalRules` | array | `[]` | Array of rule objects (see Page Conditional Logic) |

### Progress Indicator

The renderer outputs a progress indicator block when `totalSteps > 1`:

```html
<div class="cwgb-form-progress" aria-label="Step 1 of 3">
    <div class="progress mb-2">
        <div class="progress-bar" role="progressbar"
             style="width: 33%"
             aria-valuenow="33" aria-valuemin="0" aria-valuemax="100">
        </div>
    </div>
    <div class="cwgb-form-progress-text mb-2">
        <div class="text-muted">
            <span class="cwgb-form-progress-current">1</span> of
            <span class="cwgb-form-progress-total">3</span>
        </div>
        <h5 class="mb-0 text-primary">
            <span class="cwgb-form-progress-title">Step Title</span>
        </h5>
    </div>
</div>
```

**JS-updatable elements:**

| Selector | What JS writes |
|----------|----------------|
| `.progress-bar` | `style.width` + `aria-valuenow` |
| `.cwgb-form-progress-current` | Current visible step number |
| `.cwgb-form-progress-total` | Total visible step count |
| `.cwgb-form-progress-title` | `pageTitle` of current step |
| `.cwgb-form-progress` | `aria-label` = "Step N of M" |

The step title wrapper (`<h5>`) is hidden via `display:none` when the current page has no title.

Page titles are embedded as JSON in a hidden element:

```html
<script type="application/json" class="cwgb-form-page-titles">
    ["Step 1 Title","","Step 3 Title"]
</script>
```

### Sidebar Step Navigation (Optional)

Alternative to the top progress bar: a panel listing all steps (progress % + numbered step list), toggled per-form via **Form block Inspector → Form tab → "Sidebar Step Navigation"** (`sidebarStepNav` attribute, default `false`). Only takes effect when the form has 2+ **Form Page** blocks — same precondition as the top progress bar (`form-multipage.js` no-ops when `totalSteps <= 1`).

#### Placement: Inline vs Shortcode

A second attribute, `sidebarStepNavMode` (`'inline'` default | `'shortcode'`), controls where the panel appears:

- **`inline`** — panel renders next to the form, in a `col-lg-4 col-xl-3` / `col-lg-8 col-xl-9` row (same `<form>` element).
- **`shortcode`** — panel is **not** rendered with the form at all. Instead, the Inspector shows a ready-to-copy `[codeweber_form_steps id="{blockId}"]` shortcode that can be pasted anywhere else on the page (e.g. a different Gutenberg column). Requires the form's **Block ID** (Settings tab → Advanced) to be set — the shortcode uses it to find the form and as the linking key for JS sync.

#### Theme & accent color

Two more attributes style the panel, independent of placement mode:

- **`sidebarTheme`** (`'light'` default | `'dark'`) — **text-color only**, no background/padding of its own. It swaps muted/done text colors (`text-white-50` / `text-white` instead of `text-muted` / `text-dark`) for when the panel is placed on a dark background *elsewhere* (e.g. a `card` block with `backgroundColor: primary`) — it does not paint its own dark box. Does not rely on the theme's page-level `text-inverse` mechanism ([TEXT_INVERSE.md](../integrations/TEXT_INVERSE.md)), which is scoped to `<main>`, not a single block.
- **`sidebarAccentColor`** / **`sidebarAccentColorType`** (`solid` default | `soft` | `pale`) — reuses the plugin's existing theme color palette (`src/utilities/colors.js`: primary, aqua, green, navy, orange, …) via the same `ColorTypeControl` pattern used for block backgrounds elsewhere. Empty color falls back to `primary`. Colors the active step, the `%` text, **and** the progress-bar fill (`bg-{color}` — derived from the text class by swapping the `text-`/`bg-` prefix).

#### Shared rendering: `render_sidebar_steps_html()`

Both placement modes render through one public method on `CodeweberFormsRenderer`:

```php
public function render_sidebar_steps_html($page_titles, $total_steps, $step_target, $theme = 'light', $accent_class = '')
```

`$accent_class` (e.g. `text-primary`, `text-soft-orange`) is built by a small public helper that mirrors the plugin's JS `generateColorClass()`:

```php
public function generate_color_class($color, $color_type, $prefix = 'text')
// solid → "{prefix}-{color}", soft → "{prefix}-soft-{color}", pale → "{prefix}-pale-{color}"
```

The progress-bar fill reuses the same color as a `bg-*` class: `preg_replace('/^text-/', 'bg-', $accent_class)`.

Output (dark theme, custom accent):

```html
<div class="cwgb-form-sidebar cwgb-form-sidebar--dark"
     data-cwgb-step-target="{step_target}" data-cwgb-accent-class="text-orange">
    <div class="cwgb-form-progress mb-3" aria-label="Step 1 of 3">
        <div class="cwgb-form-progress-text d-flex justify-content-between align-items-center mb-2">
            <span class="text-white small"><span class="cwgb-form-progress-current">1</span> of <span class="cwgb-form-progress-total">3</span></span>
            <span class="cwgb-form-sidebar-percent small fw-semibold text-orange">33%</span>
        </div>
        <div class="progress" style="height:4px">
            <div class="progress-bar bg-orange" role="progressbar" style="width:33%" ...></div>
        </div>
    </div>
    <ul class="cwgb-form-sidebar-steps list-unstyled mb-0">
        <li class="cwgb-form-sidebar-step cwgb-form-sidebar-step--active" data-step="1">
            <span class="cwgb-form-sidebar-step-num fw-semibold text-orange">01.</span>
            <span class="cwgb-form-sidebar-step-title fw-semibold text-orange">Step 1 Title</span>
        </li>
        <!-- ...one <li> per Form Page, data-step matches .cwgb-form-step[data-step] -->
    </ul>
</div>
```

No card/badge wrapper — plain text, zero-padded step number (`01.`, `02.`...) followed by the title. Only Bootstrap/theme color utility classes are used, no custom SCSS.

Step text color states: **active** `{accent} fw-semibold`; **everything else** (pending or already-passed) uses a full-opacity base color — `text-dark` (light theme) / `text-white` (dark theme), never Bootstrap's semi-transparent `text-muted`/`text-white-50`. Those opacity-based "muted" tokens read fine on a plain white/near-black background but wash out badly once the panel sits on a saturated custom background (a yellow/orange card, say) — full opacity keeps every step legible regardless of what's behind it. The `--done` step still gets its own `cwgb-form-sidebar-step--done` class (a hook for custom CSS) even though its color matches pending by default.

**`$step_target`** is the value written to `data-cwgb-step-target`, used by JS to find the panel regardless of where it lives in the DOM:
- Inline mode: the form's own element id (`$form_element_id`) — the panel is nested inside `<form>` anyway, so this is mostly redundant but keeps the two modes structurally identical.
- Shortcode mode: the Block ID passed to `[codeweber_form_steps id="..."]`, which must equal the form's actual `<form id="...">` (already true, since `$form_element_id = $block_id ?: $form_unique_id`).

**`data-cwgb-accent-class`** on the same wrapper lets `form-multipage.js` re-apply the correct accent class when it re-marks a step active after navigation, instead of hardcoding `text-primary`. It also reads `cwgb-form-sidebar--dark` off the wrapper to pick `text-white` vs `text-dark` as the base color for non-active steps.

#### `[codeweber_form_steps]` shortcode

Registered in `CodeweberFormsShortcode` (`codeweber-forms-shortcode.php`), alongside `[codeweber_form]`:

```php
add_shortcode('codeweber_form_steps', [$this, 'render_steps_shortcode']);
```

`render_steps_shortcode($atts)` looks for the Form block whose `blockId` matches `id`, in order:
1. **Fast path** — if `id` matches `form-{cptId}` (the auto-generated pattern), fetches that `codeweber_form` CPT post directly and searches its content.
2. **Current page** — `parse_blocks(get_post()->post_content)`, recursive search for a `codeweber-blocks/form` block.
3. **CPT scan** — as a last resort, loops over all published `codeweber_form` posts searching for a matching `blockId` (covers a manually-overridden Block ID on a CPT form).

This matters because a CPT-backed form is usually embedded via `[codeweber_form id="128"]` / the **Form Selector** block, which only stores a `formId` reference on the page — the actual Form block (pages, `blockId`, `sidebarStepNav`, theme/accent attrs) lives in the CPT post's own `post_content`, not the page embedding it. Searching only the current page (step 2 alone) would silently return `''` for the common case.

Once found: bails if `sidebarStepNav` isn't enabled, else collects `pageTitle` + `sidebarTheme`/`sidebarAccentColor`/`sidebarAccentColorType` from the block's attrs and calls `render_sidebar_steps_html()`.

#### Per-step heading

When `sidebarStepNav` is enabled (either mode), each `.cwgb-form-step` gets its own `<h5 class="mb-4 text-primary">{pageTitle}</h5>` at the top — shown/hidden automatically with the step via the existing `display:none` toggling, no extra JS. In classic (non-sidebar) mode the title instead appears inside the top progress bar (`.cwgb-form-progress-title`), as before — unchanged.

#### JS sync (`form-multipage.js`)

`getStepScope(form)` finds the right root to query for progress/sidebar elements:

```js
function getStepScope(form) {
    if (form.querySelector('.cwgb-form-progress')) return form;
    return document.querySelector('[data-cwgb-step-target="' + form.id + '"]') || form;
}
```

- Classic mode and inline sidebar mode: the panel is a descendant of `<form>`, so `form.querySelector('.cwgb-form-progress')` already finds it → scope is the form itself.
- Shortcode mode: nothing matches inside `<form>`, so it falls back to a page-wide lookup by `data-cwgb-step-target`, matching the standalone panel rendered by the shortcode.

`updateProgress()` uses this `scope` (not `form`) for every lookup, then additionally, for each `.cwgb-form-sidebar-step`:
- **Hides** the `<li>` (`style.display = 'none'`) when its step number isn't in `visibleSteps` — i.e. it was skipped by page conditional logic. Recalculated on every step navigation and field `change`, same trigger as the progress percentage, so the list never shows a step the user won't actually see.
- Otherwise toggles `cwgb-form-sidebar-step--active` / `--done` and the matching badge/title classes based on the step's position in `visibleSteps` relative to the current step.

Backward compatibility: when `sidebarStepNav` is `false` (default), renderer output is byte-for-byte identical to before this feature was added.

### localStorage Persistence

`form-multipage.js` saves form state to `localStorage` after every field change and step navigation. State is restored on page reload.

**Storage key:** `cwf_mp_{formId}`

**Stored payload:**
```json
{
    "step": 2,
    "fields": { "name": "John", "subject": "sales" },
    "expires": 1716921600000
}
```

**TTL:** 24 hours from last save. Expired data is discarded on load.

**Excluded from storage:**
- `form_nonce`, `_wpnonce`, `cwf_token`, `form_id`, `form_honeypot` — security tokens
- `type="file"` — file inputs cannot be serialised

**Restore logic** (`restoreFieldValues`):
1. Radio buttons — matched by `input[type="radio"][name="…"]`, sets `checked` on matching value
2. Checkboxes — matched by `input[type="checkbox"][name="…"]`, array comparison
3. Everything else — `el.value = val`, skipping `type="file"`

> Using explicit type selectors (not `querySelector('[name="…"]')`) prevents a radio being detected as a generic input when `radio.type` is not checked.

### Navigation Flow

```
Next click
  → validateStep(activeStep)   // HTML5 + phone-mask custom validity
  → findNextStep(+1)           // skips pages with shouldSkipPage() === true
  → saveState()
  → goToStep(targetStep)

Back click
  → findNextStep(-1)           // same skip logic in reverse
  → saveState()
  → goToStep(targetStep)

Field change
  → saveState()
  → getVisibleSteps()          // recalculate for progress bar
  → updateProgress()
```

### Per-step Validation

Before advancing, `validateStep(stepEl)` runs:

1. Phone mask fields (`input[type="tel"][data-mask]`) — sets `setCustomValidity` based on whether the value has real digits and no `_` placeholders
2. All fields — `el.reportValidity()` on first invalid element, returns `false`

Back navigation never validates (users can go back freely).

### Reset After Successful Submit

On `codeweberFormSubmitted` event (dispatched by `form-submit-universal.js`):

```javascript
document.addEventListener('codeweberFormSubmitted', function (e) {
    if (String(e.detail.formId) === String(formId)) {
        clearState(formId);   // remove localStorage entry
        currentStep = 1;
        form.reset();         // clear all field values
        goToStep(form, 1, totalSteps, pageTitles);
    }
});
```

This ensures users who submit a form inside a modal see a clean first step if they open the modal again.

### Dynamic Init (Modal Support)

Forms added to the DOM after initial load (e.g. loaded into a modal) are initialised on the `codeweberFormOpened` event:

```javascript
document.addEventListener('codeweberFormOpened', function () {
    document.querySelectorAll('.cwgb-form-multipage').forEach(function (form) {
        if (!form.dataset.cwgbMpInit) {
            form.dataset.cwgbMpInit = '1';
            initForm(form);
        }
    });
});
```

The `data-cwgb-mp-init` flag prevents double-initialisation if the event fires multiple times.

---

## Field Conditional Logic

Field-level conditional logic shows or hides individual **Form Field** blocks based on values of other fields within the same form page.

### Data Attributes

The PHP renderer writes these attributes on the field wrapper `.cwgb-form-field-wrapper`:

| Attribute | Values | Description |
|-----------|--------|-------------|
| `data-cond-action` | `show` \| `hide` | Show the field when rules match; or hide it |
| `data-cond-match` | `all` \| `any` | AND logic (all rules must match) or OR logic |
| `data-cond-rules` | JSON string | Array of rule objects |

**Rule object structure:**
```json
{ "field": "subject", "operator": "is", "value": "support" }
```

### Operators

| Operator | Matches when |
|----------|-------------|
| `is` | field value equals `value` (case-insensitive) |
| `is_not` | field value does not equal `value` |
| `contains` | field value includes `value` as substring |
| `not_contains` | field value does not include `value` |
| `is_empty` | field value is empty / unchecked |
| `is_not_empty` | field value is not empty |

### JavaScript Engine (`form-conditional.js`)

- Listens to `change` and `input` events on the form
- On each event, re-evaluates all `[data-cond-action]` wrappers
- Sets `display:none` / `display:''` and `disabled` on fields inside hidden wrappers (so disabled fields are excluded from submission)

### Gutenberg Editor

In the **Form Field** block Inspector sidebar → **Conditional Logic** panel:

1. Toggle "Enable Conditional Logic"
2. Choose action: **Show** or **Hide** this field
3. Choose match: **All** / **Any**
4. Add rules:
   - Select field (dropdown lists all `fieldName` values in the same form)
   - Select operator
   - Enter value (or leave empty for `is_empty`/`is_not_empty`)

---

## Page Conditional Logic

Page-level conditional logic shows or skips entire **Form Page** blocks based on values of any fields filled in previous steps.

### Data Attributes

Written on the `.cwgb-form-step` div by the PHP renderer (`codeweber-forms-renderer.php`):

| Attribute | Values | Description |
|-----------|--------|-------------|
| `data-page-cond-action` | `show` \| `skip` | `show`: display page only when rules match; `skip`: skip page when rules match |
| `data-page-cond-match` | `all` \| `any` | AND / OR logic |
| `data-page-cond-rules` | JSON string | Same rule object format as field conditional logic |

Only written when `pageConditionalLogic === true` and `pageConditionalRules` is non-empty.

### Logic in `form-multipage.js`

**`shouldSkipPage(form, stepEl)`** — returns `true` if the page should be hidden:

```javascript
// action = 'show': page is shown only when condition is met
//   → skip if condition is NOT met
// action = 'skip': page is skipped when condition is met
//   → skip if condition IS met

return action === 'show' ? !conditionMet : conditionMet;
```

**`getVisibleSteps(form, totalSteps)`** — returns array of step numbers that are NOT skipped:

```javascript
// e.g. [1, 3, 4] if step 2 is skipped
var visible = [];
for (var i = 1; i <= totalSteps; i++) {
    var stepEl = form.querySelector('.cwgb-form-step[data-step="' + i + '"]');
    if (stepEl && !shouldSkipPage(form, stepEl)) visible.push(i);
}
return visible.length > 0 ? visible : [1];
```

**`findNextStep(form, from, direction, totalSteps)`** — finds next non-skipped step:

```javascript
// direction: +1 (Next) or -1 (Back)
var step = from + direction;
while (step >= 1 && step <= totalSteps) {
    var stepEl = form.querySelector('.cwgb-form-step[data-step="' + step + '"]');
    if (stepEl && !shouldSkipPage(form, stepEl)) return step;
    step += direction;
}
return from; // no valid step found — stay on current
```

### Progress Bar Recalculation

`getVisibleSteps()` is called on every field `change` event and every navigation. `updateProgress()` receives the result:

```javascript
function updateProgress(form, currentStep, totalSteps, pageTitles, visibleSteps) {
    var dispCurrent = visibleSteps.indexOf(currentStep) + 1; // position in visible list
    var dispTotal   = visibleSteps.length;                   // count of visible steps
    // updates .cwgb-form-progress-current, .cwgb-form-progress-total, progress-bar width
}
```

This means the progress bar always reflects only the pages the user will actually see, and updates live as the user fills in the fields that control visibility.

### Supported Operators

Same as field-level conditional logic (see table above): `is`, `is_not`, `contains`, `not_contains`, `is_empty`, `is_not_empty`.

Multi-value fields (checkbox groups, radio buttons) are handled in `getPageFieldValues()`:
- **Checkbox** — returns array of all checked values
- **Radio** — returns array with single checked value, or empty array
- **Text/select/textarea** — returns array with single string value

### Gutenberg Editor

In the **Form Page** block Inspector sidebar → **Conditional Logic** panel:

1. Toggle "Enable Conditional Logic"
2. Choose action: **Show** (show this page only when rules match) or **Skip** (skip this page when rules match)
3. Choose match: **All** / **Any**
4. Add rules:
   - Select field — dropdown lists all `form-field` blocks from **all pages** in the parent form (via `useSelect` traversal)
   - Select operator
   - For select / radio / checkbox fields: value is a dropdown of the field's own options
   - For other field types: free-text value input

> **Important:** Rules can reference fields from any page, including later pages. Evaluate rules only after the user has visited the relevant page, otherwise the condition may be evaluated against an empty value.

---

## Hooks & Events

### PHP Actions (Server)

#### `codeweber_form_before_send`

Fires **before** form submission is processed.

**Use case:** Pre-submission validation, logging

```php
add_action('codeweber_form_before_send', function($form_id, $form_data, $fields) {
    // $form_id: int - Form post ID (123)
    // $form_data: array - Form configuration
    // $fields: array - Submitted field values ['name' => 'John', 'email' => '...']

    // Validate custom field
    if (empty($fields['custom_field'])) {
        throw new Exception('Custom field is required');
    }

    // Log submission
    error_log("Form $form_id submitted by " . $fields['email']);
}, 10, 3);
```

#### `codeweber_form_after_send`

Fires **after** email is sent successfully.

**Use case:** Integration with third-party services, CRM

```php
add_action('codeweber_form_after_send', function($form_id, $form_data, $submission_id) {
    // $form_id: int - Form post ID
    // $form_data: array - Form config
    // $submission_id: string - Unique submission ID

    // Send to external API
    wp_remote_post('https://api.example.com/leads', [
        'body' => json_encode([
            'form_id' => $form_id,
            'submission_id' => $submission_id,
        ])
    ]);
}, 10, 3);
```

#### `codeweber_form_saved`

Fires **when** submission is saved to database.

**Use case:** Notifications, webhooks

```php
add_action('codeweber_form_saved', function($submission_id, $form_id, $form_data) {
    // Send to Slack
    wp_remote_post('https://hooks.slack.com/...', [
        'body' => json_encode([
            'text' => "New form submission: $submission_id"
        ])
    ]);
}, 10, 3);
```

#### `codeweber_form_send_error`

Fires when **error occurs**.

**Use case:** Error logging, alerting

```php
add_action('codeweber_form_send_error', function($form_id, $form_data, $error) {
    // Log error
    error_log("Form $form_id error: " . $error);

    // Send admin alert
    wp_mail(get_option('admin_email'), 'Form Error', $error);
}, 10, 3);
```

#### `codeweber_form_opened`

Fires when **form is rendered** on frontend.

**Use case:** Analytics tracking, form impressions

```php
add_action('codeweber_form_opened', function($form_id) {
    // Log to analytics
    error_log("Form $form_id viewed");
}, 10, 1);
```

### PHP Filters (Server, REST submit)

Оба фильтра вызываются в `CodeweberFormsAPI::submit_form()` (`codeweber-forms-api.php`) и работают для **всех** форм, включая встроенные строковые (`resume`, `faq`, `newsletter`…).

#### `codeweber_forms_submit_settings`

Вызывается сразу после `get_form_settings()`, до валидации полей. Позволяет переопределить настройки формы (получателя, заголовок письма, имя в БД) или **отклонить отправку**.

```php
add_filter('codeweber_forms_submit_settings', function ($form_settings, $form_id, $context) {
    // $context = ['fields' => [...], 'form_type' => 'resume', 'file_ids' => [...], 'consents' => [...]]
    if ((string) $form_id !== 'resume') {
        return $form_settings;
    }
    if (empty($context['file_ids'])) {
        return new WP_Error('file_required', __('Please attach your resume.', 'codeweber'), ['status' => 400]);
    }
    $form_settings['recipientEmail'] = 'hr@example.com';
    $form_settings['formTitle']      = 'Отклик на вакансию';   // тема/заголовок письма
    $form_settings['submissionName'] = 'Отклик на вакансию';   // form_name в таблице отправок
    return $form_settings;
}, 10, 3);
```

- Возврат `WP_Error` → REST отвечает ошибкой, отправка не сохраняется. Статус берётся из `data.status` (по умолчанию 400).
- `submissionName` — серверное имя отправки для колонки `form_name`; имеет приоритет над `data-form-name` из браузера (тот можно подделать).

#### `codeweber_forms_submit_fields`

Вызывается после `sanitize_fields()`. Позволяет убрать служебные поля и добавить свои (порядок ключей = порядок в письме и в админке).

```php
add_filter('codeweber_forms_submit_fields', function ($fields, $form_id, $form_type) {
    unset($fields['vacancy_id']);
    return ['vacancy' => 'Менеджер по продажам'] + $fields;
}, 10, 3);
```

Пример использования обоих фильтров — `functions/vacancies/vacancy-application.php` (см. [Встроенная форма «Резюме»](#встроенная-форма-резюме--отклик-на-вакансию)).

### JavaScript Events (Browser)

#### `codeweberFormOpened`

Fires when form loaded on page.

```javascript
document.addEventListener('codeweberFormOpened', function(event) {
    const { formId, form } = event.detail;

    // Track in Google Analytics
    if (window.gtag) {
        gtag('event', 'form_view', { form_id: formId });
    }
});
```

#### `codeweberFormSubmitting`

Fires **before** submission. Can cancel with `preventDefault()`.

```javascript
document.addEventListener('codeweberFormSubmitting', function(event) {
    const { formId, form, formData } = event.detail;

    // Custom validation
    if (formData.age < 18) {
        alert('Must be 18+');
        event.preventDefault();
    }
});
```

#### `codeweberFormInvalid`

Fires when **validation fails**.

```javascript
document.addEventListener('codeweberFormInvalid', function(event) {
    const { formId, message } = event.detail;
    console.error(`Form ${formId} validation error: ${message}`);
});
```

#### `codeweberFormSubmitted`

Fires on **successful** submission.

```javascript
document.addEventListener('codeweberFormSubmitted', function(event) {
    const { formId, submissionId, message } = event.detail;

    // Close modal
    const modal = form.closest('.modal');
    if (modal && window.bootstrap) {
        bootstrap.Modal.getInstance(modal)?.hide();
    }

    // Redirect
    window.location.href = '/thank-you';
});
```

#### `codeweberFormError`

Fires on **submission error**.

```javascript
document.addEventListener('codeweberFormError', function(event) {
    const { formId, message } = event.detail;
    console.error(`Form ${formId} error: ${message}`);
});
```

---

## Email Templates

### Default Templates

System includes pre-built templates:

- `default` - Standard notification email
- `user-confirmation` - Auto-reply to user
- `newsletter` - Newsletter signup confirmation
- `custom` - Custom template (editable)

### Email Template Variables

Variables available in templates:

```php
{form_title}           // Form name
{form_id}              // Form post ID
{submission_id}        // Unique submission ID
{submission_date}      // Date/time of submission
{sender_email}         // User's email if available
{sender_name}          // User's name if available
{field_name}           // Value of specific field
{all_fields}           // HTML table of all fields
{submission_link}      // Link to submission in admin
```

### Editing Templates

1. Go to **Form Submissions → Email Templates**
2. Select template from dropdown
3. Edit HTML/variables
4. Save changes

### Custom Template

Create template in code:

```php
$template = '<h2>{form_title}</h2>
<p>New submission received:</p>
<table>
    <tr><td>Date:</td><td>{submission_date}</td></tr>
    <tr><td>Email:</td><td>{sender_email}</td></tr>
    <tr><td>Message:</td><td>{field_message}</td></tr>
</table>
<p><a href="{submission_link}">View in admin</a></p>';
```

---

## REST API

### Endpoints

#### GET `/wp-json/codeweber-forms/v1/forms/{id}`

Get form configuration.

**Response:**
```json
{
    "id": 123,
    "title": "Contact Form",
    "fields": [...],
    "settings": {...}
}
```

#### POST `/wp-json/codeweber-forms/v1/submit`

Submit form.

**Request:**
```json
{
    "formId": 123,
    "fields": {
        "name": "John Doe",
        "email": "john@example.com",
        "message": "Hello!"
    }
}
```

**Response:**
```json
{
    "success": true,
    "message": "Thank you!",
    "submission_id": 53,
    "files_count": 1
}
```

> Ссылки на загруженные файлы (`file_urls`) в ответе больше **не возвращаются** — файлы закрыты от прямого доступа (см. [Прикреплённые файлы](#прикреплённые-файлы-закрытый-доступ)).

#### POST `/wp-json/codeweber-forms/v1/form-opened`

Track form view.

**Request:**
```json
{
    "formId": 123
}
```

#### POST `/wp-json/codeweber-forms/v1/upload`

Upload file.

**Request:** multipart/form-data

**Response:**
```json
{
    "success": true,
    "fileId": "file-123",
    "fileName": "resume.pdf"
}
```

---

## Admin Interface

### Submissions Page

Access via **Form Submissions → All Submissions**

**Features:**
- View all submissions
- Filter by form, status, date range
- Search by content
- Mark as read/archived/deleted
- Download attachments
- View full submission details
- Export to CSV

### Settings

Access via **Form Submissions → Settings**

**Options:**
- Enable/disable submission saving
- Email configuration defaults
- Rate limiting settings
- Honeypot field configuration
- One-time token protection (Security section)

### Email Templates

Access via **Form Submissions → Email Templates**

**Edit:**
- Admin notification email
- User confirmation email
- Custom email templates

---

---

## Security

### Уровни защиты форм

Система использует многоуровневую защиту от спама и ботов:

| Уровень | Механизм | Что блокирует |
| ------- | -------- | ------------- |
| 1 | **WP Nonce** (`X-WP-Nonce` header) | Прямые POST-запросы без загрузки страницы |
| 2 | **Honeypot** | Простых ботов, заполняющих все поля |
| 3 | **One-time token** | Повторные отправки с одним nonce |
| 4 | **Rate limiting** | Массовые отправки с одного IP |

### Прикреплённые файлы: закрытый доступ

**Файл:** `functions/integrations/codeweber-forms/codeweber-forms-file-access.php`

Файлы из форм (резюме, документы) — персональные данные. Прямые ссылки на них не работают, скачать можно только из админки.

**Как устроено:**

| Что | Как |
|-----|-----|
| Папка | `uploads/codeweber-forms/` (постоянные: `YYYY/MM/`, временные: `temp/`) |
| Запрет прямого доступа | `codeweber_forms_protect_files_dir()` пишет `.htaccess` (`Require all denied`, для Apache 2.2 — `Deny from all`) и `index.php` в корень и `temp/`. Вызывается из `ensure_temp_directory()` и один раз на `admin_init` (опция `codeweber_forms_dir_protection` = `CODEWEBER_FORMS_DIR_PROTECTION_VERSION`) |
| Имя файла на диске | `codeweber_forms_random_file_name($ext)` → 32 hex-символа + расширение (имя не угадать). Оригинальное имя хранится в `files_data[].file_name` |
| Хранение пути | `files_data[].file_rel` = `codeweber-forms/2026/12/<hex>.pdf` (относительно uploads) + `file_path`. **`file_url` больше не пишется** |
| Чтение пути | `codeweber_forms_resolve_file_path($file)` — порядок `file_rel` → `file_path` → `file_url` (старые записи); `realpath` обязан быть внутри uploads, иначе `''` |
| Скачивание | `codeweber_forms_file_download_url($submission_id, $index, $inline = false)` → `admin-post.php?action=codeweber_forms_file&submission=&file=&_wpnonce=` |
| Обработчик | `admin_post_codeweber_forms_file`: `manage_options` → `check_admin_referer('codeweber_forms_file_{id}_{idx}')` → отдаёт файл с `Content-Disposition: attachment` (или `inline` для картинок/PDF при `inline=1`) и `X-Content-Type-Options: nosniff` |
| Плоский список | `codeweber_forms_flatten_files($files_data)` — понимает и вложенную карту CF7 |

**Gotchas:**

- **nginx без Apache** `.htaccess` не читает — на таком хостинге нужен `location ~* /wp-content/uploads/codeweber-forms/ { deny all; }`.
- Гость по ссылке скачивания получает «У вас нет прав на скачивание этого файла.», протухший nonce — стандартное «Ссылка устарела».
- SVG не показывается превью в админке (исключён из `$is_image`), только кнопка «Скачать».
- Вложения в письме администратору уходят только при включённом SMTP (путь `wp_mail` без SMTP вложений не прикладывает).

### One-time Token (cwf_token)

**Файл:** `functions/integrations/codeweber-forms/codeweber-forms-token.php`  
**Класс:** `CodeweberFormsToken`

**Механизм:**

```text
1. PHP рендерит форму → генерирует UUID → set_transient('cwf_token_' . $uuid, $form_id, 1800)
2. UUID вставляется в <input type="hidden" name="cwf_token">
3. JS передаёт токен в payload при отправке
4. API проверяет: get_transient() → delete_transient() → true/false
5. Повторная отправка с тем же токеном → 403 invalid_token
```

**Ключевые свойства:**

- TTL: 30 минут
- One-use: transient удаляется сразу после проверки
- Формат: UUID v4 (`/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/`)
- Работает для всех форм: CPT, inline блоки, шорткод

**Отключение (если сбой с transients/кешем):**

`Форма → Настройки → Security → One-time Form Token` — снять галку.

Или программно:

```php
$options = get_option('codeweber_forms_options', []);
$options['token_enabled'] = false;
update_option('codeweber_forms_options', $options);
```

**API-методы:**

```php
// Генерация (в render_from_config())
$token = CodeweberFormsToken::generate($form_id);
// → UUID, сохранён в transient cwf_token_{uuid}

// Верификация (в submit_form())
$ok = CodeweberFormsToken::verify($token);
// → true (и transient удалён) или false
```

### Phone Mask Validation

Поля `type="tel"` с маской (`data-mask`) имеют особенность: при фокусе маска
заполняет поле символами `+7 (___) ___-__-__`, что не является пустой строкой.
HTML5 `required` считает такое поле заполненным.

**Решение:** перед каждым вызовом `form.checkValidity()` JS устанавливает
`setCustomValidity` для замаскированных телефонных полей:

```javascript
// form-submit-universal.js — выполняется в двух местах:
// 1. В обработчике клика кнопки (до checkValidity)
// 2. В submitHandler (до checkValidity)

form.querySelectorAll('input[type="tel"][data-mask]').forEach(function(input) {
    const value = input.value || '';
    const hasRealDigits = value.replace(/\D/g, '').length > 0 && !value.includes('_');
    if (input.required && !hasRealDigits) {
        input.setCustomValidity('Введите номер телефона');
    } else {
        input.setCustomValidity('');
    }
});
```

Условие `hasRealDigits`:

- `''` → нет цифр → invalid ✓
- `'+7 (___) ___-__-__'` → содержит `_` → invalid ✓
- `'+7 (999) 123-45-67'` → цифры есть, нет `_` → valid ✓

---

## Best Practices

### Security Best Practices

1. **Always sanitize user input** - System does this, but verify in hooks
2. **Validate on both frontend and backend** - Don't trust client-side validation
3. **Enable honeypot** - Catches most bots
4. **Enable rate limiting** - Prevent spam attacks
5. **Use nonce verification** - System does this automatically

### Performance

1. **Cache form HTML** - For frequently rendered forms
2. **Limit file uploads** - Set reasonable file size limits
3. **Use indexed database fields** - For filtering/searching
4. **Archive old submissions** - Don't let database grow unbounded

### UX

1. **Clear success/error messages** - Users need feedback
2. **Progressive enhancement** - Forms work without JS
3. **Accessible field labels** - Use descriptive labels
4. **Mobile-friendly layout** - Test on mobile devices
5. **Auto-save drafts** - For long forms

### Integrations

1. **Send to CRM** - Via `codeweber_form_after_send` hook
2. **Webhook notifications** - To Slack, Teams, etc.
3. **Newsletter subscription** - Auto-subscribe users
4. **Lead scoring** - Qualify leads before sending to sales
5. **Automation** - Zapier, Make.com, IFTTT

---

## Form Name & Analytics Tracking

### How `data-form-name` is set

Every rendered form gets a `data-form-name` attribute on the `<form>` element. This attribute is used by:

- **UIS/Comagic** — `form_name` field in `addOfflineRequest()`
- **Database** — `form_name` column in `wp_codeweber_forms_submissions`
- **Email templates** — `{form_name}` placeholder

**Priority chain (renderer):**

```
internalName (shortcode attr) → cptTitle (CPT post_title) → formTitle (block visual title) → 'Contact Form'
```

**CPT forms** (`codeweber_form` post type): `post_title` of the CPT record is always used as the form name. This is passed via `settings['cptTitle']` in `render_from_cpt()` → `render_from_config()`.

**Built-in forms** (event registration, callback, etc.): set `data-form-name` directly on the `<form>` element in PHP (see `codeweber-forms-default-forms.php`).

**Document email form** (Gutenberg button block): sets `data-form-name` in JS inside `initDocumentEmailForm()` in `restapi.js`.

### How the name reaches the database

1. JS (`form-submit-universal.js:308`): `config.formName = form.dataset.formName || ''`
2. JS sends `form_name` field in POST body to REST API
3. API (`api.php`): Priority 1 — uses `form_name` from request if non-empty; Priority 2 — falls back to CPT `post_title` by `form_id` if Priority 1 empty

> **Gotcha:** If `data-form-name` renders as `"Contact Form"`, JS sends that string and API Priority 2 (CPT post_title) is **never reached**. Always verify that `data-form-name` on the rendered `<form>` element contains the actual form name.

### How the name reaches UIS (Comagic)

Child-theme file `functions/integrations/uis-forms.js` listens to:

- `codeweberFormSubmitting` → captures `form.dataset.formName`
- `codeweberFormSubmitted` → calls `Comagic.addOfflineRequest({ form_name: ... })`

---

## Troubleshooting

### Form Not Appearing

- Check form is published
- Verify correct form ID in shortcode
- Check browser console for JS errors
- Verify REST API is accessible

### Emails Not Sending

- Check SMTP configuration in Redux
- Verify recipient email in form settings
- Check `wp-content/debug.log` for errors
- Test with `wp_mail()` directly

### Submissions Not Saving

- Check database table exists: `wp_codeweber_forms_submissions`
- Verify `saveSubmissions` setting is enabled
- Check file permissions on database

### Validation Not Working

- Check field configuration
- Verify validation rules are set
- Check JavaScript console for errors
- Test backend validation separately

---

## Related Documentation

- **[HOOKS_REFERENCE.md](../api/HOOKS_REFERENCE.md)** — Complete hooks catalog
- **[REST_API_REFERENCE.md](../api/REST_API_REFERENCE.md)** — REST endpoints
- **[CF7_INTEGRATION.md](CF7_INTEGRATION.md)** — Contact Form 7 compatibility
- **[CPT_CATALOG.md](../cpt/CPT_CATALOG.md)** — codeweber_form CPT details
