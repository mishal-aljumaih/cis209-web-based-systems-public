<?php
/**
 * Language layer (Arabic RTL / English LTR).
 *  - Strings live in includes/lang/ar.php and en.php (flat 'group.key' => text).
 *  - Use t('nav.home') in new code. __('arabic', 'english') is kept only for legacy pages.
 *  - Language choice is stored in the session and a cookie; ?lang=ar|en switches it.
 */

/**
 * Pick the language for this request. A valid ?lang= switches and persists it;
 * the browser is then redirected to the same URL without the lang parameter.
 */
function lang_resolve(): string
{
    $requested = $_GET['lang'] ?? null;

    if (is_string($requested) && in_array($requested, SUPPORTED_LANGS, true)) {
        $_SESSION['lang'] = $requested;
        setcookie('lang', $requested, [
            'expires'  => time() + 86400 * 30,
            'path'     => '/',
            'secure'   => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !headers_sent()) {
            redirect(lang_clean_url());
        }
        return $requested;
    }

    $stored = $_SESSION['lang'] ?? $_COOKIE['lang'] ?? DEFAULT_LANG;
    return in_array($stored, SUPPORTED_LANGS, true) ? $stored : DEFAULT_LANG;
}

/**
 * Current path + query without the lang parameter. Always a same-site path
 * (leading slashes collapsed) so it cannot become an open redirect.
 */
function lang_clean_url(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $path = '/' . ltrim(str_replace('\\', '/', $path), '/');

    $query = $_GET;
    unset($query['lang']);

    return $path . ($query ? '?' . http_build_query($query) : '');
}

/** URL of the current page that switches to $lang (keeps other query params). */
function lang_switch_url(string $lang): string
{
    $query = $_GET;
    $query['lang'] = $lang;
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    return $path . '?' . http_build_query($query);
}

/** Load (and cache) one language file. */
function lang_load(string $lang): array
{
    static $cache = [];
    if (!isset($cache[$lang])) {
        $file = LANG_PATH . '/' . $lang . '.php';
        $cache[$lang] = is_file($file) ? (array) require $file : [];
    }
    return $cache[$lang];
}

function current_lang(): string
{
    return CURRENT_LANG;
}

function is_rtl(): bool
{
    return CURRENT_LANG === 'ar';
}

function lang_dir(): string
{
    return is_rtl() ? 'rtl' : 'ltr';
}

/**
 * Translate a key. {placeholders} in the text are replaced from $vars.
 * Falls back to the other language, then to the key itself (logged in development).
 */
function t(string $key, array $vars = []): string
{
    $text = lang_load(CURRENT_LANG)[$key] ?? null;

    if ($text === null) {
        $fallback = CURRENT_LANG === 'ar' ? 'en' : 'ar';
        $text = lang_load($fallback)[$key] ?? null;
        if (APP_ENV === 'development') {
            error_log("Missing translation key '{$key}' for language " . CURRENT_LANG);
        }
    }

    $text = $text ?? $key;

    foreach ($vars as $name => $value) {
        $text = str_replace('{' . $name . '}', (string) $value, $text);
    }
    return $text;
}

/** Legacy inline translation helper (existing pages). New code should use t(). */
function __($ar_text, $en_text)
{
    return CURRENT_LANG === 'en' ? $en_text : $ar_text;
}

define('CURRENT_LANG', lang_resolve());
$isAr = CURRENT_LANG === 'ar';
$current_lang = CURRENT_LANG; // legacy alias
