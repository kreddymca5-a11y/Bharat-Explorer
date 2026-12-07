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

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        $notification_id = filter_var(
            $_POST['notification_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (
            !is_string($token) ||
            !hash_equals($_SESSION['csrf_token'], $token) ||
            $notification_id === false
        ) {
            http_response_code(400);
            exit('Invalid request.');
        }

        // A user can update only their own notification.
        $stmt = $conn->prepare(
            'UPDATE notifications
             SET is_read = 1
             WHERE id = :id AND user_id = :user_id AND is_read = 0'
        );
        $stmt->execute([
            'id' => $notification_id,
            'user_id' => $user_id
        ]);

        header('Location: notifications.php');
        exit;
    }

    $stmt = $conn->prepare(
        'SELECT id, title, message, is_read, created_at
         FROM notifications
         WHERE user_id = :user_id
         ORDER BY created_at DESC, id DESC'
    );
    $stmt->execute(['user_id' => $user_id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Unable to load notifications. Please try again later.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Notifications - Bharat Explorer</title>
    <style>
        * { box-sizing: border-box; }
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
            padding: 25px;
        }
        main {
            max-width: 850px;
            margin: 30px auto;
            padding: 0 16px;
        }
        .button {
            display: inline-block;
            background: #1769aa;
            color: white;
            padding: 10px 16px;
            border: 0;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            font: inherit;
        }
        .notification {
            background: white;
            margin-top: 16px;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,.08);
        }
        .unread { border-left: 5px solid #1769aa; }
        .notification h2 { font-size: 19px; margin-top: 0; }
        .notification p { color: #333; white-space: pre-wrap; }
        .meta { color: #666; font-size: 13px; margin-bottom: 12px; }
    </style>
</head>
<body>
<header>
    <h1>🔔 Notifications</h1>
    <p>Bharat Explorer</p>
</header>

<main>
    <a class="button" href="dashboard.php">Back to Dashboard</a>

    <?php if (!$notifications): ?>
        <section class="notification">
            <h2>No notifications yet</h2>
            <p>Your travel updates will appear here.</p>
        </section>
    <?php else: ?>
        <?php foreach ($notifications as $item): ?>
            <article class="notification <?= $item['is_read'] ? '' : 'unread' ?>">
                <h2><?= escapeHtml($item['title']) ?></h2>
                <p><?= escapeHtml($item['message']) ?></p>

                <div class="meta">
                    <?= escapeHtml($item['created_at']) ?>
                    · <?= $item['is_read'] ? 'Read' : 'Unread' ?>
                </div>

                <?php if (!$item['is_read']): ?>
                    <form method="post" action="notifications.php">
                        <input type="hidden" name="csrf_token"
                               value="<?= escapeHtml($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="notification_id"
                               value="<?= (int) $item['id'] ?>">
                        <button class="button" type="submit">Mark as read</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
</body>
</html>