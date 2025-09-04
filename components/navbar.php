<?php
declare(strict_types=1);

function app_base(): string // this is for the base url of the app
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    $parts = explode('/', trim($script, '/'));
    return count($parts) > 1 ? '/' . $parts[0] : '';
}



function renderNavbar(string $active = ''): void
{
    $APP_BASE = app_base();

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $isLoggedIn = !empty($_SESSION['user_id']);
    $username = $_SESSION['username'] ?? '';
    $isAdmin = !empty($_SESSION['is_admin']);
    $volunteerId = $_SESSION['volunteer_id'] ?? null;

    $active = strtolower($active); // this is for tracking the active page
    $homeActive = $active === 'home' ? ' active' : '';
    $eventsActive = $active === 'events' ? ' active' : '';
    $volunteerActive = $active === 'volunteer' ? ' active' : '';
    $organisationActive = $active === 'organisation' ? ' active' : '';
    $loginActive = $active === 'login' ? ' active' : '';
    $contactActive = $active === 'contact' ? ' active' : '';
    $adminActive = $active === 'admin' ? ' active' : '';

    $adminLink = '';
    if ($isAdmin) {
        $adminLink = '<li class="nav-item"><a class="nav-link' . $adminActive . '" href="' . $APP_BASE . '/admin/index.php">Admin</a></li>';
    }

    if ($isLoggedIn) {
        $safeUser = htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $authLinks = '<li class="nav-item"><span class="nav-link disabled">' . $safeUser . '</span></li>' .
                     '<li class="nav-item"><a class="nav-link" href="' . $APP_BASE . '/logout.php">Logout</a></li>';
    } else {
        $authLinks = '<li class="nav-item"><a class="nav-link' . $loginActive . '" href="' . $APP_BASE . '/login.php">Login</a></li>';
    }

    echo <<<HTML
<nav class="navbar navbar-expand-lg bg-body-tertiary">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="{$APP_BASE}/index.php">CommunityLink</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link{$homeActive}" href="{$APP_BASE}/index.php">Home</a></li>
        <!-- <li class="nav-item"><a class="nav-link{$eventsActive}" href="#">Events</a></li> -->
        <li class="nav-item"><a class="nav-link{$volunteerActive}" href="{$APP_BASE}/volunteers/volunteer_registration_form.php">Volunteer signup</a></li>
        <!-- <li class="nav-item"><a class="nav-link{$organisationActive}" href="{$APP_BASE}/organisation_registration_form.php">Organisation signup</a></li>  not sure if we still need this?-->
        <li class="nav-item"><a class="nav-link{$contactActive}" href="{$APP_BASE}/contact.php">Contact</a></li>
        {$adminLink}
        {$authLinks}
      </ul>
    </div>
  </div>
</nav>
HTML;
}


