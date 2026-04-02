<?php
$page_title = 'Quản lý đơn hàng';
$body_class = 'login-page';
$extra_css  = ['admin.css'];
require_once 'includes/header.php';
require_once '../includes/db.php';

$db  = get_db();
$msg = '';

// Cập nhật trạng thái đơn hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status') {
        $ma_dh      = intval($_POST['ma_dh']);
        $trang_thai = $_POST['trang_thai'];
        $allowed    = ['cho_xu_ly', 'da_xac_nhan', 'da_giao', 'da_huy'];
        if (in_array($trang_thai, $allowed)) {
            $stmt = $db->prepare("UPDATE don_hang SET trang_thai=? WHERE ma_dh=?");
            $stmt->bind_param('si', $trang_thai, $ma_dh);
            $stmt->execute();
            $msg = 'Đã cập nhật trạng thái đơn hàng!';
        }
    }
    header('Location: don-hang.php?msg=' . urlencode($msg) .
           (isset($_GET['view']) ? '&view='.$_GET['view'] : ''));
    exit;
}

if (isset($_GET['msg'])) $msg = $_GET['msg'];

// Lọc
$trang_thai_f = $_GET['trang_thai'] ?? '';
$ngay_f       = $_GET['ngay'] ?? '';
$where        = '1=1';
if ($trang_thai_f) $where .= " AND dh.trang_thai='" . $db->real_escape_string($trang_thai_f) . "'";
if ($ngay_f)       $where .= " AND DATE(dh.ngay_dat)='" . $db->real_escape_string($ngay_f) . "'";

$don_hang_list = $db->query("SELECT dh.*, kh.ho_ten, kh.dien_thoai
                              FROM don_hang dh
                              JOIN khach_hang kh ON dh.ma_kh=kh.ma_kh
                              WHERE $where
                              ORDER BY dh.ma_dh DESC");

// Xem chi tiết đơn hàng
$view_dh = intval($_GET['view'] ?? 0);
$dh_detail = null;
$ct_dh_list = null;
if ($view_dh) {
    $dh_detail = $db->query("SELECT dh.*, kh.ho_ten, kh.email, kh.dien_thoai
                              FROM don_hang dh JOIN khach_hang kh ON dh.ma_kh=kh.ma_kh
                              WHERE dh.ma_dh=$view_dh")->fetch_assoc();
    if ($dh_detail) {
        $ct_dh_list = $db->query("SELECT ct.*, sp.ten_sp FROM chi_tiet_don_hang ct
                                   JOIN san_pham sp ON ct.ma_sp=sp.ma_sp
                                   WHERE ct.ma_dh=$view_dh");
    }
}

$status_label = [
    'cho_xu_ly'   => ['label' => 'Chờ xử lý',    'class' => 'bg-warning text-dark'],
    'da_xac_nhan' => ['label' => 'Đã xác nhận',   'class' => 'bg-info text-dark'],
    'da_giao'     => ['label' => 'Đã giao',        'class' => 'bg-success'],
    'da_huy'      => ['label' => 'Đã huỷ',         'class' => 'bg-danger'],
];
?>

<main class="main">
  <div class="page-title light-background">
    <div class="container d-lg-flex justify-content-between align-items-center">
      <h1 class="mb-2 mb-lg-0">Quản lý đơn hàng</h1>
      <nav class="breadcrumbs">
        <ol>
          <li><a href="index.php">Trang chủ</a></li>
          <li class="current">Quản lý đơn hàng</li>
        </ol>
      </nav>
    </div>
  </div>

  <div class="container-manage-import-products">
    <?php if ($msg): ?>
    <div class="alert alert-info alert-dismissible fade show">
      <?= htmlspecialchars($msg) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Bộ lọc -->
    <form class="d-flex flex-wrap gap-3 mb-3 align-items-end" method="GET">
      <div>
        <label class="form-label mb-1">Ngày đặt</label>
        <input type="date" name="ngay" class="form-control" value="<?= htmlspecialchars($ngay_f) ?>">
      </div>
      <div>
        <label class="form-label mb-1">Tình trạng</label>
        <select name="trang_thai" class="form-select">
          <option value="">-- Tất cả --</option>
          <?php foreach ($status_label as $k => $v): ?>
          <option value="<?= $k ?>" <?= $trang_thai_f === $k ? 'selected' : '' ?>>
            <?= $v['label'] ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <button type="submit" class="btn btn-secondary">
          <i class="bi bi-search"></i> Lọc
        </button>
        <a href="don-hang.php" class="btn btn-outline-secondary ms-1">Xóa lọc</a>
      </div>
    </form>

    <div class="row g-4">
      <!-- Danh sách đơn hàng -->
      <div class="col-lg-<?= $view_dh ? '5' : '12' ?>">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-white"><h4>Danh sách đơn hàng</h4></div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-hover mb-0">
                <thead>
                  <tr>
                    <th>Mã ĐH</th>
                    <th>Khách hàng</th>
                    <th>Ngày đặt</th>
                    <th>Tổng tiền</th>
                    <th>Tình trạng</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody>
                  <?php if ($don_hang_list && $don_hang_list->num_rows > 0):
                    while ($dh = $don_hang_list->fetch_assoc()):
                      $st = $status_label[$dh['trang_thai']] ?? ['label' => $dh['trang_thai'], 'class' => 'bg-secondary'];
                  ?>
                  <tr class="<?= $view_dh == $dh['ma_dh'] ? 'table-primary' : '' ?>">
                    <td>#<?= $dh['ma_dh'] ?></td>
                    <td><?= htmlspecialchars($dh['ho_ten']) ?></td>
                    <td><?= date('d/m/Y', strtotime($dh['ngay_dat'])) ?></td>
                    <td><?= number_format($dh['tong_tien'], 0, ',', '.') ?></td>
                    <td><span class="badge <?= $st['class'] ?>"><?= $st['label'] ?></span></td>
                    <td>
                      <a href="don-hang.php?view=<?= $dh['ma_dh'] ?>&trang_thai=<?= urlencode($trang_thai_f) ?>&ngay=<?= urlencode($ngay_f) ?>"
                         class="btn btn-sm btn-outline-primary">Chi tiết</a>
                    </td>
                  </tr>
                  <?php endwhile;
                  else: ?>
                  <tr><td colspan="6" class="text-center text-muted py-3">Không có đơn hàng nào.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Chi tiết đơn hàng -->
      <?php if ($view_dh && $dh_detail): ?>
      <div class="col-lg-7">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-white">
            <h4>Chi tiết đơn hàng #<?= $view_dh ?></h4>
          </div>
          <div class="card-body">
            <div class="row mb-3">
              <div class="col-md-6">
                <p><strong>Khách hàng:</strong> <?= htmlspecialchars($dh_detail['ho_ten']) ?></p>
                <p><strong>Email:</strong> <?= htmlspecialchars($dh_detail['email']) ?></p>
                <p><strong>SĐT:</strong> <?= htmlspecialchars($dh_detail['dien_thoai']) ?></p>
              </div>
              <div class="col-md-6">
                <p><strong>Địa chỉ giao:</strong> <?= htmlspecialchars($dh_detail['dia_chi_giao']) ?></p>
                <p><strong>Ngày đặt:</strong> <?= date('d/m/Y H:i', strtotime($dh_detail['ngay_dat'])) ?></p>
                <p><strong>PTTT:</strong> <?= htmlspecialchars($dh_detail['phuong_thuc_tt'] ?? '') ?></p>
              </div>
            </div>

            <?php if ($dh_detail['ghi_chu']): ?>
            <p><strong>Ghi chú:</strong> <?= htmlspecialchars($dh_detail['ghi_chu']) ?></p>
            <?php endif; ?>

            <!-- Sản phẩm trong đơn -->
            <div class="table-responsive mb-3">
              <table class="table table-sm">
                <thead>
                  <tr><th>Sản phẩm</th><th>SL</th><th>Đơn giá</th><th>Thành tiền</th></tr>
                </thead>
                <tbody>
                  <?php while ($ct = $ct_dh_list->fetch_assoc()): ?>
                  <tr>
                    <td><?= htmlspecialchars($ct['ten_sp']) ?></td>
                    <td><?= $ct['so_luong'] ?></td>
                    <td><?= number_format($ct['gia_ban'], 0, ',', '.') ?></td>
                    <td><?= number_format($ct['so_luong'] * $ct['gia_ban'], 0, ',', '.') ?></td>
                  </tr>
                  <?php endwhile; ?>
                </tbody>
                <tfoot>
                  <tr>
                    <th colspan="3" class="text-end">Tổng cộng:</th>
                    <th><?= number_format($dh_detail['tong_tien'], 0, ',', '.') ?> VNĐ</th>
                  </tr>
                </tfoot>
              </table>
            </div>

            <!-- Cập nhật trạng thái -->
            <form method="POST" class="d-flex gap-2 align-items-center">
              <input type="hidden" name="action" value="update_status">
              <input type="hidden" name="ma_dh" value="<?= $view_dh ?>">
              <select name="trang_thai" class="form-select" style="width:auto">
                <?php foreach ($status_label as $k => $v): ?>
                <option value="<?= $k ?>" <?= $dh_detail['trang_thai'] === $k ? 'selected' : '' ?>>
                  <?= $v['label'] ?>
                </option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn btn-primary">Cập nhật</button>
            </form>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php require_once 'includes/footer.php'; ?>