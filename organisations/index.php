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

function qs(array $replace = [], array $remove = []): string
{
    $q = $_GET;
    foreach ($remove as $key) unset($q[$key]);
    $q = array_merge($q, $replace);
    return http_build_query($q);
}

$BASE = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
if ($BASE === '/') $BASE = '';
$ROOT = rtrim(dirname($BASE), '/\\');
if ($ROOT === '/') $ROOT = '';

$dbh = getPdoConnection();

// delete post
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    $action = $_POST['action'] ?? '';
    $idRaw = $_POST['id'] ?? '';

    if (!hash_equals($csrf, $token)) {
        http_response_code(400);
        exit('Invalid CSRF token');
    }
    if (!ctype_digit((string)$idRaw)) {
        http_response_code(400);
        exit('Bad id');
    }
    $id = (int)$idRaw;

    if ($action === 'delete') {
        try {
            $stmt = $dbh->prepare('DELETE FROM organisations WHERE organisation_id = :id');
            $stmt->execute([':id' => $id]);
            header('Location: ' . $BASE . '/index.php?deleted=1');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                header('Location: ' . $BASE . '/index.php?fk=1');
                exit;
            }
            header('Location: ' . $BASE . '/index.php?err=1');
            exit;
        }
    }

    http_response_code(400);
    exit('Unknown action');
}

$q = trim($_GET['q'] ?? '');
$perPage = (int)($_GET['per_page'] ?? 10);
if ($perPage < 1) $perPage = 10;
if ($perPage > 50) $perPage = 50;

$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$offset = ($page - 1) * $perPage;

$where = '';
$params = [];

if ($q !== '') {
    $where = "WHERE org_name LIKE :q1
              OR contact_person_full_name LIKE :q2
              OR email LIKE :q3
              OR phone LIKE :q4";
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}

// Count
$countSql = "SELECT COUNT(*) FROM organisations $where";
$countStmt = $dbh->prepare($countSql);
foreach ($params as $k => $v) $countStmt->bindValue($k, $v);
$countStmt->execute();
$total = (int)$countStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

// Data
$listSql = "SELECT organisation_id, org_name, contact_person_full_name, email, phone
            FROM organisations
            $where
            ORDER BY organisation_id DESC
            LIMIT :limit OFFSET :offset";
$listStmt = $dbh->prepare($listSql);
foreach ($params as $k => $v) $listStmt->bindValue($k, $v);
$listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$rows = $listStmt->fetchAll();

require_once __DIR__ . '/../components/navbar.php';
require_once __DIR__ . '/../components/footer.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Organisations — CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
</head>
<body>
<?php renderNavbar('organisation'); ?>

<main class="container my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 m-0">Organisations</h1>
        <div class="d-flex gap-2">
            <a class="btn btn-primary" href="<?= e($BASE) ?>/add.php">Add organisation</a>
            <a class="btn btn-outline-secondary" href="<?= e($ROOT) ?>/index.php">Back to Home</a>
        </div>
    </div>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">Organisation deleted.</div>
    <?php endif; ?>
    <?php if (isset($_GET['fk'])): ?>
        <div class="alert alert-warning">
            Cannot delete this organisation because there are event(s) linked to it.
            Delete or reassign those events first.
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['err'])): ?>
        <div class="alert alert-danger">An error occurred while deleting the organisation.</div>
    <?php endif; ?>

    <form class="card card-body shadow-sm mb-3" method="get" action="">
        <div class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="q" class="form-label">Search (org name, contact person, email, phone)</label>
                <input type="text" id="q" name="q" value="<?= e($q) ?>" class="form-control"
                       placeholder="e.g. Monash, Alex Lee, info@org.com, 03 9xxx xxxx">
            </div>
            <div class="col-md-2">
                <label for="per_page" class="form-label">Per page</label>
                <select id="per_page" name="per_page" class="form-select">
                    <?php foreach ([10, 20, 30, 50] as $opt): ?>
                        <option value="<?= $opt ?>" <?= $perPage === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Apply</button>
                <a href="?<?= qs([], ['q', 'page', 'per_page']) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th style="width:80px;">ID</th>
                        <th>Organisation</th>
                        <th>Contact person</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th style="width:140px;">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!$rows): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No organisations found.</td>
                        </tr>
                    <?php else: foreach ($rows as $r): ?>
                        <tr>
                            <td class="text-muted">#<?= (int)$r['organisation_id'] ?></td>
                            <td class="fw-semibold">
                                <a href="<?= e($BASE) ?>/view.php?id=<?= (int)$r['organisation_id'] ?>">
                                    <?= e($r['org_name']) ?>
                                </a>
                            </td>
                            <td><?= e($r['contact_person_full_name']) ?></td>
                            <td>
                                <?php if (!empty($r['email'])): ?>
                                    <a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($r['phone'])): ?>
                                    <?php $tel = preg_replace('/[^\d+]/', '', (string)$r['phone']); ?>
                                    <a href="tel:<?= e($tel) ?>"><?= e($r['phone']) ?></a>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="post" class="d-inline"
                                      onsubmit="return confirm('Delete this organisation? If it has events, deletion will be blocked.');">
                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= (int)$r['organisation_id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>

                                <a class="btn btn-sm btn-primary"
                                   href="<?= e($BASE) ?>/edit.php?id=<?= (int)$r['organisation_id'] ?>">Edit</a>

                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <div class="text-muted small">
                Showing <?= $total ? ($offset + 1) : 0 ?>–<?= min($offset + $perPage, $total) ?> of <?= $total ?>
            </div>
            <nav aria-label="Organisations pagination">
                <ul class="pagination mb-0">
                    <?php $prev = max(1, $page - 1);
                    $next = min($pages, $page + 1); ?>
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?<?= qs(['page' => 1]) ?>">« First</a>
                    </li>
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?<?= qs(['page' => $prev]) ?>">‹ Prev</a>
                    </li>
                    <li class="page-item disabled"><span class="page-link">Page <?= $page ?> / <?= $pages ?></span></li>
                    <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
                        <a class="page-link" href="?<?= qs(['page' => $next]) ?>">Next ›</a>
                    </li>
                    <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
                        <a class="page-link" href="?<?= qs(['page' => $pages]) ?>">Last »</a>
                    </li>
                </ul>
            </nav>
        </div>
    </div>
</main>

<?php renderFooter(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
</body>
</html>
