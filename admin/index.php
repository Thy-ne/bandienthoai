<?php
$page_title = 'Trang chủ Admin';
$body_class = 'login-page';
require_once 'includes/header.php';
require_once '../includes/db.php';

$db = get_db();

// Thống kê nhanh
$tong_kh   = $db->query("SELECT COUNT(*) FROM khach_hang")->fetch_row()[0];
$tong_sp   = $db->query("SELECT COUNT(*) FROM san_pham WHERE an_hien=1")->fetch_row()[0];
$tong_dh   = $db->query("SELECT COUNT(*) FROM don_hang")->fetch_row()[0];
$dh_moi    = $db->query("SELECT COUNT(*) FROM don_hang WHERE trang_thai='cho_xu_ly'")->fetch_row()[0];
$doanh_thu = $db->query("SELECT COALESCE(SUM(tong_tien),0) FROM don_hang WHERE trang_thai='da_giao'")->fetch_row()[0];
?>

<main class="main">
  <div class="page-title light-background">
    <div class="container d-lg-flex justify-content-between align-items-center">
      <h1 class="mb-2 mb-lg-0">Trang chủ Admin</h1>
      <nav class="breadcrumbs">
        <ol>
          <li class="current">Trang chủ</li>
        </ol>
      </nav>
    </div>
  </div>

  <section class="section">
    <div class="container" data-aos="fade-up">
      <div class="row g-4 mb-4">
        <div class="col-lg-3 col-md-6">
          <div class="card text-center shadow-sm border-0 h-100">
            <div class="card-body">
              <i class="bi bi-people fs-1 text-primary"></i>
              <h3 class="mt-2"><?= number_format($tong_kh) ?></h3>
              <p class="text-muted mb-0">Khách hàng</p>
            </div>
            <div class="card-footer bg-transparent border-0">
              <a href="khach-hang.php" class="btn btn-sm btn-outline-primary">Xem chi tiết</a>
            </div>
          </div>
        </div>
        <div class="col-lg-3 col-md-6">
          <div class="card text-center shadow-sm border-0 h-100">
            <div class="card-body">
              <i class="bi bi-phone fs-1 text-success"></i>
              <h3 class="mt-2"><?= number_format($tong_sp) ?></h3>
              <p class="text-muted mb-0">Sản phẩm đang bán</p>
            </div>
            <div class="card-footer bg-transparent border-0">
              <a href="san-pham.php" class="btn btn-sm btn-outline-success">Xem chi tiết</a>
            </div>
          </div>
        </div>
        <div class="col-lg-3 col-md-6">
          <div class="card text-center shadow-sm border-0 h-100">
            <div class="card-body">
              <i class="bi bi-bag fs-1 text-warning"></i>
              <h3 class="mt-2"><?= number_format($tong_dh) ?></h3>
              <p class="text-muted mb-0">Tổng đơn hàng
                <?php if ($dh_moi > 0): ?>
                  <span class="badge bg-danger"><?= $dh_moi ?> mới</span>
                <?php endif; ?>
              </p>
            </div>
            <div class="card-footer bg-transparent border-0">
              <a href="don-hang.php" class="btn btn-sm btn-outline-warning">Xem chi tiết</a>
            </div>
          </div>
        </div>
        <div class="col-lg-3 col-md-6">
          <div class="card text-center shadow-sm border-0 h-100">
            <div class="card-body">
              <i class="bi bi-cash-stack fs-1 text-danger"></i>
              <h3 class="mt-2"><?= number_format($doanh_thu, 0, ',', '.') ?></h3>
              <p class="text-muted mb-0">Doanh thu (VNĐ)</p>
            </div>
            <div class="card-footer bg-transparent border-0">
              <a href="ton-kho.php" class="btn btn-sm btn-outline-danger">Báo cáo</a>
            </div>
          </div>
        </div>
      </div>

      
    </div>
  </section>
</main>

<?php require_once 'includes/footer.php'; ?>