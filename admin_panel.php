<?php
// 1. Session at Security Check
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// 2. Database Connection
$host = "localhost"; $db_user = "root"; $db_pass = ""; $db_name = "youschool";
$conn = new mysqli($host, $db_user, $db_pass, $db_name);

// --- 3. LOGIC HANDLERS ---

// A. USER LOGIC
if (isset($_GET['delete'])) {
    $userToDelete = $_GET['delete'];
    if ($userToDelete !== 'admin') {
        $stmt = $conn->prepare("DELETE FROM accounts WHERE USERNAME = ?");
        $stmt->bind_param("s", $userToDelete);
        $stmt->execute();
        echo "<script>alert('User Deleted!'); window.location.href='admin_panel.php';</script>";
    }
}

// B. SCHEDULE LOGIC
if (isset($_POST['add_schedule'])) {
    $day = $_POST['day'];
    $subject = $_POST['subject'];
    $time = $_POST['time_slot'];
    $room = $_POST['room'];

    $stmt = $conn->prepare("INSERT INTO schedules (day, subject, time_slot, room) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $day, $subject, $time, $room);
    $stmt->execute();
    header("Location: admin_panel.php?sched_success=1");
    exit();
}

if (isset($_GET['delete_sched'])) {
    $id = $_GET['delete_sched'];
    $conn->query("DELETE FROM schedules WHERE id = $id");
    header("Location: admin_panel.php?sched_deleted=1");
    exit();
}

// C. LESSON LOGIC (UPDATED & SYNCED)
if (isset($_POST['upload_lesson'])) {
    $title = $_POST['lesson_title'];
    $category = $_POST['category'];
    $type = $_POST['lesson_type'];

    if ($type === 'link') {
        $content = $_POST['canva_link'];
        $stmt = $conn->prepare("INSERT INTO lessons (title, type, content, category) VALUES (?, 'link', ?, ?)");
        $stmt->bind_param("sss", $title, $content, $category);
        $stmt->execute();
    } else {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $file_name = time() . "_" . basename($_FILES["lesson_file"]["name"]);
        $target_file = $target_dir . $file_name;
        
        if (move_uploaded_file($_FILES["lesson_file"]["tmp_name"], $target_file)) {
            // FIX: Isinasama na ang folder name sa database para sa Student Dashboard
            $db_content = "uploads/" . $file_name;
            $stmt = $conn->prepare("INSERT INTO lessons (title, type, content, category) VALUES (?, 'file', ?, ?)");
            $stmt->bind_param("sss", $title, $db_content, $category);
            $stmt->execute();
        }
    }
    header("Location: admin_panel.php?lesson_success=1");
    exit();
}

if (isset($_GET['delete_lesson'])) {
    $id = $_GET['delete_lesson'];
    $res = $conn->query("SELECT content, type FROM lessons WHERE id = $id");
    if($row = $res->fetch_assoc()) {
        // Burahin ang actual file sa uploads folder para hindi mapuno ang storage
        if($row['type'] == 'file' && file_exists($row['content'])) { 
            @unlink($row['content']); 
        }
        $conn->query("DELETE FROM lessons WHERE id = $id");
    }
    header("Location: admin_panel.php?lesson_deleted=1");
    exit();
}

// D. FETCH USERS (Filter Search)
$search_query = isset($_GET['search']) ? $_GET['search'] : "";
if ($search_query != "") {
    $search_term = "%$search_query%";
    $stmt = $conn->prepare("SELECT * FROM accounts WHERE USERNAME LIKE ? AND LOWER(USERNAME) != 'admin'");
    $stmt->bind_param("s", $search_term);
    $stmt->execute();   
    $user_result = $stmt->get_result();
} else {
    $user_result = $conn->query("SELECT * FROM accounts WHERE LOWER(USERNAME) != 'admin'");
}
$total_students = $user_result->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YouSchool - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { display: flex; height: 100vh; background-color: #f8f9fa; overflow: hidden; }

        /* Sidebar */
        .sidebar { width: 260px; background: #11144c; color: white; display: flex; flex-direction: column; padding: 20px; flex-shrink: 0; }
        .sidebar h1 { font-size: 22px; margin-bottom: 30px; text-align: center; color: #3498db; }
        .sidebar button, .sidebar a { 
            background: transparent; color: #bdc3c7; border: none; text-align: left;
            text-decoration: none; padding: 12px 15px; border-radius: 8px; margin-bottom: 5px; 
            transition: 0.3s; cursor: pointer; font-size: 14px; width: 100%; display: block;
        }
        .sidebar button:hover, .sidebar button.active, .sidebar a:hover { background: rgba(255,255,255,0.1); color: white; }

        /* Main Content */
        .main-content { flex: 1; padding: 40px; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }

        /* Tables & Cards */
        .admin-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background-color: #f1f3f9; color: #1b1464; text-align: left; padding: 15px; border: 1px solid #ddd; }
        td { padding: 15px; border: 1px solid #eee; font-size: 14px; }

        /* Buttons & Inputs */
        .btn-search { padding: 10px 20px; background: #3498db; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn-view { background: #2ecc71; color: white; padding: 6px 12px; border-radius: 5px; text-decoration: none; font-size: 12px; border:none; cursor:pointer; }
        .btn-delete { background: #ff4757; padding: 6px 12px; border-radius: 5px; color: white; text-decoration: none; font-size: 12px; border:none; cursor:pointer; }
        .form-control { width: 100%; padding: 10px; border-radius: 5px; border: 1px solid #ddd; margin-top: 5px;}
        
        /* Excel Mode */
        .excel-mode th { background: #27ae60; color: white; text-align: center; font-size: 12px; }
        .excel-mode td { text-align: center; }
        .passed { color: #27ae60; font-weight: bold; }
        .failed { color: #ff4757; font-weight: bold; }

        #details-panel { display: none; margin-top: 20px; border-left: 5px solid #3498db; }

        @media print {
            .sidebar, .btn-search, .btn-delete, .btn-view, .header, form { display: none !important; }
            .main-content { padding: 0; }
            .admin-card { box-shadow: none; border: 1px solid #000; }
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <h1>YouSchool Admin</h1>
        <button id="nav-users" onclick="showSection('users')" class="active">User Management</button>
        <button id="nav-lessons" onclick="showSection('lessons')">📚 Lesson Manager</button>
        <button id="nav-schedule" onclick="showSection('schedule')">Manage Schedule</button>
        <button id="nav-quiz-making" onclick="showSection('quiz-making')">Quiz Making</button>
        <button id="nav-view-quizzes" onclick="showSection('view-quizzes')">View Quizzes</button>
        <button id="nav-gradebook" onclick="showSection('gradebook')">📊 Gradebook</button>
        <a href="admin_signup.php">Register New Admin</a>
        <a href="logout.php" style="margin-top: auto; color: #ff4757;">Logout</a>
    </div>

    <div class="main-content">
        <div class="header">
            <h2 id="section-title">Account Management</h2>
            <div style="text-align: right;">
                <span style="font-weight: 600; color: #1b1464;">Admin: <?php echo htmlspecialchars($_SESSION['username']); ?></span><br>
                <small style="color: green;">● Online</small>
            </div>
        </div>

        <div id="dynamic-area">
            <form method="GET" action="admin_panel.php" style="display: flex; gap: 10px; margin-bottom: 20px;">
                <input type="text" name="search" class="btn-search" style="background: white; color: black; border: 1px solid #ddd; width: 300px;" 
                       placeholder="Search student username..." value="<?php echo htmlspecialchars($search_query); ?>">
                <button type="submit" class="btn-search">Search</button>
            </form>

            <div class="admin-card">
                <p style="margin-bottom: 10px; font-size: 14px; color: #666;">Total Students: <strong><?php echo $total_students; ?></strong></p>
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>PIN</th>
                            <th>Role</th>
                            <th style="text-align:center;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $user_result->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($row['USERNAME']); ?></strong></td>
                            <td><code><?php echo $row['PIN']; ?></code></td>
                            <td>Student</td>
                            <td style="text-align:center;">
                                <a href="edit_user.php?user=<?php echo urlencode($row['USERNAME']); ?>" class="btn-view" style="background:#f1c40f; color:black;">Edit</a>
                                <a href="admin_panel.php?delete=<?php echo urlencode($row['USERNAME']); ?>" class="btn-delete" onclick="return confirm('Delete this student account?')">Delete</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<script>
    function showSection(section) {
        const area = document.getElementById('dynamic-area');
        const title = document.getElementById('section-title');

        document.querySelectorAll('.sidebar button').forEach(btn => btn.classList.remove('active'));
        const activeBtn = document.getElementById('nav-' + section);
        if(activeBtn) activeBtn.classList.add('active');

        if (section === 'users') {
            window.location.href = 'admin_panel.php';
        }
        else if (section === 'lessons') {
            title.innerText = "Lesson Manager";
            area.innerHTML = `
                <div class="admin-card">
                    <h3>Upload New Lesson</h3>
                    <form method="POST" enctype="multipart/form-data" style="margin-top:15px; display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                        <div>
                            <label style="font-size:12px; font-weight:600;">Lesson Title</label>
                            <input type="text" name="lesson_title" class="form-control" required placeholder="Ex: Algebra 101">
                        </div>
                        <div>
                            <label style="font-size:12px; font-weight:600;">Category</label>
                            <input type="text" name="category" class="form-control" required placeholder="Ex: Mathematics">
                        </div>
                        <div>
                            <label style="font-size:12px; font-weight:600;">Lesson Type</label>
                            <select name="lesson_type" id="l_type" class="form-control" onchange="toggleLInput()">
                                <option value="file">File (Word, PPT, PDF)</option>
                                <option value="link">Canva / Website Link</option>
                            </select>
                        </div>
                        <div id="f-area">
                            <label style="font-size:12px; font-weight:600;">Select File</label>
                            <input type="file" name="lesson_file" class="form-control">
                        </div>
                        <div id="l-area" style="display:none;">
                            <label style="font-size:12px; font-weight:600;">Paste Link</label>
                            <input type="url" name="canva_link" class="form-control" placeholder="https://canva.com/...">
                        </div>
                        <div style="grid-column: span 2;">
                            <button type="submit" name="upload_lesson" class="btn-search" style="width:100%; background:#27ae60;">Upload Lesson</button>
                        </div>
                    </form>
                </div>
                <div class="admin-card">
                    <h3>Uploaded Lessons</h3>
                    <table>
                        <thead><tr><th>Title</th><th>Type</th><th>Category</th><th style="text-align:center;">Action</th></tr></thead>
                        <tbody>
                            <?php 
                            $l_res = $conn->query("SELECT * FROM lessons ORDER BY date_uploaded DESC");
                            while($l = $l_res->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($l['title']); ?></strong></td>
                                <td><?php echo strtoupper($l['type']); ?></td>
                                <td><?php echo htmlspecialchars($l['category']); ?></td>
                                <td style="text-align:center;">
                                    <a href="admin_panel.php?delete_lesson=<?php echo $l['id']; ?>" class="btn-delete" onclick="return confirm('Delete lesson?')">Delete</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>`;
        }
        else if (section === 'schedule') {
            title.innerText = "Manage Class Schedule";
            area.innerHTML = `
                <div class="admin-card">
                    <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 30px;">
                        <div>
                            <label style="font-size: 12px; font-weight: 600;">Day</label>
                            <select name="day" class="form-control" required>
                                <option value="Monday">Monday</option><option value="Tuesday">Tuesday</option>
                                <option value="Wednesday">Wednesday</option><option value="Thursday">Thursday</option>
                                <option value="Friday">Friday</option><option value="Saturday">Saturday</option>
                                <option value="Sunday">Sunday</option>
                            </select>
                        </div>
                        <div><label style="font-size: 12px; font-weight: 600;">Subject</label><input type="text" name="subject" class="form-control" required></div>
                        <div><label style="font-size: 12px; font-weight: 600;">Time Slot</label><input type="text" name="time_slot" class="form-control" required></div>
                        <div><label style="font-size: 12px; font-weight: 600;">Room</label><input type="text" name="room" class="form-control" required></div>
                        <div style="display: flex; align-items: flex-end;"><button type="submit" name="add_schedule" class="btn-search" style="background:#27ae60; width:100%;">Add Sched</button></div>
                    </form>
                    <table>
                        <thead><tr><th>Day</th><th>Subject</th><th>Time</th><th>Room</th><th style="text-align:center;">Action</th></tr></thead>
                        <tbody>
                            <?php
                            $s_res = $conn->query("SELECT * FROM schedules ORDER BY FIELD(day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')");
                            while($s = $s_res->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo $s['day']; ?></strong></td>
                                <td><?php echo $s['subject']; ?></td>
                                <td><?php echo $s['time_slot']; ?></td>
                                <td><?php echo $s['room']; ?></td>
                                <td style="text-align:center;"><a href="admin_panel.php?delete_sched=<?php echo $s['id']; ?>" class="btn-delete" onclick="return confirm('Delete?')">Delete</a></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>`;
        }
        else if (section === 'gradebook') {
            title.innerText = "Class Record (Excel Style)";
            area.innerHTML = `<div class="admin-card" style="overflow-x: auto;"><div style="display:flex; justify-content:space-between; margin-bottom:15px;"><p style="font-size:12px; color:#666;">Grade Formula: (Total Percentage / Quizzes Taken)</p><button class="btn-view" onclick="window.print()">🖨️ Export PDF</button></div><table class="excel-mode"><thead><tr id="gb-header"><th style="text-align:left; width:200px;">Student Name</th></tr></thead><tbody id="gb-body"><tr><td colspan="100%">Loading Grades...</td></tr></tbody></table></div>`;
            fetchGradebookData();
        } 
        else if (section === 'quiz-making') {
            title.innerText = "Create New Quiz Set";
            area.innerHTML = `<div class="admin-card" style="text-align:center; padding: 50px;"><div id="quiz-flow"><h3>Quiz Title</h3><input type="text" id="quiz-title-input" class="form-control" style="width:300px; margin: 10px auto;"><br><h3>Questions Limit</h3><input type="number" id="limit-input" class="form-control" style="width:100px; margin: 10px auto;"><br><button class="btn-search" onclick="proceedToQuestions()">Start Creating</button></div></div>`;
        }
        else if (section === 'view-quizzes') {
            title.innerText = "Quiz Sets Repository";
            area.innerHTML = `<div class="admin-card"><table><thead><tr><th>Title</th><th>Items</th><th>Date</th><th style="text-align:center;">Action</th></tr></thead><tbody id="quiz-sets-body"></tbody></table></div><div id="details-panel" class="admin-card"><h3 id="details-title" style="color:#1b1464;"></h3><div id="details-content"></div></div>`;
            refreshQuizList();
        }
    }

    function toggleLInput() {
        const type = document.getElementById('l_type').value;
        document.getElementById('f-area').style.display = type === 'file' ? 'block' : 'none';
        document.getElementById('l-area').style.display = type === 'link' ? 'block' : 'none';
    }

    // --- QUIZ & GRADEBOOK LOGIC ---
    let quizLimit = 0, currentQuestionNum = 1, quizTitle = "", temporaryQuizData = [];

    function fetchGradebookData() {
        fetch('fetch_gradebook.php').then(res => res.json()).then(data => {
            const header = document.getElementById('gb-header'), body = document.getElementById('gb-body');
            header.innerHTML = `<th style="text-align:left;">Student Name</th>`;
            if(data.quizzes) data.quizzes.forEach(q => { header.innerHTML += `<th>${q}</th>`; });
            header.innerHTML += `<th style="background:#1b1464; color:white;">Average</th>`;
            body.innerHTML = "";
            if(data.students) {
                data.students.forEach(student => {
                    let row = `<tr><td style="text-align:left;"><strong>${student.name}</strong></td>`, totalPercent = 0, count = 0;
                    data.quizzes.forEach(qTitle => {
                        let grade = student.grades.find(g => g.quiz_title === qTitle);
                        if (grade) { row += `<td>${grade.score}/${grade.total_questions}<br><small>${grade.percentage}%</small></td>`; totalPercent += parseFloat(grade.percentage); count++; } 
                        else { row += `<td style="color:#ccc">-</td>`; }
                    });
                    let avg = count > 0 ? (totalPercent / count).toFixed(2) : 0;
                    row += `<td class="${avg >= 75 ? 'passed' : 'failed'}">${avg}%</td></tr>`;
                    body.innerHTML += row;
                });
            }
        }).catch(e => console.error("Gradebook Error:", e));
    }

    function refreshQuizList() {
        fetch('fetch_quiz_sets.php').then(res => res.json()).then(data => {
            document.getElementById('quiz-sets-body').innerHTML = data.map(set => `<tr><td><strong>${set.quiz_title}</strong></td><td>${set.total_items} Items</td><td>${set.created_at}</td><td style="text-align:center;"><button class="btn-view" onclick="viewSetDetails('${set.quiz_title}')">View</button> <button class="btn-delete" onclick="deleteFullSet('${set.quiz_title}')">Delete</button></td></tr>`).join('');
        });
    }

    function proceedToQuestions() {
        quizTitle = document.getElementById('quiz-title-input').value;
        quizLimit = parseInt(document.getElementById('limit-input').value);
        if(!quizTitle || quizLimit < 1) return alert("Fill up all fields!");
        currentQuestionNum = 1; temporaryQuizData = [];
        renderQuestionForm();
    }

    function renderQuestionForm() {
        document.getElementById('quiz-flow').innerHTML = `
            <div style="text-align:left; max-width:550px; margin:auto;">
                <h4>${quizTitle} - Item ${currentQuestionNum}</h4><br>
                <textarea id="q-text" class="form-control" style="height:80px; resize:none;" placeholder="Question..."></textarea><br>
                <div style="margin-bottom:8px;"><input type="radio" name="correct" value="0"> A. <input type="text" id="opt0" class="form-control" style="display:inline; width:80%;"></div>
                <div style="margin-bottom:8px;"><input type="radio" name="correct" value="1"> B. <input type="text" id="opt1" class="form-control" style="display:inline; width:80%;"></div>
                <div style="margin-bottom:8px;"><input type="radio" name="correct" value="2"> C. <input type="text" id="opt2" class="form-control" style="display:inline; width:80%;"></div>
                <div style="margin-bottom:8px;"><input type="radio" name="correct" value="3"> D. <input type="text" id="opt3" class="form-control" style="display:inline; width:80%;"></div>
                <button class="btn-search" style="margin-top:20px; width:100%;" onclick="saveToTemp()">
                    ${currentQuestionNum < quizLimit ? 'Next Question' : 'Finish Quiz Set'}
                </button>
            </div>`;
    }

    function saveToTemp() {
        const q = document.getElementById('q-text').value, 
              correct = document.querySelector('input[name="correct"]:checked'), 
              opts = [document.getElementById('opt0').value, document.getElementById('opt1').value, document.getElementById('opt2').value, document.getElementById('opt3').value];
        
        if(!q || !correct || opts.some(o => o === "")) return alert("Complete all parts!");
        
        temporaryQuizData.push({ title: quizTitle, question: q, choices: opts, correctIndex: correct.value });
        
        if(currentQuestionNum < quizLimit) { 
            currentQuestionNum++; 
            renderQuestionForm(); 
        } else { 
            if(confirm("Submit?")) {
                fetch('save_quiz_set.php', { 
                    method: 'POST', 
                    headers: { 'Content-Type': 'application/json' }, 
                    body: JSON.stringify(temporaryQuizData) 
                }).then(() => { 
                    alert("Saved!"); 
                    showSection('view-quizzes'); 
                }); 
            }
        }
    }

    function viewSetDetails(title) {
        document.getElementById('details-panel').style.display = "block";
        document.getElementById('details-title').innerText = title;
        fetch('get_set_items.php?title=' + encodeURIComponent(title)).then(res => res.json()).then(data => {
            document.getElementById('details-content').innerHTML = data.map((item, i) => `<p>${i+1}. ${item.question} <br> <span style="color:green">Ans: ${item.correct_answer}</span></p><hr style="margin:10px 0;">`).join('');
        });
    }

    function deleteFullSet(title) {
        if(confirm("Delete entire set?")) fetch('delete_quiz_set.php?title=' + encodeURIComponent(title)).then(() => showSection('view-quizzes'));
    }
</script>
</body>
</html>