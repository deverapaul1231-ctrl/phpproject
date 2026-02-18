<?php
session_start();
header('Content-Type: application/json');

$host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "youschool";
$conn = new mysqli($host, $db_user, $db_pass, $db_name);

$user = $_SESSION['username']; // Kunin ang pangalan ng naka-login

// SQL Query: Kukunin lang ang grades na pagmamay-ari ng user na ito
$sql = "SELECT quiz_title, max_score, total_questions, max_percentage 
        FROM grades 
        WHERE username = ? 
        ORDER BY date_taken DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $user);
$stmt->execute();
$result = $stmt->get_result();

$grades = [];
while ($row = $result->fetch_assoc()) {
    $grades[] = $row;
}

echo json_encode($grades); // Ito ang babasahin ng JavaScript sa dashboard.php
?>