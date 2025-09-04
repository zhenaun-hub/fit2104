<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../authentication.php';
requireAdmin();

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['csrf_evt'])) $_SESSION['csrf_evt'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf_evt'];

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
            $stmt = $dbh->prepare('DELETE FROM events WHERE event_id = :id');
            $stmt->execute([':id' => $id]);
            header('Location: ' . $BASE . '/index.php?deleted=1');
            exit;
        } catch (PDOException $e) {
            header('Location: ' . $BASE . '/index.php?err=1');
            exit;
        }
    }

    http_response_code(400);
    exit('Unknown action');
}

$q = trim($_GET['q'] ?? '');
$when = $_GET['when'] ?? 'upcoming';
if (!in_array($when, ['upcoming', 'all', 'past'], true)) $when = 'upcoming';

$perPage = (int)($_GET['per_page'] ?? 10);
if ($perPage < 1) $perPage = 10;
if ($perPage > 50) $perPage = 50;

$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];

if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(e.title LIKE :q1 OR e.location LIKE :q2 OR e.description LIKE :q3 OR o.org_name LIKE :q4)';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}

// Time filter
if ($when === 'upcoming') {
    $where[] = 'e.date >= NOW()';
} elseif ($when === 'past') {
    $where[] = 'e.date < NOW()';
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

// sort by upcoming then most recent
$orderSql = 'ORDER BY e.date ' . ($when === 'upcoming' ? 'ASC' : 'DESC');

// Count
$countSql = "SELECT COUNT(*) 
             FROM events e
             LEFT JOIN organisations o ON o.organisation_id = e.organisation_id
             $whereSql";
$countStmt = $dbh->prepare($countSql);
foreach ($params as $k => $v) $countStmt->bindValue($k, $v);
$countStmt->execute();
$total = (int)$countStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

// Data
$listSql = "SELECT
                e.event_id, e.title, e.location, e.date, e.organisation_id,
                o.org_name,
                (SELECT COUNT(*) FROM volunteer_event ve WHERE ve.event_id = e.event_id) AS volunteer_count
            FROM events e
            LEFT JOIN organisations o ON o.organisation_id = e.organisation_id
            $whereSql
            $orderSql
            LIMIT :limit OFFSET :offset";
$listStmt = $dbh->prepare($listSql);
foreach ($params as $k => $v) $listStmt->bindValue($k, $v);
$listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$rows = $listStmt->fetchAll();

require_once __DIR__ . '/../components/navbar.php';
require_once __DIR__ . '/../components/footer.php';

// Tiny date formatter
function fmt_dt(?string $dt): string
{
    if (!$dt) return '—';
    $ts = strtotime($dt);
    return date('D, d M Y g:i A', $ts);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Events — CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
    <style>
        .status-badge {
            min-width: 80px;
        }

        .desc {
            max-width: 420px;
        }
    </style>
</head>
<body>
<?php renderNavbar('events'); ?>

<main class="container my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 m-0">Events</h1>
        <div class="d-flex gap-2">
            <a class="btn btn-primary" href="<?= e($BASE) ?>/add.php">Add event</a>
            <a class="btn btn-outline-secondary" href="<?= e($ROOT) ?>/index.php">Back to Home</a>
        </div>
    </div>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">Event deleted.</div>
    <?php endif; ?>
    <?php if (isset($_GET['err'])): ?>
        <div class="alert alert-danger">There was a problem deleting the event.</div>
    <?php endif; ?>

    <form class="card card-body shadow-sm mb-3" method="get" action="">
        <div class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="q" class="form-label">Search (title, location, description, organisation)</label>
                <input type="text" id="q" name="q" value="<?= e($q) ?>" class="form-control"
                       placeholder="e.g. Community Market, Library, Food, Monash">
            </div>
            <div class="col-md-3">
                <label for="when" class="form-label">When</label>
                <select id="when" name="when" class="form-select">
                    <option value="upcoming" <?= $when === 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                    <option value="all" <?= $when === 'all' ? 'selected' : ''; ?>>All</option>
                    <option value="past" <?= $when === 'past' ? 'selected' : ''; ?>>Past</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="per_page" class="form-label">Per page</label>
                <select id="per_page" name="per_page" class="form-select">
                    <?php foreach ([10, 20, 30, 50] as $opt): ?>
                        <option value="<?= $opt ?>" <?= $perPage === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Apply</button>
                <a href="?<?= qs([], ['q', 'page', 'per_page', 'when']) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th style="width:90px;">ID</th>
                        <th style="width:170px;">Date & time</th>
                        <th>Title</th>
                        <th>Organisation</th>
                        <th>Location</th>
                        <th style="width:120px;">Volunteers</th>
                        <th style="width:140px;">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!$rows): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No events found.</td>
                        </tr>
                    <?php else: foreach ($rows as $r): ?>
                        <?php
                        $isUpcoming = (strtotime((string)$r['date']) >= time());
                        $badgeClass = $isUpcoming ? 'bg-success' : 'bg-secondary';
                        $label = $isUpcoming ? 'Upcoming' : 'Past';
                        ?>
                        <tr>
                            <td class="text-muted">#<?= (int)$r['event_id'] ?></td>
                            <td>
                                <div><?= e(fmt_dt($r['date'])) ?></div>
                                <span class="badge status-badge <?= $badgeClass ?>"><?= $label ?></span>
                            </td>
                            <td class="fw-semibold">
                                <a href="<?= e($BASE) ?>/view.php?id=<?= (int)$r['event_id'] ?>"><?= e($r['title']) ?></a>
                            </td>
                            <td>
                                <?php if ($r['org_name']): ?>
                                    <a href="<?= e($ROOT) ?>/organisations/view.php?id=<?= (int)$r['organisation_id'] ?>">
                                        <?= e($r['org_name']) ?>
                                    </a>
                                <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                            </td>
                            <td><?= $r['location'] ? e($r['location']) : '<span class="text-muted">—</span>' ?></td>
                            <td><?= (int)$r['volunteer_count'] ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a class="btn btn-sm btn-outline-primary"
                                       href="<?= e($BASE) ?>/edit.php?id=<?= (int)$r['event_id'] ?>">Edit</a>
                                    <form method="post" class="d-inline"
                                          onsubmit="return confirm('Delete this event? This will also remove its volunteer signups.');">
                                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= (int)$r['event_id'] ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </div>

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
            <nav aria-label="Events pagination">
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
