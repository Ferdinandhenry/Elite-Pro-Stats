<?php
$host = '127.0.0.1';
$db   = 'hoopers_stats_db';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die('Koneksi database gagal: ' . htmlspecialchars($e->getMessage()));
}
if (!function_exists('resolveAsset')) {
    function resolveAsset(array $folders, array $names): string {
        $exts = ['png', 'jpg', 'jpeg', 'webp', 'avif', 'PNG', 'JPG', 'JPEG', 'WEBP', 'AVIF'];
        foreach ($folders as $folder) {
            $dir = trim($folder, '/');
            foreach ($names as $name) {
                $clean = trim($name);
                foreach ($exts as $ext) {
                    $rel = "{$dir}/{$clean}.{$ext}";
                    $abs = __DIR__ . '/' . $rel;
                    if (is_file($abs)) {
                        $ver = @filemtime($abs) ?: time();
                        return $rel . '?v=' . $ver;
                    }
                }
            }
        }
        return '';
    }
}

if (!function_exists('getTeamLogoPath')) {
    function getTeamLogoPath(string $teamCode, string $teamName = ''): string {
        $code = strtolower(trim($teamCode));
        $name = strtolower(trim($teamName));

        $aliasMap = [
            'dwu' => ['dewa logo', 'logo dewa', 'dewa', 'dwu'],
            'cls' => ['cls logo', 'logo bbm', 'bbm', 'cls'],
            'goj' => ['logo gojkt', 'logo go jkt', 'gojkt logo', 'go jkt', 'goj'],
            'htj' => ['hangtuah logo', 'logo hangtuah', 'hangtuah', 'htj'],
            'mvp' => ['mvp logo', 'logo mvp', 'mvp'],
            'swb' => ['satya wacana logo', 'logo satya wacana', 'logo swb', 'satya wacana', 'swb'],
        ];

        $candidates = $aliasMap[$code] ?? [];

        if (empty($candidates) && $name !== '') {
            if (strpos($name, 'dewa') !== false) {
                $candidates = $aliasMap['dwu'];
            } elseif (strpos($name, 'cls') !== false || strpos($name, 'bbm') !== false) {
                $candidates = $aliasMap['cls'];
            } elseif (strpos($name, 'go') !== false || strpos($name, 'jakarta') !== false) {
                $candidates = $aliasMap['goj'];
            } elseif (strpos($name, 'hangtuah') !== false || strpos($name, 'hang tuah') !== false) {
                $candidates = $aliasMap['htj'];
            } elseif (strpos($name, 'mvp') !== false) {
                $candidates = $aliasMap['mvp'];
            } elseif (strpos($name, 'satya') !== false || strpos($name, 'wacana') !== false) {
                $candidates = $aliasMap['swb'];
            }
        }

        if (empty($candidates)) {
            $candidates = array_filter([$code . ' logo', 'logo ' . $code, $code]);
        }

        return resolveAsset(['assets/logo', 'assets/logos'], $candidates);
    }
}
if (!function_exists('resolveAsset')) {
    function resolveAsset(array $folders, array $names): string {
        $exts = ['png', 'jpg', 'jpeg', 'webp', 'avif', 'PNG', 'JPG', 'JPEG', 'WEBP', 'AVIF'];
        foreach ($folders as $folder) {
            $dir = trim($folder, '/');
            foreach ($names as $name) {
                $clean = trim($name);
                foreach ($exts as $ext) {
                    $rel = "{$dir}/{$clean}.{$ext}";
                    $abs = __DIR__ . '/' . $rel;
                    if (is_file($abs)) {
                        $ver = @filemtime($abs) ?: time();
                        return $rel . '?v=' . $ver;
                    }
                }
            }
        }
        return '';
    }
}

if (!function_exists('getEpcLogoPath')) {
    function getEpcLogoPath(): string {
        return resolveAsset(['assets/logo', 'assets/logos'], ['epc logo', 'logo epc', 'epc']);
    }
}

if (!function_exists('getTeamLogoPath')) {
    function getTeamLogoPath(string $teamCode, string $teamName = ''): string {
        $code = strtolower(trim($teamCode));
        $name = strtolower(trim($teamName));

        $aliasMap = [
            'dwu' => ['dewa logo', 'logo dewa', 'dewa', 'dwu'],
            'cls' => ['cls logo', 'logo cls', 'logo bbm', 'bbm', 'cls'],
            'goj' => ['logo gojkt', 'gojkt logo', 'logo go jkt', 'go jkt', 'goj'],
            'htj' => ['hangtuah logo', 'logo hangtuah', 'hangtuah', 'htj'],
            'mvp' => ['mvp logo', 'logo mvp', 'mvp'],
            'swb' => ['satya wacana logo', 'logo satya wacana', 'logo swb', 'satya wacana', 'swb'],
        ];

        $candidates = $aliasMap[$code] ?? [];
        if (empty($candidates) && $name !== '') {
            if (strpos($name, 'dewa') !== false) $candidates = $aliasMap['dwu'];
            elseif (strpos($name, 'cls') !== false || strpos($name, 'bbm') !== false) $candidates = $aliasMap['cls'];
            elseif (strpos($name, 'go') !== false || strpos($name, 'jakarta') !== false) $candidates = $aliasMap['goj'];
            elseif (strpos($name, 'hangtuah') !== false || strpos($name, 'hang tuah') !== false) $candidates = $aliasMap['htj'];
            elseif (strpos($name, 'mvp') !== false) $candidates = $aliasMap['mvp'];
            elseif (strpos($name, 'satya') !== false || strpos($name, 'wacana') !== false) $candidates = $aliasMap['swb'];
        }

        if (empty($candidates)) {
            $candidates = array_filter([$code . ' logo', 'logo ' . $code, $code]);
        }

        return resolveAsset(['assets/logo', 'assets/logos'], $candidates);
    }
}