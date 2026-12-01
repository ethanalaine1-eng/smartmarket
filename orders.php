<?php
/**
 * Orders & Campus Meetup Reservations Page
 * Buyers track meetup requests & leave seller reviews on completed orders;
 * Sellers confirm, complete, or cancel orders.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

$pdo = get_db();
$user = require_login();
$userId = (int)$user['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? 'update_status');
    $orderId = (int)($_POST['order_id'] ?? 0);

    $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_id = ? LIMIT 1');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        set_flash('error', 'Order not found.');
        redirect_to('orders.php');
    }

    $isSeller = (int)$order['seller_id'] === $userId;
    $isBuyer = (int)$order['buyer_id'] === $userId;
    $isAdmin = $user['role'] === 'admin';

    if ($action === 'leave_review') {
        if (!$isBuyer || $order['status'] !== 'completed') {
            set_flash('error', 'Only the buyer of a completed order can leave a review.');
            redirect_to('orders.php');
        }
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = trim((string)($_POST['comment'] ?? ''));
        if ($rating < 1 || $rating > 5) {
            set_flash('error', 'Please choose a rating between 1 and 5 stars.');
            redirect_to('orders.php');
        }
        try {
            $revIns = $pdo->prepare('INSERT INTO reviews (order_id, reviewer_id, seller_id, rating, comment) VALUES (?, ?, ?, ?, ?)');
            $revIns->execute([$orderId, $userId, (int)$order['seller_id'], $rating, $comment]);
            set_flash('success', 'Thank you! Your seller review has been published.');
        } catch (Throwable $e) {
            set_flash('warning', 'You have already reviewed this order.');
        }
        redirect_to('orders.php');
    }

    if (!$isSeller && !$isBuyer && !$isAdmin) {
        set_flash('error', 'Permission denied.');
        redirect_to('orders.php');
    }

    $newStatus = (string)($_POST['status'] ?? '');
    $allowed = false;
    if (($isSeller || $isAdmin) && in_array($newStatus, ['confirmed', 'completed', 'cancelled'], true)) {
        $allowed = true;
    } elseif ($isBuyer && $newStatus === 'cancelled' && in_array($order['status'], ['pending', 'confirmed'], true)) {
        $allowed = true;
    }

    if ($allowed) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE orders SET status = ? WHERE order_id = ?')->execute([$newStatus, $orderId]);
            if ($newStatus === 'confirmed') {
                $pdo->prepare("UPDATE products SET status = 'reserved' WHERE product_id = ? AND status = 'available'")->execute([(int)$order['product_id']]);
            } elseif ($newStatus === 'completed') {
                $pdo->prepare("UPDATE products SET status = 'sold' WHERE product_id = ?")->execute([(int)$order['product_id']]);
            } elseif ($newStatus === 'cancelled') {
                $pdo->prepare("UPDATE products SET status = 'available' WHERE product_id = ? AND status = 'reserved'")->execute([(int)$order['product_id']]);
            }
            $pdo->commit();
            set_flash('success', 'Order #' . $orderId . ' updated to ' . ucfirst($newStatus) . '.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('error', 'Could not update order.');
        }
    }

    redirect_to('orders.php');
}

$ordersStmt = $pdo->prepare(
    "SELECT o.*, p.title AS product_title, p.image_path,
            b.full_name AS buyer_name, b.phone AS buyer_phone,
            s.full_name AS seller_name, s.phone AS seller_phone,
            r.review_id, r.rating AS review_rating
     FROM orders o
     JOIN products p ON o.product_id = p.product_id
     JOIN users b ON o.buyer_id = b.user_id
     JOIN users s ON o.seller_id = s.user_id
     LEFT JOIN reviews r ON r.order_id = o.order_id
     WHERE o.buyer_id = ? OR o.seller_id = ?
     ORDER BY o.created_at DESC, o.order_id DESC"
);
$ordersStmt->execute([$userId, $userId]);
$orders = $ordersStmt->fetchAll();

$pageTitle = 'Orders & Meetup Reservations';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="page-head">
        <div>
            <h1>Orders &amp; Meetup Reservations</h1>
            <p class="text-muted" style="margin:0.2rem 0 0;">Track campus meetup reservations and inspection handoffs (payment completed on inspection).</p>
        </div>
        <a href="index.php#catalog" class="btn btn-outline">Browse Listings</a>
    </div>

    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <h3>No orders or reservations yet</h3>
            <p>Reserve an item from any listing page to coordinate pickup at a Maseno campus zone.</p>
            <a href="index.php#catalog" class="btn btn-primary mt-1">Explore Marketplace</a>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order / Item</th>
                            <th>Counterparty</th>
                            <th>Meetup Zone</th>
                            <th>Agreed Price</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $ord): ?>
                            <?php
                            $iAmSeller = (int)$ord['seller_id'] === $userId;
                            $iAmBuyer = (int)$ord['buyer_id'] === $userId;
                            ?>
                            <tr>
                                <td>
                                    <div class="table-item">
                                        <img src="<?= e(product_image_url($ord['image_path'])) ?>" alt="">
                                        <div>
                                            <a href="product.php?id=<?= (int)$ord['product_id'] ?>" style="font-weight:600; color:var(--text);">
                                                <?= e($ord['product_title']) ?>
                                            </a>
                                            <div class="text-muted" style="font-size:0.77rem;">
                                                Order #ORD-<?= str_pad((string)$ord['order_id'], 4, '0', STR_PAD_LEFT) ?> &bull; <?= e(time_ago($ord['created_at'])) ?>
                                            </div>
                                            <?php if (!empty($ord['notes'])): ?>
                                                <div class="text-muted" style="font-size:0.78rem;">Note: <?= e($ord['notes']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong><?= $iAmSeller ? 'Buyer: ' . e($ord['buyer_name']) : 'Seller: ' . e($ord['seller_name']) ?></strong>
                                    <div class="text-muted" style="font-size:0.78rem;"><?= $iAmSeller ? e($ord['buyer_phone']) : e($ord['seller_phone']) ?></div>
                                </td>
                                <td><?= e($ord['meetup_location']) ?></td>
                                <td><strong><?= format_kes($ord['agreed_price']) ?></strong></td>
                                <td><span class="badge <?= status_badge_class($ord['status'] === 'confirmed' ? 'reserved' : ($ord['status'] === 'completed' ? 'available' : ($ord['status'] === 'cancelled' ? 'removed' : 'pending'))) ?>"><?= e($ord['status']) ?></span></td>
                                <td>
                                    <div style="display:flex; gap:0.4rem; flex-wrap:wrap; align-items:center;">
                                        <?php if (in_array($ord['status'], ['pending', 'confirmed'], true)): ?>
                                            <form method="post" action="orders.php" style="display:inline-flex; gap:0.35rem; flex-wrap:wrap;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="order_id" value="<?= (int)$ord['order_id'] ?>">
                                                <?php if ($iAmSeller && $ord['status'] === 'pending'): ?>
                                                    <button type="submit" name="status" value="confirmed" class="btn btn-sm btn-primary">Confirm</button>
                                                <?php endif; ?>
                                                <?php if ($iAmSeller): ?>
                                                    <button type="submit" name="status" value="completed" class="btn btn-sm btn-outline">Mark Completed</button>
                                                <?php endif; ?>
                                                <button type="submit" name="status" value="cancelled" class="btn btn-sm btn-danger">Cancel</button>
                                            </form>
                                        <?php elseif ($ord['status'] === 'completed' && $iAmBuyer): ?>
                                            <?php if (!empty($ord['review_id'])): ?>
                                                <span class="verified-badge">&#9733; Rated <?= (int)$ord['review_rating'] ?>/5</span>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-sm btn-outline" data-open-modal="reviewModal<?= (int)$ord['order_id'] ?>">
                                                    &#9733; Rate Seller
                                                </button>
                                                <div class="modal-backdrop" id="reviewModal<?= (int)$ord['order_id'] ?>" role="dialog" aria-modal="true">
                                                    <div class="modal-card">
                                                        <div style="display:flex; justify-content:space-between; align-items:center;">
                                                            <h3 style="margin:0;">Rate Seller: <?= e($ord['seller_name']) ?></h3>
                                                            <button type="button" class="alert-close" data-close-modal>&times;</button>
                                                        </div>
                                                        <p class="text-muted" style="font-size:0.85rem;">Item: <?= e($ord['product_title']) ?></p>
                                                        <form method="post" action="orders.php">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="action" value="leave_review">
                                                            <input type="hidden" name="order_id" value="<?= (int)$ord['order_id'] ?>">
                                                            <div class="form-group">
                                                                <label>Rating</label>
                                                                <select name="rating" class="form-control" required>
                                                                    <option value="5">5 Stars — Excellent</option>
                                                                    <option value="4">4 Stars — Good</option>
                                                                    <option value="3">3 Stars — Okay</option>
                                                                    <option value="2">2 Stars — Below Average</option>
                                                                    <option value="1">1 Star — Poor</option>
                                                                </select>
                                                            </div>
                                                            <div class="form-group">
                                                                <label>Comment</label>
                                                                <textarea name="comment" rows="3" class="form-control" placeholder="Share your experience with punctuality and item condition..."></textarea>
                                                            </div>
                                                            <div style="display:flex; justify-content:flex-end; gap:0.5rem;">
                                                                <button type="button" class="btn btn-outline" data-close-modal>Cancel</button>
                                                                <button type="submit" class="btn btn-primary">Submit Review</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
