<?php
// ===================== XỬ LÝ POST (đặt TRƯỚC include header) =====================
require_once '../includes/db.php';
$db  = get_db();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Tạo phiếu nhập mới (trang_thai = 0 = đang nhập)
    if ($action === 'create_phieu') {
        $ghi_chu = trim($_POST['ghi_chu'] ?? '');
        $stmt = $db->prepare("INSERT INTO phieu_nhap (ngay_nhap, ghi_chu, trang_thai) VALUES (NOW(), ?, 0)");
        $stmt->bind_param('s', $ghi_chu);
        $stmt->execute();
        $ma_phieu = $db->insert_id;

        // Thêm các sản phẩm được chọn ngay khi tạo phiếu
        $sp_ids    = $_POST['sp_ids']    ?? [];
        $so_luongs = $_POST['so_luongs'] ?? [];
        $gia_nhaps = $_POST['gia_nhaps'] ?? [];

        if (!empty($sp_ids)) {
            $stmt_item = $db->prepare("INSERT INTO chi_tiet_phieu_nhap (ma_phieu, ma_sp, so_luong, gia_nhap) VALUES (?,?,?,?)");
            foreach ($sp_ids as $i => $ma_sp_i) {
                $ma_sp_i   = intval($ma_sp_i);
                $so_luong  = intval($so_luongs[$i] ?? 0);
                $gia_nhap  = floatval($gia_nhaps[$i] ?? 0);
                if ($ma_sp_i > 0 && $so_luong > 0 && $gia_nhap > 0) {
                    $stmt_item->bind_param('iiid', $ma_phieu, $ma_sp_i, $so_luong, $gia_nhap);
                    $stmt_item->execute();
                }
            }
        }

        $msg = "Da tao phieu nhap #$ma_phieu thanh cong!";
        header('Location: nhap-hang.php?view=' . $ma_phieu . '&msg=' . urlencode($msg));
        exit;
    }

    // Sửa ghi chú phiếu
    if ($action === 'edit_phieu') {
        $ma_phieu = intval($_POST['ma_phieu']);
        $ghi_chu  = trim($_POST['ghi_chu'] ?? '');
        $phieu = $db->query("SELECT trang_thai FROM phieu_nhap WHERE ma_phieu=$ma_phieu")->fetch_assoc();
        if ($phieu && intval($phieu['trang_thai']) === 0) {
            $stmt = $db->prepare("UPDATE phieu_nhap SET ghi_chu=? WHERE ma_phieu=?");
            $stmt->bind_param('si', $ghi_chu, $ma_phieu);
            $stmt->execute();
            $msg = "Da cap nhat phieu nhap #$ma_phieu!";
        }
        header('Location: nhap-hang.php?view=' . $ma_phieu . '&msg=' . urlencode($msg));
        exit;
    }

    // Xóa phiếu (chỉ khi trang_thai = 0)
    if ($action === 'delete_phieu') {
        $ma_phieu = intval($_POST['ma_phieu']);
        $phieu = $db->query("SELECT trang_thai FROM phieu_nhap WHERE ma_phieu=$ma_phieu")->fetch_assoc();
        if ($phieu && intval($phieu['trang_thai']) === 0) {
            $db->query("DELETE FROM chi_tiet_phieu_nhap WHERE ma_phieu=$ma_phieu");
            $db->query("DELETE FROM phieu_nhap WHERE ma_phieu=$ma_phieu");
            $msg = "Da xoa phieu nhap #$ma_phieu.";
        } else {
            $msg = "Khong the xoa phieu da hoan thanh!";
        }
        header('Location: nhap-hang.php?msg=' . urlencode($msg));
        exit;
    }

    // Thêm SP vào phiếu
    if ($action === 'add_item') {
        $ma_phieu  = intval($_POST['ma_phieu']);
        $ma_sp     = intval($_POST['ma_sp']);
        $so_luong  = intval($_POST['so_luong']);
        $gia_nhap  = floatval($_POST['gia_nhap']);
        $phieu = $db->query("SELECT trang_thai FROM phieu_nhap WHERE ma_phieu=$ma_phieu")->fetch_assoc();
        if ($phieu && intval($phieu['trang_thai']) === 0 && $so_luong > 0 && $gia_nhap > 0 && $ma_sp > 0) {
            $existing = $db->query("SELECT ma_ctpn FROM chi_tiet_phieu_nhap WHERE ma_phieu=$ma_phieu AND ma_sp=$ma_sp")->fetch_assoc();
            if ($existing) {
                $db->query("UPDATE chi_tiet_phieu_nhap SET so_luong=so_luong+$so_luong, gia_nhap=$gia_nhap WHERE ma_phieu=$ma_phieu AND ma_sp=$ma_sp");
                $msg = 'Da cap nhat so luong san pham trong phieu!';
            } else {
                $stmt = $db->prepare("INSERT INTO chi_tiet_phieu_nhap (ma_phieu, ma_sp, so_luong, gia_nhap) VALUES (?,?,?,?)");
                $stmt->bind_param('iiid', $ma_phieu, $ma_sp, $so_luong, $gia_nhap);
                $stmt->execute();
                $msg = 'Da them san pham vao phieu nhap!';
            }
        }
        header('Location: nhap-hang.php?view=' . $ma_phieu . '&msg=' . urlencode($msg));
        exit;
    }

    // Sửa item trong phiếu
    if ($action === 'edit_item') {
        $ma_ctpn  = intval($_POST['ma_ctpn']);
        $ma_phieu = intval($_POST['ma_phieu']);
        $so_luong = intval($_POST['so_luong']);
        $gia_nhap = floatval($_POST['gia_nhap']);
        $phieu = $db->query("SELECT trang_thai FROM phieu_nhap WHERE ma_phieu=$ma_phieu")->fetch_assoc();
        if ($phieu && intval($phieu['trang_thai']) === 0 && $so_luong > 0 && $gia_nhap > 0) {
            $db->query("UPDATE chi_tiet_phieu_nhap SET so_luong=$so_luong, gia_nhap=$gia_nhap WHERE ma_ctpn=$ma_ctpn");
            $msg = 'Da cap nhat san pham trong phieu!';
        }
        header('Location: nhap-hang.php?view=' . $ma_phieu . '&msg=' . urlencode($msg));
        exit;
    }

    // Xóa item khỏi phiếu
    if ($action === 'remove_item') {
        $ma_ctpn  = intval($_POST['ma_ctpn']);
        $ma_phieu = intval($_POST['ma_phieu']);
        $phieu = $db->query("SELECT trang_thai FROM phieu_nhap WHERE ma_phieu=$ma_phieu")->fetch_assoc();
        if ($phieu && intval($phieu['trang_thai']) === 0) {
            $db->query("DELETE FROM chi_tiet_phieu_nhap WHERE ma_ctpn=$ma_ctpn");
        }
        header('Location: nhap-hang.php?view=' . $ma_phieu);
        exit;
    }

    // Hoàn thành phiếu nhập — stored procedure dùng trang_thai=0 để check, tự set =1 khi xong
    if ($action === 'hoan_thanh') {
        $ma_phieu = intval($_POST['ma_phieu']);
        $count_items = $db->query("SELECT COUNT(*) FROM chi_tiet_phieu_nhap WHERE ma_phieu=$ma_phieu")->fetch_row()[0];
        if ($count_items == 0) {
            $msg = "Phieu nhap khong co san pham nao, khong the hoan thanh!";
            header('Location: nhap-hang.php?view=' . $ma_phieu . '&msg=' . urlencode($msg));
            exit;
        }
        $db->query("CALL hoan_thanh_phieu_nhap($ma_phieu)");
        $msg = "Phieu nhap #$ma_phieu da hoan thanh va nhap vao kho!";
        header('Location: nhap-hang.php?msg=' . urlencode($msg));
        exit;
    }

    // Cập nhật tỉ lệ lợi nhuận
    if ($action === 'update_loi_nhuan') {
        $ma_sp = intval($_POST['ma_sp']);
        $ti_le = floatval($_POST['ti_le_loi_nhuan']);
        $stmt  = $db->prepare("UPDATE san_pham SET ty_le_loi_nhuan=? WHERE ma_sp=?");
        $stmt->bind_param('di', $ti_le, $ma_sp);
        $stmt->execute();
        $msg = 'Da cap nhat ti le loi nhuan!';
        header('Location: nhap-hang.php?tab=gia_ban&msg=' . urlencode($msg));
        exit;
    }
}

// ===================== INCLUDE HEADER =====================
$page_title = 'Quản lý nhập hàng';
$body_class = 'login-page';
$extra_css  = ['admin.css'];
require_once 'includes/header.php';

if (isset($_GET['msg'])) $msg = $_GET['msg'];

$view_phieu   = intval($_GET['view'] ?? 0);
$search_phieu = trim($_GET['search_phieu'] ?? '');
$active_tab   = $_GET['tab'] ?? 'phieu';

// Danh sách phiếu nhập
$where_search = '';
if ($search_phieu !== '') {
    $s = $db->real_escape_string($search_phieu);
    $where_search = "WHERE pn.ma_phieu LIKE '%$s%' OR pn.ghi_chu LIKE '%$s%' OR DATE_FORMAT(pn.ngay_nhap,'%d/%m/%Y') LIKE '%$s%'";
}
$phieu_list = $db->query("SELECT pn.*, COUNT(ct.ma_ctpn) as so_sp
                           FROM phieu_nhap pn
                           LEFT JOIN chi_tiet_phieu_nhap ct ON pn.ma_phieu=ct.ma_phieu
                           $where_search
                           GROUP BY pn.ma_phieu
                           ORDER BY pn.ma_phieu DESC");

// Chi tiết phiếu đang xem
$phieu_detail = null;
$ct_list = null;
if ($view_phieu) {
    $phieu_detail = $db->query("SELECT * FROM phieu_nhap WHERE ma_phieu=$view_phieu")->fetch_assoc();
    if ($phieu_detail) {
        $phieu_detail['trang_thai'] = intval($phieu_detail['trang_thai']); // 0=đang nhập, 1=hoàn thành
        $ct_list = $db->query("SELECT ct.*, sp.ten_sp FROM chi_tiet_phieu_nhap ct
                               JOIN san_pham sp ON ct.ma_sp=sp.ma_sp
                               WHERE ct.ma_phieu=$view_phieu ORDER BY ct.ma_ctpn ASC");
    }
}

// Tất cả sản phẩm (cho dropdown chọn SP)
$sp_list_all = $db->query("SELECT ma_sp, ten_sp, gia_nhap_bq FROM san_pham ORDER BY ten_sp");
$sp_arr = [];
while ($sp = $sp_list_all->fetch_assoc()) $sp_arr[] = $sp;

// Dữ liệu tab giá bán
$gia_ban_list = null;
if ($active_tab === 'gia_ban') {
    $search_gb = trim($_GET['search_gb'] ?? '');
    $where_gb  = $search_gb !== '' ? "AND sp.ten_sp LIKE '%" . $db->real_escape_string($search_gb) . "%'" : '';
    $gia_ban_list = $db->query("
        SELECT sp.ma_sp, sp.ten_sp, sp.ty_le_loi_nhuan,
               sp.gia_nhap_bq AS gia_von,
               CASE WHEN sp.gia_nhap_bq > 0
                    THEN ROUND(sp.gia_nhap_bq * (1 + sp.ty_le_loi_nhuan / 100), 0)
                    ELSE 0 END AS gia_ban_hien_tai
        FROM san_pham sp
        WHERE 1=1 $where_gb
        ORDER BY sp.ten_sp
    ");
}

// Tra cứu lô hàng (trang_thai=1 là hoàn thành)
$lo_hang_list = null;
$sp_tracuu    = intval($_GET['sp_tracuu'] ?? 0);
if ($active_tab === 'gia_ban' && $sp_tracuu) {
    $lo_hang_list = $db->query("
        SELECT pn.ma_phieu, pn.ngay_nhap, ct.so_luong, ct.gia_nhap,
               sp.ty_le_loi_nhuan,
               ct.gia_nhap * (1 + sp.ty_le_loi_nhuan/100) AS gia_ban
        FROM chi_tiet_phieu_nhap ct
        JOIN phieu_nhap pn ON ct.ma_phieu=pn.ma_phieu
        JOIN san_pham sp ON ct.ma_sp=sp.ma_sp
        WHERE ct.ma_sp=$sp_tracuu AND pn.trang_thai=1
        ORDER BY pn.ngay_nhap DESC
    ");
}

// Dữ liệu tab báo cáo
$bao_cao_list   = null;
$sp_detail_list = null;
$sp_bc          = intval($_GET['sp_bc'] ?? 0);
if ($active_tab === 'bao_cao') {
    $tu_ngay   = $_GET['tu_ngay']  ?? date('Y-m-01');
    $den_ngay  = $_GET['den_ngay'] ?? date('Y-m-d');
    $search_bc = trim($_GET['search_bc'] ?? '');
    $where_bc  = $search_bc !== '' ? "AND sp.ten_sp LIKE '%" . $db->real_escape_string($search_bc) . "%'" : '';
    $TRANG_THAI_HUY = 3; // don_hang: 3 = hủy

    $bao_cao_list = $db->query("
        SELECT * FROM (
            SELECT sp.ma_sp, sp.ten_sp,
                   COALESCE(SUM(CASE WHEN pn.trang_thai=1
                                AND DATE(pn.ngay_nhap) BETWEEN '$tu_ngay' AND '$den_ngay'
                                THEN ct.so_luong ELSE 0 END), 0) AS tong_nhap,
                   COALESCE((SELECT SUM(ctdh.so_luong)
                             FROM chi_tiet_don_hang ctdh
                             JOIN don_hang dh ON ctdh.ma_dh=dh.ma_dh
                             WHERE ctdh.ma_sp=sp.ma_sp
                               AND dh.trang_thai != $TRANG_THAI_HUY
                               AND DATE(dh.ngay_dat) BETWEEN '$tu_ngay' AND '$den_ngay'), 0) AS tong_xuat
            FROM san_pham sp
            LEFT JOIN chi_tiet_phieu_nhap ct ON ct.ma_sp=sp.ma_sp
            LEFT JOIN phieu_nhap pn ON ct.ma_phieu=pn.ma_phieu
            WHERE 1=1 $where_bc
            GROUP BY sp.ma_sp, sp.ten_sp
        ) AS sub
        ORDER BY (sub.tong_nhap + sub.tong_xuat) DESC
    ");

    if ($sp_bc) {
        $sp_detail_list = [
            'nhap' => $db->query("
                SELECT pn.ma_phieu, pn.ngay_nhap, ct.so_luong, ct.gia_nhap
                FROM chi_tiet_phieu_nhap ct
                JOIN phieu_nhap pn ON ct.ma_phieu=pn.ma_phieu
                WHERE ct.ma_sp=$sp_bc AND pn.trang_thai=1
                  AND DATE(pn.ngay_nhap) BETWEEN '$tu_ngay' AND '$den_ngay'
                ORDER BY pn.ngay_nhap DESC
            "),
            'xuat' => $db->query("
                SELECT dh.ma_dh, dh.ngay_dat, ctdh.so_luong, ctdh.gia_ban
                FROM chi_tiet_don_hang ctdh
                JOIN don_hang dh ON ctdh.ma_dh=dh.ma_dh
                WHERE ctdh.ma_sp=$sp_bc AND dh.trang_thai != $TRANG_THAI_HUY
                  AND DATE(dh.ngay_dat) BETWEEN '$tu_ngay' AND '$den_ngay'
                ORDER BY dh.ngay_dat DESC
            "),
            'sp_name' => $db->query("SELECT ten_sp FROM san_pham WHERE ma_sp=$sp_bc")->fetch_assoc()['ten_sp'] ?? "SP #$sp_bc"
        ];
    }
}
?>

<style>
.modal-backdrop { z-index: 1040 !important; }
.modal          { z-index: 1050 !important; }
.action-icons   { display:flex; gap:10px; align-items:center; justify-content:center; }
.icon-btn {
  background:none!important; border:none!important; padding:4px 6px!important;
  margin:0!important; cursor:pointer; font-size:1.25rem;
  transition:transform .2s,color .2s; line-height:1;
  outline:none!important; box-shadow:none!important; border-radius:6px;
}
.icon-btn:hover { transform:scale(1.25); filter:brightness(1.2); }
.edit-icon   { color:#fd7e14!important; }
.view-icon   { color:#0d6efd!important; }
.delete-icon { color:#dc3545!important; }
.done-icon   { color:#198754!important; }
.table td    { vertical-align:middle!important; }
.search-container button[type="submit"],
.search-container button.btn-dark {
  background-color:#21252970!important; border-color:#212529!important;
  color:#fff!important; box-shadow:none!important;
}
.search-container button[type="submit"]:hover,
.search-container button.btn-dark:hover {
  background-color:#495057!important; border-color:#495057!important;
}
.btn-add-custom {
  background:linear-gradient(135deg,#0101015d,#000);
  color:#fff!important; border:none; padding:8px 20px; border-radius:8px;
  font-weight:600; transition:opacity .2s; cursor:pointer;
  display:inline-flex; align-items:center; gap:8px;
}
.btn-add-custom:hover { opacity:.85; color:#fff!important; }
.modal-header-custom {
  background:linear-gradient(135deg,#3a3a3a 0%,#000 100%);
  color:#fff; border-radius:12px 12px 0 0;
}
.modal-header-custom .btn-close { filter:invert(1); }
.modal-content { border-radius:12px; border:none; box-shadow:0 20px 60px rgba(0,0,0,.2); }
.form-label    { font-weight:600; font-size:.875rem; color:#495057; }
.form-control:focus,.form-select:focus { border-color:#3c3c3e; box-shadow:0 0 0 .2rem rgba(0,0,0,.18); }
.nav-tabs .nav-link { color:#495057; font-weight:600; }
.nav-tabs .nav-link.active { color:#000; border-bottom:3px solid #000; }
.badge-dang-nhap  { background:#fff3cd; color:#856404; border:1px solid #ffc107; }
.badge-hoan-thanh { background:#d1e7dd; color:#0a3622; border:1px solid #198754; }
.table-active-row { background-color:#e7f1ff!important; }
.search-phieu-form .form-control { border-radius:8px 0 0 8px; }
.search-phieu-form button        { border-radius:0 8px 8px 0; }

/* === Modal tạo phiếu === */
#createModal .modal-dialog { max-width:800px; }
.sp-select-table th, .sp-select-table td { font-size:.84rem; padding:6px 10px; vertical-align:middle; }
.sp-select-table thead { position:sticky; top:0; background:#f8f9fa; z-index:2; }
.sp-search-wrap { position:relative; }
.sp-dropdown {
  position:absolute; top:100%; left:0; right:0; z-index:9999;
  background:#fff; border:1px solid #ffffff; border-radius:0 0 8px 8px;
  max-height:210px; overflow-y:auto; box-shadow:0 4px 12px rgba(0,0,0,.12);
}
.sp-item { padding:7px 12px; cursor:pointer; font-size:.875rem; border-bottom:1px solid #f0f0f0; }
.sp-item:hover { background:#f0f4ff; }
.btn-remove-sp-row {
  background:none; border:none; color:#dc3545; font-size:1.1rem;
  cursor:pointer; padding:2px 6px; border-radius:4px; transition:background .15s;
}
.btn-remove-sp-row:hover { background:#ffe3e3; }
.qty-input, .price-input {
  border:1px solid #dee2e6; border-radius:6px; padding:4px 8px;
  font-size:.84rem; width:100%;
}
</style>

<main class="main">
  <div class="page-title light-background">
    <div class="container d-lg-flex justify-content-between align-items-center">
      <h1 class="mb-2 mb-lg-0">Quản lý nhập hàng</h1>
      <nav class="breadcrumbs">
        <ol>
          <li><a href="index.php">Trang chủ</a></li>
          <li class="current">Nhập hàng</li>
        </ol>
      </nav>
    </div>
  </div>

  <div class="container-manage-import-products">

    <?php if ($msg): ?>
    <div class="alert alert-info alert-dismissible fade show mt-3">
      <?= htmlspecialchars($msg) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php $self = basename($_SERVER['PHP_SELF']); ?>
    <ul class="nav nav-tabs mt-3 mb-4">
      <li class="nav-item">
        <a class="nav-link <?= $active_tab==='phieu'?'active':'' ?>" href="<?=$self?>?tab=phieu">
          <i class="bi bi-clipboard-check me-1"></i> Phiếu nhập hàng
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?= $active_tab==='bao_cao'?'active':'' ?>" href="<?=$self?>?tab=bao_cao">
          <i class="bi bi-bar-chart-line me-1"></i> Báo cáo nhập/xuất
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?= $active_tab==='gia_ban'?'active':'' ?>" href="<?=$self?>?tab=gia_ban">
          <i class="bi bi-tags me-1"></i> Quản lý giá bán
        </a>
      </li>
    </ul>

    <!-- ====== TAB: PHIẾU NHẬP ====== -->
    <?php if ($active_tab === 'phieu'): ?>
    <div class="row g-4">

      <div class="col-lg-<?= $view_phieu ? '5' : '12' ?>">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0 fw-semibold">Danh sách phiếu nhập</h5>
            <button class="btn-add-custom"
              onclick="new bootstrap.Modal(document.getElementById('createModal')).show()">
              <i class="bi bi-plus-circle"></i> Tạo phiếu mới
            </button>
          </div>
          <div class="card-body pb-0">
            <form method="GET" class="d-flex search-container search-phieu-form mb-3" style="max-width:420px">
              <input type="hidden" name="tab" value="phieu">
              <input type="text" name="search_phieu" class="form-control form-control-sm"
                     placeholder="Tìm theo mã, ngày, ghi chú..."
                     value="<?= htmlspecialchars($search_phieu) ?>">
              <button type="submit" class="btn btn-sm btn-dark"><i class="bi bi-search"></i></button>
              <?php if ($search_phieu): ?>
              <a href="<?=$self?>?tab=phieu" class="btn btn-sm btn-outline-secondary ms-1"><i class="bi bi-x"></i></a>
              <?php endif; ?>
            </form>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                  <tr>
                    <th>Mã phiếu</th><th>Ngày nhập</th><th>Số SP</th>
                    <th>Ghi chú</th><th>Trạng thái</th><th class="text-center">Thao tác</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if ($phieu_list && $phieu_list->num_rows > 0):
                    while ($p = $phieu_list->fetch_assoc()):
                      $is_pending = intval($p['trang_thai']) === 0;
                  ?>
                  <tr class="<?= $view_phieu==$p['ma_phieu']?'table-active-row':'' ?>">
                    <td><strong>#<?= $p['ma_phieu'] ?></strong></td>
                    <td><?= date('d/m/Y', strtotime($p['ngay_nhap'])) ?></td>
                    <td><?= $p['so_sp'] ?></td>
                    <td class="text-muted small"><?= htmlspecialchars($p['ghi_chu']??'') ?></td>
                    <td>
                      <?php if (!$is_pending): ?>
                        <span class="badge badge-hoan-thanh">Hoàn thành</span>
                      <?php else: ?>
                        <span class="badge badge-dang-nhap">Đang nhập</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <div class="action-icons">
                        <a href="<?=$self?>?tab=phieu&view=<?=$p['ma_phieu']?>"
                           class="icon-btn view-icon" title="Xem / Sửa"><i class="bi bi-eye"></i></a>
                        <?php if ($is_pending): ?>
                        <form method="POST" style="display:inline;margin:0">
                          <input type="hidden" name="action" value="delete_phieu">
                          <input type="hidden" name="ma_phieu" value="<?=$p['ma_phieu']?>">
                          <button class="icon-btn delete-icon" type="submit"
                            onclick="return confirm('Xóa phiếu nhập #<?=$p['ma_phieu']?>?')">
                            <i class="bi bi-trash3"></i>
                          </button>
                        </form>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                  <?php endwhile; else: ?>
                  <tr><td colspan="6" class="text-center text-muted py-4">
                    <?= $search_phieu ? 'Không tìm thấy phiếu nào phù hợp.' : 'Chưa có phiếu nhập nào.' ?>
                  </td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <?php if ($view_phieu && $phieu_detail): ?>
      <div class="col-lg-7">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0 fw-semibold">
              Phiếu nhập <strong>#<?=$view_phieu?></strong>
              <?php if ($phieu_detail['trang_thai']===1): ?>
                <span class="badge badge-hoan-thanh ms-2">Hoàn thành</span>
              <?php else: ?>
                <span class="badge badge-dang-nhap ms-2">Đang nhập</span>
              <?php endif; ?>
            </h5>
            <div class="d-flex gap-2 flex-wrap">
              <?php if ($phieu_detail['trang_thai']===0): ?>
              <button class="btn-add-custom btn btn-sm"
                onclick="new bootstrap.Modal(document.getElementById('editPhieuModal')).show()">
                <i class="bi bi-pencil"></i> Sửa phiếu
              </button>
              <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="hoan_thanh">
                <input type="hidden" name="ma_phieu" value="<?=$view_phieu?>">
                <button class="btn btn-success btn-sm" type="submit"
                  onclick="return confirm('Hoàn thành phiếu nhập? Tồn kho sẽ được cập nhật và không thể hoàn tác!')">
                  <i class="bi bi-check-circle"></i> Hoàn thành phiếu
                </button>
              </form>
              <?php endif; ?>
              <a href="<?=$self?>?tab=phieu" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-x"></i> Đóng
              </a>
            </div>
          </div>
          <div class="card-body">
            <p class="text-muted mb-3 small">
              <i class="bi bi-calendar3 me-1"></i>
              Ngày nhập: <strong><?= date('d/m/Y H:i', strtotime($phieu_detail['ngay_nhap'])) ?></strong>
              <?php if ($phieu_detail['ghi_chu']): ?>
              &nbsp;|&nbsp;<i class="bi bi-chat-left-text me-1"></i><?= htmlspecialchars($phieu_detail['ghi_chu']) ?>
              <?php endif; ?>
            </p>

            <?php if ($phieu_detail['trang_thai']===0): ?>
            <div class="p-3 bg-light rounded mb-3">
              <label class="form-label mb-2 fw-semibold">
                <i class="bi bi-plus-circle me-1 text-primary"></i>Thêm sản phẩm vào phiếu
              </label>
              <form method="POST" class="row g-2" onsubmit="return validateAddItem()">
                <input type="hidden" name="action" value="add_item">
                <input type="hidden" name="ma_phieu" value="<?=$view_phieu?>">
                <div class="col-12 col-md-5">
                  <div class="sp-search-wrap">
                    <input type="text" id="spSearch" class="form-control form-control-sm"
                           placeholder="🔍 Gõ tên sản phẩm..." autocomplete="off">
                    <div id="spDropdown" class="sp-dropdown" style="display:none"></div>
                  </div>
                  <input type="hidden" name="ma_sp" id="selectedSpId">
                  <small id="selectedSpName" class="text-success fw-semibold mt-1 d-block" style="font-size:.8rem;min-height:1.2rem;"></small>
                </div>
                <div class="col-5 col-md-2">
                  <input type="number" name="so_luong" class="form-control form-control-sm"
                         placeholder="Số lượng" min="1" required>
                </div>
                <div class="col-7 col-md-4">
                  <input type="number" name="gia_nhap" id="inp_gia_nhap"
                         class="form-control form-control-sm"
                         placeholder="Giá nhập (đ)" min="1" step="1000" required>
                </div>
                <div class="col-12 col-md-1 d-grid">
                  <button type="submit" class="btn btn-primary btn-sm" title="Thêm vào phiếu">
                    <i class="bi bi-plus-lg"></i>
                  </button>
                </div>
              </form>
            </div>
            <?php endif; ?>

            <div class="table-responsive">
              <table class="table table-sm table-hover align-middle">
                <thead class="table-light">
                  <tr>
                    <th>Sản phẩm</th>
                    <th class="text-center">SL</th>
                    <th class="text-end">Giá nhập</th>
                    <th class="text-end">Thành tiền</th>
                    <?php if ($phieu_detail['trang_thai']===0): ?><th class="text-center">Thao tác</th><?php endif; ?>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $tong = 0;
                  if ($ct_list && $ct_list->num_rows > 0):
                    while ($ct = $ct_list->fetch_assoc()):
                      $tt = $ct['so_luong'] * $ct['gia_nhap'];
                      $tong += $tt;
                  ?>
                  <tr>
                    <td><?= htmlspecialchars($ct['ten_sp']) ?></td>
                    <td class="text-center"><?= number_format($ct['so_luong']) ?></td>
                    <td class="text-end"><?= number_format($ct['gia_nhap'],0,',','.') ?>đ</td>
                    <td class="text-end"><?= number_format($tt,0,',','.') ?>đ</td>
                    <?php if ($phieu_detail['trang_thai']===0): ?>
                    <td>
                      <div class="action-icons">
                        <button class="icon-btn edit-icon"
                          onclick="openEditItem(<?=$ct['ma_ctpn']?>,<?=$view_phieu?>,'<?=addslashes($ct['ten_sp'])?>',<?=$ct['so_luong']?>,<?=$ct['gia_nhap']?>)">
                          <i class="bi bi-pencil-square"></i>
                        </button>
                        <form method="POST" style="display:inline;margin:0">
                          <input type="hidden" name="action" value="remove_item">
                          <input type="hidden" name="ma_ctpn" value="<?=$ct['ma_ctpn']?>">
                          <input type="hidden" name="ma_phieu" value="<?=$view_phieu?>">
                          <button class="icon-btn delete-icon" type="submit"
                            onclick="return confirm('Xóa sản phẩm này khỏi phiếu?')">
                            <i class="bi bi-trash3"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                    <?php endif; ?>
                  </tr>
                  <?php endwhile; else: ?>
                  <tr><td colspan="5" class="text-center text-muted py-3">Chưa có sản phẩm nào trong phiếu.</td></tr>
                  <?php endif; ?>
                </tbody>
                <?php if ($tong > 0): ?>
                <tfoot class="table-light">
                  <tr>
                    <th colspan="3" class="text-end">Tổng cộng:</th>
                    <th class="text-end text-danger"><?= number_format($tong,0,',','.') ?> VNĐ</th>
                    <?php if ($phieu_detail['trang_thai']===0): ?><th></th><?php endif; ?>
                  </tr>
                </tfoot>
                <?php endif; ?>
              </table>
            </div>
          </div>
        </div>
      </div>
      <?php elseif ($view_phieu && !$phieu_detail): ?>
      <div class="col-lg-7">
        <div class="alert alert-warning">Không tìm thấy phiếu nhập #<?=$view_phieu?>.</div>
      </div>
      <?php endif; ?>

    </div>
    <?php endif; ?>

    <!-- ====== TAB: BÁO CÁO ====== -->
    <?php if ($active_tab === 'bao_cao'): ?>
    <div class="row g-4">
      <div class="col-12">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-white">
            <h5 class="mb-0 fw-semibold"><i class="bi bi-bar-chart-line me-2"></i>Báo cáo nhập/xuất theo kỳ</h5>
          </div>
          <div class="card-body">
            <form method="GET" class="row g-2 align-items-end mb-4">
              <input type="hidden" name="tab" value="bao_cao">
              <div class="col-auto">
                <label class="form-label">Từ ngày</label>
                <input type="date" name="tu_ngay" class="form-control form-control-sm"
                       value="<?= htmlspecialchars($_GET['tu_ngay']??date('Y-m-01')) ?>">
              </div>
              <div class="col-auto">
                <label class="form-label">Đến ngày</label>
                <input type="date" name="den_ngay" class="form-control form-control-sm"
                       value="<?= htmlspecialchars($_GET['den_ngay']??date('Y-m-d')) ?>">
              </div>
              <div class="col-auto">
                <label class="form-label">Tìm sản phẩm</label>
                <input type="text" name="search_bc" class="form-control form-control-sm"
                       placeholder="Tên sản phẩm..."
                       value="<?= htmlspecialchars($_GET['search_bc']??'') ?>">
              </div>
              <div class="col-auto">
                <button type="submit" class="btn-add-custom"><i class="bi bi-search"></i> Xem báo cáo</button>
              </div>
            </form>
            <div class="table-responsive">
              <table class="table table-hover align-middle">
                <thead class="table-light">
                  <tr>
                    <th>Sản phẩm</th>
                    <th class="text-center">Tổng nhập</th>
                    <th class="text-center">Tổng xuất</th>
                    <th class="text-center">Chi tiết</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if ($bao_cao_list && $bao_cao_list->num_rows > 0):
                    while ($bc = $bao_cao_list->fetch_assoc()):
                      if ($bc['tong_nhap']==0 && $bc['tong_xuat']==0) continue;
                  ?>
                  <tr class="<?= $sp_bc==$bc['ma_sp']?'table-active-row':'' ?>">
                    <td class="fw-semibold"><?= htmlspecialchars($bc['ten_sp']) ?></td>
                    <td class="text-center">
                      <?= $bc['tong_nhap']>0
                        ? '<span class="badge bg-primary">'  .number_format($bc['tong_nhap']).'</span>'
                        : '<span class="text-muted">—</span>' ?>
                    </td>
                    <td class="text-center">
                      <?= $bc['tong_xuat']>0
                        ? '<span class="badge bg-warning text-dark">'.number_format($bc['tong_xuat']).'</span>'
                        : '<span class="text-muted">—</span>' ?>
                    </td>
                    <td class="text-center">
                      <a href="<?=$self?>?tab=bao_cao&tu_ngay=<?=urlencode($_GET['tu_ngay']??date('Y-m-01'))?>&den_ngay=<?=urlencode($_GET['den_ngay']??date('Y-m-d'))?>&sp_bc=<?=$bc['ma_sp']?>"
                         class="icon-btn view-icon"><i class="bi bi-list-ul"></i></a>
                    </td>
                  </tr>
                  <?php endwhile; else: ?>
                  <tr><td colspan="4" class="text-center text-muted py-4">Không có dữ liệu.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <?php if ($sp_bc && $sp_detail_list): ?>
      <div class="col-12">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-box-seam me-2"></i>Chi tiết: <strong><?= htmlspecialchars($sp_detail_list['sp_name']) ?></strong></h5>
            <a href="<?=$self?>?tab=bao_cao&tu_ngay=<?=urlencode($_GET['tu_ngay']??'')?>&den_ngay=<?=urlencode($_GET['den_ngay']??'')?>"
               class="btn btn-sm btn-outline-secondary"><i class="bi bi-x"></i> Đóng</a>
          </div>
          <div class="card-body">
            <div class="row g-4">
              <div class="col-md-6">
                <h6 class="fw-semibold text-primary mb-2"><i class="bi bi-box-arrow-in-down me-1"></i>Phiếu nhập</h6>
                <table class="table table-sm table-hover">
                  <thead class="table-light"><tr><th>Phiếu</th><th>Ngày</th><th class="text-center">SL</th><th class="text-end">Giá nhập</th></tr></thead>
                  <tbody>
                    <?php $r_nhap=$sp_detail_list['nhap'];
                    if ($r_nhap && $r_nhap->num_rows>0):
                      while ($rn=$r_nhap->fetch_assoc()): ?>
                    <tr>
                      <td>#<?=$rn['ma_phieu']?></td>
                      <td><?=date('d/m/Y',strtotime($rn['ngay_nhap']))?></td>
                      <td class="text-center"><?=number_format($rn['so_luong'])?></td>
                      <td class="text-end"><?=number_format($rn['gia_nhap'],0,',','.')?>đ</td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="4" class="text-center text-muted">Không có.</td></tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
              <div class="col-md-6">
                <h6 class="fw-semibold text-warning mb-2"><i class="bi bi-box-arrow-up me-1"></i>Đơn hàng (xuất)</h6>
                <table class="table table-sm table-hover">
                  <thead class="table-light"><tr><th>Đơn</th><th>Ngày</th><th class="text-center">SL</th><th class="text-end">Đơn giá</th></tr></thead>
                  <tbody>
                    <?php $r_xuat=$sp_detail_list['xuat'];
                    if ($r_xuat && $r_xuat->num_rows>0):
                      while ($rx=$r_xuat->fetch_assoc()): ?>
                    <tr>
                      <td>#<?=$rx['ma_dh']?></td>
                      <td><?=date('d/m/Y',strtotime($rx['ngay_dat']))?></td>
                      <td class="text-center"><?=number_format($rx['so_luong'])?></td>
                      <td class="text-end"><?=number_format($rx['gia_ban'],0,',','.')?>đ</td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="4" class="text-center text-muted">Không có.</td></tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- ====== TAB: GIÁ BÁN ====== -->
    <?php if ($active_tab === 'gia_ban'): ?>
    <div class="row g-4">
      <div class="col-12">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-white">
            <h5 class="mb-0 fw-semibold"><i class="bi bi-tags me-2"></i>Quản lý giá bán & tỉ lệ lợi nhuận</h5>
          </div>
          <div class="card-body">
            <form method="GET" class="d-flex search-container search-phieu-form mb-3" style="max-width:400px">
              <input type="hidden" name="tab" value="gia_ban">
              <input type="text" name="search_gb" class="form-control form-control-sm"
                     placeholder="Tìm sản phẩm..."
                     value="<?= htmlspecialchars($_GET['search_gb']??'') ?>">
              <button type="submit" class="btn btn-sm btn-dark"><i class="bi bi-search"></i></button>
              <?php if (!empty($_GET['search_gb'])): ?>
              <a href="<?=$self?>?tab=gia_ban" class="btn btn-sm btn-outline-secondary ms-1"><i class="bi bi-x"></i></a>
              <?php endif; ?>
            </form>
            <div class="table-responsive">
              <table class="table table-hover align-middle">
                <thead class="table-light">
                  <tr>
                    <th>Sản phẩm</th>
                    <th class="text-end">Giá vốn bình quân</th>
                    <th class="text-center" style="width:170px">% Lợi nhuận</th>
                    <th class="text-end">Giá bán hiện tại</th>
                    <th class="text-center">Tra cứu lô</th>
                    <th class="text-center">Lưu</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if ($gia_ban_list && $gia_ban_list->num_rows > 0):
                    while ($gb = $gia_ban_list->fetch_assoc()):
                      $gia_von   = floatval($gb['gia_von']);
                      $ti_le     = floatval($gb['ty_le_loi_nhuan']);
                      $gia_ban_dk= floatval($gb['gia_ban_hien_tai']);
                      $chua_nhap = ($gia_von <= 0);
                  ?>
                  <tr class="<?= $chua_nhap?'table-warning':'' ?>">
                    <td class="fw-semibold">
                      <?= htmlspecialchars($gb['ten_sp']) ?>
                      <?php if ($chua_nhap): ?>
                        <br><small class="text-warning fw-normal"><i class="bi bi-exclamation-triangle me-1"></i>Chưa nhập hàng</small>
                      <?php endif; ?>
                    </td>
                    <td class="text-end">
                      <?= $gia_von>0
                        ? '<strong>'.number_format($gia_von,0,',','.').'đ</strong>'
                        : '<span class="text-muted fst-italic">Chưa có</span>' ?>
                    </td>
                    <td class="text-center">
                      <form method="POST" class="d-flex align-items-center gap-1 justify-content-center">
                        <input type="hidden" name="action" value="update_loi_nhuan">
                        <input type="hidden" name="ma_sp" value="<?=$gb['ma_sp']?>">
                        <input type="number" name="ti_le_loi_nhuan"
                               class="form-control form-control-sm text-center" style="width:90px"
                               value="<?=$ti_le?>" min="0" max="999" step="0.1"
                               id="ti_le_<?=$gb['ma_sp']?>"
                               oninput="updateGiaBan(<?=$gb['ma_sp']?>,<?=$gia_von?>)">
                    </td>
                    <td class="text-end fw-semibold" id="gia_ban_preview_<?=$gb['ma_sp']?>">
                      <?php if ($chua_nhap): ?>
                        <span class="text-muted fst-italic" style="font-size:.85rem">Nhập hàng trước</span>
                      <?php elseif ($gia_ban_dk > 0): ?>
                        <span class="text-success"><?= number_format($gia_ban_dk,0,',','.')?>đ</span>
                      <?php else: ?>
                        <span class="text-muted">—</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <a href="<?=$self?>?tab=gia_ban&sp_tracuu=<?=$gb['ma_sp']?><?= !empty($_GET['search_gb'])? '&search_gb='.urlencode($_GET['search_gb']):'' ?>"
                         class="icon-btn view-icon" title="Lịch sử lô hàng">
                        <i class="bi bi-clock-history"></i>
                      </a>
                    </td>
                    <td class="text-center">
                      <button type="submit" class="icon-btn done-icon" title="Lưu tỉ lệ lợi nhuận">
                        <i class="bi bi-floppy2"></i>
                      </button>
                      </form>
                    </td>
                  </tr>
                  <?php endwhile; else: ?>
                  <tr><td colspan="6" class="text-center text-muted py-4">Không có sản phẩm nào.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <?php if ($sp_tracuu && $lo_hang_list):
        $sp_name_row = $db->query("SELECT ten_sp FROM san_pham WHERE ma_sp=$sp_tracuu")->fetch_assoc();
        $sp_name_tracuu = $sp_name_row ? $sp_name_row['ten_sp'] : "SP #$sp_tracuu";
      ?>
      <div class="col-12">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-box-seam me-2"></i>Lịch sử lô hàng: <strong><?= htmlspecialchars($sp_name_tracuu) ?></strong></h5>
            <a href="<?=$self?>?tab=gia_ban<?= !empty($_GET['search_gb'])? '&search_gb='.urlencode($_GET['search_gb']):'' ?>"
               class="btn btn-sm btn-outline-secondary"><i class="bi bi-x"></i> Đóng</a>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-sm table-hover mb-0 align-middle">
                <thead class="table-light">
                  <tr><th>Phiếu nhập</th><th>Ngày nhập</th><th class="text-center">SL</th><th class="text-end">Giá vốn</th><th class="text-center">% LN</th><th class="text-end">Giá bán</th></tr>
                </thead>
                <tbody>
                  <?php if ($lo_hang_list->num_rows > 0):
                    while ($lo = $lo_hang_list->fetch_assoc()): ?>
                  <tr>
                    <td><strong>#<?=$lo['ma_phieu']?></strong></td>
                    <td><?=date('d/m/Y',strtotime($lo['ngay_nhap']))?></td>
                    <td class="text-center"><?=number_format($lo['so_luong'])?></td>
                    <td class="text-end"><?=number_format($lo['gia_nhap'],0,',','.')?>đ</td>
                    <td class="text-center"><?=number_format($lo['ty_le_loi_nhuan'],1)?>%</td>
                    <td class="text-end text-success fw-semibold"><?=number_format($lo['gia_ban'],0,',','.')?>đ</td>
                  </tr>
                  <?php endwhile; else: ?>
                  <tr><td colspan="6" class="text-center text-muted py-3">Chưa có lô hàng nào hoàn thành.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>

  </div>


  <!-- ====== MODAL: Tạo phiếu mới (có chọn SP ngay) ====== -->
  <div class="modal fade" id="createModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <form method="POST" id="createPhieuForm">
          <input type="hidden" name="action" value="create_phieu">
          <div class="modal-header modal-header-custom">
            <h5 class="modal-title"><i class="bi bi-file-earmark-plus me-2"></i>Tạo phiếu nhập mới</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">

            <div class="mb-3">
              <label class="form-label">Ghi chú (tùy chọn)</label>
              <input type="text" name="ghi_chu" class="form-control form-control-sm"
                     placeholder="VD: Nhập hàng tháng 4, NCC ABC...">
            </div>

            <hr class="my-2">

            <label class="form-label">
              <i class="bi bi-box-seam me-1 text-primary"></i>Chọn sản phẩm nhập
              <span class="text-muted fw-normal fst-italic" style="font-size:.8rem">(tùy chọn — có thể thêm sau)</span>
            </label>

            <div class="sp-search-wrap mb-2">
              <input type="text" id="createSpSearch" class="form-control form-control-sm"
                     placeholder="🔍 Gõ tên sản phẩm để tìm và thêm vào phiếu..."
                     autocomplete="off">
              <div id="createSpDropdown" class="sp-dropdown" style="display:none"></div>
            </div>

            <div class="table-responsive" style="max-height:300px;overflow-y:auto;">
              <table class="table table-sm sp-select-table mb-0">
                <thead>
                  <tr>
                    <th>Sản phẩm</th>
                    <th>Giá vốn hiện tại</th>
                    <th style="width:110px">Số lượng</th>
                    <th style="width:140px">Giá nhập (đ)</th>
                    <th style="width:40px"></th>
                  </tr>
                </thead>
                <tbody id="selectedSpBody">
                  <tr id="emptySpRow">
                    <td colspan="5" class="text-center text-muted py-3" style="font-size:.84rem">
                      <i class="bi bi-info-circle me-1"></i>Chưa chọn sản phẩm nào. Tạo phiếu trống rồi thêm sau, hoặc tìm ở trên để thêm ngay.
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
            <button type="submit" class="btn-add-custom">
              <i class="bi bi-plus-circle"></i> Tạo phiếu
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>


  <!-- ====== MODAL: Sửa phiếu ====== -->
  <?php if ($view_phieu && $phieu_detail && $phieu_detail['trang_thai']===0): ?>
  <div class="modal fade" id="editPhieuModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST">
          <input type="hidden" name="action" value="edit_phieu">
          <input type="hidden" name="ma_phieu" value="<?=$view_phieu?>">
          <div class="modal-header modal-header-custom">
            <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Sửa phiếu nhập #<?=$view_phieu?></h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <label class="form-label">Ghi chú</label>
            <textarea name="ghi_chu" class="form-control" rows="3"><?= htmlspecialchars($phieu_detail['ghi_chu']??'') ?></textarea>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
            <button type="submit" class="btn-add-custom"><i class="bi bi-check-circle"></i> Lưu thay đổi</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>


  <!-- ====== MODAL: Sửa item trong phiếu ====== -->
  <div class="modal fade" id="editItemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST">
          <input type="hidden" name="action" value="edit_item">
          <input type="hidden" name="ma_ctpn" id="edit_ma_ctpn">
          <input type="hidden" name="ma_phieu" id="edit_ma_phieu">
          <div class="modal-header modal-header-custom">
            <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Sửa sản phẩm trong phiếu</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <p class="fw-semibold mb-3" id="edit_sp_name"></p>
            <div class="row g-3">
              <div class="col-6">
                <label class="form-label">Số lượng</label>
                <input type="number" name="so_luong" id="edit_so_luong" class="form-control" min="1" required>
              </div>
              <div class="col-6">
                <label class="form-label">Giá nhập (đ)</label>
                <input type="number" name="gia_nhap" id="edit_gia_nhap" class="form-control" min="0" step="1000" required>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
            <button type="submit" class="btn-add-custom"><i class="bi bi-check-circle"></i> Lưu</button>
          </div>
        </form>
      </div>
    </div>
  </div>

</main>


<script>
// ===== Dữ liệu SP từ PHP =====
const SP_DATA = <?php echo json_encode(array_map(function($sp){
    return ['id'=>intval($sp['ma_sp']),'name'=>$sp['ten_sp'],'gia_von'=>floatval($sp['gia_nhap_bq'])];
}, $sp_arr), JSON_UNESCAPED_UNICODE); ?>;

// ===================================================================
//  MODAL TẠO PHIẾU — Tìm & chọn sản phẩm
// ===================================================================
(function(){
    const searchInput = document.getElementById('createSpSearch');
    const dropdown    = document.getElementById('createSpDropdown');
    const tbody       = document.getElementById('selectedSpBody');
    const emptyRow    = document.getElementById('emptySpRow');
    if (!searchInput) return;

    let selectedIds = new Set();

    searchInput.addEventListener('input', function(){
        const q = this.value.toLowerCase().trim();
        dropdown.innerHTML = '';
        if (!q){ dropdown.style.display='none'; return; }

        const filtered = SP_DATA.filter(sp =>
            sp.name.toLowerCase().includes(q) && !selectedIds.has(sp.id)
        ).slice(0,20);

        if (!filtered.length){
            dropdown.innerHTML = '<div class="sp-item text-muted">Không tìm thấy sản phẩm</div>';
            dropdown.style.display = 'block'; return;
        }
        filtered.forEach(sp => {
            const div = document.createElement('div');
            div.className = 'sp-item';
            const re = new RegExp('('+q.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')+')','gi');
            div.innerHTML = sp.name.replace(re,'<strong>$1</strong>');
            div.addEventListener('click', () => addRow(sp));
            dropdown.appendChild(div);
        });
        dropdown.style.display = 'block';
    });

    document.addEventListener('click', e => {
        if (!searchInput.contains(e.target) && !dropdown.contains(e.target))
            dropdown.style.display = 'none';
    });

    function addRow(sp){
        if (selectedIds.has(sp.id)) return;
        selectedIds.add(sp.id);
        searchInput.value = '';
        dropdown.style.display = 'none';
        if (emptyRow) emptyRow.style.display = 'none';

        const gvFmt = sp.gia_von > 0
            ? new Intl.NumberFormat('vi-VN').format(sp.gia_von) + 'đ'
            : '<span class="text-muted">Chưa có</span>';

        const tr = document.createElement('tr');
        tr.dataset.spId = sp.id;
        tr.innerHTML = `
            <td>
              <span style="font-size:.84rem;font-weight:600">${escHtml(sp.name)}</span>
              <input type="hidden" name="sp_ids[]" value="${sp.id}">
            </td>
            <td class="text-muted" style="font-size:.8rem">${gvFmt}</td>
            <td><input type="number" name="so_luongs[]" class="qty-input" placeholder="SL" min="1" required></td>
            <td><input type="number" name="gia_nhaps[]" class="price-input"
                       placeholder="Đ/cái" min="1" step="1000" required
                       value="${sp.gia_von>0?Math.round(sp.gia_von):''}"></td>
            <td class="text-center">
              <button type="button" class="btn-remove-sp-row" onclick="removeRow(this,${sp.id})">
                <i class="bi bi-x-circle"></i>
              </button>
            </td>`;
        tbody.appendChild(tr);
    }

    window.removeRow = function(btn, spId){
        btn.closest('tr').remove();
        selectedIds.delete(spId);
        if (!tbody.querySelectorAll('[data-sp-id]').length && emptyRow)
            emptyRow.style.display = '';
    };

    document.getElementById('createModal').addEventListener('hidden.bs.modal', () => {
        searchInput.value = '';
        dropdown.style.display = 'none';
        tbody.querySelectorAll('[data-sp-id]').forEach(r=>r.remove());
        selectedIds.clear();
        if (emptyRow) emptyRow.style.display = '';
        const gc = document.querySelector('#createModal input[name="ghi_chu"]');
        if (gc) gc.value = '';
    });
})();


// ===================================================================
//  FORM THÊM SP VÀO PHIẾU (trang chi tiết phiếu)
// ===================================================================
(function(){
    const input    = document.getElementById('spSearch');
    const dropdown = document.getElementById('spDropdown');
    const hiddenId = document.getElementById('selectedSpId');
    const nameTag  = document.getElementById('selectedSpName');
    if (!input) return;

    input.addEventListener('input', function(){
        hiddenId.value = '';
        nameTag.textContent = '';
        input.classList.remove('is-invalid');

        const q = this.value.toLowerCase().trim();
        dropdown.innerHTML = '';
        if (!q){ dropdown.style.display='none'; return; }

        const filtered = SP_DATA.filter(sp=>sp.name.toLowerCase().includes(q)).slice(0,25);
        if (!filtered.length){
            dropdown.innerHTML='<div class="sp-item text-muted">Không tìm thấy</div>';
            dropdown.style.display='block'; return;
        }
        filtered.forEach(sp=>{
            const div=document.createElement('div');
            div.className='sp-item';
            const re=new RegExp('('+q.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')+')','gi');
            div.innerHTML=sp.name.replace(re,'<strong>$1</strong>');
            div.addEventListener('click',()=>{
                input.value         = sp.name;
                hiddenId.value      = sp.id;
                nameTag.textContent = '✓ Đã chọn: '+sp.name;
                nameTag.className   = 'text-success fw-semibold mt-1 d-block';
                input.classList.remove('is-invalid');
                dropdown.style.display='none';
                // Gợi ý giá nhập theo giá vốn bình quân hiện tại
                const giaInp=document.getElementById('inp_gia_nhap');
                if (giaInp && sp.gia_von>0) giaInp.value=Math.round(sp.gia_von);
            });
            dropdown.appendChild(div);
        });
        dropdown.style.display='block';
    });

    document.addEventListener('click',e=>{
        if (!input.contains(e.target)&&!dropdown.contains(e.target))
            dropdown.style.display='none';
    });
})();

function validateAddItem(){
    const id=document.getElementById('selectedSpId');
    if (!id||!id.value){
        const inp=document.getElementById('spSearch');
        const nameTag=document.getElementById('selectedSpName');
        if (inp){ inp.classList.add('is-invalid'); inp.focus(); }
        if (nameTag){ nameTag.textContent='⚠ Vui lòng chọn sản phẩm từ danh sách'; nameTag.className='text-danger fw-semibold mt-1 d-block'; }
        return false;
    }
    return true;
}

function openEditItem(ma_ctpn,ma_phieu,ten_sp,so_luong,gia_nhap){
    document.getElementById('edit_ma_ctpn').value  = ma_ctpn;
    document.getElementById('edit_ma_phieu').value = ma_phieu;
    document.getElementById('edit_sp_name').textContent = ten_sp;
    document.getElementById('edit_so_luong').value  = so_luong;
    document.getElementById('edit_gia_nhap').value  = gia_nhap;
    new bootstrap.Modal(document.getElementById('editItemModal')).show();
}

function updateGiaBan(ma_sp,gia_von){
    const ti_le=parseFloat(document.getElementById('ti_le_'+ma_sp).value)||0;
    const el=document.getElementById('gia_ban_preview_'+ma_sp);
    if (!el) return;
    if (gia_von<=0){ el.innerHTML='<span class="text-muted">—</span>'; return; }
    el.innerHTML='<span class="text-success">'+new Intl.NumberFormat('vi-VN').format(Math.round(gia_von*(1+ti_le/100)))+'đ</span>';
}

function escHtml(s){
    return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>

<?php require_once 'includes/footer.php'; ?>