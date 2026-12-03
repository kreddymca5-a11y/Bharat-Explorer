<?php

// Bharat Explorer
// Database configuration template

try {

    // Read database configuration from environment variables
    $host = getenv('DB_HOST');
    $port = getenv('DB_PORT');
    $dbname = getenv('DB_NAME');
    $username = getenv('DB_USER');
    $password = getenv('DB_PASSWORD');

    // Default database port
    if ($port === false || $port === '') {
        $port = '3306';
    }

    // Validate required database configuration
    if (
        $host === false || $host === '' ||
        $dbname === false || $dbname === '' ||
        $username === false || $username === '' ||
        $password === false || $password === ''
    ) {
        throw new RuntimeException(
            'Required database configuration is missing.'
        );
    }

    // Create database connection
    $dsn = "mysql:host={$host};port={$port};"
         . "dbname={$dbname};charset=utf8mb4";

    $conn = new PDO(
        $dsn,
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException | RuntimeException $e) {

    // Log the failure without exposing credentials
    error_log('Bharat Explorer: Database connection failed.');

    // Return an appropriate HTTP status
    http_response_code(500);

    exit(
        'The service is temporarily unavailable. '
        . 'Please try again later.'
    );
}
