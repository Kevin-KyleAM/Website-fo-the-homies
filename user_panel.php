<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    echo "<script>
            alert('Please login first.');
            window.location.href = 'login.php';
          </script>";
    exit();
}

$has_db = false;
if (file_exists("db.php")) {
    include "db.php";
    $has_db = isset($conn);
}

$admin_emails = ["atomicbieber@gmail.com", "fernan21@gmail.com"];
$embed = isset($_GET['embed']) && (string)$_GET['embed'] === '1';
$self = $embed ? 'user_panel.php?embed=1' : 'user_panel.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ensure_csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf_token'];
}

function avatar_dir(): string
{
    $dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'avatars';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

function avatar_web_path(int $userId): ?string
{
    $base = 'uploads/avatars/user_' . $userId;
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $web = $base . '.' . $ext;
        $disk = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $web);
        if (is_file($disk)) {
            return $web;
        }
    }
    return null;
}

function delete_other_avatars(int $userId, string $keepExt): void
{
    $dir = avatar_dir();
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        if ($ext === $keepExt) {
            continue;
        }
        $path = $dir . DIRECTORY_SEPARATOR . 'user_' . $userId . '.' . $ext;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

$userId = (int)$_SESSION['user_id'];
$userName = (string)($_SESSION['user_name'] ?? '');
$userEmail = (string)($_SESSION['user_email'] ?? '');

function photos_dir(int $userId): string
{
    $dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'user_photos' . DIRECTORY_SEPARATOR . 'user_' . $userId;
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

function list_user_photos(int $userId): array
{
    $dir = photos_dir($userId);
    $files = glob($dir . DIRECTORY_SEPARATOR . '*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
    usort($files, static function (string $a, string $b): int {
        return filemtime($b) <=> filemtime($a);
    });
    return $files;
}

function user_photo_web_path(int $userId, string $diskPath): string
{
    $baseDir = photos_dir($userId);
    $file = basename($diskPath);
    $web = 'uploads/user_photos/user_' . $userId . '/' . $file;
    // prevent path traversal even if diskPath is weird
    $disk = $baseDir . DIRECTORY_SEPARATOR . $file;
    if (!is_file($disk)) {
        return '';
    }
    return $web;
}

$message = '';
$message_type = '';

// account stats (optional DB)
$credits = null;
$rented_count = null;
if ($has_db) {
    $hasCreditsCol = false;
    $checkCredits = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'credits'");
    if ($checkCredits && mysqli_num_rows($checkCredits) > 0) {
        $hasCreditsCol = true;
    }

    if ($hasCreditsCol) {
        $res = mysqli_query($conn, "SELECT credits FROM users WHERE id = $userId LIMIT 1");
        if ($res && mysqli_num_rows($res) > 0) {
            $row = mysqli_fetch_assoc($res);
            $credits = (int)($row['credits'] ?? 0);
        } else {
            $credits = 0;
        }
    }

    $hasRentalsTable = false;
    $checkRentals = mysqli_query($conn, "SHOW TABLES LIKE 'rentals'");
    if ($checkRentals && mysqli_num_rows($checkRentals) > 0) {
        $hasRentalsTable = true;
    }
    if ($hasRentalsTable) {
        $res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM rentals WHERE user_id = $userId");
        if ($res && mysqli_num_rows($res) > 0) {
            $row = mysqli_fetch_assoc($res);
            $rented_count = (int)($row['c'] ?? 0);
        } else {
            $rented_count = 0;
        }
    }
}

// handle photo actions
$csrf = ensure_csrf_token();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $postedToken = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrf, $postedToken)) {
        $message = 'Session expired. Please refresh and try again.';
        $message_type = 'error';
    } else {
        if ($action === 'upload_avatar') {
            if (!isset($_FILES['avatar']) || !is_array($_FILES['avatar'])) {
                $message = 'Please choose an image file.';
                $message_type = 'error';
            } else {
                $file = $_FILES['avatar'];
                if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    $message = 'Upload failed. Please try again.';
                    $message_type = 'error';
                } else {
                    $tmp = (string)($file['tmp_name'] ?? '');
                    $origName = (string)($file['name'] ?? '');
                    $size = (int)($file['size'] ?? 0);

                    if ($size <= 0 || $size > 5 * 1024 * 1024) {
                        $message = 'File must be under 5MB.';
                        $message_type = 'error';
                    } else {
                        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
                        if (!in_array($ext, $allowedExt, true)) {
                            $message = 'Allowed types: JPG, PNG, WEBP.';
                            $message_type = 'error';
                        } else {
                            $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : null;
                            $mime = $finfo ? (string)finfo_file($finfo, $tmp) : '';
                            if ($finfo) {
                                finfo_close($finfo);
                            }

                            $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
                            if ($mime !== '' && !in_array($mime, $allowedMime, true)) {
                                $message = 'Invalid image file.';
                                $message_type = 'error';
                            } else {
                                $destDir = avatar_dir();
                                $destDisk = $destDir . DIRECTORY_SEPARATOR . 'user_' . $userId . '.' . $ext;

                                if (move_uploaded_file($tmp, $destDisk)) {
                                    delete_other_avatars($userId, $ext);
                                    $message = 'Profile photo updated.';
                                    $message_type = 'success';
                                } else {
                                    $message = 'Could not save the uploaded file.';
                                    $message_type = 'error';
                                }
                            }
                        }
                    }
                }
            }
        }

        if ($action === 'upload_photos') {
            if (!isset($_FILES['photos']) || !is_array($_FILES['photos'])) {
                $message = 'Please choose at least one image.';
                $message_type = 'error';
            } else {
                $names = $_FILES['photos']['name'] ?? [];
                $tmps = $_FILES['photos']['tmp_name'] ?? [];
                $errors = $_FILES['photos']['error'] ?? [];
                $sizes = $_FILES['photos']['size'] ?? [];

                $existing = list_user_photos($userId);
                if (count($existing) >= 12) {
                    $message = 'You reached the max of 12 photos.';
                    $message_type = 'error';
                } else {
                    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
                    $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
                    $destDir = photos_dir($userId);
                    $saved = 0;

                    for ($i = 0; $i < count($names); $i++) {
                        if ($saved + count($existing) >= 12) {
                            break;
                        }
                        $err = (int)($errors[$i] ?? UPLOAD_ERR_NO_FILE);
                        if ($err !== UPLOAD_ERR_OK) {
                            continue;
                        }
                        $size = (int)($sizes[$i] ?? 0);
                        if ($size <= 0 || $size > 5 * 1024 * 1024) {
                            continue;
                        }
                        $origName = (string)($names[$i] ?? '');
                        $tmp = (string)($tmps[$i] ?? '');
                        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                        if (!in_array($ext, $allowedExt, true)) {
                            continue;
                        }
                        $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : null;
                        $mime = $finfo ? (string)finfo_file($finfo, $tmp) : '';
                        if ($finfo) {
                            finfo_close($finfo);
                        }
                        if ($mime !== '' && !in_array($mime, $allowedMime, true)) {
                            continue;
                        }

                        $suffix = bin2hex(random_bytes(8));
                        $destDisk = $destDir . DIRECTORY_SEPARATOR . 'photo_' . date('Ymd_His') . '_' . $suffix . '.' . $ext;
                        if (move_uploaded_file($tmp, $destDisk)) {
                            $saved++;
                        }
                    }

                    if ($saved > 0) {
                        $message = "Uploaded $saved photo(s).";
                        $message_type = 'success';
                    } else {
                        $message = 'No photos were uploaded (check file type/size).';
                        $message_type = 'error';
                    }
                }
            }
        }

        if ($action === 'delete_photo') {
            $file = basename((string)($_POST['file'] ?? ''));
            if ($file === '') {
                $message = 'Invalid photo.';
                $message_type = 'error';
            } else {
                $disk = photos_dir($userId) . DIRECTORY_SEPARATOR . $file;
                if (is_file($disk) && @unlink($disk)) {
                    $message = 'Photo removed.';
                    $message_type = 'success';
                } else {
                    $message = 'Could not remove photo.';
                    $message_type = 'error';
                }
            }
        }
    }
}

$avatar = avatar_web_path($userId);
$photos = list_user_photos($userId);

$initial = 'U';
if ($userName !== '') {
    $initial = strtoupper(function_exists('mb_substr') ? mb_substr($userName, 0, 1) : substr($userName, 0, 1));
} elseif ($userEmail !== '') {
    $initial = strtoupper(function_exists('mb_substr') ? mb_substr($userEmail, 0, 1) : substr($userEmail, 0, 1));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FArNorth Rentals | User Panel</title>
    <link rel="stylesheet" href="stylesheet.css">
    <style>
        <?php if ($embed): ?>
        body { background: transparent; }
        .admin-page { padding: 14px 14px; }
        footer.site-footer { display: none; }
        <?php endif; ?>
        .panel-wrap { max-width: 900px; margin: 0 auto; }
        .profile-card {
            background: #252525;
            border: 1px solid #333;
            border-radius: 16px;
            padding: 16px;
            position: relative;
            overflow: hidden;
        }
        .profile-card::before {
            content: "";
            position: absolute;
            inset: -2px;
            border-radius: 18px;
            background: linear-gradient(90deg, #ff9800, #ffd166, #e68a00, #ff9800);
            filter: blur(12px);
            opacity: 0.12;
            z-index: 0;
        }
        .profile-card > * { position: relative; z-index: 1; }
        .profile-top { display: flex; gap: 14px; align-items: center; flex-wrap: wrap; }
        .avatar {
            width: 88px;
            height: 88px;
            border-radius: 999px;
            border: 2px solid rgba(255, 152, 0, 0.9);
            background: #1a1a1a;
            overflow: hidden;
            display: grid;
            place-items: center;
            box-shadow: 0 0 22px rgba(255, 152, 0, 0.18);
        }
        .avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .avatar span { font-weight: 900; font-size: 34px; color: #ff9800; }
        .profile-name { margin: 0; font-size: 18px; color: #fff; }
        .profile-sub { margin: 6px 0 0; font-size: 13px; color: #bdbdbd; }
        .profile-grid { display: grid; grid-template-columns: 160px 1fr; gap: 10px 14px; margin-top: 14px; padding-top: 14px; border-top: 1px solid #333; }
        .label { color: #e5e7eb; font-weight: 800; }
        .value { color: #fff; font-weight: 700; }
        .stat-row { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 12px; }
        .stat {
            flex: 1 1 200px;
            background: rgba(0,0,0,0.20);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 14px;
            padding: 12px;
        }
        .stat-k { color: #bdbdbd; font-size: 12px; }
        .stat-v { color: #fff; font-weight: 900; font-size: 18px; margin-top: 6px; }
        .upload { margin-top: 14px; padding-top: 14px; border-top: 1px solid #333; display: grid; gap: 10px; }
        .file { width: 100%; padding: 10px; border-radius: 10px; border: 1px solid #3a3a3a; background: #1a1a1a; color: #fff; }
        .note { font-size: 12px; color: #9ca3af; line-height: 1.6; }
        .msg { padding: 10px 12px; border-radius: 10px; font-size: 13px; border: 1px solid #333; margin-bottom: 12px; }
        .msg.success { background: rgba(21, 63, 43, 0.4); color: #b7f1d1; border-color: rgba(31, 91, 62, 0.8); }
        .msg.error { background: rgba(59, 30, 30, 0.45); color: #f0b6b6; border-color: rgba(92, 42, 42, 0.85); }
        .gallery { margin-top: 14px; padding-top: 14px; border-top: 1px solid #333; }
        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-top: 10px; }
        .thumb {
            border-radius: 14px;
            border: 1px solid rgba(255,255,255,0.10);
            background: #1a1a1a;
            overflow: hidden;
            position: relative;
            aspect-ratio: 4 / 3;
        }
        .thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .thumb form { position: absolute; top: 8px; right: 8px; }
        .mini-btn {
            border: none;
            cursor: pointer;
            border-radius: 10px;
            padding: 6px 9px;
            font-weight: 900;
            background: rgba(0,0,0,0.55);
            color: #fff;
            border: 1px solid rgba(255,255,255,0.14);
        }
        .mini-btn:hover { border-color: rgba(255,152,0,0.9); }
    </style>
</head>
<body>

<?php if (!$embed): ?>
<header>
    <nav>
        <a href="homepage.php">Home</a>
        <a href="services.php">Services</a>
        <a href="fleet.php">Fleet</a>
        <a href="contact.php">Contact</a>
    </nav>

    <h1 class="brand-text">FArNorth Rentals</h1>

    <div class="auth-links">
        <span class="user-greeting">Hi, <?php echo h($userName); ?></span>
        <span class="auth-sep">|</span>
        <a href="user_panel.php">Profile</a>
        <?php if (in_array($userEmail, $admin_emails, true)): ?>
            <span class="auth-sep">|</span>
            <a href="admin.php">Admin</a>
        <?php endif; ?>
        <span class="auth-sep">|</span>
        <a href="logout.php">Logout</a>
    </div>
</header>
<?php endif; ?>

<main class="admin-page">
    <div class="admin-container panel-wrap">
        <h2>User Panel</h2>

        <?php if ($message !== ''): ?>
            <div class="msg <?php echo h($message_type); ?>"><?php echo h($message); ?></div>
        <?php endif; ?>

        <div class="profile-card">
            <div class="profile-top">
                <div class="avatar">
                    <?php if ($avatar): ?>
                        <img src="<?php echo h($avatar); ?>?v=<?php echo (string)time(); ?>" alt="Profile photo">
                    <?php else: ?>
                        <span><?php echo h($initial); ?></span>
                    <?php endif; ?>
                </div>
                <div>
                    <p class="profile-name"><?php echo h($userName !== '' ? $userName : 'User'); ?></p>
                    <p class="profile-sub"><?php echo h($userEmail); ?></p>
                </div>
            </div>

            <div class="profile-grid">
                <div class="label">User ID</div>
                <div class="value"><?php echo (int)$userId; ?></div>

                <div class="label">Account</div>
                <div class="value"><?php echo in_array($userEmail, $admin_emails, true) ? 'Admin' : 'User'; ?></div>
            </div>

            <div class="stat-row">
                <div class="stat">
                    <div class="stat-k">Credits</div>
                    <div class="stat-v"><?php echo $credits === null ? '—' : (int)$credits; ?></div>
                </div>
                <div class="stat">
                    <div class="stat-k">Cars Rented</div>
                    <div class="stat-v"><?php echo $rented_count === null ? '—' : (int)$rented_count; ?></div>
                </div>
            </div>

            <form class="upload" method="POST" enctype="multipart/form-data" action="<?php echo h($self); ?>">
                <div class="label">Update Photo</div>
                <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
                <input type="hidden" name="action" value="upload_avatar">
                <input class="file" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                <button type="submit" class="rent-btn">Upload</button>
                <div class="note">Max 5MB. Allowed: JPG, PNG, WEBP.</div>
            </form>

            <div class="gallery">
                <div class="label">My Photos</div>
                <div class="note">Upload a few photos to personalize your account (max 12).</div>

                <form class="upload" method="POST" enctype="multipart/form-data" action="<?php echo h($self); ?>" style="border-top:none; padding-top:0; margin-top:10px;">
                    <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
                    <input type="hidden" name="action" value="upload_photos">
                    <input class="file" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple>
                    <button type="submit" class="rent-btn">Add Photos</button>
                </form>

                <div class="gallery-grid">
                    <?php if (count($photos) === 0): ?>
                        <div class="note">No photos yet.</div>
                    <?php else: ?>
                        <?php foreach ($photos as $p): ?>
                            <?php $web = user_photo_web_path($userId, $p); ?>
                            <?php if ($web === '') continue; ?>
                            <div class="thumb">
                                <img src="<?php echo h($web); ?>?v=<?php echo (string)filemtime($p); ?>" alt="User photo">
                                <form method="POST" action="<?php echo h($self); ?>" onsubmit="return confirm('Remove this photo?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
                                    <input type="hidden" name="action" value="delete_photo">
                                    <input type="hidden" name="file" value="<?php echo h(basename($p)); ?>">
                                    <button class="mini-btn" type="submit">✕</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <?php if ($credits === null || $rented_count === null): ?>
                    <div class="note" style="margin-top:10px;">
                        Tip: To enable Credits and Cars Rented tracking, your database needs a <strong>credits</strong> column on <strong>users</strong>
                        and a <strong>rentals</strong> table.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php if (!$embed): ?>
<footer class="site-footer">
    <div class="footer-wrap">
        <span>&copy; 2026 FarNorth Rentals. All rights reserved.</span>
    </div>
</footer>
<?php endif; ?>

<script defer src="faq/widget.js"></script>
</body>
</html>
