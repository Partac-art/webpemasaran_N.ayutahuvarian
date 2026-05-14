<?php
// logout.php - Logout admin

// Start session
session_start();

// Hapus semua session variables
$_SESSION = array();

// Hapus session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hancurkan session
session_destroy();

// Hapus cookies
setcookie('admin_logged_in', '', time() - 3600, "/");
setcookie('admin_username', '', time() - 3600, "/");

// Redirect ke halaman login
header('Location: login.html?logout=1');
exit();
?>