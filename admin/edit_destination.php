<?php
require_once __DIR__ . '/../php/session_security.php';
startBharatSession();

// Only logged-in administrators can access this page.
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

// Database connection and reusable image helper.
require_once __DIR__ . '/../php/db_connection.php';
require_once __DIR__ . '/../php/image_helper.php';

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

    return is_string($value)
        ? trim($value)
        : "";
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

    return $positive
        ? $amount > 0
        : $amount >= 0;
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

// Generate a separate CSRF token.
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

// Verify CSRF before processing updates.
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

// Fetch existing destination.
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

// ==========================================
// LOAD EXISTING DESTINATION DETAILS
// ==========================================

$name = (string) (
    $destination["name"] ?? ""
);

$state = (string) (
    $destination["state"] ?? ""
);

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

// ==========================================
// RESOLVE CURRENT DESTINATION IMAGE
// ==========================================

// Preserve the original database image value,
// including NULL when no image is available.

$current_image = $destination["image"] ?? null;

$resolved_image = getDestinationImage(
    $current_image
);

$has_current_image = (
    $resolved_image !==
    'assets/destination-placeholder.svg'
);

// Admin pages require the ../ prefix.

$current_image_url = '../' . $resolved_image;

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

// ==========================================
// PROCESS EDIT DESTINATION FORM
// ==========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = postText("name");

    $state = postText("state");

    $description = postText("description");

    // Preserve optional fields when absent.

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

    $new_image_filename = null;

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

    // ======================================
    // VALIDATE DESTINATION INFORMATION
    // ======================================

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

        $error =
            "Invalid destination details.";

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

        // ==================================
        // OPTIONAL IMAGE UPLOAD
        // ==================================

        $upload = $_FILES["image"] ?? null;

        if (
            $upload !== null &&
            !is_array($upload)
        ) {

            $error =
                "Invalid image upload.";

        } elseif (
            is_array($upload) &&
            (
                !isset($upload["error"]) ||
                !is_int($upload["error"])
            )
        ) {

            $error =
                "Invalid image upload.";

        } elseif (
            $upload === null ||
            $upload["error"] === UPLOAD_ERR_NO_FILE
        ) {

            // No replacement image selected.
            // Preserve the existing database image.
            // Missing images continue using the placeholder.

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

            $error =
                "Invalid image upload.";

        } elseif (
            $upload["size"] <= 0 ||
            $upload["size"] > 5 * 1024 * 1024
        ) {

            $error =
                "Image must be 5 MB or smaller.";

        } else {

            // ==================================
            // VALIDATE IMAGE CONTENT
            // ==================================

            $temp = $upload["tmp_name"];

            $info = @getimagesize($temp);

            $allowed = [

                IMAGETYPE_JPEG => [
                    "extension" => "jpg",
                    "mime" => "image/jpeg"
                ],

                IMAGETYPE_PNG => [
                    "extension" => "png",
                    "mime" => "image/png"
                ],

                IMAGETYPE_WEBP => [
                    "extension" => "webp",
                    "mime" => "image/webp"
                ]

            ];

            if (
                $info === false ||
                !isset($allowed[$info[2]])
            ) {

                $error =
                    "Only JPG, PNG and WebP images are allowed.";

            } elseif (
                $info[0] <= 0 ||
                $info[1] <= 0 ||
                $info[0] > 8000 ||
                $info[1] > 8000 ||
                ($info[0] * $info[1]) > 25000000
            ) {

                $error =
                    "Image dimensions are too large. Please upload a smaller image.";

            } elseif (!class_exists("finfo")) {

                error_log(
                    "PHP Fileinfo extension is unavailable."
                );

                $error =
                    "Image validation is currently unavailable.";

            } else {

                $finfo = new finfo(FILEINFO_MIME_TYPE);

                $mime = $finfo->file($temp);

                $expectedMime =
                    $allowed[$info[2]]["mime"];

                if ($mime !== $expectedMime) {

                    $error =
                        "The uploaded file is not a supported image.";

                } else {

                    // ==========================
                    // SAVE VALIDATED IMAGE
                    // ==========================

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

                        // Generate a safe random filename.

                        $filename =
                            bin2hex(random_bytes(16))
                            . "."
                            . $allowed[$info[2]]["extension"];

                        $path =
                            $upload_dir . $filename;

                        if (file_exists($path)) {

                            $error =
                                "Unable to generate an image filename. Please try again.";

                        } elseif (
                            !move_uploaded_file(
                                $temp,
                                $path
                            )
                        ) {

                            $error =
                                "Could not save the uploaded image.";

                        } else {

                            $new_image_filename =
                                $filename;

                            $new_image_path =
                                $path;
                        }
                    }
                }
            }
        }

        // ==================================
        // UPDATE DESTINATION DATABASE RECORD
        // ==================================

        if ($error === "") {

            try {

                // Only change the image column when a
                // new image was successfully uploaded.
                //
                // Existing coordinates and destination
                // status remain unchanged.

                $update = $conn->prepare(
                    "UPDATE destinations
                     SET
                         name = :name,
                         state = :state,
                         description = :description,
                         image = COALESCE(:new_image, image),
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

                    ":new_image" => $new_image_filename,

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

                // Do not automatically delete old photos.
                // They may be referenced by other records.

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

// Prepare accessible image description.

$image_alt = $has_current_image

    ? $name

    : "Destination photo unavailable: " . $name;
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Edit Destination - Bharat Explorer
    </title>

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

        /* ==================================
           DESTINATION IMAGE PREVIEW
           ================================== */

        .preview {
            display: block;
            width: 100%;
            height: 230px;
            object-fit: cover;
            margin-top: 15px;
            border-radius: 8px;
            background: #e7eff7;
        }

        .preview.placeholder-image {
            object-fit: contain;
        }

        .image-panel {
            background: #f5f8fc;
            padding: 16px;
            border: 1px solid #dce5ef;
            border-radius: 8px;
            margin-top: 15px;
        }

        .image-panel h4 {
            color: #173b63;
            margin: 0 0 10px;
        }

        .image-notice {
            background: #fff4df;
            color: #854d0e;
            padding: 12px;
            border: 1px solid #f1d9ad;
            border-radius: 6px;
            margin-top: 12px;
            font-size: 13px;
            line-height: 1.5;
        }

        .new-image-panel {
            background: #edf7ef;
            border: 1px solid #c6e6cb;
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
        }

        .new-image-panel h4 {
            color: #176b35;
            margin: 0;
        }

        .new-image-panel .preview {
            object-fit: contain;
        }

        .image-message {
            font-size: 13px;
            line-height: 1.5;
            margin-top: 10px;
            color: #176b35;
            overflow-wrap: anywhere;
        }

        .image-message.error {
            color: #b42318;
            text-align: left;
        }

        [hidden] {
            display: none !important;
        }

        /* ==================================
           FORM INFORMATION
           ================================== */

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

        .clear-image {
            background: #64748b;
            margin-top: 12px;
            font-size: 14px;
        }

        .clear-image:hover {
            background: #475569;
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

        /* ==================================
           RESPONSIVE DESIGN
           ================================== */

        @media (max-width: 650px) {

            .container {
                margin: 20px 12px;
                padding: 22px;
            }

            .preview {
                height: 190px;
            }

            header h1 {
                font-size: 25px;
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
        id="editDestinationForm"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= escapeHtml(
                $_SESSION["edit_destination_csrf"]
            ) ?>"
        >

        <!-- Basic destination information -->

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

        <!-- Travel recommendation details -->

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

        <!-- Destination image management -->

        <h3 class="section-heading">

            Destination Image

        </h3>

        <div class="image-panel">

            <h4 id="currentImageHeading">

                <?= $has_current_image
                    ? "Current Destination Photo"
                    : "Default Destination Placeholder" ?>

            </h4>

            <img
                id="currentImage"

                class="preview<?= $has_current_image
                    ? ""
                    : " placeholder-image" ?>"

                src="<?= escapeHtml(
                    $current_image_url
                ) ?>"

                alt="<?= escapeHtml(
                    $image_alt
                ) ?>"

                data-destination-name="<?= escapeHtml(
                    $name
                ) ?>"
            >

            <div
                class="image-notice"
                id="imageNotice"
                <?= $has_current_image ? "hidden" : "" ?>
            >

                No destination photo is currently available.
                You can upload a photo or continue using
                the default placeholder.

            </div>

        </div>

        <label for="image">

            <?= $has_current_image
                ? "Change Image (Optional)"
                : "Upload Destination Photo (Optional)" ?>

        </label>

        <input
            id="image"
            type="file"
            name="image"
            accept=".jpg,.jpeg,.png,.webp"
        >

        <p class="help">

            Supported formats: JPG, PNG and WebP.

            Maximum file size: 5 MB.

            Maximum dimensions: 8000 × 8000 pixels,
            with a maximum total of 25 million pixels.

        </p>

        <p class="help">

            Leave this field empty to keep the existing
            photo or placeholder.

            If the form reports an error, select your
            new image again.

        </p>

        <!-- Preview newly selected image -->

        <div
            class="new-image-panel"
            id="newImagePanel"
            hidden
        >

            <h4>New Image Preview</h4>

            <img
                id="newImagePreview"
                class="preview"
                alt="Selected destination image preview"
            >

            <button
                type="button"
                class="clear-image"
                id="clearImageButton"
            >

                Remove Selected Image

            </button>

        </div>

        <div
            class="image-message"
            id="imageMessage"
            role="status"
            aria-live="polite"
        ></div>

        <button type="submit">

            Update Destination

        </button>

    </form>

    <a href="destinations.php" class="back">

        Back to Destinations

    </a>

</main>

<script>

"use strict";

// ==========================================
// CURRENT IMAGE FALLBACK
// ==========================================

const placeholderImage =
    "../assets/destination-placeholder.svg";

const currentImage =
    document.getElementById("currentImage");

const currentImageHeading =
    document.getElementById("currentImageHeading");

const imageNotice =
    document.getElementById("imageNotice");

function applyCurrentImageFallback() {

    // Prevent an infinite fallback loop.

    if (
        currentImage.getAttribute("src") ===
        placeholderImage
    ) {
        return;
    }

    currentImage.classList.add(
        "placeholder-image"
    );

    currentImage.alt =
        "Destination photo unavailable: " +
        (
            currentImage.dataset.destinationName ||
            "Destination"
        );

    currentImageHeading.textContent =
        "Default Destination Placeholder";

    imageNotice.hidden = false;

    currentImage.src = placeholderImage;
}

currentImage.addEventListener(
    "error",
    applyCurrentImageFallback
);

// Handle an image that failed before
// the JavaScript listener was attached.

if (
    currentImage.complete &&
    currentImage.naturalWidth === 0
) {

    applyCurrentImageFallback();
}

// ==========================================
// NEW IMAGE PREVIEW
// ==========================================

const imageInput =
    document.getElementById("image");

const newImagePanel =
    document.getElementById("newImagePanel");

const newImagePreview =
    document.getElementById("newImagePreview");

const clearImageButton =
    document.getElementById("clearImageButton");

const imageMessage =
    document.getElementById("imageMessage");

const maxFileSize =
    5 * 1024 * 1024;

const allowedTypes = [
    "image/jpeg",
    "image/png",
    "image/webp"
];

let previewUrl = null;

let previewVersion = 0;

// Display image status messages.

function setImageMessage(
    message,
    isError = false
) {

    imageMessage.textContent = message;

    imageMessage.className = isError

        ? "image-message error"

        : "image-message";
}

// Release temporary browser image URL.

function releasePreviewUrl() {

    if (previewUrl !== null) {

        URL.revokeObjectURL(previewUrl);

        previewUrl = null;
    }
}

// Clear the new image preview.

function clearPreview() {

    previewVersion++;

    newImagePreview.onload = null;

    newImagePreview.onerror = null;

    newImagePreview.removeAttribute("src");

    newImagePanel.hidden = true;

    releasePreviewUrl();
}

// Reject an invalid selected file.

function rejectSelectedImage(message) {

    clearPreview();

    imageInput.value = "";

    setImageMessage(
        message,
        true
    );
}

// ==========================================
// VALIDATE AND PREVIEW SELECTED IMAGE
// ==========================================

imageInput.addEventListener(
    "change",
    () => {

        clearPreview();

        setImageMessage("");

        const file = imageInput.files[0];

        if (!file) {
            return;
        }

        // Browser-level file type validation.

        if (
            file.type !== "" &&
            !allowedTypes.includes(file.type)
        ) {

            rejectSelectedImage(
                "Only JPG, PNG and WebP images are allowed."
            );

            return;
        }

        // Browser-level file size validation.

        if (
            file.size <= 0 ||
            file.size > maxFileSize
        ) {

            rejectSelectedImage(
                "Image must be 5 MB or smaller."
            );

            return;
        }

        const activeVersion =
            previewVersion;

        previewUrl =
            URL.createObjectURL(file);

        // Validate that the browser can load the image.

        newImagePreview.onload = () => {

            if (activeVersion !== previewVersion) {
                return;
            }

            const width =
                newImagePreview.naturalWidth;

            const height =
                newImagePreview.naturalHeight;

            if (
                width <= 0 ||
                height <= 0 ||
                width > 8000 ||
                height > 8000 ||
                width * height > 25000000
            ) {

                rejectSelectedImage(
                    "Image dimensions are too large. Please select a smaller image."
                );

                return;
            }

            newImagePanel.hidden = false;

            const sizeKB =
                (file.size / 1024).toFixed(1);

            setImageMessage(

                "Selected image: " +

                file.name +

                " (" +

                sizeKB +

                " KB). Click Update Destination to save."

            );
        };

        newImagePreview.onerror = () => {

            if (activeVersion !== previewVersion) {
                return;
            }

            rejectSelectedImage(
                "The selected image could not be loaded. Please select a valid image."
            );
        };

        newImagePreview.src = previewUrl;

    }
);

// ==========================================
// REMOVE SELECTED REPLACEMENT IMAGE
// ==========================================

clearImageButton.addEventListener(
    "click",
    () => {

        imageInput.value = "";

        clearPreview();

        setImageMessage(
            "Selected image removed. The existing photo or placeholder will be preserved."
        );
    }
);

</script>

</body>

</html>