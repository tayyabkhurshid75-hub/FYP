<?php
declare(strict_types=1);

require_once __DIR__ . '/DashboardController.php';
require_once __DIR__ . '/AdminController.php';
require_once __DIR__ . '/HodController.php';
require_once __DIR__ . '/SupervisorController.php';
require_once __DIR__ . '/ExaminerController.php';
require_once __DIR__ . '/StudentController.php';

require_once __DIR__ . '/../views/public/home.php';
require_once __DIR__ . '/../views/public/login.php';
require_once __DIR__ . '/../views/public/apply.php';
require_once __DIR__ . '/../views/public/application-success.php';


function handle_get(string $r): never
{
    // Public pages
    if ($r === '/') {
        render_public_home();
        exit;
    }

    if ($r === '/login') {
        render_public_login();
        exit;
    }

    if ($r === '/apply') {
        render_public_apply();
        exit;
    }

    if (str_starts_with($r, '/apply/success')) {
        render_public_application_success();
        exit;
    }

    // Logout
    if ($r === '/logout') {
        require_login();
        redirect('/');
    }

    // All dashboard pages require login
    $u = require_login();

    /*
     * Dashboard route
     *
     * Examples:
     * /dashboard/hod
     * /dashboard/hod/applications
     * /dashboard/admin
     * /dashboard/student
     * /dashboard/supervisor
     * /dashboard/examiner
     */

    $dashboardRoles = [
        '/dashboard/student'    => 'STUDENT',
        '/dashboard/supervisor' => 'SUPERVISOR',
        '/dashboard/examiner'   => 'EXAMINER',
        '/dashboard/admin'      => 'ADMINISTRATOR',
        '/dashboard/hod'       => 'HOD'
    ];

    foreach ($dashboardRoles as $basePath => $requiredRole) {

        if ($r === $basePath) {
            if ($u['role'] !== $requiredRole) {
                http_response_code(403);
                exit('403 Forbidden');
            }

            render_dashboard_home($u);
            exit;
        }

        if (str_starts_with($r, $basePath . '/')) {

            if ($u['role'] !== $requiredRole) {
                http_response_code(403);
                exit('403 Forbidden');
            }

            $sub = substr($r, strlen($basePath) + 1);

            if ($sub === '') {
                render_dashboard_home($u);
                exit;
            }

            if ($sub === 'notifications') {
                render_notifications_page($u);
                exit;
            }

            switch ($requiredRole) {

                case 'ADMINISTRATOR':
                    admin_page_modular($u, $sub);
                    exit;

                case 'STUDENT':
                    student_page_modular($u, $sub);
                    exit;

                case 'SUPERVISOR':
                    supervisor_page_modular($u, $sub);
                    exit;

                case 'EXAMINER':
                    examiner_page_modular($u, $sub);
                    exit;

                case 'HOD':
                    hod_page_modular($u, $sub);
                    exit;
            }
        }
    }

    // Nothing matched
    http_response_code(404);

    render_header('Not found');

    echo '
        <div class="card">
            <h1>404</h1>
            <p>Page not found.</p>
        </div>
    ';

    render_footer();

    exit;
}