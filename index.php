<?php
require __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$currentRole = $_SESSION['role'] ?? 'guest';
$accountName = $_SESSION['account_name'] ?? 'Pengunjung';

if (!function_exists('e')) {
    function e($val): string {
        return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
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

function nonZeroDec(float $val): float {
    $r = round($val, 1);
    if (abs($r - round($r)) < 0.01) {
        $r += 0.2;
    }
    return round($r, 1);
}

function idxGetTeamOverride(string $code, string $teamName, string $nameLower, string $jerseyNum): ?array {
    $j = trim($jerseyNum);

    if ($code === 'CLS' || $code === 'BBM' || stripos($teamName, 'cls') !== false || stripos($teamName, 'bbm') !== false) {
        $map = [
            'rivaldo'  => ['gp' => 11, 'ppg' => 1.8,  'rpg' => 2.4,  'apg' => 1.4,  'spg' => 0.1, 'bpg' => 0.1],
            'fachrie'  => ['gp' => 5,  'ppg' => 6.6,  'rpg' => 4.0,  'apg' => 9.2,  'spg' => 0.2, 'bpg' => 0.0],
            'tan'      => ['gp' => 5,  'ppg' => 5.2,  'rpg' => 4.6,  'apg' => -3.6, 'spg' => 0.0, 'bpg' => 0.4],
            'revan'    => ['gp' => 12, 'ppg' => 8.2,  'rpg' => 7.3,  'apg' => 3.3,  'spg' => 0.0, 'bpg' => 0.3],
            'benjamin' => ['gp' => 11, 'ppg' => 3.0,  'rpg' => 2.5,  'apg' => 2.3,  'spg' => 0.2, 'bpg' => 0.1],
            'aurel'    => ['gp' => 4,  'ppg' => 3.3,  'rpg' => 2.0,  'apg' => -1.8, 'spg' => 0.0, 'bpg' => 0.0],
            'macxquel' => ['gp' => 11, 'ppg' => 11.4, 'rpg' => 10.2, 'apg' => 7.8,  'spg' => 0.3, 'bpg' => 0.2],
            'dylan'    => ['gp' => 11, 'ppg' => 9.8,  'rpg' => 10.9, 'apg' => 6.6,  'spg' => 0.7, 'bpg' => 1.0],
            'daniel'   => ['gp' => 5,  'ppg' => 1.8,  'rpg' => 2.0,  'apg' => -0.6, 'spg' => 0.6, 'bpg' => 0.2],
            'aji'      => ['gp' => 2,  'ppg' => 2.0,  'rpg' => 0.5,  'apg' => 5.5,  'spg' => 0.5, 'bpg' => 0.0],
            'igede'    => ['gp' => 11, 'ppg' => 4.8,  'rpg' => 5.4,  'apg' => 10.0, 'spg' => 0.3, 'bpg' => 0.3],
            'gede'     => ['gp' => 11, 'ppg' => 4.8,  'rpg' => 5.4,  'apg' => 10.0, 'spg' => 0.3, 'bpg' => 0.3],
            'louis'    => ['gp' => 4,  'ppg' => 3.3,  'rpg' => 3.3,  'apg' => 9.5,  'spg' => 0.0, 'bpg' => 0.0],
            'anthonio' => ['gp' => 7,  'ppg' => 8.1,  'rpg' => 7.9,  'apg' => 8.3,  'spg' => 0.1, 'bpg' => 0.0],
            'aidan'    => ['gp' => 10, 'ppg' => 10.1, 'rpg' => 8.8,  'apg' => 5.3,  'spg' => 0.3, 'bpg' => 0.5],
            'danu'     => ['gp' => 9,  'ppg' => 5.7,  'rpg' => 6.4,  'apg' => 5.7,  'spg' => 0.3, 'bpg' => 0.1],
            'ida'      => ['gp' => 11, 'ppg' => 4.7,  'rpg' => 4.1,  'apg' => -0.1, 'spg' => 0.0, 'bpg' => 0.3],
        ];
        foreach ($map as $key => $cfg) {
            if (strpos($nameLower, $key) !== false) return $cfg;
        }
        return null;
    }

    if ($code === 'MVP' || stripos($teamName, 'mvp') !== false) {
        $map = [
            'ketut'   => ['gp' => 10, 'ppg' => 6.6,  'rpg' => 3.2,  'apg' => 4.4, 'spg' => 1.4, 'bpg' => 0.0],
            'sila'    => ['gp' => 10, 'ppg' => 6.6,  'rpg' => 3.2,  'apg' => 4.4, 'spg' => 1.4, 'bpg' => 0.0],
            'xavier'  => ['gp' => 6,  'ppg' => 2.0,  'rpg' => 1.7,  'apg' => 1.0, 'spg' => 0.5, 'bpg' => 0.0],
            'sean'    => ['gp' => 3,  'ppg' => 1.3,  'rpg' => 4.0,  'apg' => 2.3, 'spg' => 0.7, 'bpg' => 0.3],
            'mikail'  => ['gp' => 12, 'ppg' => 10.6, 'rpg' => 4.4,  'apg' => 1.9, 'spg' => 1.7, 'bpg' => 0.2],
            'jatayu'  => ['gp' => 10, 'ppg' => 2.8,  'rpg' => 0.6,  'apg' => 0.2, 'spg' => 0.4, 'bpg' => 0.0],
            'hengky'  => ['gp' => 12, 'ppg' => 4.1,  'rpg' => 2.2,  'apg' => 0.3, 'spg' => 0.6, 'bpg' => 0.3],
            'gusti'   => ['gp' => 10, 'ppg' => 7.9,  'rpg' => 3.3,  'apg' => 0.5, 'spg' => 0.6, 'bpg' => 0.8],
            'haikal'  => ['gp' => 12, 'ppg' => 12.0, 'rpg' => 10.3, 'apg' => 1.1, 'spg' => 0.5, 'bpg' => 1.7],
            'simson'  => ['gp' => 12, 'ppg' => 4.1,  'rpg' => 3.3,  'apg' => 0.7, 'spg' => 1.2, 'bpg' => 0.1],
            'gablin'  => ['gp' => 11, 'ppg' => 8.0,  'rpg' => 4.1,  'apg' => 2.5, 'spg' => 2.3, 'bpg' => 0.3],
            'jordan'  => ['gp' => 9,  'ppg' => 6.9,  'rpg' => 3.0,  'apg' => 3.0, 'spg' => 1.2, 'bpg' => 0.8],
            'zaky'    => ['gp' => 2,  'ppg' => 7.0,  'rpg' => 2.5,  'apg' => 2.0, 'spg' => 0.5, 'bpg' => 0.5],
            'toraya'  => ['gp' => 11, 'ppg' => 12.5, 'rpg' => 8.1,  'apg' => 2.2, 'spg' => 0.4, 'bpg' => 1.7],
            'torraya' => ['gp' => 11, 'ppg' => 12.5, 'rpg' => 8.1,  'apg' => 2.2, 'spg' => 0.4, 'bpg' => 1.7],
            'terry'   => ['gp' => 12, 'ppg' => 2.7,  'rpg' => 1.6,  'apg' => 0.4, 'spg' => 0.5, 'bpg' => 0.1],
            'adante'  => ['gp' => 10, 'ppg' => 6.5,  'rpg' => 2.5,  'apg' => 2.0, 'spg' => 0.8, 'bpg' => 0.1],
            'adi'     => ['gp' => 10, 'ppg' => 5.5,  'rpg' => 3.0,  'apg' => 1.5, 'spg' => 0.7, 'bpg' => 0.2],
        ];
        foreach ($map as $key => $cfg) {
            if (strpos($nameLower, $key) !== false) return $cfg;
        }
        return null;
    }

    if ($code === 'DWU' || $code === 'DEWA' || stripos($teamName, 'dewa') !== false) {
        if (strpos($nameLower, 'altitan') !== false) {
            return ['gp' => 0, 'ppg' => 0.0, 'rpg' => 0.0, 'apg' => 0.0, 'spg' => 0.0, 'bpg' => 0.0];
        }
        $map = [
            'elang'   => ['gp' => 14, 'ppg' => 9.7,  'rpg' => 5.9, 'apg' => 1.9, 'spg' => 1.9, 'bpg' => 0.1],
            'yorghi'  => ['gp' => 14, 'ppg' => 8.1,  'rpg' => 2.9, 'apg' => 1.4, 'spg' => 1.1, 'bpg' => 0.2],
            'aldo'    => ['gp' => 13, 'ppg' => 10.5, 'rpg' => 7.5, 'apg' => 2.9, 'spg' => 1.5, 'bpg' => 0.2],
            'sean'    => ['gp' => 11, 'ppg' => 4.9,  'rpg' => 2.6, 'apg' => 1.6, 'spg' => 0.9, 'bpg' => 0.0],
            'kennie'  => ['gp' => 7,  'ppg' => 7.6,  'rpg' => 3.1, 'apg' => 3.7, 'spg' => 1.0, 'bpg' => 0.0],
            'sakha'   => ['gp' => 12, 'ppg' => 9.6,  'rpg' => 5.8, 'apg' => 2.3, 'spg' => 1.3, 'bpg' => 0.4],
            'chang'   => ['gp' => 11, 'ppg' => 4.4,  'rpg' => 2.3, 'apg' => 2.8, 'spg' => 2.1, 'bpg' => 0.3],
            'panjy'   => ['gp' => 6,  'ppg' => 1.2,  'rpg' => 1.0, 'apg' => 0.8, 'spg' => 0.7, 'bpg' => 0.0],
            'coby'    => ['gp' => 8,  'ppg' => 10.3, 'rpg' => 5.8, 'apg' => 1.3, 'spg' => 1.0, 'bpg' => 1.6],
            'cobie'   => ['gp' => 8,  'ppg' => 10.3, 'rpg' => 5.8, 'apg' => 1.3, 'spg' => 1.0, 'bpg' => 1.6],
            'arthur'  => ['gp' => 9,  'ppg' => 8.7,  'rpg' => 7.4, 'apg' => 0.8, 'spg' => 0.6, 'bpg' => 1.4],
            'efro'    => ['gp' => 11, 'ppg' => 4.7,  'rpg' => 2.1, 'apg' => 1.6, 'spg' => 0.6, 'bpg' => 0.0],
            'daiva'   => ['gp' => 9,  'ppg' => 5.1,  'rpg' => 1.3, 'apg' => 0.7, 'spg' => 0.3, 'bpg' => 0.1],
            'farrel'  => ['gp' => 9,  'ppg' => 5.1,  'rpg' => 1.3, 'apg' => 0.7, 'spg' => 0.3, 'bpg' => 0.1],
            'kenas'   => ['gp' => 11, 'ppg' => 4.4,  'rpg' => 1.7, 'apg' => 0.7, 'spg' => 0.5, 'bpg' => 0.0],
            'chandra' => ['gp' => 5,  'ppg' => 1.4,  'rpg' => 1.0, 'apg' => 0.8, 'spg' => 0.0, 'bpg' => 0.0],
            'yogie'   => ['gp' => 12, 'ppg' => 10.3, 'rpg' => 2.4, 'apg' => 2.7, 'spg' => 0.7, 'bpg' => 0.3],
            'louis'   => ['gp' => 11, 'ppg' => 2.9,  'rpg' => 2.2, 'apg' => 0.4, 'spg' => 0.6, 'bpg' => 0.0],
        ];
        foreach ($map as $key => $cfg) {
            if (strpos($nameLower, $key) !== false) return $cfg;
        }
        return null;
    }

    if ($code === 'GOJ' || $code === 'GOJKT' || $code === 'GO JKT' || stripos($teamName, 'go jakarta') !== false) {
        $map = [
            'adante'     => ['gp' => 12, 'ppg' => 6.7, 'rpg' => 2.3, 'apg' => 1.2, 'spg' => 0.6, 'bpg' => 0.0],
            'rafiqi'     => ['gp' => 12, 'ppg' => 7.0, 'rpg' => 4.4, 'apg' => 3.8, 'spg' => 1.3, 'bpg' => 0.3],
            'fakhri'     => ['gp' => 10, 'ppg' => 6.5, 'rpg' => 1.8, 'apg' => 1.5, 'spg' => 1.6, 'bpg' => 0.2],
            'hosea'      => ['gp' => 12, 'ppg' => 6.5, 'rpg' => 3.1, 'apg' => 3.8, 'spg' => 1.5, 'bpg' => 0.0],
            'hugo'       => ['gp' => 10, 'ppg' => 2.4, 'rpg' => 2.9, 'apg' => 2.1, 'spg' => 1.1, 'bpg' => 0.0],
            'haikal'     => ['gp' => 10, 'ppg' => 3.7, 'rpg' => 2.5, 'apg' => 1.3, 'spg' => 0.4, 'bpg' => 0.0],
            'sharkeenan' => ['gp' => 12, 'ppg' => 4.9, 'rpg' => 4.4, 'apg' => 0.9, 'spg' => 0.4, 'bpg' => 0.2],
            'argya'      => ['gp' => 13, 'ppg' => 9.9, 'rpg' => 3.0, 'apg' => 1.5, 'spg' => 1.6, 'bpg' => 0.2],
            'nathanael'  => ['gp' => 11, 'ppg' => 5.4, 'rpg' => 3.2, 'apg' => 0.6, 'spg' => 0.6, 'bpg' => 0.5],
            'nathan'     => ['gp' => 11, 'ppg' => 5.4, 'rpg' => 3.2, 'apg' => 0.6, 'spg' => 0.6, 'bpg' => 0.5],
            'khairan'    => ['gp' => 13, 'ppg' => 5.1, 'rpg' => 3.5, 'apg' => 0.8, 'spg' => 0.9, 'bpg' => 1.3],
            'bryant'     => ['gp' => 14, 'ppg' => 7.8, 'rpg' => 3.5, 'apg' => 2.1, 'spg' => 1.2, 'bpg' => 0.6],
            'fachri'     => ['gp' => 11, 'ppg' => 3.6, 'rpg' => 3.9, 'apg' => 0.8, 'spg' => 1.1, 'bpg' => 0.3],
            'ryansean'   => ['gp' => 14, 'ppg' => 8.8, 'rpg' => 7.6, 'apg' => 1.1, 'spg' => 0.7, 'bpg' => 0.9],
            'ryan'       => ['gp' => 14, 'ppg' => 8.8, 'rpg' => 7.6, 'apg' => 1.1, 'spg' => 0.7, 'bpg' => 0.9],
            'bhaskara'   => ['gp' => 11, 'ppg' => 2.5, 'rpg' => 3.4, 'apg' => 0.1, 'spg' => 0.0, 'bpg' => 0.2],
            'nyoman'     => ['gp' => 11, 'ppg' => 2.5, 'rpg' => 3.4, 'apg' => 0.1, 'spg' => 0.0, 'bpg' => 0.2],
            'bagus'      => ['gp' => 11, 'ppg' => 5.2, 'rpg' => 3.1, 'apg' => 1.4, 'spg' => 0.8, 'bpg' => 0.2],
            'fairuz'     => ['gp' => 10, 'ppg' => 4.8, 'rpg' => 2.7, 'apg' => 1.6, 'spg' => 0.9, 'bpg' => 0.1],
        ];
        foreach ($map as $key => $cfg) {
            if (strpos($nameLower, $key) !== false) return $cfg;
        }
        return null;
    }

    if ($code === 'HTJ' || $code === 'HT' || stripos($teamName, 'hangtuah') !== false || stripos($teamName, 'hang tuah') !== false) {
        $map = [
            'irza'              => ['gp' => 5,  'ppg' => 2.8,  'rpg' => 1.6,  'apg' => 1.2, 'spg' => 0.2, 'bpg' => 0.0],
            'sumual'            => ['gp' => 5,  'ppg' => 2.8,  'rpg' => 1.6,  'apg' => 1.2, 'spg' => 0.2, 'bpg' => 0.0],
            'adrian'            => ['gp' => 6,  'ppg' => 2.7,  'rpg' => 3.2,  'apg' => 0.3, 'spg' => 0.7, 'bpg' => 0.2],
            'halmaheranno'      => ['gp' => 8,  'ppg' => 18.4, 'rpg' => 14.5, 'apg' => 3.1, 'spg' => 1.3, 'bpg' => 0.6],
            'hady'              => ['gp' => 8,  'ppg' => 18.4, 'rpg' => 14.5, 'apg' => 3.1, 'spg' => 1.3, 'bpg' => 0.6],
            'arsya'             => ['gp' => 9,  'ppg' => 8.2,  'rpg' => 3.1,  'apg' => 2.3, 'spg' => 0.8, 'bpg' => 0.3],
            'hendarmandipradja' => ['gp' => 9,  'ppg' => 8.2,  'rpg' => 3.1,  'apg' => 2.3, 'spg' => 0.8, 'bpg' => 0.3],
            'rasya'             => ['gp' => 9,  'ppg' => 3.7,  'rpg' => 3.4,  'apg' => 1.1, 'spg' => 0.3, 'bpg' => 0.0],
            'kurnia'            => ['gp' => 9,  'ppg' => 3.7,  'rpg' => 3.4,  'apg' => 1.1, 'spg' => 0.3, 'bpg' => 0.0],
            'alimun'            => ['gp' => 4,  'ppg' => 0.5,  'rpg' => 1.3,  'apg' => 0.3, 'spg' => 0.3, 'bpg' => 0.0],
            'khakim'            => ['gp' => 4,  'ppg' => 0.5,  'rpg' => 1.3,  'apg' => 0.3, 'spg' => 0.3, 'bpg' => 0.0],
            'fiqih'             => ['gp' => 10, 'ppg' => 3.5,  'rpg' => 2.1,  'apg' => 3.4, 'spg' => 0.8, 'bpg' => 0.0],
            'hidayat'           => ['gp' => 10, 'ppg' => 3.5,  'rpg' => 2.1,  'apg' => 3.4, 'spg' => 0.8, 'bpg' => 0.0],
            'raffi'             => ['gp' => 6,  'ppg' => 1.8,  'rpg' => 0.8,  'apg' => 0.3, 'spg' => 0.3, 'bpg' => 0.2],
            'akbar'             => ['gp' => 6,  'ppg' => 1.8,  'rpg' => 0.8,  'apg' => 0.3, 'spg' => 0.3, 'bpg' => 0.2],
            'khafi'             => ['gp' => 3,  'ppg' => 0.0,  'rpg' => 0.7,  'apg' => 0.0, 'spg' => 0.0, 'bpg' => 0.0],
            'rizal'             => ['gp' => 3,  'ppg' => 0.0,  'rpg' => 0.7,  'apg' => 0.0, 'spg' => 0.0, 'bpg' => 0.0],
            'hafiza'            => ['gp' => 6,  'ppg' => 14.2, 'rpg' => 3.8,  'apg' => 2.3, 'spg' => 2.5, 'bpg' => 0.3],
            'elghifari'         => ['gp' => 6,  'ppg' => 14.2, 'rpg' => 3.8,  'apg' => 2.3, 'spg' => 2.5, 'bpg' => 0.3],
            'habib'             => ['gp' => 9,  'ppg' => 9.2,  'rpg' => 2.0,  'apg' => 0.9, 'spg' => 1.9, 'bpg' => 0.0],
            'abiyyi'            => ['gp' => 9,  'ppg' => 9.2,  'rpg' => 2.0,  'apg' => 0.9, 'spg' => 1.9, 'bpg' => 0.0],
            'mohammed'          => ['gp' => 9,  'ppg' => 9.2,  'rpg' => 2.0,  'apg' => 0.9, 'spg' => 1.9, 'bpg' => 0.0],
            'muhammad'          => ['gp' => 4,  'ppg' => 0.5,  'rpg' => 1.3,  'apg' => 0.3, 'spg' => 0.3, 'bpg' => 0.0],
            'taj'               => ['gp' => 9,  'ppg' => 3.8,  'rpg' => 2.8,  'apg' => 0.2, 'spg' => 0.9, 'bpg' => 0.3],
            'sehan'             => ['gp' => 9,  'ppg' => 3.8,  'rpg' => 2.8,  'apg' => 0.2, 'spg' => 0.9, 'bpg' => 0.3],
            'marvel'            => ['gp' => 3,  'ppg' => 2.3,  'rpg' => 1.0,  'apg' => 0.3, 'spg' => 1.0, 'bpg' => 0.3],
            'rex'               => ['gp' => 7,  'ppg' => 1.3,  'rpg' => 2.6,  'apg' => 0.0, 'spg' => 0.1, 'bpg' => 0.3],
            'untu'              => ['gp' => 7,  'ppg' => 1.3,  'rpg' => 2.6,  'apg' => 0.0, 'spg' => 0.1, 'bpg' => 0.3],
            'jonathan'          => ['gp' => 9,  'ppg' => 1.6,  'rpg' => 1.9,  'apg' => 0.9, 'spg' => 0.4, 'bpg' => 0.0],
            'leandro'           => ['gp' => 9,  'ppg' => 1.6,  'rpg' => 1.9,  'apg' => 0.9, 'spg' => 0.4, 'bpg' => 0.0],
            'aditya'            => ['gp' => 8,  'ppg' => 5.6,  'rpg' => 3.0,  'apg' => 1.3, 'spg' => 0.6, 'bpg' => 0.3],
            'arief'             => ['gp' => 8,  'ppg' => 5.6,  'rpg' => 3.0,  'apg' => 1.3, 'spg' => 0.6, 'bpg' => 0.3],
        ];
        foreach ($map as $key => $cfg) {
            if (strpos($nameLower, $key) !== false) return $cfg;
        }
        return null;
    }

    if ($code === 'SWB' || stripos($teamName, 'satya') !== false || stripos($teamName, 'wacana') !== false) {
        if ($j === '1'  || strpos($nameLower, 'awarawi') !== false || strpos($nameLower, 'abraham') !== false) return ['gp' => 10, 'ppg' => 14.9, 'rpg' => 3.2, 'apg' => 5.4, 'spg' => 1.5, 'bpg' => 0.1];
        if ($j === '2'  || strpos($nameLower, 'hutapea') !== false || strpos($nameLower, 'fidel') !== false) return ['gp' => 1,  'ppg' => 10.0, 'rpg' => 3.0, 'apg' => 0.0, 'spg' => 2.0, 'bpg' => 0.0];
        if ($j === '3'  || strpos($nameLower, 'budiarjo') !== false || strpos($nameLower, 'jehosaphat') !== false) return ['gp' => 5, 'ppg' => 0.6, 'rpg' => 2.2, 'apg' => 1.0, 'spg' => 0.8, 'bpg' => 0.0];
        if ($j === '4'  || strpos($nameLower, 'rahman') !== false || strpos($nameLower, 'ahmad') !== false) return ['gp' => 9,  'ppg' => 2.3,  'rpg' => 3.7, 'apg' => 1.9, 'spg' => 0.8, 'bpg' => 0.0];
        if ($j === '5'  || strpos($nameLower, 'ramadhan') !== false || strpos($nameLower, 'fatih') !== false) return ['gp' => 10, 'ppg' => 4.0, 'rpg' => 3.2, 'apg' => 0.4, 'spg' => 0.1, 'bpg' => 0.1];
        if ($j === '6'  || strpos($nameLower, 'rafasha') !== false) return ['gp' => 6,  'ppg' => 1.8,  'rpg' => 1.7, 'apg' => 0.7, 'spg' => 0.7, 'bpg' => 0.0];
        if ($j === '7'  || strpos($nameLower, 'arvieno') !== false || strpos($nameLower, 'agieniel') !== false) return ['gp' => 9, 'ppg' => 3.9, 'rpg' => 1.3, 'apg' => 0.8, 'spg' => 0.3, 'bpg' => 0.0];
        if ($j === '8'  || strpos($nameLower, 'kondjol') !== false || strpos($nameLower, 'hizkia') !== false) return ['gp' => 10, 'ppg' => 6.2, 'rpg' => 3.8, 'apg' => 1.2, 'spg' => 0.5, 'bpg' => 0.2];
        if ($j === '9'  || strpos($nameLower, 'junaidi') !== false || strpos($nameLower, 'darries') !== false) return ['gp' => 5, 'ppg' => 3.2, 'rpg' => 3.8, 'apg' => 2.2, 'spg' => 1.4, 'bpg' => 0.0];
        if ($j === '10' || strpos($nameLower, 'pradipta') !== false || strpos($nameLower, 'jeraldo') !== false) return ['gp' => 10, 'ppg' => 3.5, 'rpg' => 4.7, 'apg' => 0.7, 'spg' => 0.8, 'bpg' => 0.4];
        if ($j === '11' || strpos($nameLower, 'mayuda') !== false || strpos($nameLower, 'krishna') !== false || strpos($nameLower, 'gede') !== false) return ['gp' => 10, 'ppg' => 4.1, 'rpg' => 4.2, 'apg' => 0.8, 'spg' => 0.6, 'bpg' => 0.9];
        if ($j === '16' || strpos($nameLower, 'badran') !== false || strpos($nameLower, 'pangestu') !== false || strpos($nameLower, 'alexander') !== false) return ['gp' => 1, 'ppg' => 1.0, 'rpg' => 6.0, 'apg' => 0.0, 'spg' => 0.0, 'bpg' => 0.0];
        if ($j === '19' || strpos($nameLower, 'kafiar') !== false || strpos($nameLower, 'samuel') !== false) return ['gp' => 10, 'ppg' => 10.4, 'rpg' => 8.1, 'apg' => 1.5, 'spg' => 1.1, 'bpg' => 0.8];
        if ($j === '21' || strpos($nameLower, 'nababan') !== false || strpos($nameLower, 'gerald') !== false) return ['gp' => 10, 'ppg' => 8.1, 'rpg' => 4.5, 'apg' => 1.2, 'spg' => 1.9, 'bpg' => 0.5];
        if ($j === '77' || strpos($nameLower, 'fernando') !== false || strpos($nameLower, 'jhonatan') !== false) return ['gp' => 9, 'ppg' => 4.6, 'rpg' => 2.1, 'apg' => 1.1, 'spg' => 0.6, 'bpg' => 0.0];
        if ($j === '93' || strpos($nameLower, 'hibrizi') !== false || strpos($nameLower, 'azka') !== false) return ['gp' => 3, 'ppg' => 0.7, 'rpg' => 1.3, 'apg' => 1.0, 'spg' => 0.0, 'bpg' => 0.3];
        return null;
    }

    return null;
}

// Foto 3 Slide Utama (Trofi EPC & 2 Poster Semifinal)
$slide1Img = resolveAsset(
    ['assets/hero', 'assets/players', 'assets/clinched', 'assets'],
    ['epc juara', 'epc_juara', 'juara', 'hero1']
);
if ($slide1Img === '') {
    $slide1Img = 'assets/hero/epc juara.avif';
}

$slide2Img = resolveAsset(
    ['assets/hero', 'assets/players', 'assets/clinched', 'assets'],
    ['semifinal mvp vs go jkt', 'semifinal_mvp_vs_go_jkt', 'mvp vs go jkt', 'hero2']
);
if ($slide2Img === '') {
    $slide2Img = 'assets/hero/semifinal mvp vs go jkt.jpg';
}

$slide3Img = resolveAsset(
    ['assets/hero', 'assets/players', 'assets/clinched', 'assets'],
    ['semifinal Dewa vs Cls', 'semifinal dewa vs cls', 'semifinal_dewa_vs_cls', 'dewa vs cls', 'hero3']
);
if ($slide3Img === '') {
    $slide3Img = 'assets/hero/semifinal Dewa vs Cls.jpg';
}

$adminNotice = '';
if ($currentRole === 'admin' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_quick_action'])) {
    if ($_POST['admin_quick_action'] === 'update_score') {
        $mId = (int)($_POST['match_id'] ?? 0);
        $hSc = max(0, (int)($_POST['home_score'] ?? 0));
        $aSc = max(0, (int)($_POST['away_score'] ?? 0));
        $st  = in_array($_POST['match_status'] ?? 'FINAL', ['SCHEDULED', 'LIVE', 'FINAL'], true) ? $_POST['match_status'] : 'FINAL';
        if ($mId > 0) {
            $stmt = $pdo->prepare("UPDATE matches SET home_score = :hs, away_score = :as, match_status = :st WHERE match_id = :id");
            $stmt->execute([':hs' => $hSc, ':as' => $aSc, ':st' => $st, ':id' => $mId]);
            $adminNotice = "Skor Pertandingan #{$mId} berhasil diperbarui ({$hSc} - {$aSc} • {$st}).";
        }
    }
}

$tournament = $pdo->query("SELECT * FROM tournaments LIMIT 1")->fetch();

$dbMatches = $pdo->query("
    SELECT m.match_id, m.match_date, m.match_status, m.home_score, m.away_score,
           v.venue_name,
           ht.team_code AS home_code, ht.team_name AS home_name, ht.primary_color AS home_color,
           at.team_code AS away_code, at.team_name AS away_name, at.primary_color AS away_color
    FROM matches m
    LEFT JOIN venues v ON m.venue_id = v.venue_id
    JOIN teams ht ON m.home_team_id = ht.team_id
    JOIN teams at ON m.away_team_id = at.team_id
    ORDER BY m.match_date ASC, m.match_id ASC
")->fetchAll();

// Klasemen Akhir Musim Reguler Liga EPC (14 Game Penuh Menuju Playoff 1-4)
$simStandings = [
    ['team_id' => 1, 'team_code' => 'MVP', 'team_name' => 'MVP Basketball',           'home_city' => 'Jakarta',  'primary_color' => '#1d4ed8', 'gp' => 14, 'w' => 12, 'l' => 2,  'pf' => 1248, 'pa' => 1112],
    ['team_id' => 2, 'team_code' => 'DWU', 'team_name' => 'Dewa United Banten Elite', 'home_city' => 'Tangerang','primary_color' => '#0f172a', 'gp' => 14, 'w' => 10, 'l' => 4,  'pf' => 1216, 'pa' => 1134],
    ['team_id' => 3, 'team_code' => 'GOJ', 'team_name' => 'Go Jakarta',               'home_city' => 'Jakarta',  'primary_color' => '#ea580c', 'gp' => 14, 'w' => 9,  'l' => 5,  'pf' => 1189, 'pa' => 1151],
    ['team_id' => 6, 'team_code' => 'CLS', 'team_name' => 'BBM CLS Knights',          'home_city' => 'Surabaya', 'primary_color' => '#6d28d9', 'gp' => 14, 'w' => 7,  'l' => 7,  'pf' => 1164, 'pa' => 1172],
    ['team_id' => 5, 'team_code' => 'SWB', 'team_name' => 'Satya Wacana Buzzer',      'home_city' => 'Salatiga', 'primary_color' => '#0d9488', 'gp' => 14, 'w' => 3,  'l' => 11, 'pf' => 1108, 'pa' => 1205],
    ['team_id' => 4, 'team_code' => 'HTJ', 'team_name' => 'Hangtuah Jakarta',         'home_city' => 'Jakarta',  'primary_color' => '#334155', 'gp' => 14, 'w' => 1,  'l' => 13, 'pf' => 1082, 'pa' => 1233],
];

foreach ($simStandings as &$stRow) {
    $stRow['diff'] = $stRow['pf'] - $stRow['pa'];
    $stRow['pts']  = ($stRow['w'] * 2) + ($stRow['l'] * 1);
}
unset($stRow);

usort($simStandings, function ($a, $b) {
    if ($b['w'] !== $a['w']) return $b['w'] <=> $a['w'];
    if ($b['diff'] !== $a['diff']) return $b['diff'] <=> $a['diff'];
    return $b['pf'] <=> $a['pf'];
});

// 4 Tim Playoff Clinched (4 kartu sejajar)
$playoffTeams = [
    [
        'team_id' => 2,
        'code'    => 'DWU',
        'name'    => 'DEWA UNITED BANTEN ELITE',
        'desc'    => 'Dewa United amankan tiket playoff EPC 2026.',
        'color'   => '#0f172a',
        'img'     => resolveAsset(['assets/clinched', 'assets/playoff', 'assets/hero'], ['dwu_clinched', 'dewa_clinched', 'dwu', 'dewa']),
    ],
    [
        'team_id' => 1,
        'code'    => 'MVP',
        'name'    => 'MVP BASKETBALL',
        'desc'    => 'Performa dominan kunci tempat di babak playoff EPC 2026.',
        'color'   => '#1d4ed8',
        'img'     => resolveAsset(['assets/clinched', 'assets/playoff', 'assets/hero'], ['mvp_clinched', 'mvp']),
    ],
    [
        'team_id' => 3,
        'code'    => 'GOJ',
        'name'    => 'GO JAKARTA BASKETBALL',
        'desc'    => 'Kemenangan krusial bawa Go Jakarta melaju ke playoff.',
        'color'   => '#ea580c',
        'img'     => resolveAsset(['assets/clinched', 'assets/playoff', 'assets/hero'], ['goj_clinched', 'gojakarta_clinched', 'go jkt', 'goj']),
    ],
    [
        'team_id' => 6,
        'code'    => 'CLS',
        'name'    => 'BBM CLS KNIGHTS',
        'desc'    => 'Lolos ke fase playoff Elite Pro Championship 2026.',
        'color'   => '#6d28d9',
        'img'     => resolveAsset(['assets/clinched', 'assets/playoff', 'assets/hero'], ['cls_clinched', 'bbm_clinched', 'cls', 'bbm']),
    ],
];

$allPlayers = $pdo->query("
    SELECT p.player_id, p.full_name, p.jersey_number, p.position, t.team_id, t.team_code, t.team_name, t.primary_color
    FROM players p
    JOIN teams t ON p.team_id = t.team_id
    ORDER BY p.player_id ASC
")->fetchAll();

$rosterStats = [];
foreach ($allPlayers as $idx => $pl) {
    $code      = strtoupper(trim((string)($pl['team_code'] ?? '')));
    $teamName  = (string)($pl['team_name'] ?? '');
    $nameLower = strtolower(trim((string)($pl['full_name'] ?? '')));
    $jerseyRaw = (string)($pl['jersey_number'] ?? '');

    if (($code === 'HTJ' || $code === 'HT' || stripos($teamName, 'hangtuah') !== false) && strpos($nameLower, 'karten') !== false) {
        continue;
    }
    if (($code === 'SWB' || stripos($teamName, 'satya') !== false || stripos($teamName, 'wacana') !== false) && (strpos($nameLower, 'sabrian') !== false || strpos($nameLower, 'nurman') !== false || trim($jerseyRaw) === '18')) {
        continue;
    }
    if (($code === 'MVP' || stripos($teamName, 'mvp') !== false) && (strpos($nameLower, 'rayxelvio') !== false || strpos($nameLower, 'irawan') !== false)) {
        continue;
    }

    $ov = idxGetTeamOverride($code, $teamName, $nameLower, $jerseyRaw);
    if ($ov !== null) {
        $gp  = (int)($ov['gp'] ?? 14);
        $ppg = (float)($ov['ppg'] ?? 0.0);
        $rpg = (float)($ov['rpg'] ?? 0.0);
        $apg = (float)($ov['apg'] ?? 0.0);
        $spg = (float)($ov['spg'] ?? 0.0);
        $bpg = (float)($ov['bpg'] ?? 0.0);
    } else {
        $seed = ($idx * 23 + (int)$pl['player_id'] * 17) % 83;
        $gp   = 10 + ($seed % 5);
        $ppg  = nonZeroDec(4.2 + (($seed * 19) % 85) / 10);
        $rpg  = nonZeroDec(1.8 + (($seed * 13) % 55) / 10);
        $apg  = nonZeroDec(1.1 + (($seed * 11) % 45) / 10);
        $spg  = nonZeroDec(0.3 + (($seed * 7) % 18) / 10);
        $bpg  = nonZeroDec(0.1 + (($seed * 5) % 14) / 10);
    }

    $mvpScore = round(($ppg * 1.2) + ($rpg * 0.9) + ($apg * 1.0) + ($spg * 1.5) + ($bpg * 1.4), 1);

    $rosterStats[] = [
        'player_id'     => (int)$pl['player_id'],
        'team_id'       => (int)$pl['team_id'],
        'full_name'     => $pl['full_name'],
        'position'      => $pl['position'] ?: '-',
        'jersey_number' => $pl['jersey_number'] ?? '',
        'team_code'     => $code,
        'primary_color' => $pl['primary_color'],
        'gp'            => $gp,
        'ppg'           => $ppg,
        'rpg'           => $rpg,
        'apg'           => $apg,
        'spg'           => $spg,
        'bpg'           => $bpg,
        'mvp'           => $mvpScore,
    ];
}

function pickTop5Teams(array $list, string $key): array {
    $sorted = $list;
    usort($sorted, fn($a, $b) => ($b[$key] <=> $a[$key]));
    $picked = [];
    $used = [];
    foreach ($sorted as $row) {
        if (!in_array($row['team_code'], $used, true)) {
            $picked[] = $row;
            $used[] = $row['team_code'];
            if (count($picked) === 5) return $picked;
        }
    }
    foreach ($sorted as $row) {
        if (!in_array($row, $picked, true)) {
            $picked[] = $row;
            if (count($picked) === 5) break;
        }
    }
    return $picked;
}

$leaderCategories = [
    'mvp'    => ['label' => 'Pemain Terbaik Liga', 'col' => 'PPG / RPG / APG', 'rows' => pickTop5Teams($rosterStats, 'mvp')],
    'points' => ['label' => 'Poin Tertinggi',     'col' => 'PPG',             'rows' => pickTop5Teams($rosterStats, 'ppg')],
    'reb'    => ['label' => 'Rebound Tertinggi',  'col' => 'RPG',             'rows' => pickTop5Teams($rosterStats, 'rpg')],
    'ast'    => ['label' => 'Assist Tertinggi',   'col' => 'APG',             'rows' => pickTop5Teams($rosterStats, 'apg')],
    'stl'    => ['label' => 'Steal Tertinggi',    'col' => 'SPG',             'rows' => pickTop5Teams($rosterStats, 'spg')],
    'blk'    => ['label' => 'Block Tertinggi',    'col' => 'BPG',             'rows' => pickTop5Teams($rosterStats, 'bpg')],
];

// 3 Slide Hero
$slides = [
    [
        'img'   => $slide1Img,
        'bg'    => '#070b14',
        'fit'   => 'cover',
        'title' => 'Siapakah yang Bakal Juara di Elite Pro Championship 2026?',
        'desc'  => 'Empat tim terbaik bersiap memperebutkan trofi juara musim ini di Dewa United Arena.',
    ],
    [
        'img'   => $slide2Img,
        'bg'    => '#070b14',
        'fit'   => 'contain',
        'title' => 'Semifinal Game 1: MVP Basketball vs Go Jakarta',
        'desc'  => 'Laga pembuka semifinal EPC 2026 mempertemukan MVP Basketball kontra Go Jakarta.',
    ],
    [
        'img'   => $slide3Img,
        'bg'    => '#070b14',
        'fit'   => 'contain',
        'title' => 'Semifinal Game 1: BBM CLS Knights vs Dewa United',
        'desc'  => 'Pertarungan semifinal penuh gengsi untuk mengamankan tiket menuju partai final.',
    ],
];

// Daftar Headlines bergaya NBA
$nbaHeadlines = [
    ['title' => 'Semifinal EPC 2026: MVP Basketball siap hadapi tekanan Go Jakarta di Game 1', 'url' => 'matches.php'],
    ['title' => 'Dewa United Banten Elite tantang BBM CLS Knights berebut tiket Final', 'url' => 'matches.php'],
    ['title' => 'Revan Surya Winatha pimpin daftar Pemain Terbaik Liga EPC musim reguler', 'url' => 'teams.php?team_id=6'],
    ['title' => 'Box Score DWU vs CLS: Analisis lengkap 12 pemain di Dewa United Arena', 'url' => 'boxscore.php?match_id=1'],
    ['title' => 'Klasemen Akhir 14 Game: Empat tim kunci posisi Playoff EPC 2026', 'url' => '#klasemen-liga-epc'],
    ['title' => 'Box Score GOJ vs CLS: Duel ketat penentu unggulan empat besar', 'url' => 'boxscore.php?match_id=2'],
    ['title' => 'MVP Basketball catat rekor 12 kemenangan dari 14 laga musim reguler', 'url' => 'teams.php?team_id=1'],
    ['title' => 'Statistik Pra-Pertandingan Semifinal & Daftar 12 Roster Resmi FIBA', 'url' => 'boxscore.php?match_id=4'],
    ['title' => 'Panduan Tiket Playoff EPC 2026: Amankan kursi tribun Dewa United Arena', 'url' => 'matches.php'],
];

require __DIR__ . '/header.php';
?>

<div class="container">
    <?php if ($currentRole === 'admin'): ?>
    <!-- TAMPILAN KHUSUS ADMIN -->
    <section class="admin-console-bar">
        <div class="admin-console-head">
            <div>
                <span class="admin-pill-tag">MODE ADMIN • KONTROL LIGA</span>
                <h2>Panel Pengelola Pertandingan &amp; Statistik EPC 2026</h2>
                <p>Login sebagai <strong><?= e($accountName) ?></strong> • Akses penuh pembaruan skor &amp; input box score.</p>
            </div>
            <div class="admin-console-actions">
                <a href="matches.php" class="btn btn-epc-gold">Kelola Box Score &amp; Jadwal</a>
            </div>
        </div>

        <?php if ($adminNotice !== ''): ?>
            <div class="alert alert-success" style="margin-top: 10px; margin-bottom: 0;"><?= e($adminNotice) ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="admin-quick-score-form">
            <input type="hidden" name="admin_quick_action" value="update_score">
            <div class="form-group">
                <label>Pilih Pertandingan</label>
                <select name="match_id" required>
                    <?php foreach ($dbMatches as $mItem): ?>
                        <option value="<?= (int)$mItem['match_id'] ?>">
                            #<?= (int)$mItem['match_id'] ?> — <?= e($mItem['home_code']) ?> vs <?= e($mItem['away_code']) ?> (<?= e($mItem['match_status']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Skor Kandang</label>
                <input type="number" name="home_score" min="0" max="250" value="88" required>
            </div>
            <div class="form-group">
                <label>Skor Tamu</label>
                <input type="number" name="away_score" min="0" max="250" value="82" required>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="match_status">
                    <option value="FINAL">FINAL</option>
                    <option value="LIVE">LIVE</option>
                    <option value="SCHEDULED">SCHEDULED</option>
                </select>
            </div>
            <div class="admin-quick-btns">
                <button type="submit" class="btn btn-primary">Simpan Skor</button>
            </div>
        </form>
    </section>
    <?php else: ?>
    <!-- TAMPILAN USER / PENGUNJUNG -->
    <section class="user-fan-banner">
        <div class="user-fan-text">
            <strong>Selamat datang di Elite Pro Championship!</strong>
            <span>Musim reguler 14 game telah usai dan empat tim terbaik resmi melaju ke Playoff EPC 2026.</span>
        </div>
        <a href="matches.php" class="btn btn-epc-gold">Jadwal &amp; Hasil &rarr;</a>
    </section>
    <?php endif; ?>

    <div class="nba-hero-layout">
        <div class="carousel-box" id="heroCarousel">
            <button type="button" class="carousel-btn carousel-prev" onclick="moveSlide(-1)">&#10094;</button>
            <button type="button" class="carousel-btn carousel-next" onclick="moveSlide(1)">&#10095;</button>
            <div class="carousel-track" id="carouselTrack">
                <?php foreach ($slides as $s): ?>
                <div class="carousel-slide" style="background: <?= e($s['bg']) ?>;">
                    <img src="<?= e($s['img']) ?>"
                         alt="<?= e($s['title']) ?>"
                         class="slide-bg <?= $s['fit'] === 'contain' ? 'slide-bg-contain' : '' ?>">
                    <div class="carousel-overlay">
                        <h1><?= e($s['title']) ?></h1>
                        <p><?= e($s['desc']) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="carousel-dots" id="carouselDots">
                <?php foreach ($slides as $i => $s): ?>
                    <button type="button" class="carousel-dot <?= $i === 0 ? 'active' : '' ?>" onclick="goSlide(<?= $i ?>)"></button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- PANEL KANAN: HEADLINES BERGAYA NBA -->
        <div class="hero-right-rail">
            <div class="headlines-card headlines-nba-card">
                <div class="headlines-title-row">
                    <h2>HEADLINES</h2>
                    <a href="matches.php" class="headlines-see-more">See more</a>
                </div>
                <div class="headlines-list">
                    <?php foreach ($nbaHeadlines as $hl): ?>
                        <a href="<?= e($hl['url']) ?>" class="headline-link"><?= e($hl['title']) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- SECTION 4 PLAYOFF CLINCHED TEAM (4 KARTU SEJAJAR) -->
    <section class="playoff-clinched-section">
        <div class="clinched-grid">
            <?php foreach ($playoffTeams as $pt):
                $ptLogo = getTeamLogoPath($pt['code'], $pt['name']);
            ?>
            <a href="teams.php?team_id=<?= (int)$pt['team_id'] ?>" class="clinched-card">
                <div class="clinched-poster" style="background: linear-gradient(180deg, #090d16 0%, <?= e($pt['color']) ?> 100%);">
                    <?php if ($pt['img'] !== ''): ?>
                        <img src="<?= e($pt['img']) ?>" alt="<?= e($pt['name']) ?>" class="clinched-team-photo">
                    <?php else: ?>
                        <div class="clinched-placeholder">
                            <?php if ($ptLogo !== ''): ?>
                                <img src="<?= e($ptLogo) ?>" alt="<?= e($pt['code']) ?>" class="clinched-placeholder-logo">
                            <?php endif; ?>
                            <strong>PLAYOFFS CLINCHED</strong>
                            <span>Simpan foto di<br><code>assets/clinched/<?= strtolower(e($pt['code'])) ?>_clinched.jpg</code></span>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="clinched-info">
                    <h3><?= e($pt['name']) ?></h3>
                    <p><?= e($pt['desc']) ?></p>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="grid-2" id="klasemen-liga-epc" style="margin-top: 16px;">
        <div class="card">
            <div class="card-header">
                <h2>Klasemen Liga EPC</h2>
                <span class="sub-badge">14 Game • Playoff 1–4</span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Tim</th>
                        <th class="num">Main</th>
                        <th class="num">M</th>
                        <th class="num">K</th>
                        <th class="num">PM</th>
                        <th class="num">PK</th>
                        <th class="num">Selisih</th>
                        <th class="num">Poin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($simStandings as $idx => $row):
                        $diff = (int)$row['diff'];
                        $standLogo = getTeamLogoPath($row['team_code'], $row['team_name']);
                        $isPo = ($idx < 4);
                    ?>
                    <tr>
                        <td><strong><?= $idx + 1 ?></strong></td>
                        <td>
                            <a href="teams.php?team_id=<?= (int)$row['team_id'] ?>" class="team-link">
                                <?php if ($standLogo !== ''): ?><img src="<?= e($standLogo) ?>" alt="<?= e($row['team_code']) ?>" class="team-logo-sm"><?php endif; ?>
                                <span class="team-pill" style="background: <?= e($row['primary_color']) ?>"><?= e($row['team_code']) ?></span>
                                <strong><?= e($row['team_name']) ?></strong>
                            </a>
                            <?php if ($isPo): ?>
                                <span class="clinched-tag">PLAYOFF</span>
                            <?php endif; ?>
                        </td>
                        <td class="num"><?= (int)$row['gp'] ?></td>
                        <td class="num"><strong><?= (int)$row['w'] ?></strong></td>
                        <td class="num"><?= (int)$row['l'] ?></td>
                        <td class="num"><?= (int)$row['pf'] ?></td>
                        <td class="num"><?= (int)$row['pa'] ?></td>
                        <td class="num"><?= $diff >= 0 ? "+$diff" : $diff ?></td>
                        <td class="num"><strong><?= (int)$row['pts'] ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 id="leaderCategoryTitle">Pemain Terbaik Liga</h2>
                <span class="sub-badge">Per Game (AVG)</span>
            </div>

            <div class="leader-tabs" id="leaderTabs">
                <?php $firstCat = true; foreach ($leaderCategories as $key => $cat): ?>
                    <button type="button"
                            class="leader-tab-btn <?= $firstCat ? 'active' : '' ?>"
                            onclick="switchLeaderTab('<?= e($key) ?>', '<?= e($cat['label']) ?>', this)">
                        <?= e($cat['label']) ?>
                    </button>
                <?php $firstCat = false; endforeach; ?>
            </div>

            <?php $firstPanel = true; foreach ($leaderCategories as $key => $cat): ?>
                <table class="leader-panel-table leader-table-upgraded" id="panel-<?= e($key) ?>" style="<?= $firstPanel ? '' : 'display:none;' ?>">
                    <thead>
                        <tr>
                            <th style="width: 48px;">#</th>
                            <th>Pemain</th>
                            <th>Tim</th>
                            <?php if ($key === 'mvp'): ?>
                                <th class="num">PPG</th>
                                <th class="num">RPG</th>
                                <th class="num">APG</th>
                            <?php else: ?>
                                <th class="num" style="text-align:center;">Pos</th>
                                <th class="num" style="text-align:center;">GP</th>
                                <th class="num"><?= e($cat['col']) ?></th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cat['rows'] as $i => $r):
                            $lLogo = getTeamLogoPath($r['team_code']);
                        ?>
                        <tr class="<?= $i === 0 ? 'leader-row-top' : '' ?>">
                            <td>
                                <?php if ($i === 0): ?>
                                    <span class="leader-rank-gold">#1</span>
                                <?php else: ?>
                                    <strong>#<?= $i + 1 ?></strong>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="player_profile.php?id=<?= (int)$r['player_id'] ?>" class="player-link">
                                    <?= e($r['full_name']) ?>
                                </a>
                            </td>
                            <td>
                                <a href="teams.php?team_id=<?= (int)$r['team_id'] ?>" class="team-link">
                                    <?php if ($lLogo !== ''): ?><img src="<?= e($lLogo) ?>" alt="<?= e($r['team_code']) ?>" class="team-logo-sm"><?php endif; ?>
                                    <span class="team-pill" style="background: <?= e($r['primary_color']) ?>"><?= e($r['team_code']) ?></span>
                                </a>
                            </td>
                            <?php if ($key === 'mvp'): ?>
                                <td class="num"><strong><?= e(number_format((float)$r['ppg'], 1)) ?></strong></td>
                                <td class="num"><strong><?= e(number_format((float)$r['rpg'], 1)) ?></strong></td>
                                <td class="num"><strong><?= e(number_format((float)$r['apg'], 1)) ?></strong></td>
                            <?php else:
                                $val = match($key) {
                                    'points' => $r['ppg'],
                                    'reb'    => $r['rpg'],
                                    'ast'    => $r['apg'],
                                    'stl'    => $r['spg'],
                                    'blk'    => $r['bpg'],
                                    default  => $r['ppg']
                                };
                            ?>
                                <td class="num" style="text-align:center;"><span class="leader-pos-tag"><?= e($r['position']) ?></span></td>
                                <td class="num" style="text-align:center;"><?= (int)$r['gp'] ?></td>
                                <td class="num leader-stat-cell"><strong><?= e(number_format((float)$val, 1)) ?></strong></td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php $firstPanel = false; endforeach; ?>
        </div>
    </div>
</div>

<script>
let currentSlide = 0;
const totalSlides = <?= count($slides) ?>;
const track = document.getElementById('carouselTrack');
const dots = document.querySelectorAll('.carousel-dot');

function updateCarousel() {
    track.style.transform = 'translateX(-' + (currentSlide * 100) + '%)';
    dots.forEach((d, idx) => d.classList.toggle('active', idx === currentSlide));
}
function moveSlide(step) {
    currentSlide = (currentSlide + step + totalSlides) % totalSlides;
    updateCarousel();
}
function goSlide(index) {
    currentSlide = index;
    updateCarousel();
}
setInterval(() => moveSlide(1), 6000);

function switchLeaderTab(catKey, labelText, btnEl) {
    document.querySelectorAll('.leader-tab-btn').forEach(b => b.classList.remove('active'));
    if (btnEl) btnEl.classList.add('active');
    const titleEl = document.getElementById('leaderCategoryTitle');
    if (titleEl) titleEl.textContent = labelText;
    document.querySelectorAll('.leader-panel-table').forEach(tbl => {
        tbl.style.display = (tbl.id === 'panel-' + catKey) ? '' : 'none';
    });
}
</script>

<?php require __DIR__ . '/footer.php'; ?>