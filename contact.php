<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/components/navbar.php';
require __DIR__ . '/components/footer.php';

function sanitize(string $value): string { // this is a helper function to sanitize the input values, (again for security reasons)
    return trim($value);
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? ''); // this is sanitized because it will be used in a SQL query (i am not a big fan of sqli attacks)
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $message = sanitize($_POST['message'] ?? '');

    if ($name === '') { $errors['name'] = 'Name is required'; }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors['email'] = 'Valid email is required'; }
    if ($message === '') { $errors['message'] = 'Message is required'; }

    if (!$errors) {
        try {
            $pdo = getPdoConnection();
            $pdo->beginTransaction();

            $insert = $pdo->prepare('INSERT INTO contact_messages (full_name, email, phone, message) VALUES (:name, :email, :phone, :message)');
            $insert->execute([
                ':name' => $name,
                ':email' => $email,
                ':phone' => $phone !== '' ? $phone : null,
                ':message' => $message,
            ]);

            $formatted = "Contact enquiry\n\n" .
                "Name: {$name}\n" .
                "Email: {$email}\n" .
                "Phone: " . ($phone !== '' ? $phone : 'N/A') . "\n\n" .
                "Message:\n{$message}\n";

            // Send email (this is just a placeholder for the email sending function, since we aren't in this assignment)
            @mail('amy.tan@communitylink.com', 'New Contact Enquiry', $formatted, 'From: noreply@communitylink.com');

            $pdo->commit();
            $success = true;
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors['fatal'] = 'Sorry, something went wrong while submitting your message. Please try again later.';
        }
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contact Us — CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    </head>
<body>
<?php renderNavbar('contact'); ?>

<main class="container my-5" style="max-width: 760px;">
    <h1 class="mb-4">Contact Us</h1>

    <?php if (!empty($errors['fatal'])): ?>
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errors['fatal'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success" role="alert">Thanks for your message! We'll be in touch shortly.</div>
    <?php endif; ?>

    <form method="post" novalidate>
        <div class="mb-3">
            <label for="name" class="form-label">Name</label>
            <input type="text" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" id="name" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
            <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div><?php endif; ?>
        </div>
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
            <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div><?php endif; ?>
        </div>
        <div class="mb-3">
            <label for="phone" class="form-label">Phone (optional)</label>
            <input type="tel" class="form-control" id="phone" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        </div>
        <div class="mb-3">
            <label for="message" class="form-label">Message</label>
            <textarea class="form-control<?= isset($errors['message']) ? ' is-invalid' : '' ?>" id="message" name="message" rows="5" required><?= htmlspecialchars($_POST['message'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
            <?php if (isset($errors['message'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div><?php endif; ?>
        </div>
        <button type="submit" class="btn btn-primary">Send message</button>
    </form>
    </main>

<?php renderFooter(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>


