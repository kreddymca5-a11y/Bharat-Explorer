<?php

declare(strict_types=1);

require_once __DIR__ . '/php/session_security.php';

startBharatSession();

// Prevent caching.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Accept POST requests only.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    http_response_code(405);
    exit("Method not allowed.");
}

// Validate the logout CSRF token.
$submittedToken = $_POST["csrf_token"] ?? null;
$sessionToken = $_SESSION["logout_csrf_token"] ?? null;

if (
    !is_string($submittedToken) ||
    !is_string($sessionToken) ||
    strlen($sessionToken) !== 64 ||
    !hash_equals($sessionToken, $submittedToken)
) {
    http_response_code(403);
    exit("Invalid or expired logout request.");
}

// Determine the correct login page before clearing the session.
$redirect = isset($_SESSION["admin_id"])
    ? "admin/login.php"
    : "login.php";

// Clear all authenticated session data.
$_SESSION = [];

// Remove the session cookie using its existing settings.
if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        [
            "expires" => time() - 42000,
            "path" => $params["path"],
            "domain" => $params["domain"],
            "secure" => $params["secure"],
            "httponly" => $params["httponly"],
            "samesite" => $params["samesite"] ?? "Lax"
        ]
    );
}

// Destroy the server-side session.
if (!session_destroy()) {
    error_log("Bharat Explorer session destruction failed.");
    http_response_code(500);
    exit("Unable to complete logout. Please try again.");
}

// Redirect using POST-Redirect-GET.
header("Location: " . $redirect, true, 303);
exit;