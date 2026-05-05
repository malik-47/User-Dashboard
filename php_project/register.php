<?php
session_start();
include "config.php";

$username = $email = $password = $confirm_password = $dateofbirth = $gender = "";
$username_error = $email_error = $password_error = $confirm_password_error = $dateofbirth_error = $gender_error = $image_error = "";
$success = "";

if (isset($_POST['register'])) {
    $username         = trim($_POST['username'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $dateofbirth      = $_POST['dateofbirth'] ?? '';
    $gender           = $_POST['gender'] ?? '';

    $username_error = $email_error = $password_error = $confirm_password_error = $dateofbirth_error = $gender_error = $image_error = '';

    if (empty($username)) {
        $username_error = "Username is required.";
    } elseif (!preg_match("/^[a-zA-Z0-9_]{3,20}$/", $username)) {
        $username_error = "Username must be 3-20 chars (letters, numbers, underscore).";
    }
    if (empty($email)) {
        $email_error = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email_error = "Invalid email format.";
    }
    if (empty($password)) {
        $password_error = "Password is required.";
    } elseif (strlen($password) < 8) {
        $password_error = "Password must be at least 8 characters.";
    }
    if (empty($confirm_password)) {
        $confirm_password_error = "Confirm password is required.";
    } elseif ($password !== $confirm_password) {
        $confirm_password_error = "Passwords do not match.";
    }
    if (empty($dateofbirth)) {
        $dateofbirth_error = "Date of birth is required.";
    } elseif (strtotime($dateofbirth) === false) {
        $dateofbirth_error = "Invalid date.";
    }
    if (empty($gender)) {
        $gender_error = "Gender is required.";
    } elseif (!in_array($gender, ['Male', 'Female', 'Other'])) {
        $gender_error = "Invalid gender selection.";
    }

    // Profile image (optional)
    $profile_image_path = null;
    $filename = $orig_name = $mime_type = $file_size = null;
    if (!empty($_FILES['profile_image']['name'])) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $max_size      = 2 * 1024 * 1024;
        $file_tmp      = $_FILES['profile_image']['tmp_name'];
        $file_size     = $_FILES['profile_image']['size'];
        $orig_name     = basename($_FILES['profile_image']['name']);
        $mime_type     = mime_content_type($file_tmp);
        $ext           = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));

        if (!in_array($mime_type, $allowed_types)) {
            $image_error = "Only JPG, PNG, GIF, or WEBP images are allowed.";
        } elseif ($file_size > $max_size) {
            $image_error = "Image must be smaller than 2 MB.";
        } else {
            $upload_dir = 'uploads/profiles/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            $filename           = 'profile_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
            $profile_image_path = $upload_dir . $filename;
            if (!move_uploaded_file($file_tmp, $profile_image_path)) {
                $image_error = "Failed to upload image. Please try again.";
                $profile_image_path = null;
            }
        }
    }

    $errors     = [$username_error, $email_error, $password_error, $confirm_password_error, $dateofbirth_error, $gender_error, $image_error];
    $has_errors = implode('', $errors) !== '';

    if (!$has_errors) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) { $email_error = "Username or email already exists."; $has_errors = true; }
        $stmt->close();
    }

    if (!$has_errors) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, dateofbirth, gender, profile_image) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $username, $email, $hashed_password, $dateofbirth, $gender, $profile_image_path);
        if ($stmt->execute()) {
            $new_user_id = $conn->insert_id;
            if ($profile_image_path) {
                $stmt2 = $conn->prepare("INSERT INTO user_images (user_id, filename, original_name, file_path, mime_type, file_size) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt2->bind_param("issssi", $new_user_id, $filename, $orig_name, $profile_image_path, $mime_type, $file_size);
                $stmt2->execute();
                $stmt2->close();
            }
            $success = "Registration successful! Redirecting to login...";
            header("Refresh:2; url=login.php");
        } else {
            $email_error = "Registration failed: " . $conn->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - IFFI360</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; padding: 40px 20px;
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea, #764ba2);
            min-height: 100vh; display: flex; justify-content: center; align-items: flex-start;
        }
        form {
            background: #fff; width: 460px; padding: 35px;
            border-radius: 15px; box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            animation: fadeIn 0.8s ease;
        }
        h2 { text-align: center; margin-bottom: 20px; color: #333; }
        label { font-size: 14px; font-weight: 600; color: #444; display: block; margin-bottom: 4px; }
        input[type="text"], input[type="email"], input[type="password"], input[type="date"] {
            width: 100%; padding: 12px; margin-bottom: 4px;
            border: 1px solid #ddd; border-radius: 8px; transition: 0.3s; font-size: 14px;
        }
        input:focus { border-color: #667eea; box-shadow: 0 0 8px rgba(102,126,234,0.4); outline: none; }
        .gender-group { margin: 6px 0 4px; display: flex; gap: 15px; align-items: center; }
        .error { color: #e63946; font-size: 12px; margin-bottom: 10px; display: block; }
        .success {
            color: #155724; background: #d4edda; border: 1px solid #c3e6cb;
            padding: 12px; border-radius: 8px; margin-bottom: 15px; text-align: center;
        }
        button {
            width: 100%; background: linear-gradient(135deg, #667eea, #5a67d8);
            color: white; padding: 14px; border: none; border-radius: 8px;
            font-size: 16px; cursor: pointer; transition: 0.3s; margin-top: 8px;
        }
        button:hover { transform: translateY(-2px); background: linear-gradient(135deg, #5a67d8, #4c51bf); }
        .login-link { text-align: center; margin-top: 18px; font-size: 14px; }
        .login-link a { color: #667eea; text-decoration: none; font-weight: bold; }
        .login-link a:hover { text-decoration: underline; }
        /* Avatar upload */
        .avatar-upload-wrap { display: flex; flex-direction: column; align-items: center; margin-bottom: 20px; }
        .avatar-preview {
            width: 100px; height: 100px; border-radius: 50%; border: 3px solid #667eea;
            margin-bottom: 10px; background: #f0f0ff; display: flex; align-items: center;
            justify-content: center; font-size: 40px; color: #667eea; overflow: hidden;
        }
        .avatar-preview img { width: 100%; height: 100%; object-fit: cover; display: none; }
        input[type="file"] { display: none; }
        .upload-label {
            display: inline-flex; align-items: center; gap: 6px; padding: 8px 18px;
            background: #fff; border: 2px dashed #667eea; border-radius: 8px;
            cursor: pointer; color: #667eea; font-weight: 600; font-size: 13px; transition: 0.3s;
        }
        .upload-label:hover { background: rgba(102,126,234,0.07); }
        .upload-hint { font-size: 11px; color: #999; margin-top: 5px; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(25px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
    <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" enctype="multipart/form-data">
        <h2>Register</h2>

        <?php if (!empty($success)): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <!-- Profile Image Upload -->
        <div class="avatar-upload-wrap">
            <div class="avatar-preview" id="avatarPreview">
                <span id="avatarPlaceholder">&#128100;</span>
                <img id="avatarImg" src="" alt="Preview">
            </div>
            <label class="upload-label" for="profile_image">&#128247; Choose Profile Photo</label>
            <input type="file" id="profile_image" name="profile_image"
                   accept="image/jpeg,image/png,image/gif,image/webp" onchange="previewAvatar(this)">
            <span class="upload-hint">JPG, PNG, GIF or WEBP &middot; max 2 MB (optional)</span>
            <?php if (!empty($image_error)): ?>
                <span class="error"><?php echo htmlspecialchars($image_error); ?></span>
            <?php endif; ?>
        </div>

        <label>Username:</label>
        <input type="text" name="username" value="<?php echo htmlspecialchars($username ?? ''); ?>" required>
        <span class="error"><?php echo $username_error; ?></span>

        <label>Email:</label>
        <input type="email" name="email" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
        <span class="error"><?php echo $email_error; ?></span>

        <label>Password:</label>
        <input type="password" name="password" required>
        <span class="error"><?php echo $password_error; ?></span>

        <label>Confirm Password:</label>
        <input type="password" name="confirm_password" required>
        <span class="error"><?php echo $confirm_password_error; ?></span>

        <label>Date of Birth:</label>
        <input type="date" name="dateofbirth" value="<?php echo htmlspecialchars($dateofbirth ?? ''); ?>" required>
        <span class="error"><?php echo $dateofbirth_error; ?></span>

        <label>Gender:</label>
        <div class="gender-group">
            <label style="font-weight:400;display:inline-flex;align-items:center;gap:4px;">
                <input type="radio" name="gender" value="Male"   <?php if (($gender??'')==='Male')   echo 'checked'; ?>> Male
            </label>
            <label style="font-weight:400;display:inline-flex;align-items:center;gap:4px;">
                <input type="radio" name="gender" value="Female" <?php if (($gender??'')==='Female') echo 'checked'; ?>> Female
            </label>
            <label style="font-weight:400;display:inline-flex;align-items:center;gap:4px;">
                <input type="radio" name="gender" value="Other"  <?php if (($gender??'')==='Other')  echo 'checked'; ?>> Other
            </label>
        </div>
        <span class="error"><?php echo $gender_error; ?></span>

        <button type="submit" name="register">Register</button>
        <div class="login-link">Already have an account? <a href="login.php">Login here</a></div>
    </form>

    <script>
        function previewAvatar(input) {
            const img         = document.getElementById('avatarImg');
            const placeholder = document.getElementById('avatarPlaceholder');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => {
                    img.src = e.target.result;
                    img.style.display = 'block';
                    placeholder.style.display = 'none';
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>
