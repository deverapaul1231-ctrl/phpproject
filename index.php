<?php
// 1. Simulan ang session para "matandaan" ng browser ang user habang naka-login siya.
session_start();

// 2. Database connection settings.
$host = "localhost"; 
$db_user = "root"; 
$db_pass = ""; 
$db_name = "youschool";

// Pag-connect sa MySQL database gamit ang MySQLi extension.
$conn = new mysqli($host, $db_user, $db_pass, $db_name);

// Pag-check kung bigo ang koneksyon; ititigil ang script kung may error.
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Variable para sa error message na ipapakita sa screen.
$error_message = "";

// 3. Tumatakbo ang logic na ito kapag ang user ay nag-click ng "SIGN IN" button.
if (isset($_POST['login'])) {
    // Kinukuha ang 'role' (admin o student) mula sa hidden input field.
    $role = $_POST['role']; 
    $user = $_POST['user'];
    $pass = $_POST['pass'];

    if ($role === "admin") {
        // ADMIN LOGIN LOGIC:
        // Hindi na natin isinasama ang PIN sa SQL query para iwas-error dahil sa admin_signup wala itong PIN.
        $sql = "SELECT * FROM accounts WHERE USERNAME = ? AND PASSWORD = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $user, $pass);
    } else {
        // STUDENT LOGIN LOGIC:
        // Dito, mandatory ang PIN para sa mga estudyante base sa disenyo ng iyong database.
        $pin = $_POST['pin'];
        $sql = "SELECT * FROM accounts WHERE USERNAME = ? AND PASSWORD = ? AND PIN = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $user, $pass, $pin);
    }

    // Pagpapatakbo ng SQL query.
    $stmt->execute();
    $result = $stmt->get_result();

    // Kung may nahanap na match (1 row), ibig sabihin tama ang credentials.
    if ($result->num_rows > 0) {
        // I-save ang username at role sa session para magamit sa ibang pages.
        $_SESSION['username'] = $user;
        $_SESSION['role'] = $role;

        // Redirect: Itatapon ang user sa tamang panel base sa kanyang role.
        if ($role === "admin") {
            header("Location: admin_panel.php");
        } else {
            header("Location: dashboard.php");
        }
        exit(); // Ititigil ang script matapos ang redirect.
    } else {
        // Kung walang nahanap na record, magpapakita ng error message.
        $error_message = "Invalid " . ucfirst($role) . " credentials!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YouSchool - Login Selection</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        
        body { display: flex; height: 100vh; background-color: #f4f7f6; }

        /* SIDEBAR: Ang asul na panel sa kaliwa (Gradient mula sa NetBeans design mo) */
        .sidebar {
            width: 35%;
            background: linear-gradient(180deg, #2e3192 0%, #1b1464 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: white;
            text-align: center;
            padding: 20px;
        }
        .sidebar h1 { font-size: 3.5rem; margin-bottom: 10px; }
        .sidebar p { font-size: 1.1rem; opacity: 0.8; letter-spacing: 1px; }

        /* LOGIN SECTION: Ang puting area sa kanan */
        .login-section {
            width: 65%;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-card {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            width: 420px;
        }

        .login-card h2 { text-align: center; margin-bottom: 25px; color: #333; }

        /* ROLE SELECTOR: Ang switcher para sa Student o Admin */
        .role-selector {
            display: flex;
            background: #f0f2f5;
            padding: 5px;
            border-radius: 12px;
            margin-bottom: 25px;
        }
        .role-btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            color: #666;
            transition: 0.3s;
            background: transparent;
        }
        .role-btn.active { background: #2e3192; color: white; }

        /* INPUT STYLES */
        .input-group { margin-bottom: 15px; text-align: left; }
        .input-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #555; font-size: 14px; }
        .input-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
        }

        .btn-login {
            width: 100%;
            padding: 15px;
            background-color: #2e3192;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
            transition: 0.3s;
        }
        .btn-login:hover { background-color: #1b1464; transform: translateY(-2px); }

        .error-msg { color: #e74c3c; font-size: 14px; text-align: center; margin-bottom: 15px; }
        .footer-links { text-align: center; margin-top: 20px; font-size: 14px; }
        .footer-links a { color: #2e3192; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h1>YouSchool</h1>
        <p>Your Digital Campus Connection</p>
    </div>

    <div class="login-section">
        <div class="login-card">
            <h2>Sign In</h2>

            <?php if ($error_message): ?>
                <div class="error-msg"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <div class="role-selector">
                <button type="button" class="role-btn active" id="btn-student" onclick="selectRole('student')">Student</button>
                <button type="button" class="role-btn" id="btn-admin" onclick="selectRole('admin')">Admin</button>
            </div>

            <form method="POST" action="">
                <input type="hidden" name="role" id="role-input" value="student">

                <div class="input-group">
                    <label>Username</label>
                    <input type="text" name="user" placeholder="Enter username" required>
                </div>

                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="pass" placeholder="Enter password" required>
                </div>

                <div class="input-group" id="pin-group">
                    <label>Security PIN</label>
                    <input type="number" name="pin" placeholder="4-Digit PIN">
                </div>

                <button type="submit" name="login" class="btn-login">SIGN IN</button>
            </form>

            <div class="footer-links">
    Don't have an account? <a href="signup.php" id="signup-link">Register here</a>
</div>
        </div>
    </div>

    <script>
       function selectRole(role) {
    // 1. I-update ang value ng hidden input para malaman ng PHP kung sino ang nag-login
    document.getElementById('role-input').value = role;

    // 2. Kunin ang mga elements na kailangang baguhin ang itsura
    const btnStudent = document.getElementById('btn-student');
    const btnAdmin = document.getElementById('btn-admin');
    const pinGroup = document.getElementById('pin-group');
    const signupLink = document.getElementById('signup-link'); // Ito yung link sa baba

    // 3. Tanggalin muna ang 'active' class sa parehong buttons
    btnStudent.classList.remove('active');
    btnAdmin.classList.remove('active');

    // 4. Logic para sa pagpapalit ng Mode
    if (role === 'student') {
        btnStudent.classList.add('active'); // Gawing asul ang Student button
        pinGroup.style.display = 'block';   // Ipakita ang Security PIN
        signupLink.href = "signup.php";     // Palitan ang link papuntang Student Signup
    } else {
        btnAdmin.classList.add('active');   // Gawing asul ang Admin button
        pinGroup.style.display = 'none';    // Itago ang Security PIN (dahil Admin login)
        signupLink.href = "admin_signup.php"; // Palitan ang link papuntang Admin Signup
    }
}
    </script>

</body>
</html>