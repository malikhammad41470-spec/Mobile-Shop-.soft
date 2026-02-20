<?php
session_start();

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "mobile_shop_db";

$conn = mysqli_connect($servername, $username, $password, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Function to check if user is logged in
function checkLogin()
{
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

// Notification Helper
function add_notification($message, $type = 'info')
{
    global $conn;
    $message = mysqli_real_escape_string($conn, $message);
    $type = mysqli_real_escape_string($conn, $type);
    mysqli_query($conn, "INSERT INTO notifications (message, type, created_at) VALUES ('$message', '$type', NOW())");
}

// Function to check if user has a specific permission
function hasPermission($permission_slug)
{
    // SECURITY FALLBACK: If user is logged in but permissions are not loaded (legacy session), ALLOW ACCESS.
    if (isset($_SESSION['user_id']) && !isset($_SESSION['permissions'])) {
        return true;
    }

    // If permissions are not loaded (and not logged in or otherwise), default to false
    if (!isset($_SESSION['permissions'])) {
        return false;
    }
    return in_array($permission_slug, $_SESSION['permissions']);
}

// Function to enforce permission or die
function requirePermission($permission_slug)
{
    if (!hasPermission($permission_slug)) {
        echo "<div style='padding: 2rem; text-align: center; color: #ef4444; font-family: sans-serif;'>
                <h1>Access Denied</h1>
                <p>You do not have permission to view this page.</p>
                <a href='index.php'>Return to Dashboard</a>
              </div>";
        exit();
    }
}
?>