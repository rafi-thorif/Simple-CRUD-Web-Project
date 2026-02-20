<?php
session_start();
require_once '/var/www/app/config.php';

// Izinkan akses jika role adalah 'admin' ATAU 'employee'
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'employee'])) {
    header("Location: login.php");
    exit();
}

// Inisialisasi variabel pesan dan error
$create_error = "";
$update_error = "";
$delete_error = "";
$status_message = "";
$menu_item_to_edit = null; // Menampung data item menu jika sedang mode EDIT
$error_message = ""; // Menampung error umum 

// Cek status sukses dari redirect
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'success_create') {
        $status_message = "Item menu berhasil ditambahkan!";
    } elseif ($_GET['status'] === 'success_update') {
        $status_message = "Item menu berhasil diperbarui!";
    } elseif ($_GET['status'] === 'success_delete') {
        $status_message = "Item menu berhasil dihapus!";
    }
}

// LOGIKA CREATE ITEM MENU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'create') {
    // 1. Ambil dan bersihkan data teks
    $item_name = trim($_POST['name']);
    $item_price = filter_var($_POST['price'], FILTER_VALIDATE_FLOAT);
    $category_id = filter_var($_POST['category_id'], FILTER_VALIDATE_INT);
    $description = trim($_POST['description'] ?? '');
    
    $image_path = ""; // Inisialisasi path gambar
    $upload_dir = "/var/www/html/img/menu/"; // Pastikan ini berakhir dengan slash (/)

    // 2. Cek validasi data teks
    if (empty($item_name)) {
        $create_error = "Nama item menu tidak boleh kosong.";
    } elseif ($item_price === false || $item_price < 0) {
        $create_error = "Harga harus berupa angka yang valid dan tidak negatif.";
    } elseif ($category_id === false || $category_id <= 0) {
        $create_error = "Kategori yang dipilih tidak valid.";
    } else {
        // 3. Proses File Upload
        if (isset($_FILES['image_path']) && $_FILES['image_path']['error'] !== UPLOAD_ERR_NO_FILE) {
            // Validasi error upload terlebih dahulu
            $upload_error_messages = [
                UPLOAD_ERR_OK => "Tidak ada error",
                UPLOAD_ERR_INI_SIZE => "File melebihi ukuran maksimal php.ini",
                UPLOAD_ERR_FORM_SIZE => "File melebihi ukuran form",
                UPLOAD_ERR_PARTIAL => "File hanya terupload sebagian",
                UPLOAD_ERR_NO_FILE => "Tidak ada file yang diupload",
                UPLOAD_ERR_NO_TMP_DIR => "Folder temporary tidak tersedia",
                UPLOAD_ERR_CANT_WRITE => "Gagal menulis file ke disk",
                UPLOAD_ERR_EXTENSION => "Upload di-block oleh extension PHP",
            ];
            
            if ($_FILES['image_path']['error'] !== UPLOAD_ERR_OK) {
                $create_error = "Upload error: " . $upload_error_messages[$_FILES['image_path']['error']] ?? "Unknown error";
            } else {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $file_type = mime_content_type($_FILES['image_path']['tmp_name']);
                
                if (!in_array($file_type, $allowed_types)) {
                    $create_error = "Tipe file tidak didukung. Harap upload JPEG, PNG, atau GIF. (Diterima: " . implode(', ', $allowed_types) . ")";
                } elseif ($_FILES['image_path']['size'] > 5000000) { // Max 5MB
                    $create_error = "Ukuran file terlalu besar (Maks 5MB). File Anda: " . round($_FILES['image_path']['size'] / 1024 / 1024, 2) . "MB";
                } else {
                    // Validasi dan buat folder upload jika belum ada
                    if (!is_dir($upload_dir)) {
                        if (!mkdir($upload_dir, 0755, true)) {
                            $create_error = "Gagal membuat folder upload. Periksa permission server.";
                        }
                    }
                    
                    // Cek write permission
                    if (empty($create_error) && !is_writable($upload_dir)) {
                        $create_error = "Folder upload tidak memiliki permission write. Hubungi admin server.";
                    }
                    
                    if (empty($create_error)) {
                        // Generate nama unik untuk file
                        $file_extension = pathinfo($_FILES['image_path']['name'], PATHINFO_EXTENSION);
                        $new_file_name = uniqid('menu_', true) . '.' . $file_extension;
                        $target_file = $upload_dir . $new_file_name;

                        if (move_uploaded_file($_FILES['image_path']['tmp_name'], $target_file)) {
                            // Sukses upload, simpan nama file ke database
                            $image_path = "img/menu/" . $new_file_name;
                            // Set proper permissions untuk file yang baru diupload
                            chmod($target_file, 0644);
                        } else {
                            $create_error = "Gagal memindahkan file yang diunggah ke server. Kemungkinan: disk penuh atau permission issue.";
                        }
                    }
                }
            }
        } 
        
        // Cek jika ada error dari proses upload sebelum menyimpan ke DB
        if (!empty($create_error)) {
            // Jika ada error upload, proses berhenti di sini
        } else {
            try {
                // 4. Masukkan data ke database (termasuk $image_path)
                $sql = "INSERT INTO menu_items (name, price, category_id, description, image_path) 
                        VALUES (?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                
                $stmt->execute([$item_name, $item_price, $category_id, $description, $image_path]);
                
                // 5. Redirect
                header("Location: menu_items.php?status=success_create");
                exit();
                
            } catch (PDOException $e) {
                error_log("Error creating menu item: " . $e->getMessage());
                $create_error = "Gagal menyimpan item menu ke DB. Error: " . $e->getMessage();
            }
        }
    }
}

//LOGIKA DELETE MENU

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $item_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if ($item_id !== false) {
        try {
            // 1. Ambil nama file gambar (image_path) sebelum dihapus
            $stmt = $pdo->prepare("SELECT image_path FROM menu_items WHERE id = ?");
            $stmt->execute([$item_id]);
            $item_data = $stmt->fetch(PDO::FETCH_ASSOC);
            $image_to_delete = $item_data['image_path'] ?? null;
            
            // 2. Hapus data dari database
            $sql = "DELETE FROM menu_items WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$item_id]);
            
            // 3. Hapus file gambar dari server (Jika ada dan berhasil dihapus dari DB)
            if ($stmt->rowCount() > 0 && !empty($image_to_delete)) {
                // Konversi path database (img/menu/file.jpg) ke path server (/var/www/html/img/menu/file.jpg)
                $server_path_to_delete = "/var/www/html/" . $image_to_delete;
                
                if (file_exists($server_path_to_delete)) {
                    unlink($server_path_to_delete); // Fungsi PHP untuk menghapus file
                }
            }
            
            header("Location: menu_items.php?status=success_delete");
            exit();
            
        } catch (PDOException $e) {
            error_log("Error deleting menu item: " . $e->getMessage());
            $delete_error = "Gagal menghapus item menu dari database.";
        }
    } else {
        $delete_error = "ID Item Menu tidak valid.";
    }
}

//LOGIKA UPDATE item menu

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'edit') {
    // 1. Ambil dan bersihkan data
    $item_id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
    $item_name = trim($_POST['name']);
    $item_price = filter_var($_POST['price'], FILTER_VALIDATE_FLOAT);
    $category_id = filter_var($_POST['category_id'], FILTER_VALIDATE_INT);
    $description = trim($_POST['description'] ?? '');
    $old_image_path = trim($_POST['old_image_path'] ?? ''); // Path gambar lama
    
    $image_path = $old_image_path; // Default: gunakan path gambar lama
    $upload_dir = "/var/www/html/img/menu/"; // Path yang sudah Anda tetapkan sebelumnya

    // 2. Cek validasi data dasar (sama seperti CREATE)
    if ($item_id === false || $item_id <= 0) {
        $update_error = "ID Item Menu tidak valid.";
    } elseif (empty($item_name)) {
        $update_error = "Nama item menu tidak boleh kosong.";
    } elseif ($item_price === false || $item_price < 0) {
        $update_error = "Harga harus berupa angka yang valid dan tidak negatif.";
    } elseif ($category_id === false || $category_id <= 0) {
        $update_error = "Kategori yang dipilih tidak valid.";
    } else {
        // 3. Proses File Upload BARU (Jika ada file baru yang diunggah)
        if (isset($_FILES['image_path']) && $_FILES['image_path']['error'] !== UPLOAD_ERR_NO_FILE) {
            // Validasi error upload terlebih dahulu
            $upload_error_messages = [
                UPLOAD_ERR_OK => "Tidak ada error",
                UPLOAD_ERR_INI_SIZE => "File melebihi ukuran maksimal php.ini",
                UPLOAD_ERR_FORM_SIZE => "File melebihi ukuran form",
                UPLOAD_ERR_PARTIAL => "File hanya terupload sebagian",
                UPLOAD_ERR_NO_FILE => "Tidak ada file yang diupload",
                UPLOAD_ERR_NO_TMP_DIR => "Folder temporary tidak tersedia",
                UPLOAD_ERR_CANT_WRITE => "Gagal menulis file ke disk",
                UPLOAD_ERR_EXTENSION => "Upload di-block oleh extension PHP",
            ];
            
            if ($_FILES['image_path']['error'] !== UPLOAD_ERR_OK) {
                $update_error = "Upload error: " . $upload_error_messages[$_FILES['image_path']['error']] ?? "Unknown error";
            } else {
                // Logika validasi file (sama seperti CREATE)
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $file_type = mime_content_type($_FILES['image_path']['tmp_name']);
                
                if (!in_array($file_type, $allowed_types)) {
                    $update_error = "Tipe file baru tidak didukung. Harap upload JPEG, PNG, atau GIF.";
                } elseif ($_FILES['image_path']['size'] > 5000000) {
                    $update_error = "Ukuran file terlalu besar (Maks 5MB). File Anda: " . round($_FILES['image_path']['size'] / 1024 / 1024, 2) . "MB";
                } else {
                    // Validasi folder upload
                    if (!is_dir($upload_dir)) {
                        if (!mkdir($upload_dir, 0755, true)) {
                            $update_error = "Gagal membuat folder upload. Periksa permission server.";
                        }
                    }
                    
                    // Cek write permission
                    if (empty($update_error) && !is_writable($upload_dir)) {
                        $update_error = "Folder upload tidak memiliki permission write. Hubungi admin server.";
                    }
                    
                    if (empty($update_error)) {
                        // Generate nama unik untuk file baru
                        $file_extension = pathinfo($_FILES['image_path']['name'], PATHINFO_EXTENSION);
                        $new_file_name = uniqid('menu_update_', true) . '.' . $file_extension;
                        $target_file = $upload_dir . $new_file_name;

                        if (move_uploaded_file($_FILES['image_path']['tmp_name'], $target_file)) {
                            // Sukses upload: 
                            // a. Simpan path baru
                            $image_path = "img/menu/" . $new_file_name;
                            // Set proper permissions untuk file yang baru diupload
                            chmod($target_file, 0644);
                            
                            // b. Hapus file lama (jika ada dan upload baru sukses)
                            if (!empty($old_image_path) && file_exists("/var/www/html/" . $old_image_path)) {
                                if (!unlink("/var/www/html/" . $old_image_path)) {
                                    error_log("Warning: Gagal menghapus file lama: " . $old_image_path);
                                    // Jangan hentikan proses, file sudah terupload dengan baik
                                }
                            }
                        } else {
                            $update_error = "Gagal memindahkan file yang diunggah ke server. Kemungkinan: disk penuh atau permission issue. File temporary sudah dihapus oleh sistem.";
                        }
                    }
                }
            }
        } 
        
        // 4. Lanjutkan UPDATE DB 
        if (empty($update_error)) {
            try {
                $sql = "UPDATE menu_items SET name = ?, price = ?, category_id = ?, description = ?, image_path = ? WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                
                $stmt->execute([$item_name, $item_price, $category_id, $description, $image_path, $item_id]);
                
                header("Location: menu_items.php?status=success_update");
                exit();
                
            } catch (PDOException $e) {
                error_log("Error updating menu item: " . $e->getMessage());
                $update_error = "Gagal memperbarui item menu. Error: " . $e->getMessage();
            }
        }
    }
}

//LOGIKA READ DATA 

if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $item_id = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if ($item_id !== false) {
        try {
            $stmt = $pdo->prepare("SELECT id, name, price, category_id, description, image_path FROM menu_items WHERE id = ?");
            $stmt->execute([$item_id]);
            $menu_item_to_edit = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$menu_item_to_edit) {
                $error_message = "Item menu tidak ditemukan.";
            }
        } catch (PDOException $e) {
            error_log("Error fetching menu item for edit: " . $e->getMessage());
            $error_message = "Gagal mengambil data item menu untuk edit.";
        }
    }
}

// LOGIKA READ Menu 

$categories = [];
try {
    $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching categories for dropdown: " . $e->getMessage());
}

// READ ITEM MENU UTAMA

$menu_items = [];
try {
    $sql = "SELECT m.id, m.name, m.price, c.name AS category_name
            FROM menu_items m
            JOIN categories c ON m.category_id = c.id
            ORDER BY m.id ASC";
    $stmt = $pdo->query($sql);
    $menu_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching menu items: " . $e->getMessage());
    $error_message = "Gagal mengambil data item menu dari database. Pastikan tabel 'menu_items' sudah dibuat dan terisi.";
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Menu - Admin</title>


    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,300;0,400;0,700;1,700&display=swap"
      rel="stylesheet"
    />


    <script src="https://unpkg.com/feather-icons"></script>


    <link rel="stylesheet" href="css/style.css" />
    <link rel="stylesheet" href="css/navbar.css" />
    <link rel="stylesheet" href="css/menu_items.css" />
</head>
<body>
    <nav class="navbar">
        <a href="admin_dashboard.php" class="navbar-logo">
            <span class="komori">Komori</span> <span class="brew">Brew</span>
        </a>
        <div class="nav-links">
            <a href="admin_dashboard.php" class="dash">Dashboard</a>
            <a href="categories.php" class="dash">Kategori</a>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <div class="container">
        <h1>☕ Kelola Menu</h1>

        <div class="header-info">
            Selamat datang, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
            (<?php echo htmlspecialchars($_SESSION['role']); ?>)
        </div>

        <h2>Daftar Item Menu</h2>

        <?php if (isset($_GET['status']) && $_GET['status'] === 'success_update'): ?>
            <div class="success-message">Item menu berhasil diperbarui!</div>
        <?php elseif (isset($_GET['status']) && $_GET['status'] === 'success_delete'): ?>
            <div class="success-message">Item menu berhasil dihapus!</div>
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

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Item</th>
                        <th>Harga (Rp)</th>
                        <th>Kategori</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($menu_items as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['id']); ?></td>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                            <td><?php echo htmlspecialchars($item['category_name']); ?></td>
                            <td>
                                <a href="menu_items.php?action=edit&id=<?php echo $item['id']; ?>">Edit</a>
                                <a
                                    href="menu_items.php?action=delete&id=<?php echo $item['id']; ?>"
                                    onclick="return confirm('Apakah Anda yakin ingin menghapus item menu ini?');"
                                >
                                    Hapus
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <br>

        <a href="menu_items.php?action=create" class="btn-add">+ Tambah Item Menu Baru</a>

        <?php if (isset($_GET['action']) && $_GET['action'] == 'create'): ?>
            <div class="form-section">
                <h3>Tambah Item Menu Baru</h3>
                <form action="menu_items.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="create" />
                    
                    <div class="form-group">
                        <label for="name">Nama Item:</label>
                        <input type="text" id="name" name="name" required placeholder="Contoh: Latte Panas" />
                    </div>

                    <div class="form-group">
                        <label for="price">Harga (Rp):</label>
                        <input type="number" id="price" name="price" required placeholder="Contoh: 25000" min="0" step="1000" />
                    </div>
                    
                    <div class="form-group">
                        <label for="category_id">Kategori:</label>
                        <select id="category_id" name="category_id" required style="width: 100%; padding: 10px; border-radius: 4px;">
                            <option value="">Pilih Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>">
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($categories)): ?>
                            <p style="color: #ff6b6b; font-size: 0.9em; margin-top: 5px;">*Harap buat Kategori terlebih dahulu.</p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="image_path">Path Gambar (Nama File):</label>
                        <input type="file" id="image_path" name="image_path" placeholder="Contoh: kopi_latte.jpg" />
                    </div>

                    <div class="form-group">
                        <label for="description">Deskripsi:</label>
                        <textarea id="description" name="description" rows="4" style="width: 100%; padding: 10px; border-radius: 4px; background-color: #2a2a2a; border: 1px solid var(--secondary-green); color: #fff;" placeholder="Deskripsi singkat menu..."></textarea>
                    </div>

                    <div class="form-buttons">
                        <button type="submit" class="btn-submit">Simpan Item</button>
                        <a href="menu_items.php" class="btn-cancel">Batal</a>
                    </div>
                </form>
            </div>
        
        <?php elseif (isset($menu_item_to_edit)): ?>
    <div class="form-section">
        <h3>Edit Item Menu: <?php echo htmlspecialchars($menu_item_to_edit['name']); ?></h3>
        <form action="menu_items.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit" />
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($menu_item_to_edit['id']); ?>" />
            <input type="hidden" name="old_image_path" value="<?php echo htmlspecialchars($menu_item_to_edit['image_path']); ?>" />

            <div class="form-group">
                <label for="name">Nama Item:</label>
                <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($menu_item_to_edit['name']); ?>" />
            </div>

            <div class="form-group">
                <label for="price">Harga (Rp):</label>
                <input type="number" id="price" name="price" required min="0" step="1000" value="<?php echo htmlspecialchars($menu_item_to_edit['price']); ?>" />
            </div>
            
            <div class="form-group">
                <label for="category_id">Kategori:</label>
                <select id="category_id" name="category_id" required style="width: 100%; padding: 10px; border-radius: 4px;">
                    <option value="">Pilih Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo ($cat['id'] == $menu_item_to_edit['category_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="image_path">Ganti Gambar:</label>
                <input type="file" id="image_path" name="image_path" accept="image/*" />
                <?php if (!empty($menu_item_to_edit['image_path'])): ?>
                    <p style="font-size: 0.8em; margin-top: 5px;">*Gambar saat ini: <?php echo htmlspecialchars(basename($menu_item_to_edit['image_path'])); ?></p>
                <?php else: ?>
                    <p style="font-size: 0.8em; margin-top: 5px;">*Saat ini tidak ada gambar.</p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="description">Deskripsi:</label>
                <textarea id="description" name="description" rows="4" style="width: 100%; padding: 10px; border-radius: 4px; background-color: #2a2a2a; border: 1px solid var(--secondary-green); color: #fff;" placeholder="Deskripsi singkat menu..."><?php echo htmlspecialchars($menu_item_to_edit['description']); ?></textarea>
            </div>

            <div class="form-buttons">
                <button type="submit" class="btn-submit">Simpan Perubahan</button>
                <a href="menu_items.php" class="btn-cancel">Batal</a>
            </div>
        </form>
    </div>
<?php endif; ?>



        <footer>
            <p>&copy; <?php echo date("Y"); ?> Komori Brew.</p>
        </footer>
    </div>
</body>
</html>