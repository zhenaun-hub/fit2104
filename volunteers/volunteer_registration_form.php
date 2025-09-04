<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['csrf_vol_pub'])) $_SESSION['csrf_vol_pub'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf_vol_pub'];

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

// AU phone normaliser: returns "+61XXXXXXXXX" or null
function normalize_au_phone(string $raw): ?string {
    $s = preg_replace('/\s+|[-().]/', '', $raw);
    if (preg_match('/^(?:\+?61|0)([2-478]\d{8})$/', $s, $m)) return '+61' . $m[1];
    return null;
}

$BASE = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
if ($BASE === '/') $BASE = '';
$ROOT = rtrim(dirname($BASE), '/\\');
if ($ROOT === '/') $ROOT = '';

$dbh = getPdoConnection();

$errors = [];
$full_name = trim($_POST['full_name'] ?? '');
$email     = trim($_POST['email'] ?? '');
$phone     = trim($_POST['phone'] ?? '');
$skills    = trim($_POST['skills'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400); exit('Invalid CSRF token');
    }

    // Validation
    if ($full_name === '') $errors[] = 'Full name is required.';
    if ($email === '') {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($phone !== '') {
        $norm = normalize_au_phone($phone);
        if ($norm === null) {
            $errors[] = 'Please enter a valid Australian phone number (e.g., 0412 345 678 or +61 412 345 678).';
        } else {
            $phone = $norm; // store E.164
        }
    } else {
        $phone = null;
    }

    // Optional profile picture (I'll store this in the filesystem with reference in the DB)
    $profilePath = null;
    if (!empty($_FILES['profile_picture']['name'])) {
        $file = $_FILES['profile_picture'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Failed to upload profile picture.';
        } else {
            if (($file['size'] ?? 0) > 2_000_000) {
                $errors[] = 'Profile picture is too large (max 2MB).';
            } else {
                $finfo   = new finfo(FILEINFO_MIME_TYPE);
                $mime    = $finfo->file($file['tmp_name']);
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($allowed[$mime])) {
                    $errors[] = 'Only JPG, PNG, or WEBP images are allowed.';
                } else {
                    $ext       = $allowed[$mime];
                    $relDir    = 'volunteers/volunteer_profiles';                     // stored in DB
                    $uploadsDir= dirname(__DIR__) . '/volunteers/volunteer_profiles'; // filesystem
                    if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0775, true);

                    $filename  = sprintf('vol_%s.%s', bin2hex(random_bytes(8)), $ext);
                    $destPath  = $uploadsDir . '/' . $filename;

                    if (!is_uploaded_file($file['tmp_name'])) {
                        $errors[] = 'Upload not received correctly.';
                    } elseif (!move_uploaded_file($file['tmp_name'], $destPath)) {
                        $errors[] = 'Could not save the uploaded file.';
                    } else {
                        $profilePath = $relDir . '/' . $filename;
                    }
                }
            }
        }
    }

    // Insert (status defaults to 0 = inactive, since the volunteer is not active until they are approved by an admin anyways)
    if (!$errors) {
        try {
            $stmt = $dbh->prepare(
                'INSERT INTO volunteers (full_name, email, phone, skills, profile_picture)
                 VALUES (:full_name, :email, :phone, :skills, :profile_picture)'
            );
            $ok = $stmt->execute([
                ':full_name'       => $full_name,
                ':email'           => $email,
                ':phone'           => $phone,
                ':skills'          => $skills !== '' ? $skills : null,
                ':profile_picture' => $profilePath,
            ]);
            if ($ok) {
                //go to thank-you page
                header('Location: ' . $BASE . '/thanks.php');
                exit;
            }
            $errors[] = 'Insert failed.';
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../components/navbar.php';
require_once __DIR__ . '/../components/footer.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <title>Volunteer registration — CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
</head>
<body>

<?php renderNavbar('volunteers'); ?>

<main class="container my-4">


    <div class="card shadow-sm">
        <div class="card-body">
            <h1 class="h4 mb-3">Volunteer registration</h1>
            <p class="text-muted">Please fill out the form below to register as a volunteer. You will receive an email with your login details once your registration is approved.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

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
                        <input type="tel" class="form-control" id="phone" name="phone" maxlength="30"
                               value="<?= e($phone) ?>"
                               placeholder="+61 412 345 678"
                               inputmode="tel"
                               pattern="^(\+?61|0)\s?[2-478]\s?\d{2}\s?\d{3}\s?\d{3}$">
                        <div class="form-text">AU numbers only (mobile/landline). Stored as +61…</div>
                    </div>
                    <div class="col-md-6">
                        <label for="profile_picture" class="form-label">Profile picture</label>
                        <input class="form-control" type="file" id="profile_picture" name="profile_picture"
                               accept=".jpg,.jpeg,.png,.webp">
                    </div>
                    <div class="col-12">
                        <label for="skills" class="form-label">Skills</label>
                        <textarea class="form-control" id="skills" name="skills" rows="3"
                                  placeholder="e.g. First aid, event setup, customer service"><?= e($skills) ?></textarea>
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">Submit registration</button>
                    <!--redirect to home instead of volunteer list-->
                    <a class="btn btn-outline-secondary" href="<?= e($ROOT) ?>/index.php">Cancel</a>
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
