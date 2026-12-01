<?php
/**
 * Product Detail Page
 * Shows item details, seller info, inquiry submission, and suspicious listing reporting.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

$pdo = get_db();
$user = current_user();
$productId = (int)($_GET['id'] ?? $_POST['product_id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT p.*, c.category_name, u.user_id AS seller_user_id, u.full_name AS seller_name,
            u.phone AS seller_phone, u.campus_location AS seller_zone, u.is_verified AS seller_verified,
            u.bio AS seller_bio, u.created_at AS seller_joined
     FROM products p
     JOIN categories c ON p.category_id = c.category_id
     JOIN users u ON p.seller_id = u.user_id
     WHERE p.product_id = ? LIMIT 1"
);
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product || ($product['status'] === 'removed' && (!$user || $user['role'] !== 'admin'))) {
    http_response_code(404);
    $pageTitle = 'Listing Not Found';
    require_once __DIR__ . '/../includes/header.php';
    echo '<div class="container mt-2"><div class="empty-state"><h2>Listing Not Found</h2><p>This item may have been removed or does not exist.</p><a href="index.php" class="btn btn-primary">Back to Marketplace</a></div></div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// Handle POST actions: send inquiry or report listing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'send_inquiry') {
        $buyer = require_login();
        if ((int)$buyer['user_id'] === (int)$product['seller_id']) {
            set_flash('warning', 'You cannot send an enquiry on your own listing.');
            redirect_to('product.php?id=' . $productId);
        }

        $msgText = trim((string)($_POST['message'] ?? ''));
        if (mb_strlen($msgText) < 5) {
            set_flash('error', 'Please enter an enquiry message (at least 5 characters).');
            redirect_to('product.php?id=' . $productId);
        }

        $pdo->beginTransaction();
        try {
            // Check if buyer already has an open/responded inquiry for this product
            $existing = $pdo->prepare('SELECT inquiry_id FROM inquiries WHERE buyer_id = ? AND product_id = ? ORDER BY inquiry_id DESC LIMIT 1');
            $existing->execute([(int)$buyer['user_id'], $productId]);
            $inquiryId = $existing->fetchColumn();

            if (!$inquiryId) {
                $inqIns = $pdo->prepare('INSERT INTO inquiries (buyer_id, product_id, message, status) VALUES (?, ?, ?, ?)');
                $inqIns->execute([(int)$buyer['user_id'], $productId, $msgText, 'open']);
                $inquiryId = (int)$pdo->lastInsertId();
            }

            $msgIns = $pdo->prepare(
                'INSERT INTO messages (inquiry_id, sender_id, receiver_id, product_id, message_text, is_read)
                 VALUES (?, ?, ?, ?, ?, 0)'
            );
            $msgIns->execute([$inquiryId, (int)$buyer['user_id'], (int)$product['seller_id'], $productId, $msgText]);

            $pdo->commit();
            set_flash('success', 'Your enquiry has been sent to ' . $product['seller_name'] . '. Check Messages for replies.');
            redirect_to('messages.php?inquiry=' . $inquiryId);
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('error', 'Could not send enquiry. Please try again.');
            redirect_to('product.php?id=' . $productId);
        }
    }

    if ($action === 'report_listing') {
        $reporter = require_login();
        $reason = trim((string)($_POST['reason'] ?? ''));
        $details = trim((string)($_POST['details'] ?? ''));

        if ($reason === '') {
            set_flash('error', 'Please select a reason for reporting this listing.');
            redirect_to('product.php?id=' . $productId);
        }

        $repStmt = $pdo->prepare('INSERT INTO reports (reporter_id, product_id, reason, details, status) VALUES (?, ?, ?, ?, ?)');
        $repStmt->execute([(int)$reporter['user_id'], $productId, $reason, $details, 'pending']);

        set_flash('success', 'Thank you. Your report has been submitted for administrator review.');
        redirect_to('product.php?id=' . $productId);
    }

    if ($action === 'reserve_order') {
        $buyer = require_login();
        if ((int)$buyer['user_id'] === (int)$product['seller_id']) {
            set_flash('warning', 'You cannot place an order on your own listing.');
            redirect_to('product.php?id=' . $productId);
        }
        if ($product['status'] !== 'available') {
            set_flash('warning', 'Only available items can be reserved.');
            redirect_to('product.php?id=' . $productId);
        }
        $meetup = trim((string)($_POST['meetup_location'] ?? $product['location']));
        if (!in_array($meetup, CAMPUS_LOCATIONS, true)) {
            $meetup = $product['location'];
        }
        $notes = trim((string)($_POST['notes'] ?? ''));

        $ordIns = $pdo->prepare(
            'INSERT INTO orders (buyer_id, seller_id, product_id, agreed_price, meetup_location, notes, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $ordIns->execute([(int)$buyer['user_id'], (int)$product['seller_id'], $productId, (float)$product['price'], $meetup, $notes, 'pending']);
        set_flash('success', 'Meetup reservation placed! Track it on your Orders page.');
        redirect_to('orders.php');
    }

    if ($action === 'toggle_watchlist') {
        $saver = require_login();
        $existsStmt = $pdo->prepare('SELECT COUNT(*) FROM watchlist WHERE user_id = ? AND product_id = ?');
        $existsStmt->execute([(int)$saver['user_id'], $productId]);
        if ((int)$existsStmt->fetchColumn() > 0) {
            $pdo->prepare('DELETE FROM watchlist WHERE user_id = ? AND product_id = ?')->execute([(int)$saver['user_id'], $productId]);
            set_flash('info', 'Removed from your saved items.');
        } else {
            $pdo->prepare('INSERT INTO watchlist (user_id, product_id) VALUES (?, ?)')->execute([(int)$saver['user_id'], $productId]);
            set_flash('success', 'Item saved to your watchlist.');
        }
        redirect_to('product.php?id=' . $productId);
    }
}

$isSaved = false;
if ($user) {
    $savedStmt = $pdo->prepare('SELECT COUNT(*) FROM watchlist WHERE user_id = ? AND product_id = ?');
    $savedStmt->execute([(int)$user['user_id'], $productId]);
    $isSaved = (int)$savedStmt->fetchColumn() > 0;
}

$ratingStmt = $pdo->prepare('SELECT AVG(rating) AS avg_rating, COUNT(*) AS cnt FROM reviews WHERE seller_id = ?');
$ratingStmt->execute([(int)$product['seller_id']]);
$sellerRating = $ratingStmt->fetch();

// Fetch other listings from same seller
$otherStmt = $pdo->prepare(
    "SELECT product_id, title, price, image_path, status
     FROM products
     WHERE seller_id = ? AND product_id != ? AND status IN ('available', 'reserved')
     ORDER BY created_at DESC LIMIT 3"
);
$otherStmt->execute([(int)$product['seller_id'], $productId]);
$otherListings = $otherStmt->fetchAll();

$pageTitle = $product['title'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="index.php">Marketplace</a> &rsaquo;
        <a href="index.php?category=<?= (int)$product['category_id'] ?>"><?= e($product['category_name']) ?></a> &rsaquo;
        <span><?= e($product['title']) ?></span>
    </nav>

    <div class="detail-grid">
        <div>
            <div class="detail-image-wrap">
                <img src="<?= e(product_image_url($product['image_path'])) ?>" alt="<?= e($product['title']) ?>">
            </div>

            <div class="card mt-2">
                <h2 style="margin-top:0; font-size:1.15rem;">Item Description</h2>
                <p style="white-space:pre-line; margin-bottom:0;"><?= e($product['description']) ?></p>
            </div>
        </div>

        <aside style="display:flex; flex-direction:column; gap:1rem;">
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem;">
                    <span class="badge <?= status_badge_class($product['status']) ?>"><?= e($product['status']) ?></span>
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <span class="text-muted" style="font-size:0.82rem;">Posted <?= e(time_ago($product['created_at'])) ?></span>
                        <?php if ($user): ?>
                            <form method="post" action="product.php?id=<?= (int)$product['product_id'] ?>" style="margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle_watchlist">
                                <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">
                                <button type="submit" class="btn btn-sm <?= $isSaved ? 'btn-primary' : 'btn-outline' ?>" style="border-radius:999px;">
                                    <?= $isSaved ? '&#9829; Saved' : '&#9825; Save' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <h1 style="margin:0.55rem 0 0; font-size:1.45rem;"><?= e($product['title']) ?></h1>
                <div class="detail-price"><?= format_kes($product['price']) ?></div>

                <div class="spec-list">
                    <div class="spec-item">
                        <small>Category</small>
                        <strong><?= e($product['category_name']) ?></strong>
                    </div>
                    <div class="spec-item">
                        <small>Condition</small>
                        <strong><?= e($product['product_condition']) ?></strong>
                    </div>
                    <div class="spec-item">
                        <small>Pickup Zone</small>
                        <strong><?= e($product['location']) ?></strong>
                    </div>
                    <div class="spec-item">
                        <small>Listing ID</small>
                        <strong>#MSM-<?= str_pad((string)$product['product_id'], 4, '0', STR_PAD_LEFT) ?></strong>
                    </div>
                </div>

                <?php if ($user && (int)$user['user_id'] === (int)$product['seller_id']): ?>
                    <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                        <a href="listing_form.php?id=<?= (int)$product['product_id'] ?>" class="btn btn-primary" style="flex:1;">Edit My Listing</a>
                        <a href="dashboard.php" class="btn btn-outline">Seller Hub</a>
                    </div>
                <?php elseif ($product['status'] === 'sold'): ?>
                    <div class="alert alert-info">This item has already been marked as <strong>Sold</strong>.</div>
                <?php elseif ($user): ?>
                    <form method="post" action="product.php?id=<?= (int)$product['product_id'] ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="send_inquiry">
                        <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">
                        <div class="form-group">
                            <label for="inquiryMessage">Send Enquiry to Seller</label>
                            <textarea id="inquiryMessage" name="message" rows="3" class="form-control" required
                                placeholder="Ask about availability, condition, or propose a campus meetup at Student Center / Main Gate..."></textarea>
                        </div>
                        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                            <button type="submit" class="btn btn-primary" style="flex:1;">Send Enquiry &amp; Chat</button>
                            <?php if ($product['status'] === 'available'): ?>
                                <button type="button" class="btn btn-outline" data-open-modal="reserveModal">Request Meetup Order</button>
                            <?php endif; ?>
                        </div>
                    </form>
                <?php else: ?>
                    <a href="login.php?next=<?= urlencode('product.php?id=' . $productId) ?>" class="btn btn-primary" style="width:100%;">
                        Log in to Enquire &amp; Message Seller
                    </a>
                <?php endif; ?>
            </div>

            <!-- Seller Card -->
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:start; gap:0.5rem;">
                    <div>
                        <small class="text-muted">Seller Profile</small>
                        <h3 style="margin:0.15rem 0; font-size:1.05rem;">
                            <a href="seller.php?id=<?= (int)$product['seller_user_id'] ?>"><?= e($product['seller_name']) ?></a>
                        </h3>
                        <?php if ($sellerRating && (int)$sellerRating['cnt'] > 0): ?>
                            <span class="badge badge-warning" style="margin-top:0.2rem;">&#9733; <?= number_format((float)$sellerRating['avg_rating'], 1) ?> (<?= (int)$sellerRating['cnt'] ?> review<?= (int)$sellerRating['cnt'] === 1 ? '' : 's' ?>)</span>
                        <?php endif; ?>
                    </div>
                    <?php if ((int)$product['seller_verified'] === 1): ?>
                        <span class="verified-badge">&#10003; Verified</span>
                    <?php endif; ?>
                </div>
                <p class="text-muted" style="font-size:0.86rem; margin:0.4rem 0;">
                    Zone: <strong><?= e($product['seller_zone']) ?></strong>
                    <?php if ($user): ?>
                        &bull; Phone: <strong><?= e($product['seller_phone']) ?></strong>
                    <?php else: ?>
                        &bull; <em>Log in to view phone</em>
                    <?php endif; ?>
                </p>
                <?php if (!empty($product['seller_bio'])): ?>
                    <p style="font-size:0.86rem; margin:0.4rem 0 0.75rem;"><?= e($product['seller_bio']) ?></p>
                <?php endif; ?>
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
                    <a href="seller.php?id=<?= (int)$product['seller_user_id'] ?>" class="btn btn-sm btn-outline">View Seller Storefront</a>
                    <?php if ($user && (int)$user['user_id'] !== (int)$product['seller_id']): ?>
                        <button type="button" class="btn btn-sm btn-outline" data-open-modal="reportModal" style="color:var(--danger); border-color:#fecaca;">
                            Report Listing
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Safety Tips -->
            <div class="safety-box">
                <strong>Campus Safety Reminder:</strong> Meet in daylight at public spots (Maseno Main Gate, Student Center, or Lecture Hall area). Inspect the item thoroughly before paying. Avoid sending advance payments to unverified accounts.
            </div>
        </aside>
    </div>

    <?php if (!empty($otherListings)): ?>
        <section class="mt-2">
            <h2 style="font-size:1.15rem;">More from <?= e($product['seller_name']) ?></h2>
            <div class="product-grid">
                <?php foreach ($otherListings as $other): ?>
                    <article class="product-card">
                        <a href="product.php?id=<?= (int)$other['product_id'] ?>" class="product-thumb">
                            <img src="<?= e(product_image_url($other['image_path'])) ?>" alt="<?= e($other['title']) ?>">
                            <span class="badge <?= status_badge_class($other['status']) ?> badge-status"><?= e($other['status']) ?></span>
                        </a>
                        <div class="product-body">
                            <h3 class="product-title"><a href="product.php?id=<?= (int)$other['product_id'] ?>"><?= e($other['title']) ?></a></h3>
                            <div class="product-price"><?= format_kes($other['price']) ?></div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php if ($user): ?>
<div class="modal-backdrop" id="reserveModal" role="dialog" aria-modal="true" aria-labelledby="reserveTitle">
    <div class="modal-card">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <h3 id="reserveTitle" style="margin:0;">Request Campus Meetup Order</h3>
            <button type="button" class="alert-close" data-close-modal>&times;</button>
        </div>
        <p class="text-muted" style="font-size:0.86rem;">
            Reserve <strong><?= e($product['title']) ?></strong> at <strong><?= format_kes($product['price']) ?></strong>. Payment happens only in person after inspecting the item.
        </p>
        <form method="post" action="product.php?id=<?= (int)$product['product_id'] ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reserve_order">
            <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">
            <div class="form-group">
                <label for="meetupZone">Preferred Campus Meetup Spot</label>
                <select id="meetupZone" name="meetup_location" class="form-control">
                    <?php foreach (CAMPUS_LOCATIONS as $loc): ?>
                        <option value="<?= e($loc) ?>" <?= $product['location'] === $loc ? 'selected' : '' ?>><?= e($loc) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="orderNotes">Preferred Time / Notes</label>
                <textarea id="orderNotes" name="notes" rows="2" class="form-control" placeholder="e.g. Today 3:30 PM at Student Center benches"></textarea>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:0.5rem;">
                <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
                <button type="submit" class="btn btn-primary">Confirm Meetup Request</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="reportModal" role="dialog" aria-modal="true" aria-labelledby="reportTitle">
    <div class="modal-card">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <h3 id="reportTitle" style="margin:0;">Report Suspicious Listing</h3>
            <button type="button" class="alert-close" data-close-modal>&times;</button>
        </div>
        <p class="text-muted" style="font-size:0.86rem;">Reports are reviewed by Maseno SmartMarket administrators to protect the campus community.</p>
        <form method="post" action="product.php?id=<?= (int)$product['product_id'] ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="report_listing">
            <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">
            <div class="form-group">
                <label for="reportReason">Reason</label>
                <select id="reportReason" name="reason" class="form-control" required>
                    <option value="">Select a reason...</option>
                    <option value="Suspected fraud or scam">Suspected fraud or scam</option>
                    <option value="Misleading description or price">Misleading description or price</option>
                    <option value="Prohibited or unsafe item">Prohibited or unsafe item</option>
                    <option value="Item already sold / duplicate post">Item already sold / duplicate post</option>
                    <option value="Verify safety check">Other / Safety verification</option>
                </select>
            </div>
            <div class="form-group">
                <label for="reportDetails">Additional Details</label>
                <textarea id="reportDetails" name="details" rows="3" class="form-control" placeholder="Provide brief context for the moderator..."></textarea>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:0.5rem;">
                <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
                <button type="submit" class="btn btn-danger">Submit Report</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
