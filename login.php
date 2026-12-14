<?php
require 'config.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && $password === $user['password_hash']) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];

        if ($user['role'] === 'LEAGUE_ADMIN') {
            header("Location: admin.php");
        } else {
            header("Location: official.php");
        }
        exit;
    } else {
        $error = "Invalid username or password.";
    }
}

require 'header.php';
?>

<div style="max-width: 440px; margin: 40px auto;">
    <div class="card">
        <div class="card-header">
            <h2>Staff Access Login</h2>
            <span class="sub-badge">Role-Based Auth</span>
        </div>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group" style="margin-bottom: 12px;">
                <label>Username</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="form-group" style="margin-bottom: 16px;">
                <label>Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;">Sign In</button>
        </form>
        <div style="margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--border); display: flex; gap: 8px;">
            <button type="button" class="btn btn-dark" style="flex: 1;" onclick="fillDemo('admin', 'admin123')">Demo League Admin</button>
            <button type="button" class="btn btn-accent" style="flex: 1;" onclick="fillDemo('official', 'official123')">Demo Table Official</button>
        </div>
    </div>
</div>
<script>
function fillDemo(u, p) {
    document.getElementById('username').value = u;
    document.getElementById('password').value = p;
}
</script>

<?php require 'footer.php'; ?>