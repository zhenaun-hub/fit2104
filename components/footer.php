<?php
declare(strict_types=1);

function renderFooter(): void
{
    $year = date('Y');
    echo <<<HTML
<footer class="border-top py-4 mt-5">
    <div class="container small text-secondary d-flex justify-content-between">
        <span>&copy; {$year} CommunityLink</span>
       
    </div>
</footer>
HTML;
}


