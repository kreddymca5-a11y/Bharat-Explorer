<?php
session_start();

// Check user login.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Database connection.
require_once __DIR__ . '/php/db_connection.php';

try {
    // Load only ACTIVE destinations with valid map coordinates.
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

    $destinations = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Unable to load map destinations: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to load destinations. Please try again later.");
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

    <title>Interactive Map - Bharat Explorer</title>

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

        #map {
            width: 100%;
            height: 600px;
            border-radius: 12px;
            z-index: 1;
        }

        .map-layout {
            display: grid;
            grid-template-columns: 1fr 320px;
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

        .popup-image {
            width: 100%;
            height: 140px;
            object-fit: cover;
            border-radius: 8px;
        }

        .popup-content {
            width: 230px;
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

        .direction-button {
            background: #198754;
        }

        .review-button {
            background: #e69a00;
        }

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

        @media (max-width: 900px) {
            .map-layout {
                grid-template-columns: 1fr;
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
        }
    </style>
</head>

<body>

<header>
    <h1>🗺️ Interactive Destination Map</h1>

    <p>Explore incredible tourist destinations across India</p>
</header>

<main class="container">

    <!-- Navigation -->
    <nav class="navigation">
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
            <div class="stat-number" id="totalCount">0</div>
        </div>

        <div class="stat-card">
            <h3>🏞️ States &amp; Territories</h3>
            <div class="stat-number" id="stateCount">0</div>
        </div>

        <div class="stat-card">
            <h3>🌍 Visible Destinations</h3>
            <div class="stat-number" id="visibleCount">0</div>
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
                    <option value="">All States</option>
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
            Click any destination marker to view tourist information,
            reviews and directions.
        </p>

        <div class="map-layout">

            <div id="map" aria-label="Destination map"></div>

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

// This array contains only active destinations returned by PHP.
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

// Initialize the map.
const map = L.map("map").setView([22.5937, 78.9629], 5);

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

// All destination markers belong to this group.
const markerGroup = L.layerGroup().addTo(map);

const searchInput = document.getElementById("searchInput");
const stateFilter = document.getElementById("stateFilter");
const resetButton = document.getElementById("resetButton");
const destinationList = document.getElementById("destinationList");
const totalCount = document.getElementById("totalCount");
const stateCount = document.getElementById("stateCount");
const visibleCount = document.getElementById("visibleCount");

// Escape database text before inserting it into HTML.
function escapeHtml(value) {
    const element = document.createElement("div");

    element.textContent = String(value ?? "");

    return element.innerHTML
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
}

function normalizeState(state) {
    return String(state ?? "").trim().toLowerCase();
}

function formatState(state) {
    return normalizeState(state)
        .replace(/\b\w/g, char => char.toUpperCase());
}

// Build the state filter from active mapped destinations only.
const states = [
    ...new Set(
        destinations
            .map(destination => normalizeState(destination.state))
            .filter(Boolean)
    )
].sort();

states.forEach(state => {
    const option = document.createElement("option");

    option.value = state;
    option.textContent = formatState(state);

    stateFilter.appendChild(option);
});

// Initial statistics.
totalCount.textContent = destinations.length;
stateCount.textContent = states.length;

// Create a marker popup.
function createPopup(destination) {
    const id = Number(destination.id);
    const name = escapeHtml(destination.name);
    const state = escapeHtml(formatState(destination.state));

    const description = escapeHtml(
        String(
            destination.description ||
            "Explore this beautiful destination."
        ).substring(0, 250)
    );

    const latitude = Number(destination.latitude);
    const longitude = Number(destination.longitude);

    let imageHtml = "";

    if (destination.image) {
        const imageName = String(destination.image)
            .replace(/\\/g, "/")
            .split("/")
            .pop();

        if (imageName && imageName !== "." && imageName !== "..") {
            const imagePath = "images/" + encodeURIComponent(imageName);

            imageHtml = `
                <img
                    src="${imagePath}"
                    class="popup-image"
                    alt="${name}"
                >
            `;
        }
    }

    const directionsUrl =
        "https://www.google.com/maps/dir/?api=1&destination=" +
        encodeURIComponent(latitude + "," + longitude);

    return `
        <div class="popup-content">

            ${imageHtml}

            <h3>${name}</h3>

            <p>📍 ${state}</p>

            <p>${description}</p>

            <a
                href="${directionsUrl}"
                target="_blank"
                rel="noopener noreferrer"
                class="popup-button direction-button"
            >
                Get Directions
            </a>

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

        </div>
    `;
}

// Update markers, sidebar and visible count.
function displayDestinations() {
    markerGroup.clearLayers();
    destinationList.innerHTML = "";

    const searchValue = searchInput.value.trim().toLowerCase();
    const selectedState = stateFilter.value;

    const filteredDestinations = destinations.filter(destination => {
        const name = String(destination.name ?? "").toLowerCase();
        const state = normalizeState(destination.state);

        const matchesSearch =
            name.includes(searchValue) ||
            state.includes(searchValue);

        const matchesState =
            selectedState === "" ||
            state === selectedState;

        return matchesSearch && matchesState;
    });

    visibleCount.textContent = filteredDestinations.length;

    const bounds = [];

    filteredDestinations.forEach(destination => {
        const latitude = Number(destination.latitude);
        const longitude = Number(destination.longitude);

        // Create marker.
        const marker = L.marker([latitude, longitude]);

        marker.bindPopup(createPopup(destination));
        marker.addTo(markerGroup);

        bounds.push([latitude, longitude]);

        // Create sidebar button.
        const item = document.createElement("button");

        item.type = "button";
        item.className = "destination-item";

        item.innerHTML = `
            <h3>📍 ${escapeHtml(destination.name)}</h3>
            <p>${escapeHtml(formatState(destination.state))}</p>
        `;

        item.addEventListener("click", () => {
            map.setView([latitude, longitude], 13);
            marker.openPopup();
        });

        destinationList.appendChild(item);
    });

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

        map.setView([22.5937, 78.9629], 5);
    }
}

// Search.
searchInput.addEventListener("input", displayDestinations);

// State filter.
stateFilter.addEventListener("change", displayDestinations);

// Reset filters.
resetButton.addEventListener("click", () => {
    searchInput.value = "";
    stateFilter.value = "";

    displayDestinations();
});

// Initial display.
displayDestinations();
</script>

</body>
</html>