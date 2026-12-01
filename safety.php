<?php
/**
 * Campus Safety Guidelines & About Maseno SmartMarket
 */

declare(strict_types=1);

$pageTitle = 'Campus Safety Guide & About';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container mt-2">
    <div class="page-head">
        <div>
            <h1>Campus Safety Guide &amp; About the System</h1>
            <p class="text-muted" style="margin:0.2rem 0 0;">Safe trading practices for Maseno University students and local traders.</p>
        </div>
        <a href="index.php" class="btn btn-primary">Browse Marketplace</a>
    </div>

    <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));">
        <div class="card">
            <h2 style="margin-top:0; font-size:1.1rem; color:var(--primary);">1. Meet in Public Campus Spots</h2>
            <p class="text-muted" style="margin-bottom:0;">
                Arrange item inspections during daylight hours at busy, well-lit locations such as Maseno Main Gate, the Student Center, or near Lecture Halls. Avoid isolated rooms when meeting first-time sellers or buyers.
            </p>
        </div>
        <div class="card">
            <h2 style="margin-top:0; font-size:1.1rem; color:var(--primary);">2. Inspect Before Paying</h2>
            <p class="text-muted" style="margin-bottom:0;">
                Always test electronics (battery, ports, screen) and inspect textbooks or hostel equipment in person before paying. Do not send advance M-Pesa deposits for unverified listings.
            </p>
        </div>
        <div class="card">
            <h2 style="margin-top:0; font-size:1.1rem; color:var(--primary);">3. Keep Enquiries on Platform</h2>
            <p class="text-muted" style="margin-bottom:0;">
                Use the built-in <strong>Messages</strong> thread so your enquiry history, agreed price, and meetup details stay tied to the specific listing ID. Report suspicious posts immediately.
            </p>
        </div>
    </div>

    <div class="card mt-2">
        <h2 style="margin-top:0; font-size:1.2rem;">About This Project</h2>
        <p>
            <strong>Maseno SmartMarket</strong> is the prototype web application for the Group IT Project Proposal:
            <em>&ldquo;Smart Online Marketplace System for Buying and Selling Goods Within Maseno University&rdquo;</em>
            (School of Computing and Informatics, Department of Information Technology).
        </p>
        <div class="spec-list" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
            <div class="spec-item">
                <small>Core Roles Implemented</small>
                <strong>Buyer, Seller &amp; Administrator</strong>
            </div>
            <div class="spec-item">
                <small>Database Entities (ERD)</small>
                <strong>Users, Categories, Products, Inquiries, Messages, Reports</strong>
            </div>
            <div class="spec-item">
                <small>Security Controls</small>
                <strong>PDO Prepared Statements, Bcrypt Hashing, CSRF Tokens, RBAC, XSS Escaping</strong>
            </div>
            <div class="spec-item">
                <small>Payment Scope</small>
                <strong>Listing &amp; Enquiry Coordination (Direct Inspection Payment)</strong>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
