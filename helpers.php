<?php
/**
 * General View, Formatting, Validation & Upload Helpers
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function user_initials(string $fullName): string
{
    $parts = preg_split('/\s+/', trim($fullName)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        if ($p !== '') {
            $initials .= mb_strtoupper(mb_substr($p, 0, 1));
        }
    }
    return $initials !== '' ? $initials : 'U';
}

function format_kes(float|int|string $amount): string
{
    return 'KES ' . number_format((float)$amount, 0, '.', ',');
}

function time_ago(string $datetime): string
{
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return $datetime;
    }
    $diff = time() - $timestamp;
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        $mins = (int)floor($diff / 60);
        return $mins . ' min' . ($mins === 1 ? '' : 's') . ' ago';
    }
    if ($diff < 86400) {
        $hrs = (int)floor($diff / 3600);
        return $hrs . ' hr' . ($hrs === 1 ? '' : 's') . ' ago';
    }
    if ($diff < 604800) {
        $days = (int)floor($diff / 86400);
        return $days . ' day' . ($days === 1 ? '' : 's') . ' ago';
    }
    return date('M j, Y', $timestamp);
}

function status_badge_class(string $status): string
{
    return match ($status) {
        'available', 'active', 'resolved' => 'badge-success',
        'reserved', 'pending', 'open', 'reviewed' => 'badge-warning',
        'sold', 'responded', 'closed' => 'badge-info',
        'removed', 'suspended', 'dismissed' => 'badge-danger',
        default => 'badge-neutral',
    };
}

function handle_product_image_upload(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Image upload failed. Please try a smaller file.'];
    }

    if (($file['size'] ?? 0) > UPLOAD_MAX_BYTES) {
        return ['ok' => false, 'error' => 'Image must be 3 MB or smaller.'];
    }

    $tmpName = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmpName)) {
        return ['ok' => false, 'error' => 'Invalid upload source.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    if (!isset($allowed[$mime]) || @getimagesize($tmpName) === false) {
        return ['ok' => false, 'error' => 'Only valid JPG, PNG, WebP, or GIF images are allowed.'];
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }

    $filename = 'item_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $dest = UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmpName, $dest)) {
        return ['ok' => false, 'error' => 'Could not save uploaded image.'];
    }

    return ['ok' => true, 'path' => 'uploads/' . $filename];
}

function product_image_url(?string $imagePath): string
{
    if (!empty($imagePath)) {
        $fullPath = __DIR__ . '/../public/' . ltrim($imagePath, '/');
        if (file_exists($fullPath)) {
            return $imagePath;
        }
    }
    return 'assets/img/placeholder-item.svg';
}

function redirect_to(string $url): never
{
    header('Location: ' . $url);
    exit;
}
