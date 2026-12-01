<?php
/**
 * Registration Page (Buyer or Seller)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

$pdo = get_db();
if (current_user()) {
    redirect_to('index.php');
}

$errors = [];
$form = [
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'role' => ($_GET['role'] ?? 'buyer') === 'seller' ? 'seller' : 'buyer',
    'campus_location' => 'Siriba Campus',
    'bio' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $form['full_name']       = trim((string)($_POST['full_name'] ?? ''));
    $form['email']           = trim((string)($_POST['email'] ?? ''));
    $form['phone']           = trim((string)($_POST['phone'] ?? ''));
    $form['role']            = ($_POST['role'] ?? 'buyer') === 'seller' ? 'seller' : 'buyer';
    $form['campus_location'] = trim((string)($_POST['campus_location'] ?? 'Siriba Campus'));
    $form['bio']             = trim((string)($_POST['bio'] ?? ''));
    $password                = (string)($_POST['password'] ?? '');
    $confirm                 = (string)($_POST['confirm_password'] ?? '');

    if (mb_strlen($form['full_name']) < 3) {
        $errors[] = 'Full name must be at least 3 characters.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (mb_strlen($form['phone']) < 9) {
        $errors[] = 'Please enter a valid Kenyan phone number (e.g. 0712 345 678).';
    }
    if (!in_array($form['campus_location'], CAMPUS_LOCATIONS, true)) {
        $form['campus_location'] = 'Siriba Campus';
    }
    if (mb_strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Password confirmation does not match.';
    }

    if (empty($errors)) {
        $dup = $pdo->prepare('SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(?)');
        $dup->execute([$form['email']]);
        if ((int)$dup->fetchColumn() > 0) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    if (empty($errors)) {
        // New accounts start unverified until reviewed by an administrator (prevents self-spoofing)
        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, phone, password_hash, role, status, campus_location, bio, is_verified)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $form['full_name'],
            strtolower($form['email']),
            $form['phone'],
            password_hash($password, PASSWORD_DEFAULT),
            $form['role'],
            'active',
            $form['campus_location'],
            $form['bio'],
            0,
        ]);

        $newId = (int)$pdo->lastInsertId();
        $userStmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
        $userStmt->execute([$newId]);
        $newUser = $userStmt->fetch();

        login_user($newUser);
        set_flash('success', 'Account created! Welcome to Maseno SmartMarket.');
        redirect_to($form['role'] === 'seller' ? 'dashboard.php' : 'index.php');
    }
}

$pageTitle = 'Create Account';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container auth-wrap" style="max-width:560px;">
    <div class="card">
        <h1 style="margin-top:0; font-size:1.5rem;">Create Your Account</h1>
        <p class="text-muted" style="margin-top:0;">Join Maseno students and local traders buying and selling on campus.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error mb-2">
                <ul style="margin:0; padding-left:1.1rem;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="register.php">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="regRole">I want to join as a</label>
                <select id="regRole" name="role" class="form-control">
                    <option value="buyer" <?= $form['role'] === 'buyer' ? 'selected' : '' ?>>Buyer (Browse &amp; send enquiries)</option>
                    <option value="seller" <?= $form['role'] === 'seller' ? 'selected' : '' ?>>Seller / Student Entrepreneur (Post &amp; manage listings + buy)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="regName">Full Name</label>
                <input type="text" id="regName" name="full_name" class="form-control" value="<?= e($form['full_name']) ?>" required placeholder="e.g. Jane Achieng">
            </div>

            <div class="price-row">
                <div class="form-group">
                    <label for="regEmail">Email Address</label>
                    <input type="email" id="regEmail" name="email" class="form-control" value="<?= e($form['email']) ?>" required placeholder="name@maseno.ac.ke">
                    <small class="text-muted" style="font-size:0.75rem;">Verification badges are granted by an administrator after review.</small>
                </div>

                <div class="form-group">
                    <label for="regPhone">Phone Number</label>
                    <input type="tel" id="regPhone" name="phone" class="form-control" value="<?= e($form['phone']) ?>" required placeholder="0712 345 678">
                </div>
            </div>

            <div class="form-group">
                <label for="regZone">Campus / Local Zone</label>
                <select id="regZone" name="campus_location" class="form-control">
                    <?php foreach (CAMPUS_LOCATIONS as $loc): ?>
                        <option value="<?= e($loc) ?>" <?= $form['campus_location'] === $loc ? 'selected' : '' ?>><?= e($loc) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="regBio">Short Bio / Shop Description <small class="text-muted">(optional)</small></label>
                <input type="text" id="regBio" name="bio" class="form-control" value="<?= e($form['bio']) ?>" placeholder="e.g. 3rd-year BSc IT student selling textbooks near Nyawita">
            </div>

            <div class="price-row">
                <div class="form-group">
                    <label for="regPass">Password</label>
                    <input type="password" id="regPass" name="password" class="form-control" minlength="8" required placeholder="Min. 8 characters">
                </div>
                <div class="form-group">
                    <label for="regPassConfirm">Confirm Password</label>
                    <input type="password" id="regPassConfirm" name="confirm_password" class="form-control" minlength="8" required placeholder="Repeat password">
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">Create Account</button>
        </form>

        <p class="mt-2" style="text-align:center; font-size:0.9rem;">
            Already registered? <a href="login.php">Sign in here</a>
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
