<?php
session_start();
require_once '/var/www/app/config.php';

// PENGAMANAN: Hanya admin (role='admin') yang boleh mengakses halaman ini
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_dashboard.php");
    exit();
}

$create_error = "";
$update_error = "";
$delete_error = "";
$status_message = "";
$user_to_edit = null;
$current_user_id = $_SESSION['user_id']; // ID user yang sedang login

// Cek status sukses dari redirect
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'success_create') {
        $status_message = "Pengguna baru berhasil ditambahkan!";
    } elseif ($_GET['status'] === 'success_update') {
        $status_message = "Data pengguna berhasil diperbarui!";
    } elseif ($_GET['status'] === 'success_delete') {
        $status_message = "Pengguna berhasil dihapus!";
    }
}


// Z. LOGIKA CREATE USER (Menambahkan pengguna baru)

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'create') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = trim($_POST['role']);

    if (empty($username) || empty($password) || empty($role)) {
        $create_error = "Semua field (Username, Password, Role) wajib diisi.";
    } elseif (!in_array($role, ['admin', 'employee'])) {
        $create_error = "Role tidak valid.";
    } else {
        try {
            // Cek apakah username sudah ada
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetchColumn() > 0) {
                $create_error = "Username sudah terdaftar.";
            } else {
                $sql = "INSERT INTO users (username, password, role) VALUES (?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$username, $password, $role]);
                
                header("Location: users.php?status=success_create");
                exit();
            }
        } catch (PDOException $e) {
            error_log("Error creating user: " . $e->getMessage());
            $create_error = "Gagal menyimpan pengguna. Coba lagi.";
        }
    }
}


// Y. LOGIKA DELETE USER

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $user_id_to_delete = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if ($user_id_to_delete !== false) {
        if ($user_id_to_delete == $current_user_id) {
            $delete_error = "Anda tidak bisa menghapus akun Anda sendiri.";
        } else {
            try {
                $sql = "DELETE FROM users WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$user_id_to_delete]);
                
                header("Location: users.php?status=success_delete");
                exit();
            } catch (PDOException $e) {
                error_log("Error deleting user: " . $e->getMessage());
                $delete_error = "Gagal menghapus pengguna. Database error.";
            }
        }
    } else {
        $delete_error = "ID pengguna tidak valid.";
    }
}


// X. LOGIKA READ DATA UNTUK EDIT

if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $user_id_to_edit = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if ($user_id_to_edit !== false) {
        try {
            $stmt = $pdo->prepare("SELECT id, username, role FROM users WHERE id = ?");
            $stmt->execute([$user_id_to_edit]);
            $user_to_edit = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user_to_edit) {
                $update_error = "Pengguna tidak ditemukan.";
            }
        } catch (PDOException $e) {
            error_log("Error fetching user for edit: " . $e->getMessage());
            $update_error = "Gagal mengambil data pengguna untuk edit.";
        }
    }
}


// W. LOGIKA UPDATE USER

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'edit') {
    $user_id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
    $username = trim($_POST['username']);
    $role = trim($_POST['role']);
    $new_password = $_POST['new_password'] ?? '';

    if ($user_id === false || empty($username) || empty($role)) {
        $update_error = "ID, Username, dan Role wajib diisi.";
    } elseif (!in_array($role, ['admin', 'employee'])) {
        $update_error = "Role tidak valid.";
    } else {
        try {
            // Logika untuk UPDATE (Termasuk update password jika diisi)
            if (!empty($new_password)) {
                $sql = "UPDATE users SET username = ?, password = ?, role = ? WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$username, $new_password, $role, $user_id]);
                $success_msg = "dan password";
            } else {
                $sql = "UPDATE users SET username = ?, role = ? WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$username, $role, $user_id]);
                $success_msg = "";
            }

            header("Location: users.php?status=success_update");
            exit();

        } catch (PDOException $e) {
            error_log("Error updating user: " . $e->getMessage());
            $update_error = "Gagal memperbarui pengguna. Coba lagi.";
        }
    }
}


// A. LOGIKA READ ALL USERS (Menampilkan daftar di tabel)

$users = [];
try {
    $stmt = $pdo->query("SELECT id, username, role FROM users ORDER BY role, id DESC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching users list: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna - Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,300;0,400;0,700;1,700&display=swap" rel="stylesheet" />
    <script src="https://unpkg.com/feather-icons"></script>
    <link rel="stylesheet" href="css/style.css" />
    <link rel="stylesheet" href="css/navbar.css" />
    <link rel="stylesheet" href="css/users.css" />
</head>
<body>
    <nav class="navbar">
        <a href="admin_dashboard.php" class="navbar-logo">
            <span class="komori">Komori</span> <span class="brew">Brew</span>
        </a>
        <div class="nav-links">
            <a href="categories.php" class="dash">📦 Kategori</a>
            <a href="menu_items.php" class="dash">☕ Menu</a>
            <a href="users.php" class="dash">👤 Pengguna</a>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <div class="container">
        <h1>👤 Kelola Pengguna Admin & Pegawai</h1>
        
        <?php if (!empty($status_message)): ?>
            <div class="status-success"><?php echo $status_message; ?></div>
        <?php endif; ?>
        <?php if (!empty($create_error) || !empty($update_error) || !empty($delete_error)): ?>
            <div class="status-error"><?php echo $create_error . $update_error . $delete_error; ?></div>
        <?php endif; ?>

        <?php if (!isset($_GET['action']) || $_GET['action'] == 'create' && empty($user_to_edit)): ?>
            <div class="form-section">
                <h3>Tambah Pengguna Baru</h3>
                <form action="users.php" method="POST">
                    <input type="hidden" name="action" value="create" />
                    
                    <div class="form-group">
                        <label for="username">Username:</label>
                        <input type="text" id="username" name="username" required />
                    </div>

                    <div class="form-group">
                        <label for="password">Password:</label>
                        <input type="password" id="password" name="password" required />
                    </div>

                    <div class="form-group">
                        <label for="role">Role:</label>
                        <select id="role" name="role" required>
                            <option value="">Pilih Role</option>
                            <option value="admin">Admin</option>
                            <option value="employee">Pegawai</option>
                        </select>
                    </div>

                    <div class="form-buttons">
                        <button type="submit" class="btn-submit">Simpan Pengguna</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <?php if (isset($user_to_edit)): ?>
            <div class="form-section">
                <h3>Edit Pengguna: <?php echo htmlspecialchars($user_to_edit['username']); ?></h3>
                <form action="users.php" method="POST">
                    <input type="hidden" name="action" value="edit" />
                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($user_to_edit['id']); ?>" />
                    
                    <div class="form-group">
                        <label for="username">Username:</label>
                        <input type="text" id="username" name="username" required value="<?php echo htmlspecialchars($user_to_edit['username']); ?>" />
                    </div>

                    <div class="form-group">
                        <label for="new_password">Password Baru (Kosongkan jika tidak ingin diubah):</label>
                        <input type="password" id="new_password" name="new_password" placeholder="Masukkan password baru..." />
                    </div>

                    <div class="form-group">
                        <label for="role">Role:</label>
                        <select id="role" name="role" required>
                            <option value="admin" <?php echo ($user_to_edit['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                            <option value="employee" <?php echo ($user_to_edit['role'] == 'employee') ? 'selected' : ''; ?>>Pegawai</option>
                        </select>
                    </div>

                    <div class="form-buttons">
                        <button type="submit" class="btn-submit">Simpan Perubahan</button>
                        <a href="users.php" class="btn-cancel">Batal</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>


        <?php if (empty($user_to_edit)): // Hanya tampilkan tabel jika tidak sedang edit ?>
            <div class="table-section">
                <h2>Daftar Pengguna (Total: <?php echo count($users); ?>)</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="4" style="text-align: center;">Belum ada pengguna terdaftar selain Anda.</td></tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['id']); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($user['username']); ?>
                                        <?php if ($user['id'] == $current_user_id): ?>
                                            <span style="color: var(--primary-coffee); font-size: 0.8em;">(Anda)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($user['role'] == 'admin'): ?>
                                            <span class="admin-tag">ADMIN</span>
                                        <?php else: ?>
                                            <span class="employee-tag">PEGAWAI</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="action-buttons">
                                        <a href="users.php?action=edit&id=<?php echo htmlspecialchars($user['id']); ?>" class="btn-edit">Edit</a>
                                        <?php if ($user['id'] != $current_user_id): ?>
                                            <a href="users.php?action=delete&id=<?php echo htmlspecialchars($user['id']); ?>" class="btn-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?');">Hapus</a>
                                        <?php else: ?>
                                            <button class="btn-delete" disabled title="Tidak bisa menghapus akun sendiri">Hapus</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    
    <footer>
        <p>&copy; <?php echo date("Y"); ?> Komori Brew.</p>
    </footer>

    <script>
        feather.replace();
    </script>
</body>
</html>