<?php

declare(strict_types=1);

/**
 * Build the navigation bar shared across every example page.
 *
 * @param string $active Identifier of the active nav item.
 *
 * @return string
 */
function build_nav(string $active = ''): string
{
    $items = [
        ''                => ['خانه',        '/'],
        'realtime-clock'  => ['ساعت زنده',   '/realtime-clock/'],
        'converter'       => ['تبدیل تاریخ', '/converter/'],
        'formatter'       => ['قالب‌بندی',    '/formatter/'],
        'validator'       => ['اعتبارسنجی',  '/validator/'],
        'calendar'        => ['تقویم ماهانه','/calendar/'],
        'wordifier'       => ['عدد به حروف', '/wordifier/'],
        'events'          => ['رویدادها',    '/events/'],
    ];
    $html = '';
    foreach ($items as $id => [$label, $url]) {
        $cls = ($id === $active) ? ' class="nav-active"' : '';
        $html .= \sprintf(
            '<a href="%s"%s>%s</a>',
            \htmlspecialchars($url),
            $cls,
            \htmlspecialchars($label),
        );
    }
    return $html;
}
