<?php
declare(strict_types=1);

function app_base(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    $parts = explode('/', trim($script, '/'));
    // If URL looks like /Lab02_Group11/anything, base is "/Lab02_Group11"
    return count($parts) > 1 ? '/' . $parts[0] : '';
}



function renderNavbar(string $active = ''): void
{
    $APP_BASE = app_base();

    $active = strtolower($active); // this is for tracking the active page
    $homeActive = $active === 'home' ? ' active' : '';
    $eventsActive = $active === 'events' ? ' active' : '';
    $volunteerActive = $active === 'volunteer' ? ' active' : '';
    $organisationActive = $active === 'organisation' ? ' active' : '';
    $loginActive = $active === 'login' ? ' active' : '';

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
        <li class="nav-item"><a class="nav-link{$eventsActive}" href="#">Events</a></li>
        <li class="nav-item"><a class="nav-link{$volunteerActive}" href="{$APP_BASE}/volunteers/volunteer_registration_form.php">Volunteer signup</a></li>
        <li class="nav-item"><a class="nav-link{$organisationActive}" href="{$APP_BASE}/organisation_registration_form.php">Organisation signup</a></li>
        <li class="nav-item"><a class="nav-link{$loginActive}" href="{$APP_BASE}/login.php">Admin login</a></li>
      </ul>
    </div>
  </div>
</nav>
HTML;
}


