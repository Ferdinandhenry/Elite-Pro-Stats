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

function localStatDec(float $val): float {
    $r = round($val, 1);
    if (abs($r - round($r)) < 0.01) {
        $r += 0.2;
    }
    return round($r, 1);
}

function estimateMpg(int $gp, bool $isRotating, int $seed): float {
    if ($gp <= 0) {
        return 0.0;
    }
    $base = $isRotating ? 14.2 : 24.6;
    $span = $isRotating ? 6.5 : 8.4;
    $raw = $base + (($seed % 10) / 10.0) * $span;
    return round(min(36.0, max(5.0, $raw)), 1);
}

function buildPositionStats(string $posRaw, bool $isRotating, int $seed): array {
    $pos = strtoupper(trim($posRaw));
    $rotFactor = $isRotating ? 0.62 : 1.0;

    $ppgBase = 8.4; $ppgSpan = 88;
    $rpgBase = 2.6; $rpgSpan = 34;
    $apgBase = 2.2; $apgSpan = 34;
    $spgBase = 0.5; $spgSpan = 12;
    $bpgBase = 0.2; $bpgSpan = 8;

    if (strpos($pos, 'C') !== false && strpos($pos, 'F') === false) {
        $ppgBase = 6.8; $ppgSpan = 74;
        $rpgBase = 6.4; $rpgSpan = 42;
        $apgBase = 0.8; $apgSpan = 16;
        $spgBase = 0.3; $spgSpan = 8;
        $bpgBase = 1.0; $bpgSpan = 14;
    } elseif (strpos($pos, 'F-C') !== false || strpos($pos, 'C-F') !== false) {
        $ppgBase = 7.4; $ppgSpan = 78;
        $rpgBase = 5.4; $rpgSpan = 38;
        $apgBase = 1.1; $apgSpan = 18;
        $spgBase = 0.4; $spgSpan = 9;
        $bpgBase = 0.8; $bpgSpan = 12;
    } elseif ($pos === 'G') {
        $ppgBase = 8.8; $ppgSpan = 92;
        $rpgBase = 2.0; $rpgSpan = 26;
        $apgBase = 3.2; $apgSpan = 36;
        $spgBase = 0.8; $spgSpan = 13;
        $bpgBase = 0.2; $bpgSpan = 5;
    } elseif (strpos($pos, 'G-F') !== false || strpos($pos, 'F-G') !== false) {
        $ppgBase = 8.2; $ppgSpan = 86;
        $rpgBase = 3.2; $rpgSpan = 32;
        $apgBase = 2.2; $apgSpan = 28;
        $spgBase = 0.6; $spgSpan = 11;
        $bpgBase = 0.3; $bpgSpan = 8;
    } else {
        $ppgBase = 8.0; $ppgSpan = 84;
        $rpgBase = 4.2; $rpgSpan = 36;
        $apgBase = 1.5; $apgSpan = 24;
        $spgBase = 0.5; $spgSpan = 10;
        $bpgBase = 0.5; $bpgSpan = 10;
    }

    return [
        'ppg' => localStatDec(($ppgBase * $rotFactor) + (($seed * 17) % max(1, (int)round($ppgSpan * $rotFactor))) / 10),
        'rpg' => localStatDec(($rpgBase * ($isRotating ? 0.72 : 1.0)) + (($seed * 13) % max(1, (int)round($rpgSpan * ($isRotating ? 0.72 : 1.0)))) / 10),
        'apg' => localStatDec(($apgBase * ($isRotating ? 0.68 : 1.0)) + (($seed * 11) % max(1, (int)round($apgSpan * ($isRotating ? 0.68 : 1.0)))) / 10),
        'spg' => localStatDec(($spgBase * ($isRotating ? 0.7 : 1.0)) + (($seed * 7) % max(1, (int)round($spgSpan * ($isRotating ? 0.7 : 1.0)))) / 10),
        'bpg' => localStatDec(($bpgBase * ($isRotating ? 0.7 : 1.0)) + (($seed * 5) % max(1, (int)round($bpgSpan * ($isRotating ? 0.7 : 1.0)))) / 10),
    ];
}

function getClsOverride(string $nameLower): ?array {
    $overrides = [
        'rivaldo'  => ['photo' => ['rivaldo_cls'],  'gp' => 11, 'rot' => false, 'ppg' => 1.8,  'rpg' => 2.4,  'apg' => 1.4,  'spg' => 0.1, 'bpg' => 0.1, 'mpg' => 19.3, 'fg_pct' => 39.5, 'tp_pct' => 36.8, 'ft_pct' => 40.0,  'topg' => 1.1, 'eff' => 21],
        'fachrie'  => ['photo' => ['fachrie_cls'],  'gp' => 5,  'rot' => true,  'ppg' => 6.6,  'rpg' => 4.0,  'apg' => 9.2,  'spg' => 0.2, 'bpg' => 0.0, 'mpg' => 18.0, 'fg_pct' => 27.3, 'tp_pct' => 27.3, 'ft_pct' => 40.0,  'topg' => 2.4, 'eff' => 35],
        'tan'      => ['photo' => ['tan_cls'],      'gp' => 5,  'rot' => true,  'ppg' => 5.2,  'rpg' => 4.6,  'apg' => -3.6, 'spg' => 0.0, 'bpg' => 0.4, 'mpg' => 21.4, 'fg_pct' => 38.5, 'tp_pct' => 26.9, 'ft_pct' => 75.0,  'topg' => 1.2, 'eff' => 28],
        'revan'    => ['photo' => ['revan_cls'],    'gp' => 12, 'rot' => false, 'ppg' => 8.2,  'rpg' => 7.3,  'apg' => 3.3,  'spg' => 0.0, 'bpg' => 0.3, 'mpg' => 27.9, 'fg_pct' => 36.2, 'tp_pct' => 32.7, 'ft_pct' => 73.9,  'topg' => 1.0, 'eff' => 108],
        'benjamin' => ['photo' => ['benjamin_cls'], 'gp' => 11, 'rot' => false, 'ppg' => 3.0,  'rpg' => 2.5,  'apg' => 2.3,  'spg' => 0.2, 'bpg' => 0.1, 'mpg' => 23.7, 'fg_pct' => 34.8, 'tp_pct' => 27.3, 'ft_pct' => 66.7,  'topg' => 1.0, 'eff' => 36],
        'aurel'    => ['photo' => ['aurel_cls'],    'gp' => 4,  'rot' => true,  'ppg' => 3.3,  'rpg' => 2.0,  'apg' => -1.8, 'spg' => 0.0, 'bpg' => 0.0, 'mpg' => 18.3, 'fg_pct' => 26.9, 'tp_pct' => 23.1, 'ft_pct' => 50.0,  'topg' => 0.5, 'eff' => 14],
        'macxquel' => ['photo' => ['macxquel_cls'], 'gp' => 11, 'rot' => false, 'ppg' => 11.4, 'rpg' => 10.2, 'apg' => 7.8,  'spg' => 0.3, 'bpg' => 0.2, 'mpg' => 31.0, 'fg_pct' => 40.0, 'tp_pct' => 35.2, 'ft_pct' => 75.0,  'topg' => 1.2, 'eff' => 132],
        'dylan'    => ['photo' => ['dylan_cls'],    'gp' => 11, 'rot' => false, 'ppg' => 9.8,  'rpg' => 10.9, 'apg' => 6.6,  'spg' => 0.7, 'bpg' => 1.0, 'mpg' => 30.9, 'fg_pct' => 50.5, 'tp_pct' => 49.1, 'ft_pct' => 84.6,  'topg' => 1.5, 'eff' => 114],
        'daniel'   => ['photo' => ['daniel_cls'],   'gp' => 5,  'rot' => true,  'ppg' => 1.8,  'rpg' => 2.0,  'apg' => -0.6, 'spg' => 0.6, 'bpg' => 0.2, 'mpg' => 16.6, 'fg_pct' => 55.6, 'tp_pct' => 55.6, 'ft_pct' => 0.0,   'topg' => 0.8, 'eff' => 9],
        'aji'      => ['photo' => ['aji_cls'],      'gp' => 2,  'rot' => true,  'ppg' => 2.0,  'rpg' => 0.5,  'apg' => 5.5,  'spg' => 0.5, 'bpg' => 0.0, 'mpg' => 17.5, 'fg_pct' => 0.0,  'tp_pct' => 0.0,  'ft_pct' => 50.0,  'topg' => 0.0, 'eff' => 5],
        'igede'    => ['photo' => ['igede_cls', 'gede_cls'], 'gp' => 11, 'rot' => false, 'ppg' => 4.8, 'rpg' => 5.4, 'apg' => 10.0, 'spg' => 0.3, 'bpg' => 0.3, 'mpg' => 27.1, 'fg_pct' => 41.5, 'tp_pct' => 41.5, 'ft_pct' => 88.2, 'topg' => 2.1, 'eff' => 60],
        'gede'     => ['photo' => ['igede_cls', 'gede_cls'], 'gp' => 11, 'rot' => false, 'ppg' => 4.8, 'rpg' => 5.4, 'apg' => 10.0, 'spg' => 0.3, 'bpg' => 0.3, 'mpg' => 27.1, 'fg_pct' => 41.5, 'tp_pct' => 41.5, 'ft_pct' => 88.2, 'topg' => 2.1, 'eff' => 60],
        'louis'    => ['photo' => ['louis_cls'],    'gp' => 4,  'rot' => true,  'ppg' => 3.3,  'rpg' => 3.3,  'apg' => 9.5,  'spg' => 0.0, 'bpg' => 0.0, 'mpg' => 13.0, 'fg_pct' => 46.2, 'tp_pct' => 38.5, 'ft_pct' => 100.0, 'topg' => 0.5, 'eff' => 13],
        'anthonio' => ['photo' => ['anthonio_cls'], 'gp' => 7,  'rot' => false, 'ppg' => 8.1,  'rpg' => 7.9,  'apg' => 8.3,  'spg' => 0.1, 'bpg' => 0.0, 'mpg' => 25.7, 'fg_pct' => 43.0, 'tp_pct' => 35.1, 'ft_pct' => 75.0,  'topg' => 1.3, 'eff' => 61],
        'aidan'    => ['photo' => ['aidan_cls'],    'gp' => 10, 'rot' => false, 'ppg' => 10.1, 'rpg' => 8.8,  'apg' => 5.3,  'spg' => 0.3, 'bpg' => 0.5, 'mpg' => 25.9, 'fg_pct' => 38.6, 'tp_pct' => 32.7, 'ft_pct' => 66.7,  'topg' => 2.4, 'eff' => 108],
        'danu'     => ['photo' => ['danu_cls'],     'gp' => 9,  'rot' => false, 'ppg' => 5.7,  'rpg' => 6.4,  'apg' => 5.7,  'spg' => 0.3, 'bpg' => 0.1, 'mpg' => 17.0, 'fg_pct' => 43.1, 'tp_pct' => 41.2, 'ft_pct' => 82.4,  'topg' => 1.0, 'eff' => 58],
        'ida'      => ['photo' => ['ida_cls'],      'gp' => 11, 'rot' => false, 'ppg' => 4.7,  'rpg' => 4.1,  'apg' => -0.1, 'spg' => 0.0, 'bpg' => 0.3, 'mpg' => 26.1, 'fg_pct' => 40.4, 'tp_pct' => 36.5, 'ft_pct' => 33.3,  'topg' => 0.9, 'eff' => 56],
    ];

    foreach ($overrides as $key => $data) {
        if (strpos($nameLower, $key) !== false) {
            return $data;
        }
    }
    return null;
}

function getMvpOverride(string $nameLower): ?array {
    $overrides = [
        'ketut'   => ['photo' => ['ketut_mvp', 'sila_mvp'],   'height' => 180, 'gp' => 10, 'rot' => false, 'ppg' => 6.6,  'rpg' => 3.2,  'apg' => 4.4, 'spg' => 1.4, 'bpg' => 0.0],
        'sila'    => ['photo' => ['ketut_mvp', 'sila_mvp'],   'height' => 180, 'gp' => 10, 'rot' => false, 'ppg' => 6.6,  'rpg' => 3.2,  'apg' => 4.4, 'spg' => 1.4, 'bpg' => 0.0],
        'xavier'  => ['photo' => ['xavier_mvp'],              'height' => 185, 'gp' => 6,  'rot' => true,  'ppg' => 2.0,  'rpg' => 1.7,  'apg' => 1.0, 'spg' => 0.5, 'bpg' => 0.0],
        'sean'    => ['photo' => ['sean_mvp'],                'height' => 184, 'gp' => 3,  'rot' => true,  'ppg' => 1.3,  'rpg' => 4.0,  'apg' => 2.3, 'spg' => 0.7, 'bpg' => 0.3],
        'mikail'  => ['photo' => ['mikail_mvp'],              'height' => 187, 'gp' => 12, 'rot' => false, 'ppg' => 10.6, 'rpg' => 4.4,  'apg' => 1.9, 'spg' => 1.7, 'bpg' => 0.2],
        'jatayu'  => ['photo' => ['jatayu_mvp'],              'height' => 186, 'gp' => 10, 'rot' => false, 'ppg' => 2.8,  'rpg' => 0.6,  'apg' => 0.2, 'spg' => 0.4, 'bpg' => 0.0],
        'hengky'  => ['photo' => ['hengky_mvp'],              'height' => 184, 'gp' => 12, 'rot' => false, 'ppg' => 4.1,  'rpg' => 2.2,  'apg' => 0.3, 'spg' => 0.6, 'bpg' => 0.3],
        'gusti'   => ['photo' => ['gusti_mvp'],               'height' => 188, 'gp' => 10, 'rot' => false, 'ppg' => 7.9,  'rpg' => 3.3,  'apg' => 0.5, 'spg' => 0.6, 'bpg' => 0.8],
        'haikal'  => ['photo' => ['haikal_mvp'],              'height' => 191, 'gp' => 12, 'rot' => false, 'ppg' => 12.0, 'rpg' => 10.3, 'apg' => 1.1, 'spg' => 0.5, 'bpg' => 1.7],
        'simson'  => ['photo' => ['simson_mvp'],              'height' => 182, 'gp' => 12, 'rot' => false, 'ppg' => 4.1,  'rpg' => 3.3,  'apg' => 0.7, 'spg' => 1.2, 'bpg' => 0.1],
        'gablin'  => ['photo' => ['gablin_mvp'],              'height' => 184, 'gp' => 11, 'rot' => false, 'ppg' => 8.0,  'rpg' => 4.1,  'apg' => 2.5, 'spg' => 2.3, 'bpg' => 0.3],
        'jordan'  => ['photo' => ['jordan_mvp'],              'height' => 182, 'gp' => 9,  'rot' => true,  'ppg' => 6.9,  'rpg' => 3.0,  'apg' => 3.0, 'spg' => 1.2, 'bpg' => 0.8],
        'zaky'    => ['photo' => ['zaky_mvp'],                'height' => 183, 'gp' => 2,  'rot' => true,  'ppg' => 7.0,  'rpg' => 2.5,  'apg' => 2.0, 'spg' => 0.5, 'bpg' => 0.5],
        'toraya'  => ['photo' => ['toraya_mvp', 'torraya_mvp'], 'height' => 200, 'gp' => 11, 'rot' => false, 'ppg' => 12.5, 'rpg' => 8.1,  'apg' => 2.2, 'spg' => 0.4, 'bpg' => 1.7],
        'torraya' => ['photo' => ['toraya_mvp', 'torraya_mvp'], 'height' => 200, 'gp' => 11, 'rot' => false, 'ppg' => 12.5, 'rpg' => 8.1,  'apg' => 2.2, 'spg' => 0.4, 'bpg' => 1.7],
        'terry'   => ['photo' => ['terry_mvp'],               'height' => 186, 'gp' => 12, 'rot' => false, 'ppg' => 2.7,  'rpg' => 1.6,  'apg' => 0.4, 'spg' => 0.5, 'bpg' => 0.1],
        'adante'  => ['photo' => ['adante_mvp'],              'height' => 180, 'gp' => 10, 'rot' => false, 'ppg' => 6.5,  'rpg' => 2.5,  'apg' => 2.0, 'spg' => 0.8, 'bpg' => 0.1],
        'adi'     => ['photo' => ['adi_mvp'],                 'height' => 183, 'gp' => 10, 'rot' => false, 'ppg' => 5.5,  'rpg' => 3.0,  'apg' => 1.5, 'spg' => 0.7, 'bpg' => 0.2],
    ];

    foreach ($overrides as $key => $data) {
        if (strpos($nameLower, $key) !== false) {
            return $data;
        }
    }
    return null;
}

function getDewaOverride(string $nameLower, string $posStr, bool $isRotating, int $seed): array {
    if (strpos($nameLower, 'altitan') !== false) {
        return ['photo' => ['altitan_dewa'], 'gp' => 0, 'rot' => true, 'mpg' => 0.0, 'ppg' => 0.0, 'rpg' => 0.0, 'apg' => 0.0, 'spg' => 0.0, 'bpg' => 0.0];
    }

    $baseStats = buildPositionStats($posStr, $isRotating, $seed);
    $map = [
        'elang'   => ['photo' => ['elang_dewa'],               'gp' => 14, 'rot' => false, 'ppg' => 9.7,  'rpg' => 5.9, 'apg' => 1.9, 'spg' => 1.9, 'bpg' => 0.1],
        'yorghi'  => ['photo' => ['yorghi_dewa'],              'gp' => 14, 'rot' => false, 'ppg' => 8.1,  'rpg' => 2.9, 'apg' => 1.4, 'spg' => 1.1, 'bpg' => 0.2],
        'aldo'    => ['photo' => ['aldo_dewa'],                'gp' => 13, 'rot' => false, 'ppg' => 10.5, 'rpg' => 7.5, 'apg' => 2.9, 'spg' => 1.5, 'bpg' => 0.2],
        'sean'    => ['photo' => ['sean_dewa'],                'gp' => 11, 'rot' => false, 'ppg' => 4.9,  'rpg' => 2.6, 'apg' => 1.6, 'spg' => 0.9, 'bpg' => 0.0],
        'kennie'  => ['photo' => ['kennie_dewa'],              'gp' => 7,  'rot' => true,  'ppg' => 7.6,  'rpg' => 3.1, 'apg' => 3.7, 'spg' => 1.0, 'bpg' => 0.0],
        'sakha'   => ['photo' => ['sakha_dewa'],               'gp' => 12, 'rot' => false, 'ppg' => 9.6,  'rpg' => 5.8, 'apg' => 2.3, 'spg' => 1.3, 'bpg' => 0.4],
        'chang'   => ['photo' => ['chang_dewa'],               'gp' => 11, 'rot' => false, 'ppg' => 4.4,  'rpg' => 2.3, 'apg' => 2.8, 'spg' => 2.1, 'bpg' => 0.3],
        'panjy'   => ['photo' => ['panjy_dewa'],               'gp' => 6,  'rot' => true,  'ppg' => 1.2,  'rpg' => 1.0, 'apg' => 0.8, 'spg' => 0.7, 'bpg' => 0.0],
        'coby'    => ['photo' => ['coby_dewa', 'cobie_dewa'],  'gp' => 8,  'rot' => true,  'ppg' => 10.3, 'rpg' => 5.8, 'apg' => 1.3, 'spg' => 1.0, 'bpg' => 1.6],
        'cobie'   => ['photo' => ['coby_dewa', 'cobie_dewa'],  'gp' => 8,  'rot' => true,  'ppg' => 10.3, 'rpg' => 5.8, 'apg' => 1.3, 'spg' => 1.0, 'bpg' => 1.6],
        'arthur'  => ['photo' => ['arthur_dewa'],              'gp' => 9,  'rot' => true,  'ppg' => 8.7,  'rpg' => 7.4, 'apg' => 0.8, 'spg' => 0.6, 'bpg' => 1.4],
        'efro'    => ['photo' => ['efro_dewa'],                'gp' => 11, 'rot' => false, 'ppg' => 4.7,  'rpg' => 2.1, 'apg' => 1.6, 'spg' => 0.6, 'bpg' => 0.0],
        'daiva'   => ['photo' => ['farrel_dewa', 'daiva_dewa'],'gp' => 9,  'rot' => true,  'ppg' => 5.1,  'rpg' => 1.3, 'apg' => 0.7, 'spg' => 0.3, 'bpg' => 0.1],
        'farrel'  => ['photo' => ['farrel_dewa', 'daiva_dewa'],'gp' => 9,  'rot' => true,  'ppg' => 5.1,  'rpg' => 1.3, 'apg' => 0.7, 'spg' => 0.3, 'bpg' => 0.1],
        'kenas'   => ['photo' => ['kenas_dewa'],               'gp' => 11, 'rot' => false, 'ppg' => 4.4,  'rpg' => 1.7, 'apg' => 0.7, 'spg' => 0.5, 'bpg' => 0.0],
        'chandra' => ['photo' => ['chandra_dewa'],             'gp' => 5,  'rot' => true,  'ppg' => 1.4,  'rpg' => 1.0, 'apg' => 0.8, 'spg' => 0.0, 'bpg' => 0.0],
        'yogie'   => ['photo' => ['yogie_dewa'],               'gp' => 12, 'rot' => false, 'ppg' => 10.3, 'rpg' => 2.4, 'apg' => 2.7, 'spg' => 0.7, 'bpg' => 0.3],
        'louis'   => ['photo' => ['louis_dewa'],               'gp' => 11, 'rot' => false, 'ppg' => 2.9,  'rpg' => 2.2, 'apg' => 0.4, 'spg' => 0.6, 'bpg' => 0.0],
        'jordan'  => ['photo' => ['jordan_dewa'],              'gp' => 10, 'rot' => false, 'ppg' => $baseStats['ppg'], 'rpg' => $baseStats['rpg'], 'apg' => $baseStats['apg'], 'spg' => $baseStats['spg'], 'bpg' => $baseStats['bpg']],
        'nyoman'  => ['photo' => ['nyoman_dewa'],              'gp' => 10, 'rot' => false, 'ppg' => $baseStats['ppg'], 'rpg' => $baseStats['rpg'], 'apg' => $baseStats['apg'], 'spg' => $baseStats['spg'], 'bpg' => $baseStats['bpg']],
    ];

    foreach ($map as $key => $cfg) {
        if (strpos($nameLower, $key) !== false) {
            return [
                'photo' => $cfg['photo'],
                'gp'    => $cfg['gp'],
                'rot'   => $cfg['rot'],
                'mpg'   => $cfg['mpg'] ?? null,
                'ppg'   => $cfg['ppg'] ?? $baseStats['ppg'],
                'rpg'   => $cfg['rpg'] ?? $baseStats['rpg'],
                'apg'   => $cfg['apg'] ?? $baseStats['apg'],
                'spg'   => $cfg['spg'] ?? $baseStats['spg'],
                'bpg'   => $cfg['bpg'] ?? $baseStats['bpg'],
            ];
        }
    }

    return [
        'photo' => [],
        'gp'    => $isRotating ? 6 : 11,
        'rot'   => $isRotating,
        'mpg'   => null,
        'ppg'   => $baseStats['ppg'],
        'rpg'   => $baseStats['rpg'],
        'apg'   => $baseStats['apg'],
        'spg'   => $baseStats['spg'],
        'bpg'   => $baseStats['bpg'],
    ];
}

function getGojOverride(string $nameLower): ?array {
    $overrides = [
        'adante'     => ['photo' => ['adante_gojkt', 'adante_mvp'],    'height' => 178, 'gp' => 12, 'rot' => false, 'ppg' => 6.7, 'rpg' => 2.3, 'apg' => 1.2, 'spg' => 0.6, 'bpg' => 0.0],
        'rafiqi'     => ['photo' => ['rafiqi_gojkt'],                  'height' => 179, 'gp' => 12, 'rot' => false, 'ppg' => 7.0, 'rpg' => 4.4, 'apg' => 3.8, 'spg' => 1.3, 'bpg' => 0.3],
        'fakhri'     => ['photo' => ['fakhri_gojkt'],                  'height' => 177, 'gp' => 10, 'rot' => true,  'ppg' => 6.5, 'rpg' => 1.8, 'apg' => 1.5, 'spg' => 1.6, 'bpg' => 0.2],
        'hosea'      => ['photo' => ['hosea_gojkt'],                   'height' => 184, 'gp' => 12, 'rot' => false, 'ppg' => 6.5, 'rpg' => 3.1, 'apg' => 3.8, 'spg' => 1.5, 'bpg' => 0.0],
        'hugo'       => ['photo' => ['hugo_gojkt'],                    'height' => 180, 'gp' => 10, 'rot' => true,  'ppg' => 2.4, 'rpg' => 2.9, 'apg' => 2.1, 'spg' => 1.1, 'bpg' => 0.0],
        'haikal'     => ['photo' => ['haikal_gojkt'],                  'height' => 183, 'gp' => 10, 'rot' => true,  'ppg' => 3.7, 'rpg' => 2.5, 'apg' => 1.3, 'spg' => 0.4, 'bpg' => 0.0],
        'sharkeenan' => ['photo' => ['sharkeenan_gojkt', 'sharkeenan_go'], 'height' => 187, 'gp' => 12, 'rot' => false, 'ppg' => 4.9, 'rpg' => 4.4, 'apg' => 0.9, 'spg' => 0.4, 'bpg' => 0.2],
        'argya'      => ['photo' => ['argya_gojkt'],                   'height' => 185, 'gp' => 13, 'rot' => false, 'ppg' => 9.9, 'rpg' => 3.0, 'apg' => 1.5, 'spg' => 1.6, 'bpg' => 0.2],
        'nathanael'  => ['photo' => ['nathan_gojkt', 'nathanael_gojkt'], 'height' => 188, 'gp' => 11, 'rot' => true,  'ppg' => 5.4, 'rpg' => 3.2, 'apg' => 0.6, 'spg' => 0.6, 'bpg' => 0.5],
        'nathan'     => ['photo' => ['nathan_gojkt', 'nathanael_gojkt'], 'height' => 188, 'gp' => 11, 'rot' => true,  'ppg' => 5.4, 'rpg' => 3.2, 'apg' => 0.6, 'spg' => 0.6, 'bpg' => 0.5],
        'khairan'    => ['photo' => ['khairan_gojkt'],                 'height' => 189, 'gp' => 13, 'rot' => false, 'ppg' => 5.1, 'rpg' => 3.5, 'apg' => 0.8, 'spg' => 0.9, 'bpg' => 1.3],
        'bryant'     => ['photo' => ['bryant_gojkt'],                  'height' => 191, 'gp' => 14, 'rot' => false, 'ppg' => 7.8, 'rpg' => 3.5, 'apg' => 2.1, 'spg' => 1.2, 'bpg' => 0.6],
        'fachri'     => ['photo' => ['fachri_gojkt', 'fakhri_gojkt'],  'height' => 184, 'gp' => 11, 'rot' => true,  'ppg' => 3.6, 'rpg' => 3.9, 'apg' => 0.8, 'spg' => 1.1, 'bpg' => 0.3],
        'ryansean'   => ['photo' => ['ryan_gojkt', 'ryansean_gojkt'],  'height' => 192, 'gp' => 14, 'rot' => false, 'ppg' => 8.8, 'rpg' => 7.6, 'apg' => 1.1, 'spg' => 0.7, 'bpg' => 0.9],
        'ryan'       => ['photo' => ['ryan_gojkt', 'ryansean_gojkt'],  'height' => 192, 'gp' => 14, 'rot' => false, 'ppg' => 8.8, 'rpg' => 7.6, 'apg' => 1.1, 'spg' => 0.7, 'bpg' => 0.9],
        'bhaskara'   => ['photo' => ['nyoman_gojkt', 'bhaskara_gojkt'],'height' => 194, 'gp' => 11, 'rot' => true,  'ppg' => 2.5, 'rpg' => 3.4, 'apg' => 0.1, 'spg' => 0.0, 'bpg' => 0.2],
        'nyoman'     => ['photo' => ['nyoman_gojkt', 'bhaskara_gojkt'],'height' => 194, 'gp' => 11, 'rot' => true,  'ppg' => 2.5, 'rpg' => 3.4, 'apg' => 0.1, 'spg' => 0.0, 'bpg' => 0.2],
        'bagus'      => ['photo' => ['bagus_gojkt'],                   'height' => 185, 'gp' => 11, 'rot' => false, 'ppg' => 5.2, 'rpg' => 3.1, 'apg' => 1.4, 'spg' => 0.8, 'bpg' => 0.2],
        'fairuz'     => ['photo' => ['fairuz_gojkt'],                  'height' => 183, 'gp' => 10, 'rot' => false, 'ppg' => 4.8, 'rpg' => 2.7, 'apg' => 1.6, 'spg' => 0.9, 'bpg' => 0.1],
    ];

    foreach ($overrides as $key => $data) {
        if (strpos($nameLower, $key) !== false) {
            return $data;
        }
    }
    return null;
}

function getHtjOverride(string $nameLower): ?array {
    $overrides = [
        'irza'              => ['photo' => ['irza_ht'],         'gp' => 5,  'rot' => true,  'ppg' => 2.8,  'rpg' => 1.6,  'apg' => 1.2, 'spg' => 0.2, 'bpg' => 0.0],
        'sumual'            => ['photo' => ['irza_ht'],         'gp' => 5,  'rot' => true,  'ppg' => 2.8,  'rpg' => 1.6,  'apg' => 1.2, 'spg' => 0.2, 'bpg' => 0.0],
        'adrian'            => ['photo' => ['adrian_ht'],       'gp' => 6,  'rot' => true,  'ppg' => 2.7,  'rpg' => 3.2,  'apg' => 0.3, 'spg' => 0.7, 'bpg' => 0.2],
        'halmaheranno'      => ['photo' => ['halmaheranno_ht'], 'gp' => 8,  'rot' => false, 'ppg' => 18.4, 'rpg' => 14.5, 'apg' => 3.1, 'spg' => 1.3, 'bpg' => 0.6],
        'hady'              => ['photo' => ['halmaheranno_ht'], 'gp' => 8,  'rot' => false, 'ppg' => 18.4, 'rpg' => 14.5, 'apg' => 3.1, 'spg' => 1.3, 'bpg' => 0.6],
        'arsya'             => ['photo' => ['arsya_ht'],        'gp' => 9,  'rot' => false, 'ppg' => 8.2,  'rpg' => 3.1,  'apg' => 2.3, 'spg' => 0.8, 'bpg' => 0.3],
        'hendarmandipradja' => ['photo' => ['arsya_ht'],        'gp' => 9,  'rot' => false, 'ppg' => 8.2,  'rpg' => 3.1,  'apg' => 2.3, 'spg' => 0.8, 'bpg' => 0.3],
        'rasya'             => ['photo' => ['rasya_ht'],        'gp' => 9,  'rot' => false, 'ppg' => 3.7,  'rpg' => 3.4,  'apg' => 1.1, 'spg' => 0.3, 'bpg' => 0.0],
        'kurnia'            => ['photo' => ['rasya_ht'],        'gp' => 9,  'rot' => false, 'ppg' => 3.7,  'rpg' => 3.4,  'apg' => 1.1, 'spg' => 0.3, 'bpg' => 0.0],
        'alimun'            => ['photo' => ['muhammad_ht', 'alimun_ht'], 'gp' => 4, 'rot' => true, 'ppg' => 0.5, 'rpg' => 1.3, 'apg' => 0.3, 'spg' => 0.3, 'bpg' => 0.0],
        'khakim'            => ['photo' => ['muhammad_ht', 'alimun_ht'], 'gp' => 4, 'rot' => true, 'ppg' => 0.5, 'rpg' => 1.3, 'apg' => 0.3, 'spg' => 0.3, 'bpg' => 0.0],
        'fiqih'             => ['photo' => ['fiqih_ht'],        'gp' => 10, 'rot' => false, 'ppg' => 3.5,  'rpg' => 2.1,  'apg' => 3.4, 'spg' => 0.8, 'bpg' => 0.0],
        'hidayat'           => ['photo' => ['fiqih_ht'],        'gp' => 10, 'rot' => false, 'ppg' => 3.5,  'rpg' => 2.1,  'apg' => 3.4, 'spg' => 0.8, 'bpg' => 0.0],
        'raffi'             => ['photo' => ['raffi_ht'],        'gp' => 6,  'rot' => true,  'ppg' => 1.8,  'rpg' => 0.8,  'apg' => 0.3, 'spg' => 0.3, 'bpg' => 0.2],
        'akbar'             => ['photo' => ['raffi_ht'],        'gp' => 6,  'rot' => true,  'ppg' => 1.8,  'rpg' => 0.8,  'apg' => 0.3, 'spg' => 0.3, 'bpg' => 0.2],
        'khafi'             => ['photo' => ['khafi_ht'],        'gp' => 3,  'rot' => true,  'ppg' => 0.0,  'rpg' => 0.7,  'apg' => 0.0, 'spg' => 0.0, 'bpg' => 0.0],
        'rizal'             => ['photo' => ['khafi_ht'],        'gp' => 3,  'rot' => true,  'ppg' => 0.0,  'rpg' => 0.7,  'apg' => 0.0, 'spg' => 0.0, 'bpg' => 0.0],
        'hafiza'            => ['photo' => ['hafiza_ht'],       'gp' => 6,  'rot' => true,  'ppg' => 14.2, 'rpg' => 3.8,  'apg' => 2.3, 'spg' => 2.5, 'bpg' => 0.3],
        'elghifari'         => ['photo' => ['hafiza_ht'],       'gp' => 6,  'rot' => true,  'ppg' => 14.2, 'rpg' => 3.8,  'apg' => 2.3, 'spg' => 2.5, 'bpg' => 0.3],
        'habib'             => ['photo' => ['mohammed_ht', 'habib_ht'], 'gp' => 9, 'rot' => false, 'ppg' => 9.2, 'rpg' => 2.0, 'apg' => 0.9, 'spg' => 1.9, 'bpg' => 0.0],
        'abiyyi'            => ['photo' => ['mohammed_ht', 'habib_ht'], 'gp' => 9, 'rot' => false, 'ppg' => 9.2, 'rpg' => 2.0, 'apg' => 0.9, 'spg' => 1.9, 'bpg' => 0.0],
        'mohammed'          => ['photo' => ['mohammed_ht'],     'gp' => 9,  'rot' => false, 'ppg' => 9.2,  'rpg' => 2.0,  'apg' => 0.9, 'spg' => 1.9, 'bpg' => 0.0],
        'muhammad'          => ['photo' => ['muhammad_ht'],     'gp' => 4,  'rot' => true,  'ppg' => 0.5,  'rpg' => 1.3,  'apg' => 0.3, 'spg' => 0.3, 'bpg' => 0.0],
        'taj'               => ['photo' => ['taj_ht'],          'gp' => 9,  'rot' => false, 'ppg' => 3.8,  'rpg' => 2.8,  'apg' => 0.2, 'spg' => 0.9, 'bpg' => 0.3],
        'sehan'             => ['photo' => ['taj_ht'],          'gp' => 9,  'rot' => false, 'ppg' => 3.8,  'rpg' => 2.8,  'apg' => 0.2, 'spg' => 0.9, 'bpg' => 0.3],
        'marvel'            => ['photo' => ['marvel_ht'],       'gp' => 3,  'rot' => true,  'ppg' => 2.3,  'rpg' => 1.0,  'apg' => 0.3, 'spg' => 1.0, 'bpg' => 0.3],
        'rex'               => ['photo' => ['rex_ht'],          'gp' => 7,  'rot' => true,  'ppg' => 1.3,  'rpg' => 2.6,  'apg' => 0.0, 'spg' => 0.1, 'bpg' => 0.3],
        'untu'              => ['photo' => ['rex_ht'],          'gp' => 7,  'rot' => true,  'ppg' => 1.3,  'rpg' => 2.6,  'apg' => 0.0, 'spg' => 0.1, 'bpg' => 0.3],
        'jonathan'          => ['photo' => ['jonathan_ht'],     'gp' => 9,  'rot' => false, 'ppg' => 1.6,  'rpg' => 1.9,  'apg' => 0.9, 'spg' => 0.4, 'bpg' => 0.0],
        'leandro'           => ['photo' => ['jonathan_ht'],     'gp' => 9,  'rot' => false, 'ppg' => 1.6,  'rpg' => 1.9,  'apg' => 0.9, 'spg' => 0.4, 'bpg' => 0.0],
        'aditya'            => ['photo' => ['aditya_ht'],       'gp' => 8,  'rot' => false, 'ppg' => 5.6,  'rpg' => 3.0,  'apg' => 1.3, 'spg' => 0.6, 'bpg' => 0.3],
        'arief'             => ['photo' => ['aditya_ht'],       'gp' => 8,  'rot' => false, 'ppg' => 5.6,  'rpg' => 3.0,  'apg' => 1.3, 'spg' => 0.6, 'bpg' => 0.3],
    ];

    foreach ($overrides as $key => $data) {
        if (strpos($nameLower, $key) !== false) {
            return $data;
        }
    }
    return null;
}

function getSwbOverride(string $nameLower, string $jerseyNum = ''): ?array {
    $j = trim($jerseyNum);

    if ($j === '1' || strpos($nameLower, 'awarawi') !== false || strpos($nameLower, 'abraham') !== false) {
        return ['photo' => ['abraham_swb'], 'gp' => 10, 'rot' => false, 'ppg' => 14.9, 'rpg' => 3.2, 'apg' => 5.4, 'spg' => 1.5, 'bpg' => 0.1, 'mpg' => 24.3, 'fg_pct' => 45.0, 'tp_pct' => 31.7, 'ft_pct' => 83.3, 'topg' => 3.7, 'eff' => 135];
    }
    if ($j === '2' || strpos($nameLower, 'hutapea') !== false || strpos($nameLower, 'fidel') !== false) {
        return ['photo' => ['hutapea_swb'], 'gp' => 1, 'rot' => true, 'ppg' => 10.0, 'rpg' => 3.0, 'apg' => 0.0, 'spg' => 2.0, 'bpg' => 0.0, 'mpg' => 24.2, 'fg_pct' => 57.1, 'tp_pct' => 50.0, 'ft_pct' => 0.0, 'topg' => 2.0, 'eff' => 10];
    }
    if ($j === '3' || strpos($nameLower, 'budiarjo') !== false || strpos($nameLower, 'jehosaphat') !== false) {
        return ['photo' => ['jehosaphat_swb'], 'gp' => 5, 'rot' => true, 'ppg' => 0.6, 'rpg' => 2.2, 'apg' => 1.0, 'spg' => 0.8, 'bpg' => 0.0, 'mpg' => 9.4, 'fg_pct' => 11.1, 'tp_pct' => 12.5, 'ft_pct' => 0.0, 'topg' => 0.8, 'eff' => 11];
    }
    if ($j === '4' || strpos($nameLower, 'rahman') !== false || strpos($nameLower, 'ahmad') !== false) {
        return ['photo' => ['ahmad_swb'], 'gp' => 9, 'rot' => false, 'ppg' => 2.3, 'rpg' => 3.7, 'apg' => 1.9, 'spg' => 0.8, 'bpg' => 0.0, 'mpg' => 14.4, 'fg_pct' => 24.1, 'tp_pct' => 0.0, 'ft_pct' => 53.8, 'topg' => 3.6, 'eff' => 18];
    }
    if ($j === '5' || strpos($nameLower, 'ramadhan') !== false || strpos($nameLower, 'fatih') !== false) {
        return ['photo' => ['fatih_swb'], 'gp' => 10, 'rot' => false, 'ppg' => 4.0, 'rpg' => 3.2, 'apg' => 0.4, 'spg' => 0.1, 'bpg' => 0.1, 'mpg' => 18.6, 'fg_pct' => 41.9, 'tp_pct' => 0.0, 'ft_pct' => 33.3, 'topg' => 1.6, 'eff' => 29];
    }
    if ($j === '6' || strpos($nameLower, 'rafasha') !== false) {
        return ['photo' => ['rafasha_swb'], 'gp' => 6, 'rot' => true, 'ppg' => 1.8, 'rpg' => 1.7, 'apg' => 0.7, 'spg' => 0.7, 'bpg' => 0.0, 'mpg' => 9.0, 'fg_pct' => 20.0, 'tp_pct' => 22.2, 'ft_pct' => 50.0, 'topg' => 1.7, 'eff' => 2];
    }
    if ($j === '7' || strpos($nameLower, 'arvieno') !== false || strpos($nameLower, 'agieniel') !== false) {
        return ['photo' => ['agieniel_swb'], 'gp' => 9, 'rot' => false, 'ppg' => 3.9, 'rpg' => 1.3, 'apg' => 0.8, 'spg' => 0.3, 'bpg' => 0.0, 'mpg' => 10.3, 'fg_pct' => 28.6, 'tp_pct' => 8.3, 'ft_pct' => 83.3, 'topg' => 1.3, 'eff' => 13];
    }
    if ($j === '8' || strpos($nameLower, 'kondjol') !== false || strpos($nameLower, 'hizkia') !== false) {
        return ['photo' => ['hizkia_swb'], 'gp' => 10, 'rot' => false, 'ppg' => 6.2, 'rpg' => 3.8, 'apg' => 1.2, 'spg' => 0.5, 'bpg' => 0.2, 'mpg' => 17.7, 'fg_pct' => 40.6, 'tp_pct' => 11.1, 'ft_pct' => 37.5, 'topg' => 1.8, 'eff' => 48];
    }
    if ($j === '9' || strpos($nameLower, 'junaidi') !== false || strpos($nameLower, 'darries') !== false) {
        return ['photo' => ['darries_swb'], 'gp' => 5, 'rot' => true, 'ppg' => 3.2, 'rpg' => 3.8, 'apg' => 2.2, 'spg' => 1.4, 'bpg' => 0.0, 'mpg' => 17.5, 'fg_pct' => 29.2, 'tp_pct' => 14.3, 'ft_pct' => 33.3, 'topg' => 1.6, 'eff' => 26];
    }
    if ($j === '10' || strpos($nameLower, 'pradipta') !== false || strpos($nameLower, 'jeraldo') !== false) {
        return ['photo' => ['jeraldo_swb'], 'gp' => 10, 'rot' => false, 'ppg' => 3.5, 'rpg' => 4.7, 'apg' => 0.7, 'spg' => 0.8, 'bpg' => 0.4, 'mpg' => 21.4, 'fg_pct' => 36.4, 'tp_pct' => 25.0, 'ft_pct' => 25.0, 'topg' => 1.0, 'eff' => 60];
    }
    if ($j === '11' || strpos($nameLower, 'mayuda') !== false || strpos($nameLower, 'krishna') !== false || strpos($nameLower, 'gede') !== false) {
        return ['photo' => ['gede_swb'], 'gp' => 10, 'rot' => false, 'ppg' => 4.1, 'rpg' => 4.2, 'apg' => 0.8, 'spg' => 0.6, 'bpg' => 0.9, 'mpg' => 16.1, 'fg_pct' => 45.9, 'tp_pct' => 0.0, 'ft_pct' => 70.0, 'topg' => 1.0, 'eff' => 73];
    }
    if ($j === '16' || strpos($nameLower, 'badran') !== false || strpos($nameLower, 'pangestu') !== false || strpos($nameLower, 'alexander') !== false) {
        return ['photo' => ['alexander_swb'], 'gp' => 1, 'rot' => true, 'ppg' => 1.0, 'rpg' => 6.0, 'apg' => 0.0, 'spg' => 0.0, 'bpg' => 0.0, 'mpg' => 8.8, 'fg_pct' => 0.0, 'tp_pct' => 0.0, 'ft_pct' => 25.0, 'topg' => 2.0, 'eff' => 2];
    }
    if ($j === '19' || strpos($nameLower, 'kafiar') !== false || strpos($nameLower, 'samuel') !== false) {
        return ['photo' => ['samuel_swb'], 'gp' => 10, 'rot' => false, 'ppg' => 10.4, 'rpg' => 8.1, 'apg' => 1.5, 'spg' => 1.1, 'bpg' => 0.8, 'mpg' => 21.9, 'fg_pct' => 51.2, 'tp_pct' => 50.0, 'ft_pct' => 58.6, 'topg' => 1.7, 'eff' => 149];
    }
    if ($j === '21' || strpos($nameLower, 'nababan') !== false || strpos($nameLower, 'gerald') !== false) {
        return ['photo' => ['nababan_swb'], 'gp' => 10, 'rot' => false, 'ppg' => 8.1, 'rpg' => 4.5, 'apg' => 1.2, 'spg' => 1.9, 'bpg' => 0.5, 'mpg' => 22.7, 'fg_pct' => 34.4, 'tp_pct' => 26.3, 'ft_pct' => 70.0, 'topg' => 1.3, 'eff' => 85];
    }
    if ($j === '77' || strpos($nameLower, 'fernando') !== false || strpos($nameLower, 'jhonatan') !== false) {
        return ['photo' => ['jhonatan_swb'], 'gp' => 9, 'rot' => false, 'ppg' => 4.6, 'rpg' => 2.1, 'apg' => 1.1, 'spg' => 0.6, 'bpg' => 0.0, 'mpg' => 10.8, 'fg_pct' => 55.6, 'tp_pct' => 33.3, 'ft_pct' => 0.0, 'topg' => 0.8, 'eff' => 50];
    }
    if ($j === '93' || strpos($nameLower, 'hibrizi') !== false || strpos($nameLower, 'azka') !== false) {
        return ['photo' => ['muhammad_swb', 'azka_swb', 'hibrizi_swb'], 'gp' => 3, 'rot' => true, 'ppg' => 0.7, 'rpg' => 1.3, 'apg' => 1.0, 'spg' => 0.0, 'bpg' => 0.3, 'mpg' => 10.6, 'fg_pct' => 100.0, 'tp_pct' => 0.0, 'ft_pct' => 0.0, 'topg' => 0.7, 'eff' => 8];
    }

    return null;
}

function fallbackTeamPlayerPhoto(string $fullName, string $teamCode): string {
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
    $suffix = $suffixMap[strtoupper(trim($teamCode))] ?? '';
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

$teams = $pdo->query("SELECT * FROM teams ORDER BY team_id ASC")->fetchAll();
$selectedTeamId = (int)($_GET['team_id'] ?? 0);
if ($selectedTeamId <= 0 && !empty($teams)) {
    $selectedTeamId = (int)$teams[0]['team_id'];
}

$activeTeam = null;
foreach ($teams as $t) {
    if ((int)$t['team_id'] === $selectedTeamId) {
        $activeTeam = $t;
        break;
    }
}
if (!$activeTeam && !empty($teams)) {
    $activeTeam = $teams[0];
    $selectedTeamId = (int)$activeTeam['team_id'];
}

$stmtPlayers = $pdo->prepare("
    SELECT player_id, full_name, jersey_number, position, height_cm
    FROM players
    WHERE team_id = :tid
    ORDER BY CAST(jersey_number AS UNSIGNED) ASC, player_id ASC
");
$stmtPlayers->execute([':tid' => $selectedTeamId]);
$players = $stmtPlayers->fetchAll();

$teamRecords14 = [
    'MVP' => ['rank' => '#1 Klasemen', 'w' => 12, 'l' => 2],
    'DWU' => ['rank' => '#2 Klasemen', 'w' => 10, 'l' => 4],
    'GOJ' => ['rank' => '#3 Klasemen', 'w' => 9,  'l' => 5],
    'CLS' => ['rank' => '#4 Klasemen', 'w' => 7,  'l' => 7],
    'SWB' => ['rank' => '#5 Klasemen', 'w' => 3,  'l' => 11],
    'HTJ' => ['rank' => '#6 Klasemen', 'w' => 1,  'l' => 13],
];
$activeCode = strtoupper((string)($activeTeam['team_code'] ?? 'MVP'));
$activeTeamName = (string)($activeTeam['team_name'] ?? '');
$isHtjTeam = ($activeCode === 'HTJ' || $activeCode === 'HT' || $activeCode === 'HANGTUAH' || $activeCode === 'HANG TUAH' || stripos($activeTeamName, 'hangtuah') !== false || stripos($activeTeamName, 'hang tuah') !== false);
$isSwbTeam = ($activeCode === 'SWB' || stripos($activeTeamName, 'satya') !== false || stripos($activeTeamName, 'wacana') !== false);
$isClsTeam = ($activeCode === 'CLS' || stripos($activeTeamName, 'cls') !== false || stripos($activeTeamName, 'bbm') !== false);
$recInfo = $teamRecords14[$activeCode] ?? ['rank' => 'Liga EPC', 'w' => 8, 'l' => 6];

$rosterRows = [];
$bestPpg = ['val' => 0.0, 'name' => '-', 'num' => ''];
$bestRpg = ['val' => 0.0, 'name' => '-', 'num' => ''];
$bestApg = ['val' => 0.0, 'name' => '-', 'num' => ''];

foreach ($players as $idx => $pl) {
    $pid = (int)$pl['player_id'];
    $nameLower = strtolower(trim((string)$pl['full_name']));
    $jerseyRaw = (string)($pl['jersey_number'] ?? '');
    $posStr = (string)($pl['position'] ?: '-');
    $heightVal = (int)($pl['height_cm'] ?? 180);
    $seed = ($selectedTeamId * 29 + $idx * 19 + $pid * 7) % 89;
    $playerPhoto = '';
    $mpgVal = null;

    if ($isHtjTeam && strpos($nameLower, 'karten') !== false) {
        continue;
    }
    if ($isSwbTeam && (strpos($nameLower, 'sabrian') !== false || strpos($nameLower, 'nurman') !== false || trim($jerseyRaw) === '18')) {
        continue;
    }

    if ($activeCode === 'MVP') {
        if (strpos($nameLower, 'rayxelvio') !== false || strpos($nameLower, 'irawan') !== false) {
            continue;
        }
        $mvpData = getMvpOverride($nameLower);
        if ($mvpData !== null) {
            $heightVal = $mvpData['height'];
            $gpPlayed = $mvpData['gp'];
            $isRotating = $mvpData['rot'];
            $mpgVal = $mvpData['mpg'] ?? null;
            $playerPhoto = resolveAsset(['assets/players', 'assets/player', 'assets'], $mvpData['photo'] ?? []);
            $stats = [
                'ppg' => $mvpData['ppg'],
                'rpg' => $mvpData['rpg'],
                'apg' => $mvpData['apg'],
                'spg' => $mvpData['spg'],
                'bpg' => $mvpData['bpg'],
            ];
        } else {
            $gpPlayed = 10 + ($pid % 4);
            $isRotating = false;
            $stats = buildPositionStats($posStr, $isRotating, $seed);
        }
        if ($playerPhoto === '') {
            $playerPhoto = fallbackTeamPlayerPhoto((string)$pl['full_name'], 'MVP');
        }
    } elseif ($activeCode === 'DWU' || $activeCode === 'DEWA') {
        $dewaData = getDewaOverride($nameLower, $posStr, false, $seed);
        $gpPlayed = $dewaData['gp'];
        $isRotating = $dewaData['rot'];
        $mpgVal = $dewaData['mpg'] ?? null;
        $playerPhoto = resolveAsset(['assets/players', 'assets/player', 'assets'], $dewaData['photo'] ?? []);
        if ($playerPhoto === '') {
            $playerPhoto = fallbackTeamPlayerPhoto((string)$pl['full_name'], 'DWU');
        }
        $stats = [
            'ppg' => $dewaData['ppg'],
            'rpg' => $dewaData['rpg'],
            'apg' => $dewaData['apg'],
            'spg' => $dewaData['spg'],
            'bpg' => $dewaData['bpg'],
        ];
    } elseif ($activeCode === 'GOJ' || $activeCode === 'GOJKT' || $activeCode === 'GO JKT') {
        $gojData = getGojOverride($nameLower);
        if ($gojData !== null) {
            $heightVal = $gojData['height'];
            $gpPlayed = $gojData['gp'];
            $isRotating = $gojData['rot'];
            $mpgVal = $gojData['mpg'] ?? null;
            $playerPhoto = resolveAsset(['assets/players', 'assets/player', 'assets'], $gojData['photo'] ?? []);
            $stats = [
                'ppg' => $gojData['ppg'],
                'rpg' => $gojData['rpg'],
                'apg' => $gojData['apg'],
                'spg' => $gojData['spg'],
                'bpg' => $gojData['bpg'],
            ];
        } else {
            $gpPlayed = 12;
            $isRotating = false;
            $stats = buildPositionStats($posStr, $isRotating, $seed);
        }
        if ($playerPhoto === '') {
            $playerPhoto = fallbackTeamPlayerPhoto((string)$pl['full_name'], 'GOJ');
        }
    } elseif ($isHtjTeam) {
        $htjData = getHtjOverride($nameLower);
        if ($htjData !== null) {
            $gpPlayed = $htjData['gp'];
            $isRotating = $htjData['rot'];
            $mpgVal = $htjData['mpg'] ?? null;
            $playerPhoto = resolveAsset(['assets/players', 'assets/player', 'assets'], $htjData['photo'] ?? []);
            $stats = [
                'ppg' => $htjData['ppg'],
                'rpg' => $htjData['rpg'],
                'apg' => $htjData['apg'],
                'spg' => $htjData['spg'],
                'bpg' => $htjData['bpg'],
            ];
        } else {
            $gpPlayed = 8;
            $isRotating = false;
            $stats = buildPositionStats($posStr, $isRotating, $seed);
        }
        if ($playerPhoto === '') {
            $playerPhoto = fallbackTeamPlayerPhoto((string)$pl['full_name'], 'HTJ');
        }
    } elseif ($isSwbTeam) {
        $swbData = getSwbOverride($nameLower, $jerseyRaw);
        if ($swbData !== null) {
            $gpPlayed = $swbData['gp'];
            $isRotating = $swbData['rot'];
            $mpgVal = $swbData['mpg'] ?? null;
            $playerPhoto = resolveAsset(['assets/players', 'assets/player', 'assets/swb', 'assets'], $swbData['photo']);
            $stats = [
                'ppg' => $swbData['ppg'],
                'rpg' => $swbData['rpg'],
                'apg' => $swbData['apg'],
                'spg' => $swbData['spg'],
                'bpg' => $swbData['bpg'],
            ];
        } else {
            $gpPlayed = 0;
            $isRotating = true;
            $mpgVal = 0.0;
            $stats = ['ppg' => 0.0, 'rpg' => 0.0, 'apg' => 0.0, 'spg' => 0.0, 'bpg' => 0.0];
        }
    } elseif ($isClsTeam) {
        $clsData = getClsOverride($nameLower);
        if ($clsData !== null) {
            $gpPlayed = $clsData['gp'];
            $isRotating = $clsData['rot'];
            $mpgVal = $clsData['mpg'] ?? null;
            $playerPhoto = resolveAsset(['assets/players', 'assets/player', 'assets/cls', 'assets'], $clsData['photo'] ?? []);
            $stats = [
                'ppg' => $clsData['ppg'],
                'rpg' => $clsData['rpg'],
                'apg' => $clsData['apg'],
                'spg' => $clsData['spg'],
                'bpg' => $clsData['bpg'],
            ];
        } else {
            $gpPlayed = 11;
            $isRotating = false;
            $stats = buildPositionStats($posStr, $isRotating, $seed);
        }
        if ($playerPhoto === '') {
            $playerPhoto = fallbackTeamPlayerPhoto((string)$pl['full_name'], 'CLS');
        }
    } else {
        $rawCount = count($players);
        if ($rawCount <= 12 || $idx < 10) {
            $gpPlayed = 14;
            $isRotating = false;
        } else {
            $gpPlayed = 14 - (1 + (($idx + $pid) % 4));
            $isRotating = true;
        }
        $stats = buildPositionStats($posStr, $isRotating, $seed);
        $playerPhoto = fallbackTeamPlayerPhoto((string)$pl['full_name'], $activeCode);
    }

    if ($mpgVal === null) {
        $mpgVal = estimateMpg((int)$gpPlayed, (bool)$isRotating, $seed);
    }

    $row = [
        'player_id'     => $pid,
        'full_name'     => $pl['full_name'],
        'jersey_number' => $pl['jersey_number'] ?? '-',
        'position'      => $posStr,
        'height_cm'     => $heightVal,
        'gp'            => $gpPlayed,
        'mpg'           => (float)$mpgVal,
        'is_rotating'   => $isRotating,
        'photo'         => $playerPhoto,
        'ppg'           => $stats['ppg'],
        'rpg'           => $stats['rpg'],
        'apg'           => $stats['apg'],
        'spg'           => $stats['spg'],
        'bpg'           => $stats['bpg'],
    ];
    $rosterRows[] = $row;

    if ($row['ppg'] > $bestPpg['val']) $bestPpg = ['val' => $row['ppg'], 'name' => $pl['full_name'], 'num' => $pl['jersey_number']];
    if ($row['rpg'] > $bestRpg['val']) $bestRpg = ['val' => $row['rpg'], 'name' => $pl['full_name'], 'num' => $pl['jersey_number']];
    if ($row['apg'] > $bestApg['val']) $bestApg = ['val' => $row['apg'], 'name' => $pl['full_name'], 'num' => $pl['jersey_number']];
}

$totalPlayersCount = count($rosterRows);
$currentRosterBack = urlencode('teams.php?team_id=' . $selectedTeamId);

require __DIR__ . '/header.php';
?>

<div class="container">
    <div class="team-nav-bar">
        <?php foreach ($teams as $t):
            $isAct = ((int)$t['team_id'] === $selectedTeamId);
            $tLogo = getTeamLogoPath((string)$t['team_code'], (string)$t['team_name']);
        ?>
            <a href="teams.php?team_id=<?= (int)$t['team_id'] ?>" class="team-nav-chip <?= $isAct ? 'active' : '' ?>">
                <?php if ($tLogo !== ''): ?>
                    <img src="<?= e($tLogo) ?>" alt="<?= e($t['team_code']) ?>">
                <?php endif; ?>
                <div>
                    <strong><?= e($t['team_code']) ?></strong>
                    <span><?= e($t['team_name']) ?></span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($activeTeam):
        $heroLogo = getTeamLogoPath((string)$activeTeam['team_code'], (string)$activeTeam['team_name']);
    ?>
    <section class="team-hero-banner">
        <div class="team-hero-left">
            <div class="team-hero-crest">
                <?php if ($heroLogo !== ''): ?>
                    <img src="<?= e($heroLogo) ?>" alt="<?= e($activeTeam['team_code']) ?>">
                <?php else: ?>
                    <span class="team-pill" style="background: <?= e($activeTeam['primary_color']) ?>"><?= e($activeTeam['team_code']) ?></span>
                <?php endif; ?>
            </div>
            <div>
                <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:6px;">
                    <span class="gold-chip"><?= e($recInfo['rank']) ?></span>
                </div>
                <h1 style="font-size: 1.65rem; font-weight: 900;"><?= e($activeTeam['team_name']) ?></h1>
                <p style="font-size: 0.85rem; color: #cbd5e1; margin-top: 2px;">
                    Kota Asal: <strong><?= e($activeTeam['home_city'] ?: 'Indonesia') ?></strong> • Total Skuad: <strong><?= $totalPlayersCount ?> Pemain Aktif</strong>
                </p>
            </div>
        </div>

        <div class="team-leaders-strip">
            <div class="tl-mini-card">
                <small>POIN TERTINGGI</small>
                <strong><?= number_format($bestPpg['val'], 1) ?> PPG</strong>
                <span>#<?= e($bestPpg['num']) ?> <?= e($bestPpg['name']) ?></span>
            </div>
            <div class="tl-mini-card">
                <small>REBOUND TERTINGGI</small>
                <strong><?= number_format($bestRpg['val'], 1) ?> RPG</strong>
                <span>#<?= e($bestRpg['num']) ?> <?= e($bestRpg['name']) ?></span>
            </div>
            <div class="tl-mini-card">
                <small>ASSIST TERTINGGI</small>
                <strong><?= number_format($bestApg['val'], 1) ?> APG</strong>
                <span>#<?= e($bestApg['num']) ?> <?= e($bestApg['name']) ?></span>
            </div>
        </div>
    </section>

    <div class="card">
        <div class="card-header">
            <div>
                <h2>Daftar Skuad &amp; Rata-Rata Statistik Pemain</h2>
                <p style="font-size: 0.8rem; color: var(--muted); margin-top: 2px;">
                    Total musim reguler 14 laga — statistik disesuaikan dengan posisi bermain dan frekuensi tampil di EPC.
                </p>
            </div>
            <span class="sub-badge">Musim Reguler 14 / 14 Laga</span>
        </div>

        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Pemain</th>
                        <th>Posisi</th>
                        <th class="num">Tinggi</th>
                        <th class="num">Main (GP)</th>
                        <th class="num">MPG</th>
                        <th class="num">PPG</th>
                        <th class="num">RPG</th>
                        <th class="num">APG</th>
                        <th class="num">SPG</th>
                        <th class="num">BPG</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rosterRows as $r):
                        $initials = '';
                        foreach (explode(' ', trim($r['full_name'])) as $part) {
                            if ($part !== '' && strlen($initials) < 2) {
                                $initials .= strtoupper($part[0]);
                            }
                        }
                    ?>
                    <tr>
                        <td><span class="jersey-pill">#<?= e($r['jersey_number']) ?></span></td>
                        <td>
                            <a href="player_profile.php?id=<?= (int)$r['player_id'] ?>&amp;back=<?= $currentRosterBack ?>" class="roster-player-cell">
                                <?php if ($r['photo'] !== ''): ?>
                                    <img src="<?= e($r['photo']) ?>" alt="<?= e($r['full_name']) ?>" class="player-avatar-dot" style="object-fit:cover; object-position:top center;">
                                <?php else: ?>
                                    <span class="player-avatar-dot" style="background: <?= e($activeTeam['primary_color']) ?>"><?= e($initials) ?></span>
                                <?php endif; ?>
                                <strong><?= e($r['full_name']) ?></strong>
                                <?php if ($r['is_rotating']): ?>
                                    <span class="epc-rot-tag">Rotasi</span>
                                <?php endif; ?>
                            </a>
                        </td>
                        <td><span class="pos-chip"><?= e($r['position']) ?></span></td>
                        <td class="num"><?= (int)$r['height_cm'] ?> cm</td>
                        <td class="num"><strong><?= (int)$r['gp'] ?></strong></td>
                        <td class="num"><?= number_format((float)$r['mpg'], 1) ?></td>
                        <td class="num ppg-val"><strong><?= number_format($r['ppg'], 1) ?></strong></td>
                        <td class="num"><?= number_format($r['rpg'], 1) ?></td>
                        <td class="num"><?= number_format($r['apg'], 1) ?></td>
                        <td class="num"><?= number_format($r['spg'], 1) ?></td>
                        <td class="num"><?= number_format($r['bpg'], 1) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/footer.php'; ?>