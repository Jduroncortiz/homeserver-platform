<?php
function app_icon(string $name, string $class = ''): string {
    $classAttr = $class !== '' ? ' class="' . htmlspecialchars($class, ENT_QUOTES) . '"' : '';
    $icons = [
        'home' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 10.75 12 4l8 6.75V20a1 1 0 0 1-1 1h-4.5v-5h-5v5H5a1 1 0 0 1-1-1v-9.25Z"/><path d="M9.5 21v-5h5v5"/></svg>',
        'apartment' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 21V5a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v16"/><path d="M9 8h2M13 8h2M9 12h2M13 12h2M9 16h2M13 16h2M3 21h18"/></svg>',
        'greenhouse' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 21h16"/><path d="M6 21V11l6-7 6 7v10"/><path d="M9 21v-6h6v6"/><path d="M12 9v6"/><path d="M9.5 12c1.4 0 2.5-1.1 2.5-2.5C10.6 9.5 9.5 10.6 9.5 12Zm5 0c-1.4 0-2.5-1.1-2.5-2.5 1.4 0 2.5 1.1 2.5 2.5Z"/></svg>',
        'printer' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 9V4h10v5"/><path d="M6 18H5a2 2 0 0 1-2-2v-4a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3v4a2 2 0 0 1-2 2h-1"/><path d="M7 15h10v5H7z"/><path d="M17 12h.01"/></svg>',
        'devices' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="5" width="8" height="14" rx="2"/><rect x="13" y="3" width="8" height="18" rx="2"/><path d="M6 16h2M16 17h2"/></svg>',
        'system' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.09a2 2 0 0 1 1 1.74v.5a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.38a2 2 0 0 0-.73-2.73l-.15-.09a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2Z"/><circle cx="12" cy="12" r="3"/></svg>',
        'leaf' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 4c-8.5 0-14 4.5-14 11 0 2.5 1.5 5 4 5 6.5 0 10-5.5 10-16Z"/><path d="M7 17c2.5-2.5 5.5-4.5 9-6"/></svg>',
        'thermometer' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M14 14.76V5a4 4 0 1 0-8 0v9.76a6 6 0 1 0 8 0Z"/><path d="M10 17V9"/></svg>',
        'humidity' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3.5s6 6.28 6 11.25A6 6 0 1 1 6 14.75C6 9.78 12 3.5 12 3.5Z"/></svg>',
        'server' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="4" width="18" height="6" rx="2"/><rect x="3" y="14" width="18" height="6" rx="2"/><path d="M7 7h.01M7 17h.01M11 7h6M11 17h6"/></svg>',
        'calendar' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/></svg>',
        'activity' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 19V5"/><path d="M8 17V9"/><path d="M12 15V4"/><path d="M16 20V11"/><path d="M20 14V7"/></svg>',
        'lock' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>',
        'unlock' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 7.3-2.25"/></svg>',
        'firmware' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="7" y="7" width="10" height="10" rx="2"/><path d="M9 2v3M12 2v3M15 2v3M9 19v3M12 19v3M15 19v3M2 9h3M2 12h3M2 15h3M19 9h3M19 12h3M19 15h3"/><path d="M10 13.5 12 11l2 2.5"/><path d="M12 11v5"/></svg>',
        'download' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>',
        'external' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M14 3h7v7"/><path d="M21 3 10 14"/><path d="M19 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h5"/></svg>',
    ];

    if (!isset($icons[$name])) {
        return '';
    }

    return preg_replace('/^<svg/', '<svg' . $classAttr, $icons[$name], 1);
}
?>
