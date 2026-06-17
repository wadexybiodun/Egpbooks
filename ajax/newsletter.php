<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
$email = sanitize($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonResponse(['success' => false, 'message' => 'Invalid email']);
jsonResponse(['success' => true, 'message' => 'Subscribed!']);
