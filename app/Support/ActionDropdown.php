<?php

namespace App\Support;

class ActionDropdown
{
    private const ICONS = [
        'eye' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>',
        'edit' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>',
        'print' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>',
        'trash' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>',
        'cash' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
        'check' => '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>',
    ];

    private const COLORS = ['blue', 'yellow', 'green', 'red', 'gray'];

    public static function render(array $items, string $label = 'Aksi'): string
    {
        if (empty($items)) {
            return '';
        }

        $itemsHtml = '';
        foreach ($items as $item) {
            $type = $item['type'] ?? 'link';
            $itemLabel = e($item['label'] ?? '');
            $color = in_array($item['color'] ?? 'gray', self::COLORS, true) ? $item['color'] : 'gray';
            $icon = isset($item['icon'], self::ICONS[$item['icon']]) ? self::ICONS[$item['icon']] : '';
            $inner = $icon . '<span>' . $itemLabel . '</span>';

            if ($type === 'form') {
                $action = e($item['action'] ?? '#');
                $method = strtoupper($item['method'] ?? 'DELETE');
                $formClass = !empty($item['form_class']) ? ' class="' . e($item['form_class']) . '"' : '';
                $onsubmit = '';
                if (!empty($item['confirm'])) {
                    $escapedConfirm = addslashes($item['confirm']);
                    $onsubmit = ' onsubmit="return confirm(\'' . e($escapedConfirm) . '\')"';
                }
                $extraBtnClass = !empty($item['button_class']) ? ' ' . e($item['button_class']) : '';
                $attrs = self::buildAttrs($item['attrs'] ?? []);

                $itemsHtml .= '<form action="' . $action . '" method="POST"' . $formClass . $onsubmit . '>'
                    . '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">'
                    . '<input type="hidden" name="_method" value="' . e($method) . '">'
                    . '<button type="submit" role="menuitem" class="action-dropdown-item action-item-' . $color . $extraBtnClass . '"' . $attrs . '>'
                    . $inner
                    . '</button>'
                    . '</form>';
            } elseif ($type === 'button') {
                $extraClass = !empty($item['class']) ? ' ' . e($item['class']) : '';
                $attrs = self::buildAttrs($item['attrs'] ?? []);

                $itemsHtml .= '<button type="button" role="menuitem" class="action-dropdown-item action-item-' . $color . $extraClass . '"' . $attrs . '>'
                    . $inner
                    . '</button>';
            } else {
                $href = e($item['href'] ?? '#');
                $target = !empty($item['target']) ? ' target="' . e($item['target']) . '"' : '';
                $extraClass = !empty($item['class']) ? ' ' . e($item['class']) : '';
                $attrs = self::buildAttrs($item['attrs'] ?? []);

                $itemsHtml .= '<a href="' . $href . '"' . $target . ' role="menuitem" class="action-dropdown-item action-item-' . $color . $extraClass . '"' . $attrs . '>'
                    . $inner
                    . '</a>';
            }
        }

        return '<div class="flex justify-end">'
            . '<div class="action-dropdown">'
            . '<button type="button" class="action-dropdown-toggle" aria-haspopup="menu" aria-expanded="false">'
            . '<span>' . e($label) . '</span>'
            . '<svg class="action-dropdown-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">'
            . '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>'
            . '</svg>'
            . '</button>'
            . '<div class="action-dropdown-menu" role="menu">'
            . $itemsHtml
            . '</div>'
            . '</div>'
            . '</div>';
    }

    private static function buildAttrs(array $attrs): string
    {
        $html = '';
        foreach ($attrs as $key => $value) {
            if ($value === null || $value === false) {
                continue;
            }
            if ($value === true) {
                $html .= ' ' . e($key);
            } else {
                $html .= ' ' . e($key) . '="' . e((string) $value) . '"';
            }
        }
        return $html;
    }
}
