<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

require_once __DIR__ . '/php/db_connection.php';
require_once __DIR__ . '/php/login_rate_limiter.php';

// Prevent caching of the login page.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

$error = "";

// Generate a secure login CSRF token.
if (
    !isset($_SESSION["login_csrf_token"]) ||
    !is_string($_SESSION["login_csrf_token"]) ||
    strlen($_SESSION["login_csrf_token"]) !== 64
) {
    $_SESSION["login_csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? null;

    if (
        !is_string($submittedToken) ||
        !hash_equals(
            $_SESSION["login_csrf_token"],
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

    // Reject invalid input types.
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

        } elseif (
            strlen($email) > 150 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {

            $error = "Please enter a valid email address.";

        } elseif (
            strlen($password) > 72 ||
            strpos($password, "\0") !== false
        ) {

            $error = "Invalid email or password.";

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

                // Use the canonical stored account identity.
                $rateEmail = $user
                    ? (string) $user["email"]
                    : $email;

                $clientIp = getLoginClientIp();

                // Occasionally remove expired tracking records.
                maybeCleanupLoginAttempts($conn);

                $rateResult = reserveLoginAttempt(
                    $conn,
                    'user',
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
                $passwordHash = $user
                    ? (string) $user["password"]
                    : '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

                $passwordValid = password_verify(
                    $password,
                    $passwordHash
                );

                if (
                    $user &&
                    $passwordValid
                ) {

                    /*
                     * SESSION SECURITY FIX
                     *
                     * Remove all data from the previous session.
                     * This includes existing admin details,
                     * user details and CSRF tokens.
                     *
                     * Do this only after verifying the password.
                     */

                    // Clear only unchanged account counters.
                    clearSuccessfulLoginAttempts(
                        $conn,
                        'user',
                        $rateEmail,
                        $clientIp,
                        $rateResult['reservation']
                    );

                    $_SESSION = [];

                    // Create a fresh session ID.
                    if (!session_regenerate_id(true)) {

                        http_response_code(500);

                        exit(
                            "Unable to start a secure session. " .
                            "Please try again."
                        );
                    }

                    // Store authenticated user details.
                    $_SESSION["user_id"] = (int) $user["id"];
                    $_SESSION["user_name"] = $user["name"];

                    // Redirect to the user dashboard.
                    header("Location: dashboard.php", true, 303);
                    exit;

                } else {

                    $error = "Invalid email or password.";

                }

            } catch (Throwable $e) {

                http_response_code(503);

                error_log(
                    "User login error: " . $e->getMessage()
                );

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

    <meta name="description"
          content="Log in to your Bharat Explorer account to manage travel plans, saved itineraries and estimated travel expenses.">

    <meta name="theme-color" content="#173b63">

    <title>Login - Bharat Explorer</title>

    <link rel="icon"
          type="image/png"
          href="icons/icon-192.png">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            min-height: 100dvh;
            margin: 0;
            color: #334155;
        }

        .page-content {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px 20px;
        }

        .container {
            background: white;
            padding: 35px;
            border-radius: 12px;
            width: 420px;
            max-width: 100%;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .logo-container {
            text-align: center;
        }

        .logo {
            width: 85px;
            height: 85px;
            border-radius: 18px;
        }

        h2 {
            text-align: center;
            color: #173b63;
            margin-bottom: 10px;
        }

        .subtitle {
            text-align: center;
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 25px;
        }

        label {
            display: block;
            font-size: 14px;
            font-weight: bold;
            color: #173b63;
            margin-top: 12px;
        }

        input {
            width: 100%;
            padding: 12px;
            margin: 8px 0 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font: inherit;
        }

        input:focus {
            outline: 2px solid #1769aa;
            border-color: #1769aa;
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
            font-weight: bold;
            margin-top: 10px;
        }

        button:hover {
            background: #12558b;
        }

        button:focus-visible,
        a:focus-visible {
            outline: 3px solid #f58220;
            outline-offset: 3px;
        }

        .error {
            color: #b91c1c;
            background: #fef2f2;
            padding: 12px;
            border-radius: 6px;
            text-align: center;
            font-size: 14px;
        }

        .register-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }

        a {
            color: #1769aa;
        }

        .register-link a {
            font-weight: bold;
            text-decoration: none;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        .home-link {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
        }

        .home-link a {
            text-decoration: none;
            font-weight: bold;
        }

        .home-link a:hover {
            text-decoration: underline;
        }

        .project-notice {
            margin-top: 25px;
            padding: 15px;
            background: #f2f5f9;
            border-left: 4px solid #1769aa;
            border-radius: 6px;
            font-size: 13px;
            line-height: 1.7;
        }

        .project-notice strong {
            display: block;
            color: #173b63;
            margin-bottom: 5px;
        }

        /* Website transparency footer */

        .site-footer {
            background: #173b63;
            color: white;
            padding: 25px 20px;
            text-align: center;
        }

        .footer-container {
            max-width: 1050px;
            margin: 0 auto;
        }

        .footer-links {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 15px 25px;
            margin-bottom: 20px;
        }

        .footer-links a {
            color: white;
            font-size: 14px;
            font-weight: bold;
            text-decoration: none;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }

        .footer-divider {
            border: 0;
            border-top: 1px solid rgba(255,255,255,0.25);
            margin: 20px 0;
        }

        .footer-project {
            font-size: 14px;
            font-weight: bold;
        }

        .footer-contact {
            color: #dbeafe;
            font-size: 13px;
            line-height: 1.7;
        }

        .footer-contact a {
            color: white;
            overflow-wrap: anywhere;
        }

        .footer-copyright {
            color: #dbeafe;
            font-size: 12px;
            margin-bottom: 0;
        }

        @media (max-width: 600px) {

            .page-content {
                padding: 20px 15px;
            }

            .container {
                padding: 25px 20px;
            }

            .footer-links {
                gap: 12px 18px;
            }

            .footer-links a {
                font-size: 13px;
            }

        }

    </style>

</head>

<body>

<div class="page-content">

    <main class="container">

        <div class="logo-container">

            <img
                src="icons/icon-192.png"
                alt="Bharat Explorer logo"
                class="logo"
            >

        </div>

        <h2>Bharat Explorer Login</h2>

        <p class="subtitle">

            Smart Tourism &amp; Travel Planner

        </p>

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
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $_SESSION["login_csrf_token"],
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    "UTF-8"
                ) ?>"
            >

            <label for="email">
                Email Address
            </label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your email address"
                autocomplete="username"
                required
            >

            <label for="password">
                Password
            </label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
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

        <div class="home-link">

            <a href="index.php">
                &larr; Back to Home
            </a>

        </div>

        <div class="project-notice">

            <strong>About Bharat Explorer</strong>

            Bharat Explorer is an independent academic
            tourism and travel planning project.

            It is not an official government tourism
            website or commercial travel agency.

            Booking features are for demonstration
            purposes, and no online payments are processed.

        </div>

    </main>

</div>

<!-- Website Transparency Footer -->

<footer class="site-footer">

    <div class="footer-container">

        <nav
            class="footer-links"
            aria-label="Website information">

            <a href="about.php">
                About Us
            </a>

            <a href="privacy_policy.php">
                Privacy Policy
            </a>

            <a href="terms_conditions.php">
                Terms &amp; Conditions
            </a>

            <a href="contact.php">
                Contact Us
            </a>

        </nav>

        <hr class="footer-divider">

        <p class="footer-project">

            Independent Academic Tourism Project

        </p>

        <p class="footer-contact">

            Support:

            <a href="mailto:bharatexplorer.project@gmail.com">

                bharatexplorer.project@gmail.com

            </a>

        </p>

        <p class="footer-copyright">

            &copy; <?= date("Y") ?> Bharat Explorer.
            All rights reserved.

        </p>

    </div>

</footer>

</body>

</html>