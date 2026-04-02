<?php
$page_title = 'Quản lý tồn kho';
$body_class = 'login-page';
$extra_css  = ['admin.css'];
require_once 'includes/header.php';
require_once '../includes/db.php';

$db = get_db();

// Ngưỡng cảnh báo sắp hết hàng
$nguong = intval($_GET['nguong'] ?? 5);
$ma_loai_f = intval($_GET['ma_loai'] ?? 0);
$tu_ngay   = $_GET['tu_ngay'] ?? '';
$den_ngay  = $_GET['den_ngay'] ?? '';

// Lọc tồn kho
$where = 'sp.an_hien = 1';
if ($ma_loai_f) $where .= " AND sp.ma_loai = $ma_loai_f";

$ton_kho_list = $db->query("SELECT sp.ma_sp, sp.ten_sp, sp.so_luong_ton, sp.gia_nhap_bq,
                              sp.ty_le_loi_nhuan,
                              ROUND(sp.gia_nhap_bq*(1+sp.ty_le_loi_nhuan/100),0) AS gia_ban,
                              l.ten_loai
                              FROM san_pham sp
                              JOIN loai_sp l ON sp.ma_loai=l.ma_loai
                              WHERE $where
                              ORDER BY sp.so_luong_ton ASC");

// Báo cáo nhập xuất theo khoảng thời gian
$bao_cao_list = null;
if ($tu_ngay && $den_ngay) {
    $tu  = $db->real_escape_string($tu_ngay);
    $den = $db->real_escape_string($den_ngay);
    $bao_cao_list = $db->query("
        SELECT sp.ten_sp,
               COALESCE(SUM(ct_nhap.so_luong), 0) AS tong_nhap,
               COALESCE(SUM(ct_ban.so_luong), 0)  AS tong_xuat,
               sp.so_luong_ton
        FROM san_pham sp
        LEFT JOIN chi_tiet_phieu_nhap ct_nhap ON ct_nhap.ma_sp = sp.ma_sp
            AND ct_nhap.ma_phieu IN (
                SELECT ma_phieu FROM phieu_nhap
                WHERE trang_thai='hoan_thanh'
                AND DATE(ngay_nhap) BETWEEN '$tu' AND '$den'
            )
        LEFT JOIN chi_tiet_don_hang ct_ban ON ct_ban.ma_sp = sp.ma_sp
            AND ct_ban.ma_dh IN (
                SELECT ma_dh FROM don_hang
                WHERE trang_thai != 'da_huy'
                AND DATE(ngay_dat) BETWEEN '$tu' AND '$den'
            )
        WHERE sp.an_hien = 1
        GROUP BY sp.ma_sp
        ORDER BY tong_nhap DESC
    ");
}

$loai_list = $db->query("SELECT * FROM loai_sp WHERE an_hien=1 ORDER BY ten_loai");
?>

<main class="main">
  <div class="page-title light-background">
    <div class="container d-lg-flex justify-content-between align-items-center">
      <h1 class="mb-2 mb-lg-0">Quản lý tồn kho</h1>
      <nav class="breadcrumbs">
        <ol>
          <li><a href="index.php">Trang chủ</a></li>
          <li class="current">Tồn kho</li>
        </ol>
      </nav>
    </div>
  </div>

  <div class="container-manage-import-products">

    <!-- Bộ lọc tồn kho -->
    <form class="card shadow-sm border-0 mb-4" method="GET">
      <div class="card-header bg-white"><h4>Tra cứu tồn kho</h4></div>
      <div class="card-body">
        <div class="row g-3 align-items-end">
          <div class="col-md-3">
            <label class="form-label">Loại sản phẩm</label>
            <select name="ma_loai" class="form-select">
              <option value="">-- Tất cả --</option>
              <?php while ($l = $loai_list->fetch_assoc()): ?>
              <option value="<?= $l['ma_loai'] ?>" <?= $ma_loai_f == $l['ma_loai'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($l['ten_loai']) ?>
              </option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Ngưỡng cảnh báo sắp hết</label>
            <input type="number" name="nguong" class="form-control" value="<?= $nguong ?>" min="1">
          </div>
          <div class="col-md-2">
            <label class="form-label">Từ ngày</label>
            <input type="date" name="tu_ngay" class="form-control" value="<?= htmlspecialchars($tu_ngay) ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label">Đến ngày</label>
            <input type="date" name="den_ngay" class="form-control" value="<?= htmlspecialchars($den_ngay) ?>">
          </div>
          <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">
              <i class="bi bi-search"></i> Tra cứu
            </button>
          </div>
        </div>
      </div>
    </form>

    <!-- Bảng tồn kho -->
    <div class="card shadow-sm border-0 mb-4">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h4 class="mb-0">Tồn kho hiện tại</h4>
        <span class="text-muted small">
          <i class="bi bi-exclamation-triangle text-warning"></i>
          Cảnh báo khi tồn ≤ <?= $nguong ?>
        </span>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Tên sản phẩm</th>
                <th>Loại</th>
                <th>Giá vốn</th>
                <th>% LN</th>
                <th>Giá bán</th>
                <th>Tồn kho</th>
                <th>Trạng thái</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($ton_kho_list && $ton_kho_list->num_rows > 0):
                while ($sp = $ton_kho_list->fetch_assoc()): ?>
              <tr class="<?= $sp['so_luong_ton'] <= $nguong ? 'table-warning' : '' ?>">
                <td><?= htmlspecialchars($sp['ten_sp']) ?></td>
                <td><?= htmlspecialchars($sp['ten_loai']) ?></td>
                <td><?= number_format($sp['gia_nhap_bq'], 0, ',', '.') ?> VNĐ</td>
                <td><?= $sp['ty_le_loi_nhuan'] ?>%</td>
                <td><?= number_format($sp['gia_ban'], 0, ',', '.') ?> VNĐ</td>
                <td><strong><?= $sp['so_luong_ton'] ?></strong></td>
                <td>
                  <?php if ($sp['so_luong_ton'] == 0): ?>
                    <span class="badge bg-danger">Hết hàng</span>
                  <?php elseif ($sp['so_luong_ton'] <= $nguong): ?>
                    <span class="badge bg-warning text-dark">Sắp hết</span>
                  <?php else: ?>
                    <span class="badge bg-success">Còn hàng</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endwhile;
              else: ?>
              <tr><td colspan="7" class="text-center text-muted py-3">Không có sản phẩm nào.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Báo cáo nhập xuất -->
    <?php if ($bao_cao_list): ?>
    <div class="card shadow-sm border-0">
      <div class="card-header bg-white">
        <h4>Báo cáo nhập - xuất từ <?= htmlspecialchars($tu_ngay) ?> đến <?= htmlspecialchars($den_ngay) ?></h4>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Tên sản phẩm</th>
                <th>Tổng nhập</th>
                <th>Tổng xuất (bán)</th>
                <th>Tồn hiện tại</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($bc = $bao_cao_list->fetch_assoc()): ?>
              <tr>
                <td><?= htmlspecialchars($bc['ten_sp']) ?></td>
                <td class="text-success"><strong><?= $bc['tong_nhap'] ?></strong></td>
                <td class="text-danger"><strong><?= $bc['tong_xuat'] ?></strong></td>
                <td><?= $bc['so_luong_ton'] ?></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <?php endif; ?>

  </div>
</main>

<?php require_once 'includes/footer.php'; ?>