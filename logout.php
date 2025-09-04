<?php
declare(strict_types=1);

require __DIR__ . '/authentication.php';
logoutUser();

header('Location: login.php');
exit;


