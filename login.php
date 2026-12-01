<?php
/**
 * Login Page
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

$pdo = get_db();
if (current_user()) {
    redirect_to('index.php');
}

$next = (string)($_GET['next'] ?? $_POST['next'] ?? '');
$error = '';
$emailVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $emailVal = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $clientIp = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');

    if ($emailVal === '' || $password === '') {
        $error = 'Please enter both your email address and password.';
    } else {
        $lockedFor = check_login_rate_limit($pdo, $emailVal, $clientIp);
        if ($lockedFor !== null) {
            $mins = max(1, (int)ceil($lockedFor / 60));
            $error = "Too many failed login attempts. Please wait {$mins} minute(s) before trying again.";
        } else {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
            $stmt->execute([$emailVal]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                record_failed_login($pdo, $emailVal, $clientIp);
                $error = 'Invalid email or password.';
            } elseif ($user['status'] !== 'active') {
                $error = 'Your account has been suspended. Please contact the marketplace administrator.';
            } else {
                clear_login_rate_limit($pdo, $emailVal, $clientIp);
                login_user($user);
                set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');

                $safeNext = sanitize_local_redirect($next, '');
                if ($safeNext !== '' && $safeNext !== 'login.php') {
                    redirect_to($safeNext);
                }
                if ($user['role'] === 'admin') {
                    redirect_to('admin.php');
                }
                if ($user['role'] === 'seller') {
                    redirect_to('dashboard.php');
                }
                redirect_to('index.php');
            }
        }
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container auth-wrap">
    <div class="card">
        <h1 style="margin-top:0; font-size:1.5rem;">Sign In to <?= e(APP_NAME) ?></h1>
        <p class="text-muted" style="margin-top:0;">Access your enquiries, messages, and campus listings.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error mb-2"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">

            <div class="form-group">
                <label for="loginEmail">Email Address</label>
                <input type="email" id="loginEmail" name="email" class="form-control" value="<?= e($emailVal) ?>" required autofocus placeholder="you@maseno.ac.ke">
            </div>

            <div class="form-group">
                <label for="loginPassword">Password</label>
                <input type="password" id="loginPassword" name="password" class="form-control" required placeholder="Enter your password">
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">Log In</button>
        </form>

        <p class="mt-2" style="text-align:center; font-size:0.9rem; margin-bottom:0;">
            New to Maseno SmartMarket? <a href="register.php">Create an account</a>
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
