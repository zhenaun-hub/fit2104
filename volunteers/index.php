<?php
declare(strict_types=1);

// DB + helpers
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../authentication.php';
requireAdmin();

// Start session for CSRF token (safe to call even if already started)
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['csrf_vol'])) {
    $_SESSION['csrf_vol'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf_vol'];

// PDO connection
$dbh = getPdoConnection();

// Helpers
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function qs(array $replace = [], array $remove = []): string {
    $q = $_GET;
    foreach ($remove as $key) unset($q[$key]);
    $q = array_merge($q, $replace);
    return http_build_query($q);
}

// Base paths
$BASE = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'); // /Project/volunteers
if ($BASE === '/') $BASE = '';
$ROOT = rtrim(dirname($BASE), '/\\');                   // /Project
if ($ROOT === '/') $ROOT = '';

// --- Handle actions (POST) ---------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token  = $_POST['csrf']   ?? '';
    $action = $_POST['action'] ?? '';
    $idRaw  = $_POST['id']     ?? '';

    if (!hash_equals($csrf, $token)) {
        http_response_code(400);
        exit('Invalid CSRF token');
    }
    if (!ctype_digit((string)$idRaw)) {
        http_response_code(400);
        exit('Bad id');
    }
    $id = (int)$idRaw;

    if ($action === 'toggle') {
        $stmt = $dbh->prepare('UPDATE volunteers SET status = CASE WHEN status = 1 THEN 0 ELSE 1 END WHERE volunteer_id = :id');
        $stmt->execute([':id' => $id]);
    } elseif ($action === 'delete') {
        // Fetch profile picture before deletion to delete file
        $ps = $dbh->prepare('SELECT profile_picture FROM volunteers WHERE volunteer_id = :id');
        $ps->execute([':id' => $id]);
        $pic = (string)($ps->fetchColumn() ?: '');

        $del = $dbh->prepare('DELETE FROM volunteers WHERE volunteer_id = :id');
        $del->execute([':id' => $id]);

        // Attempt to delete file
        if ($pic !== '') {
            $fsPath = dirname(__DIR__) . '/' . ltrim($pic, '/\\'); // /Project/volunteers/volunteer_profiles/...
            if (is_file($fsPath)) { @unlink($fsPath); }
        }
    }

    // Redirect back
    $qsCurrent = $_SERVER['QUERY_STRING'] ?? '';
    $back = $BASE . '/index.php' . ($qsCurrent ? '?' . $qsCurrent : '');
    header('Location: ' . $back);
    exit;
}

// --- Search + pagination -----------------------------------------------------
$q = trim($_GET['q'] ?? '');
$perPage = (int)($_GET['per_page'] ?? 10);
if ($perPage < 1)   $perPage = 10;
if ($perPage > 50)  $perPage = 50;

$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$offset = ($page - 1) * $perPage;

$where  = '';
$params = [];
if ($q !== '') {
    $where = "WHERE full_name LIKE :q1 OR email LIKE :q2 OR phone LIKE :q3";
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
    $params[':q3'] = '%' . $q . '%';
}

// Count
$countSql = "SELECT COUNT(*) AS cnt FROM volunteers $where";
$countStmt = $dbh->prepare($countSql);
foreach ($params as $k => $v) $countStmt->bindValue($k, $v);
$countStmt->execute();
$total = (int)$countStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

// Data
$listSql = "SELECT volunteer_id, full_name, email, phone, skills, profile_picture, status
            FROM volunteers
            $where
            ORDER BY volunteer_id DESC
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
    <title>Volunteers — CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
    <style>
        .avatar { width: 40px; height: 40px; object-fit: cover; }
        .actions form { display: inline-block; }
    </style>
</head>
<body>
<?php renderNavbar('volunteers'); ?>

<main class="container my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 m-0">Volunteers</h1>
        <div class="d-flex gap-2">
            <a class="btn btn-primary" href="<?= $BASE ?>/add.php">Add Volunteer</a>
            <a class="btn btn-outline-secondary" href="<?= e($ROOT) ?>/index.php">Back to Home</a>
        </div>
    </div>

    <form class="card card-body shadow-sm mb-3" method="get" action="">
        <div class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="q" class="form-label">Search (name, email, phone)</label>
                <input type="text" id="q" name="q" value="<?= e($q) ?>" class="form-control" placeholder="e.g. Alice, alice@email.com, 0412...">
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
                <a href="?<?= qs([], ['q','page','per_page']) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th style="width:70px;">ID</th>
                        <th>Volunteer</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th style="width:120px;">Status</th>
                        <th style="width:220px;">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No volunteers found.</td></tr>
                    <?php else: foreach ($rows as $r): ?>
                        <tr>
                            <td class="text-muted">#<?= (int)$r['volunteer_id'] ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if (!empty($r['profile_picture'])): ?>
                                        <img class="avatar rounded-circle border"
                                             src="<?= e($ROOT . '/' . ltrim((string)$r['profile_picture'], '/\\')) ?>"
                                             alt="Avatar of <?= e($r['full_name']) ?>">
                                    <?php else: ?>
                                        <div class="avatar rounded-circle bg-light border d-flex justify-content-center align-items-center">
                                            <span class="text-muted small">—</span>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="fw-semibold">
                                            <a href="<?= e($BASE) ?>/view.php?id=<?= (int)$r['volunteer_id'] ?>">
                                                <?= e($r['full_name']) ?>
                                            </a>
                                        </div>
                                        <?php if (!empty($r['skills'])): ?>
                                            <div class="text-muted small">
                                                <?= e(mb_strimwidth((string)$r['skills'], 0, 80, '…')) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></td>
                            <td><?= e($r['phone']) ?></td>
                            <td>
                                <?php
                                $active = (int)$r['status'] === 1;
                                $badgeClass = $active ? 'bg-success' : 'bg-secondary';
                                $label      = $active ? 'Active' : 'Inactive';
                                ?>
                                <span class="badge <?= $badgeClass ?>"><?= $label ?></span>
                            </td>
                            <td class="actions">
                                <!-- Toggle status -->
                                <form method="post" class="me-1">
                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= (int)$r['volunteer_id'] ?>">
                                    <input type="hidden" name="action" value="toggle">
                                    <button type="submit"
                                            class="btn btn-sm <?= $active ? 'btn-warning' : 'btn-success' ?>">
                                        <?= $active ? 'Set Inactive' : 'Set Active' ?>
                                    </button>
                                </form>

                                <!-- Delete -->
                                <form method="post" onsubmit="return confirm('Delete this volunteer? This cannot be undone.');">
                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= (int)$r['volunteer_id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <div class="text-muted small">
                Showing <?= $total ? ($offset+1) : 0 ?>–<?= min($offset + $perPage, $total) ?> of <?= $total ?>
            </div>
            <nav aria-label="Volunteers pagination">
                <ul class="pagination mb-0">
                    <?php
                    $prev = max(1, $page - 1);
                    $next = min($pages, $page + 1);
                    ?>
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?<?= qs(['page' => 1]) ?>">« First</a>
                    </li>
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?<?= qs(['page' => $prev]) ?>">‹ Prev</a>
                    </li>
                    <li class="page-item disabled">
                        <span class="page-link">Page <?= $page ?> / <?= $pages ?></span>
                    </li>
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
