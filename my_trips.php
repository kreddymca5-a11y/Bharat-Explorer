<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

// Check user login.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/php/db_connection.php';
require_once __DIR__ . '/php/image_helper.php';

date_default_timezone_set('Asia/Kolkata');

$user_id = (int) $_SESSION["user_id"];

// Generate CSRF token.
if (
    empty($_SESSION["csrf_token"]) ||
    !is_string($_SESSION["csrf_token"])
) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Helper functions.
function escapeHtml($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function postText($name)
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? $value : '';
}

function positiveId($value)
{
    if (!is_string($value)) {
        return false;
    }

    return filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
}

function validDate($value)
{
    if (
        !is_string($value) ||
        !preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value) ||
        $value < '1000-01-01' ||
        $value > '9999-12-31'
    ) {
        return false;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

    return $date !== false &&
           $date->format('Y-m-d') === $value;
}

function validBudget($value)
{
    return is_string($value) &&
        preg_match(
            '/\A(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?\z/',
            $value
        ) === 1;
}

function tripDuration($start, $end)
{
    if (
        !validDate($start) ||
        !validDate($end) ||
        $end < $start
    ) {
        return 0;
    }

    $first = new DateTimeImmutable($start);
    $last = new DateTimeImmutable($end);

    return (int) $first->diff($last)->format('%a') + 1;
}

function displayDate($value)
{
    return validDate($value)
        ? (new DateTimeImmutable($value))->format('d-m-Y')
        : 'Unavailable';
}

// Notification message.
$message = $_SESSION["trip_message"] ?? "";
unset($_SESSION["trip_message"]);

$error = "";
$edit_trip = null;
$today = date('Y-m-d');

// Open Edit Trip form.
if (
    $_SERVER["REQUEST_METHOD"] === "GET" &&
    isset($_GET["edit"])
) {
    $trip_id = positiveId($_GET["edit"]);

    if ($trip_id === false) {
        http_response_code(400);
        exit("Invalid trip ID.");
    }

    try {
        $stmt = $conn->prepare(
            "SELECT
                t.id,
                t.trip_name,
                t.start_date,
                t.end_date,
                t.number_of_people,
                t.estimated_budget,
                d.name AS destination_name,
                d.state
             FROM trip_plans t
             INNER JOIN destinations d
                ON t.destination_id = d.id
             WHERE t.id = :trip_id
               AND t.user_id = :user_id
               AND t.status = 'planned'
             LIMIT 1"
        );

        $stmt->execute([
            ':trip_id' => $trip_id,
            ':user_id' => $user_id
        ]);

        $edit_trip = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$edit_trip) {
            http_response_code(404);
            exit("Trip not found or cannot be edited.");
        }

    } catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(500);
        exit("Unable to load trip.");
    }
}

// Update Trip.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !is_string($_POST["csrf_token"]) ||
        !hash_equals(
            $_SESSION["csrf_token"],
            $_POST["csrf_token"]
        )
    ) {
        http_response_code(403);
        exit("Invalid request.");
    }

    if (postText("action") !== "update_trip") {
        http_response_code(400);
        exit("Invalid action.");
    }

    $trip_id = positiveId($_POST["trip_id"] ?? null);

    if ($trip_id === false) {
        http_response_code(400);
        exit("Invalid trip ID.");
    }

    try {
        // Verify ownership and planned status.
        $stmt = $conn->prepare(
            "SELECT
                t.id,
                t.trip_name,
                t.start_date,
                t.end_date,
                t.number_of_people,
                t.estimated_budget,
                d.name AS destination_name,
                d.state
             FROM trip_plans t
             INNER JOIN destinations d
                ON t.destination_id = d.id
             WHERE t.id = :trip_id
               AND t.user_id = :user_id
               AND t.status = 'planned'
             LIMIT 1"
        );

        $stmt->execute([
            ':trip_id' => $trip_id,
            ':user_id' => $user_id
        ]);

        $edit_trip = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$edit_trip) {
            http_response_code(404);
            exit("Trip not found or cannot be edited.");
        }

        $original_start = $edit_trip["start_date"];

        $trip_name = trim(postText("trip_name"));
        $start_date = postText("start_date");
        $end_date = postText("end_date");
        $people_value = postText("number_of_people");
        $budget_value = postText("estimated_budget");

        $number_of_people = filter_var(
            $people_value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 100
                ]
            ]
        );

        // Preserve entered values if validation fails.
        $edit_trip["trip_name"] = $trip_name;
        $edit_trip["start_date"] = $start_date;
        $edit_trip["end_date"] = $end_date;
        $edit_trip["number_of_people"] = $people_value;
        $edit_trip["estimated_budget"] = $budget_value;

        if (
            $trip_name === "" ||
            !mb_check_encoding($trip_name, 'UTF-8') ||
            mb_strlen($trip_name, 'UTF-8') > 150
        ) {
            $error = "Enter a valid trip name of up to 150 characters.";

        } elseif (
            !validDate($start_date) ||
            !validDate($end_date)
        ) {
            $error = "Please enter valid travel dates.";

        } elseif (
            $start_date < $today &&
            $start_date !== $original_start
        ) {
            $error = "A new start date cannot be in the past.";

        } elseif ($end_date < $start_date) {
            $error = "End date cannot be before start date.";

        } elseif ($number_of_people === false) {
            $error = "Travellers must be between 1 and 100.";

        } elseif (!validBudget($budget_value)) {
            $error =
                "Enter a budget from 0 to 99999999.99 " .
                "with at most 2 decimal places.";

        } else {
            // Update only this user's planned trip.
            $stmt = $conn->prepare(
                "UPDATE trip_plans
                 SET trip_name = :trip_name,
                     start_date = :start_date,
                     end_date = :end_date,
                     number_of_people = :people,
                     estimated_budget = :budget
                 WHERE id = :trip_id
                   AND user_id = :user_id
                   AND status = 'planned'"
            );

            $stmt->execute([
                ':trip_name' => $trip_name,
                ':start_date' => $start_date,
                ':end_date' => $end_date,
                ':people' => $number_of_people,
                ':budget' => $budget_value,
                ':trip_id' => $trip_id,
                ':user_id' => $user_id
            ]);

            if ($stmt->rowCount() === 0) {
                // An unchanged row can also produce a zero row count.
                $check = $conn->prepare(
                    "SELECT id
                     FROM trip_plans
                     WHERE id = ?
                       AND user_id = ?
                       AND status = 'planned'"
                );

                $check->execute([$trip_id, $user_id]);

                if (!$check->fetchColumn()) {
                    http_response_code(409);
                    exit("This trip is no longer available for editing.");
                }

                $_SESSION["trip_message"] =
                    "Trip details saved. No changes were required.";

            } else {
                $_SESSION["trip_message"] =
                    "Your trip has been updated successfully!";
            }

            header("Location: my_trips.php", true, 303);
            exit;
        }

    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = "Unable to update trip. Please try again.";
    }
}

// Fetch saved trips.
// IMPORTANT: Do not filter by d.is_active here.
// Existing trips must remain visible when a destination is archived.
try {
    $stmt = $conn->prepare(
        "SELECT
            t.id,
            t.trip_name,
            t.start_date,
            t.end_date,
            t.number_of_people,
            t.estimated_budget,
            t.status,
            d.name AS destination_name,
            d.state,
            d.image,
            d.is_active AS destination_is_active
         FROM trip_plans t
         INNER JOIN destinations d
            ON t.destination_id = d.id
         WHERE t.user_id = :user_id
         ORDER BY t.id DESC"
    );

    $stmt->execute([
        ':user_id' => $user_id
    ]);

    $trips = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Unable to load trip plans.");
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

    <title>My Trips - Bharat Explorer</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            color: #333;
        }

        header {
            background: #173b63;
            color: white;
            text-align: center;
            padding: 35px 20px;
        }

        header h1 {
            margin: 0;
            font-size: 34px;
        }

        header p {
            margin-top: 15px;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 20px;
        }

        .navigation {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 30px;
        }

        .button {
            display: inline-block;
            background: #1769aa;
            color: white;
            padding: 13px 22px;
            text-decoration: none;
            border-radius: 6px;
            border: none;
            font: inherit;
            cursor: pointer;
            text-align: center;
        }

        .button:hover {
            background: #12558b;
        }

        h2 {
            text-align: center;
            color: #173b63;
        }

        .total {
            text-align: center;
            color: #555;
            margin-bottom: 30px;
        }

        .grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fill, minmax(min(100%, 320px), 1fr));
            gap: 25px;
        }

        .card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .card img {
            display: block;
            width: 100%;
            height: 210px;
            object-fit: cover;
            background: #e7eff7;
        }

        .card img.placeholder-image {
            object-fit: contain;
        }

        .content {
            padding: 22px;
        }

        .content h3 {
            color: #173b63;
            margin-top: 0;
            font-size: 23px;
        }

        .destination {
            color: #1769aa;
            font-weight: bold;
        }

        .archive-notice {
            background: #fff3cd;
            color: #664d03;
            border: 1px solid #ffe69c;
            border-radius: 6px;
            padding: 12px;
            line-height: 1.5;
            margin: 15px 0;
        }

        .details {
            line-height: 1.7;
        }

        .budget-box {
            background: #eaf3ff;
            padding: 15px;
            border-radius: 8px;
            margin-top: 18px;
        }

        .budget-box p {
            margin: 8px 0;
        }

        .status {
            display: inline-block;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: bold;
            text-transform: capitalize;
            margin-top: 15px;
            background: #eee;
        }

        .planned {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .ongoing {
            background: #fff3cd;
            color: #856404;
        }

        .completed {
            background: #d1fae5;
            color: #047857;
        }

        .cancelled {
            background: #fee2e2;
            color: #b91c1c;
        }

        .expense-btn,
        .edit-btn {
            display: block;
            width: 100%;
            color: white;
            text-decoration: none;
            text-align: center;
            padding: 12px 20px;
            border-radius: 6px;
            font-weight: bold;
            margin-top: 18px;
        }

        .expense-btn {
            background: #198754;
        }

        .expense-btn:hover {
            background: #146c43;
        }

        .edit-btn {
            background: #1769aa;
        }

        .edit-btn:hover {
            background: #12558b;
        }

        .cancel-btn {
            display: block;
            width: 100%;
            background: #dc3545;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
        }

        .cancel-btn:hover {
            background: #b91c1c;
        }

        .empty {
            background: white;
            text-align: center;
            padding: 60px 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .empty-icon {
            font-size: 60px;
        }

        .empty h3 {
            color: #173b63;
        }

        .message,
        .error {
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 25px;
        }

        .message {
            background: #e7f0ff;
            color: #173b63;
            border: 1px solid #bcd5f5;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        .edit-panel {
            max-width: 750px;
            margin: 0 auto 35px;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .edit-panel h2 {
            margin-top: 0;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            color: #173b63;
            margin-bottom: 8px;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #bcc8d4;
            border-radius: 6px;
            font: inherit;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .form-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .secondary {
            background: #5c6770;
        }

        @media (max-width: 600px) {
            .container {
                margin: 15px auto;
                padding: 15px;
            }

            .form-grid {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .edit-panel {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>🗺️ My Trips</h1>
    <p>View and manage your travel plans</p>
</header>

<main class="container">

    <nav class="navigation" aria-label="Trip navigation">
        <a href="dashboard.php" class="button">
            Back to Dashboard
        </a>

        <a href="trip_planner.php" class="button">
            + Plan New Trip
        </a>
    </nav>

    <?php if ($message !== ""): ?>
        <div class="message" role="status">
            <?= escapeHtml($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="error" role="alert">
            <?= escapeHtml($error) ?>
        </div>
    <?php endif; ?>

    <!-- Edit Trip form -->
    <?php if ($edit_trip): ?>

        <section class="edit-panel" id="edit-trip">

            <h2>Edit Trip Plan</h2>

            <p class="destination">
                Destination:
                <?= escapeHtml($edit_trip["destination_name"]) ?>
                -
                <?= escapeHtml($edit_trip["state"]) ?>
            </p>

            <form method="POST" action="my_trips.php">

                <input
                    type="hidden"
                    name="action"
                    value="update_trip"
                >

                <input
                    type="hidden"
                    name="trip_id"
                    value="<?= (int) $edit_trip["id"] ?>"
                >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= escapeHtml($_SESSION["csrf_token"]) ?>"
                >

                <div class="form-group">
                    <label for="trip_name">Trip Name</label>

                    <input
                        type="text"
                        id="trip_name"
                        name="trip_name"
                        maxlength="150"
                        value="<?= escapeHtml($edit_trip["trip_name"]) ?>"
                        required
                    >
                </div>

                <div class="form-grid">

                    <div class="form-group">
                        <label for="start_date">Start Date</label>

                        <input
                            type="date"
                            id="start_date"
                            name="start_date"
                            max="9999-12-31"
                            value="<?= escapeHtml($edit_trip["start_date"]) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="end_date">End Date</label>

                        <input
                            type="date"
                            id="end_date"
                            name="end_date"
                            max="9999-12-31"
                            value="<?= escapeHtml($edit_trip["end_date"]) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="number_of_people">
                            Number of Travellers
                        </label>

                        <input
                            type="number"
                            id="number_of_people"
                            name="number_of_people"
                            min="1"
                            max="100"
                            step="1"
                            value="<?= escapeHtml(
                                $edit_trip["number_of_people"]
                            ) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="estimated_budget">
                            Estimated Budget (₹)
                        </label>

                        <input
                            type="number"
                            id="estimated_budget"
                            name="estimated_budget"
                            min="0"
                            max="99999999.99"
                            step="0.01"
                            value="<?= escapeHtml(
                                $edit_trip["estimated_budget"]
                            ) ?>"
                            required
                        >
                    </div>

                </div>

                <div class="form-actions">
                    <button type="submit" class="button">
                        Save Changes
                    </button>

                    <a href="my_trips.php" class="button secondary">
                        Discard Changes
                    </a>
                </div>

            </form>
        </section>

    <?php endif; ?>

    <!-- Saved Trips -->
    <h2>My Saved Trip Plans</h2>

    <p class="total">
        Total Trips: <?= count($trips) ?>
    </p>

    <?php if (empty($trips)): ?>

        <div class="empty">
            <div class="empty-icon">🧳</div>

            <h3>No trip plans found</h3>

            <p>
                Start planning your next adventure
                across Incredible India.
            </p>

            <a href="trip_planner.php" class="button">
                Create Your First Trip
            </a>
        </div>

    <?php else: ?>

        <div class="grid">

            <?php foreach ($trips as $trip): ?>

                <?php
                $duration = tripDuration(
                    $trip["start_date"],
                    $trip["end_date"]
                );

                $people = max(
                    1,
                    (int) $trip["number_of_people"]
                );

                $budget = (float) $trip["estimated_budget"];
                $per_person = $budget / $people;

                $daily_budget = $duration > 0
                    ? $budget / $duration
                    : 0;

                $status = $trip["status"] ?? "planned";

                $status_class = in_array(
                    $status,
                    ['planned', 'ongoing', 'completed', 'cancelled'],
                    true
                ) ? $status : '';

                $destination_is_active =
                    (int) $trip["destination_is_active"] === 1;
                ?>

                <article class="card">

                    <?php
                    $imageUrl = getDestinationImage(
                        $trip["image"] ?? null
                    );

                    $isPlaceholder = (
                        $imageUrl === 'assets/destination-placeholder.svg'
                    );

                    $imageAlt = $isPlaceholder
                        ? 'Destination photo unavailable: ' .
                            $trip["destination_name"]
                        : $trip["destination_name"];
                    ?>

                    <img
                        src="<?= escapeHtml($imageUrl) ?>"
                        alt="<?= escapeHtml($imageAlt) ?>"
                        class="<?= $isPlaceholder
                            ? 'placeholder-image'
                            : 'destination-image' ?>"
                        loading="lazy"
                    >

                    <div class="content">

                        <h3><?= escapeHtml($trip["trip_name"]) ?></h3>

                        <p class="destination">
                            📍 <?= escapeHtml(
                                $trip["destination_name"]
                            ) ?>
                            <br>
                            <?= escapeHtml($trip["state"]) ?>
                        </p>

                        <!-- Archived destination notice -->
                        <?php if (!$destination_is_active): ?>

                            <div class="archive-notice">
                                <strong>Destination unavailable:</strong>
                                This destination is currently archived.
                                Your saved trip has been retained.
                            </div>

                        <?php endif; ?>

                        <div class="details">

                            <p>
                                <strong>Start Date:</strong>
                                <?= escapeHtml(
                                    displayDate($trip["start_date"])
                                ) ?>
                            </p>

                            <p>
                                <strong>End Date:</strong>
                                <?= escapeHtml(
                                    displayDate($trip["end_date"])
                                ) ?>
                            </p>

                            <p>
                                <strong>Duration:</strong>

                                <?php if ($duration > 0): ?>
                                    <?= $duration ?>
                                    <?= $duration === 1 ? "Day" : "Days" ?>
                                <?php else: ?>
                                    Unavailable
                                <?php endif; ?>
                            </p>

                            <p>
                                <strong>Travellers:</strong>
                                <?= $people ?>
                            </p>

                        </div>

                        <div class="budget-box">

                            <p>
                                <strong>Total Budget:</strong>
                                ₹<?= number_format($budget, 2) ?>
                            </p>

                            <p>
                                <strong>Budget Per Person:</strong>
                                ₹<?= number_format($per_person, 2) ?>
                            </p>

                            <p>
                                <strong>Daily Budget:</strong>

                                <?php if ($duration > 0): ?>
                                    ₹<?= number_format($daily_budget, 2) ?>
                                <?php else: ?>
                                    Unavailable
                                <?php endif; ?>
                            </p>

                        </div>

                        <!-- Trip status is separate from destination status. -->
                        <span class="status <?= escapeHtml($status_class) ?>">
                            <?= escapeHtml($status) ?>
                        </span>

                        <a
                            href="trip_expenses.php?trip_id=<?= (int) $trip["id"] ?>"
                            class="expense-btn"
                        >
                            View Expenses
                        </a>

                        <?php if ($status === "planned"): ?>

                            <a
                                href="my_trips.php?edit=<?= (int) $trip["id"] ?>#edit-trip"
                                class="edit-btn"
                            >
                                Edit Trip
                            </a>

                            <form
                                action="cancel_trip.php"
                                method="POST"
                                onsubmit="return confirm('Are you sure you want to cancel this trip?');"
                            >
                                <input
                                    type="hidden"
                                    name="trip_id"
                                    value="<?= (int) $trip["id"] ?>"
                                >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= escapeHtml(
                                        $_SESSION["csrf_token"]
                                    ) ?>"
                                >

                                <button
                                    type="submit"
                                    class="cancel-btn"
                                >
                                    Cancel Trip
                                </button>
                            </form>

                        <?php endif; ?>

                    </div>
                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

</body>
</html>