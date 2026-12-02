<?php
// Resolve database connection settings from Railway (or generic) environment variables.
function rasmati_db_config(): array
{
    $cfg = [
        'host'   => '127.0.0.1',
        'port'   => '3306',
        'user'   => 'root',
        'pass'   => '',
        'name'   => 'rasmati',
        'prefix' => getenv('DB_PREFIX') ?: 'oc_',
    ];

    // Prefer an explicit MySQL URL, then a generic DATABASE_URL.
    $url = getenv('MYSQL_URL') ?: getenv('MYSQL_PRIVATE_URL') ?: getenv('DATABASE_URL') ?: '';
    if ($url !== '') {
        $p = parse_url($url);
        if (is_array($p)) {
            if (!empty($p['host'])) { $cfg['host'] = $p['host']; }
            if (!empty($p['port'])) { $cfg['port'] = (string)$p['port']; }
            if (isset($p['user']))  { $cfg['user'] = urldecode($p['user']); }
            if (isset($p['pass']))  { $cfg['pass'] = urldecode($p['pass']); }
            if (!empty($p['path'])) { $cfg['name'] = ltrim($p['path'], '/'); }
        }
        return $cfg;
    }

    $map = [
        'host' => ['MYSQLHOST', 'MYSQL_HOST', 'DB_HOSTNAME'],
        'port' => ['MYSQLPORT', 'MYSQL_PORT', 'DB_PORT'],
        'user' => ['MYSQLUSER', 'MYSQL_USER', 'DB_USERNAME'],
        'pass' => ['MYSQLPASSWORD', 'MYSQL_PASSWORD', 'DB_PASSWORD'],
        'name' => ['MYSQLDATABASE', 'MYSQL_DATABASE', 'DB_DATABASE'],
    ];
    foreach ($map as $key => $envs) {
        foreach ($envs as $env) {
            $v = getenv($env);
            if ($v !== false && $v !== '') {
                $cfg[$key] = $v;
                break;
            }
        }
    }
    return $cfg;
}
