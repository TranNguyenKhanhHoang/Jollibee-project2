<?php
session_start();
mysqli_report(MYSQLI_REPORT_OFF);
require_once "settings.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = mysqli_prepare(
        $conn,
        "SELECT password_hash, role
         FROM users
         WHERE username = ?"
    );

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $hash, $role);

        if (mysqli_stmt_fetch($stmt) && password_verify($password, $hash)) {
            mysqli_stmt_close($stmt);

            session_regenerate_id(true);

            // Clear any previous login state before setting the new one.
            unset(
                $_SESSION["loggedin"],
                $_SESSION["username"],
                $_SESSION["user"],
                $_SESSION["role"]
            );

            if ($role === "admin") {
                $_SESSION["loggedin"] = true;
                $_SESSION["username"] = $username;
                $_SESSION["role"] = "admin";
                $_SESSION["flash_success"] = "Admin login successful.";
            } else {
                $_SESSION["user"] = $username;
                $_SESSION["role"] = "user";
                $_SESSION["flash_success"] =
                    "Login successful. Welcome, " . $username . ".";
            }

            $redirectTo = $_SESSION["redirect_after_login"] ?? "index.php";
            unset($_SESSION["redirect_after_login"]);

            if (!in_array($redirectTo, ["apply.php", "index.php"], true)) {
            $redirectTo = "index.php";
            }

            header("Location: " . $redirectTo);
            exit();
        }

        mysqli_stmt_close($stmt);
    }

    $error = "Invalid username or password.";
}

$pageTitle = "Login";
include "include/header.inc";
include "include/nav.inc";
?>

<main>
    <section class="container">
        <h2>Login</h2>

        <?php if ($error !== ""): ?>
            <p class="error-message" role="alert">
                <?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8") ?>
            </p>
        <?php endif; ?>

        <form action="login.php" method="post">
            <p>
                <label for="username">Username</label><br>
                <input
                    type="text"
                    id="username"
                    name="username"
                    required
                    autocomplete="username"
                >
            </p>

            <p>
                <label for="password">Password</label><br>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                >
            </p>

            <p>
                <button type="submit" class="btn">Login</button>
            </p>
        </form>

        <p>No account yet? <a href="signup.php">Sign up</a></p>
    </section>
</main>

<?php include "include/footer.inc"; ?>