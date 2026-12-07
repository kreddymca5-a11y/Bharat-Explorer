<?php
require_once __DIR__ . '/../php/session_security.php';
startBharatSession();

// Only authenticated administrators can access this page.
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

    return is_string($value)
        ? trim($value)
        : "";
}

function textLength(string $value): int
{
    return function_exists('mb_strlen')
        ? mb_strlen($value, 'UTF-8')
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

// ==========================================
// SUPPORTED DESTINATION CATEGORIES
// ==========================================

$allowedCategories = [
    "Beach",
    "Historical",
    "Nature",
    "Religious",
    "Hill Station",
    "Adventure",
    "Wildlife"
];

// ==========================================
// CSRF PROTECTION
// ==========================================

if (
    empty($_SESSION["add_destination_csrf"]) ||
    !is_string($_SESSION["add_destination_csrf"])
) {
    $_SESSION["add_destination_csrf"] =
        bin2hex(random_bytes(32));
}

// Success message.
$message = $_SESSION["add_destination_message"] ?? "";

unset($_SESSION["add_destination_message"]);

$error = "";

// Default form values.
$name = "";
$state = "";
$description = "";
$category = "";
$estimatedCost = "";
$dailyCost = "";
$bestSeason = "";

// ==========================================
// PROCESS ADD DESTINATION FORM
// ==========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    $name = postText("name");

    $state = postText("state");

    $description = postText("description");

    $category = postText("category");

    $estimatedCost = postText("estimated_cost");

    $dailyCost = postText("daily_cost_per_person");

    $bestSeason = postText("best_season");

    $filename = null;

    $imagePath = null;

    // ======================================
    // VALIDATE CSRF TOKEN
    // ======================================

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

        $error =
            "Invalid destination details.";

    } elseif (
        $category !== "" &&
        !in_array(
            $category,
            $allowedCategories,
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
        // IMAGE UPLOAD VALIDATION
        // ==================================

        $image = $_FILES["image"] ?? null;

        if (
            !is_array($image) ||
            !isset($image["error"]) ||
            !is_int($image["error"])
        ) {

            $error =
                "Please select a valid destination image.";

        } elseif (
            $image["error"] === UPLOAD_ERR_NO_FILE
        ) {

            $error =
                "Please select a destination image.";

        } elseif (
            $image["error"] === UPLOAD_ERR_INI_SIZE ||
            $image["error"] === UPLOAD_ERR_FORM_SIZE
        ) {

            $error =
                "The selected image exceeds the upload size limit.";

        } elseif (
            $image["error"] !== UPLOAD_ERR_OK
        ) {

            $error =
                "Image upload failed. Please select the image again.";

        } elseif (
            !isset(
                $image["tmp_name"],
                $image["size"]
            ) ||
            !is_string($image["tmp_name"]) ||
            !is_int($image["size"]) ||
            !is_uploaded_file($image["tmp_name"])
        ) {

            $error =
                "Invalid image upload.";

        } elseif (
            $image["size"] <= 0 ||
            $image["size"] > 5 * 1024 * 1024
        ) {

            $error =
                "Image must be 5 MB or smaller.";

        } else {

            // ==================================
            // VALIDATE ACTUAL FILE SIZE
            // ==================================

            $temp = $image["tmp_name"];

            $actualSize = filesize($temp);

            if (
                $actualSize === false ||
                $actualSize <= 0 ||
                $actualSize > 5 * 1024 * 1024
            ) {

                $error =
                    "Image must be 5 MB or smaller.";

            } else {

                // ==================================
                // INSPECT IMAGE FORMAT
                // ==================================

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

                    // ==================================
                    // SERVER-SIDE MIME VALIDATION
                    // ==================================

                    $finfo = new finfo(
                        FILEINFO_MIME_TYPE
                    );

                    $mime = $finfo->file($temp);

                    $expectedMime =
                        $allowed[$info[2]]["mime"];

                    if ($mime !== $expectedMime) {

                        $error =
                            "The uploaded file is not a supported image.";

                    } else {

                        // ==================================
                        // VERIFY IMAGE STORAGE DIRECTORY
                        // ==================================

                        $uploadDir =
                            __DIR__ . "/../images/";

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

                            // Generate a random filename.
                            // Never use the original user filename.

                            $filename =
                                bin2hex(random_bytes(16))
                                . "."
                                . $allowed[$info[2]]["extension"];

                            $targetPath =
                                $uploadDir . $filename;

                            if (file_exists($targetPath)) {

                                $error =
                                    "Unable to generate an image filename. Please try again.";

                            } elseif (
                                !move_uploaded_file(
                                    $temp,
                                    $targetPath
                                )
                            ) {

                                $error =
                                    "Could not save the uploaded image.";

                            } else {

                                $imagePath = $targetPath;
                            }
                        }
                    }
                }
            }
        }

        // ==================================
        // SAVE DESTINATION TO DATABASE
        // ==================================

        if (
            $error === "" &&
            $filename !== null &&
            $imagePath !== null
        ) {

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

                // Prevent duplicate submission on refresh.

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

                // Remove only the newly uploaded file
                // when the database operation fails.

                if (
                    is_file($imagePath) &&
                    !unlink($imagePath)
                ) {

                    error_log(
                        "Could not remove failed destination upload."
                    );
                }

                $error =
                    "Unable to save destination. Please try again.";
            }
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

    <title>
        Add Destination - Bharat Explorer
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

        /* ==================================
           IMAGE UPLOAD PREVIEW
           ================================== */

        .image-panel {
            background: #f5f8fc;
            border: 1px solid #dce5ef;
            border-radius: 8px;
            padding: 16px;
            margin-top: 15px;
        }

        .image-panel h4 {
            color: #173b63;
            margin: 0 0 12px;
        }

        .preview {
            display: block;
            width: 100%;
            height: 230px;
            object-fit: contain;
            background: #e7eff7;
            border-radius: 8px;
        }

        .new-image-panel {
            background: #edf7ef;
            border: 1px solid #c6e6cb;
        }

        .new-image-panel h4 {
            color: #176b35;
        }

        .image-message {
            color: #176b35;
            font-size: 13px;
            line-height: 1.5;
            margin-top: 12px;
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
           BUTTONS
           ================================== */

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

        button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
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

        .success {
            color: #176b36;
            text-align: center;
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

    <form
        method="POST"
        enctype="multipart/form-data"
        id="addDestinationForm"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= escapeHtml(
                $_SESSION["add_destination_csrf"]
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
            required
            maxlength="150"
            value="<?= escapeHtml($name) ?>"
        >

        <label for="state">

            State

        </label>

        <input
            id="state"
            type="text"
            name="state"
            required
            maxlength="100"
            value="<?= escapeHtml($state) ?>"
        >

        <label for="description">

            Description

        </label>

        <textarea
            id="description"
            name="description"
            required
            maxlength="5000"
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

            <?php foreach ($allowedCategories as $item): ?>

                <option
                    value="<?= escapeHtml($item) ?>"
                    <?= $category === $item
                        ? "selected"
                        : "" ?>
                >

                    <?= escapeHtml($item) ?>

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

        <!-- Destination image upload -->

        <h3 class="section-heading">

            Destination Image

        </h3>

        <div
            class="image-panel"
            id="placeholderPanel"
        >

            <h4>No Image Selected</h4>

            <img
                src="../assets/destination-placeholder.svg"
                class="preview"
                alt="Default destination image placeholder"
            >

            <small class="help-text">

                Select a destination photo to display
                its preview before saving.

            </small>

        </div>

        <label for="image">

            Destination Image (Required)

        </label>

        <input
            id="image"
            type="file"
            name="image"
            accept=".jpg,.jpeg,.png,.webp"
            required
        >

        <small class="help-text">

            Supported formats: JPG, PNG and WebP.

        </small>

        <small class="help-text">

            Maximum file size: 5 MB.

        </small>

        <small class="help-text">

            Maximum dimensions: 8000 × 8000 pixels,
            with a maximum total of 25 million pixels.

        </small>

        <small class="help-text">

            If the form reports an error,
            select your image again.

        </small>

        <!-- Selected image preview -->

        <div
            class="image-panel new-image-panel"
            id="newImagePanel"
            hidden
        >

            <h4>Selected Image Preview</h4>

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

        <button
            type="submit"
            id="submitButton"
        >

            Add Destination

        </button>

    </form>

    <a href="destinations.php" class="back">

        View All Destinations

    </a>

</main>

<script>

"use strict";

// ==========================================
// IMAGE PREVIEW ELEMENTS
// ==========================================

const form =
    document.getElementById("addDestinationForm");

const imageInput =
    document.getElementById("image");

const placeholderPanel =
    document.getElementById("placeholderPanel");

const newImagePanel =
    document.getElementById("newImagePanel");

const newImagePreview =
    document.getElementById("newImagePreview");

const clearImageButton =
    document.getElementById("clearImageButton");

const imageMessage =
    document.getElementById("imageMessage");

const submitButton =
    document.getElementById("submitButton");

const maxFileSize =
    5 * 1024 * 1024;

const allowedTypes = [
    "image/jpeg",
    "image/png",
    "image/webp"
];

let previewUrl = null;

let previewVersion = 0;

let imageValidated = false;

let validationPending = false;

// ==========================================
// DISPLAY IMAGE STATUS MESSAGE
// ==========================================

function setImageMessage(
    message,
    isError = false
) {

    imageMessage.textContent = message;

    imageMessage.className = isError

        ? "image-message error"

        : "image-message";
}

// ==========================================
// RELEASE TEMPORARY IMAGE URL
// ==========================================

function releasePreviewUrl() {

    if (previewUrl !== null) {

        URL.revokeObjectURL(previewUrl);

        previewUrl = null;
    }
}

// ==========================================
// CLEAR IMAGE PREVIEW
// ==========================================

function clearPreview() {

    previewVersion++;

    imageValidated = false;

    validationPending = false;

    submitButton.disabled = false;

    newImagePreview.onload = null;

    newImagePreview.onerror = null;

    newImagePreview.removeAttribute("src");

    newImagePanel.hidden = true;

    placeholderPanel.hidden = false;

    releasePreviewUrl();
}

// ==========================================
// REJECT INVALID IMAGE
// ==========================================

function rejectSelectedImage(message) {

    clearPreview();

    imageInput.value = "";

    setImageMessage(
        message,
        true
    );
}

// ==========================================
// VALIDATE SELECTED IMAGE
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

        // Check browser-reported MIME type.

        if (
            file.type !== "" &&
            !allowedTypes.includes(file.type)
        ) {

            rejectSelectedImage(
                "Only JPG, PNG and WebP images are allowed."
            );

            return;
        }

        // Check selected file size.

        if (
            file.size <= 0 ||
            file.size > maxFileSize
        ) {

            rejectSelectedImage(
                "Image must be 5 MB or smaller."
            );

            return;
        }

        validationPending = true;

        submitButton.disabled = true;

        setImageMessage(
            "Validating selected image..."
        );

        const activeVersion =
            previewVersion;

        previewUrl =
            URL.createObjectURL(file);

        // Check whether the browser can load the image.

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

            imageValidated = true;

            validationPending = false;

            submitButton.disabled = false;

            placeholderPanel.hidden = true;

            newImagePanel.hidden = false;

            const sizeKB =
                (file.size / 1024).toFixed(1);

            setImageMessage(

                "Selected image: " +

                file.name +

                " (" +

                sizeKB +

                " KB, " +

                width +

                " × " +

                height +

                " pixels). Ready to upload."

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
// REMOVE SELECTED IMAGE
// ==========================================

clearImageButton.addEventListener(
    "click",
    () => {

        imageInput.value = "";

        clearPreview();

        setImageMessage(
            "Selected image removed. Please select another destination photo."
        );
    }
);

// ==========================================
// FORM SUBMISSION VALIDATION
// ==========================================

form.addEventListener(
    "submit",
    (event) => {

        if (validationPending) {

            event.preventDefault();

            setImageMessage(
                "Please wait until image validation is complete.",
                true
            );

            return;
        }

        if (
            !imageInput.files.length ||
            !imageValidated
        ) {

            event.preventDefault();

            setImageMessage(
                "Please select a valid destination image.",
                true
            );

            imageInput.focus();

            return;
        }

        submitButton.disabled = true;

        submitButton.textContent =
            "Adding Destination...";
    }
);

// Reset button when returning through browser history.

window.addEventListener(
    "pageshow",
    () => {

        submitButton.disabled =
            validationPending;

        submitButton.textContent =
            "Add Destination";
    }
);

</script>
</body>

</html>