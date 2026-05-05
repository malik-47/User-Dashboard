<?php
session_start();
include "config.php";

$email = $password = "";
$email_error = $password_error = $error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email)) {
        $email_error = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email_error = "Invalid email format.";
    }

    if (empty($password)) {
        $password_error = "Password is required.";
    }

    if (empty($email_error) && empty($password_error)) {

        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE email = ?");
        
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows === 1) {

                $user = $result->fetch_assoc();

                if (password_verify($password, $user['password'])) {

                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];

                    header("Location: dashboard.php");
                    exit();

                } else {
                    $error = "Invalid email or password.";
                }

            } else {
                $error = "Invalid email or password.";
            }

            $stmt->close();
        } else {
            $error = "Database error.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login System</title>

<style>
body {
    margin: 0;
    padding: 0;
    font-family: Arial;
    background: linear-gradient(135deg, #667eea, #764ba2);
    height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
}


.login-box {
    background: white;
    padding: 40px;
    width: 350px;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    text-align: center;
    animation: fadeIn 1s ease;
}


.login-box h2 {
    margin-bottom: 20px;
}


.input-box {
    margin-bottom: 15px;
    text-align: left;
}

.input-box label {
    font-size: 14px;
    font-weight: bold;
}

.input-box input {
    width: 100%;
    padding: 10px;
    margin-top: 5px;
    border-radius: 6px;
    border: 1px solid #ccc;
    transition: 0.3s;
}

.input-box input:focus {
    border-color: #667eea;
    outline: none;
}


button {
    width: 100%;
    padding: 12px;
    border: none;
    background: #667eea;
    color: white;
    font-size: 16px;
    border-radius: 6px;
    cursor: pointer;
    transition: 0.3s;
}

button:hover {
    background: #5a67d8;
}

.error {
    color: red;
    font-size: 13px;
}

.main-error {
    color: red;
    margin-bottom: 10px;
}


.footer {
    margin-top: 15px;
    font-size: 14px;
}

.footer a {
    color: #667eea;
    text-decoration: none;
}


@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>
</head>

<body>

<div class="login-box">
    <h2>Login</h2>

    <?php if (!empty($error)) echo "<div class='main-error'>$error</div>"; ?>

    <form method="POST">

        <div class="input-box">
            <label>Email</label>
            <input type="text" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <div class="error"><?php echo $email_error; ?></div>
        </div>

        <div class="input-box">
            <label>Password</label>
            <input type="password" name="password">
            <div class="error"><?php echo $password_error; ?></div>
        </div>

        <button type="submit">Login</button>

        <div class="footer">
            Don't have an account? <a href="register.php">Register</a>
        </div>

    </form>
</div>

</body>
</html>