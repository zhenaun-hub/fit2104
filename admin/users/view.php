<?php
declare(strict_types=1);

require __DIR__ . '/../../authentication.php';
require __DIR__ . '/../../components/navbar.php';
require __DIR__ . '/../../components/footer.php';

$user = requireAdmin();
$pdo = getPdoConnection();

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header('Location: index.php'); exit; }

$stmt = $pdo->prepare('SELECT u.user_id, u.username, u.is_admin, u.volunteer_id, v.full_name AS volunteer_name
                       FROM users u LEFT JOIN volunteers v ON v.volunteer_id = u.volunteer_id
                       WHERE u.user_id = :id');
$stmt->execute([':id' => $id]);
$record = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$record) { header('Location: index.php'); exit; }

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>View User — Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>
<body>
<?php renderNavbar('admin'); ?>

<main class="container my-5" style="max-width: 700px;">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="h4 m-0">User #<?= (int)$record['user_id'] ?></h1>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="index.php">Back</a>
            <a class="btn btn-primary" href="edit.php?id=<?= (int)$record['user_id'] ?>">Edit</a>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Username</dt>
                <dd class="col-sm-9"><?= e($record['username']) ?></dd>

                <dt class="col-sm-3">Admin</dt>
                <dd class="col-sm-9"><?= ((int)$record['is_admin'] === 1) ? 'Yes' : 'No' ?></dd>

                <dt class="col-sm-3">Volunteer</dt>
                <dd class="col-sm-9"><?= $record['volunteer_id'] ? e($record['volunteer_name'] . ' (ID ' . $record['volunteer_id'] . ')') : '—' ?></dd>
            </dl>
        </div>
    </div>
</main>

<?php renderFooter(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>


