<?php
declare(strict_types=1);

header("Content-Type: text/html; charset=UTF-8");

$support_email = "bharatexplorer.project@gmail.com";
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <meta name="description"
          content="Contact Bharat Explorer for support, feedback, privacy requests and travel planning application enquiries.">

    <meta name="theme-color" content="#173b63">

    <title>Contact Us - Bharat Explorer</title>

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
            line-height: 1.8;
        }

        header {
            background: #173b63;
            color: white;
            padding: 35px 20px;
            text-align: center;
        }

        header h1 {
            margin: 0 0 10px;
        }

        header p {
            margin: 0;
        }

        nav {
            background: white;
            padding: 15px;
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 20px;
            border-bottom: 1px solid #e2e8f0;
        }

        nav a {
            color: #173b63;
            font-weight: bold;
            text-decoration: none;
        }

        nav a:hover {
            text-decoration: underline;
        }

        nav a[aria-current="page"] {
            text-decoration: underline;
        }

        main {
            width: 92%;
            max-width: 1050px;
            margin: 30px auto;
        }

        .card {
            background: white;
            padding: 30px;
            margin-bottom: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        h2 {
            color: #173b63;
            margin-top: 0;
        }

        h3 {
            color: #173b63;
            margin-top: 0;
        }

        .contact-email {
            font-size: 18px;
            font-weight: bold;
            color: #1769aa;
            overflow-wrap: anywhere;
        }

        .contact-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(230px, 1fr));
            gap: 20px;
        }

        .contact-item {
            background: #f2f5f9;
            padding: 22px;
            border-radius: 10px;
            border-left: 4px solid #1769aa;
        }

        .contact-item p {
            margin-bottom: 0;
        }

        .notice {
            padding: 20px;
            background: #fff8e7;
            border-left: 4px solid #d97706;
            border-radius: 8px;
        }

        .notice h3 {
            color: #92400e;
        }

        .button {
            display: inline-block;
            margin-top: 15px;
            padding: 12px 24px;
            background: #173b63;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
        }

        .button:hover {
            background: #1769aa;
        }

        a {
            color: #1769aa;
        }

        a:focus-visible {
            outline: 3px solid #1769aa;
            outline-offset: 4px;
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

            header h1 {
                font-size: 26px;
            }

            .card {
                padding: 20px;
            }

            nav {
                gap: 12px;
                font-size: 14px;
            }

            .contact-email {
                font-size: 16px;
            }

            .contact-grid {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>

<body>

<header>

    <h1>Contact Us</h1>

    <p>Bharat Explorer - Smart Tourism &amp; Travel Planner</p>

</header>

<nav aria-label="Main navigation">
    <a href="index.php">Home</a>
    <a href="about.php">About Us</a>
    <a href="privacy_policy.php">Privacy Policy</a>
    <a href="terms_conditions.php">Terms and Conditions</a>
    <a href="contact.php" aria-current="page">Contact Us</a>
    <a href="login.php">Login</a>
    <a href="register.php">Create Account</a>
</nav>

<main>

    <section class="card">

        <h2>Get in Touch</h2>

        <p>
            Welcome to Bharat Explorer support.
            If you have questions, suggestions or problems
            while using our application, you can contact
            the project administrator using the email
            address provided below.
        </p>

        <h3>Support Email</h3>

        <p>

            <a class="contact-email"
               href="mailto:<?= htmlspecialchars(
                   $support_email,
                   ENT_QUOTES,
                   'UTF-8'
               ) ?>">

                <?= htmlspecialchars(
                    $support_email,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </a>

        </p>

        <a class="button"
           href="mailto:<?= htmlspecialchars(
               $support_email,
               ENT_QUOTES,
               'UTF-8'
           ) ?>?subject=Bharat%20Explorer%20Support">

            Send Email

        </a>

        <p>
            You can also copy the email address and
            send a message using your preferred email service.
        </p>

    </section>

    <section class="card">

        <h2>How Can We Help You?</h2>

        <div class="contact-grid">

            <article class="contact-item">

                <h3>Technical Support</h3>

                <p>
                    Report website errors, login problems,
                    installation issues or application bugs.
                </p>

            </article>

            <article class="contact-item">

                <h3>Account Assistance</h3>

                <p>
                    Request assistance with account settings
                    or account-related problems.
                </p>

            </article>

            <article class="contact-item">

                <h3>Privacy Requests</h3>

                <p>
                    Submit questions or requests regarding
                    personal information, data correction
                    or account deletion.
                </p>

            </article>

            <article class="contact-item">

                <h3>Feedback and Suggestions</h3>

                <p>
                    Share ideas and suggestions to help
                    improve Bharat Explorer.
                </p>

            </article>

            <article class="contact-item">

                <h3>Tourism Information</h3>

                <p>
                    Report incorrect destination information,
                    sample prices or outdated travel content.
                </p>

            </article>

            <article class="contact-item">

                <h3>Copyright Enquiries</h3>

                <p>
                    Contact the administrator regarding
                    photographs, content ownership
                    or intellectual property concerns.
                </p>

            </article>

        </div>

    </section>

    <section class="card">

        <h2>Information to Include</h2>

        <p>
            When contacting support, please provide:
        </p>

        <ul>

            <li>A clear subject for your enquiry.</li>

            <li>A description of the problem or request.</li>

            <li>The affected application page, if applicable.</li>

            <li>
                Relevant screenshots with sensitive
                information removed, if necessary.
            </li>

        </ul>

        <div class="notice">

            <h3>Important Security Notice</h3>

            <p>
                Never send your password, one-time password
                (OTP), banking information, payment card
                details or other confidential credentials
                through email.
            </p>

            <p>
                Bharat Explorer does not process online
                payments or confirmed commercial reservations.
            </p>

        </div>

    </section>

    <section class="card">

        <h2>About This Project</h2>

        <p>
            Bharat Explorer is an independent academic
            tourism and travel planning project.
        </p>

        <p>
            It is not an official government tourism
            website, travel agency or emergency service.
        </p>

        <p>
            Support is provided on a best-effort basis.
            Immediate responses and continuous support
            availability are not guaranteed.
        </p>

        <p>
            Official project website:
            <a href="https://bharatexplorer.page.gd/">
                bharatexplorer.page.gd
            </a>
        </p>

        <a href="index.php" class="button">
            Back to Home
        </a>

    </section>

</main>

<footer>

    <p>
        &copy; <?= date("Y") ?> Bharat Explorer.
        Independent Academic Tourism Project.
    </p>

    <p>

        <a href="about.php">About Us</a>

        |

        <a href="privacy_policy.php">Privacy Policy</a>

        |

        <a href="terms_conditions.php">Terms and Conditions</a>

    </p>

</footer>

</body>

</html>