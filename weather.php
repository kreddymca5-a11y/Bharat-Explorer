<?php
require_once __DIR__ . '/php/session_security.php';
startBharatSession();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/php/db_connection.php";

function escapeHtml($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

try {

    $sql = "
        SELECT
            id,
            name,
            state,
            category,
            latitude,
            longitude
        FROM destinations
        WHERE is_active = 1
          AND latitude IS NOT NULL
          AND longitude IS NOT NULL
          AND latitude BETWEEN -90 AND 90
          AND longitude BETWEEN -180 AND 180
        ORDER BY name ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute();

    $destinations = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    exit("Unable to load destinations.");

}

$selected_id = filter_var(
    $_GET["destination_id"] ?? 0,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($selected_id === false) {
    $selected_id = 0;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Smart Weather Travel Planner - Bharat Explorer
    </title>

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
            padding: 40px 20px;
        }

        header h1 {
            margin: 0 0 15px;
        }

        header p {
            line-height: 1.7;
        }

        .container {
            max-width: 1400px;
            margin: 25px auto;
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
            padding: 13px 20px;
            border: none;
            border-radius: 7px;
            text-decoration: none;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        .button:hover {
            background: #12558b;
        }

        .button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .green {
            background: #198754;
        }

        .green:hover {
            background: #146c43;
        }

        .section {
            background: white;
            padding: 28px;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }

        h2, h3 {
            color: #173b63;
        }

        label {
            display: block;
            font-weight: bold;
            color: #173b63;
            margin-bottom: 10px;
        }

        select {
            width: 100%;
            padding: 14px;
            border: 1px solid #c5d1df;
            border-radius: 7px;
            font-size: 16px;
            background: white;
            margin-bottom: 20px;
        }

        .weather-banner {
            background: linear-gradient(
                135deg,
                #1769aa,
                #36a9e1
            );
            color: white;
            text-align: center;
            padding: 35px;
            border-radius: 14px;
            margin-bottom: 25px;
        }

        .weather-banner h2 {
            color: white;
        }

        .weather-icon {
            font-size: 75px;
        }

        .temperature {
            font-size: 60px;
            font-weight: bold;
            margin: 15px 0;
        }

        .condition {
            font-size: 23px;
        }

        .weather-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(170px, 1fr));
            gap: 18px;
        }

        .weather-card {
            background: #f4f8fc;
            border: 1px solid #dce5ef;
            border-radius: 12px;
            padding: 22px 15px;
            text-align: center;
        }

        .weather-card .icon {
            font-size: 32px;
        }

        .weather-card h3 {
            font-size: 16px;
        }

        .weather-card p {
            color: #1769aa;
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 0;
        }

        .analysis-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .analysis-card {
            background: #f4f8fc;
            border: 1px solid #dce5ef;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
        }

        .analysis-value {
            font-size: 30px;
            font-weight: bold;
            margin: 15px 0;
        }

        .progress-track {
            height: 16px;
            background: #e2e8f0;
            border-radius: 20px;
            overflow: hidden;
            margin: 20px 0;
        }

        .progress-fill {
            width: 0;
            height: 100%;
            border-radius: 20px;
            transition: width 0.4s ease;
        }

        .recommendation-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(230px, 1fr));
            gap: 20px;
        }

        .recommendation-card {
            border-radius: 10px;
            padding: 20px;
            line-height: 1.8;
        }

        .preferred {
            background: #e8f5e9;
            border-left: 5px solid #198754;
        }

        .alternative {
            background: #e8f1fb;
            border-left: 5px solid #1769aa;
        }

        .avoid {
            background: #fce8e8;
            border-left: 5px solid #dc3545;
        }

        .recommendation-card ul,
        .analysis-list {
            padding-left: 22px;
            line-height: 1.9;
        }

        .forecast-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(155px, 1fr));
            gap: 15px;
        }

        .forecast-card {
            background: #f4f8fc;
            padding: 20px 12px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid #dce5ef;
        }

        .forecast-icon {
            font-size: 40px;
            margin: 15px 0;
        }

        .max-temp {
            color: #dc3545;
            font-weight: bold;
        }

        .min-temp {
            color: #1769aa;
            font-weight: bold;
        }

        .forecast-score {
            font-size: 22px;
            font-weight: bold;
            margin-top: 15px;
        }

        .best-day {
            background: #f4f8fc;
            border: 1px solid #dce5ef;
            border-radius: 10px;
            padding: 18px;
            margin-bottom: 12px;
        }

        .best-day h3 {
            margin-top: 0;
        }

        .suggestion {
            background: #e8f1fb;
            border-left: 5px solid #1769aa;
            padding: 20px;
            border-radius: 8px;
            line-height: 1.8;
            margin-bottom: 20px;
        }

        .loading {
            text-align: center;
            padding: 25px;
            color: #1769aa;
            font-weight: bold;
        }

        .error {
            background: #f8d7da;
            color: #842029;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .note {
            background: #fff3cd;
            color: #664d03;
            padding: 18px;
            border-radius: 8px;
            line-height: 1.7;
            margin-top: 20px;
        }

        .muted {
            color: #52606d;
            line-height: 1.7;
        }

        .hidden {
            display: none !important;
        }

        footer {
            background: #173b63;
            color: white;
            text-align: center;
            padding: 25px;
            margin-top: 40px;
        }

        footer a {
            color: white;
        }

        @media (max-width: 600px) {

            .container {
                padding: 12px;
            }

            .section {
                padding: 18px;
            }

            header h1 {
                font-size: 25px;
            }

            .temperature {
                font-size: 48px;
            }

            .weather-grid,
            .forecast-grid {
                grid-template-columns:
                    repeat(2, minmax(0, 1fr));
            }

            .analysis-grid,
            .recommendation-grid {
                grid-template-columns: 1fr;
            }

            .navigation .button {
                flex: 1 1 140px;
                text-align: center;
            }

        }

    </style>

</head>

<body>

<header>

    <h1>🌦️ Smart Weather Travel Planner</h1>

    <p>
        Explore live weather, travel suitability,
        recommended activities and favorable travel
        days across India.
    </p>

</header>

<main class="container">

    <nav class="navigation">

        <a href="dashboard.php" class="button">
            Dashboard
        </a>

        <a href="destinations.php" class="button">
            Explore Destinations
        </a>

        <a href="destination_map.php" class="button">
            Explore Map
        </a>

        <a href="trip_planner.php" class="button">
            Plan Your Trip
        </a>

        <a href="ai_recommendations.php" class="button">
            AI Recommendations
        </a>

    </nav>

    <section class="section">

        <h2>📍 Select Your Destination</h2>

        <p class="muted">
            Choose a destination to analyze current
            weather and the upcoming seven-day forecast. Selected destination coordinates are sent to Open-Meteo to retrieve weather information.
        </p>

        <label for="destination">
            Tourist Destination
        </label>

        <select id="destination">

            <option value="">
                Select Destination
            </option>

            <?php foreach ($destinations as $destination): ?>

                <option

                    value="<?= (int)$destination['id'] ?>"

                    data-name="<?= escapeHtml(
                        $destination['name']
                    ) ?>"

                    data-state="<?= escapeHtml(
                        $destination['state']
                    ) ?>"

                    data-category="<?= escapeHtml(
                        $destination['category'] ?? 'Any'
                    ) ?>"

                    data-lat="<?= escapeHtml(
                        $destination['latitude']
                    ) ?>"

                    data-lon="<?= escapeHtml(
                        $destination['longitude']
                    ) ?>"

                    <?= $selected_id === (int)$destination['id']
                        ? 'selected' : '' ?>

                >

                    <?= escapeHtml(
                        $destination['name'] . ' - ' .
                        ($destination['state'] ?? '')
                    ) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <button
            type="button"
            class="button"
            id="weatherButton"
        >
            🌤️ Analyze Live Weather
        </button>

        <?php if (!$destinations): ?>

            <p class="note">
                No active destinations with valid
                coordinates are available.
            </p>

        <?php endif; ?>

    </section>

    <div
        id="loading"
        class="loading hidden"
        role="status"
    >
        Loading and analyzing weather information...
    </div>

    <div
        id="errorMessage"
        class="error hidden"
        role="alert"
    ></div>

    <div id="weatherResults" class="hidden">

        <!-- Current Weather -->

        <section class="weather-banner">

            <h2 id="locationName"></h2>

            <div
                id="currentIcon"
                class="weather-icon"
            ></div>

            <div
                id="temperature"
                class="temperature"
            ></div>

            <div
                id="condition"
                class="condition"
            ></div>

            <p id="updatedTime"></p>

        </section>

        <!-- Weather Details -->

        <section class="section">

            <h2>📊 Current Weather Details</h2>

            <div class="weather-grid">

                <div class="weather-card">
                    <div class="icon">🌡️</div>
                    <h3>Feels Like</h3>
                    <p id="feelsLike">--</p>
                </div>

                <div class="weather-card">
                    <div class="icon">💧</div>
                    <h3>Humidity</h3>
                    <p id="humidity">--</p>
                </div>

                <div class="weather-card">
                    <div class="icon">💨</div>
                    <h3>Wind Speed</h3>
                    <p id="windSpeed">--</p>
                </div>

                <div class="weather-card">
                    <div class="icon">🌧️</div>
                    <h3>Hourly Precipitation Probability</h3>
                    <p id="rainChance">--</p>
                </div>

                <div class="weather-card">
                    <div class="icon">🌅</div>
                    <h3>Sunrise</h3>
                    <p id="sunrise">--</p>
                </div>

                <div class="weather-card">
                    <div class="icon">🌇</div>
                    <h3>Sunset</h3>
                    <p id="sunset">--</p>
                </div>

            </div>

        </section>

        <!-- Smart Weather Analysis -->

        <section class="section">

            <h2>🤖 Smart Weather Travel Analysis</h2>

            <div class="analysis-grid">

                <div class="analysis-card">

                    <h3>Travel Suitability Score</h3>

                    <div
                        id="weatherScore"
                        class="analysis-value"
                    >
                        --
                    </div>

                </div>

                <div class="analysis-card">

                    <h3>Weather Risk Level</h3>

                    <div
                        id="riskLevel"
                        class="analysis-value"
                    >
                        --
                    </div>

                </div>

                <div class="analysis-card">

                    <h3>Travel Suitability</h3>

                    <div
                        id="suitability"
                        class="analysis-value"
                    >
                        --
                    </div>

                </div>

            </div>

            <div class="progress-track">

                <div
                    id="scoreBar"
                    class="progress-fill"
                ></div>

            </div>

            <h3>Analysis Reasons</h3>

            <ul
                id="analysisReasons"
                class="analysis-list"
            ></ul>

            <h3>Recommended Precautions</h3>

            <ul
                id="precautions"
                class="analysis-list"
            ></ul>

            <div
                id="missingData"
                class="note hidden"
            ></div>

            <div class="note">

                <strong>Important:</strong>

                This score is generated using custom
                rule-based planning logic. It is not an
                official weather warning or a guarantee
                of safe travel.

            </div>

        </section>

        <!-- Activity Recommendations -->

        <section class="section">

            <h2>
                🎯 Weather-Based Activity Recommendations
            </h2>

            <p>
                Destination Category:
                <strong id="destinationCategory"></strong>
            </p>

            <div
                id="travelSuggestion"
                class="suggestion"
            ></div>

            <div class="recommendation-grid">

                <div class="recommendation-card preferred">

                    <h3>✅ Recommended Activities</h3>

                    <ul id="preferredActivities"></ul>

                </div>

                <div class="recommendation-card alternative">

                    <h3>🔄 Alternative Activities</h3>

                    <ul id="alternativeActivities"></ul>

                </div>

                <div class="recommendation-card avoid">

                    <h3>⚠️ Activities to Avoid</h3>

                    <ul id="avoidActivities"></ul>

                </div>

            </div>

        </section>

        <!-- Seven Day Forecast -->

        <section class="section">

            <h2>📅 Seven-Day Weather Forecast</h2>

            <p class="muted">
                Daily suitability considers forecast
                maximum temperature, rain probability,
                maximum wind speed and weather condition.
            </p>

            <div
                id="forecast"
                class="forecast-grid"
            ></div>

        </section>

        <!-- Best Travel Days -->

        <section class="section">

            <h2>🏆 Favorable Travel Days</h2>

            <p class="muted">
                Forecast days classified as low risk
                by the planning engine, ranked by
                suitability score.
            </p>

            <div id="bestTravelDays"></div>

            <div class="note">

                Forecasts can change. Check official
                weather alerts, local conditions and
                attraction availability before travelling.

            </div>

        </section>

        <!-- Continue Planning -->

        <section class="section">

            <h2>🧳 Continue Your Travel Planning</h2>

            <p class="muted">
                Use the weather information to help
                choose your activities and travel dates.
                Your itinerary is not automatically
                changed by this weather analysis.
            </p>

            <div class="navigation">

                <a
                    href="itinerary.php"
                    class="button green"
                >
                    Generate Intelligent Itinerary
                </a>

                <a
                    href="trip_planner.php"
                    class="button"
                >
                    Create Trip Plan
                </a>

                <a
                    href="dashboard.php"
                    class="button"
                >
                    Back to Dashboard
                </a>

            </div>

        </section>

    </div>

</main>

<footer>

    <p>
        &copy; <?= date("Y") ?>
        Bharat Explorer | Explore Incredible India
    </p>

    <p>

        Weather data provided by

        <a
            href="https://open-meteo.com/"
            target="_blank"
            rel="noopener noreferrer"
        >
            Open-Meteo
        </a>

    </p>

    <p>
        Weather recommendations use rule-based
        travel planning logic.
    </p>

</footer>

<!-- Load the tested weather recommendation engine -->

<script src="js/weather_engine.js"></script>

<script>

"use strict";

const engine = window.WeatherEngine;

const destinationSelect =
    document.getElementById("destination");

const weatherButton =
    document.getElementById("weatherButton");

const loading =
    document.getElementById("loading");

const errorMessage =
    document.getElementById("errorMessage");

const weatherResults =
    document.getElementById("weatherResults");


// Display text safely.

function setText(id, value) {

    document.getElementById(id).textContent =
        value ?? "--";

}


// Format numeric weather values.

function displayValue(value, unit = "") {

    return Number.isFinite(value)
        ? value + unit
        : "--";

}


// Format destination local time.

function formatTime(value) {

    if (typeof value !== "string") {
        return "--";
    }

    const match = value.match(
        /T(\d{2}):(\d{2})/
    );

    if (!match) {
        return "--";
    }

    const hour = Number(match[1]);
    const minutes = match[2];

    return (hour % 12 || 12) + ":" +
        minutes + " " +
        (hour >= 12 ? "PM" : "AM");

}


// Format forecast date.

function formatDate(value) {

    if (
        typeof value !== "string" ||
        !/^\d{4}-\d{2}-\d{2}$/.test(value)
    ) {
        return "Unknown date";
    }

    const date = new Date(value + "T00:00:00Z");

    if (Number.isNaN(date.getTime())) {
        return "Unknown date";
    }

    return date.toLocaleDateString("en-IN", {

        weekday: "short",
        day: "numeric",
        month: "short",
        year: "numeric",
        timeZone: "UTC"

    });

}


// Display errors.

function showError(message) {

    errorMessage.textContent = message;

    errorMessage.classList.remove("hidden");

}


// Safely display recommendation lists.

function renderList(id, items, emptyMessage) {

    const list = document.getElementById(id);

    list.replaceChildren();

    if (!Array.isArray(items) || items.length === 0) {

        const item = document.createElement("li");

        item.textContent = emptyMessage;

        list.appendChild(item);

        return;

    }

    for (const value of items) {

        const item = document.createElement("li");

        item.textContent = String(value);

        list.appendChild(item);

    }

}


// Select a consistent risk color.

function riskColor(riskLevel) {

    switch (riskLevel) {

        case "Low":
            return "#198754";

        case "Moderate":
            return "#946200";

        case "High":
            return "#dc3545";

        default:
            return "#6c757d";

    }

}


// Read a daily forecast value safely.

function dailyValue(daily, field, index) {

    return Array.isArray(daily[field])
        ? daily[field][index] ?? null
        : null;

}


// Display current weather.

function renderCurrentWeather(
    name,
    state,
    current,
    daily,
    analysis
) {

    setText(
        "locationName",
        state ? name + " - " + state : name
    );

    setText(
        "currentIcon",
        analysis.condition.icon
    );

    setText(
        "temperature",
        displayValue(
            analysis.weather.temperature,
            "°C"
        )
    );

    setText(
        "condition",
        analysis.condition.description
    );

    const weatherTime = formatTime(current.time);

    const weatherDate =
        typeof current.time === "string"
            ? formatDate(current.time.split("T")[0])
            : "Unknown date";

    setText(
        "updatedTime",
        "Weather data time: " +
        weatherDate + ", " +
        weatherTime + " IST"
    );

    setText(
        "feelsLike",
        displayValue(
            analysis.weather.feelsLike,
            "°C"
        )
    );

    setText(
        "humidity",
        displayValue(
            analysis.weather.humidity,
            "%"
        )
    );

    setText(
        "windSpeed",
        displayValue(
            analysis.weather.windSpeed,
            " km/h"
        )
    );

    setText(
        "rainChance",
        displayValue(
            analysis.weather.rainProbability,
            "%"
        )
    );

    setText(
        "sunrise",
        formatTime(
            dailyValue(daily, "sunrise", 0)
        )
    );

    setText(
        "sunset",
        formatTime(
            dailyValue(daily, "sunset", 0)
        )
    );

}


// Display intelligent weather analysis.

function renderAnalysis(analysis) {

    const color = riskColor(analysis.riskLevel);

    const scoreAvailable =
        Number.isFinite(analysis.score);

    setText(
        "weatherScore",
        scoreAvailable
            ? analysis.score + "/100"
            : "Unavailable"
    );

    setText(
        "riskLevel",
        analysis.riskLevel
    );

    setText(
        "suitability",
        analysis.suitability
    );

    for (const id of [
        "weatherScore",
        "riskLevel",
        "suitability"
    ]) {

        document.getElementById(id).style.color =
            color;

    }

    const scoreBar =
        document.getElementById("scoreBar");

    scoreBar.style.width = scoreAvailable

        ? Math.max(
            0,
            Math.min(100, analysis.score)
        ) + "%"

        : "0%";

    scoreBar.style.backgroundColor = color;

    renderList(
        "analysisReasons",
        analysis.reasons,
        "No analysis reasons available."
    );

    renderList(
        "precautions",
        analysis.precautions,
        "Check official weather alerts."
    );

    const missingData =
        document.getElementById("missingData");

    if (!analysis.dataComplete) {

        const fields =
            Array.isArray(analysis.missingFields)
                ? analysis.missingFields.join(", ")
                : "";

        missingData.textContent =
            "Weather information is incomplete. " +
            "Travel suitability cannot be reliably " +
            "calculated." +
            (fields ? " Missing fields: " + fields : "");

        missingData.classList.remove("hidden");

    } else {

        missingData.classList.add("hidden");

    }

}


// Display activity recommendations.

function renderActivities(analysis, category) {

    const activities =
        engine.recommendActivities(
            analysis,
            category
        );

    setText(
        "destinationCategory",
        category
    );

    setText(
        "travelSuggestion",
        activities.message
    );

    renderList(
        "preferredActivities",
        activities.preferred,
        "No preferred activities identified."
    );

    renderList(
        "alternativeActivities",
        activities.alternatives,
        "No alternatives identified."
    );

    renderList(
        "avoidActivities",
        activities.avoid,
        "No specific restrictions identified by " +
        "the planning rules."
    );

}


// Create safe text elements.

function createTextElement(
    tag,
    value,
    className = ""
) {

    const element = document.createElement(tag);

    element.textContent = value;

    if (className) {
        element.className = className;
    }

    return element;

}


// Display daily forecast cards.

function renderForecast(forecast) {

    const container =
        document.getElementById("forecast");

    container.replaceChildren();

    if (!Array.isArray(forecast) || !forecast.length) {

        container.appendChild(
            createTextElement(
                "p",
                "Daily forecast unavailable."
            )
        );

        return;

    }

    forecast.forEach((day, index) => {

        const analysis = day.analysis;

        const card =
            document.createElement("article");

        card.className = "forecast-card";

        const title = createTextElement(

            "h3",

            index === 0
                ? "Today"
                : formatDate(day.date)

        );

        const icon = createTextElement(
            "div",
            analysis.condition.icon,
            "forecast-icon"
        );

        const condition = createTextElement(
            "p",
            analysis.condition.description
        );

        const max = createTextElement(
            "p",
            "Max: " + displayValue(
                day.maxTemperature,
                "°C"
            ),
            "max-temp"
        );

        const min = createTextElement(
            "p",
            "Min: " + displayValue(
                day.minTemperature,
                "°C"
            ),
            "min-temp"
        );

        const rain = createTextElement(
            "p",
            "Rain: " + displayValue(
                day.rainProbability,
                "%"
            )
        );

        const wind = createTextElement(
            "p",
            "Max wind: " + displayValue(
                day.windSpeed,
                " km/h"
            )
        );

        const score = createTextElement(

            "div",

            Number.isFinite(analysis.score)

                ? analysis.score + "/100"

                : "Unavailable",

            "forecast-score"

        );

        score.style.color =
            riskColor(analysis.riskLevel);

        const risk = createTextElement(
            "p",
            "Risk: " + analysis.riskLevel
        );

        risk.style.color =
            riskColor(analysis.riskLevel);

        card.append(
            title,
            icon,
            condition,
            max,
            min,
            rain,
            wind,
            score,
            risk
        );

        container.appendChild(card);

    });

}


// Display favorable travel days.

function renderBestTravelDays(forecast) {

    const container =
        document.getElementById("bestTravelDays");

    container.replaceChildren();

    const bestDays =
        engine.getBestTravelDays(forecast);

    if (!bestDays.length) {

        container.appendChild(

            createTextElement(
                "p",
                "No favorable low-risk travel days " +
                "were identified from the available " +
                "forecast. Keep your plans flexible.",
                "note"
            )

        );

        return;

    }

    bestDays.forEach((day, index) => {

        const card =
            document.createElement("article");

        card.className = "best-day";

        const title = createTextElement(
            "h3",
            (index + 1) + ". " +
            formatDate(day.date)
        );

        const score = createTextElement(
            "p",
            "Suitability Score: " +
            day.analysis.score + "/100"
        );

        score.style.color = "#198754";

        const condition = createTextElement(
            "p",
            "Weather: " +
            day.analysis.condition.description
        );

        const temperature = createTextElement(
            "p",
            "Maximum Temperature: " +
            displayValue(day.maxTemperature, "°C")
        );

        const rain = createTextElement(
            "p",
            "Maximum Rain Probability: " +
            displayValue(day.rainProbability, "%")
        );

        const activities = createTextElement(

            "p",

            "Suggested Activities: " +

            (
                Array.isArray(
                    day.activities?.preferred
                ) && day.activities.preferred.length

                    ? day.activities.preferred.join(", ")

                    : "Check local conditions."

            )

        );

        card.append(
            title,
            score,
            condition,
            temperature,
            rain,
            activities
        );

        container.appendChild(card);

    });

}


function getHourlyRainProbability(hourly, currentTime) {

    if (
        !hourly ||
        !Array.isArray(hourly.time) ||
        !Array.isArray(hourly.precipitation_probability) ||
        typeof currentTime !== "string" ||
        !/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(currentTime)
    ) {
        return null;
    }

    const hour = currentTime.slice(0, 13) + ":00";

    const index = hourly.time.indexOf(hour);

    if (index < 0) {
        return null;
    }

    const probability =
        hourly.precipitation_probability[index];

    return (
        typeof probability === "number" &&
        Number.isFinite(probability) &&
        probability >= 0 &&
        probability <= 100
    ) ? probability : null;

}

// Fetch and analyze live weather.

async function getWeather() {

    errorMessage.classList.add("hidden");

    weatherResults.classList.add("hidden");

    if (!engine) {

        showError(
            "Weather recommendation engine could " +
            "not be loaded. Please refresh the page."
        );

        return;

    }

    if (!destinationSelect.value) {

        showError(
            "Please select a tourist destination."
        );

        return;

    }

    const option =
        destinationSelect.options[
            destinationSelect.selectedIndex
        ];

    const rawLatitude = option.dataset.lat;

    const rawLongitude = option.dataset.lon;

    const latitude = Number(rawLatitude);

    const longitude = Number(rawLongitude);

    if (
        !rawLatitude?.trim() ||
        !rawLongitude?.trim() ||
        !engine.validateCoordinates(
            latitude,
            longitude
        )
    ) {

        showError(
            "This destination has invalid coordinates."
        );

        return;

    }

    const name = option.dataset.name || "Destination";

    const state = option.dataset.state || "";

    const category =
        option.dataset.category || "Any";

    loading.classList.remove("hidden");

    weatherButton.disabled = true;

    destinationSelect.disabled = true;

    const controller = new AbortController();

    const timeout = setTimeout(
        () => controller.abort(),
        15000
    );

    try {

        const params = new URLSearchParams({

            latitude: String(latitude),

            longitude: String(longitude),

            current:

                "temperature_2m," +
                "relative_humidity_2m," +
                "apparent_temperature," +
                "weather_code," +
                "wind_speed_10m",

            hourly: "precipitation_probability",

            daily:

                "weather_code," +
                "temperature_2m_max," +
                "temperature_2m_min," +
                "apparent_temperature_max," +
                "apparent_temperature_min," +
                "sunrise," +
                "sunset," +
                "precipitation_probability_max," +
                "wind_speed_10m_max",

            temperature_unit: "celsius",

            wind_speed_unit: "kmh",

            timezone: "Asia/Kolkata",

            forecast_days: "7"

        });

        const url =
            "https://api.open-meteo.com/v1/forecast?" +
            params.toString();

        const response = await fetch(url, {

            signal: controller.signal,

            cache: "no-store"

        });

        if (!response.ok) {

            throw new Error(
                "Weather service returned HTTP " +
                response.status
            );

        }

        const data = await response.json();

        if (
            !data ||
            data.error ||
            !data.current ||
            !data.daily ||
            !Array.isArray(data.daily.time) ||
            !data.daily.time.length
        ) {

            throw new Error(
                "Incomplete weather service response."
            );

        }

        const current = data.current;

        const daily = data.daily;

        const analysis = engine.analyzeWeather({

            temperature: current.temperature_2m,

            feelsLike: current.apparent_temperature,

            humidity: current.relative_humidity_2m,

            rainProbability: getHourlyRainProbability(data.hourly, current.time),

            windSpeed: current.wind_speed_10m,

            weatherCode: current.weather_code

        });

        const forecast =
            engine.analyzeDailyForecast(
                daily,
                category
            );

        renderCurrentWeather(
            name,
            state,
            current,
            daily,
            analysis
        );

        renderAnalysis(analysis);

        renderActivities(
            analysis,
            category
        );

        renderForecast(forecast);

        renderBestTravelDays(forecast);

        weatherResults.classList.remove("hidden");

    } catch (error) {

        weatherResults.classList.add("hidden");

        if (error.name === "AbortError") {

            showError(
                "The weather service took too long " +
                "to respond. Please try again."
            );

        } else {

            showError(
                "Unable to load or analyze weather " +
                "information. Please check your " +
                "internet connection and try again."
            );

        }

        console.error(
            "Weather request failed:",
            error
        );

    } finally {

        clearTimeout(timeout);

        loading.classList.add("hidden");

        weatherButton.disabled = false;

        destinationSelect.disabled = false;

    }

}


// Register page events.

weatherButton.addEventListener(
    "click",
    getWeather
);

destinationSelect.addEventListener(
    "change",
    function() {

        weatherResults.classList.add("hidden");

        errorMessage.classList.add("hidden");

    }
);


// Automatically load a preselected destination.

if (!engine) {

    showError(
        "Weather recommendation engine is missing."
    );

    weatherButton.disabled = true;

} else if (destinationSelect.value) {

    getWeather();

}

</script>

</body>

</html>