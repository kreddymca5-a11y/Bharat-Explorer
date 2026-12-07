<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

// Only logged-in users can access this page.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/php/db_connection.php';

function escapeHtml($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

$userId = (int)$_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit('Method not allowed.');
}

// Use a separate CSRF token for itinerary deletion.
if (empty($_SESSION['delete_itinerary_csrf'])) {
    $_SESSION['delete_itinerary_csrf'] = bin2hex(random_bytes(32));
}

// A GET request displays the confirmation page.
// A POST request performs the deletion.
$rawId = $method === 'POST'
    ? ($_POST['id'] ?? null)
    : ($_GET['id'] ?? null);

$id = filter_var(
    $rawId,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($id === false) {
    http_response_code(400);
    exit('Invalid itinerary ID.');
}

// Validate the CSRF token before processing a deletion.
if ($method === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['delete_itinerary_csrf'], $token)
    ) {
        http_response_code(403);
        exit('Invalid security token. Please go back and try again.');
    }
}

try {
    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // Confirm that this itinerary belongs to the logged-in user.
    $stmt = $conn->prepare(
        'SELECT
            s.id,
            s.travel_days,
            s.total_budget,
            d.name AS destination_name
         FROM saved_itineraries s
         LEFT JOIN destinations d
            ON d.id = s.destination_id
         WHERE s.id = :id
           AND s.user_id = :user_id'
    );

    $stmt->execute([
        'id' => $id,
        'user_id' => $userId
    ]);

    $itinerary = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$itinerary) {
        http_response_code(404);
        exit('Itinerary not found.');
    }

    if ($method === 'POST') {

        /*
         * The saved_itinerary_days table has an
         * ON DELETE CASCADE foreign key.
         *
         * Deleting the parent itinerary therefore also
         * deletes its associated daily records.
         */

        $stmt = $conn->prepare(
            'DELETE FROM saved_itineraries
             WHERE id = :id
               AND user_id = :user_id'
        );

        $stmt->execute([
            'id' => $id,
            'user_id' => $userId
        ]);

        if ($stmt->rowCount() !== 1) {
            http_response_code(404);
            exit('Itinerary not found or already deleted.');
        }

        // Rotate the token after a successful deletion.
        unset($_SESSION['delete_itinerary_csrf']);

        // Redirect so refreshing does not repeat the POST request.
        header('Location: saved_itineraries.php', true, 303);
        exit;
    }

} catch (PDOException $e) {
    error_log($e->getMessage());

    http_response_code(500);
    exit('Unable to process the itinerary. Please try again later.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Delete Itinerary - Bharat Explorer</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            color: #263238;
        }

        header {
            background: #173b63;
            color: white;
            text-align: center;
            padding: 30px 20px;
        }

        header h1 {
            margin: 0 0 10px;
        }

        .container {
            max-width: 700px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        h2 {
            color: #173b63;
        }

        .warning {
            color: #b02a37;
            font-weight: bold;
            line-height: 1.5;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 25px;
        }

        .button {
            display: inline-block;
            padding: 12px 18px;
            border: none;
            border-radius: 7px;
            color: white;
            font: bold 15px Arial, sans-serif;
            text-decoration: none;
            cursor: pointer;
        }

        .red {
            background: #b02a37;
        }

        .red:hover {
            background: #8f202b;
        }

        .blue {
            background: #1769aa;
        }

        .blue:hover {
            background: #12558b;
        }
    </style>
</head>

<body>

<header>
    <h1>Delete Itinerary</h1>
    <p>Bharat Explorer</p>
</header>

<main class="container">

    <section class="card">

        <h2>Confirm Deletion</h2>

        <p>
            Destination:
            <strong>
                <?= escapeHtml(
                    $itinerary['destination_name']
                    ?? 'Destination unavailable'
                ) ?>
            </strong>
        </p>

        <p>
            Itinerary ID:
            <?= (int)$itinerary['id'] ?>
        </p>

        <p>
            Duration:
            <?= (int)$itinerary['travel_days'] ?> days
        </p>

        <p>
            Planned Budget:
            ₹<?= escapeHtml($itinerary['total_budget']) ?>
        </p>

        <p class="warning">
            Are you sure you want to permanently delete this
            itinerary? Its saved daily activities and estimated
            expenses will also be deleted. This cannot be undone.
        </p>

        <form method="POST" action="delete_itinerary.php">

            <input
                type="hidden"
                name="id"
                value="<?= (int)$itinerary['id'] ?>"
            >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escapeHtml(
                    $_SESSION['delete_itinerary_csrf']
                ) ?>"
            >

            <div class="actions">

                <button type="submit" class="button red">
                    Yes, Delete Itinerary
                </button>

                <a
                    href="saved_itineraries.php?id=<?= (int)$itinerary['id'] ?>"
                    class="button blue"
                >
                    Cancel
                </a>

            </div>

        </form>

    </section>

</main>

</body>
</html>