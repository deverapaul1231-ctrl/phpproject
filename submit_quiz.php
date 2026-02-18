<?php
session_start();
header('Content-Type: application/json');
$conn = new mysqli("localhost", "root", "", "youschool");

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!empty($data) && isset($_SESSION['username'])) {
    $username = $_SESSION['username'];
    $title = $data['quiz_title'];
    $score = $data['score'];
    $total = $data['total_questions'];
    $percent = ($score / $total) * 100;

    $stmt = $conn->prepare("INSERT INTO quiz_results (username, quiz_title, score, total_questions, percentage) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssiid", $username, $title, $score, $total, $percent);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error"]);
    }
}
?>