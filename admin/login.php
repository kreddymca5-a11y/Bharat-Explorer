<?php
session_start();

// An already authenticated admin can go to the admin dashboard.
if (isset($_SESSION["admin_id"])) {
    header("Location: dashboard.php");
    exit;
}

require_once __DIR__ . '/../php/db_connection.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email_input = $_POST["email"] ?? "";
    $password_input = $_POST["password"] ?? "";

    // Validate input types before using them.
    if (
        !is_string($email_input) ||
        !is_string($password_input)
    ) {

        $error = "Invalid login request.";

    } else {

        $email = trim($email_input);
        $password = $password_input;

        if ($email === "" || $password === "") {

            $error = "Please enter email and password.";

        } else {

            try {

                // Look up the administrator account.
                $stmt = $conn->prepare(
                    "SELECT id, name, password
                     FROM admins
                     WHERE email = :email
                     LIMIT 1"
                );

                $stmt->execute([
                    ":email" => $email
                ]);

                $admin = $stmt->fetch(PDO::FETCH_ASSOC);

                // Authenticate before changing the current session.
                if (
                    $admin &&
                    password_verify($password, $admin["password"])
                ) {

                    /*
                     * SESSION SECURITY FIX
                     *
                     * Clear data from the previous login, including:
                     * user_id, user_name, and old CSRF tokens.
                     */
                    $_SESSION = [];

                    // Create a fresh session ID for the admin login.
                    if (!session_regenerate_id(true)) {

                        http_response_code(500);

                        exit(
                            "Unable to start a secure session. " .
                            "Please try again."
                        );
                    }

                    // Store only the authenticated admin's details.
                    $_SESSION["admin_id"] = (int) $admin["id"];
                    $_SESSION["admin_name"] = $admin["name"];

                    header("Location: dashboard.php", true, 303);
                    exit;
                }

                $error = "Invalid email or password.";

            } catch (PDOException $e) {

                error_log(
                    "Admin login error: " . $e->getMessage()
                );

                $error = "Login failed. Please try again later.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Admin Login - Bharat Explorer</title>

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-box {
            background: white;
            padding: 40px;
            width: 400px;
            max-width: 90%;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        h2 {
            color: #173b63;
            text-align: center;
        }

        input {
            box-sizing: border-box;
            width: 100%;
            padding: 14px;
            margin: 12px 0;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        button {
            width: 100%;
            padding: 14px;
            background: #1769aa;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        button:hover {
            background: #12558b;
        }

        .error {
            color: #c62828;
            text-align: center;
        }
    </style>
</head>

<body>

<div class="login-box">

    <h2>Bharat Explorer Admin Login</h2>

    <?php if ($error !== ""): ?>

        <p class="error" role="alert">
            <?= htmlspecialchars(
                $error,
                ENT_QUOTES | ENT_SUBSTITUTE,
                "UTF-8"
            ) ?>
        </p>

    <?php endif; ?>

    <form method="POST" action="login.php">

        <input
            type="email"
            name="email"
            placeholder="Admin Email"
            aria-label="Admin Email"
            autocomplete="username"
            required
        >

        <input
            type="password"
            name="password"
            placeholder="Admin Password"
            aria-label="Admin Password"
            autocomplete="current-password"
            required
        >

        <button type="submit">
            Admin Login
        </button>

    </form>

</div>

</body>
</html>