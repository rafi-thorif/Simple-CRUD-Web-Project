<?php
session_start(); // 1. Mulai sesi

// 2. Hapus semua variabel sesi
$_SESSION = array(); 

// 3. Hancurkan sesi di sisi server
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy(); 

// 4. Arahkan ke halaman login atau utama
header("Location: login.php");
exit();
?>