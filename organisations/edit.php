<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../authentication.php';
requireAdmin();

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['csrf_org'])) $_SESSION['csrf_org'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf_org'];

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// this just formats phone numbers
function normalize_au_phone(string $raw): ?string
{
    $s = preg_replace('/\s+|[-().]/', '', $raw);
    if (preg_match('/^(?:\+?61|0)([2-478]\d{8})$/', $s, $m)) return '+61' . $m[1];
    return null;
}

$BASE = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
if ($BASE === '/') $BASE = '';
$ROOT = rtrim(dirname($BASE), '/\\');
if ($ROOT === '/') $ROOT = '';

$idRaw = $_GET['id'] ?? ($_POST['id'] ?? '');
if (!ctype_digit((string)$idRaw)) {
    http_response_code(400);
    echo 'Bad request: missing or invalid id.';
    exit;
}
$orgId = (int)$idRaw;

$dbh = getPdoConnection();

$orgStmt = $dbh->prepare(
    'SELECT organisation_id, org_name, contact_person_full_name, email, phone
     FROM organisations
     WHERE organisation_id = :id
     LIMIT 1'
);
$orgStmt->execute([':id' => $orgId]);
$org = $orgStmt->fetch();
if (!$org) {
    http_response_code(404);
    echo 'Organisation not found.';
    exit;
}

$errors = [];
$org_name = isset($_POST['org_name']) ? trim((string)$_POST['org_name']) : (string)$org['org_name'];
$contact = isset($_POST['contact_person_full_name']) ? trim((string)$_POST['contact_person_full_name']) : (string)$org['contact_person_full_name'];
$email = isset($_POST['email']) ? trim((string)$_POST['email']) : (string)$org['email'];
$phone = isset($_POST['phone']) ? trim((string)$_POST['phone']) : (string)$org['phone'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Invalid CSRF token');
    }

    // Validate
    if ($org_name === '') $errors[] = 'Organisation name is required.';
    if ($contact === '') $errors[] = 'Contact person is required.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($phone !== '') {
        $norm = normalize_au_phone($phone);
        if ($norm === null) {
            $errors[] = 'Please enter a valid Australian phone number (e.g., 03 9123 4567 or 0412 345 678).';
        } else {
            $phone = $norm; // store E.164
        }
    } else {
        $phone = null;
    }

    if (!$errors) {
        try {
            $stmt = $dbh->prepare(
                'UPDATE organisations
                 SET org_name = :org_name,
                     contact_person_full_name = :contact,
                     email = :email,
                     phone = :phone
                 WHERE organisation_id = :id'
            );
            $ok = $stmt->execute([
                ':org_name' => $org_name,
                ':contact' => $contact,
                ':email' => $email !== '' ? $email : null,
                ':phone' => $phone,
                ':id' => $orgId,
            ]);

            if ($ok) {
                header('Location: ' . $BASE . '/view.php?id=' . $orgId . '&updated=1');
                exit;
            }
            $errors[] = 'Update failed.';
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage(); // log in real apps
        }
    }
}

require_once __DIR__ . '/../components/navbar.php';
require_once __DIR__ . '/../components/footer.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit <?= e($org['org_name']) ?> — CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
</head>
<body>
<?php renderNavbar('organisation'); ?>

<main class="container my-4">
    <div class="card shadow-sm">
        <div class="card-body">
            <h1 class="h4 mb-3">Edit organisation</h1>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $e): ?>
                            <li><?= e($e) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" novalidate>
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$org['organisation_id'] ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="org_name" class="form-label">Organisation name</label>
                        <input type="text" class="form-control" id="org_name" name="org_name" maxlength="200"
                               value="<?= e($org_name) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="contact_person_full_name" class="form-label">Contact person</label>
                        <input type="text" class="form-control" id="contact_person_full_name"
                               name="contact_person_full_name" maxlength="200"
                               value="<?= e($contact) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label">Email (optional)</label>
                        <input type="email" class="form-control" id="email" name="email" maxlength="254"
                               value="<?= e($email) ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone (optional)</label>
                        <input type="tel" class="form-control" id="phone" name="phone" maxlength="30"
                               value="<?= e($phone) ?>"
                               placeholder="+61 3 9123 4567 or 0412 345 678"
                               inputmode="tel"
                               pattern="^(\+?61|0)\s?[2-478]\s?\d{2}\s?\d{3}\s?\d{3}$">
                        <div class="form-text">AU numbers only (mobile/landline). Stored as +61…</div>
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">Save changes</button>
                    <a class="btn btn-outline-secondary"
                       href="<?= e($BASE) ?>/view.php?id=<?= (int)$org['organisation_id'] ?>">Cancel</a>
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
