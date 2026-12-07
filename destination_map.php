<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

// Check user login.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Database connection and reusable image helper.
require_once __DIR__ . '/php/db_connection.php';
require_once __DIR__ . '/php/image_helper.php';

try {

    // Load active destinations with valid coordinates.
    $sql = "SELECT
                id,
                name,
                state,
                description,
                image,
                latitude,
                longitude
            FROM destinations
            WHERE is_active = 1
              AND latitude IS NOT NULL
              AND longitude IS NOT NULL
              AND latitude BETWEEN -90 AND 90
              AND longitude BETWEEN -180 AND 180
            ORDER BY name ASC";

    $stmt = $conn->prepare($sql);
    $stmt->execute();

    $destinations = $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );

    // Resolve destination images safely.
    foreach ($destinations as &$destination) {

        $destination["image_url"] = getDestinationImage(
            $destination["image"] ?? null
        );

        $destination["is_placeholder"] = (
            $destination["image_url"] ===
            'assets/destination-placeholder.svg'
        );

        unset($destination["image"]);
    }

    unset($destination);

} catch (PDOException $e) {

    error_log(
        "Unable to load map destinations: " .
        $e->getMessage()
    );

    http_response_code(500);

    exit(
        "Unable to load destinations. Please try again later."
    );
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
        Interactive Map - Bharat Explorer
    </title>

    <!-- Leaflet CSS -->

    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    >

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            margin: 0;
            color: #333;
        }

        header {
            background: #173b63;
            color: white;
            padding: 35px 20px;
            text-align: center;
        }

        header h1 {
            margin: 0 0 15px;
        }

        .container {
            max-width: 1400px;
            margin: 35px auto;
            padding: 20px;
        }

        .navigation {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 25px;
        }

        .button {
            display: inline-block;
            background: #1769aa;
            color: white;
            padding: 12px 20px;
            text-decoration: none;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            font-weight: bold;
        }

        .button:hover {
            background: #12558b;
        }

        .panel {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        h2 {
            color: #173b63;
        }

        .filters {
            display: grid;
            grid-template-columns: 2fr 1fr auto;
            gap: 15px;
            align-items: end;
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
            border: 1px solid #ccd5df;
            border-radius: 6px;
            font-size: 16px;
            background: white;
        }

        /* ======================================
           STATISTICS
           ====================================== */

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .stat-card h3 {
            color: #173b63;
            font-size: 17px;
        }

        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #1769aa;
        }

        /* ======================================
           MAP LAYOUT
           ====================================== */

        #map {
            width: 100%;
            height: 600px;
            border-radius: 12px;
            z-index: 1;
        }

        .map-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 320px;
            gap: 20px;
        }

        .destination-list {
            max-height: 600px;
            overflow-y: auto;
        }

        .destination-item {
            display: block;
            width: 100%;
            text-align: left;
            background: #f5f8fc;
            border: 1px solid #dce4ed;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: 0.2s;
        }

        .destination-item:hover {
            background: #e3efff;
            border-color: #1769aa;
        }

        .destination-item h3 {
            color: #173b63;
            margin: 0 0 8px;
        }

        .destination-item p {
            margin: 0;
            color: #555;
        }

        /* ======================================
           DESTINATION POPUP IMAGES
           ====================================== */

        .popup-image {
            display: block;
            width: 100%;
            height: 140px;
            object-fit: cover;
            border-radius: 8px;
            background: #e7eff7;
        }

        .popup-image.placeholder-image {
            object-fit: contain;
        }

        .popup-content {
            width: 250px;
            max-width: 100%;
            overflow-wrap: anywhere;
        }

        .popup-content h3 {
            color: #173b63;
            margin-bottom: 8px;
        }

        .popup-content p {
            line-height: 1.5;
        }

        .popup-button {
            display: block;
            background: #1769aa;
            color: white !important;
            text-decoration: none;
            text-align: center;
            padding: 10px;
            border-radius: 5px;
            margin-top: 8px;
            font-weight: bold;
        }

        .review-button {
            background: #e69a00;
        }

        /* ======================================
           SMART DIRECTIONS SYSTEM
           ====================================== */

        .direction-button {
            background: #198754;
            width: 100%;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }

        .direction-button:hover {
            background: #146c43;
        }

        .direction-button:disabled {
            opacity: 0.65;
            cursor: wait;
        }

        .directions-panel {
            margin-top: 15px;
            padding: 12px;
            background: #f2f5f9;
            border: 1px solid #dce4ed;
            border-radius: 8px;
        }

        .directions-panel h4 {
            color: #173b63;
            margin: 0 0 12px;
            font-size: 15px;
        }

        .direction-option {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin-bottom: 12px;
            font-size: 13px;
            font-weight: normal;
            cursor: pointer;
        }

        .direction-option input[type="radio"] {
            width: auto;
            margin: 3px 0 0;
            flex-shrink: 0;
            accent-color: #1769aa;
        }

        .manual-origin {
            margin-top: 10px;
            margin-bottom: 10px;
        }

        .manual-origin[hidden] {
            display: none;
        }

        .manual-origin input {
            width: 100%;
            padding: 10px;
            margin-top: 8px;
            font-size: 13px;
            border: 1px solid #ccd5df;
            border-radius: 5px;
        }

        .location-status {
            font-size: 12px;
            line-height: 1.5;
            margin-top: 10px;
            overflow-wrap: anywhere;
            color: #1769aa;
        }

        .location-status.error {
            color: #b91c1c;
        }

        .location-status.success {
            color: #047857;
        }

        .location-note {
            font-size: 11px;
            color: #666;
            line-height: 1.5;
            margin-top: 10px;
        }

        /* ======================================
           EMPTY MESSAGE
           ====================================== */

        .empty-message {
            padding: 20px;
            text-align: center;
            color: #777;
        }

        footer {
            background: #173b63;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 30px;
        }

        /* ======================================
           RESPONSIVE DESIGN
           ====================================== */

        @media (max-width: 900px) {

            .map-layout {
                grid-template-columns: minmax(0, 1fr);
            }

            .filters {
                grid-template-columns: 1fr;
            }

            .destination-list {
                max-height: 350px;
            }

            #map {
                height: 450px;
            }
        }

        @media (max-width: 600px) {

            .stats {
                grid-template-columns: 1fr;
            }

            header h1 {
                font-size: 26px;
            }

            .container {
                padding: 12px;
            }

            .panel {
                padding: 15px;
            }

            #map {
                height: 400px;
            }

            .popup-content {
                width: 220px;
            }
        }

    </style>

</head>

<body>

<header>

    <h1>🗺️ Interactive Destination Map</h1>

    <p>
        Explore incredible tourist destinations across India
    </p>

</header>

<main class="container">

    <!-- Navigation -->

    <nav
        class="navigation"
        aria-label="Map navigation"
    >

        <a href="dashboard.php" class="button">

            Back to Dashboard

        </a>

        <a href="destinations.php" class="button">

            Explore Destinations

        </a>

        <a href="trip_planner.php" class="button">

            Plan Your Trip

        </a>

    </nav>

    <!-- Statistics -->

    <div class="stats">

        <div class="stat-card">

            <h3>📍 Total Mapped Destinations</h3>

            <div
                class="stat-number"
                id="totalCount"
            >0</div>

        </div>

        <div class="stat-card">

            <h3>🏞️ States &amp; Territories</h3>

            <div
                class="stat-number"
                id="stateCount"
            >0</div>

        </div>

        <div class="stat-card">

            <h3>🌍 Visible Destinations</h3>

            <div
                class="stat-number"
                id="visibleCount"
            >0</div>

        </div>

    </div>

    <!-- Search and state filter -->

    <section class="panel">

        <h2>🔍 Find Your Destination</h2>

        <div class="filters">

            <div>

                <label for="searchInput">

                    Search Destination

                </label>

                <input
                    type="search"
                    id="searchInput"
                    placeholder="Search Taj Mahal, Goa, Hampi..."
                >

            </div>

            <div>

                <label for="stateFilter">

                    Select State

                </label>

                <select id="stateFilter">

                    <option value="">

                        All States

                    </option>

                </select>

            </div>

            <button
                type="button"
                class="button"
                id="resetButton"
            >

                Reset Filters

            </button>

        </div>

    </section>

    <!-- Interactive map and destination list -->

    <section class="panel">

        <h2>📍 Explore India on Map</h2>

        <p>
            Click any destination marker to view tourist
            information, reviews and directions.
        </p>

        <div class="map-layout">

            <div
                id="map"
                aria-label="Destination map"
            ></div>

            <div>

                <h2>Destinations</h2>

                <div
                    class="destination-list"
                    id="destinationList"
                ></div>

            </div>

        </div>

    </section>

</main>

<footer>

    <p>

        &copy; <?= date("Y") ?>

        Bharat Explorer | Explore Incredible India

    </p>

</footer>

<!-- Leaflet JavaScript -->

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

"use strict";

// ==========================================
// LOAD DESTINATION DATA FROM PHP
// ==========================================

const destinations = <?php

    echo json_encode(
        $destinations,
        JSON_HEX_TAG |
        JSON_HEX_AMP |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_INVALID_UTF8_SUBSTITUTE |
        JSON_THROW_ON_ERROR
    );

?>;

const placeholderImage =
    "assets/destination-placeholder.svg";

// ==========================================
// INITIALIZE MAP
// ==========================================

const map = L.map("map").setView(
    [22.5937, 78.9629],
    5
);

// OpenStreetMap tiles.

L.tileLayer(
    "https://tile.openstreetmap.org/{z}/{x}/{y}.png",
    {
        maxZoom: 19,

        attribution:
            '&copy; <a href="https://www.openstreetmap.org/copyright">' +
            "OpenStreetMap</a> contributors"
    }
).addTo(map);

// Destination marker group.

const markerGroup = L.layerGroup().addTo(map);

// ==========================================
// GET PAGE ELEMENTS
// ==========================================

const searchInput =
    document.getElementById("searchInput");

const stateFilter =
    document.getElementById("stateFilter");

const resetButton =
    document.getElementById("resetButton");

const destinationList =
    document.getElementById("destinationList");

const totalCount =
    document.getElementById("totalCount");

const stateCount =
    document.getElementById("stateCount");

const visibleCount =
    document.getElementById("visibleCount");

// ==========================================
// SAFE TEXT AND STATE FORMATTING
// ==========================================

function escapeHtml(value) {

    const element = document.createElement("div");

    element.textContent = String(value ?? "");

    return element.innerHTML
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
}

function normalizeState(state) {

    return String(state ?? "")
        .trim()
        .toLowerCase();
}

function formatState(state) {

    return normalizeState(state)
        .replace(
            /\b\w/g,
            char => char.toUpperCase()
        );
}

// ==========================================
// BUILD STATE FILTER
// ==========================================

const states = [

    ...new Set(

        destinations
            .map(
                destination =>
                    normalizeState(destination.state)
            )
            .filter(Boolean)

    )

].sort();

states.forEach(state => {

    const option =
        document.createElement("option");

    option.value = state;

    option.textContent = formatState(state);

    stateFilter.appendChild(option);

});

// Initial statistics.

totalCount.textContent = destinations.length;

stateCount.textContent = states.length;

// ==========================================
// SMART DIRECTIONS SYSTEM
// ==========================================

let directionPanelCounter = 0;

// Build Google Maps directions URL.

function buildDirectionsUrl(
    latitude,
    longitude,
    origin = ""
) {

    const url = new URL(
        "https://www.google.com/maps/dir/"
    );

    url.searchParams.set(
        "api",
        "1"
    );

    url.searchParams.set(
        "destination",
        latitude + "," + longitude
    );

    if (origin.trim() !== "") {

        url.searchParams.set(
            "origin",
            origin.trim()
        );
    }

    return url.toString();
}

// Open Google Maps in a new tab.

function openDirections(url) {

    window.open(
        url,
        "_blank",
        "noopener,noreferrer"
    );
}

// ==========================================
// CREATE STARTING LOCATION PANEL
// ==========================================

function createDirectionsPanel(destination) {

    const latitude = Number(
        destination.latitude
    );

    const longitude = Number(
        destination.longitude
    );

    const groupName =
        "directionMode_" + (++directionPanelCounter);

    const panel =
        document.createElement("div");

    panel.className = "directions-panel";

    panel.innerHTML = `

        <h4>📍 Choose Starting Location</h4>

        <label class="direction-option">

            <input
                type="radio"
                name="${groupName}"
                value="current"
                checked
            >

            <span>
                Use My Current Location
            </span>

        </label>

        <label class="direction-option">

            <input
                type="radio"
                name="${groupName}"
                value="manual"
            >

            <span>
                Enter Starting Location
            </span>

        </label>

        <label class="direction-option">

            <input
                type="radio"
                name="${groupName}"
                value="google"
            >

            <span>
                Choose Starting Location in Google Maps
            </span>

        </label>

        <div class="manual-origin" hidden>

            <label>

                Starting Location

                <input
                    type="text"
                    class="origin-input"
                    placeholder="Enter city, village or address"
                    maxlength="200"
                    autocomplete="off"
                >

            </label>

        </div>

        <button
            type="button"
            class="popup-button direction-button"
        >

            🧭 Get Directions

        </button>

        <div
            class="location-status"
            role="status"
            aria-live="polite"
        ></div>

        <div class="location-note">

            Your location is not saved in our database.
            It is shared with Google Maps when you
            open directions using your current location.

        </div>

    `;

    const manualContainer =
        panel.querySelector(".manual-origin");

    const originInput =
        panel.querySelector(".origin-input");

    const directionButton =
        panel.querySelector(".direction-button");

    const status =
        panel.querySelector(".location-status");

    const radioButtons =
        panel.querySelectorAll(
            'input[type="radio"]'
        );

    let currentPosition = null;

    let requestVersion = 0;

    // ======================================
    // GET SELECTED LOCATION OPTION
    // ======================================

    function getSelectedMode() {

        return panel.querySelector(
            'input[type="radio"]:checked'
        ).value;
    }

    // ======================================
    // DISPLAY STATUS MESSAGE
    // ======================================

    function setStatus(message, type = "") {

        status.textContent = message;

        status.className =
            "location-status";

        if (type !== "") {

            status.classList.add(type);
        }
    }

    // Reset directions button.

    function resetDirectionButton() {

        directionButton.disabled = false;

        directionButton.textContent =
            "🧭 Get Directions";
    }

    // ======================================
    // HANDLE LOCATION OPTION CHANGES
    // ======================================

    radioButtons.forEach(radio => {

        radio.addEventListener("change", () => {

            // Ignore any previous pending request.

            requestVersion++;

            currentPosition = null;

            resetDirectionButton();

            const mode = getSelectedMode();

            manualContainer.hidden =
                mode !== "manual";

            setStatus("");

            if (mode === "manual") {

                originInput.focus();
            }

        });

    });

    // ======================================
    // HANDLE GET DIRECTIONS BUTTON
    // ======================================

    directionButton.addEventListener(
        "click",
        () => {

            const mode = getSelectedMode();

            // ==================================
            // OPTION 1: MANUAL STARTING LOCATION
            // ==================================

            if (mode === "manual") {

                const origin =
                    originInput.value.trim();

                if (origin === "") {

                    setStatus(
                        "Please enter your starting location.",
                        "error"
                    );

                    originInput.focus();

                    return;
                }

                const url = buildDirectionsUrl(
                    latitude,
                    longitude,
                    origin
                );

                setStatus(
                    "Check your starting location in the Google Maps tab.",
                    "success"
                );

                openDirections(url);

                return;
            }

            // ==================================
            // OPTION 2: CHOOSE IN GOOGLE MAPS
            // ==================================

            if (mode === "google") {

                const url = buildDirectionsUrl(
                    latitude,
                    longitude
                );

                setStatus(
                    "Check or edit your starting location in Google Maps."
                );

                openDirections(url);

                return;
            }

            // ==================================
            // OPTION 3: CURRENT LOCATION
            // ==================================

            // Use a recently detected location.

            if (
                currentPosition !== null &&
                Date.now() - currentPosition.detectedAt <= 60000
            ) {

                const origin =

                    currentPosition.latitude +

                    "," +

                    currentPosition.longitude;

                const url = buildDirectionsUrl(
                    latitude,
                    longitude,
                    origin
                );

                openDirections(url);

                return;
            }

            // Clear an old location before detecting again.

            currentPosition = null;

            // Geolocation requires a secure context.

            if (!window.isSecureContext) {

                resetDirectionButton();

                setStatus(
                    "Location detection requires HTTPS or localhost. Please enter your starting location manually.",
                    "error"
                );

                return;
            }

            // Check browser geolocation support.

            if (!navigator.geolocation) {

                resetDirectionButton();

                setStatus(
                    "Your browser does not support location detection. Please enter your starting location manually.",
                    "error"
                );

                return;
            }

            directionButton.disabled = true;

            directionButton.textContent =
                "Detecting Location...";

            setStatus(
                "Please allow location access when your browser asks."
            );

            const activeRequest =
                ++requestVersion;

            // ==================================
            // REQUEST CURRENT LOCATION
            // ==================================

            navigator.geolocation.getCurrentPosition(

                // Location successfully detected.

                position => {

                    // Ignore outdated requests or
                    // requests from closed popups.

                    if (
                        activeRequest !== requestVersion ||
                        getSelectedMode() !== "current" ||
                        !panel.isConnected
                    ) {
                        return;
                    }

                    const userLatitude =
                        position.coords.latitude;

                    const userLongitude =
                        position.coords.longitude;

                    const accuracy =
                        position.coords.accuracy;

                    // Validate detected coordinates.

                    if (
                        !Number.isFinite(userLatitude) ||
                        !Number.isFinite(userLongitude) ||
                        !Number.isFinite(accuracy) ||
                        accuracy < 0 ||
                        userLatitude < -90 ||
                        userLatitude > 90 ||
                        userLongitude < -180 ||
                        userLongitude > 180
                    ) {

                        resetDirectionButton();

                        setStatus(
                            "Invalid location received. Please enter your starting location manually.",
                            "error"
                        );

                        return;
                    }

                    // Reject highly approximate locations.

                    if (accuracy > 1000) {

                        resetDirectionButton();

                        setStatus(
                            "Your detected location is too approximate (" +
                            Math.round(accuracy) +
                            " metres). Please enter your starting location manually.",
                            "error"
                        );

                        return;
                    }

                    // Store location temporarily
                    // in this popup only.

                    currentPosition = {

                        latitude: userLatitude,

                        longitude: userLongitude,

                        detectedAt: Date.now()

                    };

                    directionButton.disabled = false;

                    directionButton.textContent =
                        "Open Google Maps";

                    setStatus(
                        "Location detected. Estimated accuracy: " +
                        Math.round(accuracy) +
                        " metres. Click Open Google Maps to continue.",
                        "success"
                    );

                },

                // ==================================
                // LOCATION DETECTION FAILED
                // ==================================

                error => {

                    if (
                        activeRequest !== requestVersion ||
                        getSelectedMode() !== "current" ||
                        !panel.isConnected
                    ) {
                        return;
                    }

                    currentPosition = null;

                    resetDirectionButton();

                    let message = "";

                    switch (error.code) {

                        case 1:

                            message =
                                "Location permission denied. Allow location access or enter your starting location manually.";

                            break;

                        case 2:

                            message =
                                "Your current location is unavailable. Please enter your starting location manually.";

                            break;

                        case 3:

                            message =
                                "Location detection timed out. Try again or enter your starting location manually.";

                            break;

                        default:

                            message =
                                "Unable to detect your location. Please enter your starting location manually.";
                    }

                    setStatus(
                        message,
                        "error"
                    );

                },

                // ==================================
                // LOCATION DETECTION SETTINGS
                // ==================================

                {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0
                }

            );

        }
    );

    // Allow Enter key in manual location input.

    originInput.addEventListener(
        "keydown",
        event => {

            if (event.key === "Enter") {

                event.preventDefault();

                directionButton.click();
            }

        }
    );

    return panel;
}

// ==========================================
// CREATE SAFE DESTINATION POPUP
// ==========================================

function createPopup(destination) {

    const id = Number(destination.id);

    const destinationName = String(
        destination.name ?? ""
    );

    const name = escapeHtml(
        destinationName
    );

    const state = escapeHtml(
        formatState(destination.state)
    );

    const description = escapeHtml(

        String(
            destination.description ||
            "Explore this beautiful destination."
        ).substring(0, 250)

    );

    // ======================================
    // RESOLVE DESTINATION IMAGE
    // ======================================

    const candidateImage = String(
        destination.image_url ?? ""
    );

    const validImagePath =
        /^images\/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$/i;

    const imagePath =
        validImagePath.test(candidateImage)

            ? candidateImage

            : placeholderImage;

    const isPlaceholder = (

        imagePath === placeholderImage ||

        destination.is_placeholder === true

    );

    const imageAlt = isPlaceholder

        ? "Destination photo unavailable: " +
            destinationName

        : destinationName;

    // Create popup container.

    const popup =
        document.createElement("div");

    popup.className = "popup-content";

    // ======================================
    // CREATE DESTINATION IMAGE
    // ======================================

    const image =
        document.createElement("img");

    image.className = isPlaceholder

        ? "popup-image placeholder-image"

        : "popup-image";

    image.alt = imageAlt;

    // Browser-level fallback.

    image.addEventListener("error", () => {

        if (
            image.getAttribute("src") !==
            placeholderImage
        ) {

            image.classList.add(
                "placeholder-image"
            );

            image.alt =
                "Destination photo unavailable: " +
                destinationName;

            image.src = placeholderImage;
        }

    }, { once: true });

    image.src = imagePath;

    popup.appendChild(image);

    // ======================================
    // DESTINATION INFORMATION
    // ======================================

    const details =
        document.createElement("div");

    details.innerHTML = `

        <h3>${name}</h3>

        <p>📍 ${state}</p>

        <p>${description}</p>

    `;

    popup.appendChild(details);

    // ======================================
    // SMART DIRECTIONS PANEL
    // ======================================

    popup.appendChild(

        createDirectionsPanel(destination)

    );

    // ======================================
    // REVIEWS AND TRIP PLANNING
    // ======================================

    const actions =
        document.createElement("div");

    actions.innerHTML = `

        <a
            href="reviews.php?destination_id=${id}"
            class="popup-button review-button"
        >

            ⭐ View Reviews

        </a>

        <a
            href="trip_planner.php?destination_id=${id}"
            class="popup-button"
        >

            Plan Trip

        </a>

    `;

    popup.appendChild(actions);

    return popup;
}

// ==========================================
// DISPLAY FILTERED DESTINATIONS
// ==========================================

function displayDestinations() {

    markerGroup.clearLayers();

    destinationList.innerHTML = "";

    const searchValue = searchInput.value
        .trim()
        .toLowerCase();

    const selectedState =
        stateFilter.value;

    const filteredDestinations = destinations.filter(
        destination => {

            const name = String(
                destination.name ?? ""
            ).toLowerCase();

            const state = normalizeState(
                destination.state
            );

            const matchesSearch =

                name.includes(searchValue) ||

                state.includes(searchValue);

            const matchesState =

                selectedState === "" ||

                state === selectedState;

            return matchesSearch && matchesState;
        }
    );

    visibleCount.textContent =
        filteredDestinations.length;

    const bounds = [];

    filteredDestinations.forEach(destination => {

        const latitude = Number(
            destination.latitude
        );

        const longitude = Number(
            destination.longitude
        );

        // Create destination marker.

        const marker = L.marker(
            [latitude, longitude]
        );

        // Generate popup when needed.
        // Limit popup height for smaller screens.

        marker.bindPopup(
            () => createPopup(destination),
            {
                maxWidth: 280,

                maxHeight: Math.min(
                    340,
                    Math.max(
                        160,
                        map.getSize().y - 100
                    )
                )
            }
        );

        marker.addTo(markerGroup);

        bounds.push(
            [latitude, longitude]
        );

        // Create sidebar destination button.

        const item =
            document.createElement("button");

        item.type = "button";

        item.className = "destination-item";

        item.innerHTML = `

            <h3>
                📍 ${escapeHtml(destination.name)}
            </h3>

            <p>
                ${escapeHtml(
                    formatState(destination.state)
                )}
            </p>

        `;

        // Zoom to selected destination.

        item.addEventListener("click", () => {

            map.setView(
                [latitude, longitude],
                13
            );

            marker.openPopup();

        });

        destinationList.appendChild(item);

    });

    // Adjust map to display matching markers.

    if (bounds.length > 0) {

        map.fitBounds(bounds, {

            padding: [40, 40],

            maxZoom: 12

        });

    } else {

        destinationList.innerHTML = `

            <div class="empty-message">

                No destinations found.

            </div>

        `;

        map.setView(
            [22.5937, 78.9629],
            5
        );
    }
}

// ==========================================
// SEARCH DESTINATIONS
// ==========================================

searchInput.addEventListener(
    "input",
    displayDestinations
);

// ==========================================
// FILTER BY STATE
// ==========================================

stateFilter.addEventListener(
    "change",
    displayDestinations
);

// ==========================================
// RESET FILTERS
// ==========================================

resetButton.addEventListener("click", () => {

    searchInput.value = "";

    stateFilter.value = "";

    displayDestinations();

});

// ==========================================
// INITIAL MAP DISPLAY
// ==========================================

displayDestinations();

</script>

</body>
</html>