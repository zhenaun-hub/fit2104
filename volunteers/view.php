<?php
declare(strict_types=1);

// --- Bootstrapping / helpers -------------------------------------------------
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../authentication.php';
// Allow admin or the hired volunteer themselves to view
if (isset($_GET['id']) && ctype_digit((string)$_GET['id'])) {
    requireAdminOrSelfVolunteer((int)$_GET['id']);
} else {
    requireAdmin();
}

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['csrf_vol'])) $_SESSION['csrf_vol'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf_vol'];
$isAdmin = !empty($_SESSION['is_admin']);

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

// Base paths that work in a subfolder (e.g., /Lab02_Group11)
$BASE = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'); // /Lab02_Group11/volunteers
if ($BASE === '/') $BASE = '';
$ROOT = rtrim(dirname($BASE), '/\\');                   // /Lab02_Group11
if ($ROOT === '/') $ROOT = '';

// --- Validate id -------------------------------------------------------------
$idRaw = $_GET['id'] ?? '';
if (!ctype_digit((string)$idRaw)) {
    http_response_code(400);
    echo 'Bad request: missing or invalid id.';
    exit;
}
$volId = (int)$idRaw;

// --- DB ----------------------------------------------------------------------
$dbh = getPdoConnection();

// --- Handle POST actions (toggle/delete) -------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token  = $_POST['csrf']   ?? '';
    $action = $_POST['action'] ?? '';
    if (!hash_equals($csrf, $token)) {
        http_response_code(400);
        exit('Invalid CSRF token');
    }

    if ($action === 'toggle') {
        if (!$isAdmin) { http_response_code(403); exit('Admins only.'); }
        $stmt = $dbh->prepare('UPDATE volunteers SET status = CASE WHEN status = 1 THEN 0 ELSE 1 END WHERE volunteer_id = :id');
        $stmt->execute([':id' => $volId]);
        header('Location: ' . $BASE . '/view.php?id=' . $volId);
        exit;
    }

    if ($action === 'delete') {
        if (!$isAdmin) { http_response_code(403); exit('Admins only.'); }
        // get picture path before deletion
        $ps = $dbh->prepare('SELECT profile_picture FROM volunteers WHERE volunteer_id = :id');
        $ps->execute([':id' => $volId]);
        $pic = (string)($ps->fetchColumn() ?: '');

        $del = $dbh->prepare('DELETE FROM volunteers WHERE volunteer_id = :id');
        $del->execute([':id' => $volId]);

        if ($pic !== '') {
            $fsPath = dirname(__DIR__) . '/' . ltrim($pic, '/\\'); // e.g., /.../volunteers/volunteer_profiles/...
            if (is_file($fsPath)) { @unlink($fsPath); }
        }
        header('Location: ' . $BASE . '/index.php?deleted=1');
        exit;
    }

    http_response_code(400);
    exit('Unknown action');
}

// --- Load volunteer ----------------------------------------------------------
$stmt = $dbh->prepare(
    'SELECT volunteer_id, full_name, email, phone, skills, profile_picture, status
     FROM volunteers
     WHERE volunteer_id = :id
     LIMIT 1'
);
$stmt->execute([':id' => $volId]);
$vol = $stmt->fetch();

if (!$vol) {
    http_response_code(404);
    echo 'Volunteer not found.';
    exit;
}

// Only include components after headers are safe (no redirects just happened)
require_once __DIR__ . '/../components/navbar.php';
require_once __DIR__ . '/../components/footer.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($vol['full_name']) ?> — CommunityLink</title>    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
    <style>
        .avatar-lg { width: 96px; height: 96px; object-fit: cover; }
        .kv { min-width: 140px; color:#6c757d; }
    </style>
</head>
<body>
<?php renderNavbar('volunteers'); ?>

<main class="container my-4">

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="d-flex align-items-start gap-3">
                <div>
                    <?php if (!empty($vol['profile_picture'])): ?>
                        <img class="avatar-lg rounded-circle border"
                             src="<?= e($ROOT . '/' . ltrim((string)$vol['profile_picture'], '/\\')) ?>"
                             alt="Avatar of <?= e($vol['full_name']) ?>">
                    <?php else: ?>
                        <div class="avatar-lg rounded-circle bg-light border d-flex align-items-center justify-content-center">
                            <span class="text-muted fs-4">—</span>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="flex-grow-1">
                    <div class="d-flex flex-wrap justify-content-between">
                        <div>
                            <h1 class="h4 mb-1"><?= e($vol['full_name']) ?></h1>
                            <?php
                            $active = (int)$vol['status'] === 1;
                            $badgeClass = $active ? 'bg-success' : 'bg-secondary';
                            $label      = $active ? 'Active' : 'Inactive';
                            ?>
                            <span class="badge <?= $badgeClass ?>"><?= $label ?></span>
                        </div>
                        <div class="d-flex gap-2">
                            <?php if ($isAdmin): ?>
                                <form method="post">
                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="action" value="toggle">
                                    <button class="btn <?= $active ? 'btn-warning' : 'btn-success' ?>" type="submit">
                                        <?= $active ? 'Set Inactive' : 'Set Active' ?>
                                    </button>
                                </form>
                                <form method="post" onsubmit="return confirm('Delete this volunteer? This cannot be undone.');">
                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-outline-danger" type="submit">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <hr class="my-3">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="d-flex"><div class="kv me-3">Email</div>
                                <div><a href="mailto:<?= e($vol['email']) ?>"><?= e($vol['email']) ?></a></div>
                            </div>
                            <div class="d-flex"><div class="kv me-3">Phone</div>
                                <div><?php if ($vol['phone']): ?><a href="tel:<?= e($vol['phone']) ?>"><?= e($vol['phone']) ?></a><?php else: ?><span class="text-muted">—</span><?php endif; ?></div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="d-flex"><div class="kv me-3">Skills</div>
                                <div><?= $vol['skills'] ? nl2br(e($vol['skills'])) : '<span class="text-muted">—</span>' ?></div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        </div>
        <div class="card-footer d-flex justify-content-between">
            <?php if ($isAdmin): ?>
                <a class="btn btn-outline-secondary" href="<?= e($BASE) ?>/index.php">Back to list</a>
            <?php else: ?>
                <span></span>
            <?php endif; ?>
            <a class="btn btn-outline-primary" href="<?= e($BASE) ?>/edit.php?id=<?= (int)$vol['volunteer_id'] ?>">Edit</a>
        </div>
    </div>
</main>

<?php renderFooter(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
</body>
</html>
