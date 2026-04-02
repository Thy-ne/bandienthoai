<?php
// ===================== XỬ LÝ POST =====================
require_once '../includes/db.php';

$db  = get_db();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // ---------- LOẠI SẢN PHẨM ----------
    if ($action === 'add_loai') {
        $ten  = trim($_POST['ten_loai'] ?? '');
        $hien = isset($_POST['an_hien']) ? 1 : 0;
        if ($ten) {
            $stmt = $db->prepare("INSERT INTO loai_sp (ten_loai, an_hien) VALUES (?, ?)");
            $stmt->bind_param('si', $ten, $hien);
            $stmt->execute();
            $msg = 'Thêm loại sản phẩm thành công!';
        }
    } elseif ($action === 'edit_loai') {
        $ma   = intval($_POST['ma_loai']);
        $ten  = trim($_POST['ten_loai'] ?? '');
        $hien = isset($_POST['an_hien']) ? 1 : 0;
        if ($ma && $ten) {
            $stmt = $db->prepare("UPDATE loai_sp SET ten_loai=?, an_hien=? WHERE ma_loai=?");
            $stmt->bind_param('sii', $ten, $hien, $ma);
            $stmt->execute();
            $msg = 'Cập nhật loại sản phẩm thành công!';
        }
    } elseif ($action === 'delete_loai') {
        $ma    = intval($_POST['ma_loai']);
        $count = $db->query("SELECT COUNT(*) FROM san_pham WHERE ma_loai=$ma")->fetch_row()[0];
        if ($count == 0) {
            $db->query("DELETE FROM loai_sp WHERE ma_loai=$ma");
            $msg = 'Đã xóa loại sản phẩm.';
        } else {
            $msg = 'Không thể xóa vì còn sản phẩm thuộc loại này!';
        }
    }

    // ---------- SẢN PHẨM ----------
    elseif ($action === 'add_sp') {
        $ten      = trim($_POST['ten_sp'] ?? '');
        $ma_loai  = intval($_POST['ma_loai'] ?? 0);
        $mo_ta    = trim($_POST['mo_ta'] ?? '');
        $ty_le    = floatval($_POST['ty_le_loi_nhuan'] ?? 0);
        $an_hien  = isset($_POST['an_hien']) ? 1 : 0;
        $hinh_anh = trim($_POST['hinh_anh'] ?? '');
        if ($ten && $ma_loai) {
            $stmt = $db->prepare("INSERT INTO san_pham (ten_sp, ma_loai, mo_ta, ty_le_loi_nhuan, an_hien, hinh_anh) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param('sisdis', $ten, $ma_loai, $mo_ta, $ty_le, $an_hien, $hinh_anh);
            $stmt->execute();
            $msg = 'Thêm sản phẩm thành công!';
        }
    } elseif ($action === 'edit_sp') {
        $ma_sp    = intval($_POST['ma_sp']);
        $ten      = trim($_POST['ten_sp'] ?? '');
        $ma_loai  = intval($_POST['ma_loai'] ?? 0);
        $mo_ta    = trim($_POST['mo_ta'] ?? '');
        $ty_le    = floatval($_POST['ty_le_loi_nhuan'] ?? 0);
        $an_hien  = isset($_POST['an_hien']) ? 1 : 0;
        $hinh_anh = trim($_POST['hinh_anh'] ?? '');
        $xoa_hinh = isset($_POST['xoa_hinh']) ? 1 : 0;
        if ($xoa_hinh) $hinh_anh = '';
        $stmt = $db->prepare("UPDATE san_pham SET ten_sp=?, ma_loai=?, mo_ta=?, ty_le_loi_nhuan=?, an_hien=?, hinh_anh=? WHERE ma_sp=?");
        $stmt->bind_param('sisdisi', $ten, $ma_loai, $mo_ta, $ty_le, $an_hien, $hinh_anh, $ma_sp);
        $stmt->execute();
        $msg = 'Cập nhật sản phẩm thành công!';
    } elseif ($action === 'delete_sp') {
        $ma_sp   = intval($_POST['ma_sp']);
        $da_nhap = $db->query("SELECT COUNT(*) FROM chi_tiet_phieu_nhap WHERE ma_sp=$ma_sp")->fetch_row()[0];
        if ($da_nhap > 0) {
            $db->query("UPDATE san_pham SET an_hien=0 WHERE ma_sp=$ma_sp");
            $msg = 'Sản phẩm đã được ẩn (đã có lịch sử nhập hàng).';
        } else {
            $db->query("DELETE FROM san_pham WHERE ma_sp=$ma_sp");
            $msg = 'Đã xóa sản phẩm.';
        }
    }

    // ---------- CẬP NHẬT GIÁ BÁN (tỉ lệ lợi nhuận) INLINE ----------
    elseif ($action === 'edit_gia_ban') {
        $ma_sp = intval($_POST['ma_sp']);
        $ty_le = floatval($_POST['ty_le_loi_nhuan'] ?? 0);
        if ($ma_sp > 0 && $ty_le >= 0) {
            $stmt = $db->prepare("UPDATE san_pham SET ty_le_loi_nhuan=? WHERE ma_sp=?");
            $stmt->bind_param('di', $ty_le, $ma_sp);
            $stmt->execute();
            $msg = 'Đã cập nhật giá bán!';
        }
    }

    $tab  = (str_contains($action, 'loai')) ? 'loai' : 'sp';
    $self = basename($_SERVER['PHP_SELF']);
    header("Location: $self?msg=" . urlencode($msg) . "&tab=$tab");
    exit;
}

// ===================== INCLUDE HEADER =====================
$page_title = 'Quản lý danh mục sản phẩm';
$body_class = 'login-page';
$extra_css  = ['admin.css', 'danhmucsanpham.css'];
require_once 'includes/header.php';

if (isset($_GET['msg'])) $msg = $_GET['msg'];
$active_tab = $_GET['tab'] ?? 'sp';

// Lọc sản phẩm
$search    = trim($_GET['search'] ?? '');
$ma_loai_f = intval($_GET['ma_loai'] ?? 0);
$where     = '1=1';
if ($search)    $where .= " AND sp.ten_sp LIKE '%" . $db->real_escape_string($search) . "%'";
if ($ma_loai_f) $where .= " AND sp.ma_loai = $ma_loai_f";

$sp_list   = $db->query("SELECT sp.*, l.ten_loai,
                          ROUND(sp.gia_nhap_bq*(1+sp.ty_le_loi_nhuan/100),0) AS gia_ban
                          FROM san_pham sp
                          JOIN loai_sp l ON sp.ma_loai=l.ma_loai
                          WHERE $where ORDER BY sp.ma_sp DESC");
$loai_list = $db->query("SELECT * FROM loai_sp ORDER BY ten_loai");
$loai_arr  = [];
while ($l = $loai_list->fetch_assoc()) $loai_arr[] = $l;
$loai_list2 = $db->query("SELECT * FROM loai_sp ORDER BY ma_loai");
?>

<style>
.modal-backdrop { z-index:1040!important; }
.modal          { z-index:1050!important; }
.action-icons   { display:flex; gap:10px; align-items:center; justify-content:center; }
.icon-btn {
  background:none!important; border:none!important; padding:4px 6px!important;
  margin:0!important; cursor:pointer; font-size:1.25rem;
  transition:transform .2s,color .2s; line-height:1;
  outline:none!important; box-shadow:none!important; border-radius:6px;
}
.icon-btn:hover   { transform:scale(1.25); filter:brightness(1.2); }
.edit-icon        { color:#fd7e14!important; }
.delete-icon      { color:#dc3545!important; }
.price-edit-icon  { color:#0d6efd!important; }
.table td         { vertical-align:middle!important; }
.search-container button[type="submit"] {
  background-color:#21252970!important; border-color:#212529!important;
  color:#fff!important; box-shadow:none!important;
}
.search-container button[type="submit"]:hover {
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
.form-label { font-weight:600; font-size:.875rem; color:#495057; }
.form-control:focus,.form-select:focus { border-color:#3c3c3e; box-shadow:0 0 0 .2rem rgba(0,0,0,.18); }
.nav-tabs .nav-link { color:#495057; font-weight:600; }
.nav-tabs .nav-link.active { color:#000; border-bottom:3px solid #000; }
.badge-hien { background:#198754; color:#fff; }
.badge-an   { background:#6c757d; color:#fff; }

/* === Inline giá bán edit === */
.gia-ban-cell { white-space:nowrap; }
.gia-ban-display { display:inline-flex; align-items:center; gap:6px; }
.gia-ban-inline-form { display:none; align-items:center; gap:4px; }
.gia-ban-inline-form.show { display:inline-flex; }
.gia-ban-input {
  width:110px; border:1px solid #0d6efd; border-radius:6px;
  padding:3px 7px; font-size:.85rem; font-weight:600; color:#198754;
}
.gia-ban-input:focus { outline:none; box-shadow:0 0 0 2px rgba(13,110,253,.25); }
.btn-gia-ban-ok {
  background:#198754; color:#fff; border:none; border-radius:5px;
  padding:2px 8px; font-size:.8rem; cursor:pointer;
}
.btn-gia-ban-cancel {
  background:#6c757d; color:#fff; border:none; border-radius:5px;
  padding:2px 8px; font-size:.8rem; cursor:pointer;
}
.edit-price-btn { color:#0d6efd!important; font-size:1rem!important; }
</style>

<main class="main">
  <div class="page-title light-background">
    <div class="container d-lg-flex justify-content-between align-items-center">
      <h1 class="mb-2 mb-lg-0">Quản lý danh mục sản phẩm</h1>
      <nav class="breadcrumbs">
        <ol>
          <li><a href="index.php">Trang chủ</a></li>
          <li class="current">Quản lý danh mục sản phẩm</li>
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
        <a class="nav-link <?= $active_tab==='sp'?'active':'' ?>" href="<?=$self?>?tab=sp">
          <i class="bi bi-box-seam me-1"></i> Sản phẩm
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?= $active_tab==='loai'?'active':'' ?>" href="<?=$self?>?tab=loai">
          <i class="bi bi-tags me-1"></i> Loại sản phẩm
        </a>
      </li>
    </ul>

    <!-- ====== TAB: SẢN PHẨM ====== -->
    <?php if ($active_tab === 'sp'): ?>

    <div class="card shadow-sm border-0 mb-3">
      <div class="card-body d-flex align-items-center justify-content-between">
        <h5 class="mb-0 fw-semibold">Danh sách sản phẩm</h5>
        <button class="btn-add-custom"
          onclick="new bootstrap.Modal(document.getElementById('addSpModal')).show()">
          <i class="bi bi-plus-circle"></i> Thêm sản phẩm
        </button>
      </div>
    </div>

    <form class="search-container d-flex gap-2 mb-3" method="GET">
      <input type="hidden" name="tab" value="sp">
      <input type="text" name="search" class="form-control" placeholder="Tra cứu sản phẩm"
             value="<?= htmlspecialchars($search) ?>">
      <select name="ma_loai" class="form-select" style="max-width:200px">
        <option value="">-- Tất cả loại --</option>
        <?php foreach ($loai_arr as $l): ?>
        <option value="<?=$l['ma_loai']?>" <?= $ma_loai_f==$l['ma_loai']?'selected':'' ?>>
          <?= htmlspecialchars($l['ten_loai']) ?>
        </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn"><i class="bi bi-search"></i> Tìm</button>
    </form>

    <div class="card">
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover data-table align-middle">
            <thead class="table-light">
              <tr>
                <th style="width:70px">Hình</th>
                <th>Tên sản phẩm</th>
                <th>Loại</th>
                <th class="text-end">Giá vốn</th>
                <th class="text-center">% LN</th>
                <th class="text-end">
                  Giá bán
                  <i class="bi bi-pencil-square text-primary ms-1" style="font-size:.8rem"
                     title="Nhấn nút bút chì cạnh giá bán để chỉnh sửa nhanh"></i>
                </th>
                <th class="text-center">Tồn</th>
                <th>Trạng thái</th>
                <th class="text-center">Hành động</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($sp_list && $sp_list->num_rows > 0):
                while ($sp = $sp_list->fetch_assoc()):
                  $gia_von    = floatval($sp['gia_nhap_bq']);
                  $ty_le      = floatval($sp['ty_le_loi_nhuan']);
                  $gia_ban    = floatval($sp['gia_ban']);
                  $chua_nhap  = ($gia_von <= 0);
              ?>
              <tr>
                <td>
                  <?php if ($sp['hinh_anh']): ?>
                    <img src="../<?= htmlspecialchars($sp['hinh_anh']) ?>"
                         style="width:56px;height:56px;object-fit:cover;border-radius:8px;border:1px solid #eee">
                  <?php else: ?>
                    <div style="width:56px;height:56px;background:#f0f0f0;border-radius:8px;
                                display:flex;align-items:center;justify-content:center;">
                      <i class="bi bi-image text-muted fs-5"></i>
                    </div>
                  <?php endif; ?>
                </td>
                <td class="fw-semibold"><?= htmlspecialchars($sp['ten_sp']) ?></td>
                <td><?= htmlspecialchars($sp['ten_loai']) ?></td>
                <td class="text-end">
                  <?= $gia_von > 0
                    ? number_format($gia_von,0,',','.').' đ'
                    : '<span class="text-muted fst-italic" style="font-size:.82rem">Chưa nhập</span>' ?>
                </td>
                <td class="text-center"><?= $ty_le ?>%</td>

                <!-- ====== CỘT GIÁ BÁN — có thể chỉnh inline ====== -->
                <td class="text-end gia-ban-cell">
                  <!-- Hiển thị giá bán -->
                  <span class="gia-ban-display" id="gbd_<?=$sp['ma_sp']?>">
                    <?php if ($chua_nhap): ?>
                      <span class="text-muted fst-italic" style="font-size:.82rem">Nhập hàng trước</span>
                    <?php else: ?>
                      <strong class="text-success" id="gbv_<?=$sp['ma_sp']?>">
                        <?= number_format($gia_ban,0,',','.') ?> đ
                      </strong>
                    <?php endif; ?>
                    <!-- Nút bút chì chỉnh tỉ lệ -->
                    <button class="icon-btn edit-price-btn" title="Chỉnh tỉ lệ lợi nhuận / giá bán"
                            onclick="openGiaBanEdit(<?=$sp['ma_sp']?>,<?=$ty_le?>,<?=$gia_von?>)">
                      <i class="bi bi-pencil-square"></i>
                    </button>
                  </span>

                  <!-- Form inline sửa giá bán -->
                  <span class="gia-ban-inline-form" id="gbf_<?=$sp['ma_sp']?>">
                    <form method="POST" style="display:contents">
                      <input type="hidden" name="action" value="edit_gia_ban">
                      <input type="hidden" name="ma_sp" value="<?=$sp['ma_sp']?>">
                      <div style="display:flex;flex-direction:column;align-items:flex-end;gap:2px">
                        <div style="display:flex;align-items:center;gap:4px">
                          <label style="font-size:.75rem;color:#6c757d;white-space:nowrap">% LN:</label>
                          <input type="number" name="ty_le_loi_nhuan"
                                 id="gbi_<?=$sp['ma_sp']?>"
                                 class="gia-ban-input" style="width:80px"
                                 value="<?=$ty_le?>" min="0" max="999" step="0.1"
                                 oninput="previewGiaBan(<?=$sp['ma_sp']?>,<?=$gia_von?>)">
                          <span style="font-size:.75rem;color:#6c757d">%</span>
                        </div>
                        <div style="font-size:.78rem;color:#198754;font-weight:600" id="gbp_<?=$sp['ma_sp']?>">
                          → <?= $chua_nhap ? '—' : number_format($gia_ban,0,',','.').' đ' ?>
                        </div>
                      </div>
                      <button type="submit" class="btn-gia-ban-ok" title="Lưu">
                        <i class="bi bi-check-lg"></i>
                      </button>
                    </form>
                    <button class="btn-gia-ban-cancel" onclick="closeGiaBanEdit(<?=$sp['ma_sp']?>)" title="Hủy">
                      <i class="bi bi-x-lg"></i>
                    </button>
                  </span>
                </td>

                <td class="text-center"><?= $sp['so_luong_ton'] ?></td>
                <td>
                  <?php if ($sp['an_hien']): ?>
                    <span class="badge badge-hien">Hiện</span>
                  <?php else: ?>
                    <span class="badge badge-an">Ẩn</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="action-icons">
                    <button class="icon-btn edit-icon" title="Sửa thông tin sản phẩm"
                      onclick="editSP(<?= htmlspecialchars(json_encode($sp)) ?>)">
                      <i class="bi bi-pencil-square"></i>
                    </button>
                    <form method="POST" style="display:inline;margin:0">
                      <input type="hidden" name="action" value="delete_sp">
                      <input type="hidden" name="ma_sp" value="<?=$sp['ma_sp']?>">
                      <button class="icon-btn delete-icon" type="submit" title="Xóa sản phẩm"
                        onclick="return confirm('Xóa sản phẩm &quot;<?= htmlspecialchars($sp['ten_sp'],ENT_QUOTES) ?>&quot;?')">
                        <i class="bi bi-trash3"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
              <?php endwhile;
              else: ?>
              <tr><td colspan="9" class="text-center text-muted py-4">Không có sản phẩm nào.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <?php endif; ?>

    <!-- ====== TAB: LOẠI SẢN PHẨM ====== -->
    <?php if ($active_tab === 'loai'): ?>

    <div class="card shadow-sm border-0 mb-4">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-3">
          <h5 class="mb-0 fw-semibold">Thêm loại sản phẩm mới</h5>
        </div>
        <form method="POST" class="row g-3 align-items-end">
          <input type="hidden" name="action" value="add_loai">
          <div class="col-md-6">
            <label class="form-label">Tên loại sản phẩm</label>
            <input type="text" name="ten_loai" class="form-control" placeholder="VD: Samsung" required>
          </div>
          <div class="col-md-3 d-flex align-items-center pt-3">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="an_hien" id="loai_an_hien" checked>
              <label class="form-check-label" for="loai_an_hien">Hiển thị trên website</label>
            </div>
          </div>
          <div class="col-md-3">
            <button type="submit" class="btn-add-custom w-100 justify-content-center">
              <i class="bi bi-plus-circle"></i> Thêm loại
            </button>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><h5 class="mb-0">Danh sách loại sản phẩm</h5></div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th>Mã</th><th>Tên loại</th><th>Trạng thái</th><th>Số SP</th>
                <th class="text-center">Hành động</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($loai_list2 && $loai_list2->num_rows > 0):
                while ($loai = $loai_list2->fetch_assoc()):
                  $so_sp = $db->query("SELECT COUNT(*) FROM san_pham WHERE ma_loai={$loai['ma_loai']}")->fetch_row()[0];
              ?>
              <tr>
                <td><?=$loai['ma_loai']?></td>
                <td class="fw-semibold"><?= htmlspecialchars($loai['ten_loai']) ?></td>
                <td>
                  <?php if ($loai['an_hien']): ?>
                    <span class="badge badge-hien">Hiển thị</span>
                  <?php else: ?>
                    <span class="badge badge-an">Ẩn</span>
                  <?php endif; ?>
                </td>
                <td><?=$so_sp?></td>
                <td>
                  <div class="action-icons">
                    <button class="icon-btn edit-icon" title="Sửa loại"
                      onclick="editLoai(<?=$loai['ma_loai']?>,'<?= htmlspecialchars($loai['ten_loai'],ENT_QUOTES) ?>',<?=$loai['an_hien']?>)">
                      <i class="bi bi-pencil-square"></i>
                    </button>
                    <form method="POST" style="display:inline;margin:0">
                      <input type="hidden" name="action" value="delete_loai">
                      <input type="hidden" name="ma_loai" value="<?=$loai['ma_loai']?>">
                      <button class="icon-btn delete-icon" type="submit"
                        onclick="return confirm('Xóa loại &quot;<?= htmlspecialchars($loai['ten_loai'],ENT_QUOTES) ?>&quot;?')">
                        <i class="bi bi-trash3"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
              <?php endwhile;
              else: ?>
              <tr><td colspan="5" class="text-center text-muted py-3">Chưa có loại sản phẩm nào.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <?php endif; ?>
  </div>


  <!-- ====== MODAL THÊM SẢN PHẨM ====== -->
  <div class="modal fade" id="addSpModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <form method="POST">
          <input type="hidden" name="action" value="add_sp">
          <div class="modal-header modal-header-custom">
            <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Thêm sản phẩm mới</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Tên sản phẩm <span class="text-danger">*</span></label>
                <input type="text" name="ten_sp" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Loại sản phẩm <span class="text-danger">*</span></label>
                <select name="ma_loai" class="form-select" required>
                  <option value="">-- Chọn loại --</option>
                  <?php foreach ($loai_arr as $l): ?>
                  <option value="<?=$l['ma_loai']?>"><?= htmlspecialchars($l['ten_loai']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">% Lợi nhuận mong muốn
                  <small class="text-muted fw-normal">(dùng để tính giá bán)</small>
                </label>
                <div class="input-group">
                  <input type="number" name="ty_le_loi_nhuan" id="add_sp_tyle"
                         class="form-control" step="0.01" min="0" value="20"
                         oninput="previewAddSpGiaBan()">
                  <span class="input-group-text">%</span>
                </div>
                <small class="text-muted">Giá bán = Giá vốn × (1 + %LN / 100)</small>
              </div>
              <div class="col-md-6">
                <label class="form-label">Đường dẫn hình ảnh</label>
                <input type="text" name="hinh_anh" class="form-control"
                       placeholder="VD: assets/img/product/...">
              </div>
              <div class="col-12">
                <label class="form-label">Mô tả sản phẩm</label>
                <textarea name="mo_ta" class="form-control" rows="3"></textarea>
              </div>
              <div class="col-12">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="an_hien" id="add_sp_an_hien" checked>
                  <label class="form-check-label" for="add_sp_an_hien">Hiển thị trên website (đang bán)</label>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
            <button type="submit" class="btn-add-custom">
              <i class="bi bi-check-circle"></i> Thêm sản phẩm
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- ====== MODAL SỬA SẢN PHẨM ====== -->
  <div class="modal fade" id="editSpModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <form method="POST">
          <input type="hidden" name="action" value="edit_sp">
          <input type="hidden" name="ma_sp" id="edit_sp_ma">
          <div class="modal-header modal-header-custom">
            <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Sửa sản phẩm</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Tên sản phẩm <span class="text-danger">*</span></label>
                <input type="text" name="ten_sp" id="edit_sp_ten" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Loại sản phẩm <span class="text-danger">*</span></label>
                <select name="ma_loai" id="edit_sp_loai" class="form-select" required>
                  <?php foreach ($loai_arr as $l): ?>
                  <option value="<?=$l['ma_loai']?>"><?= htmlspecialchars($l['ten_loai']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">% Lợi nhuận
                  <small class="text-muted fw-normal">(ảnh hưởng giá bán)</small>
                </label>
                <div class="input-group">
                  <input type="number" name="ty_le_loi_nhuan" id="edit_sp_tyle"
                         class="form-control" step="0.01" min="0"
                         oninput="previewEditSpGiaBan()">
                  <span class="input-group-text">%</span>
                </div>
                <div class="mt-1" id="edit_sp_gia_ban_preview" style="font-size:.82rem;color:#198754;font-weight:600"></div>
              </div>
              <div class="col-md-6">
                <label class="form-label">Đường dẫn hình ảnh</label>
                <input type="text" name="hinh_anh" id="edit_sp_hinh" class="form-control">
                <div class="form-check mt-2">
                  <input class="form-check-input" type="checkbox" name="xoa_hinh" id="edit_sp_xoahinh">
                  <label class="form-check-label" for="edit_sp_xoahinh">Bỏ hình ảnh hiện tại</label>
                </div>
              </div>
              <div class="col-12">
                <label class="form-label">Mô tả sản phẩm</label>
                <textarea name="mo_ta" id="edit_sp_mota" class="form-control" rows="3"></textarea>
              </div>
              <div class="col-12">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="an_hien" id="edit_sp_anhien">
                  <label class="form-check-label" for="edit_sp_anhien">Hiển thị trên website (đang bán)</label>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
            <button type="submit" class="btn-add-custom">
              <i class="bi bi-check-circle"></i> Lưu thay đổi
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- ====== MODAL SỬA LOẠI ====== -->
  <div class="modal fade" id="editLoaiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST">
          <input type="hidden" name="action" value="edit_loai">
          <input type="hidden" name="ma_loai" id="edit_loai_ma">
          <div class="modal-header modal-header-custom">
            <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Sửa loại sản phẩm</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label">Tên loại sản phẩm <span class="text-danger">*</span></label>
              <input type="text" name="ten_loai" id="edit_loai_ten" class="form-control" required>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="an_hien" id="edit_loai_anhien">
              <label class="form-check-label" for="edit_loai_anhien">Hiển thị trên website</label>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
            <button type="submit" class="btn-add-custom"><i class="bi bi-check-circle"></i> Lưu thay đổi</button>
          </div>
        </form>
      </div>
    </div>
  </div>

</main>

<script>
// --- Sửa thông tin sản phẩm ---
let _editGiaVon = 0;
function editSP(sp) {
    _editGiaVon = parseFloat(sp.gia_nhap_bq) || 0;
    document.getElementById('edit_sp_ma').value     = sp.ma_sp;
    document.getElementById('edit_sp_ten').value    = sp.ten_sp;
    document.getElementById('edit_sp_loai').value   = sp.ma_loai;
    document.getElementById('edit_sp_tyle').value   = sp.ty_le_loi_nhuan;
    document.getElementById('edit_sp_hinh').value   = sp.hinh_anh  || '';
    document.getElementById('edit_sp_mota').value   = sp.mo_ta     || '';
    document.getElementById('edit_sp_anhien').checked  = (sp.an_hien == 1);
    document.getElementById('edit_sp_xoahinh').checked = false;
    previewEditSpGiaBan();
    new bootstrap.Modal(document.getElementById('editSpModal')).show();
}

function previewEditSpGiaBan() {
    const tyle = parseFloat(document.getElementById('edit_sp_tyle').value) || 0;
    const el   = document.getElementById('edit_sp_gia_ban_preview');
    if (!el) return;
    if (_editGiaVon <= 0) { el.textContent = ''; return; }
    const gb = _editGiaVon * (1 + tyle / 100);
    el.textContent = '→ Giá bán: ' + new Intl.NumberFormat('vi-VN').format(Math.round(gb)) + 'đ';
}

// --- Sửa loại ---
function editLoai(ma, ten, anHien) {
    document.getElementById('edit_loai_ma').value       = ma;
    document.getElementById('edit_loai_ten').value      = ten;
    document.getElementById('edit_loai_anhien').checked = (anHien == 1);
    new bootstrap.Modal(document.getElementById('editLoaiModal')).show();
}

// ===================================================================
//  INLINE CHỈNH GIÁ BÁN (% lợi nhuận) trong bảng sản phẩm
// ===================================================================
function openGiaBanEdit(ma_sp, ty_le, gia_von) {
    document.getElementById('gbd_' + ma_sp).style.display = 'none';
    const form = document.getElementById('gbf_' + ma_sp);
    form.classList.add('show');
    const inp = document.getElementById('gbi_' + ma_sp);
    if (inp) { inp.value = ty_le; inp.focus(); }
    previewGiaBan(ma_sp, gia_von);
}

function closeGiaBanEdit(ma_sp) {
    document.getElementById('gbd_' + ma_sp).style.display = '';
    document.getElementById('gbf_' + ma_sp).classList.remove('show');
}

function previewGiaBan(ma_sp, gia_von) {
    const inp = document.getElementById('gbi_' + ma_sp);
    const el  = document.getElementById('gbp_' + ma_sp);
    if (!inp || !el) return;
    const tyle = parseFloat(inp.value) || 0;
    if (gia_von <= 0) { el.textContent = '→ —'; return; }
    const gb = Math.round(gia_von * (1 + tyle / 100));
    el.textContent = '→ ' + new Intl.NumberFormat('vi-VN').format(gb) + 'đ';
}
</script>

<?php require_once 'includes/footer.php'; ?>