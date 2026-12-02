<?php
// Generate store/config.php and store/admin/config.php for the container environment.
require __DIR__ . '/db_config.php';

$db = rasmati_db_config();

$domain = getenv('APP_DOMAIN') ?: (getenv('RAILWAY_PUBLIC_DOMAIN') ?: '');
$scheme = 'https';
if ($domain === '') {
    // Fallback for local container runs or RAILWAY_STATIC_URL containing a full URL.
    $static = getenv('RAILWAY_STATIC_URL') ?: '';
    if ($static !== '' && str_contains($static, '://')) {
        $p = parse_url($static);
        $domain = $p['host'] ?? 'localhost';
        $scheme = $p['scheme'] ?? 'https';
    } else {
        $domain = $static !== '' ? $static : 'localhost:8080';
        $scheme = (str_starts_with($domain, 'localhost') || str_starts_with($domain, '127.0.0.1')) ? 'http' : 'https';
    }
}
$base = $scheme . '://' . $domain . '/';

$root    = '/var/www/html/store/';
$storage = '/var/www/storage/';

function define_line(string $name, string $value): string
{
    return "define('" . $name . "', '" . addslashes($value) . "');\n";
}

function common_defines(string $root, string $storage, array $db): string
{
    $s  = define_line('DIR_OPENCART', $root);
    $s .= define_line('DIR_APPLICATION', $root . 'catalog/');
    $s .= define_line('DIR_EXTENSION', $root . 'extension/');
    $s .= define_line('DIR_IMAGE', $root . 'image/');
    $s .= define_line('DIR_SYSTEM', $root . 'system/');
    $s .= define_line('DIR_STORAGE', $storage);
    $s .= define_line('DIR_LANGUAGE', $root . 'catalog/language/');
    $s .= define_line('DIR_TEMPLATE', $root . 'catalog/view/template/');
    $s .= define_line('DIR_CONFIG', $root . 'system/config/');
    $s .= define_line('DIR_CACHE', $storage . 'cache/');
    $s .= define_line('DIR_DOWNLOAD', $storage . 'download/');
    $s .= define_line('DIR_LOGS', $storage . 'logs/');
    $s .= define_line('DIR_SESSION', $storage . 'session/');
    $s .= define_line('DIR_UPLOAD', $storage . 'upload/');
    $s .= "\n";
    $s .= define_line('DB_DRIVER', 'mysqli');
    $s .= define_line('DB_HOSTNAME', $db['host']);
    $s .= define_line('DB_USERNAME', $db['user']);
    $s .= define_line('DB_PASSWORD', $db['pass']);
    $s .= define_line('DB_DATABASE', $db['name']);
    $s .= define_line('DB_PORT', $db['port']);
    $s .= define_line('DB_PREFIX', $db['prefix']);
    $s .= define_line('DB_SSL_KEY', '');
    $s .= define_line('DB_SSL_CERT', '');
    $s .= define_line('DB_SSL_CA', '');
    return $s;
}

$catalog  = "<?php\n// APPLICATION\n";
$catalog .= define_line('APPLICATION', 'Catalog');
$catalog .= "\n// HTTP\n";
$catalog .= define_line('HTTP_SERVER', $base);
$catalog .= "\n// DIR\n";
$catalog .= common_defines($root, $storage, $db);

$admin  = "<?php\n// APPLICATION\n";
$admin .= define_line('APPLICATION', 'Admin');
$admin .= "\n// HTTP\n";
$admin .= define_line('HTTP_SERVER', $base . 'admin/');
$admin .= define_line('HTTP_CATALOG', $base);
$admin .= "\n// DIR\n";
$admin .= define_line('DIR_OPENCART', $root);
$admin .= define_line('DIR_APPLICATION', $root . 'admin/');
$admin .= define_line('DIR_EXTENSION', $root . 'extension/');
$admin .= define_line('DIR_IMAGE', $root . 'image/');
$admin .= define_line('DIR_SYSTEM', $root . 'system/');
$admin .= define_line('DIR_CATALOG', $root . 'catalog/');
$admin .= define_line('DIR_STORAGE', $storage);
$admin .= define_line('DIR_LANGUAGE', $root . 'admin/language/');
$admin .= define_line('DIR_TEMPLATE', $root . 'admin/view/template/');
$admin .= define_line('DIR_CONFIG', $root . 'system/config/');
$admin .= define_line('DIR_CACHE', $storage . 'cache/');
$admin .= define_line('DIR_DOWNLOAD', $storage . 'download/');
$admin .= define_line('DIR_LOGS', $storage . 'logs/');
$admin .= define_line('DIR_SESSION', $storage . 'session/');
$admin .= define_line('DIR_UPLOAD', $storage . 'upload/');
$admin .= "\n";
$admin .= define_line('DB_DRIVER', 'mysqli');
$admin .= define_line('DB_HOSTNAME', $db['host']);
$admin .= define_line('DB_USERNAME', $db['user']);
$admin .= define_line('DB_PASSWORD', $db['pass']);
$admin .= define_line('DB_DATABASE', $db['name']);
$admin .= define_line('DB_PORT', $db['port']);
$admin .= define_line('DB_PREFIX', $db['prefix']);
$admin .= define_line('DB_SSL_KEY', '');
$admin .= define_line('DB_SSL_CERT', '');
$admin .= define_line('DB_SSL_CA', '');
$admin .= "\n// OpenCart API\n";
$admin .= define_line('OPENCART_SERVER', 'https://www.opencart.com/');

file_put_contents('/var/www/html/store/config.php', $catalog);
file_put_contents('/var/www/html/store/admin/config.php', $admin);
echo "Generated config.php for {$base} (db {$db['name']} @ {$db['host']}:{$db['port']})\n";
