<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Tier: Configuration Layer / Secrets Loader
 * Description: Loads secrets from a file that lives OUTSIDE the web root.
 *              Lookup order for secret('db_pass'):
 *                1. Environment variable RAKEEZA_DB_PASS
 *                2. Secrets file (RAKEEZA_SECRETS_FILE env var, else <repo>/secrets/rakeeza.php)
 *                3. The supplied default
 */

if (!function_exists('secret')) {
    /**
     * Read a configuration secret.
     *
     * @param string $key     Lower-case key, e.g. 'db_pass'
     * @param mixed  $default Returned when the key is not found anywhere
     * @return mixed
     */
    function secret(string $key, $default = null)
    {
        static $file = null;

        $fromEnv = getenv('RAKEEZA_' . strtoupper($key));
        if ($fromEnv !== false && $fromEnv !== '') {
            return $fromEnv;
        }

        if ($file === null) {
            $path = getenv('RAKEEZA_SECRETS_FILE') ?: dirname(__DIR__, 2) . '/secrets/rakeeza.php';
            $file = (is_file($path) && is_readable($path)) ? (array) include $path : [];
        }

        return $file[$key] ?? $default;
    }
}
