<?php
require __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
                if ($clean === '') {
                    continue;
                }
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

function profileStatDec(float $val): float {
    $r = round($val, 1);
    if (abs($r - round($r)) < 0.01) {
        $r += 0.2;
    }
    return round($r, 1);
}

function completeProfileMetrics(array $base, int $seed): array {
    $gp  = (int)($base['gp'] ?? 10);
    $ppg = (float)($base['ppg'] ?? 6.0);
    $rpg = (float)($base['rpg'] ?? 3.0);
    $apg = (float)($base['apg'] ?? 1.5);
    $spg = (float)($base['spg'] ?? 0.6);
    $bpg = (float)($base['bpg'] ?? 0.2);

    $mpg    = $base['mpg'] ?? ($gp === 0 ? 0.0 : profileStatDec(min(32.5, max(8.5, 11.5 + ($ppg * 0.95) + (($seed % 5) * 0.6)))));
    $fgPct  = $base['fg_pct'] ?? ($gp === 0 ? 0.0 : profileStatDec(36.0 + (($seed * 13) % 180) / 10));
    $tpPct  = $base['tp_pct'] ?? ($gp === 0 ? 0.0 : profileStatDec(22.0 + (($seed * 11) % 190) / 10));
    $ftPct  = $base['ft_pct'] ?? ($gp === 0 ? 0.0 : profileStatDec(60.0 + (($seed * 7) % 250) / 10));
    $topg   = $base['topg'] ?? ($gp === 0 ? 0.0 : profileStatDec(0.8 + (($seed * 5) % 18) / 10));
    $eff    = $base['eff'] ?? ($gp === 0 ? 0 : (int)round(($ppg + $rpg + $apg + $spg + $bpg - $topg) * max(1, $gp) * 0.85));

    return [
        'photo'  => $base['photo'] ?? [],
        'height' => $base['height'] ?? null,
        'gp'     => $gp,
        'ppg'    => $ppg,
        'rpg'    => $rpg,
        'apg'    => $apg,
        'spg'    => $spg,
        'bpg'    => $bpg,
        'mpg'    => $mpg,
        'fg_pct' => $fgPct,
        'tp_pct' => $tpPct,
        'ft_pct' => $ftPct,
        'topg'   => $topg,
        'eff'    => $eff,
    ];
}

function getTeamPlayerProfileOverride(string $teamCode, string $teamName, string $nameLower, string $jerseyNum, string $posStr, int $seed): ?array {
    $code = strtoupper(trim($teamCode));
    $j = trim($jerseyNum);

    if ($code === 'CLS' || stripos($teamName, 'cls') !== false || stripos($teamName, 'bbm') !== false) {
        $clsMap = [
            'rivaldo'  => ['photo' => ['rivaldo_cls'],  'gp' => 11, 'ppg' => 1.8,  'rpg' => 2.4,  'apg' => 1.4,  'spg' => 0.1, 'bpg' => 0.1, 'mpg' => 19.3, 'fg_pct' => 39.5, 'tp_pct' => 36.8, 'ft_pct' => 40.0,  'topg' => 1.1, 'eff' => 21],
            'fachrie'  => ['photo' => ['fachrie_cls'],  'gp' => 5,  'ppg' => 6.6,  'rpg' => 4.0,  'apg' => 9.2,  'spg' => 0.2, 'bpg' => 0.0, 'mpg' => 18.0, 'fg_pct' => 27.3, 'tp_pct' => 27.3, 'ft_pct' => 40.0,  'topg' => 2.4, 'eff' => 35],
            'tan'      => ['photo' => ['tan_cls'],      'gp' => 5,  'ppg' => 5.2,  'rpg' => 4.6,  'apg' => -3.6, 'spg' => 0.0, 'bpg' => 0.4, 'mpg' => 21.4, 'fg_pct' => 38.5, 'tp_pct' => 26.9, 'ft_pct' => 75.0,  'topg' => 1.2, 'eff' => 28],
            'revan'    => ['photo' => ['revan_cls'],    'gp' => 12, 'ppg' => 8.2,  'rpg' => 7.3,  'apg' => 3.3,  'spg' => 0.0, 'bpg' => 0.3, 'mpg' => 27.9, 'fg_pct' => 36.2, 'tp_pct' => 32.7, 'ft_pct' => 73.9,  'topg' => 1.0, 'eff' => 108],
            'benjamin' => ['photo' => ['benjamin_cls'], 'gp' => 11, 'ppg' => 3.0,  'rpg' => 2.5,  'apg' => 2.3,  'spg' => 0.2, 'bpg' => 0.1, 'mpg' => 23.7, 'fg_pct' => 34.8, 'tp_pct' => 27.3, 'ft_pct' => 66.7,  'topg' => 1.0, 'eff' => 36],
            'aurel'    => ['photo' => ['aurel_cls'],    'gp' => 4,  'ppg' => 3.3,  'rpg' => 2.0,  'apg' => -1.8, 'spg' => 0.0, 'bpg' => 0.0, 'mpg' => 18.3, 'fg_pct' => 26.9, 'tp_pct' => 23.1, 'ft_pct' => 50.0,  'topg' => 0.5, 'eff' => 14],
            'macxquel' => ['photo' => ['macxquel_cls'], 'gp' => 11, 'ppg' => 11.4, 'rpg' => 10.2, 'apg' => 7.8,  'spg' => 0.3, 'bpg' => 0.2, 'mpg' => 31.0, 'fg_pct' => 40.0, 'tp_pct' => 35.2, 'ft_pct' => 75.0,  'topg' => 1.2, 'eff' => 132],
            'dylan'    => ['photo' => ['dylan_cls'],    'gp' => 11, 'ppg' => 9.8,  'rpg' => 10.9, 'apg' => 6.6,  'spg' => 0.7, 'bpg' => 1.0, 'mpg' => 30.9, 'fg_pct' => 50.5, 'tp_pct' => 49.1, 'ft_pct' => 84.6,  'topg' => 1.5, 'eff' => 114],
            'daniel'   => ['photo' => ['daniel_cls'],   'gp' => 5,  'ppg' => 1.8,  'rpg' => 2.0,  'apg' => -0.6, 'spg' => 0.6, 'bpg' => 0.2, 'mpg' => 16.6, 'fg_pct' => 55.6, 'tp_pct' => 55.6, 'ft_pct' => 0.0,   'topg' => 0.8, 'eff' => 9],
            'aji'      => ['photo' => ['aji_cls'],      'gp' => 2,  'ppg' => 2.0,  'rpg' => 0.5,  'apg' => 5.5,  'spg' => 0.5, 'bpg' => 0.0, 'mpg' => 17.5, 'fg_pct' => 0.0,  'tp_pct' => 0.0,  'ft_pct' => 50.0,  'topg' => 0.0, 'eff' => 5],
            'igede'    => ['photo' => ['igede_cls', 'gede_cls'], 'gp' => 11, 'ppg' => 4.8, 'rpg' => 5.4, 'apg' => 10.0, 'spg' => 0.3, 'bpg' => 0.3, 'mpg' => 27.1, 'fg_pct' => 41.5, 'tp_pct' => 41.5, 'ft_pct' => 88.2, 'topg' => 2.1, 'eff' => 60],
            'gede'     => ['photo' => ['igede_cls', 'gede_cls'], 'gp' => 11, 'ppg' => 4.8, 'rpg' => 5.4, 'apg' => 10.0, 'spg' => 0.3, 'bpg' => 0.3, 'mpg' => 27.1, 'fg_pct' => 41.5, 'tp_pct' => 41.5, 'ft_pct' => 88.2, 'topg' => 2.1, 'eff' => 60],
            'louis'    => ['photo' => ['louis_cls'],    'gp' => 4,  'ppg' => 3.3,  'rpg' => 3.3,  'apg' => 9.5,  'spg' => 0.0, 'bpg' => 0.0, 'mpg' => 13.0, 'fg_pct' => 46.2, 'tp_pct' => 38.5, 'ft_pct' => 100.0, 'topg' => 0.5, 'eff' => 13],
            'anthonio' => ['photo' => ['anthonio_cls'], 'gp' => 7,  'ppg' => 8.1,  'rpg' => 7.9,  'apg' => 8.3,  'spg' => 0.1, 'bpg' => 0.0, 'mpg' => 25.7, 'fg_pct' => 43.0, 'tp_pct' => 35.1, 'ft_pct' => 75.0,  'topg' => 1.3, 'eff' => 61],
            'aidan'    => ['photo' => ['aidan_cls'],    'gp' => 10, 'ppg' => 10.1, 'rpg' => 8.8,  'apg' => 5.3,  'spg' => 0.3, 'bpg' => 0.5, 'mpg' => 25.9, 'fg_pct' => 38.6, 'tp_pct' => 32.7, 'ft_pct' => 66.7,  'topg' => 2.4, 'eff' => 108],
            'danu'     => ['photo' => ['danu_cls'],     'gp' => 9,  'ppg' => 5.7,  'rpg' => 6.4,  'apg' => 5.7,  'spg' => 0.3, 'bpg' => 0.1, 'mpg' => 17.0, 'fg_pct' => 43.1, 'tp_pct' => 41.2, 'ft_pct' => 82.4,  'topg' => 1.0, 'eff' => 58],
            'ida'      => ['photo' => ['ida_cls'],      'gp' => 11, 'ppg' => 4.7,  'rpg' => 4.1,  'apg' => -0.1, 'spg' => 0.0, 'bpg' => 0.3, 'mpg' => 26.1, 'fg_pct' => 40.4, 'tp_pct' => 36.5, 'ft_pct' => 33.3,  'topg' => 0.9, 'eff' => 56],
        ];
        foreach ($clsMap as $k => $v) {
            if (strpos($nameLower, $k) !== false) return completeProfileMetrics($v, $seed);
        }
    }

    if ($code === 'SWB' || stripos($teamName, 'satya') !== false || stripos($teamName, 'wacana') !== false) {
        $swbMap = [
            '1'  => ['photo' => ['abraham_swb'], 'gp' => 10, 'ppg' => 14.9, 'rpg' => 3.2, 'apg' => 5.4, 'spg' => 1.5, 'bpg' => 0.1, 'mpg' => 24.3, 'fg_pct' => 45.0, 'tp_pct' => 31.7, 'ft_pct' => 83.3, 'topg' => 3.7, 'eff' => 135],
            '2'  => ['photo' => ['hutapea_swb'], 'gp' => 1, 'ppg' => 10.0, 'rpg' => 3.0, 'apg' => 0.0, 'spg' => 2.0, 'bpg' => 0.0, 'mpg' => 24.2, 'fg_pct' => 57.1, 'tp_pct' => 50.0, 'ft_pct' => 0.0, 'topg' => 2.0, 'eff' => 10],
            '3'  => ['photo' => ['jehosaphat_swb'], 'gp' => 5, 'ppg' => 0.6, 'rpg' => 2.2, 'apg' => 1.0, 'spg' => 0.8, 'bpg' => 0.0, 'mpg' => 9.4, 'fg_pct' => 11.1, 'tp_pct' => 12.5, 'ft_pct' => 0.0, 'topg' => 0.8, 'eff' => 11],
            '4'  => ['photo' => ['ahmad_swb'], 'gp' => 9, 'ppg' => 2.3, 'rpg' => 3.7, 'apg' => 1.9, 'spg' => 0.8, 'bpg' => 0.0, 'mpg' => 14.4, 'fg_pct' => 24.1, 'tp_pct' => 0.0, 'ft_pct' => 53.8, 'topg' => 3.6, 'eff' => 18],
            '5'  => ['photo' => ['fatih_swb'], 'gp' => 10, 'ppg' => 4.0, 'rpg' => 3.2, 'apg' => 0.4, 'spg' => 0.1, 'bpg' => 0.1, 'mpg' => 18.6, 'fg_pct' => 41.9, 'tp_pct' => 0.0, 'ft_pct' => 33.3, 'topg' => 1.6, 'eff' => 29],
            '6'  => ['photo' => ['rafasha_swb'], 'gp' => 6, 'ppg' => 1.8, 'rpg' => 1.7, 'apg' => 0.7, 'spg' => 0.7, 'bpg' => 0.0, 'mpg' => 9.0, 'fg_pct' => 20.0, 'tp_pct' => 22.2, 'ft_pct' => 50.0, 'topg' => 1.7, 'eff' => 2],
            '7'  => ['photo' => ['agieniel_swb'], 'gp' => 9, 'ppg' => 3.9, 'rpg' => 1.3, 'apg' => 0.8, 'spg' => 0.3, 'bpg' => 0.0, 'mpg' => 10.3, 'fg_pct' => 28.6, 'tp_pct' => 8.3, 'ft_pct' => 83.3, 'topg' => 1.3, 'eff' => 13],
            '8'  => ['photo' => ['hizkia_swb'], 'gp' => 10, 'ppg' => 6.2, 'rpg' => 3.8, 'apg' => 1.2, 'spg' => 0.5, 'bpg' => 0.2, 'mpg' => 17.7, 'fg_pct' => 40.6, 'tp_pct' => 11.1, 'ft_pct' => 37.5, 'topg' => 1.8, 'eff' => 48],
            '9'  => ['photo' => ['darries_swb'], 'gp' => 5, 'ppg' => 3.2, 'rpg' => 3.8, 'apg' => 2.2, 'spg' => 1.4, 'bpg' => 0.0, 'mpg' => 17.5, 'fg_pct' => 29.2, 'tp_pct' => 14.3, 'ft_pct' => 33.3, 'topg' => 1.6, 'eff' => 26],
            '10' => ['photo' => ['jeraldo_swb'], 'gp' => 10, 'ppg' => 3.5, 'rpg' => 4.7, 'apg' => 0.7, 'spg' => 0.8, 'bpg' => 0.4, 'mpg' => 21.4, 'fg_pct' => 36.4, 'tp_pct' => 25.0, 'ft_pct' => 25.0, 'topg' => 1.0, 'eff' => 60],
            '11' => ['photo' => ['gede_swb'], 'gp' => 10, 'ppg' => 4.1, 'rpg' => 4.2, 'apg' => 0.8, 'spg' => 0.6, 'bpg' => 0.9, 'mpg' => 16.1, 'fg_pct' => 45.9, 'tp_pct' => 0.0, 'ft_pct' => 70.0, 'topg' => 1.0, 'eff' => 73],
            '16' => ['photo' => ['alexander_swb'], 'gp' => 1, 'ppg' => 1.0, 'rpg' => 6.0, 'apg' => 0.0, 'spg' => 0.0, 'bpg' => 0.0, 'mpg' => 8.8, 'fg_pct' => 0.0, 'tp_pct' => 0.0, 'ft_pct' => 25.0, 'topg' => 2.0, 'eff' => 2],
            '19' => ['photo' => ['samuel_swb'], 'gp' => 10, 'ppg' => 10.4, 'rpg' => 8.1, 'apg' => 1.5, 'spg' => 1.1, 'bpg' => 0.8, 'mpg' => 21.9, 'fg_pct' => 51.2, 'tp_pct' => 50.0, 'ft_pct' => 58.6, 'topg' => 1.7, 'eff' => 149],
            '21' => ['photo' => ['nababan_swb'], 'gp' => 10, 'ppg' => 8.1, 'rpg' => 4.5, 'apg' => 1.2, 'spg' => 1.9, 'bpg' => 0.5, 'mpg' => 22.7, 'fg_pct' => 34.4, 'tp_pct' => 26.3, 'ft_pct' => 70.0, 'topg' => 1.3, 'eff' => 85],
            '77' => ['photo' => ['jhonatan_swb'], 'gp' => 9, 'ppg' => 4.6, 'rpg' => 2.1, 'apg' => 1.1, 'spg' => 0.6, 'bpg' => 0.0, 'mpg' => 10.8, 'fg_pct' => 55.6, 'tp_pct' => 33.3, 'ft_pct' => 0.0, 'topg' => 0.8, 'eff' => 50],
            '93' => ['photo' => ['muhammad_swb', 'azka_swb', 'hibrizi_swb'], 'gp' => 3, 'ppg' => 0.7, 'rpg' => 1.3, 'apg' => 1.0, 'spg' => 0.0, 'bpg' => 0.3, 'mpg' => 10.6, 'fg_pct' => 100.0, 'tp_pct' => 0.0, 'ft_pct' => 0.0, 'topg' => 0.7, 'eff' => 8],
        ];
        if (isset($swbMap[$j])) {
            return $swbMap[$j];
        }
    }

    if ($code === 'MVP') {
        $mvpMap = [
            'ketut'   => ['photo' => ['ketut_mvp', 'sila_mvp'], 'height' => 180, 'gp' => 10, 'ppg' => 6.6,  'rpg' => 3.2,  'apg' => 4.4, 'spg' => 1.4, 'bpg' => 0.0],
            'sila'    => ['photo' => ['ketut_mvp', 'sila_mvp'], 'height' => 180, 'gp' => 10, 'ppg' => 6.6,  'rpg' => 3.2,  'apg' => 4.4, 'spg' => 1.4, 'bpg' => 0.0],
            'xavier'  => ['photo' => ['xavier_mvp'], 'height' => 185, 'gp' => 6,  'ppg' => 2.0,  'rpg' => 1.7,  'apg' => 1.0, 'spg' => 0.5, 'bpg' => 0.0],
            'sean'    => ['photo' => ['sean_mvp'], 'height' => 184, 'gp' => 3,  'ppg' => 1.3,  'rpg' => 4.0,  'apg' => 2.3, 'spg' => 0.7, 'bpg' => 0.3],
            'mikail'  => ['photo' => ['mikail_mvp'], 'height' => 187, 'gp' => 12, 'ppg' => 10.6, 'rpg' => 4.4,  'apg' => 1.9, 'spg' => 1.7, 'bpg' => 0.2],
            'jatayu'  => ['photo' => ['jatayu_mvp'], 'height' => 186, 'gp' => 10, 'ppg' => 2.8,  'rpg' => 0.6,  'apg' => 0.2, 'spg' => 0.4, 'bpg' => 0.0],
            'hengky'  => ['photo' => ['hengky_mvp'], 'height' => 184, 'gp' => 12, 'ppg' => 4.1,  'rpg' => 2.2,  'apg' => 0.3, 'spg' => 0.6, 'bpg' => 0.3],
            'gusti'   => ['photo' => ['gusti_mvp'], 'height' => 188, 'gp' => 10, 'ppg' => 7.9,  'rpg' => 3.3,  'apg' => 0.5, 'spg' => 0.6, 'bpg' => 0.8],
            'haikal'  => ['photo' => ['haikal_mvp'], 'height' => 191, 'gp' => 12, 'ppg' => 12.0, 'rpg' => 10.3, 'apg' => 1.1, 'spg' => 0.5, 'bpg' => 1.7],
            'simson'  => ['photo' => ['simson_mvp'], 'height' => 182, 'gp' => 12, 'ppg' => 4.1,  'rpg' => 3.3,  'apg' => 0.7, 'spg' => 1.2, 'bpg' => 0.1],
            'gablin'  => ['photo' => ['gablin_mvp'], 'height' => 184, 'gp' => 11, 'ppg' => 8.0,  'rpg' => 4.1,  'apg' => 2.5, 'spg' => 2.3, 'bpg' => 0.3],
            'jordan'  => ['photo' => ['jordan_mvp'], 'height' => 182, 'gp' => 9,  'ppg' => 6.9,  'rpg' => 3.0,  'apg' => 3.0, 'spg' => 1.2, 'bpg' => 0.8],
            'zaky'    => ['photo' => ['zaky_mvp'], 'height' => 183, 'gp' => 2,  'ppg' => 7.0,  'rpg' => 2.5,  'apg' => 2.0, 'spg' => 0.5, 'bpg' => 0.5],
            'toraya'  => ['photo' => ['toraya_mvp', 'torraya_mvp'], 'height' => 200, 'gp' => 11, 'ppg' => 12.5, 'rpg' => 8.1, 'apg' => 2.2, 'spg' => 0.4, 'bpg' => 1.7],
            'torraya' => ['photo' => ['toraya_mvp', 'torraya_mvp'], 'height' => 200, 'gp' => 11, 'ppg' => 12.5, 'rpg' => 8.1, 'apg' => 2.2, 'spg' => 0.4, 'bpg' => 1.7],
            'terry'   => ['photo' => ['terry_mvp'], 'height' => 186, 'gp' => 12, 'ppg' => 2.7,  'rpg' => 1.6,  'apg' => 0.4, 'spg' => 0.5, 'bpg' => 0.1],
            'adante'  => ['photo' => ['adante_mvp'], 'height' => 180, 'gp' => 10, 'ppg' => 6.5,  'rpg' => 2.5,  'apg' => 2.0, 'spg' => 0.8, 'bpg' => 0.1],
            'adi'     => ['photo' => ['adi_mvp'], 'height' => 183, 'gp' => 10, 'ppg' => 5.5,  'rpg' => 3.0,  'apg' => 1.5, 'spg' => 0.7, 'bpg' => 0.2],
        ];
        foreach ($mvpMap as $k => $v) {
            if (strpos($nameLower, $k) !== false) return completeProfileMetrics($v, $seed);
        }
    }

    if ($code === 'GOJ' || $code === 'GOJKT' || $code === 'GO JKT') {
        $gojMap = [
            'adante'     => ['photo' => ['adante_gojkt', 'adante_mvp'], 'height' => 178, 'gp' => 12, 'ppg' => 6.7, 'rpg' => 2.3, 'apg' => 1.2, 'spg' => 0.6, 'bpg' => 0.0],
            'rafiqi'     => ['photo' => ['rafiqi_gojkt'], 'height' => 179, 'gp' => 12, 'ppg' => 7.0, 'rpg' => 4.4, 'apg' => 3.8, 'spg' => 1.3, 'bpg' => 0.3],
            'fakhri'     => ['photo' => ['fakhri_gojkt'], 'height' => 177, 'gp' => 10, 'ppg' => 6.5, 'rpg' => 1.8, 'apg' => 1.5, 'spg' => 1.6, 'bpg' => 0.2],
            'hosea'      => ['photo' => ['hosea_gojkt'], 'height' => 184, 'gp' => 12, 'ppg' => 6.5, 'rpg' => 3.1, 'apg' => 3.8, 'spg' => 1.5, 'bpg' => 0.0],
            'hugo'       => ['photo' => ['hugo_gojkt'], 'height' => 180, 'gp' => 10, 'ppg' => 2.4, 'rpg' => 2.9, 'apg' => 2.1, 'spg' => 1.1, 'bpg' => 0.0],
            'haikal'     => ['photo' => ['haikal_gojkt'], 'height' => 183, 'gp' => 10, 'ppg' => 3.7, 'rpg' => 2.5, 'apg' => 1.3, 'spg' => 0.4, 'bpg' => 0.0],
            'sharkeenan' => ['photo' => ['sharkeenan_gojkt', 'sharkeenan_go'], 'height' => 187, 'gp' => 12, 'ppg' => 4.9, 'rpg' => 4.4, 'apg' => 0.9, 'spg' => 0.4, 'bpg' => 0.2],
            'argya'      => ['photo' => ['argya_gojkt'], 'height' => 185, 'gp' => 13, 'ppg' => 9.9, 'rpg' => 3.0, 'apg' => 1.5, 'spg' => 1.6, 'bpg' => 0.2],
            'nathanael'  => ['photo' => ['nathan_gojkt', 'nathanael_gojkt'], 'height' => 188, 'gp' => 11, 'ppg' => 5.4, 'rpg' => 3.2, 'apg' => 0.6, 'spg' => 0.6, 'bpg' => 0.5],
            'nathan'     => ['photo' => ['nathan_gojkt', 'nathanael_gojkt'], 'height' => 188, 'gp' => 11, 'ppg' => 5.4, 'rpg' => 3.2, 'apg' => 0.6, 'spg' => 0.6, 'bpg' => 0.5],
            'khairan'    => ['photo' => ['khairan_gojkt'], 'height' => 189, 'gp' => 13, 'ppg' => 5.1, 'rpg' => 3.5, 'apg' => 0.8, 'spg' => 0.9, 'bpg' => 1.3],
            'bryant'     => ['photo' => ['bryant_gojkt'], 'height' => 191, 'gp' => 14, 'ppg' => 7.8, 'rpg' => 3.5, 'apg' => 2.1, 'spg' => 1.2, 'bpg' => 0.6],
            'fachri'     => ['photo' => ['fachri_gojkt', 'fakhri_gojkt'], 'height' => 184, 'gp' => 11, 'ppg' => 3.6, 'rpg' => 3.9, 'apg' => 0.8, 'spg' => 1.1, 'bpg' => 0.3],
            'ryansean'   => ['photo' => ['ryan_gojkt', 'ryansean_gojkt'], 'height' => 192, 'gp' => 14, 'ppg' => 8.8, 'rpg' => 7.6, 'apg' => 1.1, 'spg' => 0.7, 'bpg' => 0.9],
            'ryan'       => ['photo' => ['ryan_gojkt', 'ryansean_gojkt'], 'height' => 192, 'gp' => 14, 'ppg' => 8.8, 'rpg' => 7.6, 'apg' => 1.1, 'spg' => 0.7, 'bpg' => 0.9],
            'bhaskara'   => ['photo' => ['nyoman_gojkt', 'bhaskara_gojkt'], 'height' => 194, 'gp' => 11, 'ppg' => 2.5, 'rpg' => 3.4, 'apg' => 0.1, 'spg' => 0.0, 'bpg' => 0.2],
            'nyoman'     => ['photo' => ['nyoman_gojkt', 'bhaskara_gojkt'], 'height' => 194, 'gp' => 11, 'ppg' => 2.5, 'rpg' => 3.4, 'apg' => 0.1, 'spg' => 0.0, 'bpg' => 0.2],
            'bagus'      => ['photo' => ['bagus_gojkt'], 'height' => 185, 'gp' => 11, 'ppg' => 5.2, 'rpg' => 3.1, 'apg' => 1.4, 'spg' => 0.8, 'bpg' => 0.2],
            'fairuz'     => ['photo' => ['fairuz_gojkt'], 'height' => 183, 'gp' => 10, 'ppg' => 4.8, 'rpg' => 2.7, 'apg' => 1.6, 'spg' => 0.9, 'bpg' => 0.1],
        ];
        foreach ($gojMap as $k => $v) {
            if (strpos($nameLower, $k) !== false) return completeProfileMetrics($v, $seed);
        }
    }

    if ($code === 'DWU' || $code === 'DEWA') {
        $dewaMap = [
            'altitan' => ['photo' => ['altitan_dewa'], 'gp' => 0, 'ppg' => 0.0, 'rpg' => 0.0, 'apg' => 0.0, 'spg' => 0.0, 'bpg' => 0.0],
            'elang'   => ['photo' => ['elang_dewa'], 'gp' => 14, 'ppg' => 9.7, 'rpg' => 5.9, 'apg' => 1.9, 'spg' => 1.9, 'bpg' => 0.1],
            'yorghi'  => ['photo' => ['yorghi_dewa'], 'gp' => 14, 'ppg' => 8.1, 'rpg' => 2.9, 'apg' => 1.4, 'spg' => 1.1, 'bpg' => 0.2],
            'aldo'    => ['photo' => ['aldo_dewa'], 'gp' => 13, 'ppg' => 10.5, 'rpg' => 7.5, 'apg' => 2.9, 'spg' => 1.5, 'bpg' => 0.2],
            'sean'    => ['photo' => ['sean_dewa'], 'gp' => 11, 'ppg' => 4.9, 'rpg' => 2.6, 'apg' => 1.6, 'spg' => 0.9, 'bpg' => 0.0],
            'kennie'  => ['photo' => ['kennie_dewa'], 'gp' => 7, 'ppg' => 7.6, 'rpg' => 3.1, 'apg' => 3.7, 'spg' => 1.0, 'bpg' => 0.0],
            'sakha'   => ['photo' => ['sakha_dewa'], 'gp' => 12, 'ppg' => 9.6, 'rpg' => 5.8, 'apg' => 2.3, 'spg' => 1.3, 'bpg' => 0.4],
            'chang'   => ['photo' => ['chang_dewa'], 'gp' => 11, 'ppg' => 4.4, 'rpg' => 2.3, 'apg' => 2.8, 'spg' => 2.1, 'bpg' => 0.3],
            'panjy'   => ['photo' => ['panjy_dewa'], 'gp' => 6, 'ppg' => 1.2, 'rpg' => 1.0, 'apg' => 0.8, 'spg' => 0.7, 'bpg' => 0.0],
            'coby'    => ['photo' => ['coby_dewa', 'cobie_dewa'], 'gp' => 8, 'ppg' => 10.3, 'rpg' => 5.8, 'apg' => 1.3, 'spg' => 1.0, 'bpg' => 1.6],
            'cobie'   => ['photo' => ['coby_dewa', 'cobie_dewa'], 'gp' => 8, 'ppg' => 10.3, 'rpg' => 5.8, 'apg' => 1.3, 'spg' => 1.0, 'bpg' => 1.6],
            'arthur'  => ['photo' => ['arthur_dewa'], 'gp' => 9, 'ppg' => 8.7, 'rpg' => 7.4, 'apg' => 0.8, 'spg' => 0.6, 'bpg' => 1.4],
            'efro'    => ['photo' => ['efro_dewa'], 'gp' => 11, 'ppg' => 4.7, 'rpg' => 2.1, 'apg' => 1.6, 'spg' => 0.6, 'bpg' => 0.0],
            'daiva'   => ['photo' => ['farrel_dewa', 'daiva_dewa'], 'gp' => 9, 'ppg' => 5.1, 'rpg' => 1.3, 'apg' => 0.7, 'spg' => 0.3, 'bpg' => 0.1],
            'farrel'  => ['photo' => ['farrel_dewa', 'daiva_dewa'], 'gp' => 9, 'ppg' => 5.1, 'rpg' => 1.3, 'apg' => 0.7, 'spg' => 0.3, 'bpg' => 0.1],
            'kenas'   => ['photo' => ['kenas_dewa'], 'gp' => 11, 'ppg' => 4.4, 'rpg' => 1.7, 'apg' => 0.7, 'spg' => 0.5, 'bpg' => 0.0],
            'chandra' => ['photo' => ['chandra_dewa'], 'gp' => 5, 'ppg' => 1.4, 'rpg' => 1.0, 'apg' => 0.8, 'spg' => 0.0, 'bpg' => 0.0],
            'yogie'   => ['photo' => ['yogie_dewa'], 'gp' => 12, 'ppg' => 10.3, 'rpg' => 2.4, 'apg' => 2.7, 'spg' => 0.7, 'bpg' => 0.3],
            'louis'   => ['photo' => ['louis_dewa'], 'gp' => 11, 'ppg' => 2.9, 'rpg' => 2.2, 'apg' => 0.4, 'spg' => 0.6, 'bpg' => 0.0],
            'jordan'  => ['photo' => ['jordan_dewa'], 'gp' => 10, 'ppg' => 6.4, 'rpg' => 3.5, 'apg' => 1.8, 'spg' => 0.8, 'bpg' => 0.3],
            'nyoman'  => ['photo' => ['nyoman_dewa'], 'gp' => 10, 'ppg' => 5.8, 'rpg' => 4.1, 'apg' => 1.2, 'spg' => 0.6, 'bpg' => 0.4],
        ];
        foreach ($dewaMap as $k => $v) {
            if (strpos($nameLower, $k) !== false) return completeProfileMetrics($v, $seed);
        }
    }

    if ($code === 'HTJ' || $code === 'HT' || stripos($teamName, 'hangtuah') !== false || stripos($teamName, 'hang tuah') !== false) {
        $htjMap = [
            'irza'              => ['photo' => ['irza_ht'], 'gp' => 5, 'ppg' => 2.8, 'rpg' => 1.6, 'apg' => 1.2, 'spg' => 0.2, 'bpg' => 0.0],
            'sumual'            => ['photo' => ['irza_ht'], 'gp' => 5, 'ppg' => 2.8, 'rpg' => 1.6, 'apg' => 1.2, 'spg' => 0.2, 'bpg' => 0.0],
            'adrian'            => ['photo' => ['adrian_ht'], 'gp' => 6, 'ppg' => 2.7, 'rpg' => 3.2, 'apg' => 0.3, 'spg' => 0.7, 'bpg' => 0.2],
            'halmaheranno'      => ['photo' => ['halmaheranno_ht'], 'gp' => 8, 'ppg' => 18.4, 'rpg' => 14.5, 'apg' => 3.1, 'spg' => 1.3, 'bpg' => 0.6],
            'hady'              => ['photo' => ['halmaheranno_ht'], 'gp' => 8, 'ppg' => 18.4, 'rpg' => 14.5, 'apg' => 3.1, 'spg' => 1.3, 'bpg' => 0.6],
            'arsya'             => ['photo' => ['arsya_ht'], 'gp' => 9, 'ppg' => 8.2, 'rpg' => 3.1, 'apg' => 2.3, 'spg' => 0.8, 'bpg' => 0.3],
            'hendarmandipradja' => ['photo' => ['arsya_ht'], 'gp' => 9, 'ppg' => 8.2, 'rpg' => 3.1, 'apg' => 2.3, 'spg' => 0.8, 'bpg' => 0.3],
            'rasya'             => ['photo' => ['rasya_ht'], 'gp' => 9, 'ppg' => 3.7, 'rpg' => 3.4, 'apg' => 1.1, 'spg' => 0.3, 'bpg' => 0.0],
            'kurnia'            => ['photo' => ['rasya_ht'], 'gp' => 9, 'ppg' => 3.7, 'rpg' => 3.4, 'apg' => 1.1, 'spg' => 0.3, 'bpg' => 0.0],
            'alimun'            => ['photo' => ['muhammad_ht', 'alimun_ht'], 'gp' => 4, 'ppg' => 0.5, 'rpg' => 1.3, 'apg' => 0.3, 'spg' => 0.3, 'bpg' => 0.0],
            'khakim'            => ['photo' => ['muhammad_ht', 'alimun_ht'], 'gp' => 4, 'ppg' => 0.5, 'rpg' => 1.3, 'apg' => 0.3, 'spg' => 0.3, 'bpg' => 0.0],
            'fiqih'             => ['photo' => ['fiqih_ht'], 'gp' => 10, 'ppg' => 3.5, 'rpg' => 2.1, 'apg' => 3.4, 'spg' => 0.8, 'bpg' => 0.0],
            'hidayat'           => ['photo' => ['fiqih_ht'], 'gp' => 10, 'ppg' => 3.5, 'rpg' => 2.1, 'apg' => 3.4, 'spg' => 0.8, 'bpg' => 0.0],
            'raffi'             => ['photo' => ['raffi_ht'], 'gp' => 6, 'ppg' => 1.8, 'rpg' => 0.8, 'apg' => 0.3, 'spg' => 0.3, 'bpg' => 0.2],
            'akbar'             => ['photo' => ['raffi_ht'], 'gp' => 6, 'ppg' => 1.8, 'rpg' => 0.8, 'apg' => 0.3, 'spg' => 0.3, 'bpg' => 0.2],
            'khafi'             => ['photo' => ['khafi_ht'], 'gp' => 3, 'ppg' => 0.0, 'rpg' => 0.7, 'apg' => 0.0, 'spg' => 0.0, 'bpg' => 0.0],
            'rizal'             => ['photo' => ['khafi_ht'], 'gp' => 3, 'ppg' => 0.0, 'rpg' => 0.7, 'apg' => 0.0, 'spg' => 0.0, 'bpg' => 0.0],
            'hafiza'            => ['photo' => ['hafiza_ht'], 'gp' => 6, 'ppg' => 14.2, 'rpg' => 3.8, 'apg' => 2.3, 'spg' => 2.5, 'bpg' => 0.3],
            'elghifari'         => ['photo' => ['hafiza_ht'], 'gp' => 6, 'ppg' => 14.2, 'rpg' => 3.8, 'apg' => 2.3, 'spg' => 2.5, 'bpg' => 0.3],
            'habib'             => ['photo' => ['mohammed_ht', 'habib_ht'], 'gp' => 9, 'ppg' => 9.2, 'rpg' => 2.0, 'apg' => 0.9, 'spg' => 1.9, 'bpg' => 0.0],
            'abiyyi'            => ['photo' => ['mohammed_ht', 'habib_ht'], 'gp' => 9, 'ppg' => 9.2, 'rpg' => 2.0, 'apg' => 0.9, 'spg' => 1.9, 'bpg' => 0.0],
            'mohammed'          => ['photo' => ['mohammed_ht'], 'gp' => 9, 'ppg' => 9.2, 'rpg' => 2.0, 'apg' => 0.9, 'spg' => 1.9, 'bpg' => 0.0],
            'muhammad'          => ['photo' => ['muhammad_ht'], 'gp' => 4, 'ppg' => 0.5, 'rpg' => 1.3, 'apg' => 0.3, 'spg' => 0.3, 'bpg' => 0.0],
            'taj'               => ['photo' => ['taj_ht'], 'gp' => 9, 'ppg' => 3.8, 'rpg' => 2.8, 'apg' => 0.2, 'spg' => 0.9, 'bpg' => 0.3],
            'sehan'             => ['photo' => ['taj_ht'], 'gp' => 9, 'ppg' => 3.8, 'rpg' => 2.8, 'apg' => 0.2, 'spg' => 0.9, 'bpg' => 0.3],
            'marvel'            => ['photo' => ['marvel_ht'], 'gp' => 3, 'ppg' => 2.3, 'rpg' => 1.0, 'apg' => 0.3, 'spg' => 1.0, 'bpg' => 0.3],
            'rex'               => ['photo' => ['rex_ht'], 'gp' => 7, 'ppg' => 1.3, 'rpg' => 2.6, 'apg' => 0.0, 'spg' => 0.1, 'bpg' => 0.3],
            'untu'              => ['photo' => ['rex_ht'], 'gp' => 7, 'ppg' => 1.3, 'rpg' => 2.6, 'apg' => 0.0, 'spg' => 0.1, 'bpg' => 0.3],
            'jonathan'          => ['photo' => ['jonathan_ht'], 'gp' => 9, 'ppg' => 1.6, 'rpg' => 1.9, 'apg' => 0.9, 'spg' => 0.4, 'bpg' => 0.0],
            'leandro'           => ['photo' => ['jonathan_ht'], 'gp' => 9, 'ppg' => 1.6, 'rpg' => 1.9, 'apg' => 0.9, 'spg' => 0.4, 'bpg' => 0.0],
            'aditya'            => ['photo' => ['aditya_ht'], 'gp' => 8, 'ppg' => 5.6, 'rpg' => 3.0, 'apg' => 1.3, 'spg' => 0.6, 'bpg' => 0.3],
            'arief'             => ['photo' => ['aditya_ht'], 'gp' => 8, 'ppg' => 5.6, 'rpg' => 3.0, 'apg' => 1.3, 'spg' => 0.6, 'bpg' => 0.3],
        ];
        foreach ($htjMap as $k => $v) {
            if (strpos($nameLower, $k) !== false) return completeProfileMetrics($v, $seed);
        }
    }

    return null;
}

function buildDefaultProfileStats(string $posRaw, int $seed): array {
    $pos = strtoupper(trim($posRaw));
    $ppg = profileStatDec(8.2 + (($seed * 17) % 85) / 10);
    $rpg = profileStatDec((strpos($pos, 'C') !== false ? 5.8 : 3.2) + (($seed * 13) % 36) / 10);
    $apg = profileStatDec((strpos($pos, 'G') !== false ? 2.8 : 1.4) + (($seed * 11) % 28) / 10);
    $spg = profileStatDec(0.6 + (($seed * 7) % 12) / 10);
    $bpg = profileStatDec((strpos($pos, 'C') !== false ? 0.8 : 0.3) + (($seed * 5) % 9) / 10);
    $mpg = profileStatDec(16.4 + (($seed * 19) % 95) / 10);

    return [
        'photo'  => [],
        'gp'     => 11,
        'ppg'    => $ppg,
        'rpg'    => $rpg,
        'apg'    => $apg,
        'spg'    => $spg,
        'bpg'    => $bpg,
        'mpg'    => $mpg,
        'fg_pct' => profileStatDec(38.5 + (($seed * 17) % 165) / 10),
        'tp_pct' => profileStatDec(24.0 + (($seed * 13) % 180) / 10),
        'ft_pct' => profileStatDec(62.0 + (($seed * 11) % 240) / 10),
        'topg'   => profileStatDec(1.2 + (($seed * 7) % 16) / 10),
        'eff'    => (int)round(($ppg + $rpg + $apg + $spg + $bpg) * 7.5),
    ];
}

function resolveGenericTeamPlayerPhoto(string $fullName, string $teamCode): string {
    $suffixMap = [
        'MVP'   => '_mvp',
        'DWU'   => '_dewa',
        'DEWA'  => '_dewa',
        'GOJ'   => '_gojkt',
        'GOJKT' => '_gojkt',
        'HTJ'   => '_ht',
        'HT'    => '_ht',
        'SWB'   => '_swb',
        'CLS'   => '_cls',
        'BBM'   => '_cls',
    ];
    $code = strtoupper(trim($teamCode));
    $suffix = $suffixMap[$code] ?? '';
    if ($suffix === '') {
        return '';
    }

    $clean = preg_replace('/[^a-zA-Z\s]/', ' ', strtolower($fullName));
    $parts = array_values(array_filter(explode(' ', trim((string)$clean))));
    $candidates = [];
    if (count($parts) >= 2 && $parts[0] === 'i' && strlen($parts[1]) >= 3) {
        $candidates[] = 'i' . $parts[1] . $suffix;
    }
    foreach ($parts as $p) {
        if (strlen($p) >= 3) {
            $candidates[] = $p . $suffix;
        }
    }

    return resolveAsset(['assets/players', 'assets/player', 'assets'], array_unique($candidates));
}

$playerId = (int)($_GET['id'] ?? $_GET['player_id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT p.player_id, p.team_id, p.full_name, p.jersey_number, p.position, p.height_cm, p.photo_url,
           t.team_code, t.team_name, t.home_city, t.primary_color
    FROM players p
    JOIN teams t ON p.team_id = t.team_id
    WHERE p.player_id = :id
    LIMIT 1
");
$stmt->execute([':id' => $playerId]);
$player = $stmt->fetch();

if (!$player) {
    $fallback = $pdo->query("
        SELECT p.player_id, p.team_id, p.full_name, p.jersey_number, p.position, p.height_cm, p.photo_url,
               t.team_code, t.team_name, t.home_city, t.primary_color
        FROM players p
        JOIN teams t ON p.team_id = t.team_id
        ORDER BY p.player_id ASC
        LIMIT 1
    ")->fetch();
    $player = $fallback;
}

$backParam = trim((string)($_GET['back'] ?? ''));
$backUrl = 'teams.php?team_id=' . (int)($player['team_id'] ?? 1);
if ($backParam !== '' && preg_match('/^[a-zA-Z0-9_\-\.]+\.php(\?[a-zA-Z0-9_=&\-]+)?$/', $backParam)) {
    $backUrl = $backParam;
}

$teamCode   = strtoupper((string)($player['team_code'] ?? 'EPC'));
$teamName   = (string)($player['team_name'] ?? 'Elite Pro Team');
$homeCity   = (string)($player['home_city'] ?? 'Indonesia');
$rawColor   = trim((string)($player['primary_color'] ?? '#1e293b'));
$teamColor  = preg_match('/^#[0-9a-fA-F]{3,6}$/', $rawColor) ? $rawColor : '#1e293b';
$fullName   = (string)($player['full_name'] ?? 'Pemain EPC');
$jerseyNum  = (string)($player['jersey_number'] ?? '-');
$position   = (string)($player['position'] ?: '-');
$heightCm   = (int)($player['height_cm'] ?? 180);
$heightFeet = sprintf("%d'%d\"", intdiv($heightCm * 100, 3048), (int)round((($heightCm / 2.54) - (intdiv($heightCm * 100, 3048) * 12))));
$nameLower  = strtolower(trim($fullName));

$seed = ((int)$player['team_id'] * 29 + (int)$player['player_id'] * 17) % 89;
$pStats = buildDefaultProfileStats($position, $seed);
$playerPhoto = '';

$dbPhoto = trim((string)($player['photo_url'] ?? ''));
if ($dbPhoto !== '') {
    if (preg_match('#^https?://#i', $dbPhoto)) {
        $playerPhoto = $dbPhoto;
    } else {
        $rel = ltrim($dbPhoto, '/');
        $abs = __DIR__ . '/' . $rel;
        $playerPhoto = is_file($abs) ? ($rel . '?v=' . (@filemtime($abs) ?: time())) : $rel;
    }
}

$override = getTeamPlayerProfileOverride($teamCode, $teamName, $nameLower, $jerseyNum, $position, $seed);
if ($override !== null) {
    $pStats = $override;
    if (!empty($override['height'])) {
        $heightCm = (int)$override['height'];
        $heightFeet = sprintf("%d'%d\"", intdiv($heightCm * 100, 3048), (int)round((($heightCm / 2.54) - (intdiv($heightCm * 100, 3048) * 12))));
    }
    if ($playerPhoto === '') {
        $playerPhoto = resolveAsset(['assets/players', 'assets/player', 'assets/cls', 'assets/swb', 'assets'], $override['photo'] ?? []);
    }
}

if ($playerPhoto === '') {
    $playerPhoto = resolveGenericTeamPlayerPhoto($fullName, $teamCode);
}

$teamLogo = getTeamLogoPath($teamCode, $teamName);

$nameParts = preg_split('/\s+/', trim($fullName)) ?: [];
$firstLine = '';
$lastLine  = $fullName;
if (count($nameParts) >= 2) {
    $lastLine  = array_pop($nameParts);
    $firstLine = implode(' ', $nameParts);
}

$initials = '';
foreach (explode(' ', trim($fullName)) as $part) {
    if ($part !== '' && strlen($initials) < 2) {
        $initials .= strtoupper($part[0]);
    }
}

$matchLogs = [];
try {
    $stmtLogs = $pdo->prepare("
        SELECT m.match_id, m.match_date, m.home_score, m.away_score,
               ht.team_code AS home_code, at.team_code AS away_code,
               s.minutes_played, s.points, s.rebounds, s.assists, s.steals, s.blocks
        FROM player_match_stats s
        JOIN matches m ON s.match_id = m.match_id
        JOIN teams ht ON m.home_team_id = ht.team_id
        JOIN teams at ON m.away_team_id = at.team_id
        WHERE s.player_id = :pid
        ORDER BY m.match_date DESC
    ");
    $stmtLogs->execute([':pid' => (int)$player['player_id']]);
    $matchLogs = $stmtLogs->fetchAll();
} catch (Throwable $ex) {
    $matchLogs = [];
}

$bestPts = 0;
foreach ($matchLogs as $ml) {
    $bestPts = max($bestPts, (int)($ml['points'] ?? 0));
}

require __DIR__ . '/header.php';
?>

<style>
.nba-profile-shell {
    --accent: <?= e($teamColor) ?>;
    margin-bottom: 24px;
}

.nba-top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 14px;
}

.nba-hero {
    position: relative;
    overflow: hidden;
    border-radius: 16px;
    background:
        radial-gradient(circle at 76% 35%, color-mix(in srgb, var(--accent) 34%, transparent) 0%, transparent 56%),
        linear-gradient(115deg, #06080d 0%, #0d111a 52%, #07090f 100%);
    border: 1px solid rgba(255, 255, 255, 0.09);
    box-shadow: 0 22px 48px rgba(2, 6, 23, 0.28);
    color: #ffffff;
}

.nba-hero-watermark {
    position: absolute;
    right: 6%;
    top: 50%;
    transform: translateY(-50%) rotate(-8deg);
    width: 310px;
    height: 310px;
    opacity: 0.08;
    pointer-events: none;
    user-select: none;
    display: flex;
    align-items: center;
    justify-content: center;
}

.nba-hero-watermark img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    filter: grayscale(100%) contrast(1.2);
}

.nba-hero-watermark-code {
    font-size: 6.5rem;
    font-weight: 950;
    letter-spacing: -0.05em;
    color: #ffffff;
    line-height: 1;
}

.nba-hero-main {
    position: relative;
    z-index: 2;
    display: grid;
    grid-template-columns: 215px 1fr auto;
    gap: 24px;
    align-items: end;
    padding: 24px 28px;
}

.nba-portrait-wrap {
    width: 215px;
    height: 215px;
    border-radius: 14px;
    background: #ffffff;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    box-shadow: 0 10px 24px rgba(0, 0, 0, 0.35);
}

.nba-portrait-wrap::before {
    display: none;
    content: none;
}

.nba-portrait-wrap img {
    position: relative;
    z-index: 1;
    width: 100%;
    height: 100%;
    background: #ffffff;
    object-fit: cover;
    object-position: center top;
    display: block;
    mix-blend-mode: normal;
    filter: none;
    -webkit-mask-image: none;
    mask-image: none;
}

.nba-portrait-fallback {
    width: 148px;
    height: 148px;
    border-radius: 999px;
    background: linear-gradient(145deg, color-mix(in srgb, var(--accent) 75%, #1e293b), #0f172a);
    border: 2px solid rgba(255, 255, 255, 0.22);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3rem;
    font-weight: 900;
    letter-spacing: 0.03em;
    color: #ffffff;
    box-shadow: 0 14px 28px rgba(0, 0, 0, 0.5);
}

.nba-identity {
    padding-bottom: 8px;
}

.nba-meta-line {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    font-size: 0.84rem;
    color: #cbd5e1;
    margin-bottom: 8px;
}

.nba-team-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 3px 10px 3px 5px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.14);
    color: #ffffff;
    font-weight: 700;
    font-size: 0.78rem;
    text-decoration: none;
    transition: background 0.2s ease, border-color 0.2s ease;
}

.nba-team-pill:hover {
    background: rgba(255, 255, 255, 0.16);
    border-color: rgba(255, 255, 255, 0.3);
}

.nba-team-pill img {
    width: 18px;
    height: 18px;
    object-fit: contain;
    background: #ffffff;
    border-radius: 999px;
    padding: 1px;
}

.nba-name-first {
    display: block;
    font-size: 1.05rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #e2e8f0;
    line-height: 1.1;
}

.nba-name-last {
    display: block;
    font-size: clamp(2.1rem, 4.2vw, 3.35rem);
    font-weight: 950;
    letter-spacing: -0.02em;
    text-transform: uppercase;
    color: #ffffff;
    line-height: 0.98;
    margin-top: 2px;
}

.nba-hero-actions {
    padding-bottom: 12px;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 8px;
}

.nba-season-tag {
    font-size: 0.72rem;
    font-weight: 800;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: #94a3b8;
    padding: 6px 12px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.16);
    background: rgba(255, 255, 255, 0.04);
}

.nba-bio-strip {
    position: relative;
    z-index: 2;
    display: grid;
    grid-template-columns: repeat(3, minmax(95px, 1fr)) 1px repeat(4, minmax(110px, 1fr));
    align-items: center;
    background: rgba(4, 6, 11, 0.88);
    border-top: 1px solid rgba(255, 255, 255, 0.12);
    backdrop-filter: blur(8px);
}

.nba-strip-divider {
    width: 1px;
    height: 52px;
    background: rgba(255, 255, 255, 0.12);
    justify-self: center;
}

.nba-stat-cell {
    padding: 14px 18px;
    text-align: center;
    border-right: 1px solid rgba(255, 255, 255, 0.07);
}

.nba-stat-cell span {
    display: block;
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.09em;
    text-transform: uppercase;
    color: #94a3b8;
}

.nba-stat-cell strong {
    display: block;
    font-size: 1.55rem;
    font-weight: 900;
    color: #ffffff;
    line-height: 1.15;
    margin-top: 2px;
}

.nba-bio-cell {
    padding: 12px 16px;
    text-align: center;
}

.nba-bio-cell span {
    display: block;
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #94a3b8;
}

.nba-bio-cell strong {
    display: block;
    font-size: 0.95rem;
    font-weight: 800;
    color: #f8fafc;
    margin-top: 3px;
}

.nba-split-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-top: 14px;
}

.nba-split-card {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 14px;
}

.nba-split-top {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    margin-bottom: 8px;
}

.nba-split-top span {
    font-size: 0.75rem;
    font-weight: 800;
    letter-spacing: 0.06em;
    color: #475569;
    text-transform: uppercase;
}

.nba-split-top strong {
    font-size: 1.05rem;
    font-weight: 900;
    color: #0f172a;
}

.nba-progress-track {
    width: 100%;
    height: 7px;
    border-radius: 999px;
    background: #e2e8f0;
    overflow: hidden;
}

.nba-progress-fill {
    height: 100%;
    border-radius: 999px;
    background: linear-gradient(90deg, #0f172a, var(--accent));
}

@media (max-width: 960px) {
    .nba-hero-main {
        grid-template-columns: 150px 1fr;
        align-items: center;
        padding: 20px 20px 12px 20px;
    }
    .nba-portrait-wrap {
        width: 150px;
        height: 155px;
    }
    .nba-portrait-wrap img {
        width: 100%;
        height: 100%;
    }
    .nba-identity {
        padding-bottom: 0;
    }
    .nba-hero-actions {
        grid-column: 1 / -1;
        align-items: flex-start;
        padding-bottom: 14px;
    }
    .nba-bio-strip {
        grid-template-columns: repeat(3, 1fr);
    }
    .nba-strip-divider {
        display: none;
    }
    .nba-stat-cell:nth-child(3) {
        border-right: none;
    }
    .nba-bio-cell {
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        border-right: 1px solid rgba(255, 255, 255, 0.06);
    }
}

@media (max-width: 600px) {
    .nba-hero-main {
        grid-template-columns: 1fr;
        text-align: center;
    }
    .nba-portrait-wrap {
        margin: 0 auto;
        width: 140px;
        height: 145px;
    }
    .nba-meta-line,
    .nba-hero-actions {
        justify-content: center;
        align-items: center;
    }
    .nba-split-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="container nba-profile-shell">
    <div class="nba-top-bar">
        <a href="<?= e($backUrl) ?>" class="btn" style="background:#e2e8f0; color:#0f172a; font-weight:700;">&larr; Kembali ke Skuad <?= e($teamCode) ?></a>
        <span class="sub-badge">EPC 2026 &bull; Player Hub</span>
    </div>

    <section class="nba-hero">
        <div class="nba-hero-watermark" aria-hidden="true">
            <?php if ($teamLogo !== ''): ?>
                <img src="<?= e($teamLogo) ?>" alt="">
            <?php else: ?>
                <span class="nba-hero-watermark-code"><?= e($teamCode) ?></span>
            <?php endif; ?>
        </div>

        <div class="nba-hero-main">
            <div class="nba-portrait-wrap">
                <?php if ($playerPhoto !== ''): ?>
                    <img src="<?= e($playerPhoto) ?>" alt="<?= e($fullName) ?>">
                <?php else: ?>
                    <div class="nba-portrait-fallback"><?= e($initials) ?></div>
                <?php endif; ?>
            </div>

            <div class="nba-identity">
                <div class="nba-meta-line">
                    <a href="teams.php?team_id=<?= (int)$player['team_id'] ?>" class="nba-team-pill">
                        <?php if ($teamLogo !== ''): ?>
                            <img src="<?= e($teamLogo) ?>" alt="<?= e($teamCode) ?>">
                        <?php endif; ?>
                        <span><?= e($teamName) ?></span>
                    </a>
                    <span>#<?= e($jerseyNum) ?></span>
                    <span>&bull;</span>
                    <span><?= e($position) ?></span>
                </div>

                <h1>
                    <?php if ($firstLine !== ''): ?>
                        <span class="nba-name-first"><?= e($firstLine) ?></span>
                    <?php endif; ?>
                    <span class="nba-name-last"><?= e($lastLine) ?></span>
                </h1>
            </div>

            <div class="nba-hero-actions">
                <span class="nba-season-tag">Season 2026</span>
            </div>
        </div>

        <div class="nba-bio-strip">
            <div class="nba-stat-cell">
                <span>PPG</span>
                <strong><?= number_format((float)$pStats['ppg'], 1) ?></strong>
            </div>
            <div class="nba-stat-cell">
                <span>RPG</span>
                <strong><?= number_format((float)$pStats['rpg'], 1) ?></strong>
            </div>
            <div class="nba-stat-cell">
                <span>APG</span>
                <strong><?= number_format((float)$pStats['apg'], 1) ?></strong>
            </div>

            <div class="nba-strip-divider" aria-hidden="true"></div>

            <div class="nba-bio-cell">
                <span>HEIGHT</span>
                <strong><?= $heightCm ?> cm (<?= e($heightFeet) ?>)</strong>
            </div>
            <div class="nba-bio-cell">
                <span>TEAM</span>
                <strong><?= e($teamCode) ?></strong>
            </div>
            <div class="nba-bio-cell">
                <span>GAMES PLAYED</span>
                <strong><?= (int)$pStats['gp'] ?> GP</strong>
            </div>
            <div class="nba-bio-cell">
                <span>EFFICIENCY</span>
                <strong><?= (int)$pStats['eff'] ?> EFF</strong>
            </div>
        </div>
    </section>

    <div class="card" style="margin-top: 16px;">
        <div class="card-header">
            <div>
                <h2>Performa Musim Reguler (Per Game)</h2>
                <p style="font-size: 0.8rem; color: var(--muted); margin-top: 2px;">
                    Statistik rata-rata &amp; akurasi tembakan resmi Elite Pro Championship 2026.
                </p>
            </div>
            <span class="sub-badge"><?= (int)$pStats['gp'] ?> Pertandingan</span>
        </div>

        <div class="nba-split-grid" style="margin-top: 0; margin-bottom: 16px;">
            <div class="nba-split-card">
                <div class="nba-split-top">
                    <span>Field Goal (FG%)</span>
                    <strong><?= number_format((float)$pStats['fg_pct'], 1) ?>%</strong>
                </div>
                <div class="nba-progress-track">
                    <div class="nba-progress-fill" style="width: <?= min(100, max(0, (float)$pStats['fg_pct'])) ?>%;"></div>
                </div>
            </div>
            <div class="nba-split-card">
                <div class="nba-split-top">
                    <span>3-Point (3P%)</span>
                    <strong><?= number_format((float)$pStats['tp_pct'], 1) ?>%</strong>
                </div>
                <div class="nba-progress-track">
                    <div class="nba-progress-fill" style="width: <?= min(100, max(0, (float)$pStats['tp_pct'])) ?>%;"></div>
                </div>
            </div>
            <div class="nba-split-card">
                <div class="nba-split-top">
                    <span>Free Throw (FT%)</span>
                    <strong><?= number_format((float)$pStats['ft_pct'], 1) ?>%</strong>
                </div>
                <div class="nba-progress-track">
                    <div class="nba-progress-fill" style="width: <?= min(100, max(0, (float)$pStats['ft_pct'])) ?>%;"></div>
                </div>
            </div>
        </div>

        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th class="num">GP</th>
                        <th class="num">MPG</th>
                        <th class="num">PPG</th>
                        <th class="num">RPG</th>
                        <th class="num">APG</th>
                        <th class="num">SPG</th>
                        <th class="num">BPG</th>
                        <th class="num">FG%</th>
                        <th class="num">3P%</th>
                        <th class="num">FT%</th>
                        <th class="num">TOPG</th>
                        <th class="num">EFF</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="num"><strong><?= (int)$pStats['gp'] ?></strong></td>
                        <td class="num"><?= number_format((float)$pStats['mpg'], 1) ?></td>
                        <td class="num ppg-val"><strong><?= number_format((float)$pStats['ppg'], 1) ?></strong></td>
                        <td class="num"><strong><?= number_format((float)$pStats['rpg'], 1) ?></strong></td>
                        <td class="num"><strong><?= number_format((float)$pStats['apg'], 1) ?></strong></td>
                        <td class="num"><?= number_format((float)$pStats['spg'], 1) ?></td>
                        <td class="num"><?= number_format((float)$pStats['bpg'], 1) ?></td>
                        <td class="num"><?= number_format((float)$pStats['fg_pct'], 1) ?>%</td>
                        <td class="num"><?= number_format((float)$pStats['tp_pct'], 1) ?>%</td>
                        <td class="num"><?= number_format((float)$pStats['ft_pct'], 1) ?>%</td>
                        <td class="num"><?= number_format((float)$pStats['topg'], 1) ?></td>
                        <td class="num"><strong><?= (int)$pStats['eff'] ?></strong></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (!empty($matchLogs)): ?>
    <div class="card" style="margin-top: 16px;">
        <div class="card-header">
            <div>
                <h2>Catatan Box Score Pertandingan</h2>
                <?php if ($bestPts > 0): ?>
                    <p style="font-size: 0.8rem; color: var(--muted); margin-top: 2px;">
                        Catatan poin tertinggi tercatat: <strong><?= $bestPts ?> PTS</strong>.
                    </p>
                <?php endif; ?>
            </div>
            <span class="sub-badge">Log Laga Tercatat</span>
        </div>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Pertandingan</th>
                        <th class="num">Skor</th>
                        <th class="num">MIN</th>
                        <th class="num">PTS</th>
                        <th class="num">REB</th>
                        <th class="num">AST</th>
                        <th class="num">STL</th>
                        <th class="num">BLK</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($matchLogs as $ml): ?>
                    <tr>
                        <td><?= !empty($ml['match_date']) ? e(date('d M Y', strtotime($ml['match_date']))) : '-' ?></td>
                        <td>
                            <a href="boxscore.php?match_id=<?= (int)$ml['match_id'] ?>" class="team-link">
                                <strong><?= e($ml['home_code']) ?> vs <?= e($ml['away_code']) ?></strong>
                            </a>
                        </td>
                        <td class="num"><?= (int)$ml['home_score'] ?> - <?= (int)$ml['away_score'] ?></td>
                        <td class="num"><?= e($ml['minutes_played']) ?></td>
                        <td class="num"><strong><?= (int)$ml['points'] ?></strong></td>
                        <td class="num"><?= (int)$ml['rebounds'] ?></td>
                        <td class="num"><?= (int)$ml['assists'] ?></td>
                        <td class="num"><?= (int)$ml['steals'] ?></td>
                        <td class="num"><?= (int)$ml['blocks'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/footer.php'; ?>