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

$BASE = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'); // /Project/organisations
if ($BASE === '/') $BASE = '';
$ROOT = rtrim(dirname($BASE), '/\\');                   // /Project
if ($ROOT === '/') $ROOT = '';

// Validate id
$idRaw = $_GET['id'] ?? ($_POST['id'] ?? '');
if (!ctype_digit((string)$idRaw)) {
    http_response_code(400);
    echo 'Bad request: missing or invalid id.';
    exit;
}
$orgId = (int)$idRaw;

$dbh = getPdoConnection();

//delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    $action = $_POST['action'] ?? '';
    if (!hash_equals($csrf, $token)) {
        http_response_code(400);
        exit('Invalid CSRF token');
    }

    if ($action === 'delete') {
        try {
            $stmt = $dbh->prepare('DELETE FROM organisations WHERE organisation_id = :id');
            $stmt->execute([':id' => $orgId]);
            header('Location: ' . $BASE . '/index.php?deleted=1');
            exit;
        } catch (PDOException $e) {
            //don't allow delete if organisation is attached to event
            $dest = $BASE . '/view.php?id=' . $orgId . '&fk=1';
            header('Location: ' . $dest);
            exit;
        }
    }
    http_response_code(400);
    exit('Unknown action');
}

// Load organisation
$orgStmt = $dbh->prepare(
    'SELECT organisation_id, org_name, contact_person_full_name, email, phone
   FROM organisations
   WHERE organisation_id = :id LIMIT 1'
);
$orgStmt->execute([':id' => $orgId]);
$org = $orgStmt->fetch();
if (!$org) {
    http_response_code(404);
    echo 'Organisation not found.';
    exit;
}

//count of linked events
$cntStmt = $dbh->prepare('SELECT COUNT(*) FROM events WHERE organisation_id = :id');
$cntStmt->execute([':id' => $orgId]);
$eventCount = (int)$cntStmt->fetchColumn();

require_once __DIR__ . '/../components/navbar.php';
require_once __DIR__ . '/../components/footer.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($org['org_name']) ?> — CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>.kv {
            min-width: 180px;
            color: #6c757d;
        }</style>
</head>
<body>
<?php renderNavbar('organisation'); ?>

<main class="container my-4">
    <?php if (isset($_GET['fk'])): ?>
        <div class="alert alert-warning">
            Cannot delete this organisation because there are event(s) linked to it. Delete or reassign those events
            first.
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start">
                <div>
                    <h1 class="h4 mb-2"><?= e($org['org_name']) ?></h1>
                    <div class="text-muted">ID #<?= (int)$org['organisation_id'] ?></div>
                </div>
                <div class="d-flex gap-2">
                    <a class="btn btn-outline-secondary" href="<?= e($BASE) ?>/index.php">Back to list</a>
                    <a class="btn btn-primary" href="<?= e($BASE) ?>/edit.php?id=<?= (int)$org['organisation_id'] ?>">Edit</a>
                    <form method="post"
                          onsubmit="return confirm('Delete this organisation? If it has events, deletion will be blocked.');">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="delete">
                        <button class="btn btn-outline-danger" type="submit">Delete</button>
                    </form>
                </div>
            </div>

            <hr class="my-3">

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="d-flex">
                        <div class="kv me-3">Contact person</div>
                        <div><?= e($org['contact_person_full_name']) ?></div>
                    </div>
                    <div class="d-flex">
                        <div class="kv me-3">Email</div>
                        <div>
                            <?php if (!empty($org['email'])): ?>
                                <a href="mailto:<?= e($org['email']) ?>"><?= e($org['email']) ?></a>
                            <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                        </div>
                    </div>
                    <div class="d-flex">
                        <div class="kv me-3">Phone</div>
                        <div>
                            <?php if (!empty($org['phone'])): ?>
                                <?php $tel = preg_replace('/[^\d+]/', '', (string)$org['phone']); ?>
                                <a href="tel:<?= e($tel) ?>"><?= e($org['phone']) ?></a>
                            <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex">
                        <div class="kv me-3">Linked events</div>
                        <div><?= $eventCount ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php renderFooter(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
</body>
</html>
