<?php
declare(strict_types=1);

require_once __DIR__.'/../views/hod/applications.php';
require_once __DIR__.'/../views/hod/ethics.php';
require_once __DIR__.'/../views/hod/readiness.php';
require_once __DIR__.'/../views/hod/examinations.php';
require_once __DIR__.'/../views/hod/corrections.php';
require_once __DIR__.'/../views/hod/completions.php';
require_once __DIR__.'/../views/hod/reports.php';
require_once __DIR__.'/../views/shared/dashboard.php';

function hod_page_modular(array $u,string $key): void {
    if ($key === 'applications') { render_hod_applications($u); return; }
    if ($key === 'ethics') { render_hod_ethics($u); return; }
    if ($key === 'readiness') { render_hod_readiness($u); return; }
    if ($key === 'examinations') { render_hod_examinations($u); return; }
    if ($key === 'corrections') { render_hod_corrections($u); return; }
    if ($key === 'completions') { render_hod_completions($u); return; }
    if ($key === 'reports') { render_hod_reports($u); return; }
    render_dashboard_home($u);
}
