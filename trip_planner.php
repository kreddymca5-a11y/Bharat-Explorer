<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/php/db_connection.php';

date_default_timezone_set('Asia/Kolkata');

$user_id = (int) $_SESSION["user_id"];
$method = $_SERVER["REQUEST_METHOD"];

if ($method !== "GET" && $method !== "POST") {
    header("Allow: GET, POST");
    http_response_code(405);
    exit("Method not allowed.");
}

$error = "";

if (
    empty($_SESSION["csrf_token"]) ||
    !is_string($_SESSION["csrf_token"])
) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$success = isset($_SESSION["trip_message"]) &&
           is_string($_SESSION["trip_message"])
    ? $_SESSION["trip_message"]
    : "";

unset($_SESSION["trip_message"]);

function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function postText($name, $default = ''): string
{
    $value = $_POST[$name] ?? $default;
    return is_string($value) ? $value : $default;
}

function validDate($value): bool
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

function validBudget($value): bool
{
    return is_string($value) &&
        preg_match(
            '/\A(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?\z/',
            $value
        ) === 1;
}

/*
 * All three tables must support transactions.
 * InnoDB is also required for the destination row lock.
 */
function tripTablesUseInnoDB(PDO $conn): bool
{
    $stmt = $conn->query(
        "SELECT TABLE_NAME, ENGINE
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME IN (
               'destinations',
               'trip_plans',
               'notifications'
           )"
    );

    $tables = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    foreach (['destinations', 'trip_plans', 'notifications'] as $table) {
        if (
            !isset($tables[$table]) ||
            strcasecmp((string) $tables[$table], 'InnoDB') !== 0
        ) {
            return false;
        }
    }

    return true;
}

// Default form values.
$trip_name = "";
$destination_value = "";
$start_date = "";
$end_date = "";
$people_value = "1";
$estimated_budget = "";

$today = date('Y-m-d');
$maximum_date = '9999-12-31';

// Load ONLY active destinations for new trip plans.
try {
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $conn->query(
        "SELECT id, name, state
         FROM destinations
         WHERE is_active = 1
         ORDER BY name ASC"
    );

    $destinations = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Load trip destinations: ' . $e->getMessage());
    http_response_code(500);
    exit("Unable to load destinations. Please try again later.");
}

$destination_ids = array_map(
    'intval',
    array_column($destinations, 'id')
);

// Validate direct Plan Trip links.
if ($method === "GET" && array_key_exists("destination_id", $_GET)) {
    $input = $_GET["destination_id"];

    $requested_id = is_string($input)
        ? filter_var(
            $input,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        )
        : false;

    if (
        $requested_id === false ||
        !in_array($requested_id, $destination_ids, true)
    ) {
        http_response_code(404);
        $success = "";
        $error = "This destination is unavailable for new trip plans.";
    } else {
        $destination_value = (string) $requested_id;
    }
}

// Save a new trip.
if ($method === "POST") {
    $success = "";

    // Validate CSRF token.
    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        http_response_code(403);
        exit("Invalid request. Refresh the Trip Planner and try again.");
    }

    $fields = [
        'trip_name',
        'destination_id',
        'start_date',
        'end_date',
        'number_of_people',
        'estimated_budget'
    ];

    foreach ($fields as $field) {
        if (
            array_key_exists($field, $_POST) &&
            !is_string($_POST[$field])
        ) {
            http_response_code(400);
            exit("Invalid trip data.");
        }
    }

    $trip_name = trim(postText('trip_name'));
    $destination_value = postText('destination_id');
    $start_date = postText('start_date');
    $end_date = postText('end_date');
    $people_value = postText('number_of_people');
    $estimated_budget = postText('estimated_budget');

    $destination_id = filter_var(
        $destination_value,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    $number_of_people = filter_var(
        $people_value,
        FILTER_VALIDATE_INT
    );

    if (
        $trip_name === "" ||
        !mb_check_encoding($trip_name, 'UTF-8') ||
        mb_strlen($trip_name, 'UTF-8') > 150
    ) {
        $error = "Enter a valid trip name.";

    } elseif ($destination_id === false) {
        $error = "Please select a valid destination.";

    } elseif (
        !validDate($start_date) ||
        !validDate($end_date)
    ) {
        $error = "Please enter valid travel dates with a four-digit year.";

    } elseif ($start_date < $today) {
        $error = "Start date cannot be in the past.";

    } elseif ($end_date < $start_date) {
        $error = "End date cannot be before start date.";

    } elseif (
        $number_of_people === false ||
        $number_of_people < 1 ||
        $number_of_people > 100
    ) {
        $error = "Number of travellers must be between 1 and 100.";

    } elseif (!validBudget($estimated_budget)) {
        $error =
            "Enter a budget from 0 to 99999999.99 " .
            "with at most 2 decimal places.";

    } else {
        try {
            if (!tripTablesUseInnoDB($conn)) {
                throw new RuntimeException(
                    'destinations, trip_plans and notifications must use InnoDB.'
                );
            }

            $conn->beginTransaction();

            /*
             * Lock the destination row and read its current status.
             * The dropdown alone is not sufficient protection.
             */
            $check = $conn->prepare(
                "SELECT id, is_active
                 FROM destinations
                 WHERE id = :destination_id
                 FOR UPDATE"
            );

            $check->execute([
                ':destination_id' => $destination_id
            ]);

            $locked_destination = $check->fetch(PDO::FETCH_ASSOC);

            if (
                !$locked_destination ||
                (int) $locked_destination['is_active'] !== 1
            ) {
                // Do not insert a trip or notification.
                $conn->rollBack();

                http_response_code(409);

                $error =
                    "This destination is no longer available for new trip plans. " .
                    "Please choose another destination.";

                $destination_value = "";

                // Remove it if it was archived after the dropdown was loaded.
                $destinations = array_values(array_filter(
                    $destinations,
                    static fn($d) => (int) $d['id'] !== $destination_id
                ));

            } else {
                // 1. Save the trip for the logged-in user.
                $stmt = $conn->prepare(
                    "INSERT INTO trip_plans
                    (
                        user_id,
                        destination_id,
                        trip_name,
                        start_date,
                        end_date,
                        number_of_people,
                        estimated_budget,
                        status
                    )
                    VALUES
                    (
                        :user_id,
                        :destination_id,
                        :trip_name,
                        :start_date,
                        :end_date,
                        :number_of_people,
                        :estimated_budget,
                        :status
                    )"
                );

                $stmt->execute([
                    ':user_id' => $user_id,
                    ':destination_id' => $destination_id,
                    ':trip_name' => $trip_name,
                    ':start_date' => $start_date,
                    ':end_date' => $end_date,
                    ':number_of_people' => $number_of_people,
                    ':estimated_budget' => $estimated_budget,
                    ':status' => 'planned'
                ]);

                // 2. Create the trip notification.
                $notification_title = "Trip Plan Created";

                $notification_message =
                    'Your trip plan "' . $trip_name .
                    '" has been saved successfully.';

                $stmt = $conn->prepare(
                    "INSERT INTO notifications
                        (user_id, title, message)
                     VALUES
                        (:user_id, :title, :message)"
                );

                $stmt->execute([
                    ':user_id' => $user_id,
                    ':title' => $notification_title,
                    ':message' => $notification_message
                ]);

                // 3. Save both records and release the destination lock.
                $conn->commit();

                $_SESSION["trip_message"] =
                    "Your trip plan has been saved successfully!";

                header("Location: trip_planner.php", true, 303);
                exit;
            }

        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            error_log(
                'Save trip and notification: ' . $e->getMessage()
            );

            http_response_code(500);

            $error =
                "Unable to save your trip plan. " .
                "Please check Saved Trips before trying again.";
        }
    }
}

$has_destinations = count($destinations) > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Smart Trip Planner - Bharat Explorer</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
        }

        header {
            background: #173b63;
            color: white;
            text-align: center;
            padding: 35px 20px;
        }

        header h1 {
            margin: 0 0 15px;
        }

        .container {
            max-width: 950px;
            margin: 35px auto;
            padding: 20px;
        }

        .navigation {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 25px;
        }

        .back-btn {
            display: inline-block;
            background: #1769aa;
            color: white;
            padding: 12px 20px;
            border-radius: 6px;
            text-decoration: none;
        }

        .form-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            color: #173b63;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 22px;
        }

        label {
            display: block;
            font-weight: bold;
            color: #173b63;
            margin-bottom: 10px;
        }

        input,
        select {
            width: 100%;
            padding: 13px;
            border: 1px solid #ccd3dc;
            border-radius: 6px;
            font-size: 16px;
            background: white;
        }

        input:focus,
        select:focus {
            outline: 2px solid #1769aa;
            border-color: #1769aa;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .summary {
            background: #edf4fc;
            border: 1px solid #c9dcef;
            border-radius: 10px;
            padding: 25px;
            margin-top: 15px;
        }

        .summary h3 {
            color: #173b63;
            text-align: center;
            margin-top: 0;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .summary-box {
            background: white;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
        }

        .summary-box p {
            color: #555;
            margin: 0 0 12px;
        }

        .summary-box strong {
            color: #1769aa;
            font-size: 24px;
            overflow-wrap: anywhere;
        }

        .save-btn {
            width: 100%;
            background: #1769aa;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 15px;
            font-size: 17px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 25px;
        }

        .save-btn:hover,
        .back-btn:hover {
            background: #12558b;
        }

        .success {
            background: #e8f5e9;
            color: #198754;
            padding: 15px;
            border: 1px solid #198754;
            border-radius: 6px;
            margin-bottom: 20px;
            text-align: center;
        }

        .error {
            background: #fce8e8;
            color: #b52a37;
            padding: 15px;
            border: 1px solid #dc3545;
            border-radius: 6px;
            margin-bottom: 20px;
            text-align: center;
        }

        footer {
            background: #173b63;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }

        @media (max-width: 600px) {
            .form-grid,
            .summary-grid {
                grid-template-columns: 1fr;
            }

            .form-card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>🗺️ Smart Trip Planner</h1>
    <p>Plan your perfect journey across Incredible India</p>
</header>

<main class="container">

    <div class="navigation">
        <a href="dashboard.php" class="back-btn">
            Back to Dashboard
        </a>

        <a href="destinations.php" class="back-btn">
            Explore Destinations
        </a>
    </div>

    <div class="form-card">

        <h2>Create Your Trip Plan</h2>

        <?php if ($success !== ""): ?>
            <div class="success" role="status">
                <?= escapeHtml($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="error" role="alert">
                <?= escapeHtml($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($has_destinations): ?>

        <form method="POST" action="trip_planner.php">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= escapeHtml($_SESSION['csrf_token']) ?>">

            <div class="form-group">
                <label for="trip_name">Trip Name</label>

                <input type="text"
                       id="trip_name"
                       name="trip_name"
                       placeholder="Example: Goa Family Trip"
                       maxlength="150"
                       value="<?= escapeHtml($trip_name) ?>"
                       required>
            </div>

            <div class="form-group">
                <label for="destination_id">Select Destination</label>

                <select id="destination_id"
                        name="destination_id"
                        required>

                    <option value="">-- Select Destination --</option>

                    <?php foreach ($destinations as $destination): ?>
                        <option
                            value="<?= (int) $destination['id'] ?>"
                            <?= $destination_value ===
                                (string) $destination['id']
                                ? 'selected' : '' ?>>
                            <?= escapeHtml(
                                $destination['name'] .
                                " - " .
                                $destination['state']
                            ) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-grid">

                <div class="form-group">
                    <label for="start_date">Start Date</label>

                    <input type="date"
                           id="start_date"
                           name="start_date"
                           min="<?= escapeHtml($today) ?>"
                           max="<?= escapeHtml($maximum_date) ?>"
                           value="<?= escapeHtml($start_date) ?>"
                           required>
                </div>

                <div class="form-group">
                    <label for="end_date">End Date</label>

                    <input type="date"
                           id="end_date"
                           name="end_date"
                           min="<?= escapeHtml($today) ?>"
                           max="<?= escapeHtml($maximum_date) ?>"
                           value="<?= escapeHtml($end_date) ?>"
                           required>
                </div>

                <div class="form-group">
                    <label for="number_of_people">
                        Number of Travellers
                    </label>

                    <input type="number"
                           id="number_of_people"
                           name="number_of_people"
                           min="1"
                           max="100"
                           step="1"
                           value="<?= escapeHtml($people_value) ?>"
                           required>
                </div>

                <div class="form-group">
                    <label for="estimated_budget">
                        Estimated Budget (₹)
                    </label>

                    <input type="number"
                           id="estimated_budget"
                           name="estimated_budget"
                           min="0"
                           max="99999999.99"
                           step="0.01"
                           placeholder="Enter total budget"
                           value="<?= escapeHtml($estimated_budget) ?>"
                           required>
                </div>

            </div>

            <div class="summary">
                <h3>📊 Trip Summary</h3>

                <div class="summary-grid">

                    <div class="summary-box">
                        <p>Trip Duration</p>
                        <strong id="duration">0 Days</strong>
                    </div>

                    <div class="summary-box">
                        <p>Total Budget</p>
                        <strong id="totalBudget">₹0.00</strong>
                    </div>

                    <div class="summary-box">
                        <p>Budget Per Person</p>
                        <strong id="perPerson">₹0.00</strong>
                    </div>

                    <div class="summary-box">
                        <p>Daily Trip Budget</p>
                        <strong id="perDay">₹0.00</strong>
                    </div>

                </div>
            </div>

            <button type="submit" class="save-btn">
                Save Trip Plan
            </button>

        </form>

        <?php else: ?>

            <p>No destinations are currently available for new trip plans.</p>

        <?php endif; ?>

    </div>
</main>

<footer>
    &copy; <?= date("Y") ?>
    Bharat Explorer | Smart Tourism System
</footer>

<?php if ($has_destinations): ?>
<script>
const startDate = document.getElementById("start_date");
const endDate = document.getElementById("end_date");
const people = document.getElementById("number_of_people");
const budget = document.getElementById("estimated_budget");

function formatCurrency(amount) {
    return new Intl.NumberFormat("en-IN", {
        style: "currency",
        currency: "INR"
    }).format(amount);
}

function calculateTrip() {
    let days = 0;

    if (
        startDate.value &&
        endDate.value &&
        startDate.validity.valid &&
        endDate.validity.valid
    ) {
        const difference =
            endDate.valueAsNumber - startDate.valueAsNumber;

        if (Number.isFinite(difference) && difference >= 0) {
            days = Math.round(difference / 86400000) + 1;
        }
    }

    const totalPeople = Number(people.value) || 0;
    const enteredBudget = Number(budget.value);

    const totalBudget =
        Number.isFinite(enteredBudget) && enteredBudget >= 0
            ? enteredBudget
            : 0;

    const budgetPerPerson =
        totalPeople > 0 ? totalBudget / totalPeople : 0;

    const budgetPerDay =
        days > 0 ? totalBudget / days : 0;

    document.getElementById("duration").textContent =
        days + (days === 1 ? " Day" : " Days");

    document.getElementById("totalBudget").textContent =
        formatCurrency(totalBudget);

    document.getElementById("perPerson").textContent =
        formatCurrency(budgetPerPerson);

    document.getElementById("perDay").textContent =
        formatCurrency(budgetPerDay);
}

function updateEndDateMinimum() {
    endDate.min =
        startDate.value && startDate.validity.valid
            ? startDate.value
            : startDate.min;
}

startDate.addEventListener("input", function () {
    updateEndDateMinimum();
    calculateTrip();
});

startDate.addEventListener("change", function () {
    updateEndDateMinimum();

    if (
        startDate.value &&
        startDate.validity.valid &&
        endDate.value &&
        endDate.valueAsNumber < startDate.valueAsNumber
    ) {
        endDate.value = startDate.value;
    }

    calculateTrip();
});

endDate.addEventListener("input", calculateTrip);
people.addEventListener("input", calculateTrip);
budget.addEventListener("input", calculateTrip);

updateEndDateMinimum();
calculateTrip();
</script>
<?php endif; ?>

</body>
</html>