<?php

declare(strict_types=1);

// Allow execution only through the command line
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../php/db_connection.php';

try {

    // Check whether an admin already exists
    $stmt = $conn->query("SELECT COUNT(*) FROM admins");

    if ((int) $stmt->fetchColumn() > 0) {
        exit("An admin account already exists.\n");
    }

    echo "====================================\n";
    echo " Bharat Explorer - Initial Admin\n";
    echo "====================================\n\n";

    echo "Enter admin name: ";
    $name = trim((string) fgets(STDIN));

    echo "Enter admin email: ";
    $email = trim((string) fgets(STDIN));

    echo "Enter admin password: ";
    $password = rtrim((string) fgets(STDIN), "\r\n");

    // Validate name
    if ($name === '' || strlen($name) > 100) {
        exit("Invalid admin name.\n");
    }

    // Validate email
    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 150
    ) {
        exit("Invalid email address.\n");
    }

    // Validate password
    if (
        strlen($password) < 12 ||
        strlen($password) > 72
    ) {
        exit("Password must contain 12 to 72 bytes.\n");
    }

    echo "Confirm admin password: ";
    $confirmPassword = rtrim(
        (string) fgets(STDIN),
        "\r\n"
    );

    if ($password !== $confirmPassword) {
        exit("Passwords do not match.\n");
    }

    // Securely hash the password
    $hashedPassword = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Insert initial admin
    $stmt = $conn->prepare(
        "INSERT INTO admins (name, email, password)
         SELECT :name, :email, :password
         WHERE NOT EXISTS (
             SELECT 1 FROM admins
         )"
    );

    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':password' => $hashedPassword
    ]);

    if ($stmt->rowCount() !== 1) {
        exit("Admin creation was not completed.\n");
    }

    echo "\nAdmin account created successfully!\n";
    echo "You can now log in to the admin panel.\n";

} catch (Throwable $e) {

    exit(
        "Admin setup failed. Check your database configuration.\n"
    );
}