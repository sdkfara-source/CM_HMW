<?php
/**
 * Generate store/config.php and store/admin/config.php for any host.
 *
 * Usage (values come from the environment so secrets stay out of shell history
 * and out of Git):
 *
 *   APP_URL=https://example.com \
 *   DB_HOSTNAME=127.0.0.1 DB_PORT=3306 DB_DATABASE=rasmati \
 *   DB_USERNAME=user DB_PASSWORD=secret DB_PREFIX=oc_ \
 *   php deploy/gen_config_portable.php
 *
 * Paths are relative to the config file itself, so the store can live in any
 * directory (local machine, shared host, container).
 */

$url = getenv('APP_URL') ?: '';

if ($url === '') {
    fwrite(STDERR, "APP_URL is required, e.g. APP_URL=https://example.com\n");
    exit(1);
}

$url = rtrim($url, '/') . '/';

// Optional: where the writable storage directory lives. Defaults to
// `storage/` inside the store root, which is what shared hosts use when the
// store root is the document root. Local checkouts often keep it as a sibling.
$storage = getenv('STORAGE_PATH') ?: '';

if ($storage !== '') {
    $storage = str_replace('\\', '/', rtrim($storage, '/\\')) . '/';
}

$db = [
    'DB_HOSTNAME' => getenv('DB_HOSTNAME') ?: '127.0.0.1',
    'DB_PORT'     => getenv('DB_PORT') ?: '3306',
    'DB_DATABASE' => getenv('DB_DATABASE') ?: 'rasmati',
    'DB_USERNAME' => getenv('DB_USERNAME') ?: 'root',
    'DB_PASSWORD' => getenv('DB_PASSWORD') ?: '',
    'DB_PREFIX'   => getenv('DB_PREFIX') ?: 'oc_',
];

function def(string $name, string $value): string
{
    return "define('" . $name . "', '" . addslashes($value) . "');\n";
}

function defexpr(string $name, string $expr): string
{
    return "define('" . $name . "', " . $expr . ");\n";
}

function dir_defines(string $rootExpr, string $appDir, string $storageExpr): string
{
    $s  = defexpr('DIR_OPENCART', $rootExpr);
    $s .= defexpr('DIR_APPLICATION', "DIR_OPENCART . '" . $appDir . "'");
    $s .= defexpr('DIR_EXTENSION', "DIR_OPENCART . 'extension/'");
    $s .= defexpr('DIR_IMAGE', "DIR_OPENCART . 'image/'");
    $s .= defexpr('DIR_SYSTEM', "DIR_OPENCART . 'system/'");
    $s .= defexpr('DIR_STORAGE', $storageExpr);
    $s .= defexpr('DIR_LANGUAGE', "DIR_APPLICATION . 'language/'");
    $s .= defexpr('DIR_TEMPLATE', "DIR_APPLICATION . 'view/template/'");
    $s .= defexpr('DIR_CONFIG', "DIR_SYSTEM . 'config/'");
    $s .= defexpr('DIR_CACHE', "DIR_STORAGE . 'cache/'");
    $s .= defexpr('DIR_DOWNLOAD', "DIR_STORAGE . 'download/'");
    $s .= defexpr('DIR_LOGS', "DIR_STORAGE . 'logs/'");
    $s .= defexpr('DIR_SESSION', "DIR_STORAGE . 'session/'");
    $s .= defexpr('DIR_UPLOAD', "DIR_STORAGE . 'upload/'");
    return $s;
}

function db_defines(array $db): string
{
    $s  = def('DB_DRIVER', 'mysqli');
    $s .= def('DB_HOSTNAME', $db['DB_HOSTNAME']);
    $s .= def('DB_USERNAME', $db['DB_USERNAME']);
    $s .= def('DB_PASSWORD', $db['DB_PASSWORD']);
    $s .= def('DB_DATABASE', $db['DB_DATABASE']);
    $s .= def('DB_PORT', $db['DB_PORT']);
    $s .= def('DB_PREFIX', $db['DB_PREFIX']);
    $s .= def('DB_SSL_KEY', '');
    $s .= def('DB_SSL_CERT', '');
    $s .= def('DB_SSL_CA', '');
    return $s;
}

$storageExpr = $storage !== '' ? "'" . addslashes($storage) . "'" : "DIR_OPENCART . 'storage/'";

$catalog  = "<?php\n// APPLICATION\n" . def('APPLICATION', 'Catalog');
$catalog .= "\n// HTTP\n" . def('HTTP_SERVER', $url);
$catalog .= "\n// DIR\n" . dir_defines("__DIR__ . '/'", 'catalog/', $storageExpr);
$catalog .= "\n// DB\n" . db_defines($db);

$admin  = "<?php\n// APPLICATION\n" . def('APPLICATION', 'Admin');
$admin .= "\n// HTTP\n" . def('HTTP_SERVER', $url . 'admin/');
$admin .= def('HTTP_CATALOG', $url);
$admin .= "\n// DIR\n" . dir_defines("dirname(__DIR__) . '/'", 'admin/', $storageExpr);
$admin .= defexpr('DIR_CATALOG', "DIR_OPENCART . 'catalog/'");
$admin .= "\n// DB\n" . db_defines($db);
$admin .= "\n// OpenCart API\n" . def('OPENCART_SERVER', 'https://www.opencart.com/');

$root = dirname(__DIR__);

file_put_contents($root . '/store/config.php', $catalog);
file_put_contents($root . '/store/admin/config.php', $admin);

fwrite(STDOUT, "Wrote store/config.php and store/admin/config.php for {$url}\n");
