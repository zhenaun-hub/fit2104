<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/authentication.php';
require __DIR__ . '/components/navbar.php';
require __DIR__ . '/components/footer.php';

// Admin only
requireAdmin();


$action = $_POST['action'] ?? null;
$messageId = isset($_POST['id']) ? (int)$_POST['id'] : null;
$feedback = null;

try {
    $pdo = getPdoConnection();

    if ($action && $messageId) {
        if ($action === 'toggle') {
            // Use original replied value to compute both new replied and replied_at consistently
            // Also new logic to avoid a state where replied is false but there is a replied date
            $stmt = $pdo->prepare('UPDATE contact_messages
                                   SET replied = CASE WHEN replied = 1 THEN 0 ELSE 1 END,
                                       replied_at = CASE WHEN replied = 0 THEN NOW() ELSE NULL END
                                   WHERE contact_id = :id');
            $stmt->execute([':id' => $messageId]);
            $feedback = 'Updated replied status';
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare('DELETE FROM contact_messages WHERE contact_id = :id');
            $stmt->execute([':id' => $messageId]);
            $feedback = 'Deleted message';
        }
    }

    $query = 'SELECT contact_id, full_name, email, phone, message, replied, created_at, replied_at FROM contact_messages ORDER BY created_at DESC';
    $messages = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    http_response_code(500);
    $fatal = 'Database error. Please try again later.';
}

function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contact Messages — CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    </head>
<body>
<?php renderNavbar('login'); ?>

<main class="container my-5">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="h3 mb-0">Contact Messages</h1>
        <a href="contact.php" class="btn btn-outline-primary">Public contact form</a>
    </div>

    <?php if (!empty($fatal)): ?>
        <div class="alert alert-danger" role="alert"><?= e($fatal) ?></div>
    <?php endif; ?>
    <?php if (!empty($feedback)): ?>
        <div class="alert alert-success" role="alert"><?= e($feedback) ?></div>
    <?php endif; ?>

    <?php if (empty($messages)): ?>
        <p class="text-muted">No messages yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Name</th>
                    <th scope="col">Email</th>
                    <th scope="col">Phone</th>
                    <th scope="col" style="min-width: 320px;">Message</th>
                    <th scope="col">Replied</th>
                    <th scope="col">Created</th>
                    <th scope="col">Replied At</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($messages as $m): ?>
                    <tr>
                        <td><?= (int)$m['contact_id'] ?></td>
                        <td><?= e($m['full_name']) ?></td>
                        <td><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></td>
                        <td><?= e($m['phone'] ?? '') ?></td>
                        <td><div style="white-space: pre-wrap;"><?= e($m['message']) ?></div></td>
                        <td>
                            <span class="badge bg-<?= $m['replied'] ? 'success' : 'secondary' ?>"><?= $m['replied'] ? 'Yes' : 'No' ?></span>
                        </td>
                        <td><?= e($m['created_at']) ?></td>
                        <td><?= e($m['replied_at'] ?? '') ?></td>
                        <td class="text-end">
                            <form method="post" class="d-inline">
                                <input type="hidden" name="id" value="<?= (int)$m['contact_id'] ?>">
                                <input type="hidden" name="action" value="toggle">
                                <button type="submit" class="btn btn-sm btn-outline-primary">Toggle replied</button>
                            </form>
                            <form method="post" class="d-inline" onsubmit="return confirm('Delete this message?');">
                                <input type="hidden" name="id" value="<?= (int)$m['contact_id'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    </main>

<?php renderFooter(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>


