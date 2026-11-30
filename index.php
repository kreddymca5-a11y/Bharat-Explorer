<?php
session_start();

// Send users who are already logged in to their dashboard.
if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Bharat Explorer</title>

    <link rel="manifest" href="manifest.webmanifest">
    <meta name="theme-color" content="#173b63">
    <link rel="icon" type="image/png" href="icons/icon-192.png">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: Arial, sans-serif;
            background: #f2f5f9;
            color: #173b63;
        }

        .welcome {
            width: 100%;
            max-width: 440px;
            padding: 36px 24px;
            text-align: center;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        .logo {
            width: 110px;
            height: 110px;
            border-radius: 24px;
        }

        h1 {
            margin: 20px 0 10px;
            font-size: clamp(28px, 7vw, 36px);
        }

        p {
            color: #526477;
            line-height: 1.6;
            margin-bottom: 28px;
        }

        .button {
            display: block;
            padding: 14px;
            margin-top: 12px;
            border: 2px solid #173b63;
            border-radius: 8px;
            font-weight: bold;
            text-decoration: none;
        }

        .primary {
            background: #173b63;
            color: white;
        }

        .secondary {
            background: white;
            color: #173b63;
        }

        .button:hover {
            opacity: 0.85;
        }

        .button:focus-visible {
            outline: 3px solid #f58220;
            outline-offset: 3px;
        }
    </style>
</head>
<body>

    <main class="welcome">
        <img
            src="icons/icon-192.png"
            alt="Bharat Explorer logo"
            class="logo"
        >

        <h1>Bharat Explorer</h1>

        <p>
            Discover destinations across India, plan your trips,
            and keep your travel bookings in one place.
        </p>

        <a href="login.php" class="button primary">Login</a>

        <a href="register.php" class="button secondary">
            Create Account
        </a>
    </main>

    <!-- Register the Bharat Explorer service worker. -->
    <script>
        if ("serviceWorker" in navigator) {
            window.addEventListener("load", () => {
                navigator.serviceWorker
                    .register("./service-worker.js")
                    .catch((error) => {
                        console.error(
                            "Service worker registration failed:",
                            error
                        );
                    });
            });
        }
    </script>

</body>
</html>