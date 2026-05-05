<?php
session_start();
include "config.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];
$user_id  = $_SESSION['user_id'] ?? 0;

// Fetch user data including profile_image
$user_details = null;
if ($user_id > 0) {
    $stmt = $conn->prepare("SELECT username, email, dateofbirth, gender, profile_image FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) $user_details = $result->fetch_assoc();
    $stmt->close();
}

// ── Handle profile image upload ──────────────────────────────
$upload_success = $upload_error = '';
if (isset($_POST['upload_image'])) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_size      = 2 * 1024 * 1024;
    $file_tmp      = $_FILES['profile_image']['tmp_name'] ?? '';
    $file_size     = $_FILES['profile_image']['size']     ?? 0;
    $orig_name     = basename($_FILES['profile_image']['name'] ?? '');
    $file_error    = $_FILES['profile_image']['error']    ?? UPLOAD_ERR_NO_FILE;

    if ($file_error === UPLOAD_ERR_NO_FILE || empty($orig_name)) {
        $upload_error = "Please select an image to upload.";
    } elseif ($file_error !== UPLOAD_ERR_OK) {
        $upload_error = "Upload error (code $file_error). Please try again.";
    } else {
        $mime_type = mime_content_type($file_tmp);
        $ext       = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));

        if (!in_array($mime_type, $allowed_types)) {
            $upload_error = "Only JPG, PNG, GIF, or WEBP images are allowed.";
        } elseif ($file_size > $max_size) {
            $upload_error = "Image must be smaller than 2 MB.";
        } else {
            $upload_dir = 'uploads/profiles/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            $filename  = 'profile_' . $user_id . '_' . time() . '.' . $ext;
            $file_path = $upload_dir . $filename;

            if (move_uploaded_file($file_tmp, $file_path)) {
                // Deactivate old images
                $stmt = $conn->prepare("UPDATE user_images SET is_active = 0 WHERE user_id = ?");
                $stmt->bind_param("i", $user_id); $stmt->execute(); $stmt->close();

                // Insert new image record
                $stmt = $conn->prepare("INSERT INTO user_images (user_id, filename, original_name, file_path, mime_type, file_size) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("issssi", $user_id, $filename, $orig_name, $file_path, $mime_type, $file_size);
                $stmt->execute(); $stmt->close();

                // Update shortcut on users
                $stmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                $stmt->bind_param("si", $file_path, $user_id);
                $stmt->execute(); $stmt->close();

                $user_details['profile_image'] = $file_path;
                $upload_success = "Profile photo updated successfully!";
            } else {
                $upload_error = "Failed to save image. Please try again.";
            }
        }
    }
}

// ── Logout ───────────────────────────────────────────────────
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Helper: build avatar HTML (img or initial letter)
function avatarHtml($user_details, $username, $size = 'small') {
    $sizeClass = ($size === 'large') ? 'avatar-large' : 'user-avatar';
    $img_path  = $user_details['profile_image'] ?? '';
    if ($img_path && file_exists($img_path)) {
        return '<div class="' . $sizeClass . '"><img src="' . htmlspecialchars($img_path) . '" alt="Profile"></div>';
    }
    return '<div class="' . $sizeClass . '">' . strtoupper(substr($username, 0, 1)) . '</div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - IFFI360</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f8f9fc; min-height: 100vh; color: #1e293b; }

        /* Sidebar */
        .sidebar {
            position: fixed; left: 0; top: 0; width: 260px; height: 100vh;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            padding: 30px 20px; z-index: 100;
        }
        .sidebar-logo { color: #fff; font-size: 24px; font-weight: 700; margin-bottom: 50px; display: flex; align-items: center; gap: 12px; }
        .sidebar-logo i { color: #6366f1; }
        .sidebar-menu { list-style: none; }
        .sidebar-menu li { margin-bottom: 8px; }
        .sidebar-menu a {
            display: flex; align-items: center; gap: 14px; padding: 14px 18px;
            color: #94a3b8; text-decoration: none; border-radius: 12px;
            transition: all 0.3s ease; font-weight: 500;
        }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: rgba(99,102,241,0.15); color: #fff; }
        .sidebar-menu a.active { border-left: 3px solid #6366f1; }
        .sidebar-menu i { width: 20px; text-align: center; }
        .sidebar-menu button {
            background: none; border: none; display: flex; align-items: center; gap: 14px;
            padding: 14px 18px; color: #94a3b8; border-radius: 12px; font-weight: 500;
            width: 100%; cursor: pointer; font-family: 'Inter', sans-serif; font-size: 15px;
            transition: all 0.3s ease;
        }
        .sidebar-menu button:hover { background: rgba(239,68,68,0.15); color: #ef4444; }

        /* Main */
        .main-content { margin-left: 260px; padding: 30px; }

        /* Header */
        .header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 40px; background: #fff; padding: 20px 30px;
            border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .header-title h1 { font-size: 28px; font-weight: 700; }
        .header-title p { color: #64748b; margin-top: 4px; font-size: 14px; }
        .header-user { display: flex; align-items: center; gap: 16px; }
        .user-details { text-align: right; }
        .user-details .name { font-weight: 600; }
        .user-details .role { font-size: 13px; color: #64748b; }

        /* Avatars */
        .user-avatar {
            width: 48px; height: 48px; border-radius: 50%;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-weight: 600; font-size: 18px; overflow: hidden;
        }
        .user-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .avatar-large {
            width: 100px; height: 100px; border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex; align-items: center; justify-content: center;
            font-size: 40px; color: #fff; font-weight: 700;
            border: 4px solid rgba(255,255,255,0.4);
            margin: 0 auto 16px; overflow: hidden;
        }
        .avatar-large img { width: 100%; height: 100%; object-fit: cover; }

        /* Stats */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px,1fr)); gap: 24px; margin-bottom: 40px; }
        .stat-card {
            background: #fff; padding: 28px; border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05); transition: transform 0.3s, box-shadow 0.3s; cursor: pointer;
        }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 10px 40px rgba(0,0,0,0.1); }
        .stat-card .icon { width: 56px; height: 56px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 20px; }
        .icon.blue   { background: rgba(99,102,241,0.1);  color: #6366f1; }
        .icon.green  { background: rgba(16,185,129,0.1);  color: #10b981; }
        .icon.orange { background: rgba(249,115,22,0.1);  color: #f97316; }
        .icon.purple { background: rgba(139,92,246,0.1);  color: #8b5cf6; }
        .stat-card h3 { font-size: 32px; font-weight: 700; margin-bottom: 4px; }
        .stat-card p, .stat-card h4 { color: #64748b; font-size: 14px; }

        /* Profile layout */
        .profile-section { display: grid; grid-template-columns: 2fr 1fr; gap: 24px; }
        .profile-card { background: #fff; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); overflow: hidden; }
        .profile-header { background: linear-gradient(135deg, #6366f1, #8b5cf6); padding: 40px 30px; text-align: center; color: #fff; }
        .profile-header h2 { font-size: 24px; font-weight: 700; margin-bottom: 4px; }
        .profile-header p { opacity: 0.8; font-size: 14px; }
        .profile-body { padding: 30px; }
        .profile-info-item { display: flex; align-items: center; padding: 16px 0; border-bottom: 1px solid #f1f5f9; }
        .profile-info-item:last-child { border-bottom: none; }
        .profile-info-item i {
            width: 44px; height: 44px; border-radius: 12px; background: #f8f9fc;
            display: flex; align-items: center; justify-content: center;
            color: #6366f1; margin-right: 16px; font-size: 18px;
        }
        .profile-info-item .info h4 { font-size: 12px; color: #64748b; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 2px; }
        .profile-info-item .info p  { color: #1e293b; font-weight: 600; }

        /* Actions */
        .actions-card { background: #fff; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); padding: 30px; }
        .actions-card h3 { font-size: 18px; font-weight: 600; margin-bottom: 24px; }
        .action-btn {
            display: flex; align-items: center; justify-content: center; gap: 10px;
            width: 100%; padding: 16px; margin-bottom: 12px; border: 2px solid #f1f5f9;
            background: #fff; border-radius: 12px; cursor: pointer; font-size: 15px;
            font-weight: 600; color: #1e293b; transition: all 0.3s; text-decoration: none;
        }
        .action-btn:hover  { border-color: #6366f1; color: #6366f1; background: rgba(99,102,241,0.05); }
        .action-btn.primary { background: #6366f1; border-color: #6366f1; color: #fff; }
        .action-btn.primary:hover { background: #4f46e5; border-color: #4f46e5; color:#fff; }
        .action-btn.danger  { border-color: #fee2e2; color: #ef4444; }
        .action-btn.danger:hover { background: #fef2f2; border-color: #ef4444; }

        /* Photo upload card */
        .photo-upload-card {
            background: #fff; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            padding: 30px; margin-top: 24px;
        }
        .photo-upload-card h3 { font-size: 18px; font-weight: 600; margin-bottom: 20px; }
        .photo-drop-zone {
            border: 2px dashed #c7d2fe; border-radius: 12px; padding: 30px;
            text-align: center; background: #f5f3ff; cursor: pointer; transition: 0.3s;
        }
        .photo-drop-zone:hover { border-color: #6366f1; background: #ede9fe; }
        .photo-drop-zone .preview-img {
            width: 120px; height: 120px; border-radius: 50%; object-fit: cover;
            border: 4px solid #6366f1; margin-bottom: 16px; display: none;
        }
        .photo-drop-zone .drop-icon { font-size: 48px; color: #a5b4fc; margin-bottom: 10px; }
        .photo-drop-zone p { color: #6366f1; font-weight: 600; margin-bottom: 4px; }
        .photo-drop-zone small { color: #94a3b8; font-size: 12px; }
        input[type="file"].hidden-file { display: none; }
        .upload-submit-btn {
            width: 100%; margin-top: 16px; padding: 14px; background: #6366f1;
            color: #fff; border: none; border-radius: 12px; font-size: 15px;
            font-weight: 600; cursor: pointer; transition: 0.3s;
        }
        .upload-submit-btn:hover { background: #4f46e5; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-weight: 500; }
        .alert-error   { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-weight: 500; }

        @media (max-width: 1024px) {
            .sidebar { width: 80px; padding: 30px 10px; }
            .sidebar-logo span, .sidebar-menu a span { display: none; }
            .sidebar-menu a { justify-content: center; padding: 14px; }
            .main-content { margin-left: 80px; }
            .profile-section { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; padding: 20px; }
            .header { flex-direction: column; gap: 20px; }
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<nav class="sidebar">
    <div class="sidebar-logo">
        <i class="fas fa-shapes"></i>
        <span>IFFI360</span>
    </div>
    <ul class="sidebar-menu">
        <li><a href="javascript:void(0)" class="active" onclick="showSection('dashboard')"><i class="fas fa-home"></i><span>Dashboard</span></a></li>
        <li><a href="javascript:void(0)" onclick="showSection('profile')"><i class="fas fa-user"></i><span>Profile</span></a></li>
        <li><a href="javascript:void(0)" onclick="showSection('settings')"><i class="fas fa-cog"></i><span>Settings</span></a></li>
        <li>
            <form method="POST" style="margin:0;">
                <button type="submit" name="logout">
                    <i class="fas fa-sign-out-alt"></i><span>Logout</span>
                </button>
            </form>
        </li>
    </ul>
</nav>

<!-- Main Content -->
<main class="main-content">

    <!-- ═══════════════ DASHBOARD SECTION ═══════════════ -->
    <div id="dashboard-section" class="content-section">
        <header class="header">
            <div class="header-title">
                <h1>Dashboard</h1>
                <p>Dashboard says you're productive 💼 Your brain says nap time 😴</p>
            </div>
            <div class="header-user">
                <div class="user-details">
                    <div class="name"><?php echo htmlspecialchars($username); ?></div>
                    <div class="role">Member</div>
                </div>
                <?php echo avatarHtml($user_details, $username, 'small'); ?>
            </div>
        </header>

        <div class="stats-grid">
            <div class="stat-card" onclick="showSection('profile')">
                <div class="icon blue"><i class="fas fa-users"></i></div>
                <h3>1,234</h3><h4>Total Users</h4>
            </div>
            <div class="stat-card">
                <div class="icon green"><i class="fas fa-check-circle"></i></div>
                <h3>856</h3><h4>Active Tasks</h4>
            </div>
            <div class="stat-card">
                <div class="icon orange"><i class="fas fa-clock"></i></div>
                <h3>48</h3><h4>Pending Items</h4>
            </div>
            <div class="stat-card">
                <div class="icon purple"><i class="fas fa-star"></i></div>
                <h3>4.8</h3><p>Avg. Rating</p>
            </div>
        </div>

        <div class="profile-section">
            <div class="profile-card">
                <div class="profile-header">
                    <?php echo avatarHtml($user_details, $username, 'large'); ?>
                    <h2><?php echo htmlspecialchars($username); ?></h2>
                    <p>Active Member</p>
                </div>
                <div class="profile-body">
                    <?php if ($user_details): ?>
                        <div class="profile-info-item">
                            <i class="fas fa-envelope"></i>
                            <div class="info"><h4>Email</h4><p><?php echo htmlspecialchars($user_details['email']); ?></p></div>
                        </div>
                        <div class="profile-info-item">
                            <i class="fas fa-calendar-alt"></i>
                            <div class="info"><h4>Date of Birth</h4><p><?php echo date('F j, Y', strtotime($user_details['dateofbirth'])); ?></p></div>
                        </div>
                        <div class="profile-info-item">
                            <i class="fas fa-venus-mars"></i>
                            <div class="info"><h4>Gender</h4><p><?php echo htmlspecialchars($user_details['gender']); ?></p></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="actions-card">
                <h3>Quick Actions</h3>
                <button class="action-btn primary" onclick="showSection('profile')"><i class="fas fa-camera"></i> Change Photo</button>
                <button class="action-btn" onclick="showSection('settings')"><i class="fas fa-cog"></i> Settings</button>
                <button class="action-btn"><i class="fas fa-bell"></i> Notifications</button>
                <form method="POST">
                    <button type="submit" name="logout" class="action-btn danger"><i class="fas fa-sign-out-alt"></i> Logout</button>
                </form>
            </div>
        </div>
    </div>

    <!-- ═══════════════ PROFILE SECTION ═══════════════ -->
    <div id="profile-section" class="content-section" style="display:none;">
        <header class="header">
            <div class="header-title">
                <h1>Profile</h1>
                <p>View and manage your profile information</p>
            </div>
            <div class="header-user">
                <?php echo avatarHtml($user_details, $username, 'small'); ?>
            </div>
        </header>

        <div class="profile-section">
            <div class="profile-card">
                <div class="profile-header">
                    <?php echo avatarHtml($user_details, $username, 'large'); ?>
                    <h2><?php echo htmlspecialchars($username); ?></h2>
                    <p>Active Member</p>
                </div>
                <div class="profile-body">
                    <?php if ($user_details): ?>
                        <div class="profile-info-item">
                            <i class="fas fa-envelope"></i>
                            <div class="info"><h4>Email</h4><p><?php echo htmlspecialchars($user_details['email']); ?></p></div>
                        </div>
                        <div class="profile-info-item">
                            <i class="fas fa-calendar-alt"></i>
                            <div class="info"><h4>Date of Birth</h4><p><?php echo date('F j, Y', strtotime($user_details['dateofbirth'])); ?></p></div>
                        </div>
                        <div class="profile-info-item">
                            <i class="fas fa-venus-mars"></i>
                            <div class="info"><h4>Gender</h4><p><?php echo htmlspecialchars($user_details['gender']); ?></p></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Photo Upload Card -->
            <div style="display:flex; flex-direction:column; gap:0;">
                <div class="photo-upload-card">
                    <h3><i class="fas fa-camera" style="color:#6366f1;margin-right:8px;"></i>Change Profile Photo</h3>

                    <?php if ($upload_success): ?>
                        <div class="alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($upload_success); ?></div>
                    <?php endif; ?>
                    <?php if ($upload_error): ?>
                        <div class="alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($upload_error); ?></div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="photo-drop-zone" onclick="document.getElementById('photoFileInput').click();">
                            <?php
                            $img_path = $user_details['profile_image'] ?? '';
                            if ($img_path && file_exists($img_path)):
                            ?>
                                <img class="preview-img" id="photoPreview"
                                     src="<?php echo htmlspecialchars($img_path); ?>"
                                     alt="Current photo" style="display:block;">
                            <?php else: ?>
                                <div class="drop-icon" id="dropIcon"><i class="fas fa-cloud-upload-alt"></i></div>
                                <img class="preview-img" id="photoPreview" src="" alt="Preview">
                            <?php endif; ?>
                            <p>Click to select a photo</p>
                            <small>JPG, PNG, GIF or WEBP &middot; max 2 MB</small>
                        </div>

                        <input type="file" id="photoFileInput" name="profile_image" class="hidden-file"
                               accept="image/jpeg,image/png,image/gif,image/webp"
                               onchange="previewPhoto(this)">

                        <button type="submit" name="upload_image" class="upload-submit-btn">
                            <i class="fas fa-upload"></i> Upload Photo
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════ SETTINGS SECTION ═══════════════ -->
    <div id="settings-section" class="content-section" style="display:none;">
        <header class="header">
            <div class="header-title"><h1>Settings</h1><p>Manage your account preferences</p></div>
        </header>
        <div class="profile-section">
            <div class="profile-card">
                <div class="profile-header" style="background:linear-gradient(135deg,#10b981,#059669);">
                    <i class="fas fa-cog" style="font-size:48px;"></i>
                    <h2>Account Settings</h2><p>Coming soon...</p>
                </div>
                <div class="profile-body">
                    <div class="profile-info-item">
                        <i class="fas fa-bell"></i>
                        <div class="info"><h4>Notifications</h4><p>Email notifications enabled</p></div>
                    </div>
                    <div class="profile-info-item">
                        <i class="fas fa-shield-alt"></i>
                        <div class="info"><h4>Privacy</h4><p>Profile is public</p></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</main>

<script>
    function showSection(id) {
        document.querySelectorAll('.content-section').forEach(s => s.style.display = 'none');
        document.getElementById(id + '-section').style.display = 'block';
        const links = document.querySelectorAll('.sidebar-menu a');
        links.forEach(l => l.classList.remove('active'));
        if (id === 'dashboard') links[0].classList.add('active');
        if (id === 'profile')   links[1].classList.add('active');
        if (id === 'settings')  links[2].classList.add('active');
    }

    function previewPhoto(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = e => {
                const preview  = document.getElementById('photoPreview');
                const dropIcon = document.getElementById('dropIcon');
                preview.src = e.target.result;
                preview.style.display = 'block';
                if (dropIcon) dropIcon.style.display = 'none';
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    <?php if ($upload_success): ?>
    // Auto-switch to profile section on success
    window.onload = () => showSection('profile');
    <?php endif; ?>
</script>
</body>
</html>
