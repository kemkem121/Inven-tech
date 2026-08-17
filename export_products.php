<?php
session_start();
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}
include "db.php";

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="products_'.date('Y-m-d').'.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['ID', 'Product Name', 'Brand', 'Category', 'Supplier', 'Quantity', 'Price']);

$query = "SELECT p.*, c.category_name, s.supplier_name 
          FROM products p
          LEFT JOIN categories c ON p.category_id = c.category_id
          LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id";
$result = mysqli_query($conn, $query);

while($row = mysqli_fetch_assoc($result)) {
    fputcsv($output, [
        $row['product_id'],
        $row['product_name'],
        $row['brand'],
        $row['category_name'],
        $row['supplier_name'],
        $row['quantity'],
        $row['price']
    ]);
}
fclose($output);
?>