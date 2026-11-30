<?php
session_start();

// Check user login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Database connection
require_once __DIR__ . "/php/db_connection.php";

try {

    $sql = "SELECT id, name, state, latitude, longitude
            FROM destinations
            WHERE latitude IS NOT NULL
            AND longitude IS NOT NULL
            ORDER BY name ASC";

    $stmt = $conn->prepare($sql);
    $stmt->execute();

    $destinations = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log($e->getMessage());
    exit("Unable to load destinations.");

}

$selected_id = (int)($_GET["destination_id"] ?? 0);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Live Weather - Bharat Explorer</title>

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
            padding: 40px 20px;
        }

        header h1 {
            margin: 0 0 15px;
        }

        .container {
            max-width: 1400px;
            margin: 30px auto;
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
            padding: 13px 22px;
            border: none;
            border-radius: 7px;
            text-decoration: none;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .button:hover {
            background: #12558b;
        }

        .section {
            background: white;
            padding: 30px;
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
            padding: 15px;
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
            font-size: 80px;
        }

        .temperature {
            font-size: 65px;
            font-weight: bold;
            margin: 15px 0;
        }

        .condition {
            font-size: 23px;
        }

        .weather-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
        }

        .weather-card {
            background: #f4f8fc;
            border: 1px solid #dce5ef;
            border-radius: 12px;
            padding: 25px 15px;
            text-align: center;
        }

        .weather-card .icon {
            font-size: 35px;
        }

        .weather-card h3 {
            font-size: 17px;
        }

        .weather-card p {
            color: #1769aa;
            font-size: 23px;
            font-weight: bold;
            margin-bottom: 0;
        }

        .forecast-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(145px, 1fr));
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
            font-size: 42px;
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

        .suggestion {
            background: #e8f5e9;
            color: #176b35;
            border-left: 5px solid #198754;
            padding: 20px;
            border-radius: 8px;
            line-height: 1.8;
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
            line-height: 1.6;
            margin-top: 20px;
        }

        .hidden {
            display: none;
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
                padding: 20px;
            }

            header h1 {
                font-size: 25px;
            }

            .temperature {
                font-size: 48px;
            }

            .weather-grid {
                grid-template-columns: 1fr 1fr;
            }

            .forecast-grid {
                grid-template-columns: 1fr 1fr;
            }

        }

    </style>

</head>

<body>

<header>

    <h1>🌦️ Live Destination Weather</h1>

    <p>
        Check weather conditions before planning
        your next adventure across India
    </p>

</header>

<div class="container">

    <!-- Navigation -->

    <div class="navigation">

        <a href="dashboard.php" class="button">
            Back to Dashboard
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

    </div>

    <!-- Destination Selection -->

    <div class="section">

        <h2>📍 Select Your Destination</h2>

        <p>
            Choose a tourist destination to view
            current weather and upcoming forecasts.
        </p>

        <label for="destination">
            Choose Tourist Destination
        </label>

        <select id="destination">

            <option value="">
                Select Destination
            </option>

            <?php foreach ($destinations as $destination): ?>

                <option

                    value="<?= (int)$destination['id'] ?>"

                    data-name="<?= htmlspecialchars(
                        $destination['name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"

                    data-state="<?= htmlspecialchars(
                        $destination['state'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"

                    data-lat="<?= (float)$destination['latitude'] ?>"

                    data-lon="<?= (float)$destination['longitude'] ?>"

                    <?= $selected_id === (int)$destination['id']
                        ? 'selected' : '' ?>

                >

                    <?= htmlspecialchars(
                        $destination['name'] . " - " .
                        ($destination['state'] ?? ''),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <button
            type="button"
            class="button"
            id="weatherButton"
            onclick="getWeather()">

            🌤️ Get Live Weather

        </button>

    </div>

    <!-- Loading Message -->

    <div id="loading" class="loading hidden">

        Loading weather information...
        Please wait.

    </div>

    <!-- Error Message -->

    <div id="errorMessage" class="error hidden"></div>

    <!-- Weather Results -->

    <div id="weatherResults" class="hidden">

        <!-- Current Weather -->

        <div class="weather-banner">

            <h2 id="locationName"></h2>

            <div id="currentIcon"
                 class="weather-icon"></div>

            <div id="temperature"
                 class="temperature"></div>

            <div id="condition"
                 class="condition"></div>

            <p id="updatedTime"></p>

        </div>

        <!-- Weather Details -->

        <div class="section">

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

                    <h3>Rain Probability Today</h3>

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

        </div>

        <!-- Seven Day Forecast -->

        <div class="section">

            <h2>📅 7-Day Weather Forecast</h2>

            <div id="forecast"
                 class="forecast-grid"></div>

        </div>

        <!-- Travel Suggestions -->

        <div class="section">

            <h2>💡 Smart Weather-Based Travel Suggestions</h2>

            <div id="travelSuggestion"
                 class="suggestion"></div>

            <div class="note">

                <strong>Note:</strong>

                Weather forecasts may change.
                Check official weather alerts and local
                conditions before travelling.

            </div>

        </div>

    </div>

</div>

<footer>

    <p>
        &copy; <?= date("Y") ?>
        Bharat Explorer | Explore Incredible India
    </p>

    <p>

        Weather data provided by

        <a href="https://open-meteo.com/"
           target="_blank"
           rel="noopener noreferrer">

            Open-Meteo

        </a>

    </p>

</footer>

<script>

    // Convert weather codes into descriptions

    function getWeatherInfo(code) {

        if (code === 0) {
            return ["☀️", "Clear Sky"];
        }

        if (code === 1) {
            return ["🌤️", "Mainly Clear"];
        }

        if (code === 2) {
            return ["⛅", "Partly Cloudy"];
        }

        if (code === 3) {
            return ["☁️", "Overcast"];
        }

        if ([45, 48].includes(code)) {
            return ["🌫️", "Foggy"];
        }

        if ([51, 53, 55, 56, 57].includes(code)) {
            return ["🌦️", "Drizzle"];
        }

        if ([61, 63, 65, 66, 67].includes(code)) {
            return ["🌧️", "Rainy"];
        }

        if ([71, 73, 75, 77, 85, 86].includes(code)) {
            return ["❄️", "Snow"];
        }

        if ([80, 81, 82].includes(code)) {
            return ["🌧️", "Rain Showers"];
        }

        if ([95, 96, 99].includes(code)) {
            return ["⛈️", "Thunderstorm"];
        }

        return ["🌡️", "Unknown Conditions"];

    }


    // Format date

    function formatDate(date) {

        return new Date(date + "T00:00:00")
            .toLocaleDateString("en-IN", {

                weekday: "short",
                day: "numeric",
                month: "short"

            });

    }


    // Format destination local time

    function formatTime(value) {

        if (!value) {
            return "--";
        }

        const time = value.split("T")[1];

        if (!time) {
            return "--";
        }

        const [hours, minutes] = time.split(":");

        const hour = Number(hours);

        return (hour % 12 || 12) + ":" +
            minutes + " " +
            (hour >= 12 ? "PM" : "AM");

    }


    // Generate travel suggestions

    function generateSuggestion(temp, rain, code) {

        if ([95, 96, 99].includes(code)) {

            return "⛈️ Thunderstorms are reported. " +
                "Avoid exposed outdoor areas and " +
                "check official weather warnings.";

        }

        if (temp >= 40) {

            return "🥵 Very hot weather. Avoid strenuous " +
                "outdoor activities during midday. " +
                "Stay hydrated and prefer indoor attractions.";

        }

        if (rain >= 70) {

            return "🌧️ High probability of rain today. " +
                "Carry an umbrella or raincoat and " +
                "consider indoor sightseeing.";

        }

        if (temp >= 35) {

            return "☀️ Hot weather conditions. " +
                "Carry drinking water, sunscreen and " +
                "light clothing. Prefer morning sightseeing.";

        }

        if (temp <= 10) {

            return "🧥 Cold weather conditions. " +
                "Carry warm clothes and check local " +
                "conditions before outdoor activities.";

        }

        if ([45, 48].includes(code)) {

            return "🌫️ Foggy conditions may reduce visibility. " +
                "Travel carefully and allow extra travel time.";

        }

        if ([51, 53, 55, 56, 57, 61, 63, 65,
             66, 67, 80, 81, 82].includes(code)) {

            return "☔ Rain is reported. Carry rain protection " +
                "and consider indoor attractions.";

        }

        if (rain >= 40) {

            return "🌦️ Rain is possible today. " +
                "Carry an umbrella and keep your " +
                "travel schedule flexible.";

        }

        return "🌤️ Conditions may be suitable for sightseeing. " +
            "Carry water, wear comfortable clothing and " +
            "check local weather alerts before travelling.";

    }


    // Display text safely

    function setText(id, value) {

        document.getElementById(id).textContent = value;

    }


    // Format numeric weather values

    function displayValue(value, unit) {

        return value === null || value === undefined
            ? "--"
            : value + unit;

    }


    // Fetch weather from Open-Meteo API

    async function getWeather() {

        const select =
            document.getElementById("destination");

        const option =
            select.options[select.selectedIndex];

        const loading =
            document.getElementById("loading");

        const error =
            document.getElementById("errorMessage");

        const results =
            document.getElementById("weatherResults");

        const button =
            document.getElementById("weatherButton");

        error.classList.add("hidden");
        results.classList.add("hidden");

        if (!select.value) {

            error.textContent =
                "Please select a tourist destination.";

            error.classList.remove("hidden");

            return;

        }

        const latitude = option.dataset.lat;
        const longitude = option.dataset.lon;
        const name = option.dataset.name;
        const state = option.dataset.state;

        loading.classList.remove("hidden");

        button.disabled = true;
        select.disabled = true;

        try {

            const params = new URLSearchParams({

                latitude: latitude,

                longitude: longitude,

                current:
                    "temperature_2m," +
                    "relative_humidity_2m," +
                    "apparent_temperature," +
                    "weather_code," +
                    "wind_speed_10m",

                daily:
                    "weather_code," +
                    "temperature_2m_max," +
                    "temperature_2m_min," +
                    "sunrise," +
                    "sunset," +
                    "precipitation_probability_max",

                timezone: "Asia/Kolkata",

                forecast_days: "7"

            });

            const url =
                "https://api.open-meteo.com/v1/forecast?"
                + params.toString();

            const response = await fetch(url);

            if (!response.ok) {

                throw new Error(
                    "Weather service unavailable."
                );

            }

            const data = await response.json();

            if (!data.current || !data.daily) {

                throw new Error(
                    "Weather data is unavailable."
                );

            }

            const current = data.current;
            const daily = data.daily;

            const weather =
                getWeatherInfo(current.weather_code);

            // Current weather

            setText(
                "locationName",
                name + " - " + state
            );

            setText("currentIcon", weather[0]);

            setText(
                "temperature",
                displayValue(current.temperature_2m, "°C")
            );

            setText("condition", weather[1]);

            setText(
                "updatedTime",
                "Weather data time: " +
                formatTime(current.time) + " IST"
            );

            setText(
                "feelsLike",
                displayValue(
                    current.apparent_temperature,
                    "°C"
                )
            );

            setText(
                "humidity",
                displayValue(
                    current.relative_humidity_2m,
                    "%"
                )
            );

            setText(
                "windSpeed",
                displayValue(
                    current.wind_speed_10m,
                    " km/h"
                )
            );

            setText(
                "rainChance",
                displayValue(
                    daily.precipitation_probability_max[0],
                    "%"
                )
            );

            setText(
                "sunrise",
                formatTime(daily.sunrise[0])
            );

            setText(
                "sunset",
                formatTime(daily.sunset[0])
            );


            // Seven-day forecast

            const forecast =
                document.getElementById("forecast");

            forecast.replaceChildren();

            for (let i = 0; i < daily.time.length; i++) {

                const info =
                    getWeatherInfo(daily.weather_code[i]);

                const card =
                    document.createElement("div");

                card.className = "forecast-card";

                const title =
                    document.createElement("h3");

                title.textContent =
                    i === 0
                    ? "Today"
                    : formatDate(daily.time[i]);

                const icon =
                    document.createElement("div");

                icon.className = "forecast-icon";
                icon.textContent = info[0];

                const description =
                    document.createElement("p");

                description.textContent = info[1];

                const max =
                    document.createElement("p");

                max.className = "max-temp";

                max.textContent =
                    "Max: " +
                    displayValue(
                        daily.temperature_2m_max[i],
                        "°C"
                    );

                const min =
                    document.createElement("p");

                min.className = "min-temp";

                min.textContent =
                    "Min: " +
                    displayValue(
                        daily.temperature_2m_min[i],
                        "°C"
                    );

                const rain =
                    document.createElement("p");

                rain.textContent =
                    "💧 " +
                    displayValue(
                        daily.precipitation_probability_max[i],
                        "%"
                    );

                card.append(
                    title,
                    icon,
                    description,
                    max,
                    min,
                    rain
                );

                forecast.appendChild(card);

            }


            // Weather-based travel suggestions

            setText(

                "travelSuggestion",

                generateSuggestion(

                    current.temperature_2m,

                    daily.precipitation_probability_max[0],

                    current.weather_code

                )

            );

            results.classList.remove("hidden");

        } catch (err) {

            error.textContent =
                "Unable to load weather information. " +
                "Please check your internet connection " +
                "and try again.";

            error.classList.remove("hidden");

            console.error(err);

        } finally {

            loading.classList.add("hidden");

            button.disabled = false;
            select.disabled = false;

        }

    }


    // Automatically load a preselected destination

    window.addEventListener("DOMContentLoaded", function() {

        if (document.getElementById("destination").value) {

            getWeather();

        }

    });

</script>

</body>

</html>