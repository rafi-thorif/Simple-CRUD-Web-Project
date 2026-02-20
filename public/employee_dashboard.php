<?php
session_start();
require_once '/var/www/app/config.php';

// PENTING: GUARDRAIL KEAMANAN
// Hanya izinkan Admin dan Employee yang mengakses
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'employee'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];
$role = $_SESSION['role'];

// LOGIKA Sederhana: Hanya menghitung item menu dan kategori
$total_categories = 0;
$total_menu_items = 0;

try {
    $stmt = $pdo->query("SELECT COUNT(id) AS total FROM categories");
    $total_categories = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(id) AS total FROM menu_items");
    $total_menu_items = $stmt->fetchColumn();

} catch (PDOException $e) {
    error_log("Error fetching dashboard summary: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pegawai - Komori Brew</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,300;0,400;0,700;1,700&display=swap"
      rel="stylesheet"
    />

    <!-- Feather Icons -->
    <script src="https://unpkg.com/feather-icons"></script>

    <!-- My Style -->
    <link rel="stylesheet" href="css/style.css" />
    <link rel="stylesheet" href="css/navbar.css" />
    <link rel="stylesheet" href="css/employee_dashboard.css" />
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <a href="employee_dashboard.php" class="navbar-logo">
            <span class="komori">Komori</span> <span class="brew">Brew</span>
        </a>
        <div class="nav-links">
            <a href="categories.php" class="dash">📦 Kategori</a>
            <a href="menu_items.php" class="dash">☕ Menu</a>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <div class="container">
        <h1>Dashboard Pegawai Komori Brew</h1>
        
        <div class="welcome-info">
            <p>Selamat datang, <b><?= htmlspecialchars($username) ?></b>.</p>
            <p>Anda login sebagai role: <b><?= htmlspecialchars($role) ?></b></p>
        </div>
        
        <h2>☕ Operasional Toko:</h2>
        <div class="nav-menu">
            <a href="categories.php">📦 Kelola Kategori Menu</a>
            <a href="menu_items.php">☕ Kelola Menu Item</a>
        </div>
    </div>
    
    <footer>
        <p>&copy; <?php echo date("Y"); ?> Komori Brew.</p>
    </footer>
</body>
</html>