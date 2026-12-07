<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Bharat Explorer - Shared Session Security
|--------------------------------------------------------------------------
|
| Centralized session configuration for normal users and administrators.
| Supports local HTTP development and production HTTPS hosting.
|
*/

/**
 * Determine whether the current request uses HTTPS.
 */
function isBharatSecureRequest(): bool
{
    $https = strtolower(
        (string) ($_SERVER["HTTPS"] ?? "")
    );

    return $https === "on"
        || $https === "1"
        || (string) ($_SERVER["SERVER_PORT"] ?? "") === "443";
}

/**
 * Stop the request if secure session initialization fails.
 */
function bharatSessionFailure(): never
{
    error_log(
        "Bharat Explorer: Session initialization failed."
    );

    http_response_code(500);

    exit(
        "Unable to initialize a secure session. " .
        "Please try again later."
    );
}

/**
 * Initialize a securely configured PHP session.
 */
function startBharatSession(): void
{
    // Avoid starting the same session twice.
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Ensure PHP session support is available.
    if (session_status() === PHP_SESSION_DISABLED) {
        bharatSessionFailure();
    }

    // Session settings must be configured before output.
    if (headers_sent()) {
        bharatSessionFailure();
    }

    $secure = isBharatSecureRequest();

    // Centralized session security settings.
    $settings = [
        "session.use_strict_mode" => "1",
        "session.use_only_cookies" => "1",
        "session.use_cookies" => "1",
        "session.use_trans_sid" => "0"
    ];

    foreach ($settings as $setting => $value) {

        if ((string) ini_get($setting) !== $value) {

            if (ini_set($setting, $value) === false) {
                bharatSessionFailure();
            }

        }

        if ((string) ini_get($setting) !== $value) {
            bharatSessionFailure();
        }
    }

    // Configure session cookie protection.
    $cookieConfigured = session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "domain" => "",
        "secure" => $secure,
        "httponly" => true,
        "samesite" => "Lax"
    ]);

    if (!$cookieConfigured) {
        bharatSessionFailure();
    }

    // Start the protected session.
    if (!session_start()) {
        bharatSessionFailure();
    }
}