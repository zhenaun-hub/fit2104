<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';
$dbh = getPdoConnection();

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

$errors = [];
$success = false;



// Handle form POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    if ($phone === '') {
        $phone = null; // optional field
    } else {
        $norm = normalize_au_phone($phone);
        if ($norm === null) {
            $errors[] = 'Please enter a valid Australian phone number (e.g., 0412 345 678 or +61 412 345 678).';
        } else {
            $phone = $norm; // store E.164
        }
    }
    $skills = trim($_POST['skills'] ?? '');

    // Server-side validation
    if ($full_name === '') $errors[] = 'Full name is required.';
    if ($email === '') $errors[] = 'Email is required.';

    // Handle file upload
    $profilePath = null;
    if (!empty($_FILES['profile_picture']['name'])) {
        $file = $_FILES['profile_picture'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Failed to upload profile picture.';
        } else {
            // Validate size (<= 2MB)
            if (($file['size'] ?? 0) > 2_000_000) {
                $errors[] = 'Profile picture is too large (max 2MB).';
            } else {
                // Validate MIME type
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($allowed[$mime])) {
                    $errors[] = 'Only JPG, PNG, or WEBP images are allowed.';
                } else {
                    // Move to /uploads with a unique filename
                    $ext = $allowed[$mime];
                    $relDir = 'volunteers/volunteer_profiles';                  // stored in DB
                    $uploadsDir = dirname(__DIR__) . '/volunteers/volunteer_profiles'; // filesystem path

                    if (!is_dir($uploadsDir)) {
                        mkdir($uploadsDir, 0775, true);
                    }

                    $filename = sprintf('vol_%s.%s', bin2hex(random_bytes(8)), $ext);
                    $destPath = $uploadsDir . '/' . $filename;

                    if (!is_uploaded_file($file['tmp_name'])) {
                        $errors[] = 'Upload not received correctly.';
                    } elseif (!move_uploaded_file($file['tmp_name'], $destPath)) {
                        $errors[] = 'Could not save the uploaded file.';
                    } else {
                        // ✅ Save the correct relative path for later rendering
                        $profilePath = $relDir . '/' . $filename;  // e.g. volunteers/volunteer_profiles/vol_abc.jpg
                    }
                }
            }
        }
    }

    if (!$errors) {
        // Insert, status default to 0 (inactive)
        $sql = 'INSERT INTO volunteers (full_name, email, phone, skills, profile_picture)
                VALUES (:full_name, :email, :phone, :skills, :profile_picture)';


        $stmt = $dbh->prepare($sql);
        $ok = $stmt->execute([
            ':full_name' => $full_name,
            ':email' => $email,
            ':phone' => $phone,
            ':skills' => $skills !== '' ? $skills : null,
            ':profile_picture' => $profilePath,
        ]);

        if ($ok) {
            // Redirect back to home page
            header('Location: ../index.php?added=1');
            exit;
        } else {
            $errors[] = 'Database insert failed.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <title>Register Volunteer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-LN+7fdVzj6u52u30Kp6M/trliBMCMKTyK833zpbD+pXdCLuTusPj697FH4R/5mcr"
          crossorigin="anonymous">
</head>
<body>

<?php include __DIR__ . '/../components/navbar.php'; ?>

<main class="container my-4">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h1 class="h4 mb-3">Volunteer Registration</h1>
                    <p class="text-muted mb-4">New volunteers are created as <strong>inactive</strong> (status = 0) by
                        default.</p>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $e): ?>
                                    <li><?= htmlspecialchars($e, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" enctype="multipart/form-data" novalidate>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="full_name" class="form-label">Full name</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" maxlength="200"
                                       required>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" maxlength="254"
                                       required>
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
                                <label for="profile_picture" class="form-label">Profile picture (JPG/PNG/WEBP, ≤
                                    2MB)</label>
                                <input class="form-control" type="file" id="profile_picture" name="profile_picture"
                                       accept=".jpg,.jpeg,.png,.webp">
                            </div>
                            <div class="col-12">
                                <label for="skills" class="form-label">Skills</label>
                                <textarea class="form-control" id="skills" name="skills" rows="3"
                                          placeholder="e.g. First aid, event setup, customer service"></textarea>
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-primary">Register volunteer</button>
                            <a class="btn btn-outline-secondary" href="../index.php">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../components/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-z7z7ZbWmvq5j1t4gQIa7mR5bZLBBmX0eMBvj9JtTnXn4Z9u7eD7f7yqV12K9WgkA"
        crossorigin="anonymous"></script>
</body>
</html>
