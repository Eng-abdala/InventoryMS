
<?php

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /InventoryMS/auth/login.php");
    exit();
}

// Check session expiration (5 minutes)
if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 300) {

    session_unset();
    session_destroy();

    header("Location: /InventoryMS/auth/login.php?expired=1");
    exit();
}

// Update last activity time
$_SESSION['last_activity'] = time();

?>
