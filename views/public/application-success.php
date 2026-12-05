<?php
declare(strict_types=1);
function render_public_application_success(array $u=null): void {
render_header('Application submitted');page_title('Application submitted');echo '<div class="card"><h2>Thank you.</h2><p>Your application reference is <strong>'.e($_GET['ref']??'').'</strong>.</p><p class="muted">Keep this reference for department correspondence.</p><a class="btn" href="'.BASE_PATH.'/">Return home</a></div>';render_footer();
}
