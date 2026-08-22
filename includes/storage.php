<?php

define('DATA_DIR', __DIR__ . '/../data');
define('UPLOADS_DIR', __DIR__ . '/../uploads');
define('AUTH_FILE', DATA_DIR . '/auth.json');
define('LINKS_FILE', DATA_DIR . '/links.json');
define('BUNDLES_FILE', DATA_DIR . '/bundles.json');
define('LOGINS_FILE', DATA_DIR . '/logins.json');

function read_json_file(string $path): array
{
    if (!file_exists($path)) {
        return [];
    }
    $content = file_get_contents($path);
    $data = json_decode($content, true);
    return is_array($data) ? $data : [];
}

function write_json_file(string $path, array $data): void
{
    $fp = fopen($path, 'c+');
    if (!$fp) {
        throw new RuntimeException("Nu pot scrie in $path");
    }
    flock($fp, LOCK_EX);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

function get_auth(): ?array
{
    if (!file_exists(AUTH_FILE)) {
        return null;
    }
    $data = read_json_file(AUTH_FILE);
    return isset($data['username'], $data['password_hash']) ? $data : null;
}

function save_auth(string $username, string $password): void
{
    write_json_file(AUTH_FILE, [
        'username' => $username,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);
}

function get_links(): array
{
    return read_json_file(LINKS_FILE);
}

function save_links(array $links): void
{
    write_json_file(LINKS_FILE, $links);
}

function add_link(array $link): void
{
    $links = get_links();
    $links[] = $link;
    save_links($links);
}

function find_link_by_token(string $token): ?array
{
    foreach (get_links() as $link) {
        if (hash_equals($link['token'], $token)) {
            return $link;
        }
    }
    return null;
}

function delete_link_by_token(string $token): void
{
    $links = array_values(array_filter(get_links(), fn($l) => !hash_equals($l['token'], $token)));
    save_links($links);
}

function get_bundles(): array
{
    return read_json_file(BUNDLES_FILE);
}

function save_bundles(array $bundles): void
{
    write_json_file(BUNDLES_FILE, $bundles);
}

function add_bundle(array $bundle): void
{
    $bundles = get_bundles();
    $bundles[] = $bundle;
    save_bundles($bundles);
}

function find_bundle_by_token(string $token): ?array
{
    foreach (get_bundles() as $bundle) {
        if (hash_equals($bundle['token'], $token)) {
            return $bundle;
        }
    }
    return null;
}

function delete_bundle_by_token(string $token): void
{
    $bundles = array_values(array_filter(get_bundles(), fn($b) => !hash_equals($b['token'], $token)));
    save_bundles($bundles);
}

function get_logins(): array
{
    return read_json_file(LOGINS_FILE);
}

function add_login(string $username, string $ip): void
{
    $logins = get_logins();
    $logins[] = [
        'username' => $username,
        'ip' => $ip,
        'at' => date('c'),
    ];
    write_json_file(LOGINS_FILE, $logins);
}
