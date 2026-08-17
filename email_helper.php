<?php
function sendEmailNotification($to, $subject, $message) {
    // Use PHPMailer or mail() function
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Inventory System <noreply@inventech.com>" . "\r\n";
    
    return mail($to, $subject, $message, $headers);
}

function sendRequestStatusEmail($request_id, $status, $product_name, $quantity, $admin_name) {
    $subject = "Stock Request #$request_id - " . ucfirst($status);
    
    $message = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <h2>Stock Request Update</h2>
        <p>Your stock request has been <strong>" . ucfirst($status) . "</strong>.</p>
        <ul>
            <li><strong>Request ID:</strong> #$request_id</li>
            <li><strong>Product:</strong> $product_name</li>
            <li><strong>Quantity:</strong> $quantity</li>
            <li><strong>Processed by:</strong> $admin_name</li>
        </ul>
        <p><a href='http://localhost/inventory/requests.php'>View all requests</a></p>
    </body>
    </html>
    ";
    
    return $message;
}