<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

require_once __DIR__ . '/php/db_connection.php';

$message = "";
$success = false;
$name = "";
$email = "";

// Generate registration CSRF token.
if (empty($_SESSION["register_csrf_token"])) {
    $_SESSION["register_csrf_token"] = bin2hex(random_bytes(32));
}

function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $csrf_token = $_POST["csrf_token"] ?? "";

    $name_input = $_POST["name"] ?? "";
    $email_input = $_POST["email"] ?? "";
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $accept_terms = $_POST["accept_terms"] ?? "";

    // Validate CSRF token.
    if (
        !is_string($csrf_token) ||
        !hash_equals(
            $_SESSION["register_csrf_token"],
            $csrf_token
        )
    ) {

        http_response_code(403);

        $message = "Invalid registration request. Please refresh the page.";

    } elseif (
        !is_string($name_input) ||
        !is_string($email_input) ||
        !is_string($password) ||
        !is_string($confirm_password) ||
        !is_string($accept_terms)
    ) {

        $message = "Invalid input. Please try again.";

    } else {

        $name = trim($name_input);
        $email = trim($email_input);

        // Validate registration information.
        if (
            $name === "" ||
            $email === "" ||
            $password === "" ||
            $confirm_password === ""
        ) {

            $message = "Please fill in all fields.";

        } elseif (strlen($name) > 100) {

            $message = "Name must not exceed 100 bytes.";

        } elseif (
            strlen($email) > 150 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {

            $message = "Please enter a valid email address.";

        } elseif (strlen($password) < 8) {

            $message = "Password must be at least 8 characters.";

        } elseif (
            strlen($password) > 72 ||
            strpos($password, "\0") !== false
        ) {

            $message = "Password is too long or contains invalid characters.";

        } elseif ($password !== $confirm_password) {

            $message = "Passwords do not match.";

        } elseif ($accept_terms !== "1") {

            $message = "Please acknowledge the Privacy Policy and accept the Terms and Conditions.";

        } else {

            try {

                // Hash password securely.
                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Insert new user using prepared statement.
                $stmt = $conn->prepare(
                    "INSERT INTO users (name, email, password)
                     VALUES (:name, :email, :password)"
                );

                $stmt->execute([
                    ":name" => $name,
                    ":email" => $email,
                    ":password" => $hashed_password
                ]);

                $message = "Registration successful! You can now log in.";

                $success = true;

                // Clear form values.
                $name = "";
                $email = "";

                // Generate a fresh registration token.
                $_SESSION["register_csrf_token"] =
                    bin2hex(random_bytes(32));

            } catch (PDOException $e) {

                if (
                    (int) ($e->errorInfo[1] ?? 0) === 1062
                ) {

                    $message = "This email is already registered.";

                } else {

                    error_log(
                        "Registration error: " . $e->getMessage()
                    );

                    $message = "Registration failed. Please try again.";

                }

            } catch (ValueError $e) {

                $message = "Unable to process the password. Please choose another password.";

            }

        }

    }

}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Create a Bharat Explorer account to explore destinations, plan trips and manage travel itineraries and expenses.">

    <meta name="theme-color" content="#173b63">

    <title>Register - Bharat Explorer</title>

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
            width: 460px;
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

        .field-label {
            display: block;
            font-size: 14px;
            font-weight: bold;
            color: #173b63;
            margin-top: 12px;
        }

        .form-input {
            width: 100%;
            padding: 12px;
            margin: 8px 0 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font: inherit;
        }

        .form-input:focus {
            outline: 2px solid #1769aa;
            border-color: #1769aa;
        }

        .password-help {
            font-size: 12px;
            color: #64748b;
            line-height: 1.6;
            margin: 0 0 12px;
        }

        button {
            width: 100%;
            padding: 13px;
            background: #1769aa;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font: inherit;
            font-weight: bold;
            margin-top: 15px;
        }

        button:hover {
            background: #12558b;
        }

        button:focus-visible,
        a:focus-visible,
        input[type="checkbox"]:focus-visible {
            outline: 3px solid #f58220;
            outline-offset: 3px;
        }

        .message {
            color: #b91c1c;
            background: #fef2f2;
            padding: 12px;
            border-radius: 6px;
            text-align: center;
            font-size: 14px;
            line-height: 1.6;
        }

        .message.success {
            color: #166534;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
        }

        a {
            color: #1769aa;
        }

        .terms-box {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: #f2f5f9;
            border: 1px solid #dbe3ed;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
        }

        .terms-box input {
            width: 18px;
            height: 18px;
            margin: 3px 0 0;
            flex-shrink: 0;
            accent-color: #1769aa;
            cursor: pointer;
        }

        .terms-box label {
            font-size: 13px;
            line-height: 1.7;
            cursor: pointer;
        }

        .terms-box a {
            font-weight: bold;
        }

        .login-link,
        .home-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }

        .login-link a,
        .home-link a {
            font-weight: bold;
            text-decoration: none;
        }

        .login-link a:hover,
        .home-link a:hover {
            text-decoration: underline;
        }

        .login-button {
            display: block;
            padding: 13px;
            background: #173b63;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            margin-top: 20px;
        }

        .login-button:hover {
            background: #1769aa;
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

        <h2>Create Your Account</h2>

        <p class="subtitle">

            Join Bharat Explorer and start planning
            your journey across India.

        </p>

        <?php if ($message !== ""): ?>

            <p
                class="message <?= $success ? 'success' : '' ?>"
                role="<?= $success ? 'status' : 'alert' ?>">

                <?= escapeHtml($message) ?>

            </p>

        <?php endif; ?>

        <?php if ($success): ?>

            <a href="login.php" class="login-button">

                Continue to Login

            </a>

        <?php else: ?>

            <form method="POST" action="register.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= escapeHtml(
                        $_SESSION["register_csrf_token"]
                    ) ?>"
                >

                <label class="field-label" for="name">

                    Full Name

                </label>

                <input
                    class="form-input"
                    type="text"
                    id="name"
                    name="name"
                    placeholder="Enter your full name"
                    value="<?= escapeHtml($name) ?>"
                    maxlength="100"
                    autocomplete="name"
                    required
                >

                <label class="field-label" for="email">

                    Email Address

                </label>

                <input
                    class="form-input"
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email address"
                    value="<?= escapeHtml($email) ?>"
                    maxlength="150"
                    autocomplete="email"
                    required
                >

                <label class="field-label" for="password">

                    Password

                </label>

                <input
                    class="form-input"
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Create a strong password"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    aria-describedby="passwordHelp"
                    required
                >

                <p class="password-help" id="passwordHelp">

                    Use at least 8 characters.
                    Choose a unique password that you do not
                    use for other accounts.

                </p>

                <label class="field-label" for="confirm_password">

                    Confirm Password

                </label>

                <input
                    class="form-input"
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Re-enter your password"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    required
                >

                <div class="terms-box">

                    <input
                        type="checkbox"
                        id="accept_terms"
                        name="accept_terms"
                        value="1"
                        required
                    >

                    <label for="accept_terms">

                        I acknowledge the

                        <a href="privacy_policy.php"
                           target="_blank"
                           rel="noopener noreferrer">

                            Privacy Policy

                        </a>

                        and agree to the

                        <a href="terms_conditions.php"
                           target="_blank"
                           rel="noopener noreferrer">

                            Terms and Conditions

                        </a>.

                    </label>

                </div>

                <button type="submit">

                    Create Account

                </button>

            </form>

            <div class="login-link">

                Already have an account?

                <a href="login.php">

                    Login Here

                </a>

            </div>

        <?php endif; ?>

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