<?php
declare(strict_types=1);

require_once __DIR__.'/../views/supervisor/students.php';
require_once __DIR__.'/../views/supervisor/proposals.php';
require_once __DIR__.'/../views/supervisor/progress.php';
require_once __DIR__.'/../views/supervisor/ethics.php';
require_once __DIR__.'/../views/supervisor/readiness.php';
require_once __DIR__.'/../views/supervisor/corrections.php';
require_once __DIR__.'/../views/shared/dashboard.php';

function supervisor_page_modular(array $u,string $key): void {
    if ($key === 'students') { render_supervisor_students($u); return; }
    if ($key === 'proposals') { render_supervisor_proposals($u); return; }
    if ($key === 'progress') { render_supervisor_progress($u); return; }
    if ($key === 'ethics') { render_supervisor_ethics($u); return; }
    if ($key === 'readiness') { render_supervisor_readiness($u); return; }
    if ($key === 'corrections') { render_supervisor_corrections($u); return; }
    render_dashboard_home($u);
}
