# Floating Elements

Любые HTML-блоки (CPT `html_blocks`), закреплённые на экране (`position: fixed`). Список элементов настраивается в Redux: у каждого своё положение, отступы для десктопа / планшета / телефона и ширины экрана, на которых он виден. Пересборка dist не нужна ни в одной теме — видимость задаётся классами Bootstrap, позиционирование — небольшим inline-CSS.

Не путать с **Floating Social Widget** (`functions/bootstrap/class-floating-social-widget.php`) — это отдельный модуль со своими настройками.

---

## Файлы

| Файл | Назначение |
|------|-----------|
| `redux-framework/sample/sections/codeweber/floating-elements.php` | Раздел Redux «Floating Elements» + нормализация значений при сохранении |
| `functions/floating-elements.php` | Чтение настроек, вывод в `wp_footer`, хелперы |
| `functions/cpt/cpt-html_blocks.php` | Содержимое: `codeweber_html_block_shortcode()` (как шорткод `[html_block id]`) |

Подключение: `functions.php` (после `global.php`) и `theme-config.php` (после `floating-social-widget.php`).

---

## Настройки Redux

Админка: **Настройки Темы → Floating Elements** («Плавающие элементы»).

| Ключ | Тип | Назначение |
|------|-----|-----------|
| `floating_elements_enabled` | switch | Общий переключатель вывода на сайте (default: off) |
| `floating_elements_items` | repeater, `group_values` | Список элементов (до 10) |

Поля элемента (внутри повторителя, приставка `fe_` обязательна — см. «Gotchas»):

| Ключ | Тип | Default | Назначение |
|------|-----|---------|-----------|
| `fe_status` | button_set `on`/`off` | `on` | Показан / скрыт без удаления |
| `fe_html_block` | select | — | ID поста `html_blocks` (заголовок элемента в повторителе) |
| `fe_position` | select | `bottom-right` | `bottom-right`, `bottom-left`, `bottom-center`, `top-right`, `top-left`, `top-center`, `middle-right`, `middle-left` |
| `fe_screens` | checkbox | все `1` | Ширины экрана: `xs` <576, `sm` 576–767, `md` 768–991, `lg` 992–1199, `xl` 1200–1399, `xxl` ≥1400 |
| `fe_offset_x_desktop` / `fe_offset_y_desktop` | text | `30px` | Отступы при ≥992px |
| `fe_offset_x_tablet` / `fe_offset_y_tablet` | text | `20px` | Отступы при 768–991px |
| `fe_offset_x_mobile` / `fe_offset_y_mobile` | text | `15px` | Отступы при <768px |
| `fe_width` | text | `auto` | `auto` или CSS-длина |
| `fe_z_index` | text | `999` | Ниже sticky-шапки (1008), кнопки «наверх» (1010), offcanvas (1045), модалок (1055) |
| `fe_css_class` | text | — | Доп. классы через пробел |

Горизонтальный отступ — от бокового края (не используется для `*-center`), вертикальный — от верхнего/нижнего (не используется для `middle-*`). Отступы бывают отрицательными.

### Формат хранения (`group_values`)

```php
$opts['floating_elements_items'] = [
    'redux_repeater_data' => [ ['title' => ''], ['title' => ''] ],
    'fe_html_block'       => [ '4002', '4015' ],
    'fe_position'         => [ 'bottom-left', 'top-right' ],
    'fe_screens'          => [ ['xs' => '1', 'sm' => '1', ...], ['xs' => '0', ...] ],
    // ...остальные fe_* — так же, по индексу элемента
];
```

`codeweber_floating_elements_get_items()` превращает это в список элементов с ключами **без** приставки (`html_block`, `position`, `screens`, …) и подставляет значения по умолчанию вместо пустых.

### Нормализация при сохранении

`codeweber_floating_elements_validate(&$plugin_options)` на action `redux/options/redux_demo/validate`:
- длины: число без единиц → `px` (`0` → `0px`, `15` → `15px`); допустимы `px rem em % vw vh svh dvh`, для ширины ещё `auto`; иное → пусто (= значение по умолчанию);
- `fe_z_index` → целое 0–99999 или пусто;
- `fe_css_class` → `sanitize_html_class()` для каждого класса.

---

## Вывод

`codeweber_floating_elements_render()` на `wp_footer` (приоритет 5 — стили блоков из содержимого успевают попасть в поздние стили футера). Ничего не выводится, если переключатель выключен, у элемента статус `off`, не выбран ни один экран, блок не опубликован или пуст.

```html
<style id="codeweber-floating-elements-css">…</style>
<div id="codeweber-floating-element-2"
     class="codeweber-floating-element codeweber-floating-element--top-right d-none d-md-block d-xl-none shadow-lg"
     style="--cwfe-x-desktop:30px;--cwfe-y-desktop:30px;--cwfe-x-tablet:20px;--cwfe-y-tablet:20px;--cwfe-x-mobile:15px;--cwfe-y-mobile:15px;width:300px;z-index:1200"
     data-html-block="4015">
  …содержимое HTML-блока…
</div>
```

- **Видимость** — `codeweber_floating_elements_display_classes()`: из набора видимых диапазонов строит минимальную цепочку `d-none` / `d-{bp}-block` / `d-{bp}-none` (видим везде → без классов). Классы есть в dist всех тем.
- **Позиция и отступы** — inline-переменные `--cwfe-{x|y}-{desktop|tablet|mobile}`; общий CSS (`codeweber_floating_elements_css()`, один раз на страницу) выбирает активную пару медиазапросами 992/768 и ставит `right/left/top/bottom` по классу `--{position}`; центр — через `transform`.
- **id** — `codeweber-floating-element-N`, N — номер в списке (1…).

---

## Gotchas

- **JS повторителя Redux ищет зависимые поля по началу id** (`[id^=redux_demo-<id>]`). Если id повторителя — начало id другого поля (было `floating_elements` → прятался `floating_elements_enabled`), Redux скрывает чужое поле. Отсюда имя `floating_elements_items` и приставка `fe_` у полей элемента.
- **`required` у повторителя не используется:** если повторитель скрыт при загрузке, после включения переключателя Redux показывает только строку таблицы, а сам повторитель — лишь после сохранения и перезагрузки.
- **Пустые значения внутри повторителя:** Redux показывает значение по умолчанию вместо `''`/`'0'` и при следующем сохранении записывает его. Поэтому статус — строки `on`/`off`, а `0` для отступа сохраняется как `0px`.
- **`redux/options/{opt}/validate` — action с аргументом по ссылке:** обработчик должен принимать `&$plugin_options`, возвращаемое значение игнорируется.
- **Ширина `auto`:** fixed-элемент сжимается по содержимому — секции, рассчитанные на всю ширину страницы, станут узкими. Для них задавать `fe_width` (например `320px`, `100%`).
- Список HTML-блоков для select запрашивается только в админке (`is_admin()`).
