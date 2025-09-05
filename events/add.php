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

// DB
$dbh = getPdoConnection();

// Load organisations for dropdown
$orgStmt = $dbh->query('SELECT organisation_id, org_name FROM organisations ORDER BY org_name ASC');
$orgs = $orgStmt->fetchAll();

$errors = [];

$title = trim($_POST['title'] ?? '');
$location = trim($_POST['location'] ?? '');
$description = trim($_POST['description'] ?? '');
$date_local = trim($_POST['date'] ?? '');
$org_id_raw = $_POST['organisation_id'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Invalid CSRF token');
    }

    if ($title === '') $errors[] = 'Title is required.';

    if (!ctype_digit((string)$org_id_raw)) {
        $errors[] = 'Please choose an organisation.';
        $organisation_id = null;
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
                'INSERT INTO events (`title`, `location`, `description`, `date`, `organisation_id`)
                 VALUES (:title, :location, :description, :date, :org_id)'
            );
            $ok = $stmt->execute([
                ':title' => $title,
                ':location' => $location !== '' ? $location : null,
                ':description' => $description !== '' ? $description : null,
                ':date' => $date_mysql,
                ':org_id' => $organisation_id,
            ]);
            if ($ok) {
                $id = (int)$dbh->lastInsertId();
                header('Location: ' . $BASE . '/view.php?id=' . $id . '&added=1');
                exit;
            }
            $errors[] = 'Insert failed.';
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
    <title>Add event — CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
</head>
<body>
<?php renderNavbar('events'); ?>

<main class="container my-4">
    <?php if (!$orgs): ?>
        <div class="alert alert-warning d-flex justify-content-between align-items-center">
            <div>No organisations found. Please create an organisation first.</div>
            <a class="btn btn-sm btn-primary" href="<?= e($ROOT) ?>/organisations/add.php">+ Add organisation</a>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <h1 class="h4 mb-3">Add event</h1>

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

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control" id="title" name="title" maxlength="200"
                               value="<?= e($title) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="organisation_id" class="form-label">Organisation</label>
                        <select id="organisation_id" name="organisation_id" class="form-select"
                                required <?= !$orgs ? 'disabled' : '' ?>>
                            <option value="">— Select organisation —</option>
                            <?php foreach ($orgs as $o): ?>
                                <option value="<?= (int)$o['organisation_id'] ?>"
                                    <?= ((string)$org_id_raw === (string)$o['organisation_id']) ? 'selected' : '' ?>>
                                    <?= e($o['org_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!$orgs): ?>
                            <div class="form-text">You must add an organisation before creating an event.</div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label for="date" class="form-label">Date &amp; time</label>
                        <input type="datetime-local" class="form-control" id="date" name="date"
                               value="<?= e($date_local) ?>" required step="60">
                        <div class="form-text">Use your local time; it will be saved exactly as entered.</div>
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
                    <button type="submit" class="btn btn-primary" <?= !$orgs ? 'disabled' : '' ?>>Create event</button>
                    <a class="btn btn-outline-secondary" href="<?= e($BASE) ?>/index.php">Cancel</a>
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
