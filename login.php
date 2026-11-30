<?php
session_start();

require_once __DIR__ . '/php/db_connection.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email_input = $_POST["email"] ?? "";
    $password_input = $_POST["password"] ?? "";

    // Reject invalid input types before using trim() or password_verify().
    if (
        !is_string($email_input) ||
        !is_string($password_input)
    ) {

        $error = "Invalid login request.";

    } else {

        $email = trim($email_input);
        $password = $password_input;

        if ($email === "" || $password === "") {

            $error = "Please enter your email and password.";

        } else {

            try {

                // Find the normal-user account.
                $stmt = $conn->prepare(
                    "SELECT id, name, email, password
                     FROM users
                     WHERE email = :email
                     LIMIT 1"
                );

                $stmt->execute([
                    ":email" => $email
                ]);

                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if (
                    $user &&
                    password_verify($password, $user["password"])
                ) {

                    /*
                     * SESSION SECURITY FIX
                     *
                     * Remove all data from the previous session.
                     * This includes any existing admin_id, admin_name,
                     * user details, and CSRF token.
                     *
                     * Do this only after verifying the user's password.
                     */
                    $_SESSION = [];

                    // Create a fresh session ID for this login.
                    if (!session_regenerate_id(true)) {

                        http_response_code(500);

                        exit(
                            "Unable to start a secure session. " .
                            "Please try again."
                        );
                    }

                    // Store only the newly authenticated user's details.
                    $_SESSION["user_id"] = (int) $user["id"];
                    $_SESSION["user_name"] = $user["name"];

                    // Redirect to the normal-user dashboard.
                    header("Location: dashboard.php", true, 303);
                    exit;

                } else {

                    $error = "Invalid email or password.";

                }

            } catch (PDOException $e) {

                error_log("User login error: " . $e->getMessage());

                $error = "Login failed. Please try again.";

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

    <title>Login - Bharat Explorer</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .container {
            background: white;
            padding: 35px;
            border-radius: 12px;
            width: 350px;
            max-width: 90%;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            color: #173b63;
        }

        input {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
            font: inherit;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #1769aa;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font: inherit;
        }

        button:hover {
            background: #12558b;
        }

        .error {
            color: red;
            text-align: center;
        }

        .register-link {
            text-align: center;
            margin-top: 20px;
        }

    </style>

</head>

<body>

<div class="container">

    <h2>Bharat Explorer Login</h2>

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
            placeholder="Email Address"
            aria-label="Email Address"
            autocomplete="username"
            required
        >

        <input
            type="password"
            name="password"
            placeholder="Password"
            aria-label="Password"
            autocomplete="current-password"
            required
        >

        <button type="submit">
            Login
        </button>

    </form>

    <div class="register-link">

        Don't have an account?

        <a href="register.php">
            Register Here
        </a>

    </div>

</div>

</body>

</html>