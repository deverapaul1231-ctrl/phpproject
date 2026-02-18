<?php
session_start();
if (!isset($_SESSION['username'])) { header("Location: index.php"); exit(); }

$conn = new mysqli("localhost", "root", "", "youschool");
$quiz_title = $_GET['title'];

// Kunin ang mga tanong para sa quiz na ito
$stmt = $conn->prepare("SELECT * FROM quiz_questions WHERE quiz_title = ?");
$stmt->bind_param("s", $quiz_title);
$stmt->execute();
$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Taking Quiz: <?php echo htmlspecialchars($quiz_title); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f4f7f6; padding: 40px; }
        .quiz-container { max-width: 600px; margin: auto; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .question { margin-bottom: 20px; display: none; }
        .question.active { display: block; }
        .option { display: block; background: #eee; padding: 10px; margin: 5px 0; border-radius: 8px; cursor: pointer; transition: 0.3s; }
        .option:hover { background: #ddd; }
        input[type="radio"] { margin-right: 10px; }
        .btn-next { background: #1b1464; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; float: right; }
    </style>
</head>
<body>
    <div class="quiz-container" id="quiz-box">
        <h2 style="color: #1b1464;"><?php echo htmlspecialchars($quiz_title); ?></h2>
        <hr><br>

        <form id="quizForm">
            <?php foreach($questions as $index => $q): ?>
                <div class="question <?php echo $index === 0 ? 'active' : ''; ?>" id="q-<?php echo $index; ?>">
                    <p><strong>Question <?php echo $index + 1; ?>:</strong></p>
                    <p><?php echo htmlspecialchars($q['question']); ?></p><br>
                    
                    <label class="option"><input type="radio" name="ans-<?php echo $index; ?>" value="<?php echo htmlspecialchars($q['choice_a']); ?>" required> <?php echo htmlspecialchars($q['choice_a']); ?></label>
                    <label class="option"><input type="radio" name="ans-<?php echo $index; ?>" value="<?php echo htmlspecialchars($q['choice_b']); ?>"> <?php echo htmlspecialchars($q['choice_b']); ?></label>
                    <label class="option"><input type="radio" name="ans-<?php echo $index; ?>" value="<?php echo htmlspecialchars($q['choice_c']); ?>"> <?php echo htmlspecialchars($q['choice_c']); ?></label>
                    <label class="option"><input type="radio" name="ans-<?php echo $index; ?>" value="<?php echo htmlspecialchars($q['choice_d']); ?>"> <?php echo htmlspecialchars($q['choice_d']); ?></label>
                    
                    <input type="hidden" id="correct-<?php echo $index; ?>" value="<?php echo htmlspecialchars($q['correct_answer']); ?>">
                </div>
            <?php endforeach; ?>

            <br>
            <button type="button" class="btn-next" onclick="nextQuestion()">Next</button>
        </form>
    </div>

    <script>
        let currentQ = 0;
        const totalQ = <?php echo count($questions); ?>;
        let score = 0;

        function nextQuestion() {
            const selected = document.querySelector(`input[name="ans-${currentQ}"]:checked`);
            if(!selected) return alert("Please select an answer!");

            // Check if correct
            const correctAnswer = document.getElementById(`correct-${currentQ}`).value;
            if(selected.value === correctAnswer) {
                score++;
            }

            document.getElementById(`q-${currentQ}`).classList.remove('active');
            currentQ++;

            if(currentQ < totalQ) {
                document.getElementById(`q-${currentQ}`).classList.add('active');
                if(currentQ === totalQ - 1) document.querySelector('.btn-next').innerText = "Finish";
            } else {
                saveResult();
            }
        }

        function saveResult() {
            const data = {
                quiz_title: "<?php echo $quiz_title; ?>",
                score: score,
                total_questions: totalQ
            };

            fetch('save_score.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(res => {
                alert(`Quiz Finished! Your score: ${score}/${totalQ}`);
                window.location.href = 'student_quizzes.php';
            });
        }
    </script>
</body>
</html>