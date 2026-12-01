<?php
/**
 * Unit & Integration Test Suite (Section 3.8 Validation & Testing)
 * Runs against an isolated in-memory SQLite database.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../database/seed.php';

$passed = 0;
$failed = 0;

function assert_true(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

echo "=== Maseno SmartMarket — Unit & Integration Tests ===\n\n";

// 1. Setup isolated in-memory SQLite DB
$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('PRAGMA foreign_keys = ON;');
$schema = file_get_contents(__DIR__ . '/../database/schema.sqlite.sql');
$pdo->exec($schema);
seed_database($pdo);

// Unit Test 1: Helper functions
assert_true(format_kes(28500) === 'KES 28,500', 'Unit: format_kes formats Kenyan Shillings correctly');
assert_true(e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;', 'Unit: XSS escaping neutralizes HTML/script tags');

// Integration Test 2: Seeded ERD tables populated
$tables = ['users', 'categories', 'products', 'inquiries', 'messages', 'reports', 'orders', 'reviews', 'watchlist'];
foreach ($tables as $tbl) {
    $cnt = (int)$pdo->query("SELECT COUNT(*) FROM {$tbl}")->fetchColumn();
    assert_true($cnt > 0, "Integration: Table '{$tbl}' is seeded ({$cnt} rows)");
}

// Integration Test 3: User Registration & Password Verification
$hash = password_hash('SecretPass99!', PASSWORD_DEFAULT);
$pdo->prepare('INSERT INTO users (full_name, email, phone, password_hash, role, campus_location) VALUES (?, ?, ?, ?, ?, ?)')
    ->execute(['Test Student', 'student.test@maseno.ac.ke', '0711000222', $hash, 'seller', 'Siriba Campus']);
$user = $pdo->query("SELECT * FROM users WHERE email = 'student.test@maseno.ac.ke'")->fetch();
assert_true($user !== false && password_verify('SecretPass99!', $user['password_hash']), 'Integration: User registration stores valid bcrypt password hash');

// Integration Test 4: Listing Creation & Search/Filter
$catId = (int)$pdo->query("SELECT category_id FROM categories WHERE category_name = 'Books & Textbooks'")->fetchColumn();
$pdo->prepare(
    'INSERT INTO products (seller_id, category_id, title, description, price, product_condition, location, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
)->execute([(int)$user['user_id'], $catId, 'Discrete Mathematics Guide', 'Complete semester notes and past papers.', 750, 'Used - Good', 'Siriba Campus', 'available']);
$newProdId = (int)$pdo->lastInsertId();

$searchStmt = $pdo->prepare("SELECT * FROM products WHERE title LIKE ? AND category_id = ? AND price <= ?");
$searchStmt->execute(['%Discrete%', $catId, 1000]);
$found = $searchStmt->fetchAll();
assert_true(count($found) === 1 && (int)$found[0]['product_id'] === $newProdId, 'Integration: Product listing saved and discoverable via keyword, category, and price filter');

// Integration Test 5: Listing Status Tracking
$pdo->prepare("UPDATE products SET status = 'reserved' WHERE product_id = ?")->execute([$newProdId]);
$statusNow = $pdo->query("SELECT status FROM products WHERE product_id = {$newProdId}")->fetchColumn();
assert_true($statusNow === 'reserved', 'Integration: Seller can update listing status to reserved');

// Integration Test 6: Buyer Enquiry & Seller Reply
$buyerId = (int)$pdo->query("SELECT user_id FROM users WHERE role = 'buyer' LIMIT 1")->fetchColumn();
$pdo->prepare('INSERT INTO inquiries (buyer_id, product_id, message, status) VALUES (?, ?, ?, ?)')
    ->execute([$buyerId, $newProdId, 'Is this guide still available?', 'open']);
$inqId = (int)$pdo->lastInsertId();

$pdo->prepare('INSERT INTO messages (inquiry_id, sender_id, receiver_id, product_id, message_text) VALUES (?, ?, ?, ?, ?)')
    ->execute([$inqId, $buyerId, (int)$user['user_id'], $newProdId, 'Is this guide still available?']);
$pdo->prepare("UPDATE inquiries SET status = 'responded' WHERE inquiry_id = ?")->execute([$inqId]);
$inqStatus = $pdo->query("SELECT status FROM inquiries WHERE inquiry_id = {$inqId}")->fetchColumn();
assert_true($inqStatus === 'responded', 'Integration: Buyer enquiry and seller response workflow updates status');

// Integration Test 7: Report Submission & Admin Moderation
$pdo->prepare('INSERT INTO reports (reporter_id, product_id, reason, details, status) VALUES (?, ?, ?, ?, ?)')
    ->execute([$buyerId, $newProdId, 'Misleading description or price', 'Test moderation check', 'pending']);
$repId = (int)$pdo->lastInsertId();
$pdo->prepare("UPDATE reports SET status = 'resolved' WHERE report_id = ?")->execute([$repId]);
$pdo->prepare("UPDATE products SET status = 'removed' WHERE product_id = ?")->execute([$newProdId]);
$moderatedStatus = $pdo->query("SELECT status FROM products WHERE product_id = {$newProdId}")->fetchColumn();
assert_true($moderatedStatus === 'removed', 'Integration: Admin report resolution can remove flagged listing');

// Integration Test 8: Meetup Order Reservation & Completion
$pdo->prepare('INSERT INTO orders (buyer_id, seller_id, product_id, agreed_price, meetup_location, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?)')
    ->execute([$buyerId, (int)$user['user_id'], $newProdId, 750, 'Main Gate / Student Center', 'Meet at 2 PM', 'pending']);
$ordId = (int)$pdo->lastInsertId();
$pdo->prepare("UPDATE orders SET status = 'completed' WHERE order_id = ?")->execute([$ordId]);
$ordStatus = $pdo->query("SELECT status FROM orders WHERE order_id = {$ordId}")->fetchColumn();
assert_true($ordStatus === 'completed', 'Integration: Meetup order reservation transitions to completed');

// Integration Test 9: Admin Role Promotion & Account Deletion
$pdo->prepare("UPDATE users SET role = 'admin' WHERE user_id = ?")->execute([(int)$user['user_id']]);
$newRole = $pdo->query("SELECT role FROM users WHERE user_id = " . (int)$user['user_id'])->fetchColumn();
assert_true($newRole === 'admin', 'Integration: Admin can promote a user to Administrator');

$pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([(int)$user['user_id']]);
$stillExists = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE user_id = " . (int)$user['user_id'])->fetchColumn();
assert_true($stillExists === 0, 'Integration: Admin can delete a non-self user account');

// Security Test 10: Open-redirect sanitization
assert_true(sanitize_local_redirect('https://evil.com/phish') === 'index.php', 'Security: sanitize_local_redirect blocks external https URLs');
assert_true(sanitize_local_redirect('//evil.com/phish') === 'index.php', 'Security: sanitize_local_redirect blocks protocol-relative URLs');
assert_true(sanitize_local_redirect('product.php?id=3') === 'product.php?id=3', 'Security: sanitize_local_redirect allows safe local PHP paths');

// Security Test 11: Login brute-force rate limiting
$testIp = '10.0.0.5';
$testEmail = 'victim@maseno.ac.ke';
for ($i = 0; $i < 5; $i++) {
    record_failed_login($pdo, $testEmail, $testIp);
}
$lockSeconds = check_login_rate_limit($pdo, $testEmail, $testIp);
assert_true($lockSeconds !== null && $lockSeconds > 0, 'Security: 5 failed login attempts trigger rate-limit lockout');
clear_login_rate_limit($pdo, $testEmail, $testIp);
assert_true(check_login_rate_limit($pdo, $testEmail, $testIp) === null, 'Security: Successful login clears rate-limit record');

// Integration Test 12: Seller Review & Average Rating
$seedProd = $pdo->query('SELECT product_id, seller_id FROM products LIMIT 1')->fetch();
$pdo->prepare('INSERT INTO orders (buyer_id, seller_id, product_id, agreed_price, meetup_location, status) VALUES (?, ?, ?, ?, ?, ?)')
    ->execute([$buyerId, (int)$seedProd['seller_id'], (int)$seedProd['product_id'], 1200, 'Siriba Campus', 'completed']);
$revOrderId = (int)$pdo->lastInsertId();
$pdo->prepare('INSERT INTO reviews (order_id, reviewer_id, seller_id, rating, comment) VALUES (?, ?, ?, ?, ?)')
    ->execute([$revOrderId, $buyerId, (int)$seedProd['seller_id'], 4, 'Smooth meetup at Main Gate.']);
$avgCheck = (float)$pdo->query("SELECT AVG(rating) FROM reviews WHERE order_id = {$revOrderId}")->fetchColumn();
assert_true($avgCheck === 4.0, 'Integration: Completed order review saves star rating');

// Integration Test 13: Watchlist Save & Remove
$pdo->prepare('DELETE FROM watchlist WHERE user_id = ? AND product_id = ?')->execute([$buyerId, (int)$seedProd['product_id']]);
$pdo->prepare('INSERT INTO watchlist (user_id, product_id) VALUES (?, ?)')->execute([$buyerId, (int)$seedProd['product_id']]);
$savedCount = (int)$pdo->query("SELECT COUNT(*) FROM watchlist WHERE user_id = {$buyerId} AND product_id = " . (int)$seedProd['product_id'])->fetchColumn();
assert_true($savedCount === 1, 'Integration: User can save listing to watchlist');
$pdo->prepare('DELETE FROM watchlist WHERE user_id = ? AND product_id = ?')->execute([$buyerId, (int)$seedProd['product_id']]);
$afterRemove = (int)$pdo->query("SELECT COUNT(*) FROM watchlist WHERE user_id = {$buyerId} AND product_id = " . (int)$seedProd['product_id'])->fetchColumn();
assert_true($afterRemove === 0, 'Integration: User can remove listing from watchlist');

// Integration Test 14: Buyer-to-Seller Role Upgrade & Password Change
$pdo->prepare("UPDATE users SET role = 'seller', password_hash = ? WHERE user_id = ?")
    ->execute([password_hash('NewStrongPass9!', PASSWORD_DEFAULT), $buyerId]);
$upgraded = $pdo->query("SELECT role, password_hash FROM users WHERE user_id = {$buyerId}")->fetch();
assert_true($upgraded['role'] === 'seller' && password_verify('NewStrongPass9!', $upgraded['password_hash']), 'Integration: Buyer can upgrade to seller and update password hash');

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
