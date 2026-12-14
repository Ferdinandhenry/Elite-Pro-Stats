<?php
require 'config.php';
requireRole('TABLE_OFFICIAL');

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['save_match'])) {
            $stmt = $pdo->prepare("
                INSERT INTO matches (tournament_id, venue_id, home_team_id, away_team_id, recorded_by, match_date, round_stage, home_score, away_score, match_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                (int)$_POST['tournament_id'], (int)$_POST['venue_id'],
                (int)$_POST['home_team_id'], (int)$_POST['away_team_id'],
                (int)$_SESSION['user_id'], $_POST['match_date'],
                $_POST['round_stage'], (int)$_POST['home_score'],
                (int)$_POST['away_score'], $_POST['match_status']
            ]);
            $msg = "New match record saved successfully.";
        }

        if (isset($_POST['update_score'])) {
            $stmt = $pdo->prepare("UPDATE matches SET home_score = ?, away_score = ?, match_status = ? WHERE match_id = ?");
            $stmt->execute([
                (int)$_POST['home_score'], (int)$_POST['away_score'],
                $_POST['match_status'], (int)$_POST['match_id']
            ]);
            $msg = "Match score and status updated.";
        }

        if (isset($_POST['save_stat'])) {
            $parts = explode(':', trim($_POST['min_str']));
            $seconds = ((int)$parts[0] * 60) + (isset($parts[1]) ? (int)$parts[1] : 0);
            $dnp = $seconds === 0 ? "DNP - Coach's Decision" : null;
            $oreb = (int)$_POST['off_rebounds'];
            $dreb = (int)$_POST['def_rebounds'];
            $reb = $oreb + $dreb;

            $stmt = $pdo->prepare("
                INSERT INTO player_match_stats 
                (match_id, player_id, seconds_played, dnp_reason, points, off_rebounds, def_rebounds, rebounds, assists, steals, blocks, turnovers, fouls, plus_minus, fg_made, fg_attempted, three_pt_made, three_pt_attempted, ft_made, ft_attempted)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                seconds_played = VALUES(seconds_played), dnp_reason = VALUES(dnp_reason), points = VALUES(points),
                off_rebounds = VALUES(off_rebounds), def_rebounds = VALUES(def_rebounds), rebounds = VALUES(rebounds),
                assists = VALUES(assists), steals = VALUES(steals), blocks = VALUES(blocks),
                turnovers = VALUES(turnovers), fouls = VALUES(fouls), plus_minus = VALUES(plus_minus),
                fg_made = VALUES(fg_made), fg_attempted = VALUES(fg_attempted),
                three_pt_made = VALUES(three_pt_made), three_pt_attempted = VALUES(three_pt_attempted),
                ft_made = VALUES(ft_made), ft_attempted = VALUES(ft_attempted)
            ");
            $stmt->execute([
                (int)$_POST['match_id'], (int)$_POST['player_id'], $seconds, $dnp,
                (int)$_POST['points'], $oreb, $dreb, $reb, (int)$_POST['assists'],
                (int)$_POST['steals'], (int)$_POST['blocks'], (int)$_POST['turnovers'],
                (int)$_POST['fouls'], (int)$_POST['plus_minus'],
                (int)$_POST['fg_made'], (int)$_POST['fg_attempted'],
                (int)$_POST['three_pt_made'], (int)$_POST['three_pt_attempted'],
                (int)$_POST['ft_made'], (int)$_POST['ft_attempted']
            ]);
            $msg = "Player box score saved to database.";
        }
    } catch (PDOException $e) {
        $err = "Database Integrity Constraint Violation: " . $e->getMessage();
    }
}

$tournaments = $pdo->query("SELECT * FROM tournaments")->fetchAll();
$venues = $pdo->query("SELECT * FROM venues")->fetchAll();
$teams = $pdo->query("SELECT * FROM teams")->fetchAll();
$matches = $pdo->query("
    SELECT m.*, ht.team_code AS home_code, at.team_code AS away_code
    FROM matches m
    JOIN teams ht ON m.home_team_id = ht.team_id
    JOIN teams at ON m.away_team_id = at.team_id
    ORDER BY m.match_date DESC
")->fetchAll();
$players = $pdo->query("
    SELECT p.player_id, p.full_name, p.jersey_number, t.team_code
    FROM players p JOIN teams t ON p.team_id = t.team_id
    ORDER BY t.team_code, p.jersey_number
")->fetchAll();

require 'header.php';
?>

<div class="hero-banner">
    <div>
        <h1>Table Official & Statistician Desk</h1>
        <p>Record match schedules, update final scores, and enter NBA-format box score telemetry.</p>
    </div>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2>1. Input / Update Player Box Score (Set 0:00 for DNP)</h2>
        <span class="sub-badge">INSERT / UPDATE player_match_stats</span>
    </div>
    <form method="POST">
        <div class="form-grid">
            <div class="form-group">
                <label>Select Match</label>
                <select name="match_id" required>
                    <?php foreach ($matches as $m): ?>
                        <option value="<?= (int)$m['match_id'] ?>">
                            #<?= (int)$m['match_id'] ?>: <?= e($m['home_code']) ?> vs <?= e($m['away_code']) ?> (<?= e($m['match_status']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Select Player</label>
                <select name="player_id" required>
                    <?php foreach ($players as $p): ?>
                        <option value="<?= (int)$p['player_id'] ?>">
                            [<?= e($p['team_code']) ?>] #<?= (int)$p['jersey_number'] ?> <?= e($p['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>MIN (MM:SS)</label><input type="text" name="min_str" value="35:00" placeholder="35:00" required></div>
            <div class="form-group"><label>Points</label><input type="number" name="points" value="18" min="0" max="150" required></div>
            <div class="form-group"><label>OREB</label><input type="number" name="off_rebounds" value="2" min="0" max="30" required></div>
            <div class="form-group"><label>DREB</label><input type="number" name="def_rebounds" value="5" min="0" max="40" required></div>
            <div class="form-group"><label>Assists</label><input type="number" name="assists" value="5" min="0" max="50" required></div>
            <div class="form-group"><label>Steals</label><input type="number" name="steals" value="2" min="0" max="30" required></div>
            <div class="form-group"><label>Blocks</label><input type="number" name="blocks" value="1" min="0" max="30" required></div>
            <div class="form-group"><label>Turnovers</label><input type="number" name="turnovers" value="2" min="0" max="30" required></div>
            <div class="form-group"><label>Fouls (Max 5)</label><input type="number" name="fouls" value="2" min="0" max="5" required></div>
            <div class="form-group"><label>+/-</label><input type="number" name="plus_minus" value="6" required></div>
            <div class="form-group"><label>FG Made</label><input type="number" name="fg_made" value="7" min="0" required></div>
            <div class="form-group"><label>FG Attempted</label><input type="number" name="fg_attempted" value="14" min="0" required></div>
            <div class="form-group"><label>3PT Made</label><input type="number" name="three_pt_made" value="2" min="0" required></div>
            <div class="form-group"><label>3PT Attempted</label><input type="number" name="three_pt_attempted" value="5" min="0" required></div>
            <div class="form-group"><label>FT Made</label><input type="number" name="ft_made" value="2" min="0" required></div>
            <div class="form-group"><label>FT Attempted</label><input type="number" name="ft_attempted" value="2" min="0" required></div>
        </div>
        <button type="submit" name="save_stat" class="btn btn-primary">Save Player Box Score</button>
    </form>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2>2. Update Match Final Score</h2></div>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label>Match</label>
                    <select name="match_id" required>
                        <?php foreach ($matches as $m): ?>
                            <option value="<?= (int)$m['match_id'] ?>">
                                #<?= (int)$m['match_id'] ?>: <?= e($m['home_code']) ?> vs <?= e($m['away_code']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Home Score</label><input type="number" name="home_score" value="80" min="0" max="250" required></div>
                <div class="form-group"><label>Away Score</label><input type="number" name="away_score" value="75" min="0" max="250" required></div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="match_status">
                        <option value="FINAL">FINAL</option>
                        <option value="LIVE">LIVE</option>
                        <option value="SCHEDULED">SCHEDULED</option>
                    </select>
                </div>
            </div>
            <button type="submit" name="update_score" class="btn btn-accent">Update Score</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><h2>3. Create New Match Schedule</h2></div>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label>Tournament</label>
                    <select name="tournament_id">
                        <?php foreach ($tournaments as $tr): ?>
                            <option value="<?= (int)$tr['tournament_id'] ?>"><?= e($tr['tournament_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Venue</label>
                    <select name="venue_id">
                        <?php foreach ($venues as $v): ?>
                            <option value="<?= (int)$v['venue_id'] ?>"><?= e($v['venue_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Home Team</label>
                    <select name="home_team_id">
                        <?php foreach ($teams as $t): ?>
                            <option value="<?= (int)$t['team_id'] ?>"><?= e($t['team_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Away Team</label>
                    <select name="away_team_id">
                        <?php foreach ($teams as $t): ?>
                            <option value="<?= (int)$t['team_id'] ?>"><?= e($t['team_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Date & Time</label><input type="datetime-local" name="match_date" value="2026-12-12T19:00" required></div>
                <div class="form-group"><label>Round Stage</label><input type="text" name="round_stage" value="Week 3 - Regular Season" required></div>
                <input type="hidden" name="home_score" value="0">
                <input type="hidden" name="away_score" value="0">
                <input type="hidden" name="match_status" value="SCHEDULED">
            </div>
            <button type="submit" name="save_match" class="btn btn-dark">Add Match Schedule</button>
        </form>
    </div>
</div>

<?php require 'footer.php'; ?>