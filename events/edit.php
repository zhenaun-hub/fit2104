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

$dbh = getPdoConnection();

$idRaw = $_GET['id'] ?? ($_POST['id'] ?? '');
if (!ctype_digit((string)$idRaw)) {
    http_response_code(400);
    exit('Bad request: missing or invalid id.');
}
$eventId = (int)$idRaw;

$evtStmt = $dbh->prepare(
    'SELECT event_id, title, location, description, date, organisation_id
   FROM events WHERE event_id = :id LIMIT 1'
);
$evtStmt->execute([':id' => $eventId]);
$event = $evtStmt->fetch();
if (!$event) {
    http_response_code(404);
    exit('Event not found.');
}

$orgStmt = $dbh->query('SELECT organisation_id, org_name FROM organisations ORDER BY org_name ASC');
$orgs = $orgStmt->fetchAll();

// Helpers
function mysql_to_input_dt(?string $dt): string
{
    if (!$dt) return '';
    $d = DateTime::createFromFormat('Y-m-d H:i:s', $dt);
    return $d ? $d->format('Y-m-d\TH:i') : '';
}

$errors = [];

$title = isset($_POST['title']) ? trim((string)$_POST['title']) : (string)$event['title'];
$location = isset($_POST['location']) ? trim((string)$_POST['location']) : (string)($event['location'] ?? '');
$description = isset($_POST['description']) ? trim((string)$_POST['description']) : (string)($event['description'] ?? '');
$date_local = isset($_POST['date']) ? trim((string)$_POST['date']) : mysql_to_input_dt((string)$event['date']);
$org_id_raw = $_POST['organisation_id'] ?? (string)$event['organisation_id'];

// Update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Invalid CSRF token');
    }

    //Validate title
    if ($title === '') $errors[] = 'Title is required.';

    //Validate org
    $organisation_id = null;
    if (!ctype_digit((string)$org_id_raw)) {
        $errors[] = 'Please choose an organisation.';
    } else {
        $organisation_id = (int)$org_id_raw;
        $found = false;
        foreach ($orgs as $o) {
            if ((int)$o['organisation_id'] === $organisation_id) {
                $found = true;
                break;
            }
        }
        if (!$found) $errors[] = 'Selected organisation was not found.';
    }

    //Validate & parse date
    $date_mysql = null;
    if ($date_local === '') {
        $errors[] = 'Date & time is required.';
    } else {
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', $date_local);
        if ($dt === false) $dt = DateTime::createFromFormat('Y-m-d\TH:i:s', $date_local);
        if ($dt === false) {
            $errors[] = 'Please enter a valid date & time.';
        } else {
            $date_mysql = $dt->format('Y-m-d H:i:s');
        }
    }

    if (!$errors) {
        try {
            $stmt = $dbh->prepare(
                'UPDATE events
                   SET title = :title,
                       location = :location,
                       description = :description,
                       date = :date,
                       organisation_id = :org
                 WHERE event_id = :id'
            );
            $ok = $stmt->execute([
                ':title' => $title,
                ':location' => $location !== '' ? $location : null,
                ':description' => $description !== '' ? $description : null,
                ':date' => $date_mysql,
                ':org' => $organisation_id,
                ':id' => $eventId,
            ]);
            if ($ok) {
                header('Location: ' . $BASE . '/view.php?id=' . $eventId . '&updated=1');
                exit;
            }
            $errors[] = 'Update failed.';
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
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
    <title>Edit <?= e($event['title']) ?> — CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
</head>
<body>
<?php renderNavbar('events'); ?>

<main class="container my-4">
    <div class="card shadow-sm">
        <div class="card-body">
            <h1 class="h4 mb-3">Edit event</h1>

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
                <input type="hidden" name="id" value="<?= (int)$event['event_id'] ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control" id="title" name="title" maxlength="200"
                               value="<?= e($title) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="organisation_id" class="form-label">Organisation</label>
                        <select id="organisation_id" name="organisation_id" class="form-select" required>
                            <option value="">— Select organisation —</option>
                            <?php foreach ($orgs as $o): ?>
                                <option value="<?= (int)$o['organisation_id'] ?>"
                                    <?= ((string)$org_id_raw === (string)$o['organisation_id']) ? 'selected' : '' ?>>
                                    <?= e($o['org_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="date" class="form-label">Date &amp; time</label>
                        <input type="datetime-local" class="form-control" id="date" name="date"
                               value="<?= e($date_local) ?>" required step="60">
                    </div>

                    <div class="col-md-6">
                        <label for="location" class="form-label">Location (optional)</label>
                        <input type="text" class="form-control" id="location" name="location" maxlength="255"
                               value="<?= e($location) ?>" placeholder="e.g., City Library Hall">
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label">Description (optional)</label>
                        <textarea class="form-control" id="description" name="description" rows="4"
                                  placeholder="What’s this event about? Who’s it for?"><?= e($description) ?></textarea>
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">Save changes</button>
                    <a class="btn btn-outline-secondary"
                       href="<?= e($BASE) ?>/view.php?id=<?= (int)$event['event_id'] ?>">Cancel</a>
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
