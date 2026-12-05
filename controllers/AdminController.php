<?php
declare(strict_types=1);

require_once __DIR__.'/../views/admin/applications.php';
require_once __DIR__.'/../views/admin/applications_view.php';
require_once __DIR__.'/../views/admin/users.php';
require_once __DIR__.'/../views/admin/assignments.php';
require_once __DIR__.'/../views/admin/proposals.php';
require_once __DIR__.'/../views/admin/progress.php';
require_once __DIR__.'/../views/admin/ethics.php';
require_once __DIR__.'/../views/admin/theses.php';
require_once __DIR__.'/../views/admin/examiners.php';
require_once __DIR__.'/../views/admin/vivas.php';
require_once __DIR__.'/../views/admin/corrections.php';
require_once __DIR__.'/../views/admin/completions.php';
require_once __DIR__.'/../views/admin/reports.php';
require_once __DIR__.'/../views/admin/reports_csv.php';
require_once __DIR__.'/../views/admin/outbox.php';
require_once __DIR__.'/../views/admin/audit.php';
require_once __DIR__.'/../views/admin/academic.php';
require_once __DIR__.'/../views/shared/dashboard.php';

function admin_page_modular(array $u,string $key): void {
    if ($key === 'applications') { render_admin_applications($u); return; }
    if ($key === 'applications/view') { render_admin_applications_view($u); return; }
    if ($key === 'users') { render_admin_users($u); return; }
    if ($key === 'assignments') { render_admin_assignments($u); return; }
    if ($key === 'proposals') { render_admin_proposals($u); return; }
    if ($key === 'progress') { render_admin_progress($u); return; }
    if ($key === 'ethics') { render_admin_ethics($u); return; }
    if ($key === 'theses') { render_admin_theses($u); return; }
    if ($key === 'examiners') { render_admin_examiners($u); return; }
    if ($key === 'vivas') { render_admin_vivas($u); return; }
    if ($key === 'corrections') { render_admin_corrections($u); return; }
    if ($key === 'completions') { render_admin_completions($u); return; }
    if ($key === 'reports') { render_admin_reports($u); return; }
    if ($key === 'reports.csv') { render_admin_reports_csv($u); return; }
    if ($key === 'outbox') { render_admin_outbox($u); return; }
    if ($key === 'audit') { render_admin_audit($u); return; }
    if ($key === 'academic') { render_admin_academic($u); return; }
    render_dashboard_home($u);
}
