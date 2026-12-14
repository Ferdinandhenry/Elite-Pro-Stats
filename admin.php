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

$epcLogo = resolveAsset(
    ['assets/logo', 'assets/logos', 'assets'],
    ['epc logo', 'logo epc', 'epc', 'epc_logo', 'logo_epc', 'elite pro', 'logo']
);

if (isset($_GET['logout'])) {
    unset($_SESSION['role'], $_SESSION['account_name'], $_SESSION['account_email']);
    header('Location: admin.php');
    exit;
}

$msgOk  = '';
$msgErr = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login_direct'])) {
    $u = trim($_POST['u'] ?? '');
    $p = trim($_POST['p'] ?? '');
    if (($u === 'admin' && $p === 'admin123') || ($u === 'admin_epc' && $p === 'admin123')) {
        $_SESSION['role']          = 'admin';
        $_SESSION['account_name']  = 'Admin Liga EPC';
        $_SESSION['account_email'] = 'admin@eliteprostats.id';
    } else {
        $msgErr = 'Akses ditolak. Gunakan username: admin dan sandi: admin123.';
    }
}

$isAdmin   = (($_SESSION['role'] ?? 'guest') === 'admin');
$adminName = $_SESSION['account_name'] ?? 'Admin Liga EPC';

$allowedTabs = ['overview', 'matches', 'boxscore', 'players', 'tickets'];
$activeTab   = $_GET['tab'] ?? ($_POST['active_tab'] ?? 'overview');
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'overview';
}

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // 1. Update Skor & Status Pertandingan
    if ($action === 'update_match') {
        $activeTab = 'matches';
        $mId = (int)($_POST['match_id'] ?? 0);
        $hs  = max(0, (int)($_POST['home_score'] ?? 0));
        $as  = max(0, (int)($_POST['away_score'] ?? 0));
        $st  = in_array($_POST['match_status'] ?? 'FINAL', ['SCHEDULED', 'LIVE', 'FINAL'], true) ? $_POST['match_status'] : 'FINAL';
        if ($mId > 0) {
            try {
                $stmt = $pdo->prepare("UPDATE matches SET home_score = :hs, away_score = :as, match_status = :st WHERE match_id = :id");
                $stmt->execute([':hs' => $hs, ':as' => $as, ':st' => $st, ':id' => $mId]);
                $msgOk = "Skor pertandingan #{$mId} diperbarui menjadi {$hs} - {$as} ({$st}).";
            } catch (Throwable $ex) {
                $msgErr = "Gagal memperbarui skor: " . $ex->getMessage();
            }
        }
    }

    // 2. Tambah Jadwal Pertandingan Baru
    if ($action === 'add_match') {
        $activeTab = 'matches';
        $hTeam = (int)($_POST['home_team_id'] ?? 0);
        $aTeam = (int)($_POST['away_team_id'] ?? 0);
        $vId   = (int)($_POST['venue_id'] ?? 1);
        $mDate = trim($_POST['match_date'] ?? date('Y-m-d 19:00:00'));
        if ($hTeam > 0 && $aTeam > 0 && $hTeam !== $aTeam) {
            try {
                $tRow = $pdo->query("SELECT tournament_id FROM tournaments LIMIT 1")->fetch();
                $ins = $pdo->prepare("
                    INSERT INTO matches (tournament_id, venue_id, recorded_by, home_team_id, away_team_id, match_date, home_score, away_score, match_status)
                    VALUES (:tid, :vid, :rec, :ht, :at, :dt, 0, 0, 'SCHEDULED')
                ");
                $ins->execute([
                    ':tid' => (int)($tRow['tournament_id'] ?? 1),
                    ':vid' => $vId > 0 ? $vId : 1,
                    ':rec' => 1,
                    ':ht'  => $hTeam,
                    ':at'  => $aTeam,
                    ':dt'  => str_replace('T', ' ', $mDate),
                ]);
                $msgOk = "Jadwal pertandingan baru berhasil ditambahkan ke kalender liga.";
            } catch (Throwable $ex) {
                $msgErr = "Gagal menambah jadwal: " . $ex->getMessage();
            }
        } else {
            $msgErr = "Tim kandang dan tim tamu harus berbeda.";
        }
    }

    // 3. Input / Update Box Score Pemain
    if ($action === 'save_boxscore') {
        $activeTab = 'boxscore';
        $mId     = (int)($_POST['box_match_id'] ?? 0);
        $pId     = (int)($_POST['box_player_id'] ?? 0);
        $pts     = max(0, (int)($_POST['pts'] ?? 0));
        $reb     = max(0, (int)($_POST['reb'] ?? 0));
        $ast     = max(0, (int)($_POST['ast'] ?? 0));
        $stl     = max(0, (int)($_POST['stl'] ?? 0));
        $blk     = max(0, (int)($_POST['blk'] ?? 0));
        $rawMins = trim((string)($_POST['mins'] ?? '25:00'));
        $mins    = ctype_digit($rawMins) ? ($rawMins . ':00') : ($rawMins !== '' ? $rawMins : '00:00');

        if ($mId > 0 && $pId > 0) {
            try {
                $chk = $pdo->prepare("SELECT stat_id FROM player_match_stats WHERE match_id = :mid AND player_id = :pid LIMIT 1");
                $chk->execute([':mid' => $mId, ':pid' => $pId]);
                $ex = $chk->fetch();
                if ($ex) {
                    $upd = $pdo->prepare("
                        UPDATE player_match_stats
                        SET points = :pts, rebounds = :reb, assists = :ast, steals = :stl, blocks = :blk, minutes_played = :mins
                        WHERE stat_id = :sid
                    ");
                    $upd->execute([':pts' => $pts, ':reb' => $reb, ':ast' => $ast, ':stl' => $stl, ':blk' => $blk, ':mins' => $mins, ':sid' => $ex['stat_id']]);
                } else {
                    $ins = $pdo->prepare("
                        INSERT INTO player_match_stats (match_id, player_id, points, rebounds, assists, steals, blocks, minutes_played)
                        VALUES (:mid, :pid, :pts, :reb, :ast, :stl, :blk, :mins)
                    ");
                    $ins->execute([':mid' => $mId, ':pid' => $pId, ':pts' => $pts, ':reb' => $reb, ':ast' => $ast, ':stl' => $stl, ':blk' => $blk, ':mins' => $mins]);
                }
                $msgOk = "Statistik Box Score pemain #{$pId} pada laga #{$mId} berhasil disimpan.";
            } catch (Throwable $ex) {
                $msgErr = "Gagal menyimpan box score: " . $ex->getMessage();
            }
        }
    }

    // 4. Hapus Baris Box Score
    if ($action === 'delete_boxscore') {
        $activeTab = 'boxscore';
        $statId = (int)($_POST['delete_stat_id'] ?? 0);
        if ($statId > 0) {
            try {
                $pdo->prepare("DELETE FROM player_match_stats WHERE stat_id = :sid")->execute([':sid' => $statId]);
                $msgOk = "Catatan box score #{$statId} berhasil dihapus.";
            } catch (Throwable $ex) {
                $msgErr = "Gagal menghapus catatan box score.";
            }
        }
    }

    // 5. Tambah atau Edit Pemain
    if ($action === 'save_player') {
        $activeTab = 'players';
        $editId = (int)($_POST['edit_player_id'] ?? 0);
        $tId    = (int)($_POST['team_id'] ?? 0);
        $pName  = trim($_POST['full_name'] ?? '');
        $jNo    = max(0, min(99, (int)($_POST['jersey_number'] ?? 0)));
        $pos    = trim($_POST['position'] ?? 'G');
        $hCm    = max(150, min(230, (int)($_POST['height_cm'] ?? 182)));

        if ($tId > 0 && $pName !== '') {
            try {
                if ($editId > 0) {
                    $upd = $pdo->prepare("
                        UPDATE players
                        SET team_id = :tid, full_name = :fn, jersey_number = :jn, position = :pos, height_cm = :hcm
                        WHERE player_id = :pid
                    ");
                    $upd->execute([':tid' => $tId, ':fn' => $pName, ':jn' => $jNo, ':pos' => $pos, ':hcm' => $hCm, ':pid' => $editId]);
                    $msgOk = "Data pemain '{$pName}' (#{$jNo}) berhasil diperbarui.";
                } else {
                    $ins = $pdo->prepare("
                        INSERT INTO players (team_id, full_name, jersey_number, position, height_cm)
                        VALUES (:tid, :fn, :jn, :pos, :hcm)
                    ");
                    $ins->execute([':tid' => $tId, ':fn' => $pName, ':jn' => $jNo, ':pos' => $pos, ':hcm' => $hCm]);
                    $msgOk = "Pemain baru '{$pName}' (#{$jNo}) berhasil didaftarkan.";
                }
            } catch (Throwable $ex) {
                $msgErr = "Gagal menyimpan data pemain: " . $ex->getMessage();
            }
        }
    }

    // 6. Hapus Pemain
    if ($action === 'delete_player') {
        $activeTab = 'players';
        $delId = (int)($_POST['delete_player_id'] ?? 0);
        if ($delId > 0) {
            try {
                $pdo->prepare("DELETE FROM player_match_stats WHERE player_id = :pid")->execute([':pid' => $delId]);
                $pdo->prepare("DELETE FROM players WHERE player_id = :pid")->execute([':pid' => $delId]);
                $msgOk = "Pemain #{$delId} beserta statistik terkait telah dihapus.";
            } catch (Throwable $ex) {
                $msgErr = "Gagal menghapus pemain.";
            }
        }
    }
}

$teams   = $pdo->query("SELECT * FROM teams ORDER BY team_id ASC")->fetchAll();
$matches = $pdo->query("
    SELECT m.*, ht.team_code AS home_code, ht.team_name AS home_name,
           at.team_code AS away_code, at.team_name AS away_name
    FROM matches m
    JOIN teams ht ON m.home_team_id = ht.team_id
    JOIN teams at ON m.away_team_id = at.team_id
    ORDER BY m.match_date ASC, m.match_id ASC
")->fetchAll();
$players = $pdo->query("
    SELECT p.*, t.team_code, t.team_name
    FROM players p
    JOIN teams t ON p.team_id = t.team_id
    ORDER BY t.team_code ASC, p.jersey_number ASC
")->fetchAll();

$venues = [];
$usersList = [];
$recentStats = [];
try {
    $venues = $pdo->query("SELECT * FROM venues ORDER BY 1 ASC")->fetchAll();
} catch (Throwable $ex) {}
try {
    $usersList = $pdo->query("SELECT user_id, username, full_name, role, created_at FROM users WHERE role = 'admin' ORDER BY user_id ASC")->fetchAll();
} catch (Throwable $ex) {}
try {
    $recentStats = $pdo->query("
        SELECT s.stat_id, s.match_id, s.minutes_played, s.points, s.rebounds, s.assists, s.steals, s.blocks,
               p.full_name, p.jersey_number, t.team_code,
               ht.team_code AS home_code, at.team_code AS away_code
        FROM player_match_stats s
        JOIN players p ON s.player_id = p.player_id
        JOIN teams t ON p.team_id = t.team_id
        JOIN matches m ON s.match_id = m.match_id
        JOIN teams ht ON m.home_team_id = ht.team_id
        JOIN teams at ON m.away_team_id = at.team_id
        ORDER BY s.stat_id DESC
        LIMIT 30
    ")->fetchAll();
} catch (Throwable $ex) {}

$finalMatches     = array_filter($matches, fn($m) => ($m['match_status'] ?? '') === 'FINAL');
$scheduledMatches = array_filter($matches, fn($m) => ($m['match_status'] ?? '') !== 'FINAL');
$ticketOrders     = $_SESSION['ticket_orders'] ?? [];
$totalRevenue     = array_sum(array_column($ticketOrders, 'total'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EPC Admin — Hooper Stats</title>
    <style>
        :root {
            --sidebar-bg: #12151c;
            --sidebar-border: rgba(255, 255, 255, 0.08);
            --workspace-bg: #f5f5f4;
            --card-bg: #ffffff;
            --border-light: #e7e5e4;
            --border-input: #d6d3d1;
            --text-dark: #18181b;
            --text-body: #3f3f46;
            --text-muted: #71717a;
            --gold: #d97706;
            --gold-bright: #f59e0b;
            --charcoal: #18181b;
            --green: #059669;
            --red: #dc2626;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            background: var(--workspace-bg);
            color: var(--text-dark);
            min-height: 100vh;
            line-height: 1.5;
        }

        a { color: inherit; text-decoration: none; }

        /* LOGIN SCREEN */
        .ops-login-wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: linear-gradient(135deg, #12151c 0%, #1c1917 48%, #e7e5e4 100%);
        }
        .ops-login-box {
            width: 100%;
            max-width: 430px;
            background: #ffffff;
            border: 1px solid var(--border-light);
            border-radius: 18px;
            padding: 32px;
            box-shadow: 0 24px 50px rgba(24, 24, 27, 0.22);
        }
        .ops-login-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 14px;
        }
        .ops-login-logo {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            background: #12151c;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }
        .ops-login-logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .ops-badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }

        /* APP SHELL: CHARCOAL LEFT SIDEBAR + WARM OFF-WHITE WORKSPACE */
        .ops-layout {
            display: grid;
            grid-template-columns: 265px 1fr;
            min-height: 100vh;
        }

        .ops-sidebar {
            background: var(--sidebar-bg);
            border-right: 1px solid var(--sidebar-border);
            padding: 22px 16px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: sticky;
            top: 0;
            height: 100vh;
            color: #fafaf9;
        }

        .ops-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 4px 8px 20px 8px;
            border-bottom: 1px solid var(--sidebar-border);
            margin-bottom: 18px;
        }
        .ops-brand-logo {
            width: 44px;
            height: 44px;
            border-radius: 11px;
            background: #12151c;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
            border: 1px solid rgba(255, 255, 255, 0.14);
        }
        .ops-brand-logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .ops-brand-fallback {
            font-size: 0.85rem;
            font-weight: 950;
            color: var(--gold-bright);
            letter-spacing: 0.02em;
        }
        .ops-brand h1 {
            font-size: 0.98rem;
            font-weight: 900;
            letter-spacing: 0.03em;
            color: #ffffff;
            line-height: 1.15;
        }
        .ops-brand span {
            display: block;
            font-size: 0.76rem;
            font-weight: 600;
            color: #a1a1aa;
            margin-top: 2px;
        }

        .ops-nav-label {
            font-size: 0.68rem;
            font-weight: 800;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #71717a;
            padding: 0 12px;
            margin-bottom: 8px;
        }
        .ops-nav {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .ops-nav-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 0.88rem;
            font-weight: 600;
            color: #a1a1aa;
            transition: all 0.18s ease;
        }
        .ops-nav-item:hover {
            background: rgba(255, 255, 255, 0.06);
            color: #ffffff;
        }
        .ops-nav-item.active {
            background: linear-gradient(90deg, rgba(245, 158, 11, 0.22), rgba(245, 158, 11, 0.06));
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.34);
            font-weight: 700;
        }
        .ops-nav-count {
            font-size: 0.72rem;
            padding: 2px 8px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.08);
            color: #e4e4e7;
        }

        .ops-sidebar-footer {
            border-top: 1px solid var(--sidebar-border);
            padding-top: 14px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .ops-side-btn-public {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 9px 14px;
            border-radius: 9px;
            font-size: 0.83rem;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.08);
            color: #fafaf9;
            border: 1px solid rgba(255, 255, 255, 0.14);
            transition: background 0.15s ease;
        }
        .ops-side-btn-public:hover {
            background: rgba(255, 255, 255, 0.14);
        }
        .ops-side-btn-logout {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 9px 14px;
            border-radius: 9px;
            font-size: 0.83rem;
            font-weight: 700;
            background: rgba(239, 68, 68, 0.16);
            color: #fca5a5;
            border: 1px solid rgba(239, 68, 68, 0.32);
            transition: background 0.15s ease;
        }
        .ops-side-btn-logout:hover {
            background: rgba(239, 68, 68, 0.25);
        }

        /* RIGHT WORKSPACE (WARM OFF-WHITE) */
        .ops-main {
            display: flex;
            flex-direction: column;
            min-width: 0;
            background: var(--workspace-bg);
            color: var(--text-dark);
        }
        .ops-topbar {
            height: 64px;
            padding: 0 28px;
            border-bottom: 1px solid var(--border-light);
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 20;
            box-shadow: 0 1px 3px rgba(24, 24, 27, 0.03);
        }
        .ops-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 12px;
            border-radius: 999px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            font-size: 0.78rem;
            font-weight: 700;
            color: #065f46;
        }
        .ops-status-pill::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: #10b981;
        }

        .ops-content {
            padding: 26px 28px 48px 28px;
            max-width: 1360px;
            width: 100%;
            margin: 0 auto;
        }

        /* ALERTS */
        .ops-alert {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 0.86rem;
            font-weight: 600;
            margin-bottom: 18px;
        }
        .ops-alert-ok {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }
        .ops-alert-err {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        /* KPI CARDS */
        .ops-kpi-row {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 22px;
        }
        .ops-kpi-card {
            background: var(--card-bg);
            border: 1px solid var(--border-light);
            border-radius: 14px;
            padding: 18px 20px;
            box-shadow: 0 2px 6px rgba(24, 24, 27, 0.04);
        }
        .ops-kpi-card span {
            display: block;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            color: var(--text-muted);
        }
        .ops-kpi-card strong {
            display: block;
            font-size: 1.85rem;
            font-weight: 900;
            margin-top: 4px;
            color: var(--text-dark);
        }
        .ops-kpi-card small {
            display: block;
            font-size: 0.76rem;
            color: var(--text-muted);
            margin-top: 2px;
        }

        /* PANELS & FORMS */
        .ops-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 20px;
        }
        .ops-panel {
            background: var(--card-bg);
            border: 1px solid var(--border-light);
            border-radius: 14px;
            padding: 20px 22px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(24, 24, 27, 0.04);
        }
        .ops-panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            padding-bottom: 14px;
            margin-bottom: 16px;
            border-bottom: 1px solid var(--border-light);
        }
        .ops-panel-head h2 {
            font-size: 1.02rem;
            font-weight: 800;
            color: var(--text-dark);
        }
        .ops-chip {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
            background: #f5f5f4;
            border: 1px solid var(--border-light);
            color: var(--text-body);
        }

        .ops-form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 12px;
        }
        .ops-field {
            margin-bottom: 12px;
        }
        .ops-field label {
            display: block;
            font-size: 0.76rem;
            font-weight: 700;
            color: var(--text-body);
            margin-bottom: 5px;
        }
        .ops-field input,
        .ops-field select,
        .ops-filter-input {
            width: 100%;
            padding: 9px 12px;
            border-radius: 9px;
            border: 1px solid var(--border-input);
            background: #ffffff;
            color: var(--text-dark);
            font-size: 0.88rem;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .ops-field input:focus,
        .ops-field select:focus,
        .ops-filter-input:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.14);
        }

        /* BUTTONS (CHARCOAL & CHAMPIONSHIP GOLD) */
        .ops-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 9px 16px;
            border-radius: 9px;
            font-size: 0.84rem;
            font-weight: 700;
            border: none;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .ops-btn-gold {
            background: var(--charcoal);
            color: #ffffff;
        }
        .ops-btn-gold:hover {
            background: #27272a;
        }
        .ops-btn-blue {
            background: var(--gold);
            color: #ffffff;
        }
        .ops-btn-blue:hover {
            background: #b45309;
        }
        .ops-btn-ghost {
            background: #fafaf9;
            color: var(--text-dark);
            border: 1px solid var(--border-input);
        }
        .ops-btn-ghost:hover {
            background: #f5f5f4;
        }
        .ops-btn-danger {
            background: #fef2f2;
            color: var(--red);
            border: 1px solid #fecaca;
            padding: 5px 10px;
            font-size: 0.75rem;
        }
        .ops-btn-danger:hover {
            background: #fee2e2;
        }
        .ops-btn-sm {
            padding: 5px 10px;
            font-size: 0.75rem;
        }

        .ops-player-link {
            color: var(--text-dark);
            font-weight: 700;
            text-decoration: underline;
            text-decoration-color: var(--gold);
            text-underline-offset: 3px;
            transition: color 0.15s ease;
        }
        .ops-player-link:hover {
            color: var(--gold);
        }

        /* TABLES */
        .ops-table-wrap { overflow-x: auto; }
        table.ops-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
        }
        .ops-table th {
            text-align: left;
            padding: 10px 12px;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--text-muted);
            background: #fafaf9;
            border-bottom: 1px solid var(--border-light);
        }
        .ops-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #f5f5f4;
            color: var(--text-dark);
        }
        .ops-table tr:hover td {
            background: #fafaf9;
        }
        .num { text-align: right !important; }

        .st-pill {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 800;
        }
        .st-FINAL { background: #dcfce7; color: #166534; }
        .st-LIVE { background: #fee2e2; color: #991b1b; }
        .st-SCHEDULED { background: #fef3c7; color: #92400e; }

        @media (max-width: 980px) {
            .ops-layout { grid-template-columns: 1fr; }
            .ops-sidebar { position: static; height: auto; }
            .ops-kpi-row { grid-template-columns: repeat(2, 1fr); }
            .ops-grid-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php if (!$isAdmin): ?>
    <div class="ops-login-wrap">
        <div class="ops-login-box">
            <div class="ops-login-header">
                <div class="ops-login-logo">
                    <?php if ($epcLogo !== ''): ?>
                        <img src="<?= e($epcLogo) ?>" alt="EPC Logo">
                    <?php else: ?>
                        <span style="color:#f59e0b; font-weight:950; font-size:0.85rem;">EPC</span>
                    <?php endif; ?>
                </div>
                <div>
                    <span class="ops-badge">EPC ADMIN &bull; HOOPER STATS</span>
                    <h2 style="font-size:1.25rem; font-weight:900; color:#18181b; margin-top:4px;">Login Administrator</h2>
                </div>
            </div>
            <p style="font-size:0.84rem; color:#71717a; margin-bottom:18px;">
                Masuk ke panel pengelolaan pertandingan, skor, box score, dan data roster pemain.
            </p>
            <?php if ($msgErr !== ''): ?>
                <div class="ops-alert ops-alert-err"><?= e($msgErr) ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="admin_login_direct" value="1">
                <div class="ops-field">
                    <label>Username Operator</label>
                    <input type="text" name="u" value="admin" required>
                </div>
                <div class="ops-field">
                    <label>Kata Sandi</label>
                    <input type="password" name="p" value="admin123" required>
                </div>
                <button type="submit" class="ops-btn ops-btn-gold" style="width:100%; margin-top:6px;">Masuk ke Panel Admin</button>
            </form>
            <div style="margin-top:16px; text-align:center;">
                <a href="index.php" style="font-size:0.8rem; color:#71717a; font-weight:600;">&larr; Kembali ke Halaman Publik</a>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="ops-layout">
        <!-- SIDEBAR CHARCOAL KHUSUS ADMIN -->
        <aside class="ops-sidebar">
            <div>
                <div class="ops-brand">
                    <div class="ops-brand-logo">
                        <?php if ($epcLogo !== ''): ?>
                            <img src="<?= e($epcLogo) ?>" alt="EPC Logo">
                        <?php else: ?>
                            <span class="ops-brand-fallback">EPC</span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h1>EPC ADMIN</h1>
                        <span>Hooper Stats</span>
                    </div>
                </div>

                <div class="ops-nav-label">Menu Operasional</div>
                <nav class="ops-nav">
                    <a href="admin.php?tab=overview" class="ops-nav-item <?= $activeTab === 'overview' ? 'active' : '' ?>">
                        <span>Dashboard Liga</span>
                    </a>
                    <a href="admin.php?tab=matches" class="ops-nav-item <?= $activeTab === 'matches' ? 'active' : '' ?>">
                        <span>Jadwal &amp; Skor</span>
                        <span class="ops-nav-count"><?= count($matches) ?></span>
                    </a>
                    <a href="admin.php?tab=boxscore" class="ops-nav-item <?= $activeTab === 'boxscore' ? 'active' : '' ?>">
                        <span>Input Box Score</span>
                        <span class="ops-nav-count"><?= count($recentStats) ?></span>
                    </a>
                    <a href="admin.php?tab=players" class="ops-nav-item <?= $activeTab === 'players' ? 'active' : '' ?>">
                        <span>Roster Pemain</span>
                        <span class="ops-nav-count"><?= count($players) ?></span>
                    </a>
                    <a href="admin.php?tab=tickets" class="ops-nav-item <?= $activeTab === 'tickets' ? 'active' : '' ?>">
                        <span>Tiket &amp; Master</span>
                        <span class="ops-nav-count"><?= count($ticketOrders) ?></span>
                    </a>
                </nav>
            </div>

            <div class="ops-sidebar-footer">
                <a href="index.php" target="_blank" class="ops-side-btn-public">Buka Web Publik &#8599;</a>
                <a href="admin.php?logout=1" class="ops-side-btn-logout">Keluar (Logout)</a>
            </div>
        </aside>

        <!-- AREA KERJA WARM OFF-WHITE -->
        <main class="ops-main">
            <header class="ops-topbar">
                <div>
                    <strong style="font-size:0.98rem; color:#18181b;">Elite Pro Championship 2026</strong>
                    <span style="font-size:0.8rem; color:#71717a; margin-left:10px;">Operator: <?= e($adminName) ?></span>
                </div>
                <span class="ops-status-pill">Sistem Aktif</span>
            </header>

            <div class="ops-content">
                <?php if ($msgOk !== ''): ?>
                    <div class="ops-alert ops-alert-ok"><?= e($msgOk) ?></div>
                <?php endif; ?>
                <?php if ($msgErr !== ''): ?>
                    <div class="ops-alert ops-alert-err"><?= e($msgErr) ?></div>
                <?php endif; ?>

                <!-- KPI SUMMARY -->
                <div class="ops-kpi-row">
                    <div class="ops-kpi-card">
                        <span>Total Tim Peserta</span>
                        <strong><?= count($teams) ?></strong>
                        <small>Klub aktif musim reguler</small>
                    </div>
                    <div class="ops-kpi-card">
                        <span>Total Pemain Roster</span>
                        <strong><?= count($players) ?></strong>
                        <small>Terdaftar di sistem</small>
                    </div>
                    <div class="ops-kpi-card">
                        <span>Status Pertandingan</span>
                        <strong><?= count($finalMatches) ?> / <?= count($matches) ?></strong>
                        <small><?= count($scheduledMatches) ?> laga belum dimainkan</small>
                    </div>
                    <div class="ops-kpi-card">
                        <span>Tiket Terjual</span>
                        <strong><?= count($ticketOrders) ?></strong>
                        <small>Rp <?= e(number_format((int)$totalRevenue, 0, ',', '.')) ?></small>
                    </div>
                </div>

                <?php if ($activeTab === 'overview'): ?>
                    <div class="ops-grid-2">
                        <div class="ops-panel">
                            <div class="ops-panel-head">
                                <h2>Jadwal Terdekat (Menunggu Skor)</h2>
                                <a href="admin.php?tab=matches" class="ops-btn ops-btn-gold ops-btn-sm">Kelola Semua Laga</a>
                            </div>
                            <div class="ops-table-wrap">
                                <table class="ops-table">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Pertandingan</th>
                                            <th>Waktu</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_slice($scheduledMatches ?: $matches, 0, 6) as $m): ?>
                                            <tr>
                                                <td>#<?= (int)$m['match_id'] ?></td>
                                                <td><strong><?= e($m['home_code']) ?></strong> vs <strong><?= e($m['away_code']) ?></strong></td>
                                                <td><?= e(date('d M Y H:i', strtotime($m['match_date']))) ?></td>
                                                <td><span class="st-pill st-<?= e($m['match_status']) ?>"><?= e($m['match_status']) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="ops-panel">
                            <div class="ops-panel-head">
                                <h2>Aksi Cepat Operator</h2>
                                <span class="ops-chip">Shortcut</span>
                            </div>
                            <div style="display:flex; flex-direction:column; gap:10px;">
                                <a href="admin.php?tab=matches" class="ops-btn ops-btn-blue" style="justify-content:space-between;">
                                    <span>1. Perbarui Skor Akhir &amp; Tambah Jadwal</span>
                                    <span>&rarr;</span>
                                </a>
                                <a href="admin.php?tab=boxscore" class="ops-btn ops-btn-ghost" style="justify-content:space-between;">
                                    <span>2. Input Statistik Box Score Pemain</span>
                                    <span>&rarr;</span>
                                </a>
                                <a href="admin.php?tab=players" class="ops-btn ops-btn-ghost" style="justify-content:space-between;">
                                    <span>3. Tambah / Edit Roster Pemain</span>
                                    <span>&rarr;</span>
                                </a>
                                <a href="admin.php?tab=tickets" class="ops-btn ops-btn-ghost" style="justify-content:space-between;">
                                    <span>4. Cek Laporan Tiket &amp; Venue</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        </div>
                    </div>

                <?php elseif ($activeTab === 'matches'): ?>
                    <div class="ops-grid-2">
                        <div class="ops-panel">
                            <div class="ops-panel-head">
                                <h2>Perbarui Skor &amp; Status Laga</h2>
                                <span class="ops-chip">Live Scoreboard</span>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="active_tab" value="matches">
                                <input type="hidden" name="action" value="update_match">
                                <div class="ops-field">
                                    <label>Pilih Pertandingan</label>
                                    <select name="match_id" id="edit_match_id" required>
                                        <?php foreach ($matches as $m): ?>
                                            <option value="<?= (int)$m['match_id'] ?>">
                                                #<?= (int)$m['match_id'] ?> — <?= e($m['home_code']) ?> vs <?= e($m['away_code']) ?> (<?= (int)$m['home_score'] ?>-<?= (int)$m['away_score'] ?> • <?= e($m['match_status']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="ops-form-grid">
                                    <div class="ops-field">
                                        <label>Skor Tim Kandang</label>
                                        <input type="number" name="home_score" id="edit_home_score" min="0" max="250" value="0" required>
                                    </div>
                                    <div class="ops-field">
                                        <label>Skor Tim Tamu</label>
                                        <input type="number" name="away_score" id="edit_away_score" min="0" max="250" value="0" required>
                                    </div>
                                </div>
                                <div class="ops-field">
                                    <label>Status Pertandingan</label>
                                    <select name="match_status" id="edit_match_status">
                                        <option value="FINAL">FINAL (Selesai)</option>
                                        <option value="LIVE">LIVE (Sedang Berlangsung)</option>
                                        <option value="SCHEDULED">SCHEDULED (Terjadwal)</option>
                                    </select>
                                </div>
                                <button type="submit" class="ops-btn ops-btn-gold">Simpan Perubahan Skor</button>
                            </form>
                        </div>

                        <div class="ops-panel">
                            <div class="ops-panel-head">
                                <h2>Tambah Jadwal Pertandingan Baru</h2>
                                <span class="ops-chip">Kalender Liga</span>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="active_tab" value="matches">
                                <input type="hidden" name="action" value="add_match">
                                <div class="ops-form-grid">
                                    <div class="ops-field">
                                        <label>Tim Kandang</label>
                                        <select name="home_team_id" required>
                                            <?php foreach ($teams as $tm): ?>
                                                <option value="<?= (int)$tm['team_id'] ?>"><?= e($tm['team_code']) ?> — <?= e($tm['team_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="ops-field">
                                        <label>Tim Tamu</label>
                                        <select name="away_team_id" required>
                                            <?php foreach ($teams as $idx => $tm): ?>
                                                <option value="<?= (int)$tm['team_id'] ?>" <?= $idx === 1 ? 'selected' : '' ?>><?= e($tm['team_code']) ?> — <?= e($tm['team_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="ops-form-grid">
                                    <div class="ops-field">
                                        <label>Tanggal &amp; Jam</label>
                                        <input type="datetime-local" name="match_date" value="2026-12-15T19:00" required>
                                    </div>
                                    <div class="ops-field">
                                        <label>Venue / GOR</label>
                                        <select name="venue_id">
                                            <?php if (!empty($venues)): ?>
                                                <?php foreach ($venues as $v): ?>
                                                    <option value="<?= (int)($v['venue_id'] ?? 1) ?>"><?= e($v['venue_name'] ?? ('Venue #' . ($v['venue_id'] ?? 1))) ?></option>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <option value="1">Arena Utama EPC (#1)</option>
                                            <?php endif; ?>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" class="ops-btn ops-btn-blue">Tambah ke Jadwal Liga</button>
                            </form>
                        </div>
                    </div>

                    <div class="ops-panel">
                        <div class="ops-panel-head">
                            <h2>Semua Pertandingan Musim Ini</h2>
                            <span class="ops-chip"><?= count($matches) ?> Laga</span>
                        </div>
                        <div class="ops-table-wrap">
                            <table class="ops-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Tanggal &amp; Jam</th>
                                        <th>Pertandingan</th>
                                        <th class="num">Skor</th>
                                        <th>Status</th>
                                        <th class="num">Aksi Cepat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($matches as $m): ?>
                                        <tr>
                                            <td>#<?= (int)$m['match_id'] ?></td>
                                            <td><?= e($m['match_date']) ?></td>
                                            <td><strong><?= e($m['home_code']) ?></strong> vs <strong><?= e($m['away_code']) ?></strong></td>
                                            <td class="num"><strong><?= (int)$m['home_score'] ?> - <?= (int)$m['away_score'] ?></strong></td>
                                            <td><span class="st-pill st-<?= e($m['match_status']) ?>"><?= e($m['match_status']) ?></span></td>
                                            <td class="num">
                                                <button type="button" class="ops-btn ops-btn-ghost ops-btn-sm"
                                                    onclick="fillMatchForm(<?= (int)$m['match_id'] ?>, <?= (int)$m['home_score'] ?>, <?= (int)$m['away_score'] ?>, '<?= e($m['match_status']) ?>')">
                                                    Edit Skor
                                                </button>
                                                <a href="boxscore.php?match_id=<?= (int)$m['match_id'] ?>" target="_blank" class="ops-btn ops-btn-ghost ops-btn-sm">Boxscore</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <?php elseif ($activeTab === 'boxscore'): ?>
                    <div class="ops-panel">
                        <div class="ops-panel-head">
                            <h2>Input &amp; Update Statistik Box Score Pemain</h2>
                            <span class="ops-chip">Statistik Pertandingan</span>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="active_tab" value="boxscore">
                            <input type="hidden" name="action" value="save_boxscore">
                            <div class="ops-form-grid">
                                <div class="ops-field">
                                    <label>Pilih Pertandingan</label>
                                    <select name="box_match_id" required>
                                        <?php foreach ($matches as $m): ?>
                                            <option value="<?= (int)$m['match_id'] ?>">#<?= (int)$m['match_id'] ?> — <?= e($m['home_code']) ?> vs <?= e($m['away_code']) ?> (<?= e($m['match_status']) ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="ops-field">
                                    <label>Pilih Pemain</label>
                                    <select name="box_player_id" required>
                                        <?php foreach ($players as $pl): ?>
                                            <option value="<?= (int)$pl['player_id'] ?>">[<?= e($pl['team_code']) ?>] #<?= (int)$pl['jersey_number'] ?> <?= e($pl['full_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="ops-form-grid">
                                <div class="ops-field"><label>Menit (MIN)</label><input type="text" name="mins" value="28:00" placeholder="28:00" required></div>
                                <div class="ops-field"><label>Poin (PTS)</label><input type="number" name="pts" min="0" max="120" value="15" required></div>
                                <div class="ops-field"><label>Rebound (REB)</label><input type="number" name="reb" min="0" max="50" value="5" required></div>
                                <div class="ops-field"><label>Assist (AST)</label><input type="number" name="ast" min="0" max="40" value="4" required></div>
                                <div class="ops-field"><label>Steal (STL)</label><input type="number" name="stl" min="0" max="20" value="1" required></div>
                                <div class="ops-field"><label>Block (BLK)</label><input type="number" name="blk" min="0" max="20" value="0" required></div>
                            </div>
                            <button type="submit" class="ops-btn ops-btn-gold">Simpan Statistik Box Score</button>
                        </form>
                    </div>

                    <div class="ops-panel">
                        <div class="ops-panel-head">
                            <h2>Catatan Box Score Terbaru</h2>
                            <span class="ops-chip"><?= count($recentStats) ?> Catatan</span>
                        </div>
                        <div class="ops-table-wrap">
                            <table class="ops-table">
                                <thead>
                                    <tr>
                                        <th>Laga</th>
                                        <th>Pemain</th>
                                        <th class="num">MIN</th>
                                        <th class="num">PTS</th>
                                        <th class="num">REB</th>
                                        <th class="num">AST</th>
                                        <th class="num">STL</th>
                                        <th class="num">BLK</th>
                                        <th class="num">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentStats as $rs): ?>
                                        <tr>
                                            <td>#<?= (int)$rs['match_id'] ?> (<?= e($rs['home_code']) ?> vs <?= e($rs['away_code']) ?>)</td>
                                            <td><strong>[<?= e($rs['team_code']) ?>]</strong> <?= e($rs['full_name']) ?></td>
                                            <td class="num"><?= e($rs['minutes_played']) ?></td>
                                            <td class="num"><strong><?= (int)$rs['points'] ?></strong></td>
                                            <td class="num"><?= (int)$rs['rebounds'] ?></td>
                                            <td class="num"><?= (int)$rs['assists'] ?></td>
                                            <td class="num"><?= (int)$rs['steals'] ?></td>
                                            <td class="num"><?= (int)$rs['blocks'] ?></td>
                                            <td class="num">
                                                <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus catatan statistik ini?');">
                                                    <input type="hidden" name="active_tab" value="boxscore">
                                                    <input type="hidden" name="action" value="delete_boxscore">
                                                    <input type="hidden" name="delete_stat_id" value="<?= (int)$rs['stat_id'] ?>">
                                                    <button type="submit" class="ops-btn ops-btn-danger">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <?php elseif ($activeTab === 'players'): ?>
                    <div class="ops-panel">
                        <div class="ops-panel-head">
                            <h2 id="playerFormTitle">Tambah Pemain Baru ke Skuad</h2>
                            <button type="button" id="resetPlayerBtn" class="ops-btn ops-btn-ghost ops-btn-sm" style="display:none;" onclick="resetPlayerForm()">Batal Edit</button>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="active_tab" value="players">
                            <input type="hidden" name="action" value="save_player">
                            <input type="hidden" name="edit_player_id" id="edit_player_id" value="0">
                            <div class="ops-form-grid">
                                <div class="ops-field">
                                    <label>Tim</label>
                                    <select name="team_id" id="p_team_id" required>
                                        <?php foreach ($teams as $tm): ?>
                                            <option value="<?= (int)$tm['team_id'] ?>"><?= e($tm['team_code']) ?> — <?= e($tm['team_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="ops-field">
                                    <label>Nama Lengkap Pemain</label>
                                    <input type="text" name="full_name" id="p_full_name" placeholder="Contoh: Raka Pratama" required>
                                </div>
                                <div class="ops-field">
                                    <label>Nomor Punggung</label>
                                    <input type="number" name="jersey_number" id="p_jersey" min="0" max="99" value="14" required>
                                </div>
                                <div class="ops-field">
                                    <label>Posisi</label>
                                    <select name="position" id="p_position">
                                        <option value="G">G (Guard)</option>
                                        <option value="G-F">G-F (Guard-Forward)</option>
                                        <option value="F">F (Forward)</option>
                                        <option value="F-C">F-C (Forward-Center)</option>
                                        <option value="C">C (Center)</option>
                                    </select>
                                </div>
                                <div class="ops-field">
                                    <label>Tinggi Badan (cm)</label>
                                    <input type="number" name="height_cm" id="p_height" min="155" max="225" value="184" required>
                                </div>
                            </div>
                            <button type="submit" id="playerSubmitBtn" class="ops-btn ops-btn-gold">Daftarkan Pemain</button>
                        </form>
                    </div>

                    <div class="ops-panel">
                        <div class="ops-panel-head">
                            <h2>Daftar Roster Terdaftar (<?= count($players) ?> Pemain)</h2>
                            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                <input type="text" id="playerSearchInput" class="ops-filter-input" style="width:210px;" onkeyup="filterPlayersTable()" placeholder="Cari nama pemain...">
                                <select id="playerTeamFilter" class="ops-filter-input" style="width:140px;" onchange="filterPlayersTable()">
                                    <option value="">Semua Tim</option>
                                    <?php foreach ($teams as $tm): ?>
                                        <option value="<?= e($tm['team_code']) ?>"><?= e($tm['team_code']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="ops-table-wrap">
                            <table class="ops-table" id="playersRosterTable">
                                <thead>
                                    <tr>
                                        <th>Tim</th>
                                        <th>No.</th>
                                        <th>Nama Pemain</th>
                                        <th>Posisi</th>
                                        <th class="num">Tinggi</th>
                                        <th class="num">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($players as $pl): ?>
                                        <tr data-team="<?= e($pl['team_code']) ?>" data-name="<?= e(strtolower($pl['full_name'])) ?>">
                                            <td><span class="ops-chip"><?= e($pl['team_code']) ?></span></td>
                                            <td><strong>#<?= (int)$pl['jersey_number'] ?></strong></td>
                                            <td>
                                                <a href="player_profile.php?id=<?= (int)$pl['player_id'] ?>" target="_blank" class="ops-player-link">
                                                    <?= e($pl['full_name']) ?>
                                                </a>
                                            </td>
                                            <td><?= e($pl['position']) ?></td>
                                            <td class="num"><?= (int)$pl['height_cm'] ?> cm</td>
                                            <td class="num">
                                                <button type="button" class="ops-btn ops-btn-ghost ops-btn-sm"
                                                    onclick='editPlayerForm(<?= (int)$pl["player_id"] ?>, <?= (int)$pl["team_id"] ?>, <?= json_encode($pl["full_name"]) ?>, <?= (int)$pl["jersey_number"] ?>, <?= json_encode($pl["position"]) ?>, <?= (int)$pl["height_cm"] ?>)'>
                                                    Edit
                                                </button>
                                                <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus pemain ini?');">
                                                    <input type="hidden" name="active_tab" value="players">
                                                    <input type="hidden" name="action" value="delete_player">
                                                    <input type="hidden" name="delete_player_id" value="<?= (int)$pl['player_id'] ?>">
                                                    <button type="submit" class="ops-btn ops-btn-danger">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <?php elseif ($activeTab === 'tickets'): ?>
                    <div class="ops-panel">
                        <div class="ops-panel-head">
                            <h2>Rekap Penjualan Tiket Penonton</h2>
                            <span class="ops-chip">Total: Rp <?= e(number_format((int)$totalRevenue, 0, ',', '.')) ?></span>
                        </div>
                        <?php if (empty($ticketOrders)): ?>
                            <p style="font-size:0.86rem; color:var(--text-muted);">Belum ada pemesanan tiket tercatat pada sesi ini.</p>
                        <?php else: ?>
                            <div class="ops-table-wrap">
                                <table class="ops-table">
                                    <thead>
                                        <tr>
                                            <th>Kode Tiket</th>
                                            <th>Pertandingan</th>
                                            <th>Kategori</th>
                                            <th class="num">Jumlah</th>
                                            <th class="num">Nominal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($ticketOrders as $to): ?>
                                            <tr>
                                                <td><strong><?= e($to['kode_tiket']) ?></strong></td>
                                                <td><?= e($to['pertandingan']) ?></td>
                                                <td><?= e($to['kategori']) ?></td>
                                                <td class="num"><?= (int)$to['jumlah'] ?></td>
                                                <td class="num"><strong>Rp <?= e(number_format((int)$to['total'], 0, ',', '.')) ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="ops-grid-2">
                        <div class="ops-panel">
                            <div class="ops-panel-head">
                                <h2>Venue &amp; Arena Terdaftar</h2>
                                <span class="ops-chip"><?= count($venues) ?> Venue</span>
                            </div>
                            <div class="ops-table-wrap">
                                <table class="ops-table">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nama Venue</th>
                                            <th>Kota / Lokasi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($venues as $v): ?>
                                            <tr>
                                                <td>#<?= (int)($v['venue_id'] ?? 1) ?></td>
                                                <td><strong><?= e($v['venue_name'] ?? '-') ?></strong></td>
                                                <td><?= e($v['city'] ?? ($v['address'] ?? '-')) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="ops-panel">
                            <div class="ops-panel-head">
                                <h2>Akun Operator Admin</h2>
                                <span class="ops-chip"><?= count($usersList) ?> Akun</span>
                            </div>
                            <div class="ops-table-wrap">
                                <table class="ops-table">
                                    <thead>
                                        <tr>
                                            <th>Username</th>
                                            <th>Nama</th>
                                            <th>Role</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($usersList as $u): ?>
                                            <tr>
                                                <td><strong><?= e($u['username']) ?></strong></td>
                                                <td><?= e($u['full_name']) ?></td>
                                                <td><span class="ops-chip"><?= e(strtoupper($u['role'])) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
    function fillMatchForm(matchId, homeScore, awayScore, status) {
        document.getElementById('edit_match_id').value = matchId;
        document.getElementById('edit_home_score').value = homeScore;
        document.getElementById('edit_away_score').value = awayScore;
        document.getElementById('edit_match_status').value = status;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function editPlayerForm(id, teamId, fullName, jersey, pos, height) {
        document.getElementById('edit_player_id').value = id;
        document.getElementById('p_team_id').value = teamId;
        document.getElementById('p_full_name').value = fullName;
        document.getElementById('p_jersey').value = jersey;
        document.getElementById('p_position').value = pos;
        document.getElementById('p_height').value = height;
        document.getElementById('playerFormTitle').textContent = 'Edit Profil Pemain #' + id;
        document.getElementById('playerSubmitBtn').textContent = 'Simpan Perubahan Pemain';
        document.getElementById('resetPlayerBtn').style.display = 'inline-flex';
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function resetPlayerForm() {
        document.getElementById('edit_player_id').value = 0;
        document.getElementById('p_full_name').value = '';
        document.getElementById('p_jersey').value = 14;
        document.getElementById('p_height').value = 184;
        document.getElementById('playerFormTitle').textContent = 'Tambah Pemain Baru ke Skuad';
        document.getElementById('playerSubmitBtn').textContent = 'Daftarkan Pemain';
        document.getElementById('resetPlayerBtn').style.display = 'none';
    }

    function filterPlayersTable() {
        const q = (document.getElementById('playerSearchInput').value || '').toLowerCase().trim();
        const team = document.getElementById('playerTeamFilter').value;
        document.querySelectorAll('#playersRosterTable tbody tr').forEach(tr => {
            const name = tr.getAttribute('data-name') || '';
            const tCode = tr.getAttribute('data-team') || '';
            const matchName = !q || name.includes(q);
            const matchTeam = !team || tCode === team;
            tr.style.display = (matchName && matchTeam) ? '' : 'none';
        });
    }
    </script>
<?php endif; ?>
</body>
</html>