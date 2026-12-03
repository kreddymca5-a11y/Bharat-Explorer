
<?php
header("Content-Type: text/html; charset=UTF-8");
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Learn about Bharat Explorer, an independent academic tourism and travel planning application.">

    <meta name="theme-color" content="#173b63">

    <title>About Us - Bharat Explorer</title>

    <link rel="icon"
          type="image/png"
          href="icons/icon-192.png">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            color: #334155;
            line-height: 1.7;
        }

        header {
            background: #173b63;
            color: white;
            padding: 35px 20px;
            text-align: center;
        }

        header img {
            width: 85px;
            height: 85px;
            border-radius: 18px;
        }

        header h1 {
            margin: 12px 0 5px;
            font-size: 32px;
        }

        header p {
            margin: 0;
            color: #e2e8f0;
        }

        nav {
            background: white;
            padding: 15px;
            text-align: center;
            border-bottom: 1px solid #e2e8f0;
        }

        nav a {
            display: inline-block;
            color: #173b63;
            text-decoration: none;
            font-weight: bold;
            margin: 5px 12px;
        }

        nav a:hover {
            text-decoration: underline;
        }

        .container {
            max-width: 1050px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .section {
            background: white;
            padding: 28px;
            margin-bottom: 22px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.07);
        }

        h2 {
            color: #173b63;
            margin-top: 0;
        }

        .features {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
        }

        .feature {
            background: #f2f5f9;
            border-radius: 10px;
            padding: 18px;
            border-left: 4px solid #1769aa;
        }

        .feature h3 {
            color: #173b63;
            margin: 0 0 8px;
            font-size: 17px;
        }

        .feature p {
            margin: 0;
            font-size: 14px;
        }

        .notice {
            background: #fff8e7;
            border-left: 4px solid #d97706;
            padding: 20px;
            border-radius: 8px;
            margin-top: 15px;
        }

        .notice strong {
            color: #92400e;
        }

        .button {
            display: inline-block;
            background: #173b63;
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
        }

        .button:hover {
            background: #12558b;
        }

        a:focus-visible {
            outline: 3px solid #f58220;
            outline-offset: 4px;
        }

        footer {
            background: #173b63;
            color: white;
            padding: 25px 15px;
            text-align: center;
        }

        footer p {
            margin: 5px 0;
        }

        @media (max-width: 600px) {

            header h1 {
                font-size: 26px;
            }

            .container {
                margin: 20px auto;
                padding: 0 12px;
            }

            .section {
                padding: 20px;
            }

        }

    </style>

</head>

<body>

<header>

    <img src="icons/icon-192.png"
         alt="Bharat Explorer logo">

    <h1>About Bharat Explorer</h1>

    <p>Smart Tourism and Travel Planning System</p>

</header>

<nav aria-label="Main navigation">
    <a href="index.php">Home</a>
    <a href="about.php" aria-current="page">About Us</a>
    <a href="privacy_policy.php">Privacy Policy</a>
    <a href="terms_conditions.php">Terms and Conditions</a>
    <a href="contact.php">Contact Us</a>
    <a href="login.php">Login</a>
    <a href="register.php">Create Account</a>
</nav>

<main class="container">

    <section class="section">

        <h2>Who We Are</h2>

        <p>
            Bharat Explorer is an independent academic
            software project designed to help users
            discover tourist destinations across India
            and organize their travel plans.
        </p>

        <p>
            The application brings destination information,
            travel recommendations, itinerary generation,
            budget planning and weather information
            together in one platform.
        </p>

    </section>

    <section class="section">

        <h2>Our Objective</h2>

        <p>
            Our objective is to simplify travel planning
            through accessible technology, structured
            tourism information and intelligent
            decision-support tools.
        </p>

        <p>
            Bharat Explorer demonstrates how modern
            web technologies and rule-based recommendation
            algorithms can support tourism and travel
            planning.
        </p>

    </section>

    <section class="section">

        <h2>Our Features</h2>

        <div class="features">

            <article class="feature">

                <h3>Explore Destinations</h3>

                <p>
                    Discover tourist attractions,
                    historical places, beaches,
                    temples and natural destinations.
                </p>

            </article>

            <article class="feature">

                <h3>Smart Recommendations</h3>

                <p>
                    Receive rule-based destination
                    suggestions based on budget,
                    travel duration and interests.
                </p>

            </article>

            <article class="feature">

                <h3>Intelligent Itineraries</h3>

                <p>
                    Generate structured daily travel
                    plans using available destination
                    and activity information.
                </p>

            </article>

            <article class="feature">

                <h3>Budget and Expense Planning</h3>

                <p>
                    Estimate travel expenses and
                    organize trip budgets.
                </p>

            </article>

            <article class="feature">

                <h3>Weather Recommendations</h3>

                <p>
                    View weather information and
                    weather-aware travel suggestions
                    using Open-Meteo data.
                </p>

            </article>

            <article class="feature">

                <h3>Interactive Maps</h3>

                <p>
                    Explore destination locations
                    using interactive mapping tools.
                </p>

            </article>

            <article class="feature">

                <h3>Travel Management</h3>

                <p>
                    Manage saved destinations,
                    itineraries, trip records and
                    personal travel expenses.
                </p>

            </article>

            <article class="feature">

                <h3>Progressive Web Application</h3>

                <p>
                    Install Bharat Explorer on
                    compatible browsers and devices
                    using optional browser installation.
                </p>

            </article>

        </div>

    </section>

    <section class="section">

        <h2>Technology Used</h2>

        <ul>

            <li>HTML5 and CSS3</li>

            <li>JavaScript</li>

            <li>PHP and PDO</li>

            <li>MySQL Database</li>

            <li>Leaflet and OpenStreetMap</li>

            <li>Open-Meteo Weather API</li>

            <li>Chart.js</li>

            <li>Progressive Web Application technology</li>

            <li>Rule-based recommendation algorithms</li>

        </ul>

    </section>

    <section class="section">

        <h2>Important Information</h2>

        <div class="notice">

            <strong>Independent Academic Project</strong>

            <p>
                Bharat Explorer is not an official
                Government of India website and is
                not affiliated with any government
                tourism department.
            </p>

            <p>
                Hotel listings, travel costs and activity
                estimates may contain demonstration
                or sample information.
            </p>

            <p>
                Booking records created within this
                application are for demonstration and
                travel planning purposes. They do not
                constitute confirmed reservations with
                hotels or travel providers.
            </p>

            <p>
                The application does not process
                online travel payments.
            </p>

            <p>
                Recommendations and weather information
                are provided for general planning.
                Users should independently verify prices,
                availability, local conditions and
                official travel advisories.
            </p>

            <p>
                Application installation is optional.
                Users can access Bharat Explorer directly
                through a compatible web browser without
                installing the application.
            </p>

        </div>

    </section>

    <section class="section">

        <h2>Explore Bharat Explorer</h2>

        <p>
            Discover India and organize your next
            travel experience using our planning tools.
        </p>

        <a href="index.php" class="button">

            Return to Home

        </a>

    </section>

</main>

<footer>

    <p>
        &copy; <?= date("Y") ?> Bharat Explorer
    </p>

    <p>
        Independent Academic Tourism Project
    </p>

</footer>

</body>

</html>
