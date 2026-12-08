<?php
require_once __DIR__ . '/session_security.php';
startBharatSession();

require_once __DIR__ . '/db_connection.php';

function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

try {
    $sql = "SELECT
                h.id,
                h.hotel_name,
                h.location,
                h.price_per_night,
                h.description,
                h.image,
                d.name AS destination_name
            FROM hotels h
            INNER JOIN destinations d
                ON h.destination_id = d.id
            WHERE d.is_active = 1
            ORDER BY h.id DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute();

    $hotels = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Unable to load hotels: " . $e->getMessage());
    http_response_code(500);
    exit("Unable to load hotels. Please try again later.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>Hotels - Bharat Explorer</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f2f5f9;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 20px;
            background: #173b63;
            color: #ffffff;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            border-radius: 8px;
            transition: background 0.2s;
        }

        .back-button:hover {
            background: #12558b;
            color: #ffffff;
        }

        .back-button:focus-visible {
            outline: 3px solid #1769aa;
            outline-offset: 4px;
        }

        @media (max-width: 576px) {

            .back-button {
                width: 100%;
            }

        }

        @media (prefers-reduced-motion: reduce) {

            .back-button {
                transition: none;
            }

        }

    </style>

</head>

<body class="bg-light">

<main class="container py-5">

    <!-- Dashboard navigation -->
    <nav class="mb-4" aria-label="Page navigation">

        <a
            href="../dashboard.php"
            class="back-button"
        >
            <span aria-hidden="true">&larr;</span>
            Back to Dashboard
        </a>

    </nav>

    <h1 class="text-center mb-4">
        Explore Hotels in India
    </h1>

    <!-- Search and price filter -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3">

                <div class="col-md-6">
                    <label for="hotelSearch" class="form-label">
                        Search Hotels
                    </label>

                    <input
                        type="search"
                        id="hotelSearch"
                        class="form-control"
                        placeholder="Search hotel, destination or location"
                    >
                </div>

                <div class="col-md-4">
                    <label for="priceFilter" class="form-label">
                        Maximum Price Per Night
                    </label>

                    <select id="priceFilter" class="form-select">
                        <option value="">All Prices</option>
                        <option value="2000">Up to ₹2,000</option>
                        <option value="3000">Up to ₹3,000</option>
                        <option value="4000">Up to ₹4,000</option>
                        <option value="5000">Up to ₹5,000</option>
                    </select>
                </div>

                <div class="col-md-2 d-flex align-items-end">
                    <button
                        type="button"
                        id="resetButton"
                        class="btn btn-secondary w-100"
                    >
                        Reset
                    </button>
                </div>

            </div>
        </div>
    </div>

    <!-- Hotel cards -->
    <div class="row g-4" id="hotelContainer">

        <?php if (empty($hotels)): ?>

            <div class="col-12">
                <div class="alert alert-info text-center">
                    No hotels are currently available.
                </div>
            </div>

        <?php else: ?>

            <?php foreach ($hotels as $hotel): ?>

                <div
                    class="col-md-4 hotel-card"
                    data-name="<?= escapeHtml($hotel['hotel_name']) ?>"
                    data-destination="<?= escapeHtml($hotel['destination_name']) ?>"
                    data-location="<?= escapeHtml($hotel['location']) ?>"
                    data-price="<?= escapeHtml($hotel['price_per_night']) ?>"
                >
                    <article class="card h-100 shadow-sm">
                        <div class="card-body">

                            <h2 class="h5 card-title">
                                <?= escapeHtml($hotel['hotel_name']) ?>
                            </h2>

                            <p>
                                <strong>Destination:</strong>
                                <?= escapeHtml($hotel['destination_name']) ?>
                            </p>

                            <p>
                                <strong>Location:</strong>
                                <?= escapeHtml($hotel['location']) ?>
                            </p>

                            <p>
                                <strong>Price per night:</strong>
                                ₹<?= number_format(
                                    (float) $hotel['price_per_night'],
                                    2
                                ) ?>
                            </p>

                            <p class="mb-0">
                                <?= escapeHtml($hotel['description']) ?>
                            </p>

                        </div>
                    </article>
                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

    <!-- Displayed when filters hide every hotel -->
    <div
        id="noResults"
        class="alert alert-warning text-center mt-4 d-none"
        role="status"
        aria-live="polite"
    >
        No hotels match your search or price filter.
    </div>

</main>

<script>
"use strict";

const searchInput = document.getElementById("hotelSearch");
const priceFilter = document.getElementById("priceFilter");
const resetButton = document.getElementById("resetButton");
const noResults = document.getElementById("noResults");
const hotelCards = document.querySelectorAll(".hotel-card");

function filterHotels() {
    const search = searchInput.value.trim().toLowerCase();
    const maxPrice = priceFilter.value === ""
        ? null
        : Number(priceFilter.value);

    let visibleCount = 0;

    hotelCards.forEach((hotel) => {
        const name = (hotel.dataset.name || "").toLowerCase();
        const destination =
            (hotel.dataset.destination || "").toLowerCase();
        const location =
            (hotel.dataset.location || "").toLowerCase();

        const rawPrice = (hotel.dataset.price || "").trim();
        const price = rawPrice === "" ? NaN : Number(rawPrice);

        const matchesSearch =
            name.includes(search) ||
            destination.includes(search) ||
            location.includes(search);

        const matchesPrice =
            maxPrice === null ||
            (Number.isFinite(price) && price <= maxPrice);

        const showHotel = matchesSearch && matchesPrice;

        hotel.classList.toggle("d-none", !showHotel);

        if (showHotel) {
            visibleCount++;
        }
    });

    noResults.classList.toggle(
        "d-none",
        hotelCards.length === 0 || visibleCount > 0
    );
}

function resetFilters() {
    searchInput.value = "";
    priceFilter.value = "";
    filterHotels();
}

searchInput.addEventListener("input", filterHotels);
priceFilter.addEventListener("change", filterHotels);
resetButton.addEventListener("click", resetFilters);
</script>

</body>
</html>