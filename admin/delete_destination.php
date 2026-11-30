<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

http_response_code(403);
exit("Destination deletion is temporarily disabled.");