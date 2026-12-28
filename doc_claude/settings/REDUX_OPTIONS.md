# Redux Options Reference

Complete catalog of all theme settings stored in Redux Framework (`redux_demo` option).

---

## Overview

CodeWeber stores all theme settings in **Redux Framework** under the option key `redux_demo`. Settings are organized in sections within the WordPress admin under **Theme Settings** (Appearance → CodeWeber Theme Settings).

**Access in code:**
```php
// Using Codeweber_Options wrapper
$value = Codeweber_Options::get('option_key', 'default_value');

// Or direct Redux
$opts = get_option('redux_demo', []);
$value = $opts['option_key'] ?? 'default_value';

// Check if Redux is ready
if (Codeweber_Options::is_ready()) { ... }
```

---

## Settings Structure

All settings organized by section:

| Section | Purpose | Keys | File |
|---------|---------|------|------|
| Header | Header configuration | `global-header-type`, `custom-header`, ... | `header.php` |
| Page Header | Page header configuration | `global_page_header_type`, `custom_page_header`, ... | `page-header.php` |
| Footer | Footer configuration | `global_footer_type`, `custom-footer`, ... | `footer.php` |
| Theme Style | Colors, fonts, buttons | `opt-select-color-theme`, `opt_button_select_style`, ... | `style.php` |
| Company Details | Company information | `text-about-company`, `juri-country`, ... | `company-details.php` |
| Contacts | Contact information | `e-mail`, `phone_01`, ... | `contacts.php` |
| API Settings | External API keys | `dadata`, `yandexapi`, `smsruapi` | `api.php` |
| Social Networks | Social media links | `facebook`, `twitter`, `instagram`, ... | `socials.php` |
| Yandex Maps | Map configuration | `yandex_map`, `yandex_coordinates`, ... | `yandex-maps-settings.php` |
| Custom Post Types | Per-CPT settings | `single_header_select_*`, `archive_template_select_*`, ... | `cpt-type.php` |
| Floating Elements | HTML blocks pinned to the screen | `floating_elements_enabled`, `floating_elements_items` | `floating-elements.php` |

---

## Header Settings

**Section ID:** `header`
**File:** `redux-framework/sample/sections/codeweber/header.php`

### Global Header Type

```php
'global-header-type' => '1' | '2'
// '1' = Base (use built-in header models with styling)
// '2' = Custom (use custom header CPT post)
```

### Base Header Options (when global-header-type = '1')

```php
'header-rounded' => '1' | '2' | '3'
// '1' = rounded (default)
// '2' = rounded-pill
// '3' = none (sharp corners)

'header-color-text' => '1' | '2'
// '1' = Dark text on light background
// '2' = Light text on dark background
// Default: '1'

'header-background' => '1' | '2' | '3'
// '1' = Solid-Color
// '2' = Soft-Color (pastel)
// '3' = Transparent
// Default: '1'

'solid-color-header' => 'primary' | 'secondary' | ... (from colors.json)
// Color for solid background
// Default: 'light'

'soft-color-header' => 'soft-primary' | 'soft-secondary' | ...
// Color for soft (pastel) background
// Default: 'soft-light'

'global-header-model' => '1' | '2' | ... | '9'
// Built-in header design model (not used when global-header-type = '1')
```

### Custom Header (when global-header-type = '2')

```php
'custom-header' => 123  // Post ID of custom header CPT
```

### Per-Post-Type Header (Base Mode Only)

```php
'single_header_select_{post_type}' => 'default' | 'custom_header_id' | ''
// Example: 'single_header_select_staff' => 456
// Override for single posts of this type

'archive_header_select_{post_type}' => 'default' | 'custom_header_id' | ''
// Example: 'archive_header_select_post' => 789
// Override for archive pages of this type
```

### Mobile Menu

```php
'header-menu-breakpoint' => 'lg' | 'xl' | 'xxl'
// Ширина, ниже которой основное меню сворачивается в гамбургер (lg = 992px, xl = 1200px, xxl = 1400px).
// Default: 'lg'. Видно при любом global-header-type: действует на шапки из templates/header/
// и на блок Navbar плагина (атрибут mobileBreakpoint = '' — «Как в настройках темы»).
// Читать через codeweber_header_breakpoint() — пустое/неизвестное значение даёт 'lg'.
// Подробнее: doc_claude/templates/TEMPLATE_SYSTEM.md → «Mobile Menu Breakpoint».

'social-icon-type-mobile-menu' => '1' | '2' | '3'
// Icon style in mobile menu: filled | outlined | etc.

'social-button-style-mobile-menu' => '1' | '2' | '3'
// Button style: default | solid | etc.

'social-button-size-mobile-menu' => 'sm' | 'md' | 'lg'
// Icon size

'mobile-menu-background' => 'primary' | 'secondary' | ... (from colors.json)
// Mobile menu background color
// Default: 'white'
```

### Off-Canvas Panel

```php
'global-header-offcanvas-right' => true | false
// Show off-canvas panel (slide-out menu) on right side
// Default: true

'social-icon-type' => '1' | '2' | '3'
// Social icon style in off-canvas

'social-button-style-offcanvas' => '1' | '2' | '3'
// Social button style in off-canvas

'social-button-size-offcanvas' => 'sm' | 'md' | 'lg'
// Social icon size in off-canvas

'sort-offcanvas-right' => [...] (repeater)
// Order of items in right off-canvas (widgets, sidebars, etc.)
```

### Top Bar

```php
'header-topbar-enable' => true | false
// Show header top bar above main navigation
// Default: false
```

---

## Page Header Settings

**Section ID:** `global-page-header`
**File:** `redux-framework/sample/sections/codeweber/page-header.php`

### Global Page Header Type

```php
'global_page_header_type' => '1' | '2'
// '1' = Base (use built-in page header models)
// '2' = Custom (use custom page-header CPT post)
// Default: '1'
```

### Base Page Header Options (when global_page_header_type = '1')

```php
'global_page_header_model' => '1' | '2' | ... | '9'
// Built-in page header design
// Files: templates/pageheader/pageheader-{N}.php
// Default: '1'

'global-page-header-aligns' => '1' | '2' | '3'
// '1' = Left aligned
// '2' = Center aligned
// '3' = Right aligned
// Default: '1'
```

### Custom Page Header (when global_page_header_type = '2')

```php
'custom_page_header' => 456  // Post ID of custom page-header CPT
```

### Per-Post-Type Page Header (Base Mode Only)

```php
'single_page_header_select_{post_type}' => 'default' | 'custom_id' | ''
// Example: 'single_page_header_select_staff' => 789
// Override for single posts of this type

'archive_page_header_select_{post_type}' => 'default' | 'custom_id' | ''
// Override for archive pages of this type
```

### Breadcrumbs

```php
'global-page-header-breadcrumb-enable' => true | false
// Show breadcrumb navigation
// Default: true

'global-page-header-breadcrumb-color' => 'dark' | 'light' | ''
// Text color for breadcrumbs
// Default: '' (inherit)

'global-page-header-breadcrumb-bg-color' => 'primary' | 'secondary' | ... (from colors.json)
// Background color for breadcrumb area
// Default: '' (no background)

'global-bredcrumbs-aligns' => '1' | '2' | '3'
// '1' = Left aligned
// '2' = Center aligned
// '3' = Right aligned
// Default: '1'
```

---

## Footer Settings

**Section ID:** `footer`
**File:** `redux-framework/sample/sections/codeweber/footer.php`

### Global Footer Type

```php
'global_footer_type' => '1' | '2'
// '1' = Base (use built-in footer model)
// '2' = Custom (use custom footer CPT post)
// Default: '1'
```

### Base Footer Options (when global_footer_type = '1')

```php
'global-footer-model' => 1
// Built-in footer design (usually just model 1)
// Default: 1

'footer_color_text' => '1' | '2'
// '1' = Dark text
// '2' = Light text
// Default: '1'

'footer_background' => '1' | '2' | '3'
// '1' = Solid-Color
// '2' = Soft-Color
// '3' = Transparent
// Default: '1'

'footer_solid_color' => 'primary' | 'secondary' | ... (from colors.json)
// Solid background color
// Default: 'light'

'footer_soft_color' => 'soft-primary' | 'soft-secondary' | ...
// Soft background color
// Default: 'soft-light'

'footer-logo-color' => 'primary' | 'secondary' | ...
// Logo color
// Default: 'primary'
```

### Custom Footer (when global_footer_type = '2')

```php
'custom-footer' => 789  // Post ID of custom footer CPT
```

### Per-Post-Type Footer (Base Mode Only)

```php
'single_footer_select_{post_type}' => 'default' | 'custom_id' | 'disable'
// Example: 'single_footer_select_testimonials' => 654
// Override for single posts; 'disable' = no footer

'archive_footer_select_{post_type}' => 'default' | 'custom_id' | 'disable'
// Override for archive pages
```

### Social Icons (Footer)

```php
'social-icon-type-footer' => '1' | '2' | '3'
// Icon style

'social-button-style-footer' => '1' | '2' | '3'
// Button styling

'social-button-size-footer' => 'sm' | 'md' | 'lg'
// Icon size
```

### Off-Canvas Footer

```php
'global_footer_offcanvas_right' => true | false
// Enable off-canvas panel in footer
// Default: true

'sort_offcanvas_footer' => [...] (repeater)
// Order of items in footer off-canvas
```

### Footer Top Bar

```php
'footer_bottomobar_enable' => true | false
// Show bottom bar above actual footer
// Default: true
```

---

## Theme Style Settings

**Section ID:** `themestyle`
**File:** `redux-framework/sample/sections/codeweber/style.php`

### Colors & Logo

```php
'opt-select-color-theme' => 'default' | 'color_name' | ...
// Select theme color scheme (from dist/assets/css/colors/)
// Default: 'default'

'opt-dark-logo' => [
    'url' => 'https://example.com/logo-dark.png',
    'id' => 123,  // Attachment ID
    'title' => 'logo-dark.png'
]
// Dark version of logo (media upload)
// Default: empty

'opt-light-logo' => [...]
// Light version of logo (media upload)
// Default: empty

'opt-logo-type' => 'image' | 'text_svg'
// Logo render mode. 'image' = uploaded logos above (default).
// 'text_svg' = inline SVG icon + text instead of an image.

'opt-logo-dark-svg'  => '<svg ...>...</svg>'  // shown on light backgrounds (.logo-dark)
'opt-logo-dark-text' => 'Brand'
'opt-logo-light-svg' => '<svg ...>...</svg>'  // shown on dark backgrounds (.logo-light)
'opt-logo-light-text'=> 'Brand'
// Only used when opt-logo-type = 'text_svg'. SVG and text are each optional.
// Use currentColor inside the SVG to inherit the text color per theme.
```

**Text + SVG logo.** `get_custom_logo_type($type)`
(`functions/integrations/redux_framework/redux_custom_logos.php`) is the single
entry point used by all headers/footers/offcanvas. When `opt-logo-type` is
`text_svg`, it renders `<span class="logo-text-svg {logo-dark|logo-light}">` with
the SVG (sanitized via `wp_kses`, allowed tags in `codeweber_logo_svg_allowed_tags()`)
and text, reusing the same `.logo-dark` / `.logo-light` CSS visibility toggle as
image logos — so no template changes are needed. If a variant's SVG and text are
both empty, the uploaded image is used as a fallback. Styling: `.logo-text-svg`
in `src/assets/scss/theme/_navbar.scss`.

### Buttons & UI Elements

```php
'opt_button_select_style' => '1' | '2' | '3' | '4'
// '1' = Pill (fully rounded, elongated)
// '2' = Rounded (moderate border radius)
// '3' = Rounder (larger border radius)
// '4' = Square (no border radius)
// Default: '1'

'opt_card_image_border_radius' => '2' | '3' | '4'
// Border radius for post cards and images
// '2' = Rounded, '3' = Rounder, '4' = Square
// Default: '2'

'opt_form_border_radius' => '1' | '2' | '3' | '4'
// Border radius for form elements (input, textarea, select)
// Default: '1'
```

### Typography

```php
// Font settings (from redux-fonts.php)
'opt_font_body' => [...]
// Font family, size, weight, line-height for body text

'opt_font_heading' => [...]
// Font settings for headings

'opt_font_logo' => [...]
// Font settings for logo text
```

### Gulp Build Configuration

```php
// Theme Gulp settings (from theme_gulp.php)
'gulp_build_path' => '/dist'
// Output directory for compiled assets

'gulp_src_scss' => '/src/scss'
// Source SCSS directory

'gulp_use_browsersync' => true | false
// Enable BrowserSync during development
```

---

## Company Details

**Section ID:** `company-details`
**File:** `redux-framework/sample/sections/codeweber/company-details.php`

### About Company

```php
'text-about-company' => 'Company description text...'
// Company description (textarea)
// Shortcode: [redux_option key="text-about-company"]
```

### Legal Address (Юридический адрес)

```php
'juri-country' => 'Россия'      // Country
'juri-region' => 'Краснодарский край'   // Region/State
'juri-city' => 'Краснодар'      // City
'juri-street' => 'ул. Ленина'   // Street
'juri-house' => '123'           // House number
'juri-office' => 'офис 45'      // Office/suite
'juri-postal' => '350000'       // Postal code
```

**Shortcode:** `[address type="juri"]` or full format: `[address type="juri" separator=", " fallback="Address not set"]`

### Actual Address (Фактический адрес)

```php
'fact-country' => '...'  // Same structure as legal address
'fact-region' => '...'
'fact-city' => '...'
'fact-street' => '...'
'fact-house' => '...'
'fact-office' => '...'
'fact-postal' => '...'
```

**Shortcode:** `[address]` or `[address type="fact"]`

---

## Contacts

**Section ID:** `contacts`
**File:** `redux-framework/sample/sections/codeweber/contacts.php`

### Email

```php
'e-mail' => 'contact@example.com'
// Main contact email
// Shortcode: [get_contact field="e-mail"]
// Link: [get_contact field="e-mail" type="link"]
// Styled link: [get_contact field="e-mail" type="link" class="custom-class"]
// Default: 'test@mail.com'
```

### Phone Numbers

```php
'phone_01' => '+7(495)000-00-00'  // Primary phone
'phone_02' => '+7(495)000-00-00'  // Secondary phone
'phone_03' => '+7(495)000-00-00'  // Tertiary phone
'phone_04' => '+7(495)000-00-00'  // Quaternary phone
'phone_05' => '+7(495)000-00-00'  // Quinary phone
```

**Format:** +7(495)XXX-XX-XX, 8(800)XXX-XX-XX, or simple XXX
**Shortcode:** `[get_contact field="phone_01"]`
**Link:** `[get_contact field="phone_01" type="link"]`

### Social Media Profiles

```php
'skype' => 'contact@example.com'
'viber' => '+7(495)000-00-00'
'whatsapp' => '+7(495)000-00-00'
'telegram' => '@mycompany'
'facebook' => 'https://facebook.com/mycompany'
'instagram' => 'https://instagram.com/mycompany'
'twitter' => 'https://twitter.com/mycompany'
'linkedin' => 'https://linkedin.com/company/mycompany'
'youtube' => 'https://youtube.com/channel/...'
'tiktok' => 'https://tiktok.com/@mycompany'
```

**Shortcode:** `[get_contact field="skype"]`

---

## API Settings

**Section ID:** `api`
**File:** `redux-framework/sample/sections/codeweber/api.php`

### DaData (Address Suggestions)

```php
'dadata_enabled' => true | false
// Enable/disable DaData service integration
// Default: false

'dadata' => 'API_KEY_HERE'
// DaData API key (from dadata.ru)

'dadata_secret' => 'SECRET_KEY_HERE'
// DaData secret key

'dadata_scenarios' => 'address'
// Scenario: address, email, phone, name, bank, party
// Default: 'address'
```

**Use case:** Address field auto-completion in forms

### Yandex API

```php
'yandexapi' => 'API_KEY_HERE'
// Yandex API key (for Yandex Maps, Geocoding, etc.)
```

### SMS.ru API

```php
'smsruapi' => 'API_KEY_HERE'
// SMS.ru API key (for sending SMS via SMS.ru service)
```

---

## Social Networks

**Section ID:** `socials`
**File:** `redux-framework/sample/sections/codeweber/socials.php`

```php
'facebook' => 'https://facebook.com/mycompany'
'twitter' => 'https://twitter.com/mycompany'
'instagram' => 'https://instagram.com/mycompany'
'linkedin' => 'https://linkedin.com/company/mycompany'
'youtube' => 'https://youtube.com/channel/...'
'tiktok' => 'https://tiktok.com/@mycompany'
'telegram' => 'https://t.me/mycompany'
'viber' => '+7(495)000-00-00'
'whatsapp' => '+7(495)000-00-00'
'pinterest' => 'https://pinterest.com/mycompany'
'vimeo' => 'https://vimeo.com/mycompany'
'github' => 'https://github.com/mycompany'
```

These are used by:
- Header social icons
- Footer social icons
- Social share buttons
- Contact sidebar

---

## Yandex Maps Settings

**Section ID:** `geomap`
**File:** `redux-framework/sample/sections/codeweber/yandex-maps-settings.php`

### Map Display

```php
'yandex_map' => true | false
// Enable/disable Yandex Maps display
// Default: true

'yandex_coordinates' => [55.751244, 37.618423]
// Latitude and longitude for map center
// Default: Moscow coordinates

'yandex_zoom' => 12
// Zoom level (1-19)
// Default: 12

'yandex_address' => 'Moscow, Russia'
// Display address/placemark label
```

### Map Customization

```php
'yandex_map_height' => '400px'  // Container height

'yandex_map_style' => [...]     // Custom map styling

'yandex_placemarks' => [...]    // Custom placemarks/markers
```

---

## Custom Post Type Settings

**Section ID:** Per-CPT (e.g., `cpt_staff`, `cpt_testimonials`)
**File:** `redux-framework/sample/sections/codeweber/cpt-type.php`

### Per-CPT Options (Dynamic)

For each registered CPT, Redux creates options:

```php
// Template selection (for archive.php, single.php files)
'archive_template_select_{post_type}' => 'default' | 'custom_id'
// Which archive template file to use
// Example: 'archive_template_select_staff'

'single_template_select_{post_type}' => 'default' | 'custom_id'
// Which single template file to use
// Example: 'single_template_select_staff'

// Post type display settings
'custom_title_{post_type}' => 'Custom Title'
// Custom post type name (displayed in admin, etc.)
// Example: 'custom_title_testimonials' => 'Client Testimonials'

'custom_subtitle_{post_type}' => 'Short Description'
// Subtitle for this post type

// Sidebar configuration
'sidebar_position_single_{post_type}' => 'none' | 'left' | 'right'
// Sidebar position on single pages
// Default: 'right'

'sidebar_position_archive_{post_type}' => 'none' | 'left' | 'right'
// Sidebar position on archive pages
// Default: 'right'

'sidebar_breakpoint_{post_type}' => 'always' | 'sm' | 'md' | 'lg' | 'xl'
// Minimum screen width at which sidebar becomes visible
// 'always' = visible on all screens (no d-none, no sticky-sidebar, Bootstrap order classes)
// Default: 'xl'
// Redux: Sidebar Settings → tab Breakpoint
// Helper: get_sidebar_breakpoint($opt_name) in functions/sidebars.php

// Header/Footer per-post-type (see Header/Footer sections above)
'single_header_select_{post_type}' => '...'
'archive_header_select_{post_type}' => '...'
'single_footer_select_{post_type}' => '...'
'archive_footer_select_{post_type}' => '...'
'single_page_header_select_{post_type}' => '...'
'archive_page_header_select_{post_type}' => '...'
```

### Examples

For `staff` CPT:
```php
'archive_template_select_staff' => 'staff_1'
'single_template_select_staff' => 'staff_single_1'
'custom_title_staff' => 'Our Team'
'sidebar_position_single_staff' => 'right'
'single_header_select_staff' => 456  // Custom header for staff
```

For `testimonials` CPT:
```php
'archive_template_select_testimonials' => 'testimonials_2'
'custom_title_testimonials' => 'Client Reviews'
'custom_subtitle_testimonials' => 'What our clients say'
```

---

## Theme Style — Subsections

**Section ID:** `themestyle`
**File:** `redux-framework/sample/sections/codeweber/style.php`

### Grid Gutters (`theme-grid-gutters`)

Глобальные отступы Bootstrap-сетки и вертикальные отступы контента/сайдбара.

```php
'content_padding_mobile' => 'py-4' | 'py-6' | 'py-8' | 'py-10' | 'py-12' | 'py-14'
// Вертикальный отступ контента и сайдбара на мобильных (ниже md)
// Default: 'py-10'

'content_padding_desktop' => 'py-8' | 'py-10' | 'py-12' | 'py-14' | 'py-16' | 'py-20'
// Вертикальный отступ контента и сайдбара на десктопе (md и выше)
// Default: 'py-14'
```

Хелпер: `get_content_padding_classes(): string` в `functions/sidebars.php` — возвращает строку вида `"py-10 py-md-14"`.

Применяется в: `single.php`, `archive-faq.php`, `archive-offices.php`, `archive-staff.php`, `archive-vacancies.php`, `sidebar-left.php`, `sidebar-right.php`.

### Phone Mask (`theme-phone-mask`)

```php
'opt_phone_mask' => '+7 (___) ___-__-__'
// Маска для телефонных полей во встроенных формах
// _ = позиция для цифры
```

### Page Loader (`theme-page-loader`)

```php
'page-loader' => true | false
// Default: false

'page-loader-type' => 'default' | 'logo-light' | 'logo-dark' | 'custom'
// Тип лоадера
// Default: 'default'

'page-loader-custom-logo' => [...] // media (SVG)
// Только при page-loader-type = 'custom'

'page-loader-custom-class' => ''
// Кастомный CSS-класс; если заполнен — цвет фона не применяется

'page-loader-bg' => 'white' | ... // из colors.json
// Цвет фона лоадера
// Default: 'white'
```

### Sidebar Widgets (`theme-sidebar-widgets`)

```php
'widget_heading_size' => 'h1' | 'h2' | 'h3' | 'h4' | 'h5' | 'h6' | 'display-1' ... 'display-6'
// CSS-класс заголовков внутри виджетов сайдбара (вакансии, события, FAQ, карты)
// Default: 'h3'
```

---

## Body Background (`body-bg-global-section`)

**Section ID:** `body-bg-global-section`
**File:** `redux-framework/sample/sections/codeweber/body-bg.php`
**Logic:** `functions/body-bg.php`
**Subsection of:** `themestyle`

Глобальный фон страницы. Переопределяется per-CPT и per-post настройками.

### Приоритет применения

```
per-post метабокс → per-CPT Redux → глобальный Redux
```

Для CSS (HEX/градиент) внутри глобального уровня:
```
custom_css > custom_hex > bootstrap color class
```

### Глобальные настройки

#### Цвет фона

```php
'body_bg_global_color' => 'default' | 'bg-light' | 'bg-gray' | 'bg-soft-primary'
                        | 'bg-soft-secondary' | 'bg-soft-leaf' | 'bg-dark'
// Bootstrap CSS-класс фона. Игнорируется если задан custom_hex или custom_css.
// Default: 'default' (прозрачный)
// Применяется: класс cw-page-bg-{value} на <body>
//   → SCSS задаёт background на .content-wrapper

'body_bg_global_custom_hex' => '#rrggbb' | '' | 'transparent'
// HEX-пикер (Redux color). Inline background-color на <main class="content-wrapper">.
// Перекрывает body_bg_global_color.
// Default: '' (не задан)

'body_bg_global_custom_css' => 'linear-gradient(135deg, #0a1628 0%, #0d2347 50%, #0a1628 100%)'
// Произвольное CSS-значение для свойства background.
// Перекрывает custom_hex и color class.
// Inline-стиль на <main class="content-wrapper">.
// Default: '' (не задан)
```

#### Изображение / паттерн

```php
'body_bg_global_image' => [ 'url' => '...', 'id' => 123 ]
// Фоновое изображение или паттерн (Redux media).
// Применяется через data-image-src JS-механизмом.

'body_bg_global_mode' => 'image' | 'pattern'
// Default: 'image'

'body_bg_global_size' => 'cover' | 'auto' | 'full'
// Только при mode = 'image'. CSS-класс: bg-cover / bg-auto / bg-full.
// Default: 'cover'

'body_bg_global_repeat' => 'repeat' | 'repeat-x' | 'repeat-y' | 'no-repeat'
// Только при mode = 'pattern'.
// Default: 'repeat'

'body_bg_global_pattern_preload_color' => 'primary' | 'secondary' | ... | ''
// Цвет фона пока паттерн загружается (из colors.json).
// Default: '' (нет preload)
```

#### Цвет текста

```php
'body_bg_global_text' => 'auto' | 'inverse'
// 'inverse' → добавляет класс text-inverse на <main class="content-wrapper">
// Default: 'auto'
```

### Per-CPT Redux ключи

Паттерн: `body_bg_{context}`, где context = `single_{post_type}` или `archive_{post_type}`.

```php
'body_bg_single_post'          // Фон на single записях
'body_bg_archive_post'         // Фон на архиве записей
'body_bg_single_woocommerce'   // Фон на single товарах (product → 'woocommerce')
'body_bg_image_single_staff'   // Изображение фона для single staff
'body_bg_mode_archive_events'  // Режим (image/pattern) для архива events
'body_bg_text_single_projects' // Цвет текста для single projects
```

### Per-post метабокс (Redux)

```php
'page-body-bg'              => 'default' | 'bg-light' | ...  // Bootstrap класс
'page-body-bg-image'        => [ 'url' => '...' ]             // Изображение
'page-body-bg-mode'         => 'image' | 'pattern'
'page-body-bg-size'         => 'cover' | 'auto' | 'full'
'page-body-bg-repeat'       => 'repeat' | 'repeat-x' | ...
'page-body-bg-text'         => 'auto' | 'inverse'
'page-body-bg-preload-color' => '' | 'primary' | ...
```

### Вывод в шаблон

```php
// В header.php:
$_cw_bg = cw_content_wrapper_bg_attrs();
// Возвращает: [ 'class' => '...', 'data' => '...', 'style' => '...' ]
// Применяется на: <main class="content-wrapper {class}" {data} style="{style}">

// Класс Bootstrap-цвета добавляется через body_class фильтр:
// <body class="... cw-page-bg-{value}">
```

---

## Additional Sections

### Legal Settings

**File:** `redux-framework/sample/sections/codeweber/legal.php`
**Путь в админке:** `Theme Options → Personal Data & Privacy`
**Section ID:** `cf7_consent` (parent), подсекции: `consent_data`, `privacy_data`, `cookie_data`

#### Personal Data & Privacy (cf7_consent) — основная секция

Данные оператора персональных данных для генерации политик и форм согласия (152-ФЗ):

| Ключ | Тип | Описание |
| --- | --- | --- |
| `legal_entity` | textarea | Полное наименование юрлица/ИП |
| `legal_entity_short` | textarea | Краткое наименование |
| `legal_entity_dative` | textarea | Наименование в дательном падеже |
| `legal_ogrnip` | text | ОГРН/ОГРНИП |
| `legal_kpp` | text | КПП |
| `legal_ogrnip_date` | date | Дата регистрации |
| `taxpayer_identification_number` | text | ИНН |
| `responsible_person` | text | ФИО ответственного за ПД |
| `phone_responsible_person` | text | Телефон ответственного |
| `email_responsible_person` | text | Email ответственного |
| `storage_address` | textarea | Адрес хранения данных |

Все поля доступны через шорткод: `[redux_option key="legal_entity"]`

#### Consent Data (consent_data) — подсекция

| Ключ | Тип | Описание |
| --- | --- | --- |
| `list_of_personal_data` | textarea | Перечень собираемых ПД (для формы согласия) |
| `personal_data_actions` | checkbox | Действия с ПД (сбор, хранение, передача и др.) |

Шорткоды: `[redux_option key="consent_purpose" list="inline"]`, `[redux_option key="consent_purpose" list="ul"]`

#### Privacy Data (privacy_data) — подсекция

Содержит 8 блоков `7.2.1`–`7.2.8` для описания целей обработки ПД в политике конфиденциальности. Каждый блок включает поля: `title_pdn_data72N`, `cat_sub_pdn_data72N`, `list_pdn_data72N`, `cat_pdn_data72N`, `method_pdn_data72N`, `period_pdn_data72N`, `destruction_pdn_data72N`.

#### Cookie Data (cookie_data) — подсекция

| Ключ | Тип | По умолчанию | Описание |
| --- | --- | --- | --- |
| `enable_cookie_banner` | switch | `true` | Включить баннер |
| `cookie_compliance_mode` | select | `'ru'` | Режим: `'ru'` (152-ФЗ) или `'gdpr'` (EU) |
| `cookie_version` | number | `'1'` | Версия политики. Увеличение сбрасывает согласие у всех |
| `cookie_expiration_date` | text | `'365'` | Срок хранения куки в днях |
| `welcome_text_cookie_banneer` | editor | (текст) | Текст баннера (поддерживает шорткоды) |

> Примечание: ключ `welcome_text_cookie_banneer` содержит опечатку (двойное `e`) — историческое имя, не менять.

Подробная документация по куки-баннеру: `doc_claude/integrations/COOKIE_BANNER.md`

### Tracking & Metrics

**File:** `tracking-metrics.php`
**Файл вывода:** `functions/integrations/redux_framework/redux_tracking_output.php`

Коды аналитики выводятся в `wp_head` (priority 5). В **GDPR-режиме** (`cookie_compliance_mode = 'gdpr'`) не выводятся до получения согласия пользователя.

| Ключ включения | Ключ кода | Трекер |
| --- | --- | --- |
| `yandex-on` | `yandex-metrics` | Яндекс.Метрика |
| `google-analytics-on` | `google-analytics` | Google Analytics |
| `google-tag-manager-on` | `google-tag-manager` | Google Tag Manager |
| `facebook-pixel-on` | `facebook-pixel` | Facebook Pixel |
| `hotjar-on` | `hotjar` | Hotjar |
| `other-analytics-on` | `other-analytics-code` | Произвольный код |

### WooCommerce

**Section ID:** `woocommerce-settings` (parent), `woocommerce-archive`, `woocommerce-subcategories`, `woocommerce-badges` (subsections)
**File:** `redux-framework/sample/sections/codeweber/woocommerce.php`

#### Archive — Default Columns per Breakpoint

```php
'woo_cols_xs' => '1' | '2'          // Mobile < 576px.  Default: '1'
'woo_cols_sm' => '1' | '2'          // SM ≥ 576px.       Default: '2'
'woo_cols_md' => '1' | '2' | '3'    // MD ≥ 768px.       Default: '2'
'woo_cols_lg' => '1' | '2' | '3' | '4'  // LG ≥ 992px.  Default: '3'
'woo_cols_xl' => '1' | '2' | '3' | '4'  // XL ≥ 1200px. Default: '4'
```

Значения применяются в `woocommerce/archive-product.php` как дефолтный Bootstrap-класс сетки:

```php
// Результирующий класс:
"row-cols-{xs} row-cols-sm-{sm} row-cols-md-{md} row-cols-lg-{lg} row-cols-xl-{xl}"
```

Применяется только когда в URL нет параметра `?per_row=N`. При его наличии — используется фиксированный маппинг переключателя (2/3/4 колонки).

#### Archive — остальные настройки

```php
'archive_template_select_product' => 'shop2' | ...
// Шаблон карточки товара (сканирует templates/post-cards/product/)

'woo_show_archive_title' => true | false   // Заголовок над сеткой. Default: false

'woo_shop_load_more' => 'pagination' | 'load_more' | 'both'  // Default: 'pagination'

'woo_show_per_page' => true | false        // Переключатель кол-ва товаров. Default: true
'woo_per_page_values' => '12,24,48'        // Допустимые значения. Default: '12,24,48'

'woo_show_per_row' => true | false         // Переключатель колонок. Default: true
'woo_per_row_values' => ['2'=>'1','3'=>'1','4'=>'1']  // Доступные варианты

'woo_show_ordering' => true | false        // Сортировка. Default: true
'woo_ordering_options' => [...]            // Варианты сортировки
```

#### Subcategories

**Section ID:** `woocommerce-subcategories`. Блок подкатегорий на магазине и страницах категорий.
Полная таблица ключей (`woo_subcats_*`), мета-поля категории и шаблоны — в [`doc_claude/integrations/WC_SUBCATEGORIES.md`](../integrations/WC_SUBCATEGORIES.md).

```php
'woo_subcats_enable'   => true | false                  // Default: false
'woo_subcats_mode'     => 'above' | 'only'              // над товарами / вместо товаров
'woo_subcats_layout'   => 'grid' | 'slider'
'woo_subcats_template' => 'card-image' | 'chips' | 'card-subcats' | 'overlay-5' | ...
```

### Email (SMTP)

**File:** `smtp.php`
- SMTP server configuration
- Email sender settings
- Mail template options

Options: `smtp_enabled`, `smtp_host`, `smtp_port`, `smtp_encryption` (`ssl` / `tls` / none), `smtp_username`, `smtp_password`, `smtp_from_email`, `smtp_from_name`.

Who uses them:
- **CodeWeber Forms** (`CodeweberFormsMailer::send_via_smtp()`) and the «Send test email» button — their own PHPMailer instance. A passing test email does not prove that `wp_mail()` works.
- **Every `wp_mail()` call** — `functions/integrations/smtp/smtp-wp-mail.php` hooks `phpmailer_init` (priority 20). When `smtp_enabled` is on, it applies host, port, encryption and credentials, and always sets From to `smtp_from_email` / `smtp_from_name` (falls back to the username if it is an email). This covers event registration notices, newsletter, testimonials, documents and WordPress core mail. Before this module those went through PHP `mail()` from `admin_email`.
- The hook steps aside when a dedicated SMTP plugin is active (WP Mail SMTP, Post SMTP, FluentSMTP, Easy WP SMTP) or when the filter `codeweber_smtp_wp_mail_enabled` returns `false`.

### Floating Elements

**File:** `floating-elements.php` · вывод: `functions/floating-elements.php`

```php
'floating_elements_enabled' => '1' | '0'
// Общий переключатель вывода плавающих элементов. Default: off.

'floating_elements_items' => [ ... ]
// Повторитель (group_values, до 10 элементов): HTML-блок (CPT html_blocks), положение,
// ширины экрана xs…xxl, отступы для десктопа/планшета/телефона, ширина, z-index, классы.
// Поля элемента — с приставкой fe_: fe_status, fe_html_block, fe_position, fe_screens,
// fe_offset_{x|y}_{desktop|tablet|mobile}, fe_width, fe_z_index, fe_css_class.
// Читать через codeweber_floating_elements_get_items().
// Подробнее (формат хранения, вывод, gotchas Redux-повторителя): doc_claude/components/FLOATING_ELEMENTS.md
```

### Repeater Fields

**File:** `repeater.php`
Examples of repeater field usage for:
- Team members
- Testimonials
- Services
- Portfolio items

### Child Theme Creator

**File:** `childtheme.php`
Interface for creating child themes directly from admin

---

## Accessing Options in Code

### Using Codeweber_Options Class (Recommended)

```php
use Codeweber_Options;

// Get simple value
$email = Codeweber_Options::get('e-mail', 'default@example.com');

// Get nested array value
$header_type = Codeweber_Options::get('global-header-type', '1');

// Get post meta (returns false if not set)
$custom_header = Codeweber_Options::get_post_meta($post_id, 'this-custom-post-header');

// Check if Redux is initialized
if (Codeweber_Options::is_ready()) {
    $options = Codeweber_Options::get('all');
}
```

### Direct Redux Access

```php
global $opt_name;
if (empty($opt_name)) {
    $opt_name = 'redux_demo';
}

if (class_exists('Redux')) {
    $value = Redux::get_option($opt_name, 'option_key');
    $post_meta = Redux::get_post_meta($opt_name, $post_id, 'meta_key');
}
```

### Using WordPress get_option()

```php
$all_options = get_option('redux_demo', []);
$email = $all_options['e-mail'] ?? 'default@example.com';
```

---

## Using Options in Templates

### Shortcodes

```php
// Display Redux option
[redux_option key="text-about-company"]

// Display contact info
[get_contact field="e-mail"]
[get_contact field="phone_01" type="link"]
[get_contact field="skype"]

// Display address
[address]
[address type="juri"]
[address type="fact" separator=", "]
```

### In PHP Templates

```php
<?php
$email = Codeweber_Options::get('e-mail');
$company = Codeweber_Options::get('text-about-company');
$phones = [
    Codeweber_Options::get('phone_01'),
    Codeweber_Options::get('phone_02'),
];
?>

<h2><?php echo esc_html($company); ?></h2>
<a href="mailto:<?php echo esc_attr($email); ?>">
    <?php echo esc_html($email); ?>
</a>
```

### In JavaScript (Frontend)

Redux options are usually not exposed to JS. If needed, use AJAX:

```javascript
fetch('/wp-admin/admin-ajax.php', {
    method: 'POST',
    body: new FormData([
        ['action', 'get_theme_option'],
        ['key', 'phone_01'],
    ])
})
.then(r => r.json())
.then(data => console.log(data.value));
```

---

## Performance Notes

### Caching Recommendations

Redux options are cached by WordPress. On high-traffic sites:

```php
// Cache for 24 hours
$value = wp_cache_remember(
    'theme_option_email',
    DAY_IN_SECONDS,
    function() {
        return Codeweber_Options::get('e-mail');
    }
);
```

### Avoid in Loops

Don't call `Codeweber_Options::get()` inside loops:

```php
// BAD
foreach ($posts as $post) {
    $header = Codeweber_Options::get('custom-header');  // Queries Redux each time
}

// GOOD
$header = Codeweber_Options::get('custom-header');
foreach ($posts as $post) {
    // Use $header
}
```

---

## Common Patterns

### Conditionally Show Elements

```php
<?php
if (Codeweber_Options::get('header-topbar-enable')) {
    get_template_part('parts/header-topbar');
}
?>
```

### Set Default for Missing Option

```php
<?php
$logo_dark = Codeweber_Options::get('opt-dark-logo', []);
$logo_url = $logo_dark['url'] ?? get_template_directory_uri() . '/logo.png';
?>
```

### Build Dynamic Selectors

```php
<?php
$post_types = get_post_types(['public' => true]);
foreach ($post_types as $type) {
    $key = "single_header_select_{$type}";
    $header_id = Codeweber_Options::get($key);
    if ($header_id) {
        echo "Post type '$type' uses header $header_id\n";
    }
}
?>
```

---

## Related Documentation

- **[TEMPLATE_SYSTEM.md](TEMPLATE_SYSTEM.md)** — How options are used for template selection
- **[HOOKS_REFERENCE.md](../api/HOOKS_REFERENCE.md)** — Filter hooks that modify options
- **[CPT_CATALOG.md](../cpt/CPT_CATALOG.md)** — Custom post types used by templates
- **[ADMIN_PANELS.md](ADMIN_PANELS.md)** — Admin interface organization
