<?php
require_once __DIR__ . '/../php/session_security.php';
startBharatSession();

// Prevent caching of the administrator login page.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// An already authenticated admin can go to the admin dashboard.
if (isset($_SESSION["admin_id"])) {
    header("Location: dashboard.php", true, 303);
    exit;
}

require_once __DIR__ . '/../php/db_connection.php';
require_once __DIR__ . '/../php/login_rate_limiter.php';

$error = "";

// Generate a dedicated administrator login CSRF token.
if (
    !isset($_SESSION["admin_login_csrf_token"]) ||
    !is_string($_SESSION["admin_login_csrf_token"]) ||
    strlen($_SESSION["admin_login_csrf_token"]) !== 64
) {
    $_SESSION["admin_login_csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Validate the administrator login CSRF token.
    $submittedToken = $_POST["csrf_token"] ?? null;

    if (
        !is_string($submittedToken) ||
        !hash_equals(
            $_SESSION["admin_login_csrf_token"],
            $submittedToken
        )
    ) {

        http_response_code(403);

        exit(
            "Invalid or expired login request. " .
            "Please reopen the login page and try again."
        );
    }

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

        // Validate required fields.
        if ($email === "" || $password === "") {

            $error = "Please enter email and password.";

        // Validate email format and length.
        } elseif (
            strlen($email) > 150 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {

            $error = "Please enter a valid email address.";

        // Reject excessive password input and null bytes.
        } elseif (
            strlen($password) > 4096 ||
            strpos($password, "\0") !== false
        ) {

            $error = "Invalid email or password.";

        } else {

            try {

                // Look up the administrator account.
                $stmt = $conn->prepare(
                    "SELECT id, name, email, password
                     FROM admins
                     WHERE email = :email
                     LIMIT 1"
                );

                $stmt->execute([
                    ":email" => $email
                ]);

                $admin = $stmt->fetch(PDO::FETCH_ASSOC);

                // Use the canonical stored account identity.
                $rateEmail = $admin
                    ? (string) $admin["email"]
                    : $email;

                $clientIp = getLoginClientIp();

                // Occasionally remove expired tracking records.
                maybeCleanupLoginAttempts($conn);

                $rateResult = reserveLoginAttempt(
                    $conn,
                    'admin',
                    $rateEmail,
                    $clientIp
                );

                if (!$rateResult['allowed']) {

                    http_response_code(429);

                    header(
                        "Retry-After: " .
                        max(1, (int) $rateResult['retry_after'])
                    );

                    exit(
                        "Too many login attempts. " .
                        "Please try again later."
                    );
                }

                // Perform password verification even when
                // the submitted account does not exist.
                $passwordHash = $admin
                    ? (string) $admin["password"]
                    : '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

                $passwordValid = password_verify(
                    $password,
                    $passwordHash
                );

                // Authenticate before changing the current session.
                if (
                    $admin &&
                    $passwordValid
                ) {

                    /*
                     * SESSION SECURITY
                     *
                     * Clear all previous session data,
                     * including:
                     *
                     * - User details
                     * - Administrator details
                     * - Old CSRF tokens
                     */

                    // Clear only unchanged account counters.
                    clearSuccessfulLoginAttempts(
                        $conn,
                        'admin',
                        $rateEmail,
                        $clientIp,
                        $rateResult['reservation']
                    );

                    $_SESSION = [];

                    // Create a fresh session ID for the admin login.
                    if (!session_regenerate_id(true)) {

                        http_response_code(500);

                        exit(
                            "Unable to start a secure session. " .
                            "Please try again."
                        );
                    }

                    // Store only authenticated administrator details.
                    $_SESSION["admin_id"] = (int) $admin["id"];
                    $_SESSION["admin_name"] = $admin["name"];

                    // Redirect to the administrator dashboard.
                    header("Location: dashboard.php", true, 303);
                    exit;
                }

                // Use a generic authentication error.
                $error = "Invalid email or password.";

            } catch (Throwable $e) {

                http_response_code(503);

                // Log database errors privately.
                error_log(
                    "Admin login error: " . $e->getMessage()
                );

                // Do not expose database errors to visitors.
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

        <!-- Administrator login CSRF protection -->

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(
                $_SESSION["admin_login_csrf_token"],
                ENT_QUOTES | ENT_SUBSTITUTE,
                "UTF-8"
            ) ?>"
        >

        <input
            type="email"
            name="email"
            placeholder="Admin Email"
            aria-label="Admin Email"
            autocomplete="username"
            maxlength="150"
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
