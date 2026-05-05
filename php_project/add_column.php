<?php
include "config.php";

// 1. Add profile_image column to users if it doesn't exist
$result = $conn->query("SHOW COLUMNS FROM users LIKE 'profile_image'");
if ($result->num_rows === 0) {
    $conn->query("ALTER TABLE users ADD COLUMN profile_image VARCHAR(255) DEFAULT NULL");
    echo "✔ Column 'profile_image' added to users.<br>";
} else {
    echo "ℹ Column 'profile_image' already exists in users.<br>";
}

// 2. Create user_images table if it doesn't exist
$conn->query("
    CREATE TABLE IF NOT EXISTS `user_images` (
        `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
        `user_id`       INT UNSIGNED  NOT NULL,
        `filename`      VARCHAR(255)  NOT NULL,
        `original_name` VARCHAR(255)  NOT NULL,
        `file_path`     VARCHAR(500)  NOT NULL,
        `mime_type`     VARCHAR(100)  NOT NULL,
        `file_size`     INT UNSIGNED  NOT NULL,
        `is_active`     TINYINT(1)    NOT NULL DEFAULT 1,
        `uploaded_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_user_id`     (`user_id`),
        KEY `idx_user_active` (`user_id`, `is_active`),
        CONSTRAINT `fk_user_images_user`
            FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
            ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

if ($conn->errno === 0) {
    echo "✔ Table 'user_images' is ready.<br>";
} else {
    echo "✖ Error creating user_images: " . $conn->error . "<br>";
}

// 3. Ensure uploads directory exists
$upload_dir = 'uploads/profiles/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
    echo "✔ Upload directory created: $upload_dir<br>";
} else {
    echo "ℹ Upload directory already exists: $upload_dir<br>";
}

echo "<br><strong>Setup complete.</strong> <a href='login.php'>Go to Login</a>";
?>
