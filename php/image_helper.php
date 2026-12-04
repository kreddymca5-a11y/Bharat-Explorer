<?php

declare(strict_types=1);

/* =========================================
   BHARAT EXPLORER
   REUSABLE IMAGE HELPER
========================================= */

function getDestinationImage(?string $filename): string
{
    $placeholder = 'assets/destination-placeholder.svg';

    // Handle missing or empty filenames
    if ($filename === null || trim($filename) === '') {
        return $placeholder;
    }

    $filename = trim($filename);

    // Reject unsafe filenames and unsupported extensions
    if (!preg_match(
        '/\A[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)\z/i',
        $filename
    )) {
        return $placeholder;
    }

    // Build the local image path
    $imagePath = dirname(__DIR__)
        . '/images/'
        . $filename;

    // Check whether the image exists and is readable
    if (
        !is_file($imagePath) ||
        !is_readable($imagePath)
    ) {
        return $placeholder;
    }

    // Return the valid image URL
    return 'images/' . rawurlencode($filename);
}