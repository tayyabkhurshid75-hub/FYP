<?php
declare(strict_types=1);
require_once __DIR__.'/config/config.php';
require_once __DIR__.'/config/database.php';
require_once __DIR__.'/includes/functions.php';
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/layout.php';
require_once __DIR__.'/controllers/ActionController.php';
require_once __DIR__.'/controllers/RouterController.php';
verify_csrf();
$route = base_route();
$method = $_SERVER['REQUEST_METHOD'];
try {
    if ($method === 'POST') { handle_post($route); }
    handle_get($route);
} catch (Throwable $e) {
    http_response_code(500);
    render_header('System error');
    echo '<div class="card"><h1>System error</h1><p>'.e($e->getMessage()).'</p><p class="muted">Check that MySQL is running and the pglms_full database is available.</p></div>';
    render_footer();
}
