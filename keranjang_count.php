<?php
session_start();

$total_item = 0;

if (isset($_SESSION['keranjang'])) {
    $total_item = array_sum(
        array_column($_SESSION['keranjang'], 'qty')
    );
}

header('Content-Type: application/json');

echo json_encode([
    'total_item' => $total_item
]);
