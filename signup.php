<?php
$host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "youschool";

$conn = new mysqli($host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Logic para sa Registration
if (isset($_POST['register'])) {
    $u = $_POST['new_user'];
    $p = $_POST['new_pass'];
    $pin = $_POST['new_pin'];

    // I-check kung may kaparehong username
    $check = $conn->prepare("SELECT * FROM accounts WHERE USERNAME = ?");
    $check->bind_param("s", $u);
    $check->execute();
    $res = $check->get_result();

    if ($res->num_rows > 0) {
        echo "<script>alert('Username already taken!');</script>";
    } else {
        // Insert sa database (base sa youschool.sql mo)
        $sql = "INSERT INTO accounts (USERNAME, PASSWORD, PIN) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $u, $p, $pin);

        if ($stmt->execute()) {
            echo "<script>alert('Account Created Successfully!'); window.location.href='index.php';</script>";
        } else {
            echo "<script>alert('Error creating account.');</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>YouSchool - Create Account</title>
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            height: 100vh;
            background-color: #f4f7f6;
        }

        /* Sidebar - Same as Login for consistency */
        .sidebar {
            width: 35%;
            background: linear-gradient(180deg, #1b1464 0%, #2e3192 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: white;
            text-align: center;
        }

        .signup-section {
            width: 65%;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .signup-card {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            width: 400px;
        }

        .signup-card h2 { color: #333; text-align: center; margin-bottom: 25px; }

        .input-group { margin-bottom: 15px; }
        .input-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #555; }
        .input-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-sizing: border-box;
        }

        .btn-register {
            width: 100%;
            padding: 15px;
            background-color: #28a745; /* Green para sa Register */
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
        }

        .btn-register:hover { background-color: #218838; }

        .back-link { text-align: center; margin-top: 20px; font-size: 14px; }
        .back-link a { color: #2e3192; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h1>Join Us</h1>
        <p>Start your journey with YouSchool</p>
    </div>

    <div class="signup-section">
        <div class="signup-card">
            <h2>Sign Up</h2>
            <form method="POST" action="">
                <div class="input-group">
                    <label>Desired Username</label>
                    <input type="text" name="new_user" placeholder="Username" required>
                </div>

                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="new_pass" placeholder="Password" required>
                </div>

                <div class="input-group">
                    <label>Set 4-Digit PIN</label>
                    <input type="number" name="new_pin" placeholder="PIN" required>
                </div>

                <button type="submit" name="register" class="btn-register">CREATE ACCOUNT</button>
            </form>

            <div class="back-link">
                Already have an account? <a href="index.php">Go to Login</a>
            </div>
        </div>
    </div>

</body>
</html>