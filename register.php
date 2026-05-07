<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

require_guest();

$errors = [];
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $agreedToTerms = isset($_POST['terms']);

    if ($name === '') {
        $errors[] = 'Name is required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if (!$agreedToTerms) {
        $errors[] = 'You must agree to the terms.';
    }

    if (!$errors) {
        $db = get_db_connection();
        $checkStmt = $db->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
        $checkStmt->bind_param('s', $email);
        $checkStmt->execute();
        $existingUser = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        if ($existingUser) {
            $errors[] = 'An account with this email already exists.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $insertStmt = $db->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
            $insertStmt->bind_param('sss', $name, $email, $hashedPassword);
            $insertStmt->execute();
            $userId = (int) $insertStmt->insert_id;
            $insertStmt->close();

            header('Location: login.php?registered=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Ora | Register</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
  />

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="css/register.css" />
</head>
<body>
  <div class="register-page d-flex flex-column min-vh-100">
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
            <div class="register-visual d-flex justify-content-center">
              <div class="visual-frame"></div>
            </div>
          </div>

          <div class="col-lg-6 order-1 order-lg-2">
            <div class="register-content mx-auto">
              <h1 class="fw-bold mb-3">Create an Account</h1>
              <p class="register-subtext">
                Get started and take control of your time and tasks.
              </p>

              <?php if ($errors): ?>
                <div class="alert alert-danger" role="alert">
                  <?php foreach ($errors as $error): ?>
                    <div><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>

              <form class="register-form" method="POST" action="register.php">
                <div class="mb-3">
                  <input
                    type="text"
                    name="name"
                    class="form-control custom-input"
                    placeholder="Enter your name"
                    value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>"
                    required
                  />
                </div>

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
                  <input type="password" name="password" class="form-control custom-input" placeholder="Create a password" required />
                </div>

                <div class="form-check terms-wrap mb-4">
                  <input class="form-check-input custom-check" type="checkbox" name="terms" id="terms" required />
                  <label class="form-check-label terms-label" for="terms">
                    By signing up, I have read and agree to Ora's Terms and Privacy Policy.
                  </label>
                </div>

                <button type="submit" class="btn register-btn w-100">Continue</button>
              </form>

              <div class="login-text text-center">
                Have an account? <a href="login.php">Log in</a>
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