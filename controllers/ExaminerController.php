<?php
declare(strict_types=1);

require_once __DIR__.'/../views/examiner/proposals.php';
require_once __DIR__.'/../views/examiner/theses.php';
require_once __DIR__.'/../views/examiner/vivas.php';
require_once __DIR__.'/../views/examiner/corrections.php';
require_once __DIR__.'/../views/shared/dashboard.php';

function examiner_page_modular(array $u,string $key): void {
    if ($key === 'proposals') { render_examiner_proposals($u); return; }
    if ($key === 'theses') { render_examiner_theses($u); return; }
    if ($key === 'vivas') { render_examiner_vivas($u); return; }
    if ($key === 'corrections') { render_examiner_corrections($u); return; }
    render_dashboard_home($u);
}
