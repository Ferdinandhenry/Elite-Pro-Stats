<?php
require __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$notif = '';
$err   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['profile_action'] ?? '';

    if ($act === 'save_user_profile') {
        $nama   = trim($_POST['full_name'] ?? 'Penggemar Basket');
        $email  = trim($_POST['email'] ?? 'user@eliteprostats.id');
        $favTim = trim($_POST['fav_team'] ?? 'Dewa United Banten Elite');

        $_SESSION['role']         = 'user';
        $_SESSION['account_name'] = $nama !== '' ? $nama : 'Penggemar Basket';
        $_SESSION['account_email']= $email !== '' ? $email : 'user@eliteprostats.id';
        $_SESSION['fav_team']     = $favTim;
        $notif = "Profil pengguna berhasil disimpan sebagai {$_SESSION['account_name']}.";
    } elseif ($act === 'login_admin') {
        $user = trim($_POST['admin_user'] ?? '');
        $pass = trim($_POST['admin_pass'] ?? '');
        if ($user === 'admin' && $pass === 'admin123') {
            $_SESSION['role']          = 'admin';
            $_SESSION['account_name']  = 'Admin Liga EPC';
            $_SESSION['account_email'] = 'admin@eliteprostats.id';
            header('Location: admin.php');
            exit;
        } else {
            $err = "Username atau kata sandi Admin salah (Gunakan: admin / admin123).";
        }
    } elseif ($act === 'logout_guest') {
        $_SESSION['role']         = 'guest';
        $_SESSION['account_name'] = 'Pengunjung';
        unset($_SESSION['account_email'], $_SESSION['fav_team']);
        $notif = "Berhasil keluar ke mode Pengunjung.";
    }
}

$role      = $_SESSION['role'] ?? 'guest';
$accName   = $_SESSION['account_name'] ?? 'Pengunjung';
$accEmail  = $_SESSION['account_email'] ?? 'belum-login@eliteprostats.id';
$favTeam   = $_SESSION['fav_team'] ?? 'MVP Basketball';
$myTickets = $_SESSION['ticket_orders'] ?? [];
$teamsList = $pdo->query("SELECT team_code, team_name FROM teams ORDER BY team_id ASC")->fetchAll();

require __DIR__ . '/header.php';
?>

<div class="container">
    <?php if ($notif !== ''): ?>
        <div class="alert alert-success"><?= e($notif) ?></div>
    <?php endif; ?>
    <?php if ($err !== ''): ?>
        <div class="alert alert-error"><?= e($err) ?></div>
    <?php endif; ?>

    <!-- KARTU HERO PROFIL -->
    <section class="profile-hero-card">
        <div class="profile-hero-left">
            <div class="profile-big-avatar"><?= e(strtoupper(substr($accName, 0, 1))) ?></div>
            <div>
                <span class="gold-chip"><?= $role === 'admin' ? 'ADMINISTRATOR LIGA' : ($role === 'user' ? 'MEMBER PENGGEMAR' : 'MODE PENGUNJUNG') ?></span>
                <h1><?= e($accName) ?></h1>
                <p><?= e($accEmail) ?> • Tim Favorit: <strong><?= e($favTeam) ?></strong></p>
            </div>
        </div>
        <div class="profile-hero-actions">
            <?php if ($role === 'admin'): ?>
                <a href="admin.php" class="btn btn-accent">Buka Halaman Admin &rarr;</a>
            <?php endif; ?>
            <?php if ($role !== 'guest'): ?>
                <form method="POST" style="margin:0;">
                    <input type="hidden" name="profile_action" value="logout_guest">
                    <button type="submit" class="btn btn-outline-light">Keluar Akun</button>
                </form>
            <?php endif; ?>
        </div>
    </section>

    <div class="grid-2">
        <!-- FORM PENGATURAN PROFIL USER -->
        <div class="card">
            <div class="card-header">
                <h2>Pengaturan Profil Pengguna</h2>
                <span class="sub-badge">Akun Penggemar</span>
            </div>
            <form method="POST">
                <input type="hidden" name="profile_action" value="save_user_profile">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="full_name" value="<?= e($accName !== 'Pengunjung' ? $accName : '') ?>" placeholder="Masukkan nama Anda" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?= e($accEmail !== 'belum-login@eliteprostats.id' ? $accEmail : '') ?>" placeholder="nama@email.com" required>
                </div>
                <div class="form-group">
                    <label>Tim Favorit EPC</label>
                    <select name="fav_team">
                        <?php foreach ($teamsList as $tm): ?>
                            <option value="<?= e($tm['team_name']) ?>" <?= $favTeam === $tm['team_name'] ? 'selected' : '' ?>>
                                <?= e($tm['team_code']) ?> — <?= e($tm['team_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Simpan Profil Pengguna</button>
            </form>
        </div>

        <!-- AKSES LOGIN ADMIN -->
        <div class="card admin-access-card">
            <div class="card-header">
                <div>
                    <h2>Akses Administrator Liga</h2>
                    <p style="font-size: 0.8rem; color: #94a3b8; margin-top: 2px;">Masuk untuk mengelola skor, jadwal, pemain, dan statistik Box Score</p>
                </div>
                <span class="gold-chip">ADMIN</span>
            </div>
            <form method="POST">
                <input type="hidden" name="profile_action" value="login_admin">
                <div class="form-group">
                    <label style="color:#e2e8f0;">Username Admin</label>
                    <input type="text" name="admin_user" value="admin" required>
                </div>
                <div class="form-group">
                    <label style="color:#e2e8f0;">Kata Sandi</label>
                    <input type="password" name="admin_pass" value="admin123" required>
                </div>
                <button type="submit" class="btn btn-accent">Masuk ke Halaman Admin</button>
            </form>
        </div>
    </div>

    <!-- RIWAYAT TIKET SAYA -->
    <div class="card">
        <div class="card-header">
            <h2>Tiket Pertandingan Saya</h2>
            <a href="matches.php#tiket-pertandingan" class="btn btn-primary" style="font-size:0.78rem;">+ Pesan Tiket Baru</a>
        </div>
        <?php if (empty($myTickets)): ?>
            <p style="font-size: 0.85rem; color: var(--muted);">Belum ada tiket yang dipesan pada sesi ini. Silakan pesan tiket di menu <strong>Jadwal &amp; Tiket</strong>.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Kode Tiket</th>
                        <th>Pertandingan</th>
                        <th>Jadwal</th>
                        <th>Kategori</th>
                        <th class="num">Jumlah</th>
                        <th class="num">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_reverse($myTickets) as $tk): ?>
                    <tr>
                        <td><strong><?= e($tk['kode_tiket']) ?></strong></td>
                        <td><?= e($tk['pertandingan']) ?></td>
                        <td><?= e($tk['jadwal']) ?></td>
                        <td><span class="pos-chip"><?= e($tk['kategori']) ?></span></td>
                        <td class="num"><?= (int)$tk['jumlah'] ?></td>
                        <td class="num"><strong>Rp <?= e(number_format((int)$tk['total'], 0, ',', '.')) ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>