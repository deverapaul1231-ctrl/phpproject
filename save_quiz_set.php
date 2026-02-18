<?php
header('Content-Type: application/json');
$conn = new mysqli("localhost", "root", "", "youschool");

if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'DB Connection failed']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if (!empty($data)) {
    $success = true;
    $conn->begin_transaction(); // Para sigurado na lahat maise-save o wala lahat

    try {
        $stmt = $conn->prepare("INSERT INTO quiz_questions (quiz_title, question, choice_a, choice_b, choice_c, choice_d, correct_answer) VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        foreach ($data as $item) {
            $stmt->bind_param("sssssss", 
                $item['title'], 
                $item['question'], 
                $item['choice_a'], 
                $item['choice_b'], 
                $item['choice_c'], 
                $item['choice_d'], 
                $item['correct_answer']
            );
            $stmt->execute();
        }
        $conn->commit();
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'No data received']);
}
?>