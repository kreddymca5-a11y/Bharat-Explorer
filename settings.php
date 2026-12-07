<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/php/db_connection.php';

$user_id = (int) $_SESSION['user_id'];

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

$success = $_SESSION['settings_success'] ?? '';
unset($_SESSION['settings_success']);

$error = '';
$user = null;

try {
    // Load only the account belonging to the logged-in user.
    $stmt = $conn->prepare(
        'SELECT id, name, email
         FROM users
         WHERE id = :user_id'
    );

    $stmt->execute(['user_id' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(403);
        exit('Account not found. Please log in again.');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        $name = $_POST['name'] ?? '';

        if (
            !is_string($token) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            http_response_code(403);
            $error = 'Invalid request. Refresh the page and try again.';
        } elseif (!is_string($name)) {
            $error = 'Please enter a valid name.';
        } else {
            $name = trim($name);

            if ($name === '' || strlen($name) > 100) {
                $error = 'Enter a name between 1 and 100 bytes long.';
            } else {
                $stmt = $conn->prepare(
                    'UPDATE users
                     SET name = :name
                     WHERE id = :user_id'
                );

                $stmt->execute([
                    'name' => $name,
                    'user_id' => $user_id
                ]);

                // Update the dashboard greeting.
                $_SESSION['user_name'] = $name;

                $_SESSION['settings_success'] =
                    'Your name was updated successfully.';

                header('Location: settings.php');
                exit;
            }
        }
    }
} catch (PDOException $e) {
    error_log('Settings error: ' . $e->getMessage());

    http_response_code(500);
    $error = 'Unable to load or update your profile. Please try again.';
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

    <title>Settings - Bharat Explorer</title>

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
            text-align: center;
            padding: 30px;
        }

        main {
            max-width: 750px;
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

        input[readonly] {
            background: #f2f5f9;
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

        .message {
            padding: 12px;
            border-radius: 6px;
            margin-top: 16px;
        }

        .success {
            background: #d1e7dd;
            color: #0f5132;
        }

        .error {
            background: #f8d7da;
            color: #842029;
        }
    </style>
</head>

<body>

<header>
    <h1>⚙️ Settings</h1>
    <p>Bharat Explorer</p>
</header>

<main>

    <a class="button" href="dashboard.php">
        Back to Dashboard
    </a>

    <?php if ($success !== ''): ?>
        <div class="message success" role="status">
            <?= escapeHtml($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="message error" role="alert">
            <?= escapeHtml($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($user): ?>

        <!-- MY PROFILE -->
        <section class="card">

            <h2>My Profile</h2>

            <form method="post" action="settings.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= escapeHtml($_SESSION['csrf_token']) ?>"
                >

                <label for="name">Full Name</label>

                <input
                    id="name"
                    name="name"
                    type="text"
                    maxlength="100"
                    required
                    autocomplete="name"
                    value="<?= escapeHtml($user['name']) ?>"
                >

                <label for="email">Email Address</label>

                <input
                    id="email"
                    type="email"
                    readonly
                    value="<?= escapeHtml($user['email']) ?>"
                >

                <button class="button" type="submit">
                    Save Changes
                </button>

            </form>

        </section>

        <!-- SECURITY SETTINGS -->
        <section class="card">

            <h2>🔐 Security</h2>

            <p>
                Manage your account security and update your password.
            </p>

            <a class="button" href="change_password.php">
                Change Password
            </a>

        </section>

    <?php endif; ?>

</main>

</body>
</html>