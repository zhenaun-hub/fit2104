<?php
declare(strict_types=1);
require_once __DIR__ . '/../components/navbar.php';
require_once __DIR__ . '/../components/footer.php';

$BASE = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
if ($BASE === '/') $BASE = '';
$ROOT = rtrim(dirname($BASE), '/\\');
if ($ROOT === '/') $ROOT = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thank you — CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>
<body>
<?php renderNavbar('volunteers'); ?>

<main class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-body text-center py-5">
                    <h1 class="h3 mb-3">Thank you!</h1>
                    <p class="lead mb-4">Your registration has been received, you will recieve your login details via email if your application is approved.</p>
                    
                    <div class="d-flex justify-content-center gap-2">
                        <a class="btn btn-primary" href="<?= e($ROOT) ?>/index.php">Back to Home</a>
                        <a class="btn btn-outline-secondary" href="<?= e($BASE) ?>/volunteer_registration_form.php">Register
                            another</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php renderFooter(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
</body>
</html>
