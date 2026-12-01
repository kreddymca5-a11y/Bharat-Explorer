<?php
session_start();

// Only logged-in administrators can access this page.
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../php/db_connection.php';

function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}

function postText(string $key): string
{
    $value = $_POST[$key] ?? "";
    return is_string($value) ? trim($value) : "";
}

function textLength(string $value): int
{
    return function_exists("mb_strlen")
        ? mb_strlen($value, "UTF-8")
        : strlen($value);
}

// Validate optional cost fields.
function validCost(
    string $value,
    bool $positive = false
): bool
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

function localImageExists(string $filename): bool
{
    if (
        $filename === "" ||
        $filename === "." ||
        $filename === ".." ||
        str_contains($filename, "/") ||
        str_contains($filename, "\\") ||
        str_contains($filename, "\0")
    ) {
        return false;
    }

    return is_file(
        __DIR__ . "/../images/" . $filename
    );
}

// Supported recommendation categories.
$allowedCategories = [
    "Beach",
    "Historical",
    "Nature",
    "Religious",
    "Hill Station",
    "Adventure",
    "Wildlife"
];

// Generate a separate CSRF token for destination editing.
if (
    empty($_SESSION["edit_destination_csrf"]) ||
    !is_string($_SESSION["edit_destination_csrf"])
) {
    $_SESSION["edit_destination_csrf"] =
        bin2hex(random_bytes(32));
}

// Validate destination ID.
$id_input = $_GET["id"] ?? "";

$id = is_string($id_input)
    ? filter_var(
        $id_input,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    )
    : false;

if ($id === false) {
    http_response_code(400);
    exit("Invalid destination ID.");
}

// Verify CSRF before processing any update.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals(
            $_SESSION["edit_destination_csrf"],
            $token
        )
    ) {
        http_response_code(403);

        exit(
            "Invalid request. Refresh the Edit Destination page and try again."
        );
    }
}

// Fetch the existing destination.
try {

    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $stmt = $conn->prepare(
        "SELECT
            id,
            name,
            state,
            description,
            image,
            category,
            estimated_cost,
            daily_cost_per_person,
            best_season,
            is_active
         FROM destinations
         WHERE id = :id"
    );

    $stmt->execute([
        ":id" => $id
    ]);

    $destination = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log(
        "Load destination for editing: " .
        $e->getMessage()
    );

    http_response_code(500);

    exit("Unable to load destination.");
}

if (!$destination) {
    http_response_code(404);
    exit("Destination not found.");
}

$error = "";

// Load existing destination details.
$name = (string) ($destination["name"] ?? "");

$state = (string) ($destination["state"] ?? "");

$description = (string) (
    $destination["description"] ?? ""
);

$category = (string) (
    $destination["category"] ?? ""
);

$estimatedCost = (string) (
    $destination["estimated_cost"] ?? ""
);

$dailyCost = (string) (
    $destination["daily_cost_per_person"] ?? ""
);

$bestSeason = (string) (
    $destination["best_season"] ?? ""
);

$current_image = trim(
    (string) ($destination["image"] ?? "")
);

$has_current_image = localImageExists(
    $current_image
);

$is_active = (int) $destination["is_active"] === 1;

// Preserve existing legacy categories.
$originalCategory = $category;

$displayCategories = $allowedCategories;

if (
    $originalCategory !== "" &&
    !in_array(
        $originalCategory,
        $allowedCategories,
        true
    )
) {
    $displayCategories[] = $originalCategory;
}

// Process the Edit form.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = postText("name");

    $state = postText("state");

    $description = postText("description");

    // Preserve existing values when optional fields are absent.
    $category = array_key_exists("category", $_POST)
        ? postText("category")
        : $category;

    $estimatedCost = array_key_exists(
        "estimated_cost",
        $_POST
    )
        ? postText("estimated_cost")
        : $estimatedCost;

    $dailyCost = array_key_exists(
        "daily_cost_per_person",
        $_POST
    )
        ? postText("daily_cost_per_person")
        : $dailyCost;

    $bestSeason = array_key_exists(
        "best_season",
        $_POST
    )
        ? postText("best_season")
        : $bestSeason;

    $image_to_save = $current_image;

    $new_image_path = null;

    // Reject malformed recommendation fields.
    $invalidFields = false;

    $recommendationFields = [
        "category",
        "estimated_cost",
        "daily_cost_per_person",
        "best_season"
    ];

    foreach ($recommendationFields as $field) {

        if (
            array_key_exists($field, $_POST) &&
            !is_string($_POST[$field])
        ) {
            $invalidFields = true;
            break;
        }
    }

    // Validate basic information.
    if (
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

    } elseif ($invalidFields) {

        $error = "Invalid destination details.";

    } elseif (
        $category !== "" &&
        !in_array(
            $category,
            $displayCategories,
            true
        )
    ) {

        $error =
            "Please select a valid destination category.";

    } elseif (!validCost($estimatedCost)) {

        $error =
            "Please enter a valid estimated cost.";

    } elseif (!validCost($dailyCost, true)) {

        $error =
            "Daily cost per person must be greater than zero and contain no more than two decimal places.";

    } elseif (textLength($bestSeason) > 100) {

        $error =
            "Best season must not exceed 100 characters.";

    } else {

        // Validate optional image upload.
        $upload = $_FILES["image"] ?? null;

        if (
            $upload !== null &&
            !is_array($upload)
        ) {

            $error = "Invalid image upload.";

        } elseif (
            is_array($upload) &&
            (
                !isset($upload["error"]) ||
                !is_int($upload["error"])
            )
        ) {

            $error = "Invalid image upload.";

        } elseif (
            $upload === null ||
            $upload["error"] === UPLOAD_ERR_NO_FILE
        ) {

            if (!$has_current_image) {

                $error =
                    "Please upload an image for this destination.";
            }

        } elseif (
            $upload["error"] !== UPLOAD_ERR_OK
        ) {

            $error =
                "Image upload failed. Please select the image again.";

        } elseif (
            !isset(
                $upload["tmp_name"],
                $upload["size"]
            ) ||
            !is_string($upload["tmp_name"]) ||
            !is_int($upload["size"]) ||
            !is_uploaded_file($upload["tmp_name"])
        ) {

            $error = "Invalid image upload.";

        } elseif (
            $upload["size"] <= 0 ||
            $upload["size"] > 5 * 1024 * 1024
        ) {

            $error =
                "Image must be 5 MB or smaller.";

        } else {

            $temp = $upload["tmp_name"];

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

                $upload_dir =
                    __DIR__ . "/../images/";

                if (
                    !is_dir($upload_dir) ||
                    !is_writable($upload_dir)
                ) {

                    error_log(
                        "Destination image directory is unavailable."
                    );

                    $error =
                        "Image storage is unavailable.";

                } else {

                    $filename =
                        bin2hex(random_bytes(16))
                        . "." . $allowed[$info[2]];

                    $path = $upload_dir . $filename;

                    if (
                        !move_uploaded_file($temp, $path)
                    ) {

                        $error =
                            "Could not save the uploaded image.";

                    } else {

                        $image_to_save = $filename;

                        $new_image_path = $path;
                    }
                }
            }
        }

        // Update destination only after successful validation.
        if ($error === "") {

            try {

                // Deliberately do NOT update is_active here.
                // Existing latitude and longitude are also preserved.
                $update = $conn->prepare(
                    "UPDATE destinations
                     SET
                         name = :name,
                         state = :state,
                         description = :description,
                         image = :image,
                         category = :category,
                         estimated_cost = :estimated_cost,
                         daily_cost_per_person = :daily_cost_per_person,
                         best_season = :best_season
                     WHERE id = :id"
                );

                $update->execute([

                    ":name" => $name,

                    ":state" => $state,

                    ":description" => $description,

                    ":image" => $image_to_save,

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
                        : $bestSeason,

                    ":id" => $id

                ]);

                header(
                    "Location: destinations.php?updated=1",
                    true,
                    303
                );

                exit;

            } catch (PDOException $e) {

                error_log(
                    "Edit destination: " .
                    $e->getMessage()
                );

                // Remove only the newly uploaded image
                // if the database update failed.
                if (
                    $new_image_path !== null &&
                    is_file($new_image_path) &&
                    !unlink($new_image_path)
                ) {

                    error_log(
                        "Could not clean up failed destination upload."
                    );
                }

                $error =
                    "Unable to update destination. Please try again.";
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

    <title>Edit Destination - Bharat Explorer</title>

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
            padding: 25px;
        }

        .container {
            max-width: 600px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        h2 {
            color: #173b63;
            text-align: center;
        }

        .status {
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

        .preview {
            display: block;
            width: 100%;
            max-height: 230px;
            object-fit: cover;
            margin-top: 15px;
            border-radius: 8px;
        }

        .help {
            color: #555;
            font-size: 14px;
            line-height: 1.5;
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
            margin-top: 25px;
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

    <p>Edit Tourist Destination</p>

</header>

<main class="container">

    <h2>Edit Destination</h2>

    <p class="status">

        <strong>Current Status:</strong>

        <?= $is_active ? "Active" : "Archived" ?>

    </p>

    <?php if (!$is_active): ?>

        <p class="help">

            This destination is archived.
            Saving your edits will not restore it.
            Use Restore on the Manage Destinations page
            when the destination is ready.

        </p>

    <?php endif; ?>

    <?php if ($error !== ""): ?>

        <p class="error" role="alert">

            <?= escapeHtml($error) ?>

        </p>

    <?php endif; ?>

    <form
        action="edit_destination.php?id=<?= $id ?>"
        method="POST"
        enctype="multipart/form-data"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= escapeHtml(
                $_SESSION["edit_destination_csrf"]
            ) ?>"
        >

        <h3 class="section-heading">

            Basic Destination Information

        </h3>

        <label for="name">

            Destination Name

        </label>

        <input
            id="name"
            type="text"
            name="name"
            maxlength="150"
            value="<?= escapeHtml($name) ?>"
            required
        >

        <label for="state">

            State

        </label>

        <input
            id="state"
            type="text"
            name="state"
            maxlength="100"
            value="<?= escapeHtml($state) ?>"
            required
        >

        <label for="description">

            Description

        </label>

        <textarea
            id="description"
            name="description"
            maxlength="5000"
            required
        ><?= escapeHtml($description) ?></textarea>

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

            <?php foreach ($displayCategories as $item): ?>

                <option
                    value="<?= escapeHtml($item) ?>"
                    <?= $category === $item
                        ? "selected"
                        : "" ?>
                >

                    <?= escapeHtml($item) ?>

                    <?= !in_array(
                        $item,
                        $allowedCategories,
                        true
                    ) ? " (Legacy category)" : "" ?>

                </option>

            <?php endforeach; ?>

        </select>

        <label for="estimated_cost">

            Estimated Cost Per Person (₹)

        </label>

        <input
            id="estimated_cost"
            type="number"
            name="estimated_cost"
            min="0"
            max="99999999.99"
            step="0.01"
            placeholder="Example: 5000"
            value="<?= escapeHtml($estimatedCost) ?>"
        >

        <small class="help-text">

            Used by the existing Smart Recommendations module.
            This is not the daily travel cost.

        </small>

        <label for="daily_cost_per_person">

            Daily Cost Per Person (₹)

        </label>

        <input
            id="daily_cost_per_person"
            type="number"
            name="daily_cost_per_person"
            min="0.01"
            max="99999999.99"
            step="0.01"
            placeholder="Example: 1500"
            value="<?= escapeHtml($dailyCost) ?>"
        >

        <small class="help-text">

            Estimated daily expense for one traveller.
            Used by AI Travel Recommendations.

        </small>

        <label for="best_season">

            Best Season to Visit

        </label>

        <input
            id="best_season"
            type="text"
            name="best_season"
            maxlength="100"
            placeholder="Example: October to March"
            value="<?= escapeHtml($bestSeason) ?>"
        >

        <div class="information">

            <strong>Recommendation Information</strong>

            <p>

                Total estimated trip cost =
                Daily cost per person × Number of days
                × Number of travellers.

            </p>

            <p>

                Active destinations require a supported category
                and positive daily cost to qualify for AI Travel
                Recommendations.

            </p>

            <p>

                Leave a cost field empty if its value is unknown.
                Empty fields will be stored as NULL.

            </p>

            <p>

                Costs are approximate estimates.
                Daily costs should exclude travel to and
                from the destination.

            </p>

        </div>

        <h3 class="section-heading">

            Destination Image

        </h3>

        <?php if ($has_current_image): ?>

            <p>

                <strong>Current Image</strong>

            </p>

            <img
                class="preview"
                src="../images/<?= escapeHtml(
                    rawurlencode($current_image)
                ) ?>"
                alt="<?= escapeHtml($name) ?>"
            >

            <label for="image">

                Change Image (Optional)

            </label>

        <?php else: ?>

            <p class="help">

                No current image is available.

            </p>

            <label for="image">

                Destination Image (Required)

            </label>

        <?php endif; ?>

        <input
            id="image"
            type="file"
            name="image"
            accept=".jpg,.jpeg,.png,.webp"
            <?= $has_current_image ? "" : "required" ?>
        >

        <p class="help">

            JPG, PNG or WebP. Maximum size: 5 MB.
            If the form reports an error, select your
            new image again.

        </p>

        <button type="submit">

            Update Destination

        </button>

    </form>

    <a href="destinations.php" class="back">

        Back to Destinations

    </a>

</main>

</body>

</html>