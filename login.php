<?php
declare(strict_types=1);

session_start();

require __DIR__ . '/db.php';
require __DIR__ . '/components/navbar.php';
require __DIR__ . '/components/footer.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $errors['auth'] = 'Username and password are required.';
    } else {
        try {
            $pdo = getPdoConnection();
            $stmt = $pdo->prepare('SELECT user_id, username, password, is_admin, volunteer_id FROM users WHERE username = :u');
            $stmt->execute([':u' => $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user && password_verify($password, $user['password'])) { // I use password verify since my passwords are hashed
                $_SESSION['user_id'] = (int)$user['user_id']; // setting session variables
                $_SESSION['username'] = $user['username'];
                $_SESSION['is_admin'] = (int)$user['is_admin'] === 1;
                $_SESSION['volunteer_id'] = $user['volunteer_id'] !== null ? (int)$user['volunteer_id'] : null;
                header('Location: index.php'); // redirect back to the home page
                exit;
            }
            $errors['auth'] = 'Invalid credentials.';
        } catch (Throwable $e) {
            $errors['auth'] = 'Login error. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>
<body>
<?php renderNavbar('login'); ?>

<main class="container my-5" style="max-width: 480px;">
    <h1 class="h3 mb-3">Sign in</h1>
    <?php if (!empty($errors['auth'])): ?>
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errors['auth'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
    <?php endif; ?>
    <form method="post">
        <div class="mb-3">
            <label for="username" class="form-label">Username</label>
            <input type="text" class="form-control" id="username" name="username" required>
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control" id="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Login</button>
    </form>
</main>

<?php renderFooter(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
