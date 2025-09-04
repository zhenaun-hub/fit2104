<?php
declare(strict_types=1);

require __DIR__ . '/../../authentication.php';
require __DIR__ . '/../../components/navbar.php';
require __DIR__ . '/../../components/footer.php';

$user = requireAdmin();
$pdo = getPdoConnection();

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header('Location: index.php'); exit; }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $is_admin = isset($_POST['is_admin']) ? 1 : 0;
    $volunteer_id = $_POST['volunteer_id'] !== '' ? (int)$_POST['volunteer_id'] : null;

    if ($username === '') { $errors['username'] = 'Username is required.'; }

    if (!$errors) {
        try {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE users SET username=:u, password=:p, is_admin=:a, volunteer_id=:v WHERE user_id=:id');
                $stmt->execute([':u'=>$username, ':p'=>$hash, ':a'=>$is_admin, ':v'=>$volunteer_id, ':id'=>$id]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET username=:u, is_admin=:a, volunteer_id=:v WHERE user_id=:id');
                $stmt->execute([':u'=>$username, ':a'=>$is_admin, ':v'=>$volunteer_id, ':id'=>$id]);
            }
            header('Location: view.php?id=' . $id . '&saved=1');
            exit;
        } catch (Throwable $e) {
            $errors['fatal'] = 'Could not update user. Ensure username is unique and volunteer exists.';
        }
    }
}

$stmt = $pdo->prepare('SELECT user_id, username, is_admin, volunteer_id FROM users WHERE user_id = :id');
$stmt->execute([':id' => $id]);
$record = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$record) { header('Location: index.php'); exit; }

$volunteers = $pdo->query('SELECT volunteer_id, full_name FROM volunteers ORDER BY full_name')->fetchAll(PDO::FETCH_ASSOC);
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit User — Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>
<body>
<?php renderNavbar('admin'); ?>

<main class="container my-5" style="max-width: 640px;">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="h4 m-0">Edit user</h1>
        <a class="btn btn-outline-secondary" href="index.php">Back</a>
    </div>

    <?php if (!empty($errors['fatal'])): ?><div class="alert alert-danger"><?= e($errors['fatal']) ?></div><?php endif; ?>

    <form method="post">
        <div class="mb-3">
            <label for="username" class="form-label">Username</label>
            <input type="text" id="username" name="username" class="form-control<?= isset($errors['username']) ? ' is-invalid' : '' ?>" value="<?= e($_POST['username'] ?? $record['username']) ?>" required>
            <?php if (isset($errors['username'])): ?><div class="invalid-feedback"><?= e($errors['username']) ?></div><?php endif; ?>
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Password (leave blank to keep current)</label>
            <input type="password" id="password" name="password" class="form-control">
        </div>
        <div class="mb-3">
            <label for="volunteer_id" class="form-label">Link to volunteer (optional)</label>
            <select id="volunteer_id" name="volunteer_id" class="form-select">
                <option value="">— None —</option>
                <?php foreach ($volunteers as $v): $vid=(int)$v['volunteer_id']; ?>
                    <option value="<?= $vid ?>" <?= ((string)($record['volunteer_id'] ?? '') === (string)$vid || (($_POST['volunteer_id'] ?? '') == (string)$vid)) ? 'selected' : '' ?>>#<?= $vid ?> — <?= e($v['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" value="1" id="is_admin" name="is_admin" <?= ((int)$record['is_admin'] === 1 || !empty($_POST['is_admin'])) ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_admin">Admin</label>
        </div>
        <button type="submit" class="btn btn-primary">Save changes</button>
    </form>
</main>

<?php renderFooter(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>


