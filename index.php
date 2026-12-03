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

    <link rel="manifest" href="manifest.webmanifest" crossorigin="use-credentials">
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
    <link rel="stylesheet" href="css/pwa.css">
    <link rel="apple-touch-icon" href="icons/icon-192.png">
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
        <!-- Bharat Explorer PWA Panel -->
    <section
        id="pwaPanel"
        class="pwa-panel"
        aria-labelledby="pwaHeading"
        hidden>

        <h3 id="pwaHeading">Bharat Explorer App</h3>

        <p
            id="pwaStatus"
            class="pwa-status"
            role="status"
            aria-live="polite">
            Checking application availability...
        </p>

        <div class="pwa-actions">

            <button
                type="button"
                id="pwaInstallButton"
                class="pwa-button"
                hidden>
                Install Bharat Explorer
            </button>

            <button
                type="button"
                id="pwaUpdateButton"
                class="pwa-button pwa-update-button"
                hidden>
                Update Application
            </button>

        </div>

        <details id="pwaInstallHelp" class="pwa-help" hidden>

            <summary>How to install Bharat Explorer</summary>

            <p>
                <strong>Android:</strong>
                Open the browser menu and look for
                Install app or Add to Home screen.
            </p>

            <p>
                <strong>iPhone or iPad:</strong>
                Open Safari, select Share and then
                Add to Home Screen.
            </p>

            <p>
                <strong>Desktop:</strong>
                Look for the installation icon in the
                address bar or the browser menu.
            </p>

            <p>
                Installation availability depends on your
                browser and device. Travel information and
                account features require a server connection.
            </p>

        </details>

    </section>
</main>

    <script src="js/pwa.js" defer></script>

</body>
</html>