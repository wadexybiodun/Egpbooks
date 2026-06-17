<?php
$pdo = new PDO('mysql:host=localhost;port=3306;dbname=egpbooks;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

echo "=== ALL PUBLISHERS ===\n";
$q = $pdo->query('SELECT id, name, user_id FROM publishers');
foreach ($q as $r) echo "Pub {$r['id']}: {$r['name']} (user={$r['user_id']})\n";

echo "\n=== ALL BOOKS ===\n";
$q = $pdo->query('SELECT id, title, price, publisher_id FROM books');
foreach ($q as $r) echo "Book {$r['id']}: {$r['title']} price={$r['price']} pub={$r['publisher_id']}\n";

echo "\n=== ALL PURCHASES ===\n";
$q = $pdo->query('SELECT p.*, b.title, b.publisher_id FROM purchases p JOIN books b ON p.book_id = b.id');
foreach ($q as $r) echo "Purchase {$r['id']}: user={$r['user_id']} book={$r['book_id']} '{$r['title']}' pub={$r['publisher_id']} price={$r['price']} order={$r['order_id']}\n";

echo "\n=== ALL ORDERS ===\n";
$q = $pdo->query('SELECT id, order_number, total_amount, final_amount, net_amount, affiliate_id, payment_status FROM orders ORDER BY id DESC LIMIT 5');
foreach ($q as $r) echo "Order {$r['id']}: {$r['order_number']} total={$r['total_amount']} final={$r['final_amount']} net={$r['net_amount']} aff={$r['affiliate_id']} status={$r['payment_status']}\n";

echo "\n=== ALL ORDER_ITEMS ===\n";
$q = $pdo->query('SELECT id, order_id, book_id, price, item_type, commission_amount FROM order_items ORDER BY id DESC LIMIT 10');
foreach ($q as $r) echo "OrderItem {$r['id']}: order={$r['order_id']} book={$r['book_id']} price={$r['price']} type={$r['item_type']} comm={$r['commission_amount']}\n";
