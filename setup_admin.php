<?php
mysqli_report(MYSQLI_REPORT_OFF);
require_once "settings.php";

$createTableSql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(20) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (!mysqli_query($conn, $createTableSql)) {
    exit("Could not create the users table.");
}

// Add role to an existing users table if it does not have that column yet.
$roleColumn = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'role'");

if (!$roleColumn) {
    exit("Could not check the users table.");
}

if (mysqli_num_rows($roleColumn) === 0) {
    if (!mysqli_query(
        $conn,
        "ALTER TABLE users
         ADD role ENUM('user', 'admin') NOT NULL DEFAULT 'user'"
    )) {
        exit("Could not add the role column.");
    }
}

$adminUsername = "admin";
$adminEmail = "admin@novacart.local";
$adminHash = password_hash("admin", PASSWORD_DEFAULT);

$checkStmt = mysqli_prepare(
    $conn,
    "SELECT id FROM users WHERE username = ?"
);

if (!$checkStmt) {
    exit("Could not check the admin account.");
}

mysqli_stmt_bind_param($checkStmt, "s", $adminUsername);
mysqli_stmt_execute($checkStmt);
mysqli_stmt_store_result($checkStmt);

$adminExists = mysqli_stmt_num_rows($checkStmt) > 0;
mysqli_stmt_close($checkStmt);

if ($adminExists) {
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE users
         SET password_hash = ?, role = 'admin'
         WHERE username = ?"
    );

    mysqli_stmt_bind_param($stmt, "ss", $adminHash, $adminUsername);
} else {
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO users (username, email, password_hash, role)
         VALUES (?, ?, ?, 'admin')"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "sss",
        $adminUsername,
        $adminEmail,
        $adminHash
    );
}

if (!$stmt || !mysqli_stmt_execute($stmt)) {
    exit("Could not create or update the admin account.");
}

mysqli_stmt_close($stmt);
echo "Admin account is ready.";
?>