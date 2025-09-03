<?php
declare(strict_types=1);

// ---- Bootstrapping ----------------------------------------------------------
require_once __DIR__ . '/../db.php';

// Accepts formats like "0412 345 678", "+61 412 345 678", "03 9123 4567" etc.
// Returns "+61XXXXXXXXX" on success, or null on invalid.
function normalize_au_phone(string $raw): ?string {
    $s = preg_replace('/\s+|[-().]/', '', $raw); // remove spaces, dashes, parentheses, dots
    // Match: 0X######## or +61X######## where X in 2,3,4,7,8; exactly 9 more digits
    if (preg_match('/^(?:\+?61|0)([2-478]\d{8})$/', $s, $m)) {
        return '+61' . $m[1];
    }
    return null;
}

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['csrf_vol'])) $_SESSION['csrf_vol'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf_vol'];

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

$BASE = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'); // /Lab02_Group11/volunteers
if ($BASE === '/') $BASE = '';
$ROOT = rtrim(dirname($BASE), '/\\');                   // /Lab02_Group11
if ($ROOT === '/') $ROOT = '';

$idRaw = $_GET['id'] ?? ($_POST['id'] ?? '');
if (!ctype_digit((string)$idRaw)) {
    http_response_code(400);
    echo 'Bad request: missing or invalid id.';
    exit;
}
$volId = (int)$idRaw;

$dbh = getPdoConnection();

// Load existing volunteer
$volStmt = $dbh->prepare('SELECT volunteer_id, full_name, email, phone, skills, profile_picture, status FROM volunteers WHERE volunteer_id = :id LIMIT 1');
$volStmt->execute([':id' => $volId]);
$vol = $volStmt->fetch();

if (!$vol) {
    http_response_code(404);
    echo 'Volunteer not found.';
    exit;
}

// defaults
$errors = [];

$full_name = $_POST['full_name'] ?? (string)$vol['full_name'];
$email     = $_POST['email']     ?? (string)$vol['email'];
$phone     = $_POST['phone']     ?? (string)$vol['phone'];
$skills    = $_POST['skills']    ?? (string)$vol['skills'];
$status    = isset($_POST['status']) ? 1 : (int)$vol['status'];
$remove_photo = isset($_POST['remove_photo']);

// ---- Handle POST (update) ---------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Invalid CSRF token');
    }

    // Validation
    $full_name = trim($full_name);
    $email     = trim($email);
    $phone = trim($phone);
    if ($phone === '') {
        $phone = null;
    } else {
        $norm = normalize_au_phone($phone);
        if ($norm === null) {
            $errors[] = 'Please enter a valid Australian phone number (e.g., 0412 345 678 or +61 412 345 678).';
        } else {
            $phone = $norm;
        }
    }
    $skills    = trim($skills);
    $status    = $status ? 1 : 0;

    if ($full_name === '') $errors[] = 'Full name is required.';
    if ($email === '') {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Handle profile picture: keep current by default
    $newProfilePath = $vol['profile_picture'] ? (string)$vol['profile_picture'] : null;

    // If remove requested, delete file + set null
    if ($remove_photo && $newProfilePath) {
        $fsPath = dirname(__DIR__) . '/' . ltrim($newProfilePath, '/\\');
        if (is_file($fsPath)) { @unlink($fsPath); }
        $newProfilePath = null;
    }

    // If a new file is provided, validate and replace
    if (!empty($_FILES['profile_picture']['name'])) {
        $file = $_FILES['profile_picture'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Failed to upload profile picture.';
        } else {
            // Validate size (<= 2MB)
            if (($file['size'] ?? 0) > 2_000_000) {
                $errors[] = 'Profile picture is too large (max 2MB).';
            } else {
                // Validate MIME
                $finfo   = new finfo(FILEINFO_MIME_TYPE);
                $mime    = $finfo->file($file['tmp_name']);
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($allowed[$mime])) {
                    $errors[] = 'Only JPG, PNG, or WEBP images are allowed.';
                } else {
                    // Ensure dir exists: /volunteers/volunteer_profiles
                    $relDir     = 'volunteers/volunteer_profiles';
                    $uploadsDir = dirname(__DIR__) . '/volunteers/volunteer_profiles';
                    if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0775, true);

                    // Generate unique filename
                    $ext      = $allowed[$mime];
                    $filename = sprintf('vol_%s.%s', bin2hex(random_bytes(8)), $ext);
                    $destPath = $uploadsDir . '/' . $filename;

                    if (!is_uploaded_file($file['tmp_name'])) {
                        $errors[] = 'Upload not received correctly.';
                    } elseif (!move_uploaded_file($file['tmp_name'], $destPath)) {
                        $errors[] = 'Could not save the uploaded file.';
                    } else {
                        // Delete the old file if there was one (and we aren’t already removing)
                        if (!$remove_photo && $newProfilePath) {
                            $oldPath = dirname(__DIR__) . '/' . ltrim($newProfilePath, '/\\');
                            if (is_file($oldPath)) { @unlink($oldPath); }
                        }
                        // Save the new relative path
                        $newProfilePath = $relDir . '/' . $filename; // e.g., volunteers/volunteer_profiles/xxx.jpg
                    }
                }
            }
        }
    }

    // If valid, update DB
    if (!$errors) {
        try {
            $stmt = $dbh->prepare(
                'UPDATE volunteers
                 SET full_name = :full_name,
                     email = :email,
                     phone = :phone,
                     skills = :skills,
                     status = :status,
                     profile_picture = :profile_picture
                 WHERE volunteer_id = :id'
            );
            $ok = $stmt->execute([
                ':full_name'       => $full_name,
                ':email'           => $email,
                ':phone'           => $phone !== '' ? $phone : null,
                ':skills'          => $skills !== '' ? $skills : null,
                ':status'          => $status,
                ':profile_picture' => $newProfilePath,
                ':id'              => $volId,
            ]);

            if ($ok) {
                header('Location: ' . $BASE . '/view.php?id=' . $volId . '&updated=1');
                exit;
            }
            $errors[] = 'Update failed.';
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage(); // or log instead
        }
    }
}

// Include components only after we’re done handling redirects
require_once __DIR__ . '/../components/navbar.php';
require_once __DIR__ . '/../components/footer.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit <?= e($vol['full_name']) ?> — CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
    <style>
        .avatar-lg { width: 96px; height: 96px; object-fit: cover; }
    </style>
</head>
<body>
<?php renderNavbar('volunteers'); ?>

<main class="container my-4">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= e($ROOT) ?>/index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= e($BASE) ?>/index.php">Volunteers</a></li>
            <li class="breadcrumb-item"><a href="<?= e($BASE) ?>/view.php?id=<?= (int)$vol['volunteer_id'] ?>"><?= e($vol['full_name']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">Edit</li>
        </ol>
    </nav>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="d-flex align-items-start gap-3 mb-3">
                <?php if (!empty($vol['profile_picture'])): ?>
                    <img class="avatar-lg rounded-circle border"
                         src="<?= e($ROOT . '/' . ltrim((string)$vol['profile_picture'], '/\\')) ?>"
                         alt="Avatar of <?= e($vol['full_name']) ?>">
                <?php else: ?>
                    <div class="avatar-lg rounded-circle bg-light border d-flex align-items-center justify-content-center">
                        <span class="text-muted fs-4">—</span>
                    </div>
                <?php endif; ?>
                <div>
                    <h1 class="h4 mb-1">Edit <?= e($vol['full_name']) ?></h1>
                    <div class="text-muted">ID #<?= (int)$vol['volunteer_id'] ?></div>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $e): ?>
                            <li><?= e($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$vol['volunteer_id'] ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="full_name" class="form-label">Full name</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" maxlength="200"
                               value="<?= e($full_name) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" maxlength="254"
                               value="<?= e($email) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone</label>
                        <input
                            type="tel"
                            class="form-control"
                            id="phone"
                            name="phone"
                            maxlength="30"
                            placeholder="+61 412 345 678"
                            inputmode="tel"
                            pattern="^(\+?61|0)\s?[2-478]\s?\d{2}\s?\d{3}\s?\d{3}$"
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="status" class="form-label d-block">Status</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="status" name="status" value="1" <?= $status ? 'checked' : '' ?>>
                            <label class="form-check-label" for="status"><?= $status ? 'Active' : 'Inactive' ?></label>
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="skills" class="form-label">Skills</label>
                        <textarea class="form-control" id="skills" name="skills" rows="3"
                                  placeholder="e.g. First aid, event setup, customer service"><?= e($skills) ?></textarea>
                    </div>

                    <div class="col-md-6">
                        <label for="profile_picture" class="form-label">Replace profile picture (JPG/PNG/WEBP, ≤ 2MB)</label>
                        <input class="form-control" type="file" id="profile_picture" name="profile_picture"
                               accept=".jpg,.jpeg,.png,.webp">
                        <div class="form-text">Leave blank to keep current photo.</div>
                    </div>

                    <?php if (!empty($vol['profile_picture'])): ?>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="remove_photo" name="remove_photo" value="1">
                                <label class="form-check-label" for="remove_photo">Remove current photo</label>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">Save changes</button>
                    <a class="btn btn-outline-secondary" href="<?= e($BASE) ?>/view.php?id=<?= (int)$vol['volunteer_id'] ?>">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</main>

<?php renderFooter(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
</body>
</html>
