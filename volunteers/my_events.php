<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../authentication.php';
// Allow admin or the hired volunteer themselves to view
if (isset($_GET['id']) && ctype_digit((string)$_GET['id'])) {
    requireAdminOrSelfVolunteer((int)$_GET['id']);
}


if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$volunteerId = $_SESSION['volunteer_id'] ?? null;

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }



$BASE = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
if ($BASE === '/') $BASE = '';
$ROOT = rtrim(dirname($BASE), '/\\');
if ($ROOT === '/') $ROOT = '';

// DB
$dbh = getPdoConnection();

// Load volunteer (optional, for display)
$vStmt = $dbh->prepare('SELECT volunteer_id, full_name FROM volunteers WHERE volunteer_id = :id LIMIT 1');
$vStmt->execute([':id' => (int)$volunteerId]);
$vol = $vStmt->fetch();

$q = trim($_GET['q'] ?? '');
$when = $_GET['when'] ?? 'upcoming';
if (!in_array($when, ['upcoming','all','past'], true)) $when = 'upcoming';

$perPage = (int)($_GET['per_page'] ?? 10);
if ($perPage < 1)  $perPage = 10;
if ($perPage > 50) $perPage = 50;

$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$offset = ($page - 1) * $perPage;

function qs(array $replace = [], array $remove = []): string {
    $q = $_GET;
    foreach ($remove as $key) unset($q[$key]);
    $q = array_merge($q, $replace);
    return http_build_query($q);
}

$where  = ['ve.volunteer_id = :vid'];
$params = [':vid' => (int)$volunteerId];

if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(e.title LIKE :q1 OR e.location LIKE :q2 OR e.description LIKE :q3 OR o.org_name LIKE :q4)';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}
if ($when === 'upcoming') {
    $where[] = 'e.date >= NOW()';
} elseif ($when === 'past') {
    $where[] = 'e.date < NOW()';
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$countSql = "SELECT COUNT(*)
             FROM volunteer_event ve
             JOIN events e ON e.event_id = ve.event_id
             LEFT JOIN organisations o ON o.organisation_id = e.organisation_id
             $whereSql";
$cStmt = $dbh->prepare($countSql);
foreach ($params as $k => $v) $cStmt->bindValue($k, $v);
$cStmt->execute();
$total = (int)$cStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

$orderSql = 'ORDER BY e.date ' . ($when === 'upcoming' ? 'ASC' : 'DESC');
$listSql = "SELECT e.event_id, e.title, e.location, e.date, e.organisation_id, o.org_name
            FROM volunteer_event ve
            JOIN events e ON e.event_id = ve.event_id
            LEFT JOIN organisations o ON o.organisation_id = e.organisation_id
            $whereSql
            $orderSql
            LIMIT :limit OFFSET :offset";
$lStmt = $dbh->prepare($listSql);
foreach ($params as $k => $v) $lStmt->bindValue($k, $v);
$lStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$lStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$lStmt->execute();
$rows = $lStmt->fetchAll();

require_once __DIR__ . '/../components/navbar.php';
require_once __DIR__ . '/../components/footer.php';

function fmt_dt(?string $dt): string {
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
    <title>My assigned events — CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
</head>
<body>
<?php renderNavbar('events'); ?>

<main class="container my-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 m-0">My assigned events<?= $vol ? ' — ' . e($vol['full_name']) : '' ?></h1>
        <a class="btn btn-outline-secondary" href="<?= e($ROOT) ?>/index.php">Back to Home</a>
    </div>

    <form class="card card-body shadow-sm mb-3" method="get" action="">
        <div class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="q" class="form-label">Search (title, location, description, organisation)</label>
                <input type="text" id="q" name="q" value="<?= e($q) ?>" class="form-control" placeholder="e.g. Market, Library, Monash">
            </div>
            <div class="col-md-3">
                <label for="when" class="form-label">When</label>
                <select id="when" name="when" class="form-select">
                    <option value="upcoming" <?= $when==='upcoming'?'selected':''; ?>>Upcoming</option>
                    <option value="all"      <?= $when==='all'?'selected':''; ?>>All</option>
                    <option value="past"     <?= $when==='past'?'selected':''; ?>>Past</option>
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
                <a href="?<?= qs([], ['q','page','per_page','when']) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th style="width:170px;">Date & time</th>
                        <th>Title</th>
                        <th>Organisation</th>
                        <th>Location</th>
                        <th style="width:110px;">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="5" class="text-center py-4 text-muted">No events found.</td></tr>
                    <?php else: foreach ($rows as $r): ?>
                        <?php $isUpcoming = (strtotime((string)$r['date']) >= time()); ?>
                        <tr>
                            <td>
                                <div><?= e(fmt_dt($r['date'])) ?></div>
                                <span class="badge <?= $isUpcoming ? 'bg-success' : 'bg-secondary' ?>">
                  <?= $isUpcoming ? 'Upcoming' : 'Past' ?>
                </span>
                            </td>
                            <td class="fw-semibold">
                                <a href="<?= e($ROOT) ?>/events/view.php?id=<?= (int)$r['event_id'] ?>"><?= e($r['title']) ?></a>
                            </td>
                            <td>
                                <?php if ($r['organisation_id'] && $r['org_name']): ?>
                                    <a href="<?= e($ROOT) ?>/organisations/view.php?id=<?= (int)$r['organisation_id'] ?>">
                                        <?= e($r['org_name']) ?>
                                    </a>
                                <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                            </td>
                            <td><?= $r['location'] ? e($r['location']) : '<span class="text-muted">—</span>' ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="<?= e($ROOT) ?>/events/view.php?id=<?= (int)$r['event_id'] ?>">View</a>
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
            <nav aria-label="Pagination">
                <ul class="pagination mb-0">
                    <?php $prev = max(1, $page - 1); $next = min($pages, $page + 1); ?>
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
