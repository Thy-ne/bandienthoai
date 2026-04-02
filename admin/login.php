<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// Nếu đã đăng nhập thì redirect về trang chủ admin
if (isset($_SESSION['admin'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Kết nối DB để xác thực
    require_once '../includes/db.php';
    $db = get_db();
    $stmt = $db->prepare("SELECT * FROM admin WHERE ten_dang_nhap = ? LIMIT 1");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();

// SỬA TẠI ĐÂY: Thay password_verify bằng so sánh trực tiếp
    if ($admin && $password === $admin['mat_khau']) {
        $_SESSION['admin'] = [
            'ma_admin'      => $admin['ma_admin'],
            'ten_admin'     => $admin['ho_ten'], // Lưu ý: Trong DB của bạn là 'ho_ten' chứ không phải 'ten_admin'
            'ten_dang_nhap' => $admin['ten_dang_nhap'],
        ];
        header('Location: index.php');
        exit;
    } else {
        $error = 'Tên đăng nhập hoặc mật khẩu không đúng!';
    }
}

$page_title = 'Đăng nhập Admin';
$body_class = 'login-page';
require_once 'includes/header.php';
?>

<main class="main">
  <div class="page-title light-background">
    <div class="container d-lg-flex justify-content-between align-items-center">
      <h1 class="mb-2 mb-lg-0">Đăng nhập dành cho Admin</h1>
      <nav class="breadcrumbs">
        <ol>
          <li><a href="../index.php">Trang chủ</a></li>
          <li class="current">Đăng nhập Admin</li>
        </ol>
      </nav>
    </div>
  </div>

  <section id="login" class="login section">
    <div class="container" data-aos="fade-up" data-aos-delay="100">
      <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10">
          <div class="auth-container" data-aos="fade-in" data-aos-delay="200">
            <div class="auth-form login-form active">
              <div class="form-header">
                <h3>Chào mừng bạn đã trở lại!</h3>
                <p>Đăng nhập tài khoản quản trị</p>
              </div>

              <?php if ($error): ?>
              <div class="alert alert-danger mx-3"><?= htmlspecialchars($error) ?></div>
              <?php endif; ?>

              <form class="auth-form-content" method="POST" action="login.php">
                <div class="input-group mb-3">
                  <span class="input-icon"><i class="bi bi-person"></i></span>
                  <input type="text" class="form-control" name="username"
                         placeholder="Tên đăng nhập" autocomplete="username"
                         value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                </div>

                <div class="input-group mb-3">
                  <span class="input-icon"><i class="bi bi-lock"></i></span>
                  <input type="password" class="form-control" name="password"
                         id="password" placeholder="Mật khẩu" autocomplete="current-password" required>
                  <span class="password-toggle" style="cursor:pointer;" onclick="
                    var p=document.getElementById('password');
                    var i=this.querySelector('i');
                    if(p.type==='password'){p.type='text';i.className='bi bi-eye-slash';}
                    else{p.type='password';i.className='bi bi-eye';}
                  ">
                    <i class="bi bi-eye"></i>
                  </span>
                </div>

                <button type="submit" class="auth-btn primary-btn mb-3">
                  Đăng nhập <i class="bi bi-arrow-right"></i>
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>

<?php require_once 'includes/footer.php'; ?>