<?php
require_once __DIR__.'/_auth.php';
require_once __DIR__.'/../db.php';

$adminId = isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : 0;
if ($adminId <= 0) {
    header('Location: login.php');
    exit;
}

$profileError = '';
$profileSuccess = '';

// Load current admin data
$adminUsername = isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : '';
$adminEmailDb = '';

if ($res = mysqli_query($con, "SELECT username, email FROM admins WHERE admin_id=".$adminId." LIMIT 1")) {
    if ($row = mysqli_fetch_assoc($res)) {
        $adminUsername = $row['username'];
        $adminEmailDb = (string)($row['email'] ?? '');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $newUsername = trim($_POST['username'] ?? '');
        $newEmail = trim($_POST['email'] ?? '');

        if ($newUsername === '') {
            $profileError = 'Username is required.';
        } elseif ($newEmail !== '' && !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $profileError = 'Please enter a valid email address.';
        } else {
            $uEsc = mysqli_real_escape_string($con, $newUsername);
            $emailCond = $newEmail !== '' ? "email='".mysqli_real_escape_string($con, $newEmail)."'" : "email IS NOT NULL";
            $checkSql = "SELECT admin_id FROM admins WHERE (username='".$uEsc."'".
                        ($newEmail !== '' ? " OR email='".mysqli_real_escape_string($con, $newEmail)."'" : '').
                        ") AND admin_id<>".$adminId." LIMIT 1";
            $exists = mysqli_query($con, $checkSql);
            if ($exists && mysqli_num_rows($exists) > 0) {
                $profileError = 'Another admin already uses that username or email.';
            } else {
                $emailValue = $newEmail !== '' ? "'".mysqli_real_escape_string($con, $newEmail)."'" : 'NULL';
                $updateSql = "UPDATE admins SET username='".$uEsc."', email=".$emailValue." WHERE admin_id=".$adminId." LIMIT 1";
                if (mysqli_query($con, $updateSql)) {
                    $_SESSION['admin_username'] = $newUsername;
                    $adminUsername = $newUsername;
                    $adminEmailDb = $newEmail;
                    $profileSuccess = 'Profile updated successfully.';
                } else {
                    $profileError = 'Could not update profile. Please try again.';
                }
            }
        }
    } elseif (isset($_POST['upload_avatar'])) {
        if (!isset($_FILES['avatar']) || !is_uploaded_file($_FILES['avatar']['tmp_name'])) {
            $profileError = 'Please choose an image to upload.';
        } else {
            $file = $_FILES['avatar'];
            $allowedExt = ['jpg','jpeg','png','webp'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) {
                $profileError = 'Invalid image type. Allowed: jpg, jpeg, png, webp.';
            } else {
                $imgDirFs = dirname(__DIR__) . '/img/admins/';
                if (!is_dir($imgDirFs)) {
                    @mkdir($imgDirFs, 0775, true);
                }
                $targetName = 'admin-'.$adminId.'.'.$ext;
                $targetFs = $imgDirFs.$targetName;
                if (move_uploaded_file($file['tmp_name'], $targetFs)) {
                    $profileSuccess = 'Profile picture updated.';
                } else {
                    $profileError = 'Failed to upload image. Please try again.';
                }
            }
        }
    }
}

$pageTitle = 'Admin Profile';
$activePage = '';
include __DIR__.'/includes/admin_header.php';
?>
<div class="container px-6 mx-auto grid">
  <h2 class="my-6 text-2xl font-semibold text-gray-700 dark:text-gray-200">
    Profile
  </h2>

  <div class="w-full mb-8 overflow-hidden rounded-lg shadow-xs bg-white dark:bg-gray-800 max-w-2xl">
    <div class="px-4 py-3 border-b dark:border-gray-700 flex items-center justify-between">
      <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200">Account details</h3>
    </div>
    <div class="px-6 py-6">
      <?php if ($profileError !== ''): ?>
      <div class="mb-4 px-4 py-3 text-sm text-red-700 bg-red-100 rounded-lg dark:bg-red-700 dark:text-red-100">
        <?php echo htmlspecialchars($profileError); ?>
      </div>
      <?php endif; ?>

      <?php if ($profileSuccess !== ''): ?>
      <div class="mb-4 px-4 py-3 text-sm text-green-700 bg-green-100 rounded-lg dark:bg-green-700 dark:text-green-100">
        <?php echo htmlspecialchars($profileSuccess); ?>
      </div>
      <?php endif; ?>

      <div class="grid gap-6 md:grid-cols-3 mb-6 items-center">
        <div class="flex items-center md:col-span-1">
          <?php
          $avatarWeb = '';
          $baseFs = dirname(__DIR__) . '/img/admins/';
          $baseWeb = '../img/admins/';
          $candidates = [
            'admin-'.$adminId.'.jpeg',
            'admin-'.$adminId.'.jpg',
            'admin-'.$adminId.'.png',
            'admin-'.$adminId.'.webp',
          ];
          foreach ($candidates as $f) {
            if (is_file($baseFs.$f)) {
              $avatarWeb = $baseWeb.$f;
              break;
            }
          }
          ?>
          <?php if ($avatarWeb !== ''): ?>
          <img src="<?php echo htmlspecialchars($avatarWeb, ENT_QUOTES); ?>" alt="Avatar" class="w-20 h-20 rounded-full object-cover" />
          <?php else: ?>
          <div class="flex items-center justify-center w-20 h-20 rounded-full bg-purple-600 text-white text-2xl font-semibold">
            <span><?php echo strtoupper(substr($adminUsername !== '' ? $adminUsername : 'A', 0, 1)); ?></span>
          </div>
          <?php endif; ?>
        </div>
        <div class="md:col-span-2">
          <form method="post" enctype="multipart/form-data" class="space-y-4">
            <label class="block text-sm">
              <span class="text-gray-700 dark:text-gray-400">Change profile picture</span>
              <input
                class="block w-full mt-1 text-sm text-gray-700 dark:text-gray-300 dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:focus:shadow-outline-gray form-input"
                type="file"
                name="avatar"
                accept="image/*"
              />
            </label>
            <button
              type="submit"
              name="upload_avatar"
              class="inline-flex items-center px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple"
            >
              Upload
            </button>
          </form>
        </div>
      </div>

      <form method="post" class="space-y-4">
        <label class="block text-sm">
          <span class="text-gray-700 dark:text-gray-400">Username</span>
          <input
            class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
            type="text"
            name="username"
            value="<?php echo htmlspecialchars($adminUsername, ENT_QUOTES); ?>"
            required
          />
        </label>

        <label class="block text-sm">
          <span class="text-gray-700 dark:text-gray-400">Email</span>
          <input
            class="block w-full mt-1 text-sm dark:border-gray-600 dark:bg-gray-700 focus:border-purple-400 focus:outline-none focus:shadow-outline-purple dark:text-gray-300 dark:focus:shadow-outline-gray form-input"
            type="email"
            name="email"
            value="<?php echo htmlspecialchars($adminEmailDb, ENT_QUOTES); ?>"
          />
        </label>

        <button
          type="submit"
          name="update_profile"
          class="inline-flex items-center px-4 py-2 mt-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple"
        >
          Save changes
        </button>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__.'/includes/admin_footer.php'; ?>
