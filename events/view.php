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
$eventId = (int)$idRaw;

$dbh = getPdoConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    $action = $_POST['action'] ?? '';
    if (!hash_equals($csrf, $token)) {
        http_response_code(400);
        exit('Invalid CSRF token');
    }

    if ($action === 'delete') {
        try {
            $stmt = $dbh->prepare('DELETE FROM events WHERE event_id = :id');
            $stmt->execute([':id' => $eventId]);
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

$evtStmt = $dbh->prepare(
    'SELECT e.event_id, e.title, e.location, e.description, e.date, e.organisation_id,
            o.org_name
     FROM events e
     LEFT JOIN organisations o ON o.organisation_id = e.organisation_id
     WHERE e.event_id = :id
     LIMIT 1'
);
$evtStmt->execute([':id' => $eventId]);
$event = $evtStmt->fetch();
if (!$event) {
    http_response_code(404);
    echo 'Event not found.';
    exit;
}

$cntStmt = $dbh->prepare('SELECT COUNT(*) FROM volunteer_event WHERE event_id = :id');
$cntStmt->execute([':id' => $eventId]);
$volCount = (int)$cntStmt->fetchColumn();

$volStmt = $dbh->prepare(
    'SELECT v.volunteer_id, v.full_name, v.email, v.phone, v.status
     FROM volunteer_event ve
     JOIN volunteers v ON v.volunteer_id = ve.volunteer_id
     WHERE ve.event_id = :id
     ORDER BY v.full_name ASC'
);
$volStmt->execute([':id' => $eventId]);
$volunteers = $volStmt->fetchAll();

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
    <title><?= e($event['title']) ?> — CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
    <style>
        .kv {
            min-width: 180px;
            color: #6c757d;
        }

        .desc {
            max-width: 60ch;
        }

        .avatar-sm {
            width: 32px;
            height: 32px;
            object-fit: cover;
        }
    </style>
</head>
<body>
<?php renderNavbar('events'); ?>

<main class="container my-4">


    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success">Event created.</div>
    <?php endif; ?>
    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">Event updated.</div>
    <?php endif; ?>

    <?php
    $isUpcoming = (strtotime((string)$event['date']) >= time());
    $badgeClass = $isUpcoming ? 'bg-success' : 'bg-secondary';
    $label = $isUpcoming ? 'Upcoming' : 'Past';
    ?>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start">
                <div>
                    <h1 class="h4 mb-2"><?= e($event['title']) ?></h1>
                </div>
                <div class="d-flex gap-2">
                    <a class="btn btn-outline-secondary" href="<?= e($BASE) ?>/index.php">Back to list</a>

                    <a class="btn btn-primary"
                       href="<?= e($BASE) ?>/edit.php?id=<?= (int)$event['event_id'] ?>">Edit</a>
                    <form method="post"
                          onsubmit="return confirm('Delete this event? This will also remove its volunteer signups.');">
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
                        <div class="kv me-3">Date &amp; time</div>
                        <div><?= e(fmt_dt($event['date'])) ?></div>
                    </div>
                    <div class="d-flex">
                        <div class="kv me-3">Organisation</div>
                        <div>
                            <?php if ($event['organisation_id'] && $event['org_name']): ?>
                                <a href="<?= e($ROOT) ?>/organisations/view.php?id=<?= (int)$event['organisation_id'] ?>">
                                    <?= e($event['org_name']) ?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="d-flex">
                        <div class="kv me-3">Location</div>
                        <div><?= $event['location'] ? e($event['location']) : '<span class="text-muted">—</span>' ?></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex">
                        <div class="kv me-3">Volunteers registered</div>
                        <div><?= (int)$volCount ?></div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="d-flex">
                        <div class="kv me-3">Description</div>
                        <div class="desc"><?= $event['description'] ? nl2br(e($event['description'])) : '<span class="text-muted">—</span>' ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th style="width:80px;">ID</th>
                        <th>Volunteer</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th style="width:120px;">Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!$volunteers): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No volunteers registered for this event
                                yet.
                            </td>
                        </tr>
                    <?php else: foreach ($volunteers as $v): ?>
                        <?php
                        $active = (int)$v['status'] === 1;
                        $badgeClass = $active ? 'bg-success' : 'bg-secondary';
                        $label = $active ? 'Active' : 'Inactive';
                        ?>
                        <tr>
                            <td class="text-muted">#<?= (int)$v['volunteer_id'] ?></td>
                            <td class="fw-semibold">
                                <a href="<?= e($ROOT) ?>/volunteers/view.php?id=<?= (int)$v['volunteer_id'] ?>">
                                    <?= e($v['full_name']) ?>
                                </a>
                            </td>
                            <td>
                                <?php if (!empty($v['email'])): ?>
                                    <a href="mailto:<?= e($v['email']) ?>"><?= e($v['email']) ?></a>
                                <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($v['phone'])): ?>
                                    <?php $tel = preg_replace('/[^\d+]/', '', (string)$v['phone']); ?>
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
        <div class="card-footer d-flex justify-content-between">
            <a class="btn btn-outline-secondary" href="<?= e($BASE) ?>/index.php">Back to list</a>
            <a class="btn btn-primary" href="<?= e($BASE) ?>/assign_volunteers.php?id=<?= (int)$event['event_id'] ?>">Assign
                volunteers</a></div>
    </div>
</main>

<?php renderFooter(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
</body>
</html>
