<?php
declare(strict_types=1);
require __DIR__ . '/components/navbar.php'; // navbar and footer components
require __DIR__ . '/components/footer.php';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CommunityLink — Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>
        .hero {
            background: linear-gradient(135deg, #f8f9fa 0%, #eef3ff 100%);
            padding: 4rem 0;
        }
    </style>
    </head>
<body>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
$isLoggedIn = !empty($_SESSION['user_id']);
$isAdmin = !empty($_SESSION['is_admin']);
$volunteerId = $_SESSION['volunteer_id'] ?? null;
renderNavbar('home');
?>

<header class="hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <h1 class="display-5 fw-semibold">Connect volunteers, organisations, and community events</h1>
                <p class="lead text-secondary mt-3">This web application for CommunityLink helps manage event planning, volunteering and partner recruitment management.</p>
                <div class="mt-4 d-flex gap-2">
                    <?php if (!$isLoggedIn): ?>
                        <a class="btn btn-primary btn-lg" href="volunteers/volunteer_registration_form.php">Become a volunteer</a>
                        <a class="btn btn-outline-secondary btn-lg" href="login.php">Login</a>
                    <?php else: ?>
                        <?php if ($isAdmin): ?>
                            <a class="btn btn-primary btn-lg" href="admin/index.php">Go to admin dashboard</a>
                        <?php elseif (!empty($volunteerId)): ?>
                            <a class="btn btn-primary btn-lg" href="volunteers/edit.php?id=<?= (int)$volunteerId ?>">Edit my profile</a>
                            <a class="btn btn-primary btn-lg" href="volunteers/my_events.php">My assigned events</a>
                        <?php endif; ?>
                    <?php endif; ?>
<!--                    <a class="btn btn-outline-primary btn-lg" href="events/index.php">Browse events</a>-->
                    <a class="btn btn-outline-secondary btn-lg" href="contact.php">Contact us</a>
                </div>
            </div>
            <div class="col-lg-5 mt-4 mt-lg-0">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">What you can do</h5>
                        <ul class="mb-0">
                            <li>Volunteers: sign up and join events</li>
                            <li>Organisations: partner with CommunityLink</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </header>

<main class="container my-5">
    <div class="row g-4">
<!--        <div class="col-md-6 col-lg-4">-->
<!--            <div class="card h-100 shadow-sm">-->
<!--                <div class="card-body">-->
<!--                    <h5 class="card-title">Events</h5>-->
<!--                    <p class="card-text">View upcoming events and explore details. Admins can add, edit, and manage signups.</p>-->
<!--                    <a href="#" class="btn btn-primary">View events</a>-->
<!--                </div>-->
<!--            </div>-->
<!--        </div>-->
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Volunteer</h5>
                    <p class="card-text">Register your interest to help at markets, workshops, festivals, and more.</p>
                    <a href="volunteers/volunteer_registration_form.php" class="btn btn-primary">Volunteer signup</a>
                </div>
            </div>
        </div>
      
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Admin</h5>
                    <p class="card-text">Manage users, events, volunteers, and contact messages.</p>
                    <?php if ($isAdmin): // this is a check to see if the user is an admin ?>
                        <a href="admin/index.php" class="btn btn-primary">Open dashboard</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline-secondary">Admin login</a>
                    <?php endif; ?>
                    
                </div>
            </div>
        </div>
    </div>
    </main>

<?php renderFooter(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>


