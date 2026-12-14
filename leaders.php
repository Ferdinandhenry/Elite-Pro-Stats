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

$category = strtolower(trim((string)($_GET['cat'] ?? 'ppg')));
$allowedCats = [
    'ppg' => ['label' => 'Points Per Game (PPG)', 'col' => 'ppg', 'unit' => 'PPG', 'dec' => 1],
    'rpg' => ['label' => 'Rebounds Per Game (RPG)', 'col' => 'rpg', 'unit' => 'RPG', 'dec' => 1],
    'apg' => ['label' => 'Assists Per Game (APG)', 'col' => 'apg', 'unit' => 'APG', 'dec' => 1],
    'spg' => ['label' => 'Steals Per Game (SPG)', 'col' => 'spg', 'unit' => 'SPG', 'dec' => 1],
    'bpg' => ['label' => 'Blocks Per Game (BPG)', 'col' => 'bpg', 'unit' => 'BPG', 'dec' => 1],
    'eff' => ['label' => 'Efficiency (EFF)', 'col' => 'eff', 'unit' => 'EFF', 'dec' => 0],
];
if (!isset($allowedCats[$category])) {
    $category = 'ppg';
}
$activeCat = $allowedCats[$category];

$leaders = [];
try {
    $sql = "
        SELECT
            p.player_id,
            p.full_name,
            p.jersey_number,
            p.position,
            t.team_id,
            t.team_code,
            t.team_name,
            COUNT(s.stat_id) AS gp,
            ROUND(COALESCE(AVG(s.points), 0), 1) AS ppg,
            ROUND(COALESCE(AVG(s.rebounds), 0), 1) AS rpg,
            ROUND(COALESCE(AVG(s.assists), 0), 1) AS apg,
            ROUND(COALESCE(AVG(s.steals), 0), 1) AS spg,
            ROUND(COALESCE(AVG(s.blocks), 0), 1) AS bpg,
            ROUND(COALESCE(SUM(s.points + s.rebounds + s.assists + s.steals + s.blocks), 0), 0) AS eff
        FROM players p
        JOIN teams t ON p.team_id = t.team_id
        LEFT JOIN player_match_stats s ON p.player_id = s.player_id
        GROUP BY p.player_id, p.full_name, p.jersey_number, p.position, t.team_id, t.team_code, t.team_name
        ORDER BY {$activeCat['col']} DESC, p.full_name ASC
        LIMIT 25
    ";
    $leaders = $pdo->query($sql)->fetchAll();
} catch (Throwable $ex) {
    try {
        $stmtFallback = $pdo->query("
            SELECT p.player_id, p.full_name, p.jersey_number, p.position,
                   t.team_id, t.team_code, t.team_name,
                   0 AS gp, 0.0 AS ppg, 0.0 AS rpg, 0.0 AS apg, 0.0 AS spg, 0.0 AS bpg, 0 AS eff
            FROM players p
            JOIN teams t ON p.team_id = t.team_id
            ORDER BY p.full_name ASC
            LIMIT 25
        ");
        $leaders = $stmtFallback->fetchAll();
    } catch (Throwable $ex2) {
        $leaders = [];
    }
}

require __DIR__ . '/header.php';
?>

<style>
.leaders-wrap { margin-bottom: 24px; }
.leaders-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
.leaders-tab {
    padding: 7px 14px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #0f172a;
    font-size: 0.8rem;
    font-weight: 800;
    text-decoration: none;
}
.leaders-tab.active {
    background: #0d111a;
    color: #ffffff;
    border-color: #0d111a;
}
.rank-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 26px;
    height: 26px;
    border-radius: 999px;
    font-weight: 900;
    font-size: 0.8rem;
    background: #e2e8f0;
    color: #0f172a;
}
.rank-badge.top1 { background: #f5c542; color: #0f172a; }
.rank-badge.top2 { background: #cbd5e1; color: #0f172a; }
.rank-badge.top3 { background: #fed7aa; color: #7c2d12; }
</style>

<div class="container leaders-wrap">
    <div class="card">
        <div class="card-header">
            <div>
                <h1>Pemimpin Statistik</h1>
                <p style="font-size: 0.82rem; color: var(--muted); margin-top: 2px;">
                    Peringkat pemain teratas berdasarkan kategori — <?= e($activeCat['label']) ?>.
                </p>
            </div>
            <span class="sub-badge">EPC 2026 &bull; Stat Leaders</span>
        </div>

        <div class="leaders-tabs">
            <?php foreach ($allowedCats as $key => $meta): ?>
                <a href="leaders.php?cat=<?= e($key) ?>" class="leaders-tab <?= $category === $key ? 'active' : '' ?>">
                    <?= strtoupper(e($key)) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Pemain</th>
                        <th>Tim</th>
                        <th>Pos</th>
                        <th class="num">GP</th>
                        <th class="num">PPG</th>
                        <th class="num">RPG</th>
                        <th class="num">APG</th>
                        <th class="num">SPG</th>
                        <th class="num">BPG</th>
                        <th class="num">EFF</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($leaders)): ?>
                        <tr>
                            <td colspan="11" style="text-align:center; padding: 20px; color: var(--muted);">
                                Belum ada data statistik pemain yang tersedia.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($leaders as $idx => $row):
                            $rank = $idx + 1;
                            $rankClass = $rank === 1 ? 'top1' : ($rank === 2 ? 'top2' : ($rank === 3 ? 'top3' : ''));
                        ?>
                        <tr>
                            <td><span class="rank-badge <?= $rankClass ?>"><?= $rank ?></span></td>
                            <td>
                                <a href="player_profile.php?id=<?= (int)$row['player_id'] ?>&amp;back=leaders.php" class="team-link">
                                    <strong><?= e($row['full_name']) ?></strong>
                                </a>
                            </td>
                            <td>
                                <a href="teams.php?team_id=<?= (int)$row['team_id'] ?>" class="team-link">
                                    <?= e($row['team_code']) ?>
                                </a>
                            </td>
                            <td><?= e($row['position'] ?: '-') ?></td>
                            <td class="num"><?= (int)$row['gp'] ?></td>
                            <td class="num"><?= number_format((float)$row['ppg'], 1) ?></td>
                            <td class="num"><?= number_format((float)$row['rpg'], 1) ?></td>
                            <td class="num"><?= number_format((float)$row['apg'], 1) ?></td>
                            <td class="num"><?= number_format((float)$row['spg'], 1) ?></td>
                            <td class="num"><?= number_format((float)$row['bpg'], 1) ?></td>
                            <td class="num"><strong><?= (int)$row['eff'] ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>