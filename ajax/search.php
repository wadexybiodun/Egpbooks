<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
$query = $_GET['q'] ?? '';
if (strlen($query) < 2) jsonResponse(['books' => []]);
$books = searchBooks($query, 8);
jsonResponse(['books' => $books]);
