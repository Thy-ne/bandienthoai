<?php
// 1. LOGIC XỬ LÝ DỮ LIỆU (LUÔN Ở ĐẦU TRANG)
require_once '../includes/db.php';
session_start();

$db = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $ma_kh = intval($_POST['ma_kh'] ?? 0);

    // --- Khóa tài khoản (AJAX) ---
    if ($_POST['action'] === 'lock') {
        $db->query("UPDATE khach_hang SET trang_thai = 1 WHERE ma_kh = $ma_kh");
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            exit;
        }
        header('Location: khach-hang.php?msg=locked');
        exit;

    // --- Mở khóa tài khoản (AJAX) ---
    } elseif ($_POST['action'] === 'unlock') {
        $db->query("UPDATE khach_hang SET trang_thai = 0 WHERE ma_kh = $ma_kh");
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            exit;
        }
        header('Location: khach-hang.php?msg=unlocked');
        exit;

    // --- Thêm tài khoản mới ---
    } elseif ($_POST['action'] === 'add_user') {
        $ho_ten     = trim($db->real_escape_string($_POST['ho_ten']     ?? ''));
        $email      = trim($db->real_escape_string($_POST['email']      ?? ''));
        $dien_thoai = trim($db->real_escape_string($_POST['dien_thoai'] ?? ''));
        $dia_chi    = trim($db->real_escape_string($_POST['dia_chi']    ?? ''));
        $mat_khau   = $_POST['mat_khau'] ?? '';

        if (empty($ho_ten) || empty($email) || empty($mat_khau)) {
            header('Location: khach-hang.php?error=missing_fields');
            exit;
        }

        // Kiểm tra email đã tồn tại chưa
        $check = $db->query("SELECT ma_kh FROM khach_hang WHERE email = '$email'");
        if ($check && $check->num_rows > 0) {
            header('Location: khach-hang.php?error=email_exists');
            exit;
        }

        $hashed = password_hash($mat_khau, PASSWORD_DEFAULT);
        $db->query("INSERT INTO khach_hang (ho_ten, email, dien_thoai, dia_chi, mat_khau, trang_thai)
                    VALUES ('$ho_ten', '$email', '$dien_thoai', '$dia_chi', '$hashed', 'hoat_dong')");
        header('Location: khach-hang.php?msg=added');
        exit;

    // --- Khởi tạo lại mật khẩu ---
    } elseif ($_POST['action'] === 'reset_password') {
        $mat_khau_moi = $_POST['mat_khau_moi'] ?? '';

        if (empty($mat_khau_moi) || $ma_kh <= 0) {
            header('Location: khach-hang.php?error=missing_fields');
            exit;
        }

        $hashed = password_hash($mat_khau_moi, PASSWORD_DEFAULT);
        $db->query("UPDATE khach_hang SET mat_khau = '$hashed' WHERE ma_kh = $ma_kh");
        header('Location: khach-hang.php?msg=reset');
        exit;
    }
}

// Lấy thông báo từ redirect
$msg   = $_GET['msg']   ?? '';
$error = $_GET['error'] ?? '';

// Tìm kiếm
$search = trim($_GET['search'] ?? '');
$where  = '';
if ($search) {
    $s     = $db->real_escape_string($search);
    $where = "WHERE ho_ten LIKE '%$s%' OR email LIKE '%$s%' OR dien_thoai LIKE '%$s%'";
}

$khach_hang_list = $db->query("SELECT * FROM khach_hang $where ORDER BY ma_kh DESC");

// 2. THÔNG TIN TRANG & HEADER
$page_title = 'Quản lý khách hàng';
$body_class = 'login-page';
$extra_css  = ['admin.css'];
require_once 'includes/header.php';
?>

<style>
  /* ========== ACTION ICONS ========== */
  .action-icons {
    display: flex;
    gap: 12px;
    align-items: center;
    justify-content: center;
  }
  .icon-btn {
    background: none !important;
    border: none !important;
    padding: 4px !important;
    margin: 0 !important;
    cursor: pointer;
    font-size: 1.25rem;
    transition: transform 0.2s ease, color 0.2s ease;
    line-height: 1;
    outline: none !important;
    box-shadow: none !important;
    border-radius: 6px;
  }
  .icon-btn:hover { transform: scale(1.25); filter: brightness(1.2); }
  .unlock-icon { color: #28a745 !important; }
  .lock-icon   { color: #dc3545 !important; }
  .reset-icon  { color: #fd7e14 !important; }
  .table td    { vertical-align: middle !important; }
  /* Ép nút tìm kiếm thành màu đen/xám */
.search-container button.btn-dark, 
.search-container button[type="submit"] {
    background-color: #2125297a !important; /* Màu đen xám */
    border-color: #212529 !important;     /* Viền đen */
    color: #ffffff !important;           /* Chữ trắng */
    box-shadow: none !important;         /* Bỏ bóng xanh nếu có */
}

/* Hiệu ứng khi di chuột (Hover) */
.search-container button[type="submit"]:hover {
    background-color: #495057 !important; /* Chuyển sang xám nhạt hơn khi di chuột */
    border-color: #495057 !important;
}

/* Nếu bạn muốn màu xám hẳn (Gray) thì dùng mã này thay cho #212529 */
/* background-color: #6c757d !important; */

  /* ========== MODAL ========== */
  .modal-header-custom {
    background: linear-gradient(135deg, #faf8f8 0%, #000000 100%);
    color: #fff;
    border-radius: 12px 12px 0 0;
  }
  .modal-header-custom .btn-close { filter: invert(1); }
  .modal-content { border-radius: 12px; border: none; box-shadow: 0 20px 60px rgba(0,0,0,.2); }
  .form-label { font-weight: 600; font-size: .875rem; color: #495057; }
  .form-control:focus { border-color: #3c3c3e; box-shadow: 0 0 0 .2rem rgba(0, 0, 0, 0.59); }

  /* Password strength */
  #strength-bar-container { height: 5px; background: #e9ecef; border-radius: 4px; margin-top: 6px; }
  #strength-bar { height: 100%; width: 0; border-radius: 4px; transition: width .3s, background .3s; }

  /* Nút thêm */
  .btn-add-user {
    background: linear-gradient(135deg, #0101015d, #000000);
    color: #fff;
    border: none;
    padding: 8px 20px;
    border-radius: 8px;
    font-weight: 600;
    transition: opacity .2s;
    cursor: pointer;
  }
  .btn-add-user:hover { opacity: .88; color: #fff; }

  /* Generated pwd box */
  .pwd-display-box {
    background: #f0f4ff;
    border: 1px dashed #000000;
    border-radius: 8px;
    padding: 10px 14px;
    font-family: monospace;
    font-size: 1rem;
    letter-spacing: .06em;
    display: none;
  }
  .pwd-display-box.orange { border-color: #fd7e14; background: #fff8f0; }
  /* Sửa lỗi màn hình tối đen khi mở Modal */
.modal-backdrop {
    z-index: 1040 !important;
}
.modal {
    z-index: 1050 !important;
}

/* Đảm bảo modal hiện lên trên cùng */
#modalAddUser, #modalResetPwd {
    background: rgba(0, 0, 0, 0.5); /* Tạo lớp nền mờ thủ công nếu cần */
}
</style>

<!-- SweetAlert2 thông báo -->
<?php if ($msg || $error): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  <?php if ($msg === 'added'): ?>
    Swal.fire({ icon:'success', title:'Thêm tài khoản thành công!', showConfirmButton:false, timer:1800, customClass:{popup:'my-swal-popup'} });
  <?php elseif ($msg === 'reset'): ?>
    Swal.fire({ icon:'success', title:'Khởi tạo mật khẩu thành công!', showConfirmButton:false, timer:1800, customClass:{popup:'my-swal-popup'} });
  <?php elseif ($msg === 'locked'): ?>
    Swal.fire({ icon:'warning', title:'Đã khoá tài khoản!', showConfirmButton:false, timer:1500, customClass:{popup:'my-swal-popup'} });
  <?php elseif ($msg === 'unlocked'): ?>
    Swal.fire({ icon:'success', title:'Đã mở khoá tài khoản!', showConfirmButton:false, timer:1500, customClass:{popup:'my-swal-popup'} });
  <?php elseif ($error === 'email_exists'): ?>
    Swal.fire({ icon:'error', title:'Email đã tồn tại!', text:'Vui lòng dùng email khác.', customClass:{popup:'my-swal-popup',confirmButton:'my-swal-confirm-button'} });
  <?php elseif ($error === 'missing_fields'): ?>
    Swal.fire({ icon:'error', title:'Thiếu thông tin!', text:'Vui lòng điền đầy đủ các trường bắt buộc.', customClass:{popup:'my-swal-popup',confirmButton:'my-swal-confirm-button'} });
  <?php endif; ?>
});
</script>
<?php endif; ?>

<main class="main">
  <div class="page-title light-background">
    <div class="container d-lg-flex justify-content-between align-items-center">
      <h1 class="mb-2 mb-lg-0">Quản lý khách hàng</h1>
      <nav class="breadcrumbs">
        <ol>
          <li><a href="index.php">Trang chủ</a></li>
          <li class="current">Quản lý khách hàng</li>
        </ol>
      </nav>
    </div>
  </div>

  <div class="container-manage-import-products">

    <!-- Thanh tìm kiếm + nút thêm -->
    <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
      <form class="d-flex gap-2 search-container" method="GET" action="khach-hang.php" style="flex:1;min-width:240px;">
        <input type="text" name="search" class="form-control" placeholder="Tìm theo tên, email, SĐT"
               value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-search"></i> Tìm kiếm
        </button>
      </form>
      <button class="btn-add-user" data-bs-toggle="modal" data-bs-target="#modalAddUser">
        <i class="bi bi-person-plus-fill me-1"></i> Thêm tài khoản
      </button>
    </div>

    <div class="card mt-2">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="mb-0">Danh sách khách hàng</h4>
        <small class="text-muted"><?= $khach_hang_list ? $khach_hang_list->num_rows : 0 ?> khách hàng</small>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover data-table text-center">
            <thead>
              <tr>
                <th>Mã KH</th>
                <th>Tên khách hàng</th>
                <th>Email</th>
                <th>SĐT</th>
                <th style="width:220px;">Địa chỉ</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($khach_hang_list && $khach_hang_list->num_rows > 0):
                while ($kh = $khach_hang_list->fetch_assoc()): ?>
              <tr>
                <td><strong>KH<?= str_pad($kh['ma_kh'], 3, '0', STR_PAD_LEFT) ?></strong></td>
                <td><?= htmlspecialchars($kh['ho_ten']) ?></td>
                <td><?= htmlspecialchars($kh['email']) ?></td>
                <td><?= htmlspecialchars($kh['dien_thoai'] ?: '—') ?></td>
                <td class="text-start"><?= htmlspecialchars($kh['dia_chi'] ?: 'Chưa cập nhật') ?></td>
<!-- CỘT TRẠNG THÁI -->
                <td>
                  <?php 
                    $is_locked = ($kh['trang_thai'] == 1); // Tạo biến này để dùng chung cho cả 2 cột
                    if ($is_locked): 
                  ?>
                    <span class="badge rounded-pill bg-danger">Đã bị khóa</span>
                  <?php else: ?>
                    <span class="badge rounded-pill bg-success">Hoạt động</span>
                  <?php endif; ?>
                </td>

                <!-- CỘT THAO TÁC -->
                <td>
                  <div class="action-icons">
                    <!-- Nút Reset Mật khẩu (Giữ nguyên) -->
                    <button type="button" class="icon-btn reset-icon" title="Khởi tạo mật khẩu"
                      data-bs-toggle="modal" data-bs-target="#modalResetPwd"
                      data-ma-kh="<?= $kh['ma_kh'] ?>"
                      data-ho-ten="<?= htmlspecialchars($kh['ho_ten'], ENT_QUOTES) ?>">
                      <i class="bi bi-key-fill"></i>
                    </button>

                    <!-- Nút Khóa / Mở khóa -->
                    <?php if ($is_locked): ?>
                      <!-- Nếu ĐÃ KHÓA -> Hiện nút MỞ KHÓA (xử lý bằng JS) -->
                      <button type="button" class="icon-btn unlock-icon btn-ajax-unlock" title="Mở khóa tài khoản"
                        data-ma-kh="<?= $kh['ma_kh'] ?>"
                        data-ho-ten="<?= htmlspecialchars($kh['ho_ten'], ENT_QUOTES) ?>">
                        <i class="bi bi-unlock-fill"></i>
                      </button>
                    <?php else: ?>
                      <!-- Nếu ĐANG HOẠT ĐỘNG -> Hiện nút KHÓA (chỉ hiển thị thông báo, không khóa thật) -->
                      <button type="button" class="icon-btn lock-icon btn-ajax-lock" title="Khóa tài khoản"
                        data-ma-kh="<?= $kh['ma_kh'] ?>"
                        data-ho-ten="<?= htmlspecialchars($kh['ho_ten'], ENT_QUOTES) ?>">
                        <i class="bi bi-lock-fill"></i>
                      </button>
                    <?php endif; ?>
                  </div>
                </td>

              </tr>
              <?php endwhile;
              else: ?>
              <tr>
                <td colspan="7" class="text-center text-muted py-5">
                  <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                  Không tìm thấy khách hàng nào.
                </td>
              </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</main>


<!-- ============================================================
     MODAL: THÊM TÀI KHOẢN
============================================================ -->
<div class="modal fade" id="modalAddUser" tabindex="-1" aria-labelledby="modalAddUserLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header modal-header-custom">
        <h5 class="modal-title" id="modalAddUserLabel">
          <i class="bi bi-person-plus-fill me-2"></i>Thêm tài khoản mới
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="khach-hang.php" id="formAddUser">
        <input type="hidden" name="action" value="add_user">
        <div class="modal-body p-4">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Họ và tên <span class="text-danger">*</span></label>
              <input type="text" class="form-control" name="ho_ten" placeholder="Nguyễn Văn A" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Email <span class="text-danger">*</span></label>
              <input type="email" class="form-control" name="email" placeholder="example@gmail.com" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Số điện thoại</label>
              <input type="tel" class="form-control" name="dien_thoai" placeholder="0912 345 678">
            </div>
            <div class="col-md-6">
              <label class="form-label">Địa chỉ</label>
              <input type="text" class="form-control" name="dia_chi" placeholder="123 Đường ABC, TP.HCM">
            </div>
            <div class="col-md-12">
              <label class="form-label">Mật khẩu khởi tạo <span class="text-danger">*</span></label>
              <div class="input-group">
                <input type="text" class="form-control" name="mat_khau" id="add-pwd-input"
                       placeholder="Nhập hoặc tạo tự động" required>
                <button class="btn btn-outline-secondary" type="button" id="btn-gen-pwd">
                  <i class="bi bi-shuffle"></i> Tạo tự động
                </button>
              </div>
              <div id="strength-bar-container" class="mt-2">
                <div id="strength-bar"></div>
              </div>
              <small id="strength-text" class="text-muted"></small>
            </div>
            <div class="col-md-12">
              <div class="pwd-display-box" id="add-pwd-display">
                <i class="bi bi-clipboard me-1"></i>
                Mật khẩu: <strong id="add-pwd-text"></strong>
                <button type="button" class="btn btn-sm btn-outline-primary ms-2" id="btn-copy-add-pwd">
                  <i class="bi bi-copy"></i> Sao chép
                </button>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0 pb-4 px-4">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
            <i class="bi bi-x-circle me-1"></i> Huỷ
          </button>
          <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-person-check-fill me-1"></i> Tạo tài khoản
          </button>
        </div>
      </form>
    </div><!-- /.modal-content -->
  </div><!-- /.modal-dialog -->
</div><!-- /#modalAddUser -->


<!-- ============================================================
     MODAL: KHỞI TẠO MẬT KHẨU
============================================================ -->
<div class="modal fade" id="modalResetPwd" tabindex="-1" aria-labelledby="modalResetPwdLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header modal-header-custom">
        <h5 class="modal-title" id="modalResetPwdLabel">
          <i class="bi bi-key-fill me-2"></i>Khởi tạo mật khẩu
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="khach-hang.php" id="formResetPwd">
        <input type="hidden" name="action" value="reset_password">
        <input type="hidden" name="ma_kh" id="reset-ma-kh">
        <div class="modal-body p-4">
          <p class="mb-3 text-muted">
            Đặt lại mật khẩu cho: <strong id="reset-ho-ten" class="text-dark"></strong>
          </p>
          <label class="form-label">Mật khẩu mới <span class="text-danger">*</span></label>
          <div class="input-group">
            <input type="text" class="form-control" name="mat_khau_moi" id="reset-pwd-input"
                   placeholder="Nhập hoặc tạo tự động" required>
            <button class="btn btn-outline-secondary" type="button" id="btn-gen-reset-pwd">
              <i class="bi bi-shuffle"></i> Tạo tự động
            </button>
          </div>
          <div class="pwd-display-box orange mt-3" id="reset-pwd-display">
            <i class="bi bi-clipboard me-1"></i>
            Mật khẩu: <strong id="reset-pwd-text"></strong>
            <button type="button" class="btn btn-sm btn-outline-warning ms-2" id="btn-copy-reset-pwd">
              <i class="bi bi-copy"></i> Sao chép
            </button>
          </div>
          <div class="alert alert-warning mt-3 mb-0 py-2" style="font-size:.85rem;">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            Mật khẩu mới có hiệu lực ngay. Hãy thông báo cho khách hàng.
          </div>
        </div>
        <div class="modal-footer border-0 pb-4 px-4">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
            <i class="bi bi-x-circle me-1"></i> Huỷ
          </button>
          <button type="submit" class="btn btn-warning px-4 text-white fw-bold">
            <i class="bi bi-key-fill me-1"></i> Xác nhận đặt lại
          </button>
        </div>
      </form>
    </div>
  </div>
</div>


<script>
// Tạo mật khẩu ngẫu nhiên
function generatePassword(length = 10) {
  const chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%';
  return Array.from({length}, () => chars[Math.floor(Math.random() * chars.length)]).join('');
}

// Đo độ mạnh mật khẩu
function checkStrength(pwd) {
  let score = 0;
  if (pwd.length >= 8)           score++;
  if (/[A-Z]/.test(pwd))         score++;
  if (/[0-9]/.test(pwd))         score++;
  if (/[^A-Za-z0-9]/.test(pwd))  score++;
  const levels = [
    {w:'0%',   c:'',        l:''},
    {w:'25%',  c:'#dc3545', l:'Yêu'},
    {w:'50%',  c:'#fd7e14', l:'Trung bình'},
    {w:'75%',  c:'#ffc107', l:'Khá mạnh'},
    {w:'100%', c:'#28a745', l:'Mạnh'},
  ];
  const bar = document.getElementById('strength-bar');
  const txt = document.getElementById('strength-text');
  if(bar && txt) {
    bar.style.width = levels[score].w;
    bar.style.background = levels[score].c;
    txt.textContent = levels[score].l;
  }
}

// Hàm sao chép + đổi text nút
function setupCopy(btnId, sourceId) {
  const btn = document.getElementById(btnId);
  if(btn) {
    btn.addEventListener('click', function () {
      navigator.clipboard.writeText(document.getElementById(sourceId).textContent).then(() => {
        this.innerHTML = '<i class="bi bi-check2"></i> Đã sao chép';
        setTimeout(() => { this.innerHTML = '<i class="bi bi-copy"></i> Sao chép'; }, 2000);
      });
    });
  }
}

document.addEventListener('DOMContentLoaded', function () {

  // --- 1. CODE XỬ LÝ URL (Sửa lỗi Reload hiện lại thông báo) ---
  if (window.history.replaceState) {
      const url = new URL(window.location.href);
      if (url.searchParams.has('msg') || url.searchParams.has('error')) {
          url.searchParams.delete('msg');
          url.searchParams.delete('error');
          window.history.replaceState({path: url.href}, '', url.href);
      }
  }

  // ---- Modal Thêm tài khoản ----
  const addPwdInput   = document.getElementById('add-pwd-input');
  const addPwdDisplay = document.getElementById('add-pwd-display');
  if(addPwdInput) addPwdInput.addEventListener('input', () => checkStrength(addPwdInput.value));

  const btnGenPwd = document.getElementById('btn-gen-pwd');
  if(btnGenPwd) {
      btnGenPwd.addEventListener('click', function () {
        const pwd = generatePassword();
        addPwdInput.value = pwd;
        document.getElementById('add-pwd-text').textContent = pwd;
        addPwdDisplay.style.display = 'block';
        checkStrength(pwd);
      });
  }

  setupCopy('btn-copy-add-pwd', 'add-pwd-text');

  const modalAddUser = document.getElementById('modalAddUser');
  if(modalAddUser) {
      modalAddUser.addEventListener('hidden.bs.modal', function () {
        document.getElementById('formAddUser').reset();
        addPwdDisplay.style.display = 'none';
        document.getElementById('strength-bar').style.width = '0';
        document.getElementById('strength-text').textContent = '';
      });
  }

  // ---- Modal Khởi tạo mật khẩu ----
  const resetPwdInput   = document.getElementById('reset-pwd-input');
  const resetPwdDisplay = document.getElementById('reset-pwd-display');
  const modalResetPwd   = document.getElementById('modalResetPwd');

  if(modalResetPwd) {
      modalResetPwd.addEventListener('show.bs.modal', function (e) {
        const btn = e.relatedTarget;
        document.getElementById('reset-ma-kh').value        = btn.dataset.maKh;
        document.getElementById('reset-ho-ten').textContent = btn.dataset.hoTen;
        resetPwdInput.value = '';
        resetPwdDisplay.style.display = 'none';
      });
  }

  const btnGenReset = document.getElementById('btn-gen-reset-pwd');
  if(btnGenReset) {
      btnGenReset.addEventListener('click', function () {
        const pwd = generatePassword();
        resetPwdInput.value = pwd;
        document.getElementById('reset-pwd-text').textContent = pwd;
        resetPwdDisplay.style.display = 'block';
      });
  }

  setupCopy('btn-copy-reset-pwd', 'reset-pwd-text');

  // ---- Hàm gọi AJAX khóa/mở khóa ----
  function ajaxToggleLock(action, maKh, hoTen, btn, row) {
    const isLock = (action === 'lock');

    Swal.fire({
      title: isLock ? 'Khóa tài khoản?' : 'Mở khóa tài khoản?',
      text: (isLock ? 'Bạn có chắc muốn khóa tài khoản ' : 'Bạn có chắc muốn mở khóa tài khoản ') + hoTen + '?',
      icon: isLock ? 'warning' : 'question',
      showCancelButton: true,
      confirmButtonText: isLock ? 'Xác nhận khóa' : 'Xác nhận mở khóa',
      cancelButtonText: 'Huỷ',
      confirmButtonColor: isLock ? '#dc3545' : '#28a745',
      customClass: { popup: 'my-swal-popup' }
    }).then(function(result) {
      if (!result.isConfirmed) return;

      // Gọi AJAX tới server
      const params = new URLSearchParams();
      params.append('action', action);
      params.append('ma_kh', maKh);

      fetch('ajax-lock.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: params
      })
      .then(res => res.json())
      .then(data => {
        if (!data.success) throw new Error('Server error');

        // Cập nhật badge trạng thái
        const badgeCell = row.querySelector('td:nth-child(6)');
        if (badgeCell) {
          badgeCell.innerHTML = isLock
            ? '<span class="badge rounded-pill bg-danger">Đã bị khóa</span>'
            : '<span class="badge rounded-pill bg-success">Hoạt động</span>';
        }

        // Đổi icon & class nút
        if (isLock) {
          btn.classList.remove('lock-icon', 'btn-ajax-lock');
          btn.classList.add('unlock-icon', 'btn-ajax-unlock');
          btn.title = 'Mở khóa tài khoản';
          btn.innerHTML = '<i class="bi bi-unlock-fill"></i>';
        } else {
          btn.classList.remove('unlock-icon', 'btn-ajax-unlock');
          btn.classList.add('lock-icon', 'btn-ajax-lock');
          btn.title = 'Khóa tài khoản';
          btn.innerHTML = '<i class="bi bi-lock-fill"></i>';
        }

        // Thông báo thành công
        Swal.fire({
          icon: isLock ? 'warning' : 'success',
          title: isLock ? 'Đã khoá tài khoản!' : 'Đã mở khoá tài khoản!',
          showConfirmButton: false,
          timer: 1500,
          customClass: { popup: 'my-swal-popup' }
        });
      })
      .catch(() => {
        Swal.fire({ icon: 'error', title: 'Có lỗi xảy ra!', text: 'Vui lòng thử lại.', customClass: { popup: 'my-swal-popup' } });
      });
    });
  }

  // ---- Lắng nghe click cho nút Khóa và Mở khóa (dùng event delegation) ----
  document.addEventListener('click', function(e) {
    const btnLock   = e.target.closest('.btn-ajax-lock');
    const btnUnlock = e.target.closest('.btn-ajax-unlock');
    const btn = btnLock || btnUnlock;
    if (!btn) return;

    const maKh  = btn.dataset.maKh;
    const hoTen = btn.dataset.hoTen;
    const row   = btn.closest('tr');
    const action = btnLock ? 'lock' : 'unlock';

    ajaxToggleLock(action, maKh, hoTen, btn, row);
  });
});
</script>

<?php require_once 'includes/footer.php'; ?>