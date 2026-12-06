<?php
declare(strict_types=1);

function render_public_apply(?array $u = null): void
{
    render_header('Apply');
    page_title('Postgraduate application', 'M.Phil. and Ph.D. · Full-time or Part-time');
    ?>
    <div class="card form-card">
        <form method="post" data-disable>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="submit_application">

            <div class="form-grid">
                <div class="field">
                    <label>Applicant name *</label>
                    <input name="applicantName" required>
                </div>

                <div class="field">
                    <label>Email *</label>
                    <input type="email" name="applicantEmail" required>
                </div>

                <div class="field">
                    <label>Phone</label>
                    <input name="applicantPhone">
                </div>

                <div class="field">
                    <label>Research area</label>
                    <input name="researchArea">
                </div>

                <div class="field">
                    <label>Programme *</label>
                    <select name="programType" required>
                        <option value="MPHIL">M.Phil.</option>
                        <option value="PHD">Ph.D.</option>
                    </select>
                </div>

                <div class="field">
                    <label>Study mode *</label>
                    <select name="studyMode" required>
                        <option value="FULL_TIME">Full-time</option>
                        <option value="PART_TIME">Part-time</option>
                    </select>
                </div>

                <div class="field full">
                    <label>Proposal title *</label>
                    <input name="proposalTitle" required>
                </div>

                <div class="field full">
                    <label>Proposal abstract *</label>
                    <textarea name="proposalAbstract" required></textarea>
                </div>

                <div class="field full">
                    <label>Statement of purpose</label>
                    <textarea name="statementOfPurpose"></textarea>
                </div>
            </div>

            <button class="btn" type="submit">Submit application</button>
        </form>
    </div>
    <?php
    render_footer();
}
