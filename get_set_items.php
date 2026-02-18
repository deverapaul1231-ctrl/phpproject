<?php
header('Content-Type: application/json');

// Database Connection
$conn = new mysqli("localhost", "root", "", "youschool");

if ($conn->connect_error) {
    echo json_encode(["error" => "Connection failed"]);
    exit();
}

if (isset($_GET['title'])) {
    $title = $_GET['title'];
    
    // Kunin ang lahat ng details pati choices para sa preview
    $stmt = $conn->prepare("SELECT question, choice_a, choice_b, choice_c, choice_d, correct_answer FROM quiz_questions WHERE quiz_title = ?");
    $stmt->bind_param("s", $title);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $items = [];
    while($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    
    // Siguraduhin na JSON ang ibabalik kahit empty ang array
    echo json_encode($items);
} else {
    echo json_encode(["error" => "No title provided"]);
}
?>