<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// Bảo vệ tất cả trang admin trừ login.php
$current = basename($_SERVER['PHP_SELF']);
if ($current !== 'login.php' && !isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title><?= isset($page_title) ? htmlspecialchars($page_title).' - Admin Cắm Là Cháy' : 'Admin - Cắm Là Cháy' ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Montserrat:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">
  <link href="../assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="../assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
  <link href="../assets/vendor/drift-zoom/drift-basic.css" rel="stylesheet">
  <link href="../assets/css/main.css" rel="stylesheet">
  <?php if (isset($extra_css)): ?>
    <?php foreach ($extra_css as $css): ?>
      <link href="../assets/css/<?= $css ?>" rel="stylesheet">
    <?php endforeach; ?>
  <?php endif; ?>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="<?= isset($body_class) ? htmlspecialchars($body_class) : 'login-page' ?>">

<header id="header" class="header sticky-top">
  <?php if (isset($_SESSION['admin'])): ?>
  <div class="top-bar py-2">
    <div class="container-fluid container-xl">
      
    </div>
  </div>
  <?php endif; ?>

  <div class="main-header">
    <div class="container-fluid container-xl">
      <div class="d-flex py-3 align-items-center justify-content-between">
        <a href="index.php" class="logo d-flex align-items-center">
          <h1 class="sitename">Cắm Là Cháy</h1>
        </a>

        <?php if (isset($_SESSION['admin'])): ?>
        <div class="header-actions d-flex align-items-center justify-content-end">
          <div class="dropdown account-dropdown">
            <button class="header-action-btn" data-bs-toggle="dropdown">
              <i class="bi bi-person"></i>
            </button>
            <div class="dropdown-menu">
              <div class="dropdown-header">
                <h6>Tài khoản <span class="sitename">Admin</span></h6>
                <p class="mb-0">Xin chào, <?= htmlspecialchars($_SESSION['admin']['ten_admin']) ?></p>
              </div>
              <div class="dropdown-body">
                <a class="dropdown-item d-flex align-items-center" href="account.php">
                  <i class="bi bi-person-circle me-2"></i>
                  <span>Hồ sơ admin</span>
                </a>
              </div>
              <div class="dropdown-footer">
                <a class="btn btn-outline-primary w-100" href="logout.php"
                   onclick="return confirm('Bạn có chắc muốn đăng xuất?')">
                  Đăng xuất
                </a>
              </div>
            </div>
          </div>
          <i class="mobile-nav-toggle d-xl-none bi bi-list me-0"></i>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php if (isset($_SESSION['admin'])): ?>
  <div class="header-nav">
    <div class="container-fluid container-xl position-relative">
      <nav id="navmenu" class="navmenu">
        <ul>
          <li><a href="index.php">Trang chủ</a></li>
          <li><a href="khach-hang.php">Quản lý khách hàng</a></li>
          <li><a href="san-pham.php">Quản lý danh mục sản phẩm</a></li>
          <li><a href="nhap-hang.php">Quản lý nhập sản phẩm</a></li>
          <li><a href="don-hang.php">Quản lý đơn hàng</a></li>
          <li><a href="ton-kho.php">Quản lý tồn kho</a></li>
        </ul>
      </nav>
    </div>
  </div>
  <?php endif; ?>
</header>