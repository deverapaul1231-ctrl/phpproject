<?php
header('Content-Type: application/json');
$conn = new mysqli("localhost", "root", "", "youschool");

if ($conn->connect_error) {
    echo json_encode(["error" => "Connection failed"]);
    exit();
}

// 1. Kunin ang lahat ng unique Quiz Titles mula sa questions table
$quiz_res = $conn->query("SELECT DISTINCT quiz_title FROM quiz_questions");
$quizzes = [];
while($q = $quiz_res->fetch_assoc()) { 
    $quizzes[] = $q['quiz_title']; 
}

// 2. Kunin ang lahat ng Students
$student_res = $conn->query("SELECT USERNAME FROM accounts WHERE LOWER(USERNAME) != 'admin'");
$students = [];

while($s = $student_res->fetch_assoc()) {
    $user = $s['USERNAME'];
    $grades = [];
    
    // Ginagamit ang student_scores table para sa grades
    $score_sql = "SELECT quiz_title, percentage FROM student_scores WHERE student_name = ?";
    $stmt = $conn->prepare($score_sql);
    
    // Check kung exist ang table para iwas error
    if ($stmt) {
        $stmt->bind_param("s", $user);
        $stmt->execute();
        $score_res = $stmt->get_result();
        while($g = $score_res->fetch_assoc()) {
            $grades[] = $g;
        }
    }

    $students[] = [
        'name' => $user,
        'grades' => $grades
    ];
}

echo json_encode(['quizzes' => $quizzes, 'students' => $students]);
?>