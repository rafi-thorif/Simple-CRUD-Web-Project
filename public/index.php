<?php
session_start();
require_once '/var/www/app/config.php'; 

// 1. Ambil Data Menu dari Database & Kelompokkan
$menu_items_by_category = [];

try {
    $sql = "SELECT m.id AS item_id, m.name AS item_name, m.description AS item_description, m.price AS item_price, m.image_path, c.name AS category_name
            FROM menu_items m
            INNER JOIN categories c ON m.category_id = c.id
            ORDER BY c.name ASC, m.name ASC";
            
    $stmt = $pdo->query($sql);
    $all_menu_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Kelompokkan Hasil berdasarkan Nama Kategori
    foreach ($all_menu_items as $item) {
        $category_name = $item['category_name'];
        if (!isset($menu_items_by_category[$category_name])) {
            $menu_items_by_category[$category_name] = [];
        }
        $menu_items_by_category[$category_name][] = $item;
    }

} catch (PDOException $e) {
    error_log("Error fetching menu items: " . $e->getMessage());
    $error_message = "Maaf, menu sedang tidak tersedia.";
}

// Logika sederhana untuk Navbar Admin/Logout
$is_logged_in = isset($_SESSION['role']);
?>

<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Komori Brew</title>


    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,300;0,400;0,700;1,700&display=swap"
      rel="stylesheet"
    />


    <script src="https://unpkg.com/feather-icons"></script>


    <link rel="stylesheet" href="css/index.css" />
  </head>

  <body>

    <nav class="navbar">
      <a href="#" class="navbar-logo"
        ><span class="komori">Komori</span> <span class="brew">Brew</span></a
      >

      <div class="navbar-nav">
        <a href="#home">Home</a>
        <a href="#about">About Us</a>
        <a href="#menu">Menu</a>
        <a href="#contact">Contact</a>
      </div>

      <div class="navbar-extra">
        <a href="#" id="search-button"><i data-feather="search"></i></a>
        <a href="#" id="hamburger-menu"><i data-feather="menu"></i></a>
      </div>


      <div class="search-form">
        <input type="search" id="search-box" placeholder="search here..." />
        <label for="search-box"><i data-feather="search"></i></label>
      </div>



    </nav>



    <section class="hero" id="home">
      <div class="mask-container">
        <main class="content">
          <h1>
            Where <span class="tea">Tea</span> finds <br /><span class="calm"
              >Calm</span
            >
            and <span class="coffee">Coffee</span><br />
            finds <span class="warmth">Warmth</span>
          </h1>
        </main>
      </div>
    </section>



    <section id="about" class="about">
      <h2><span>About</span> Us</h2>

      <div class="row">
        <div class="about-img">
          <img src="img/menu/matcha-latte.jpg" alt="Tentang Kami" />
        </div>
        <div class="content">
          <h3>Kenapa memilih seduhan kami?</h3>
          <p>
            Karena setiap seduhan di Komori dibuat perlahan, dengan daun teh dan
            biji kopi terpilih. Kami menjaga kesederhanaan rasa, kealamian
            bahan, dan ketenangan proses — agar setiap cangkir menghadirkan
            pengalaman, bukan sekadar minuman.
          </p>
          <p>
            Biarkan waktumu berjalan perlahan bersama hangatnya cangkir di
            tangan.
          </p>
        </div>
      </div>
    </section>



    <section id="menu" class="menu">
      <h2><span>Menu</span> Kami</h2>
      <p>
        Teh untuk menenangkan, kopi untuk menghangatkan — semuanya ada di sini.
      </p>

      <div class="row">
        <?php if (!empty($menu_items_by_category)): ?>
          <?php foreach ($menu_items_by_category as $category_name => $items): ?>
            <h3 class="category-heading"><?php echo htmlspecialchars($category_name); ?></h3>
            <?php foreach ($items as $item): ?>
              <div class="menu-card">
                <?php
                  // Validasi file exists sebelum render
                  $image_file = '/var/www/html/' . $item['image_path'];
                  $img_src = (file_exists($image_file) && !empty($item['image_path'])) 
                    ? $item['image_path'] 
                    : 'img/menu/default.jpg';
                ?>
                <img
                  src="<?php echo htmlspecialchars($img_src); ?>"
                  alt="<?php echo htmlspecialchars($item['item_name']); ?>"
                  class="menu-card-img"
                  onerror="this.src='img/menu/default.jpg';"
                />
                <h3 class="menu-card-title">- <?php echo htmlspecialchars($item['item_name']); ?> -</h3>
                <p class="menu-card-price">IDR <?php echo number_format($item['item_price'], 0, ',', '.'); ?></p>

              </div>
            <?php endforeach; ?>
          <?php endforeach; ?>
        <?php else: ?>
          <p style="text-align: center; color: #999; grid-column: 1 / -1;">Menu tidak tersedia saat ini.</p>
        <?php endif; ?>
      </div>
    </section>



    <section id="contact" class="contact">
      <h2><span>Kontak</span> Kami</h2>
      <p>Temukan kami di sini atau kirim pesan kapan saja.</p>

      <div class="row">
        <iframe
          src="https://www.google.com/maps/embed?pb=!1m14!1m12!1m3!1d1985.95844108427!2d105.2676081295932!3d-5.42959638902722!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!5e0!3m2!1sid!2sid!4v1763968831086!5m2!1sid!2sid"
          width="600"
          height="450"
          style="border: 0; margin-top: 2rem;"
          allowfullscreen=""
          loading="lazy"
          referrerpolicy="no-referrer-when-downgrade"
        ></iframe>

        <form action="">
          <div class="input-group">
            <i data-feather="user"></i>
            <input type="text" placeholder="nama" />
          </div>
          <div class="input-group">
            <i data-feather="mail"></i>
            <input type="text" placeholder="email" />
          </div>
          <div class="input-group">
            <i data-feather="phone"></i>
            <input type="text" placeholder="no hp" />
          </div>
          <button type="submit" class="btn">kirim pesan</button>
        </form>
      </div>
    </section>



    <footer>
      <div class="socials">
        <a href="#"><i data-feather="instagram"></i></a>
        <a href="#"><i data-feather="twitter"></i></a>
        <a href="#"><i data-feather="facebook"></i></a>
      </div>

      <div class="links">
        <a href="#home">Home</a>
        <a href="#about">Tentang Kami</a>
        <a href="#menu">Menu</a>
        <a href="#contact">Kontak</a>
      </div>

      <div class="credit">
        <p>
          Front-End design based on
          <a href="https://github.com/sandhikagalih">S. Galih</a>. | Modifikasi
          & Back-End by
          <a href="https://github.com/RafBVyc">A.R Rafi Thorif</a> &copy; 2024.
        </p>
      </div>
    </footer>




    <script>
      feather.replace();
    </script>


    <script src="js/script.js"></script>
  </body>
</html>
