<?php
/**
 * Database Seeder for Maseno SmartMarket
 * Populates realistic Maseno University categories, demo users, products, inquiries, messages & reports.
 */

declare(strict_types=1);

function seed_database(PDO $pdo): void
{
    $existingUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($existingUsers > 0) {
        return;
    }

    // 1. Seed Categories
    $categories = [
        ['Books & Textbooks', 'Course textbooks, revision manuals, novels & past papers', 'book'],
        ['Electronics & Accessories', 'Laptops, phones, chargers, earphones, calculators & adapters', 'laptop'],
        ['Hostel & Furniture', 'Mattresses, study desks, chairs, gas cookers, curtains & buckets', 'home'],
        ['Fashion & Clothing', 'Jackets, sneakers, hoodies, bags & casual wear', 'shirt'],
        ['Food & Commodities', 'Fresh snacks, groceries, meal deliveries & campus supplies', 'utensils'],
        ['Stationery & Printing', 'Notebooks, drawing instruments, printing & binding services', 'pen'],
        ['Services & Accommodation', 'Hostel rooms, laptop repair, tutoring & photography', 'briefcase'],
    ];

    $catStmt = $pdo->prepare('INSERT INTO categories (category_name, description, icon) VALUES (?, ?, ?)');
    foreach ($categories as $cat) {
        $catStmt->execute($cat);
    }

    $catIds = [];
    foreach ($pdo->query('SELECT category_id, category_name FROM categories') as $row) {
        $catIds[$row['category_name']] = (int)$row['category_id'];
    }

    // 2. Seed Users (all share demo password: Password123!)
    $demoHash = password_hash('Password123!', PASSWORD_DEFAULT);
    $users = [
        [
            'full_name' => 'Ethan Alaine',
            'email' => 'admin@maseno.ac.ke',
            'phone' => '0712 345 678',
            'password_hash' => $demoHash,
            'role' => 'admin',
            'status' => 'active',
            'campus_location' => 'Siriba Campus',
            'bio' => 'Platform Administrator — Maseno University School of Computing & Informatics.',
            'is_verified' => 1,
        ],
        [
            'full_name' => 'Samson Omollo',
            'email' => 'samson.seller@maseno.ac.ke',
            'phone' => '0722 410 890',
            'password_hash' => $demoHash,
            'role' => 'seller',
            'status' => 'active',
            'campus_location' => 'Nyawita',
            'bio' => '4th-year IT student & campus electronics/textbook vendor near Nyawita.',
            'is_verified' => 1,
        ],
        [
            'full_name' => 'Rael Anyango',
            'email' => 'rael.trader@maseno.ac.ke',
            'phone' => '0733 512 904',
            'password_hash' => $demoHash,
            'role' => 'seller',
            'status' => 'active',
            'campus_location' => 'Main Gate / Student Center',
            'bio' => 'Student entrepreneur selling hostel essentials, fashion & snacks.',
            'is_verified' => 1,
        ],
        [
            'full_name' => 'Mabungo Fresh & Tech',
            'email' => 'mabungo.shop@maseno.local',
            'phone' => '0790 615 223',
            'password_hash' => $demoHash,
            'role' => 'seller',
            'status' => 'active',
            'campus_location' => 'Mabungo',
            'bio' => 'Local trader serving Maseno students with affordable furniture & commodities.',
            'is_verified' => 1,
        ],
        [
            'full_name' => 'Caleb Mbugua',
            'email' => 'caleb.buyer@maseno.ac.ke',
            'phone' => '0701 884 321',
            'password_hash' => $demoHash,
            'role' => 'buyer',
            'status' => 'active',
            'campus_location' => 'College Campus',
            'bio' => '2nd-year Computer Science student looking for textbooks and accessories.',
            'is_verified' => 1,
        ],
        [
            'full_name' => 'Victor Sambaya',
            'email' => 'victor.buyer@maseno.ac.ke',
            'phone' => '0745 992 110',
            'password_hash' => $demoHash,
            'role' => 'buyer',
            'status' => 'active',
            'campus_location' => 'Tsunami Area',
            'bio' => 'Student buyer around Tsunami hostels.',
            'is_verified' => 0,
        ],
    ];

    $userStmt = $pdo->prepare(
        'INSERT INTO users (full_name, email, phone, password_hash, role, status, campus_location, bio, is_verified)
         VALUES (:full_name, :email, :phone, :password_hash, :role, :status, :campus_location, :bio, :is_verified)'
    );
    foreach ($users as $u) {
        $userStmt->execute($u);
    }

    $userIds = [];
    foreach ($pdo->query('SELECT user_id, email FROM users') as $row) {
        $userIds[$row['email']] = (int)$row['user_id'];
    }

    // 3. Seed Products
    $products = [
        [
            'seller_id' => $userIds['samson.seller@maseno.ac.ke'],
            'category_id' => $catIds['Books & Textbooks'],
            'title' => 'Database Systems & SQL Textbook (6th Ed.)',
            'description' => 'Clean copy used for CIT 204 and CIT 302. Zero torn pages, highlights only in chapter 2. Great for Computing & Informatics students.',
            'price' => 1200,
            'product_condition' => 'Used - Good',
            'location' => 'Siriba Campus',
            'image_path' => 'assets/img/products/textbook.svg',
            'status' => 'available',
        ],
        [
            'seller_id' => $userIds['samson.seller@maseno.ac.ke'],
            'category_id' => $catIds['Electronics & Accessories'],
            'title' => 'HP EliteBook 840 G5 (Core i5, 8GB RAM, 256GB SSD)',
            'description' => 'Reliable student laptop with 5+ hours battery life, backlit keyboard, and original HP charger. Available for inspection at Main Gate.',
            'price' => 28500,
            'product_condition' => 'Used - Good',
            'location' => 'Nyawita',
            'image_path' => 'assets/img/products/laptop.svg',
            'status' => 'available',
        ],
        [
            'seller_id' => $userIds['samson.seller@maseno.ac.ke'],
            'category_id' => $catIds['Electronics & Accessories'],
            'title' => 'Casio fx-991EX Scientific Calculator',
            'description' => 'Original Casio scientific calculator with solar + battery power. Allowed in university exams. Barely used.',
            'price' => 1850,
            'product_condition' => 'Like New',
            'location' => 'Siriba Campus',
            'image_path' => 'assets/img/products/calculator.svg',
            'status' => 'available',
        ],
        [
            'seller_id' => $userIds['rael.trader@maseno.ac.ke'],
            'category_id' => $catIds['Hostel & Furniture'],
            'title' => '6kg Refillable Gas Cylinder + Burner Top',
            'description' => 'Full safety-checked 6kg cylinder with brass burner head. Perfect for hostel self-catering in Nyawita or Tsunami.',
            'price' => 3400,
            'product_condition' => 'Used - Good',
            'location' => 'Tsunami Area',
            'image_path' => 'assets/img/products/gas-cooker.svg',
            'status' => 'available',
        ],
        [
            'seller_id' => $userIds['mabungo.shop@maseno.local'],
            'category_id' => $catIds['Hostel & Furniture'],
            'title' => '4x6 High-Density Foam Mattress (6 Inch)',
            'description' => 'Brand new sealed high-density hostel mattress. Free drop-off around Mabungo, Nyawita, and Siriba Gate.',
            'price' => 6200,
            'product_condition' => 'New',
            'location' => 'Mabungo',
            'image_path' => 'assets/img/products/mattress.svg',
            'status' => 'available',
        ],
        [
            'seller_id' => $userIds['rael.trader@maseno.ac.ke'],
            'category_id' => $catIds['Fashion & Clothing'],
            'title' => 'Waterproof Campus Hoodie & Rain Windbreaker',
            'description' => 'Warm fleece-lined windbreaker ideal for Maseno evening rains. Sizes M, L, and XL available in navy and forest green.',
            'price' => 1450,
            'product_condition' => 'New',
            'location' => 'Main Gate / Student Center',
            'image_path' => 'assets/img/products/hoodie.svg',
            'status' => 'available',
        ],
        [
            'seller_id' => $userIds['mabungo.shop@maseno.local'],
            'category_id' => $catIds['Food & Commodities'],
            'title' => 'Student Care Pack (2kg Rice, Cooking Oil, Sugar & Tea)',
            'description' => 'Budget-friendly weekly hostel grocery bundle packed fresh at Mabungo Market. Pickup or evening hostel delivery.',
            'price' => 950,
            'product_condition' => 'New',
            'location' => 'Mabungo',
            'image_path' => 'assets/img/products/groceries.svg',
            'status' => 'available',
        ],
        [
            'seller_id' => $userIds['rael.trader@maseno.ac.ke'],
            'category_id' => $catIds['Stationery & Printing'],
            'title' => 'A4 Spiral Notebooks Pack (5 Books) + Lab Manual Printing',
            'description' => '200-page ruled hardcover notebooks plus fast black/color project proposal printing & spiral binding near Student Center.',
            'price' => 650,
            'product_condition' => 'New',
            'location' => 'Main Gate / Student Center',
            'image_path' => 'assets/img/products/stationery.svg',
            'status' => 'reserved',
        ],
        [
            'seller_id' => $userIds['mabungo.shop@maseno.local'],
            'category_id' => $catIds['Services & Accommodation'],
            'title' => 'Single Self-Contained Hostel Room — Nyawita Annex',
            'description' => 'Tiled single room 5 minutes walk from Main Gate. Steady water supply, Wi-Fi ready, security gate. Viewing weekdays 9am-5pm.',
            'price' => 4500,
            'product_condition' => 'Service / Rental',
            'location' => 'Nyawita',
            'image_path' => 'assets/img/products/hostel.svg',
            'status' => 'available',
        ],
        [
            'seller_id' => $userIds['samson.seller@maseno.ac.ke'],
            'category_id' => $catIds['Electronics & Accessories'],
            'title' => 'Sony WH-CH520 Wireless Bluetooth Headphones',
            'description' => 'Crisp audio, USB-C fast charging, up to 50 hours battery. Ideal for library study sessions.',
            'price' => 4200,
            'product_condition' => 'Like New',
            'location' => 'College Campus',
            'image_path' => 'assets/img/products/headphones.svg',
            'status' => 'sold',
        ],
    ];

    $prodStmt = $pdo->prepare(
        'INSERT INTO products (seller_id, category_id, title, description, price, product_condition, location, image_path, status)
         VALUES (:seller_id, :category_id, :title, :description, :price, :product_condition, :location, :image_path, :status)'
    );
    foreach ($products as $p) {
        $prodStmt->execute($p);
    }

    // 4. Seed Sample Inquiries & Messages
    $laptopId = (int)$pdo->query("SELECT product_id FROM products WHERE title LIKE 'HP EliteBook%' LIMIT 1")->fetchColumn();
    $textbookId = (int)$pdo->query("SELECT product_id FROM products WHERE title LIKE 'Database Systems%' LIMIT 1")->fetchColumn();
    $calebId = $userIds['caleb.buyer@maseno.ac.ke'];
    $samsonId = $userIds['samson.seller@maseno.ac.ke'];
    $victorId = $userIds['victor.buyer@maseno.ac.ke'];

    $inqStmt = $pdo->prepare('INSERT INTO inquiries (buyer_id, product_id, message, status) VALUES (?, ?, ?, ?)');
    $inqStmt->execute([$calebId, $laptopId, 'Hi Samson, is the EliteBook still available? Can I inspect it at the Student Center tomorrow at 2 PM?', 'responded']);
    $inq1Id = (int)$pdo->lastInsertId();

    $inqStmt->execute([$victorId, $textbookId, 'Hello, is the SQL textbook price slightly negotiable for 1,000 KES?', 'open']);
    $inq2Id = (int)$pdo->lastInsertId();

    $msgStmt = $pdo->prepare(
        'INSERT INTO messages (inquiry_id, sender_id, receiver_id, product_id, message_text, is_read)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $msgStmt->execute([$inq1Id, $calebId, $samsonId, $laptopId, 'Hi Samson, is the EliteBook still available? Can I inspect it at the Student Center tomorrow at 2 PM?', 1]);
    $msgStmt->execute([$inq1Id, $samsonId, $calebId, $laptopId, 'Yes Caleb! Still available. 2 PM at the Student Center benches works great so you can test battery and ports.', 0]);
    $msgStmt->execute([$inq2Id, $victorId, $samsonId, $textbookId, 'Hello, is the SQL textbook price slightly negotiable for 1,000 KES?', 0]);

    // 5. Seed a Sample Report for Admin Moderation Demo
    $gasId = (int)$pdo->query("SELECT product_id FROM products WHERE title LIKE '6kg Refillable%' LIMIT 1")->fetchColumn();
    $repStmt = $pdo->prepare('INSERT INTO reports (reporter_id, product_id, reason, details, status) VALUES (?, ?, ?, ?, ?)');
    $repStmt->execute([
        $victorId,
        $gasId,
        'Verify safety check',
        'Please confirm whether the regulator and safety seal are included in the listed price.',
        'pending',
    ]);

    // 6. Seed Sample Meetup Orders / Reservations
    $notebookId = (int)$pdo->query("SELECT product_id FROM products WHERE title LIKE 'A4 Spiral%' LIMIT 1")->fetchColumn();
    $headphonesId = (int)$pdo->query("SELECT product_id FROM products WHERE title LIKE 'Sony WH-CH520%' LIMIT 1")->fetchColumn();
    $raelId = $userIds['rael.trader@maseno.ac.ke'];

    $ordStmt = $pdo->prepare(
        'INSERT INTO orders (buyer_id, seller_id, product_id, agreed_price, meetup_location, notes, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $ordStmt->execute([$calebId, $raelId, $notebookId, 650, 'Main Gate / Student Center', 'Pickup after 4 PM lecture.', 'confirmed']);
    $ordStmt->execute([$victorId, $samsonId, $headphonesId, 4200, 'College Campus', 'Tested & paid on inspection.', 'completed']);
    $completedOrdId = (int)$pdo->lastInsertId();

    // 7. Seed Sample Seller Review & Watchlist
    $revStmt = $pdo->prepare('INSERT INTO reviews (order_id, reviewer_id, seller_id, rating, comment) VALUES (?, ?, ?, ?, ?)');
    $revStmt->execute([$completedOrdId, $victorId, $samsonId, 5, 'Honest seller! Headphones sounded great and met right on time at College Campus.']);

    $watchStmt = $pdo->prepare('INSERT INTO watchlist (user_id, product_id) VALUES (?, ?)');
    $watchStmt->execute([$calebId, $textbookId]);
    $watchStmt->execute([$calebId, $laptopId]);
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require_once __DIR__ . '/../includes/db.php';
    $pdo = get_db();
    seed_database($pdo);
    echo "Database seeded successfully.\n";
}
