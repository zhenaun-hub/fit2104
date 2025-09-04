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

$BASE = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'); // e.g., /Lab02_Group11/events
if ($BASE === '/') $BASE = '';
$ROOT = rtrim(dirname($BASE), '/\\');                   // e.g., /Lab02_Group11
if ($ROOT === '/') $ROOT = '';

$idRaw = $_GET['id'] ?? ($_POST['id'] ?? '');
if (!ctype_digit((string)$idRaw)) {
    http_response_code(400);
    exit('Bad request: missing or invalid event id.');
}
$eventId = (int)$idRaw;

$dbh = getPdoConnection();

$q = trim($_GET['q'] ?? ($_POST['q'] ?? ''));
$activeOnly = isset($_GET['active_only']) ? (int)$_GET['active_only'] : (isset($_POST['active_only']) ? (int)$_POST['active_only'] : 1);

$perPage = (int)($_GET['per_page'] ?? 10);
if ($perPage < 5) $perPage = 10;
if ($perPage > 50) $perPage = 50;

$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$offset = ($page - 1) * $perPage;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Invalid CSRF token');
    }
    $action = $_POST['action'] ?? '';
    $added = 0;
    $removed = 0;

    if ($action === 'add') {
        $ids = array_map('intval', (array)($_POST['add_ids'] ?? []));
        $ids = array_values(array_unique(array_filter($ids, fn($x) => $x > 0)));
        if ($ids) {
            $dbh->beginTransaction();
            try {
                $stmt = $dbh->prepare('INSERT IGNORE INTO volunteer_event (event_id, volunteer_id) VALUES (:e, :v)');
                foreach ($ids as $vid) $stmt->execute([':e' => $eventId, ':v' => $vid]);
                $dbh->commit();
                $added = count($ids);
            } catch (Throwable $t) {
                $dbh->rollBack();
            }
        }
        $query = [
            'id' => $eventId,
            'q' => $q, 'active_only' => $activeOnly, 'per_page' => $perPage, 'page' => $page,
            'added' => $added
        ];
        header('Location: ' . $BASE . '/assign_volunteers.php?' . http_build_query($query));
        exit;
    }

    if ($action === 'remove') {
        $ids = array_map('intval', (array)($_POST['remove_ids'] ?? []));
        $ids = array_values(array_unique(array_filter($ids, fn($x) => $x > 0)));
        if ($ids) {
            $dbh->beginTransaction();
            try {
                while ($ids) {
                    $chunk = array_splice($ids, 0, 200);
                    $ph = implode(',', array_fill(0, count($chunk), '?'));
                    $sql = "DELETE FROM volunteer_event WHERE event_id = ? AND volunteer_id IN ($ph)";
                    $stmt = $dbh->prepare($sql);
                    $stmt->execute(array_merge([$eventId], $chunk));
                    $removed += $stmt->rowCount();
                }
                $dbh->commit();
            } catch (Throwable $t) {
                $dbh->rollBack();
            }
        }
        $query = [
            'id' => $eventId,
            'q' => $q, 'active_only' => $activeOnly, 'per_page' => $perPage, 'page' => $page,
            'removed' => $removed
        ];
        header('Location: ' . $BASE . '/assign_volunteers.php?' . http_build_query($query));
        exit;
    }

    http_response_code(400);
    exit('Unknown action');
}

$evtStmt = $dbh->prepare(
    'SELECT e.event_id, e.title, e.date, e.location, o.organisation_id, o.org_name
     FROM events e
     LEFT JOIN organisations o ON o.organisation_id = e.organisation_id
     WHERE e.event_id = :id LIMIT 1'
);
$evtStmt->execute([':id' => $eventId]);
$event = $evtStmt->fetch();
if (!$event) {
    http_response_code(404);
    exit('Event not found.');
}

$asStmt = $dbh->prepare(
    'SELECT v.volunteer_id, v.full_name, v.email, v.phone, v.status
     FROM volunteer_event ve
     JOIN volunteers v ON v.volunteer_id = ve.volunteer_id
     WHERE ve.event_id = :id
     ORDER BY v.full_name ASC'
);
$asStmt->execute([':id' => $eventId]);
$assigned = $asStmt->fetchAll();
$assignedIds = array_map(fn($r) => (int)$r['volunteer_id'], $assigned);

$where = ['ve.event_id IS NULL'];
$params = [':eid' => $eventId];

if ($activeOnly) $where[] = 'v.status = 1';
if ($q !== '') {
    $where[] = '(v.full_name LIKE :q1 OR v.email LIKE :q2 OR v.phone LIKE :q3 OR v.skills LIKE :q4)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

// Count
$countSql = "SELECT COUNT(*)
             FROM volunteers v
             LEFT JOIN volunteer_event ve ON ve.volunteer_id = v.volunteer_id AND ve.event_id = :eid
             $whereSql";
$countStmt = $dbh->prepare($countSql);
foreach ($params as $k => $v) $countStmt->bindValue($k, $v);
$countStmt->execute();
$totalAvail = (int)$countStmt->fetchColumn();
$pages = max(1, (int)ceil($totalAvail / $perPage));

// Data
$listSql = "SELECT v.volunteer_id, v.full_name, v.email, v.phone, v.status, v.profile_picture
            FROM volunteers v
            LEFT JOIN volunteer_event ve ON ve.volunteer_id = v.volunteer_id AND ve.event_id = :eid
            $whereSql
            ORDER BY v.full_name ASC
            LIMIT :limit OFFSET :offset";
$listStmt = $dbh->prepare($listSql);
foreach ($params as $k => $v) $listStmt->bindValue($k, $v);
$listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$available = $listStmt->fetchAll();

require_once __DIR__ . '/../components/navbar.php';
require_once __DIR__ . '/../components/footer.php';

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
    <title>Assign volunteers — <?= e($event['title']) ?> — CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
    <style>
        .avatar {
            width: 36px;
            height: 36px;
            object-fit: cover;
        }
    </style>
</head>
<body>
<?php renderNavbar('events'); ?>

<main class="container my-4">

    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success">Volunteer(s) added to this event.</div>
    <?php endif; ?>
    <?php if (isset($_GET['removed'])): ?>
        <div class="alert alert-success">Volunteer(s) removed from this event.</div>
    <?php endif; ?>

    <div class="card shadow-sm mb-3">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div>
                <h1 class="h5 mb-1"><?= e($event['title']) ?></h1>
                <div class="text-muted">
                    <?= e(fmt_dt($event['date'])) ?>
                    <?php if ($event['org_name']): ?> ·
                        <a href="<?= e($ROOT) ?>/organisations/view.php?id=<?= (int)$event['organisation_id'] ?>"><?= e($event['org_name']) ?></a>
                    <?php endif; ?>
                    <?php if ($event['location']): ?> · <?= e($event['location']) ?><?php endif; ?>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary" href="<?= e($BASE) ?>/view.php?id=<?= (int)$event['event_id'] ?>">Back
                    to event</a>
                <a class="btn btn-outline-secondary" href="<?= e($BASE) ?>/index.php">Back to list</a>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Left: Available volunteers (not yet assigned) -->
        <div class="col-lg-7">
            <form class="card card-body shadow-sm mb-3" method="get" action="">
                <input type="hidden" name="id" value="<?= (int)$eventId ?>">
                <div class="row g-2 align-items-end">
                    <div class="col-md-6">
                        <label for="q" class="form-label">Search available (name, email, phone, skills)</label>
                        <input type="text" id="q" name="q" class="form-control" value="<?= e($q) ?>"
                               placeholder="e.g. Alice, 0412, first aid">
                    </div>
                    <div class="col-md-3">
                        <label for="active_only" class="form-label">Filter</label>
                        <select id="active_only" name="active_only" class="form-select">
                            <option value="1" <?= $activeOnly ? 'selected' : '' ?>>Active only</option>
                            <option value="0" <?= !$activeOnly ? 'selected' : '' ?>>All volunteers</option>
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
                        <button class="btn btn-primary" type="submit">Apply</button>
                        <a class="btn btn-outline-secondary" href="?id=<?= (int)$eventId ?>">Reset</a>
                    </div>
                </div>
            </form>

            <form id="addForm" class="card shadow-sm" method="post">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="id" value="<?= (int)$eventId ?>">
                <input type="hidden" name="q" value="<?= e($q) ?>">
                <input type="hidden" name="active_only" value="<?= (int)$activeOnly ?>">
                <input type="hidden" name="per_page" value="<?= (int)$perPage ?>">
                <input type="hidden" name="page" value="<?= (int)$page ?>">

                <div class="card-header d-flex justify-content-between align-items-center">
                    <div><strong>Available volunteers</strong> <span
                                class="text-muted">(<?= $totalAvail ?> found)</span></div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                onclick="toggleAll('addForm', true)">Select all
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                onclick="toggleAll('addForm', false)">Clear
                        </button>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                            <tr>
                                <th style="width:42px;"></th>
                                <th>Volunteer</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th style="width:100px;">Status</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (!$available): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">No matching volunteers.</td>
                                </tr>
                            <?php else: foreach ($available as $v): ?>
                                <?php
                                $active = (int)$v['status'] === 1;
                                $badgeClass = $active ? 'bg-success' : 'bg-secondary';
                                $label = $active ? 'Active' : 'Inactive';
                                ?>
                                <tr>
                                    <td>
                                        <input class="form-check-input" type="checkbox" name="add_ids[]"
                                               value="<?= (int)$v['volunteer_id'] ?>"
                                               id="add<?= (int)$v['volunteer_id'] ?>">
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if (!empty($v['profile_picture'])): ?>
                                                <img class="avatar rounded-circle border"
                                                     src="<?= e($ROOT . '/' . ltrim((string)$v['profile_picture'], '/\\')) ?>"
                                                     alt="">
                                            <?php else: ?>
                                                <div class="avatar rounded-circle bg-light border d-flex justify-content-center align-items-center">
                                                    <span class="text-muted">—</span></div>
                                            <?php endif; ?>
                                            <a class="fw-semibold"
                                               href="<?= e($ROOT) ?>/volunteers/view.php?id=<?= (int)$v['volunteer_id'] ?>"><?= e($v['full_name']) ?></a>
                                        </div>
                                    </td>
                                    <td><?= $v['email'] ? '<a href="mailto:' . e($v['email']) . '">' . e($v['email']) . '</a>' : '<span class="text-muted">—</span>' ?></td>
                                    <td>
                                        <?php if (!empty($v['phone'])): $tel = preg_replace('/[^\d+]/', '', (string)$v['phone']); ?>
                                            <a href="tel:<?= e($tel) ?>"><?= e($v['phone']) ?></a>
                                        <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                                    </td>
                                    <td><span class="badge <?= $badgeClass ?>"><?= $label ?></span></td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer d-flex justify-content-between align-items-center">
                    <div class="text-muted small">
                        Showing <?= $totalAvail ? ($offset + 1) : 0 ?>–<?= min($offset + $perPage, $totalAvail) ?>
                        of <?= $totalAvail ?>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <nav aria-label="Available volunteers pagination">
                            <ul class="pagination mb-0">
                                <?php $prev = max(1, $page - 1);
                                $next = min($pages, $page + 1); ?>
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?<?= qs(['page' => 1]) ?>">« First</a>
                                </li>
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?<?= qs(['page' => $prev]) ?>">‹ Prev</a>
                                </li>
                                <li class="page-item disabled"><span
                                            class="page-link">Page <?= $page ?> / <?= $pages ?></span></li>
                                <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?<?= qs(['page' => $next]) ?>">Next ›</a>
                                </li>
                                <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?<?= qs(['page' => $pages]) ?>">Last »</a>
                                </li>
                            </ul>
                        </nav>
                        <button class="btn btn-success" type="submit">Add selected</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Right: Already assigned volunteers -->
        <div class="col-lg-5">
            <form id="removeForm" class="card shadow-sm" method="post">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="id" value="<?= (int)$eventId ?>">
                <input type="hidden" name="q" value="<?= e($q) ?>">
                <input type="hidden" name="active_only" value="<?= (int)$activeOnly ?>">
                <input type="hidden" name="per_page" value="<?= (int)$perPage ?>">
                <input type="hidden" name="page" value="<?= (int)$page ?>">

                <div class="card-header d-flex justify-content-between align-items-center">
                    <div><strong>Assigned volunteers</strong> <span class="text-muted">(<?= count($assigned) ?>)</span>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                onclick="toggleAll('removeForm', true)">Select all
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                onclick="toggleAll('removeForm', false)">Clear
                        </button>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                            <tr>
                                <th style="width:42px;"></th>
                                <th>Volunteer</th>
                                <th>Email</th>
                                <th style="width:90px;">Status</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (!$assigned): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">No volunteers assigned yet.</td>
                                </tr>
                            <?php else: foreach ($assigned as $v): ?>
                                <?php
                                $active = (int)$v['status'] === 1;
                                $badgeClass = $active ? 'bg-success' : 'bg-secondary';
                                $label = $active ? 'Active' : 'Inactive';
                                ?>
                                <tr>
                                    <td><input class="form-check-input" type="checkbox" name="remove_ids[]"
                                               value="<?= (int)$v['volunteer_id'] ?>"></td>
                                    <td class="fw-semibold">
                                        <a href="<?= e($ROOT) ?>/volunteers/view.php?id=<?= (int)$v['volunteer_id'] ?>"><?= e($v['full_name']) ?></a>
                                    </td>
                                    <td><?= $v['email'] ? '<a href="mailto:' . e($v['email']) . '">' . e($v['email']) . '</a>' : '<span class="text-muted">—</span>' ?></td>
                                    <td><span class="badge <?= $badgeClass ?>"><?= $label ?></span></td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer d-flex justify-content-end">
                    <button class="btn btn-outline-danger" type="submit" <?= empty($assigned) ? 'disabled' : '' ?>>
                        Remove selected
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php renderFooter(); ?>

<script>
    function toggleAll(formId, check) {
        const form = document.getElementById(formId);
        if (!form) return;
        form.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = check);
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
</body>
</html>
