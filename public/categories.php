<?php
session_start();
require_once '/var/www/app/config.php'; //part penting, harus dipelajari

// Izinkan akses jika role adalah 'admin' ATAU 'employee'
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'employee'])) {
    header("Location: login.php");
    exit();
}

$create_error = ""; // Deklarasi variabel untuk pesan error CREATE
$status_message = "";

// Cek status sukses dari redirect
if (isset($_GET['status']) && $_GET['status'] === 'success_create') {
    $status_message = "Kategori berhasil ditambahkan!";
}

// 2. LOGIKA CREATE (Menambahkan data kategori baru)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'create') {
    $category_name = trim($_POST['name']);
    
    if (!empty($category_name)) {
        try {
            $sql = "INSERT INTO categories (name) VALUES (?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$category_name]);
            
            // Redirect untuk mencegah resubmission form
            header("Location: categories.php?status=success_create");
            exit();
            
        } catch (PDOException $e) {
            error_log("Error creating category: " . $e->getMessage());
            $create_error = "Gagal menyimpan kategori. Coba lagi.";
        }
    } else {
        $create_error = "Nama kategori tidak boleh kosong.";
    }
}

// 3. LOGIKA DELETE (Menghapus data kategori)
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $category_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if ($category_id !== false) {
        try {
            // Periksa apakah ada item menu yang menggunakan kategori ini

            $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM menu_items WHERE category_id = ?");
            $check_stmt->execute([$category_id]);
            if ($check_stmt->fetchColumn() > 0) {
                // Jika ada, kembalikan error
                $delete_error = "Gagal menghapus. Kategori ini masih digunakan oleh item menu.";
            } else {
                // Jika tidak ada, lanjutkan penghapusan
                $sql = "DELETE FROM categories WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$category_id]);
                
                header("Location: categories.php?status=success_delete");
                exit();
            }
        } catch (PDOException $e) {
            error_log("Error deleting category: " . $e->getMessage());
            $delete_error = "Gagal menghapus kategori dari database.";
        }
    } else {
        $delete_error = "ID Kategori tidak valid.";
    }
}

// 4. LOGIKA UPDATE (Mengubah data kategori)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'edit') {
    $category_id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
    $category_name = trim($_POST['name']);

    if ($category_id !== false && !empty($category_name)) {
        try {
            $sql = "UPDATE categories SET name = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$category_name, $category_id]);
            
            header("Location: categories.php?status=success_update");
            exit();
        } catch (PDOException $e) {
            error_log("Error updating category: " . $e->getMessage());
            $update_error = "Gagal memperbarui kategori.";
        }
    } else {
        $update_error = "ID atau Nama Kategori tidak valid.";
    }
}

// 5. LOGIKA Mengambil Data untuk Form EDIT (Hanya jika action=edit)
$category_to_edit = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $category_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($category_id !== false) {
        $stmt = $pdo->prepare("SELECT id, name FROM categories WHERE id = ?");
        $stmt->execute([$category_id]);
        $category_to_edit = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$category_to_edit) {
            // Jika ID tidak ditemukan, redirect
            header("Location: categories.php");
            exit();
        }
    }
}

// 6. LOGIKA READ (Mengambil data kategori)
$categories = [];
try {
    $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name DESC");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Penanganan error jika query gagal
    error_log("Error fetching categories: " . $e->getMessage());
    $error_message = "Gagal mengambil data kategori dari database.";
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori - Admin</title>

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
    <!-- <link rel="stylesheet" href="css/style.css" /> -->
    <link rel="stylesheet" href="css/style.css" />
    <link rel="stylesheet" href="css/navbar.css" />
    <link rel="stylesheet" href="css/categories.css" />
</head>
<body>
    <nav class="navbar">
        <a href="admin_dashboard.php" class="navbar-logo">
            <span class="komori">Komori</span> <span class="brew">Brew</span>
        </a>
        <div class="nav-links">
            <a href="admin_dashboard.php" class="dash">Dashboard</a>
            <a href="menu_items.php" class="dash">Menu</a>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <div class="container">
        <h1>📦 Kelola Kategori</h1>

        <div class="header-info">
            Selamat datang, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
            (<?php echo htmlspecialchars($_SESSION['role']); ?>)
        </div>

        <h2>Daftar Kategori</h2>

        <?php if (isset($_GET['status']) && $_GET['status'] === 'success_update'): ?>
            <div class="success-message">Kategori berhasil diperbarui!</div>
        <?php elseif (isset($_GET['status']) && $_GET['status'] === 'success_delete'): ?>
            <div class="success-message">Kategori berhasil dihapus!</div>
        <?php elseif (!empty($status_message)): ?>
            <div class="success-message"><?php echo htmlspecialchars($status_message); ?></div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <?php if (!empty($create_error) || !empty($delete_error) || !empty($update_error)): ?>
            <div class="error-message">
                <?php echo $create_error . $delete_error . $update_error; ?>
            </div>
        <?php endif; ?>

        <a href="categories.php?action=create" class="btn-add">+ Tambah Kategori Baru</a>

        <?php if (isset($_GET['action']) && $_GET['action'] == 'create'): ?>
            <div class="form-section">
                <h3>Tambah Kategori Baru</h3>
                <form action="categories.php" method="POST">
                    <input type="hidden" name="action" value="create" />
                    <div class="form-group">
                        <label for="name">Nama Kategori:</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            required
                            placeholder="Masukkan nama kategori"
                        />
                    </div>
                    <div class="form-buttons">
                        <button type="submit" class="btn-submit">Simpan Kategori</button>
                        <a href="categories.php" class="btn-cancel">Batal</a>
                    </div>
                </form>
            </div>
        <?php elseif (isset($category_to_edit)): ?>
            <div class="form-section">
                <h3>Edit Kategori: <?php echo htmlspecialchars($category_to_edit['name']); ?></h3>
                <form action="categories.php" method="POST">
                    <input type="hidden" name="action" value="edit" />
                    <input
                        type="hidden"
                        name="id"
                        value="<?php echo htmlspecialchars($category_to_edit['id']); ?>"
                    />
                    <div class="form-group">
                        <label for="name">Nama Kategori:</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            required
                            placeholder="Masukkan nama kategori baru"
                            value="<?php echo htmlspecialchars($category_to_edit['name']); ?>"
                        />
                    </div>
                    <div class="form-buttons">
                        <button type="submit" class="btn-submit">Simpan Perubahan</button>
                        <a href="categories.php" class="btn-cancel">Batal</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <?php if (empty($categories)): ?>
            <div class="empty-message">Belum ada kategori yang ditambahkan.</div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Kategori</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($category['id']); ?></td>
                            <td><?php echo htmlspecialchars($category['name']); ?></td>
                            <td>
                                <a href="categories.php?action=edit&id=<?php echo $category['id']; ?>">Edit</a>
                                <a
                                    href="categories.php?action=delete&id=<?php echo $category['id']; ?>"
                                    onclick="return confirm('Apakah Anda yakin ingin menghapus kategori ini?');"
                                >
                                    Hapus
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <footer>
            <p>&copy; <?php echo date("Y"); ?> Komori Brew.</p>
        </footer>
    </div>
</body>
</html>