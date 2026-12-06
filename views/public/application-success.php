<?php
declare(strict_types=1);

function render_public_application_success(?array $u = null): void
{
    render_header('Application submitted');
    page_title('Application submitted');

    echo '<div class="card">';
    echo '<h2>Thank you.</h2>';
    echo '<p>Your application reference is <strong>' . e($_GET['ref'] ?? '') . '</strong>.</p>';
    echo '<p class="muted">Keep this reference for department correspondence.</p>';
    echo '<a class="btn" href="' . BASE_PATH . '/">Return home</a>';
    echo '</div>';

    render_footer();
}
