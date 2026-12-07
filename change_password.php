<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/php/db_connection.php';

$user_id = (int) $_SESSION['user_id'];
$error = '';

function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        http_response_code(403);
        $error = 'Invalid request. Refresh the page and try again.';

    } elseif (
        !is_string($current) ||
        !is_string($new) ||
        !is_string($confirm)
    ) {
        $error = 'Invalid password input.';

    } elseif (
        $current === '' ||
        $new === '' ||
        $confirm === ''
    ) {
        $error = 'Please complete all password fields.';

    } elseif (
        strlen($new) < 8 ||
        strlen($new) > 72 ||
        str_contains($new, "\0")
    ) {
        $error = 'Use a new password between 8 and 72 bytes long.';

    } elseif ($new !== $confirm) {
        $error = 'The new passwords do not match.';

    } elseif ($current === $new) {
        $error = 'Choose a password different from your current password.';

    } else {
        try {
            // Get the password hash for the logged-in account only.
            $stmt = $conn->prepare(
                'SELECT password
                 FROM users
                 WHERE id = :id'
            );

            $stmt->execute(['id' => $user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                !$user ||
                !password_verify($current, $user['password'])
            ) {
                $error = 'Your current password is incorrect.';

            } else {
                // Store a hash, never the plain-text password.
                $hash = password_hash($new, PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    'UPDATE users
                     SET password = :password
                     WHERE id = :id'
                );

                $stmt->execute([
                    'password' => $hash,
                    'id' => $user_id
                ]);

                // End the current login session.
                $_SESSION = [];

                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();

                    setcookie(
                        session_name(),
                        '',
                        time() - 42000,
                        $params['path'],
                        $params['domain'],
                        $params['secure'],
                        $params['httponly']
                    );
                }

                session_destroy();

                header('Location: login.php?password_changed=1');
                exit;
            }

        } catch (PDOException $e) {
            error_log(
                'Password change error: ' . $e->getMessage()
            );

            http_response_code(500);
            $error = 'Unable to change your password. Please try again.';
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

    <title>Change Password - Bharat Explorer</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            color: #173b63;
        }

        header {
            background: #173b63;
            color: white;
            padding: 30px;
            text-align: center;
        }

        main {
            max-width: 650px;
            margin: 30px auto;
            padding: 0 16px;
        }

        .card {
            background: white;
            padding: 24px;
            margin-top: 16px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, .08);
        }

        label {
            display: block;
            font-weight: bold;
            margin: 18px 0 7px;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font: inherit;
        }

        small {
            display: block;
            margin-top: 6px;
        }

        .button {
            display: inline-block;
            background: #1769aa;
            color: white;
            padding: 11px 17px;
            border: 0;
            border-radius: 6px;
            text-decoration: none;
            font: inherit;
            cursor: pointer;
        }

        .button:hover {
            background: #12558b;
        }

        form .button {
            margin-top: 20px;
        }

        .error {
            background: #f8d7da;
            color: #842029;
            padding: 12px;
            border-radius: 6px;
        }
    </style>
</head>

<body>

<header>
    <h1>🔐 Change Password</h1>
    <p>Bharat Explorer</p>
</header>

<main>

    <a class="button" href="settings.php">
        Back to Settings
    </a>

    <section class="card">

        <h2>Update Your Password</h2>

        <?php if ($error !== ''): ?>
            <p class="error" role="alert">
                <?= escapeHtml($error) ?>
            </p>
        <?php endif; ?>

        <form method="post" action="change_password.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escapeHtml($_SESSION['csrf_token']) ?>"
            >

            <label for="current">
                Current Password
            </label>

            <input
                type="password"
                id="current"
                name="current_password"
                autocomplete="current-password"
                required
            >

            <label for="new">
                New Password
            </label>

            <input
                type="password"
                id="new"
                name="new_password"
                autocomplete="new-password"
                aria-describedby="password-help"
                required
            >

            <small id="password-help">
                Use 8–72 bytes (8–72 characters for ordinary English text).
            </small>

            <label for="confirm">
                Confirm New Password
            </label>

            <input
                type="password"
                id="confirm"
                name="confirm_password"
                autocomplete="new-password"
                required
            >

            <button class="button" type="submit">
                Change Password
            </button>

        </form>

    </section>

</main>

</body>
</html>