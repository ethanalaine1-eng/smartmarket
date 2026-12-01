<?php
/**
 * Create / Edit Product Listing Form
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

$pdo = get_db();
$user = require_role(['seller', 'admin']);
$userId = (int)$user['user_id'];

$productId = (int)($_GET['id'] ?? $_POST['product_id'] ?? 0);
$editing = $productId > 0;
$existing = null;

if ($editing) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE product_id = ? LIMIT 1');
    $stmt->execute([$productId]);
    $existing = $stmt->fetch();
    if (!$existing || ((int)$existing['seller_id'] !== $userId && $user['role'] !== 'admin')) {
        set_flash('error', 'Listing not found or you do not have permission to edit it.');
        redirect_to('dashboard.php');
    }
}

$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name ASC')->fetchAll();
$errors = [];

$form = [
    'title'             => $existing['title'] ?? '',
    'category_id'       => (int)($existing['category_id'] ?? ($categories[0]['category_id'] ?? 1)),
    'price'             => $existing['price'] ?? '',
    'product_condition' => $existing['product_condition'] ?? 'Used - Good',
    'location'          => $existing['location'] ?? ($user['campus_location'] ?: 'Siriba Campus'),
    'status'            => $existing['status'] ?? 'available',
    'description'       => $existing['description'] ?? '',
    'image_path'        => $existing['image_path'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $form['title']             = trim((string)($_POST['title'] ?? ''));
    $form['category_id']       = (int)($_POST['category_id'] ?? 0);
    $form['price']             = trim((string)($_POST['price'] ?? ''));
    $form['product_condition'] = trim((string)($_POST['product_condition'] ?? 'Used - Good'));
    $form['location']          = trim((string)($_POST['location'] ?? 'Siriba Campus'));
    $form['status']            = trim((string)($_POST['status'] ?? 'available'));
    $form['description']       = trim((string)($_POST['description'] ?? ''));

    if (mb_strlen($form['title']) < 4) {
        $errors[] = 'Product title must be at least 4 characters.';
    }
    if ($form['category_id'] <= 0) {
        $errors[] = 'Please choose a valid product category.';
    }
    if (!is_numeric($form['price']) || (float)$form['price'] <= 0) {
        $errors[] = 'Price must be a valid positive amount in KES.';
    }
    if (mb_strlen($form['description']) < 15) {
        $errors[] = 'Please provide a clear description (at least 15 characters).';
    }
    if (!in_array($form['product_condition'], PRODUCT_CONDITIONS, true)) {
        $form['product_condition'] = 'Used - Good';
    }
    if (!in_array($form['location'], CAMPUS_LOCATIONS, true)) {
        $form['location'] = 'Siriba Campus';
    }
    if (!in_array($form['status'], ['available', 'reserved', 'sold'], true)) {
        $form['status'] = 'available';
    }

    $uploadedPath = $form['image_path'];
    if (empty($errors) && isset($_FILES['image'])) {
        $uploadResult = handle_product_image_upload($_FILES['image']);
        if (!$uploadResult['ok']) {
            $errors[] = $uploadResult['error'];
        } elseif ($uploadResult['path'] !== null) {
            $uploadedPath = $uploadResult['path'];
        }
    }

    if (empty($errors)) {
        if ($editing) {
            $upd = $pdo->prepare(
                'UPDATE products
                 SET category_id = ?, title = ?, description = ?, price = ?, product_condition = ?, location = ?, image_path = ?, status = ?
                 WHERE product_id = ?'
            );
            $upd->execute([
                $form['category_id'],
                $form['title'],
                $form['description'],
                (float)$form['price'],
                $form['product_condition'],
                $form['location'],
                $uploadedPath ?: null,
                $form['status'],
                $productId,
            ]);
            set_flash('success', 'Listing updated successfully.');
            redirect_to('product.php?id=' . $productId);
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO products (seller_id, category_id, title, description, price, product_condition, location, image_path, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $userId,
                $form['category_id'],
                $form['title'],
                $form['description'],
                (float)$form['price'],
                $form['product_condition'],
                $form['location'],
                $uploadedPath ?: null,
                $form['status'],
            ]);
            $newId = (int)$pdo->lastInsertId();
            set_flash('success', 'Your item is now live on Maseno SmartMarket!');
            redirect_to('product.php?id=' . $newId);
        }
    }
}

$pageTitle = $editing ? 'Edit Listing' : 'Post New Listing';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container form-wrap">
    <div class="page-head">
        <h1><?= $editing ? 'Edit Listing' : 'Post a New Item' ?></h1>
        <a href="dashboard.php" class="btn btn-outline">&larr; Back to Seller Hub</a>
    </div>

    <div class="card">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error mb-2">
                <ul style="margin:0; padding-left:1.1rem;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form id="listingForm" method="post" action="listing_form.php<?= $editing ? '?id=' . $productId : '' ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <?php if ($editing): ?>
                <input type="hidden" name="product_id" value="<?= $productId ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="title">Item Title</label>
                <input type="text" id="title" name="title" class="form-control" value="<?= e($form['title']) ?>" required placeholder="e.g. HP ProBook 430 G6 or CIT 204 Textbook">
            </div>

            <div class="price-row">
                <div class="form-group">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id" class="form-control" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['category_id'] ?>" <?= (int)$form['category_id'] === (int)$cat['category_id'] ? 'selected' : '' ?>>
                                <?= e($cat['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="price">Price (KES)</label>
                    <input type="number" id="price" name="price" class="form-control" min="1" step="1" value="<?= e((string)$form['price']) ?>" required placeholder="e.g. 1500">
                </div>
            </div>

            <div class="price-row">
                <div class="form-group">
                    <label for="product_condition">Condition</label>
                    <select id="product_condition" name="product_condition" class="form-control">
                        <?php foreach (PRODUCT_CONDITIONS as $cond): ?>
                            <option value="<?= e($cond) ?>" <?= $form['product_condition'] === $cond ? 'selected' : '' ?>><?= e($cond) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="location">Pickup / Campus Zone</label>
                    <select id="location" name="location" class="form-control">
                        <?php foreach (CAMPUS_LOCATIONS as $loc): ?>
                            <option value="<?= e($loc) ?>" <?= $form['location'] === $loc ? 'selected' : '' ?>><?= e($loc) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <?php if ($editing): ?>
                <div class="form-group">
                    <label for="status">Listing Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="available" <?= $form['status'] === 'available' ? 'selected' : '' ?>>Available</option>
                        <option value="reserved" <?= $form['status'] === 'reserved' ? 'selected' : '' ?>>Reserved</option>
                        <option value="sold" <?= $form['status'] === 'sold' ? 'selected' : '' ?>>Sold</option>
                    </select>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label for="description">Detailed Description</label>
                <textarea id="description" name="description" rows="4" class="form-control" required
                    placeholder="Describe specs, condition, accessories included, and preferred meetup points around Maseno..."><?= e($form['description']) ?></textarea>
            </div>

            <div class="form-group">
                <label for="productImageInput">Product Photo <small class="text-muted">(JPG, PNG, WebP up to 3 MB)</small></label>
                <input type="file" id="productImageInput" name="image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                <div class="mt-1">
                    <img id="productImagePreview"
                         src="<?= $form['image_path'] ? e(product_image_url($form['image_path'])) : '' ?>"
                         alt="Preview"
                         style="max-height:180px; border-radius:8px; border:1px solid var(--border); <?= $form['image_path'] ? '' : 'display:none;' ?>">
                </div>
            </div>

            <div style="display:flex; gap:0.75rem; justify-content:flex-end;">
                <a href="dashboard.php" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary"><?= $editing ? 'Save Changes' : 'Publish Listing' ?></button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
