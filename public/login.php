<?php
session_start();
require_once '/var/www/app/config.php'; 

if (isset($_SESSION['username']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin_dashboard.php');
    } elseif ($_SESSION['role'] === 'employee') {
        header('Location: employee_dashboard.php');
    } else {
        // Jika role tidak dikenali, arahkan ke halaman utama publik
        header('Location: index.php');
    }
    exit();
}

$username_err = $password_err = $login_err = "";
$username = $password = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (empty(trim($_POST["username"]))) {
        $username_err = "Masukkan username.";
    } else {
        $username = trim($_POST["username"]);
    }

    if (empty(trim($_POST["password"]))) {
        $password_err = "Masukkan kata sandi.";
    } else {
        $password = trim($_POST["password"]);
    }

    if (empty($username_err) && empty($password_err)) {
        try {
            $sql = "SELECT id, password, role FROM users WHERE username = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && $password === $user['password']) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $username;
                $_SESSION['role'] = $user['role'];
                if ($_SESSION['role'] === 'admin') {
                    header('Location: admin_dashboard.php');
                } elseif ($_SESSION['role'] === 'employee') {
                    // Arahkan ke dashboard pegawai
                    header('Location: employee_dashboard.php'); 
                } else {
                    // Default jika ada role yang tidak dikenal
                    header('Location: index.php');
                }
                exit();
            } else {
                $login_err = "Username atau kata sandi salah.";
            }
        } catch (PDOException $e) {
            $login_err = "Terjadi kesalahan sistem saat mencoba login.";
            error_log($e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Halaman Login</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,300;0,400;0,700;1,700&display=swap"
      rel="stylesheet"
    />

    <script src="https://unpkg.com/feather-icons"></script>
    <link rel="stylesheet" href="css/style.css" />
    <link rel="stylesheet" href="css/login.css" />
</head>
<body>
    <div class="login-container">
        <h2>Login</h2>

        <?php if (!empty($login_err)): ?>
            <div class="error-message"><?php echo htmlspecialchars($login_err); ?></div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div>
                <label>Username</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>">
                <span><?php echo htmlspecialchars($username_err); ?></span>
            </div>    
            <div>
                <label>Password</label>
                <input type="password" name="password">
                <span><?php echo htmlspecialchars($password_err); ?></span>
            </div>
            <div>
                <input type="submit" value="Login">
            </div>
            <br>
        </form>
    </div>
</body>
</html>
