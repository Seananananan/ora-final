<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

require_guest();

$error = '';
$email = '';
$success = '';

if (isset($_GET['registered']) && $_GET['registered'] === '1') {
    $success = 'Registration successful. Please log in.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Invalid email or password.';
    } else {
        $db = get_db_connection();
        $stmt = $db->prepare('SELECT user_id, username, email, password FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, (string) $user['password'])) {
            $_SESSION['user_id'] = (int) $user['user_id'];
            $_SESSION['username'] = (string) $user['username'];
            $_SESSION['email'] = (string) $user['email'];
            header('Location: dashboard.php');
            exit;
        }

        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Ora | Login</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
  />

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="css/login.css" />
</head>
<body>
  <div class="login-page d-flex flex-column min-vh-100">
    <header class="py-3">
      <div class="container">
        <a href="index.php" class="brand d-inline-flex align-items-center gap-2 text-decoration-none">
          <span class="brand-box"></span>
          <span>Ora</span>
        </a>
      </div>
    </header>

    <main class="flex-grow-1 d-flex align-items-center py-4">
      <div class="container">
        <div class="row align-items-center g-4 g-lg-5">
          <div class="col-lg-6 order-2 order-lg-1">
            <div class="login-visual d-flex justify-content-center">
              <div class="visual-frame"></div>
            </div>
          </div>

          <div class="col-lg-6 order-1 order-lg-2">
            <div class="login-content mx-auto">
              <h1 class="fw-bold mb-3">Login</h1>
              <p class="login-subtext">
                Access your account to stay organized and manage your time effectively.
              </p>

              <?php if ($success !== ''): ?>
                <div class="alert alert-success" role="alert">
                  <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
                </div>
              <?php endif; ?>

              <?php if ($error !== ''): ?>
                <div class="alert alert-danger" role="alert">
                  <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
              <?php endif; ?>

              <form method="POST" action="login.php" class="login-form">
                <div class="mb-3">
                  <input
                    type="email"
                    name="email"
                    class="form-control custom-input"
                    placeholder="Enter your email"
                    value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                    required
                  />
                </div>

                <div class="mb-3">
                  <input
                    type="password"
                    name="password"
                    class="form-control custom-input"
                    placeholder="Enter your password"
                    required
                  />
                </div>

                <div class="d-flex justify-content-end mb-4">
                  <a href="#" class="forgot-link text-decoration-none">Forgot Password?</a>
                </div>

                <button type="submit" class="btn login-btn w-100">Continue</button>
              </form>

              <div class="signup-text text-center">
                Don’t have an account? <a href="register.php">Sign up</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>