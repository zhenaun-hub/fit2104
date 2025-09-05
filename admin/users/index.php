<?php
declare(strict_types=1);

require __DIR__ . '/../../authentication.php';
require __DIR__ . '/../../components/navbar.php';
require __DIR__ . '/../../components/footer.php';

$user = requireAdmin();

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } // this is a helper function to escape HTML characters in the value, for security reasons

$pdo = getPdoConnection();

// Delete user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) { 
        if ($id === (int)$_SESSION['user_id']) { // cannot delete your own account 
            header('Location: index.php?self=1');
            exit;
        }
        $stmt = $pdo->prepare('DELETE FROM users WHERE user_id = :id');
        $stmt->execute([':id' => $id]);
        header('Location: index.php?deleted=1');
        exit;
    }
}

$rows = $pdo->query('SELECT u.user_id, u.username, u.is_admin, u.volunteer_id, v.full_name AS volunteer_name
                      FROM users u
                      LEFT JOIN volunteers v ON v.volunteer_id = u.volunteer_id
                      ORDER BY u.user_id DESC')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Users — Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>
<body>
<?php renderNavbar('admin'); ?>

<main class="container my-5">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="h4 m-0">Users</h1>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="../index.php">Back to dashboard</a>
            <a class="btn btn-primary" href="add.php">Add user</a>
        </div>
    </div>

    <?php if (isset($_GET['deleted'])): ?><div class="alert alert-success">User deleted.</div><?php endif; ?>
    <?php if (isset($_GET['self'])): ?><div class="alert alert-warning">You cannot delete your own account.</div><?php endif; ?>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Admin</th>
                    <th>Volunteer</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="text-muted">#<?= (int)$r['user_id'] ?></td>
                        <td class="fw-semibold"><a href="view.php?id=<?= (int)$r['user_id'] ?>"><?= e($r['username']) ?></a></td>
                        <td><?= ((int)$r['is_admin'] === 1) ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
                        <td><?= $r['volunteer_id'] ? e($r['volunteer_name'] . ' (ID ' . $r['volunteer_id'] . ')') : '<span class="text-muted">—</span>' ?></td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-primary" href="edit.php?id=<?= (int)$r['user_id'] ?>">Edit</a>
                            <a class="btn btn-sm btn-outline-secondary" href="view.php?id=<?= (int)$r['user_id'] ?>">View</a>
                            <?php if ((int)$r['user_id'] !== (int)$_SESSION['user_id']): ?>
                                <form method="post" class="d-inline" onsubmit="return confirm('Delete this user?');">
                                    <input type="hidden" name="id" value="<?= (int)$r['user_id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php renderFooter(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>


