<?php

/*
 * Campus Hub: TAR UMT Penang Branch.
 * View helpers used by the plain PHP pages in resources/views (shared by all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 *
 * Every value shown on a page goes through e() (htmlspecialchars) so user input cannot inject HTML.
 * These helpers return ready HTML, built from fixed markup and escaped values.
 */

/** Full path of a view file, from a dotted name such as 'layouts.app'. */
function view_file(string $name): string
{
    return resource_path('views/'.str_replace('.', '/', $name).'.php');
}

/** Render a view file on its own and return the HTML. $vars become the file's variables. */
function partial(string $name, array $vars = []): string
{
    unset($vars['__path'], $vars['__data']);
    extract($vars);
    ob_start();
    require view_file($name);

    return ob_get_clean();
}

/** Line icon from config/icons.php, as inline SVG. */
function icon(string $name, int $size = 16): string
{
    return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"'
        .' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.config('icons.'.$name, '').'</svg>';
}

/** A status word as a coloured badge, one mapping for the whole app. */
function status_badge(?string $value): string
{
    $value = (string) $value;
    $tone = match ($value) {
        'active', 'approved', 'confirmed', 'available', 'returned', 'resolved', 'completed', 'collected', 'good' => 'ok',
        'pending', 'requested', 'waitlisted', 'in_progress', 'under_maintenance', 'reserved', 'draft' => 'warn',
        'rejected', 'no_show', 'overdue', 'damaged', 'lost', 'inactive', 'retired' => 'bad',
        'open', 'on_loan', 'registered', 'checked_in' => 'info',
        'cancelled', 'lifted' => 'muted',
        default => 'muted',
    };
    $label = match ($value) {
        'on_loan' => 'On loan', 'checked_in' => 'Checked in', 'no_show' => 'No-show',
        'under_maintenance' => 'Under maintenance', 'in_progress' => 'In progress',
        default => ucfirst(str_replace('_', ' ', $value)),
    };

    return '<span class="badge badge-'.$tone.'">'.e($label).'</span>';
}

/** Breadcrumb trail: label => link, the last one being the current page. */
function breadcrumbs(array $crumbs): string
{
    $links = [];
    foreach ($crumbs as $label => $href) {
        $links[] = '<a href="'.e($href).'">'.e($label).'</a>';
    }

    return '<nav class="crumbs" aria-label="Breadcrumb">'.implode(' / ', $links).'</nav>';
}

/** Button that opens the calendar, optionally on a view, date, facility or set of entry kinds. */
function cal_link(array $options = []): string
{
    $query = array_filter([
        'view' => $options['view'] ?? null,
        'date' => $options['date'] ?? null,
        'show' => ($options['show'] ?? []) ?: null,
        'facility' => $options['facility'] ?? null,
    ]);

    return '<a class="btn" href="'.e(route('calendar', $query)).'">'.icon('cal').e($options['label'] ?? 'Calendar view').'</a>';
}

/** CSS class list from ['class' => condition] pairs; plain entries are always kept. */
function css_class(array $classes): string
{
    $list = [];
    foreach ($classes as $class => $on) {
        if (is_int($class)) {
            $list[] = $on;
        } elseif ($on) {
            $list[] = $class;
        }
    }

    return implode(' ', $list);
}

/** A PHP value written as a JavaScript literal, safe inside a double-quoted HTML attribute such as onsubmit. */
function js_value(mixed $value): string
{
    $json = json_encode($value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

    // Strings go in single quotes, so the attribute's own double quotes are never closed early.
    return is_string($value) ? "'".substr($json, 1, -1)."'" : $json;
}

/** This page's URL with some query values replaced; null removes one. The page number always resets. */
function query_url(array $over): string
{
    $query = array_filter(array_merge(request()->query(), ['page' => null], $over), fn ($v) => $v !== null && $v !== '');

    return request()->url().($query ? '?'.http_build_query($query) : '');
}

/** Hidden inputs that carry this page's other query values through a filter form. */
function keep_query(array $except = []): string
{
    $html = '';
    foreach (request()->query() as $name => $value) {
        if (is_string($value) && $value !== '' && $name !== 'page' && ! in_array($name, $except, true)) {
            $html .= '<input type="hidden" name="'.e($name).'" value="'.e($value).'">';
        }
    }

    return $html;
}

/** A table header that sorts the list by $key; a second click reverses it. */
function sort_th(\App\Support\ListSort $sort, string $key, string $class = ''): string
{
    $on = $sort->key === $key;
    $label = $sort->columns[$key][0];

    return '<th'.($class ? ' class="'.e($class).'"' : '').' aria-sort="'.($on ? ($sort->desc() ? 'descending' : 'ascending') : 'none').'">'
        .'<a class="'.($on ? 'sort-link is-on' : 'sort-link').'" href="'.e(query_url(['sort' => $sort->toggle($key)])).'">'.e($label)
        .'<span class="sort-arrow" aria-hidden="true">'.($on ? ($sort->desc() ? '&#8595;' : '&#8593;') : '&#8597;').'</span></a></th>';
}

/** A Sort by menu for a filter form, for card lists and phones where the headers are hidden. */
function sort_select(\App\Support\ListSort $sort): string
{
    $html = '<label class="sort-pick"><span>Sort by</span><select class="inp" name="sort" onchange="this.form.submit()">';
    foreach ($sort->options() as $value => $label) {
        $html .= '<option value="'.e($value).'"'.($value === $sort->key.'-'.$sort->dir ? ' selected' : '').'>'.e($label).'</option>';
    }

    return $html.'</select></label>';
}

/** Pill links that set one query value, such as a status filter. $options is value => label; '' means all. */
function filter_pills(string $name, array $options, ?string $current, string $label = 'Filter'): string
{
    $html = '<nav class="pills" aria-label="'.e($label).'">';
    foreach ($options as $value => $text) {
        $on = (string) $current === (string) $value;
        $html .= '<a class="pill" href="'.e(query_url([$name => $value === '' ? null : $value])).'"'.($on ? ' aria-current="true"' : '').'>'.e($text).'</a>';
    }

    return $html.'</nav>';
}

/** Link tags for the shared stylesheet and each member's module stylesheet, cache-busted by file time. */
function stylesheets(): string
{
    $html = '';
    foreach (['base', 'users-clubs', 'facilities', 'events', 'equipment'] as $name) {
        $file = 'css/'.$name.'.css';
        $html .= '<link rel="stylesheet" href="'.e(asset($file)).'?v='.e(filemtime(public_path($file))).'">'."\n";
    }

    return $html;
}

/** One compact strip for urgent problems: each item is [bold lead, plain rest]; $action is [label, url]. */
function status_strip(array $items, string $tone = 'bad', ?array $action = null): string
{
    $html = '<div class="status-strip'.($tone === 'bad' ? '' : ' is-'.e($tone)).'" role="'.($tone === 'bad' ? 'alert' : 'status').'">';
    $html .= '<span class="ico">'.icon($tone === 'bad' ? 'alert' : 'bell').'</span>';
    foreach ($items as $item) {
        [$lead, $rest] = array_pad((array) $item, 2, '');
        $html .= '<span class="status-strip-item"><b>'.e($lead).'</b> '.e($rest).'</span>';
    }
    if ($action) {
        $html .= '<a class="btn" href="'.e($action[1]).'">'.e($action[0]).'</a>';
    }

    return $html.'</div>';
}

/** A stat card with a tinted icon square. $tone is brand, ok, warn, bad or '' for grey. */
function stat_card(string $icon, string $label, string $value, string $sub = '', string $tone = ''): string
{
    return '<div class="stat"><div class="stat-top"><span class="ico'.($tone ? ' ico-'.e($tone) : '').'">'.icon($icon).'</span>'
        .'<span class="stat-label">'.e($label).'</span></div>'
        .'<div class="stat-value">'.e($value).'</div>'
        .($sub !== '' ? '<div class="stat-sub muted">'.e($sub).'</div>' : '').'</div>';
}

/** Empty list message that says what to do next. $action is [label, url]. */
function empty_state(string $title, string $text = '', ?array $action = null, string $icon = 'inbox'): string
{
    // A one-line message like "No reports. Add one below." becomes a short title plus help text.
    if ($text === '' && preg_match('/^(.+?[.!?])\s+(.+)$/s', $title, $m)) {
        [$title, $text] = [$m[1], $m[2]];
    }
    $title = rtrim($title, '.');
    return '<div class="empty-state"><span class="ico">'.icon($icon, 20).'</span><b>'.e($title).'</b>'
        .($text !== '' ? '<p>'.e($text).'</p>' : '')
        .($action ? '<a class="btn btn-sm" href="'.e($action[1]).'">'.e($action[0]).'</a>' : '').'</div>';
}

/**
 * The "..." menu for a row: one main action stays on the row, the rest live here.
 * Each item: ['label' => ..., 'href' => ...] for a link, or ['label' => ..., 'post' => url, 'fields' => [...]]
 * for a form; add 'icon', 'bad' => true for a destructive item, 'drawer' => id to open a details drawer,
 * and 'confirm' => text to ask first.
 */
function row_menu(array $items, string $label = 'More actions'): string
{
    $html = '<details class="row-menu"><summary aria-label="'.e($label).'" title="'.e($label).'">'.icon('more').'</summary><div class="row-menu-list" role="menu">';
    foreach ($items as $item) {
        $class = ! empty($item['bad']) ? ' class="is-bad"' : '';
        $inner = (isset($item['icon']) ? icon($item['icon']) : '').e($item['label']);
        if (isset($item['drawer'])) {
            $html .= '<button type="button" role="menuitem"'.$class.' data-drawer="'.e($item['drawer']).'">'.$inner.'</button>';
        } elseif (isset($item['post'])) {
            $html .= '<form method="post" action="'.e($item['post']).'"'.(isset($item['confirm']) ? ' onsubmit="return confirm('.e(js_value($item['confirm'])).')"' : '').'>'.csrf_field();
            foreach ($item['fields'] ?? [] as $name => $value) {
                $html .= '<input type="hidden" name="'.e($name).'" value="'.e($value).'">';
            }
            $html .= '<button type="submit" role="menuitem"'.$class.'>'.$inner.'</button></form>';
        } else {
            $html .= '<a role="menuitem"'.$class.' href="'.e($item['href']).'">'.$inner.'</a>';
        }
    }

    return $html.'</div></details>';
}

/** Opens a slide-over details drawer: echo drawer_start(), the body, optionally drawer_foot() and buttons, then drawer_end(). */
function drawer_start(string $id, string $title, string $sub = ''): string
{
    return '<dialog class="drawer" id="'.e($id).'" aria-labelledby="'.e($id).'-title"><div class="drawer-head"><div>'
        .($sub !== '' ? '<p>'.e($sub).'</p>' : '').'<h2 id="'.e($id).'-title">'.e($title).'</h2></div>'
        .'<button class="icon-btn" type="button" data-close aria-label="Close details">'.icon('x').'</button></div><div class="drawer-body">';
}

function drawer_foot(): string
{
    return '</div><div class="drawer-foot">';
}

function drawer_end(): string
{
    return '</div></dialog>';
}

/** A button that opens a drawer made with drawer_start(). */
function drawer_button(string $id, string $label, string $class = 'btn btn-sm', string $icon = ''): string
{
    return '<button type="button" class="'.e($class).'" data-drawer="'.e($id).'">'.($icon ? icon($icon) : '').e($label).'</button>';
}

/**
 * Optional picture field for a form (the form needs enctype="multipart/form-data").
 * Shows the current picture with a "Remove" box when there is one.
 */
function image_field(string $label, ?string $currentUrl = null, string $hint = 'JPG, PNG or WebP, up to 4 MB.', string $name = 'image'): string
{
    $errors = session('errors');
    $error = $errors ? $errors->first($name) : '';
    $html = '<div class="fld img-field"><span>'.e($label).'</span><div class="img-field-row">';
    $html .= $currentUrl
        ? '<img class="img-field-now" src="'.e($currentUrl).'" alt="Current picture">'
        : '<span class="img-field-none">'.icon('image', 22).'</span>';
    $html .= '<div class="img-field-pick"><input class="inp" type="file" name="'.e($name).'" accept="image/jpeg,image/png,image/webp" aria-label="'.e($label).'"'
        .($error ? ' aria-invalid="true"' : '').'><small>'.e($hint).'</small>';
    if ($currentUrl) {
        $html .= '<label class="check-pick"><input type="checkbox" name="remove_image" value="1"> Remove this picture</label>';
    }
    $html .= '</div></div>'.($error ? '<div class="err">'.e($error).'</div>' : '').'</div>';

    return $html;
}

/** A picture that opens full size in a viewer when clicked. Returns '' when there is no picture. */
function image_view(?string $url, string $alt, string $class = 'img-view'): string
{
    if (! $url) {
        return '';
    }
    $id = 'img-'.substr(md5($url), 0, 10);

    return '<button type="button" class="'.e($class).'" data-drawer="'.$id.'" aria-label="View picture: '.e($alt).'">'
        .'<img src="'.e($url).'" alt="'.e($alt).'" loading="lazy"></button>'
        .'<dialog class="lightbox" id="'.$id.'" aria-label="'.e($alt).'"><img src="'.e($url).'" alt="'.e($alt).'">'
        .'<button class="icon-btn" type="button" data-close aria-label="Close picture">'.icon('x', 20).'</button></dialog>';
}

/** A round photo, or the person's initials when there is no photo. */
function avatar($user, string $class = 'avatar'): string
{
    return $user->image_path
        ? '<img class="'.e($class).'" src="'.e($user->imageUrl()).'" alt="">'
        : '<span class="'.e($class).'" aria-hidden="true">'.e($user->initials()).'</span>';
}
