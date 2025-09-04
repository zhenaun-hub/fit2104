<?php
declare(strict_types=1);

require __DIR__ . '/../authentication.php';
require __DIR__ . '/../components/navbar.php';
require __DIR__ . '/../components/footer.php';
// basic admin page, just has links to various admin utilities
$user = requireAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard — CommunityLink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>
<body>
<?php renderNavbar('admin'); ?>

<main class="container my-5">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 m-0">Admin dashboard</h1>
        <a href="../index.php" class="btn btn-outline-secondary">Back to Home</a>
    </div>

    <div class="row g-4">
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Events</h5>
                    <p class="card-text">Manage events.</p>
                    <a href="../events/index.php" class="btn btn-primary">Open</a>
                </div>
            </div>
        </div><div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Users</h5>
                    <p class="card-text">Manage application users and permissions.</p>
                    <a href="users/index.php" class="btn btn-primary">Open</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Organisations</h5>
                    <p class="card-text">Manage partner organisations.</p>
                    <a href="../organisations/index.php" class="btn btn-primary">Open</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Volunteers</h5>
                    <p class="card-text">Manage volunteers and their profiles.</p>
                    <a href="../volunteers/index.php" class="btn btn-primary">Open</a>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Contact messages</h5>
                    <p class="card-text">View and manage enquiries from the public.</p>
                    <a href="../contact_list.php" class="btn btn-primary">Open</a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php renderFooter(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>


