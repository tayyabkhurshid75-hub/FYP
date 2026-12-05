<?php
declare(strict_types=1);

require_once __DIR__.'/../views/student/progress.php';
require_once __DIR__.'/../views/student/ethics.php';
require_once __DIR__.'/../views/student/thesis.php';
require_once __DIR__.'/../views/student/corrections.php';
require_once __DIR__.'/../views/student/academics.php';
require_once __DIR__.'/../views/shared/dashboard.php';

function student_page_modular(array $u,string $key): void {
    if ($key === 'progress') { render_student_progress($u); return; }
    if ($key === 'ethics') { render_student_ethics($u); return; }
    if ($key === 'thesis') { render_student_thesis($u); return; }
    if ($key === 'corrections') { render_student_corrections($u); return; }
    if ($key === 'academics') { render_student_academics($u); return; }
    render_dashboard_home($u);
}
