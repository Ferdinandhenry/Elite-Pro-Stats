<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('e')) {
    function e($val): string {
        return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('getBrandLogo')) {
    function getBrandLogo(): string {
        $folders = ['assets/logo', 'assets/logos', 'assets', 'assets/hero', '.'];
        $keywords = ['epc', 'elite', 'turnamen', 'championship'];
        $allowedExts = ['png', 'jpg', 'jpeg', 'webp', 'avif', 'svg'];

        foreach ($folders as $folder) {
            $dirPath = ($folder === '.') ? __DIR__ : (__DIR__ . '/' . $folder);
            if (!is_dir($dirPath)) {
                continue;
            }
            $files = @scandir($dirPath);
            if (!is_array($files)) {
                continue;
            }
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') {
                    continue;
                }
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowedExts, true)) {
                    continue;
                }
                $lowerName = strtolower($file);
                foreach ($keywords as $kw) {
                    if (strpos($lowerName, $kw) !== false) {
                        $rel = ($folder === '.') ? $file : ($folder . '/' . $file);
                        $abs = __DIR__ . '/' . $rel;
                        $ver = @filemtime($abs) ?: time();
                        return $rel . '?v=' . $ver;
                    }
                }
            }
        }
        return '';
    }
}

if (!function_exists('getHeaderTeamLogo')) {
    function getHeaderTeamLogo(string $teamCode): string {
        $code = strtolower(trim($teamCode));
        $aliasMap = [
            'dwu' => ['dewa logo', 'logo dewa', 'dewa', 'dwu'],
            'cls' => ['cls logo', 'logo cls', 'logo bbm', 'bbm', 'cls'],
            'goj' => ['logo gojkt', 'gojkt logo', 'logo go jkt', 'go jkt', 'goj'],
            'htj' => ['hangtuah logo', 'logo hangtuah', 'hangtuah', 'htj'],
            'mvp' => ['mvp logo', 'logo mvp', 'mvp'],
            'swb' => ['satya wacana logo', 'logo satya wacana', 'logo swb', 'satya wacana', 'swb'],
        ];
        $candidates = $aliasMap[$code] ?? [$code . ' logo', 'logo ' . $code, $code];
        $exts = ['png', 'jpg', 'jpeg', 'webp', 'avif', 'PNG', 'JPG', 'JPEG', 'WEBP', 'AVIF'];
        foreach (['assets/logo', 'assets/logos'] as $folder) {
            foreach ($candidates as $name) {
                foreach ($exts as $ext) {
                    $rel = "{$folder}/{$name}.{$ext}";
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

$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$headerRole  = $_SESSION['role'] ?? 'guest';
$headerName  = $_SESSION['account_name'] ?? 'Pengunjung';
$epcLogoPath = getBrandLogo();

// Susunan Strip Jadwal: Penutup Reguler (Game 13 & 14) -> Playoff (1 Laga per Hari)
$stripMatches = [
    [
        'match_id'     => 1,
        'match_date'   => '2026-12-04 19:00:00',
        'match_status' => 'FINAL',
        'round_label'  => 'GAME 13 • SELESAI',
        'badge_label'  => '',
        'home_code'    => 'DWU',
        'home_score'   => 85,
        'away_code'    => 'HTJ',
        'away_score'   => 71,
    ],
    [
        'match_id'     => 1,
        'match_date'   => '2026-12-05 19:00:00',
        'match_status' => 'FINAL',
        'round_label'  => 'GAME 13 • SELESAI',
        'badge_label'  => '',
        'home_code'    => 'HTJ',
        'home_score'   => 74,
        'away_code'    => 'SWB',
        'away_score'   => 79,
    ],
    [
        'match_id'     => 1,
        'match_date'   => '2026-12-06 19:00:00',
        'match_status' => 'FINAL',
        'round_label'  => 'GAME 13 • SELESAI',
        'badge_label'  => '',
        'home_code'    => 'DWU',
        'home_score'   => 88,
        'away_code'    => 'CLS',
        'away_score'   => 82,
    ],
    [
        'match_id'     => 2,
        'match_date'   => '2026-12-07 19:00:00',
        'match_status' => 'FINAL',
        'round_label'  => 'GAME 14 • SELESAI',
        'badge_label'  => '',
        'home_code'    => 'GOJ',
        'home_score'   => 86,
        'away_code'    => 'CLS',
        'away_score'   => 81,
    ],
    [
        'match_id'     => 3,
        'match_date'   => '2026-12-08 21:00:00',
        'match_status' => 'FINAL',
        'round_label'  => 'GAME 14 • SELESAI',
        'badge_label'  => '',
        'home_code'    => 'MVP',
        'home_score'   => 91,
        'away_code'    => 'SWB',
        'away_score'   => 84,
    ],
    [
        'match_id'     => 4,
        'match_date'   => '2026-12-11 19:00:00',
        'match_status' => 'SCHEDULED',
        'round_label'  => '19:00 WIB',
        'badge_label'  => 'PLAYOFF',
        'home_code'    => 'MVP',
        'home_score'   => null,
        'away_code'    => 'GOJ',
        'away_score'   => null,
    ],
    [
        'match_id'     => 5,
        'match_date'   => '2026-12-13 19:00:00',
        'match_status' => 'SCHEDULED',
        'round_label'  => '19:00 WIB',
        'badge_label'  => 'PLAYOFF',
        'home_code'    => 'DWU',
        'home_score'   => null,
        'away_code'    => 'CLS',
        'away_score'   => null,
    ],
    [
        'match_id'     => 6,
        'match_date'   => '2026-12-15 19:00:00',
        'match_status' => 'SCHEDULED',
        'round_label'  => '19:00 WIB',
        'badge_label'  => 'PLAYOFF G2',
        'home_code'    => 'GOJ',
        'home_score'   => null,
        'away_code'    => 'MVP',
        'away_score'   => null,
    ],
    [
        'match_id'     => 7,
        'match_date'   => '2026-12-17 19:00:00',
        'match_status' => 'SCHEDULED',
        'round_label'  => '19:00 WIB',
        'badge_label'  => 'PLAYOFF G2',
        'home_code'    => 'CLS',
        'home_score'   => null,
        'away_code'    => 'DWU',
        'away_score'   => null,
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Elite Pro Stats — Kejuaraan Pro 2026</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
    <div class="site-topbar">
        <div class="topbar-left">
            <a href="index.php" class="site-brand">
                <?php if ($epcLogoPath !== ''): ?>
                    <img src="<?= e($epcLogoPath) ?>" alt="Logo EPC" class="brand-logo-img" style="width:36px; height:36px; max-width:36px; max-height:36px; object-fit:contain; border-radius:8px; display:block;">
                <?php else: ?>
                    <span class="brand-emblem">EPC</span>
                <?php endif; ?>
                <span>ELITE PRO STATS</span>
            </a>
        </div>

        <nav class="site-nav">
            <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Beranda &amp; Klasemen</a>
            <a href="matches.php" class="<?= $currentPage === 'matches.php' ? 'active' : '' ?>">Jadwal &amp; Tiket</a>
            <a href="teams.php" class="<?= $currentPage === 'teams.php' ? 'active' : '' ?>">Tim &amp; Pemain</a>
            <?php if ($headerRole === 'admin'): ?>
                <a href="admin.php" class="nav-admin-link <?= $currentPage === 'admin.php' ? 'active' : '' ?>">Halaman Admin</a>
            <?php endif; ?>
        </nav>

        <div class="topbar-right">
            <a href="profile.php" class="profile-nav-btn <?= $currentPage === 'profile.php' ? 'active' : '' ?>">
                <span class="profile-avatar-circle"><?= e(strtoupper(substr($headerName, 0, 1))) ?></span>
                <span><?= e($headerName) ?></span>
                <small><?= $headerRole === 'admin' ? 'ADMIN' : 'PROFIL' ?></small>
            </a>
        </div>
    </div>

    <?php if (!empty($stripMatches)): ?>
    <div class="top-score-strip">
        <?php foreach ($stripMatches as $sm):
            $isFin     = ($sm['match_status'] === 'FINAL');
            $hLogo     = getHeaderTeamLogo($sm['home_code']);
            $aLogo     = getHeaderTeamLogo($sm['away_code']);
            $hWin      = $isFin && ((int)$sm['home_score'] > (int)$sm['away_score']);
            $aWin      = $isFin && ((int)$sm['away_score'] > (int)$sm['home_score']);
            $dayStr    = !empty($sm['match_date']) ? strtoupper(date('D', strtotime($sm['match_date']))) : 'EPC';
            $monStr    = !empty($sm['match_date']) ? strtoupper(date('M', strtotime($sm['match_date']))) : '';
            $numStr    = !empty($sm['match_date']) ? date('d', strtotime($sm['match_date'])) : '';
            $boxTarget = 'boxscore.php?match_id=' . (int)$sm['match_id'] . '#boxscore-stats';
        ?>
        <div class="strip-game-card">
            <div class="strip-date-col">
                <span><?= e($dayStr) ?></span>
                <span><?= e($monStr) ?></span>
                <strong><?= e($numStr) ?></strong>
            </div>
            <div class="strip-body-col">
                <div class="strip-status-row">
                    <span><?= e($sm['round_label']) ?></span>
                    <?php if (!empty($sm['badge_label'])): ?><span class="strip-next-tag"><?= e($sm['badge_label']) ?></span><?php endif; ?>
                </div>
                <div class="strip-team-line <?= $hWin ? 'win' : '' ?>">
                    <span>
                        <?php if ($hLogo !== ''): ?><img src="<?= e($hLogo) ?>" alt="" style="width:15px; height:15px; object-fit:contain; vertical-align:middle; margin-right:4px;"><?php endif; ?>
                        <?= e($sm['home_code']) ?>
                    </span>
                    <span><?= $isFin ? (int)$sm['home_score'] : '-' ?></span>
                </div>
                <div class="strip-team-line <?= $aWin ? 'win' : '' ?>">
                    <span>
                        <?php if ($aLogo !== ''): ?><img src="<?= e($aLogo) ?>" alt="" style="width:15px; height:15px; object-fit:contain; vertical-align:middle; margin-right:4px;"><?php endif; ?>
                        <?= e($sm['away_code']) ?>
                    </span>
                    <span><?= $isFin ? (int)$sm['away_score'] : '-' ?></span>
                </div>
                <a href="<?= e($boxTarget) ?>" class="strip-box-link">Lihat Statistik</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</header>