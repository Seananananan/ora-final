<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
require_authentication();

$db = get_db_connection();
$userId = (int) ($_SESSION['user_id'] ?? 0);

$errors = [];
$successMessage = '';

// Support older DB schema before avatar migration is applied.
$hasAvatarColumn = false;
$colStmt = $db->prepare(
  "SELECT COUNT(*) AS cnt
   FROM information_schema.COLUMNS
   WHERE table_schema = DATABASE()
     AND table_name = 'users'
     AND column_name = 'avatar_path'"
);
$colStmt->execute();
$colRow = $colStmt->get_result()->fetch_assoc();
$colStmt->close();
$hasAvatarColumn = ((int) ($colRow['cnt'] ?? 0)) > 0;

$selectSql = $hasAvatarColumn
  ? 'SELECT username, email, avatar_path FROM users WHERE user_id = ? LIMIT 1'
  : 'SELECT username, email FROM users WHERE user_id = ? LIMIT 1';

$userStmt = $db->prepare($selectSql);
$userStmt->bind_param('i', $userId);
$userStmt->execute();
$userRow = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

if (!$userRow) {
  // Session exists but user row missing; force logout.
  header('Location: logout.php');
  exit;
}

$username = (string) $userRow['username'];
$email = (string) $userRow['email'];
$avatarPath = $hasAvatarColumn ? (string) ($userRow['avatar_path'] ?? '') : '';

function is_allowed_image_upload(array $file): bool
{
  if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    return false;
  }
  $tmp = (string) ($file['tmp_name'] ?? '');
  if ($tmp === '' || !is_uploaded_file($tmp)) {
    return false;
  }
  $size = (int) ($file['size'] ?? 0);
  if ($size <= 0 || $size > 2 * 1024 * 1024) { // 2MB
    return false;
  }
  $info = @getimagesize($tmp);
  if ($info === false) {
    return false;
  }
  $mime = (string) ($info['mime'] ?? '');
  return in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true);
}

function avatar_extension_from_mime(string $mime): string
{
  return match ($mime) {
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    default => 'bin',
  };
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim((string) ($_POST['fullName'] ?? ''));
  $email = trim((string) ($_POST['email'] ?? ''));
  $newPassword = (string) ($_POST['password'] ?? '');
  $avatarFile = $_FILES['avatar'] ?? null;

  if ($username === '') {
    $errors[] = 'Full name is required.';
  }
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email.';
  }
  if ($newPassword !== '' && strlen($newPassword) < 6) {
    $errors[] = 'Password must be at least 6 characters (or leave blank).';
  }
  if (!$hasAvatarColumn && is_array($avatarFile) && (($avatarFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE)) {
    $errors[] = 'Avatar upload is not enabled yet. Run `database/alter_users_add_avatar.sql` in phpMyAdmin first.';
  }

  if ($hasAvatarColumn && is_array($avatarFile) && (($avatarFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE)) {
    if (!is_allowed_image_upload($avatarFile)) {
      $errors[] = 'Avatar must be a JPG, PNG, or WEBP image up to 2MB.';
    }
  }

  if (!$errors) {
    // Check unique email (excluding this user)
    $checkStmt = $db->prepare('SELECT user_id FROM users WHERE email = ? AND user_id <> ? LIMIT 1');
    $checkStmt->bind_param('si', $email, $userId);
    $checkStmt->execute();
    $existing = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    if ($existing) {
      $errors[] = 'That email is already in use.';
    } else {
      // Handle avatar upload (optional)
      $newAvatarPath = $avatarPath;
      if ($hasAvatarColumn && is_array($avatarFile) && (($avatarFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK)) {
        $tmp = (string) $avatarFile['tmp_name'];
        $info = getimagesize($tmp);
        $mime = (string) ($info['mime'] ?? '');
        $ext = avatar_extension_from_mime($mime);

        $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'avatars';
        if (!is_dir($uploadDir)) {
          mkdir($uploadDir, 0775, true);
        }

        $filename = 'user-' . $userId . '-' . time() . '.' . $ext;
        $dest = $uploadDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmp, $dest)) {
          $errors[] = 'Failed to save uploaded avatar.';
        } else {
          $newAvatarPath = 'uploads/avatars/' . $filename;
        }
      }

      if ($errors) {
        // fall through to render errors
      } elseif ($newPassword !== '') {
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        if ($hasAvatarColumn) {
          $updateStmt = $db->prepare('UPDATE users SET username = ?, email = ?, password = ?, avatar_path = ? WHERE user_id = ?');
          $updateStmt->bind_param('ssssi', $username, $email, $hashed, $newAvatarPath, $userId);
        } else {
          $updateStmt = $db->prepare('UPDATE users SET username = ?, email = ?, password = ? WHERE user_id = ?');
          $updateStmt->bind_param('sssi', $username, $email, $hashed, $userId);
        }
      } else {
        if ($hasAvatarColumn) {
          $updateStmt = $db->prepare('UPDATE users SET username = ?, email = ?, avatar_path = ? WHERE user_id = ?');
          $updateStmt->bind_param('sssi', $username, $email, $newAvatarPath, $userId);
        } else {
          $updateStmt = $db->prepare('UPDATE users SET username = ?, email = ? WHERE user_id = ?');
          $updateStmt->bind_param('ssi', $username, $email, $userId);
        }
      }

      if (!$errors) {
        $updateStmt->execute();
        $updateStmt->close();

        $_SESSION['username'] = $username;
        $_SESSION['email'] = $email;
        if ($hasAvatarColumn) {
          $avatarPath = $newAvatarPath;
        }

        $successMessage = 'Profile updated successfully.';
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Ora | Profile</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="css/navbar.css" />
  <link rel="stylesheet" href="css/profile.css" />
</head>
<body>
  <div class="profile-layout d-flex">
    <?php include 'navbar.php'; ?>

    <main class="profile-main flex-grow-1 p-4">
      <section class="profile-head">
        <h1>Profile</h1>
        <p>Manage your account details.</p>
      </section>

      <section class="profile-card-wrap">
        <form id="profileForm" class="profile-card" method="POST" action="profile.php" enctype="multipart/form-data" novalidate>
          <div class="profile-top">
            <div class="avatar-wrap">
              <img
                id="profileImagePreview"
                src="<?php echo htmlspecialchars($avatarPath !== '' ? $avatarPath : 'https://placehold.co/140x140/e9ebff/4a4fd3?text=ORA', ENT_QUOTES, 'UTF-8'); ?>"
                alt="User profile image"
                class="profile-avatar"
              />
              <label for="profileImageInput" class="avatar-change-btn">Change Photo</label>
              <input type="file" id="profileImageInput" name="avatar" accept="image/jpeg,image/png,image/webp" hidden />
            </div>

            <div class="profile-actions">
              <button type="button" id="editBtn" class="btn profile-btn profile-btn-edit">Edit</button>
              <button type="submit" id="saveBtn" class="btn profile-btn profile-btn-save" disabled>Save</button>
            </div>
          </div>

          <div class="profile-fields">
            <div class="field-block">
              <label for="fullNameInput" class="field-label">Full Name</label>
              <input
                id="fullNameInput"
                name="fullName"
                type="text"
                class="form-control profile-input"
                placeholder="Enter your full name"
                required
                disabled
                value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>"
              />
            </div>

            <div class="field-block">
              <label for="emailInput" class="field-label">Email</label>
              <input
                id="emailInput"
                name="email"
                type="email"
                class="form-control profile-input"
                placeholder="Enter your email"
                required
                disabled
                value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
              />
            </div>

            <div class="field-block">
              <label for="passwordInput" class="field-label">Password</label>
              <input
                id="passwordInput"
                name="password"
                type="password"
                class="form-control profile-input"
                placeholder="New password (leave blank to keep current)"
                minlength="6"
                disabled
              />
            </div>
          </div>

          <p id="profileMessage" class="profile-message <?php echo $errors ? 'error' : ($successMessage ? 'success' : ''); ?>" aria-live="polite">
            <?php if ($errors): ?>
              <?php foreach ($errors as $err): ?>
                <span><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></span>
              <?php endforeach; ?>
            <?php elseif ($successMessage): ?>
              <?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?>
            <?php endif; ?>
          </p>
        </form>
      </section>
    </main>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const DEFAULT_AVATAR = "https://placehold.co/140x140/e9ebff/4a4fd3?text=ORA";

    const profileForm = document.getElementById("profileForm");
    const fullNameInput = document.getElementById("fullNameInput");
    const emailInput = document.getElementById("emailInput");
    const passwordInput = document.getElementById("passwordInput");
    const imageInput = document.getElementById("profileImageInput");
    const imagePreview = document.getElementById("profileImagePreview");
    const editBtn = document.getElementById("editBtn");
    const saveBtn = document.getElementById("saveBtn");
    const profileMessage = document.getElementById("profileMessage");

    let isEditMode = false;

    function setEditMode(enabled) {
      isEditMode = enabled;

      fullNameInput.disabled = !enabled;
      emailInput.disabled = !enabled;
      passwordInput.disabled = !enabled;
      imageInput.disabled = !enabled;

      saveBtn.disabled = !enabled;
      editBtn.disabled = enabled;
      if (enabled) {
        profileMessage.textContent = "Editing mode enabled.";
        profileMessage.classList.remove("error");
        profileMessage.classList.add("success");
      }
    }

    editBtn.addEventListener("click", () => {
      setEditMode(true);
      fullNameInput.focus();
    });

    imageInput.addEventListener("change", (event) => {
      const selectedFile = event.target.files && event.target.files[0];
      if (!selectedFile || !isEditMode) {
        return;
      }

      const fileReader = new FileReader();
      fileReader.onload = () => {
        imagePreview.src = String(fileReader.result || DEFAULT_AVATAR);
      };
      fileReader.readAsDataURL(selectedFile);
    });

    profileForm.addEventListener("submit", (event) => {
      if (!isEditMode) {
        event.preventDefault();
        return;
      }
    });
    setEditMode(false);
  </script>
</body>
</html>
