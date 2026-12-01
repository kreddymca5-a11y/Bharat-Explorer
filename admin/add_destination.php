<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../php/db_connection.php';

function escapeHtml(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function postText(string $key): string
{
    $value = $_POST[$key] ?? "";
    return is_string($value) ? trim($value) : "";
}

function textLength(string $value): int
{
    return function_exists('mb_strlen')
        ? mb_strlen($value, 'UTF-8')
        : strlen($value);
}

// Validate optional cost fields
function validCost(string $value, bool $positive = false): bool
{
    if ($value === "") {
        return true;
    }

    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $value)) {
        return false;
    }

    $amount = (float) $value;

    if (!is_finite($amount) || $amount > 99999999.99) {
        return false;
    }

    return $positive ? $amount > 0 : $amount >= 0;
}

// Supported destination categories
$allowedCategories = [
    "Beach",
    "Historical",
    "Nature",
    "Religious",
    "Hill Station",
    "Adventure",
    "Wildlife"
];

// Generate CSRF token
if (
    empty($_SESSION["add_destination_csrf"]) ||
    !is_string($_SESSION["add_destination_csrf"])
) {
    $_SESSION["add_destination_csrf"] =
        bin2hex(random_bytes(32));
}

$message = $_SESSION["add_destination_message"] ?? "";
unset($_SESSION["add_destination_message"]);

$error = "";

$name = "";
$state = "";
$description = "";
$category = "";
$estimatedCost = "";
$dailyCost = "";
$bestSeason = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    $name = postText("name");
    $state = postText("state");
    $description = postText("description");
    $category = postText("category");
    $estimatedCost = postText("estimated_cost");
    $dailyCost = postText("daily_cost_per_person");
    $bestSeason = postText("best_season");

    // Validate CSRF token
    if (
        !is_string($token) ||
        !hash_equals(
            $_SESSION["add_destination_csrf"],
            $token
        )
    ) {
        http_response_code(403);

        $error =
            "Invalid request. Refresh this page and try again.";

    } elseif (
        $name === "" ||
        $state === "" ||
        $description === ""
    ) {
        $error =
            "Please enter the destination name, state and description.";

    } elseif (
        textLength($name) > 150 ||
        textLength($state) > 100 ||
        textLength($description) > 5000
    ) {
        $error =
            "Name: maximum 150 characters; state: 100; description: 5000.";

    } elseif (
        !is_string($_POST["category"] ?? "") ||
        !is_string($_POST["estimated_cost"] ?? "") ||
        !is_string($_POST["daily_cost_per_person"] ?? "") ||
        !is_string($_POST["best_season"] ?? "")
    ) {
        $error = "Invalid destination details.";

    } elseif (
        $category !== "" &&
        !in_array($category, $allowedCategories, true)
    ) {
        $error = "Please select a valid destination category.";

    } elseif (!validCost($estimatedCost)) {

        $error = "Please enter a valid estimated cost.";

    } elseif (!validCost($dailyCost, true)) {

        $error = "Daily cost per person must be greater than zero and contain no more than two decimal places.";

    } elseif (textLength($bestSeason) > 100) {

        $error = "Best season must not exceed 100 characters.";

    } else {

        // Validate uploaded image
        $image = $_FILES["image"] ?? null;

        if (
            !is_array($image) ||
            !isset(
                $image["error"],
                $image["tmp_name"],
                $image["size"]
            ) ||
            $image["error"] !== UPLOAD_ERR_OK ||
            !is_string($image["tmp_name"]) ||
            !is_uploaded_file($image["tmp_name"])
        ) {
            $error = "Please select a valid image.";

        } elseif (
            $image["size"] <= 0 ||
            $image["size"] > 5 * 1024 * 1024
        ) {
            $error = "Image must be 5 MB or smaller.";

        } else {

            $temp = $image["tmp_name"];
            $info = @getimagesize($temp);

            $allowed = [
                IMAGETYPE_JPEG => "jpg",
                IMAGETYPE_PNG  => "png",
                IMAGETYPE_WEBP => "webp"
            ];

            if (
                $info === false ||
                !isset($allowed[$info[2]])
            ) {
                $error =
                    "Only JPG, PNG and WebP images are allowed.";

            } else {

                $uploadDir = __DIR__ . "/../images/";

                if (
                    !is_dir($uploadDir) ||
                    !is_writable($uploadDir)
                ) {
                    error_log(
                        "Destination image directory is unavailable."
                    );

                    $error =
                        "Image storage is unavailable. Please contact the administrator.";

                } else {

                    $filename = bin2hex(random_bytes(16))
                        . "." . $allowed[$info[2]];

                    $imagePath = $uploadDir . $filename;

                    if (!move_uploaded_file($temp, $imagePath)) {

                        $error = "Image upload failed.";

                    } else {

                        try {

                            $conn->setAttribute(
                                PDO::ATTR_ERRMODE,
                                PDO::ERRMODE_EXCEPTION
                            );

                            $stmt = $conn->prepare(
                                "INSERT INTO destinations
                                (
                                    name,
                                    state,
                                    description,
                                    image,
                                    category,
                                    estimated_cost,
                                    daily_cost_per_person,
                                    best_season,
                                    is_active
                                )
                                VALUES
                                (
                                    :name,
                                    :state,
                                    :description,
                                    :image,
                                    :category,
                                    :estimated_cost,
                                    :daily_cost_per_person,
                                    :best_season,
                                    1
                                )"
                            );

                            $stmt->execute([
                                ":name" => $name,

                                ":state" => $state,

                                ":description" => $description,

                                ":image" => $filename,

                                ":category" =>
                                    $category === ""
                                    ? null
                                    : $category,

                                ":estimated_cost" =>
                                    $estimatedCost === ""
                                    ? null
                                    : $estimatedCost,

                                ":daily_cost_per_person" =>
                                    $dailyCost === ""
                                    ? null
                                    : $dailyCost,

                                ":best_season" =>
                                    $bestSeason === ""
                                    ? null
                                    : $bestSeason
                            ]);

                            $_SESSION["add_destination_message"] =
                                "Destination added successfully!";

                            header(
                                "Location: add_destination.php",
                                true,
                                303
                            );

                            exit;

                        } catch (PDOException $e) {

                            error_log(
                                "Add destination: " .
                                $e->getMessage()
                            );

                            if (
                                is_file($imagePath) &&
                                !unlink($imagePath)
                            ) {
                                error_log(
                                    "Could not remove image: " .
                                    $filename
                                );
                            }

                            $error =
                                "Unable to save destination. Please try again.";
                        }
                    }
                }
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

    <title>Add Destination - Bharat Explorer</title>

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
            padding: 25px;
            text-align: center;
        }

        .container {
            max-width: 600px;
            margin: 40px auto;
            padding: 35px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,.1);
        }

        h2 {
            color: #173b63;
            text-align: center;
        }

        label {
            display: block;
            margin-top: 20px;
            font-weight: bold;
        }

        input,
        textarea,
        select {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font: inherit;
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        input:focus,
        textarea:focus,
        select:focus {
            outline: 2px solid #1769aa;
            outline-offset: 1px;
        }

        .help-text {
            display: block;
            margin-top: 7px;
            color: #596579;
            font-size: 13px;
            line-height: 1.5;
        }

        .section-heading {
            color: #173b63;
            font-size: 18px;
            margin-top: 30px;
            padding-bottom: 10px;
            border-bottom: 1px solid #ddd;
        }

        .information {
            background: #edf4fc;
            border-left: 4px solid #1769aa;
            padding: 15px;
            margin-top: 20px;
            border-radius: 6px;
            font-size: 14px;
            line-height: 1.6;
            color: #173b63;
        }

        button,
        .back {
            display: block;
            width: 100%;
            padding: 13px;
            margin-top: 20px;
            background: #1769aa;
            color: white;
            border: none;
            border-radius: 6px;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background: #12578e;
        }

        .back {
            background: #173b63;
        }

        .back:hover {
            background: #102c4b;
        }

        .success {
            color: #176b36;
            text-align: center;
        }

        .error {
            color: #b42318;
            text-align: center;
        }

        @media (max-width: 650px) {

            .container {
                margin: 20px 12px;
                padding: 22px;
            }

        }

    </style>

</head>

<body>

<header>

    <h1>Bharat Explorer Admin Panel</h1>

    <p>Add New Tourist Destination</p>

</header>

<main class="container">

    <h2>Add Destination</h2>

    <?php if ($message !== ""): ?>

        <p class="success" role="status">
            <?= escapeHtml((string) $message) ?>
        </p>

    <?php endif; ?>

    <?php if ($error !== ""): ?>

        <p class="error" role="alert">
            <?= escapeHtml($error) ?>
        </p>

    <?php endif; ?>

    <form method="POST"
          enctype="multipart/form-data">

        <input type="hidden"
               name="csrf_token"
               value="<?= escapeHtml(
                   $_SESSION["add_destination_csrf"]
               ) ?>">

        <h3 class="section-heading">
            Basic Destination Information
        </h3>

        <label for="name">
            Destination Name
        </label>

        <input id="name"
               type="text"
               name="name"
               required
               maxlength="150"
               value="<?= escapeHtml($name) ?>">

        <label for="state">
            State
        </label>

        <input id="state"
               type="text"
               name="state"
               required
               maxlength="100"
               value="<?= escapeHtml($state) ?>">

        <label for="description">
            Description
        </label>

        <textarea id="description"
                  name="description"
                  required
                  maxlength="5000"><?= escapeHtml($description) ?></textarea>

        <h3 class="section-heading">
            Travel Recommendation Details
        </h3>

        <label for="category">
            Destination Category
        </label>

        <select id="category" name="category">

            <option value="">
                Select Category (Optional)
            </option>

            <?php foreach ($allowedCategories as $item): ?>

                <option
                    value="<?= escapeHtml($item) ?>"
                    <?= $category === $item ? "selected" : "" ?>>

                    <?= escapeHtml($item) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <label for="estimated_cost">
            Estimated Cost Per Person (₹)
        </label>

        <input id="estimated_cost"
               type="number"
               name="estimated_cost"
               min="0"
               max="99999999.99"
               step="0.01"
               placeholder="Example: 5000"
               value="<?= escapeHtml($estimatedCost) ?>">

        <small class="help-text">
            Used by the existing Smart Recommendations module.
            This is not the daily travel cost.
        </small>

        <label for="daily_cost_per_person">
            Daily Cost Per Person (₹)
        </label>

        <input id="daily_cost_per_person"
               type="number"
               name="daily_cost_per_person"
               min="0.01"
               max="99999999.99"
               step="0.01"
               placeholder="Example: 1500"
               value="<?= escapeHtml($dailyCost) ?>">

        <small class="help-text">
            Estimated daily expense for one traveller.
            Used by AI Travel Recommendations.
        </small>

        <label for="best_season">
            Best Season to Visit
        </label>

        <input id="best_season"
               type="text"
               name="best_season"
               maxlength="100"
               placeholder="Example: October to March"
               value="<?= escapeHtml($bestSeason) ?>">

        <div class="information">

            <strong>Recommendation Information</strong>

            <p>
                Total estimated trip cost =
                Daily cost per person × Number of days
                × Number of travellers.
            </p>

            <p>
                Enter a valid category and positive daily cost
                to include this destination in AI Travel
                Recommendations.
            </p>

            <p>
                Costs are approximate estimates and should
                exclude travel to and from the destination
                for the daily cost calculation.
            </p>

        </div>

        <h3 class="section-heading">
            Destination Image
        </h3>

        <label for="image">
            Destination Image (maximum 5 MB)
        </label>

        <input id="image"
               type="file"
               name="image"
               accept=".jpg,.jpeg,.png,.webp"
               required>

        <small class="help-text">
            Supported formats: JPG, PNG and WebP.
        </small>

        <button type="submit">
            Add Destination
        </button>

    </form>

    <a href="destinations.php" class="back">
        View All Destinations
    </a>

</main>

</body>
</html>