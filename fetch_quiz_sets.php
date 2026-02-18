<?php
header('Content-Type: application/json');
$conn = new mysqli("localhost", "root", "", "youschool");

if ($conn->connect_error) {
    echo json_encode(["error" => "Connection failed"]);
    exit();
}

// Siguraduhin na ang table name ay quiz_questions gaya ng nasa save script mo
$sql = "SELECT quiz_title, COUNT(*) as total_items, MAX(created_at) as created_at 
        FROM quiz_questions 
        GROUP BY quiz_title 
        ORDER BY created_at DESC";

$result = $conn->query($sql);
$sets = [];

if ($result) {
    while($row = $result->fetch_assoc()) {
        $sets[] = $row;
    }
}

echo json_encode($sets);
?>