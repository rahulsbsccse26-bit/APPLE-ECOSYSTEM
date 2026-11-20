<?php
require_once __DIR__ . '/includes/functions.php';
$q = trim($_GET['q'] ?? '');
redirect('products.php' . ($q !== '' ? '?q=' . urlencode($q) : ''));