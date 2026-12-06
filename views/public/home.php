<?php
declare(strict_types=1);

function render_public_home(?array $u = null): void
{
    render_header('Home');
    ?>
    <section class="hero hero-landing">
        <div class="hero-grid">
            <div class="hero-copy">
                <span class="hero-badge">POSTGRADUATE ACADEMIC OPERATIONS · M.PHIL. &amp; PH.D.</span>
                <h1>One lifecycle. <span class="hero-accent">One academic record.</span></h1>
                <p class="hero-lead">
                    A unified portal for M.Phil. and Ph.D. admissions, semester coursework,
                    6-month research milestones, ethics clearance, thesis examination,
                    viva defense, corrections, and degree completion.
                </p>

                <div class="actions hero-actions">
                    <a class="btn btn-lg" href="<?= BASE_PATH ?>/apply">Start an application</a>
                    <a class="btn btn-lg secondary" href="<?= BASE_PATH ?>/login">Sign in to portal</a>
                </div>

                <div class="hero-metrics">
                    <div class="hero-metric">
                        <strong>M.Phil. &amp; Ph.D.</strong>
                        <span>Full-time &amp; part-time tracks</span>
                    </div>
                    <div class="hero-metric">
                        <strong>5 Role Portals</strong>
                        <span>Student, Supervisor, Examiner, HOD, Admin</span>
                    </div>
                    <div class="hero-metric">
                        <strong>Full Audit Trail</strong>
                        <span>Versioned proposals, reports &amp; theses</span>
                    </div>
                </div>
            </div>

            <aside class="hero-panel" aria-label="Postgraduate lifecycle overview">
                <div class="hero-panel-head">
                    <span class="hero-panel-kicker">END-TO-END WORKFLOW</span>
                    <h2>From Intake to Graduation</h2>
                </div>

                <div class="hero-steps">
                    <div class="hero-step">
                        <span class="hero-step-num">01</span>
                        <div>
                            <strong>Admissions &amp; Merit</strong>
                            <p>Online application, proposal versions, supervisor consent, admission test &amp; HOD decision.</p>
                        </div>
                    </div>

                    <div class="hero-step">
                        <span class="hero-step-num">02</span>
                        <div>
                            <strong>Coursework, Milestones &amp; Ethics</strong>
                            <p>Semester course registration, GPA/CGPA transcript, 6-month progress reviews &amp; ethics approval.</p>
                        </div>
                    </div>

                    <div class="hero-step">
                        <span class="hero-step-num">03</span>
                        <div>
                            <strong>Thesis, Viva &amp; Completion</strong>
                            <p>Readiness certification, examiner reports, viva outcome, corrections &amp; archived record.</p>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </section>

    <section class="landing-section">
        <div class="landing-head">
            <span class="section-eyebrow">CORE CAPABILITIES</span>
            <h2>Built for every stage of postgraduate research</h2>
            <p class="muted">
                Structured approvals and transparent status tracking across academics and research.
            </p>
        </div>

        <div class="grid feature-grid">
            <article class="card feature-card">
                <div class="feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="8" y1="13" x2="16" y2="13"/>
                        <line x1="8" y1="17" x2="13" y2="17"/>
                    </svg>
                </div>
                <h3>Admissions &amp; Proposals</h3>
                <p>
                    Public intake with proposal versioning, supervisor consent, examiner
                    proposal review, admission tests, and seat-based merit lists.
                </p>
            </article>

            <article class="card feature-card">
                <div class="feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                    </svg>
                </div>
                <h3>Coursework &amp; Transcript</h3>
                <p>
                    Programme-mapped core and elective courses, semester registration,
                    marks entry, letter grading, and automatic GPA/CGPA calculation.
                </p>
            </article>

            <article class="card feature-card">
                <div class="feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <polyline points="12 6 12 12 16 14"/>
                    </svg>
                </div>
                <h3>Milestones &amp; Ethics</h3>
                <p>
                    Automated 6-month progress milestone schedules with versioned reports
                    and a 4-stage ethics workflow from student declaration to HOD confirmation.
                </p>
            </article>

            <article class="card feature-card">
                <div class="feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        <polyline points="9 12 11 14 15 10"/>
                    </svg>
                </div>
                <h3>Thesis, Viva &amp; Graduation</h3>
                <p>
                    Readiness certification, SHA-256 versioned thesis submission, examiner
                    reports, viva scheduling, post-viva corrections, and final archival.
                </p>
            </article>
        </div>
    </section>

    <section class="landing-section">
        <div class="card role-showcase">
            <div class="landing-head landing-head-inline">
                <div>
                    <span class="section-eyebrow">ROLE-BASED PORTALS</span>
                    <h2>Dedicated workspaces for every stakeholder</h2>
                </div>
                <a class="btn secondary" href="<?= BASE_PATH ?>/login">Open your dashboard</a>
            </div>

            <div class="role-grid">
                <div class="role-tile">
                    <span class="role-pill">STUDENT</span>
                    <p>Register courses, view GPA/CGPA, submit milestones, ethics, thesis &amp; corrections.</p>
                </div>
                <div class="role-tile">
                    <span class="role-pill">SUPERVISOR</span>
                    <p>Give consent, review 6-month progress, recommend ethics &amp; certify thesis readiness.</p>
                </div>
                <div class="role-tile">
                    <span class="role-pill">EXAMINER</span>
                    <p>Evaluate proposals, submit thesis reports, viva recommendations &amp; correction checks.</p>
                </div>
                <div class="role-tile">
                    <span class="role-pill">ADMINISTRATOR</span>
                    <p>Manage semesters, courses, merit lists, assignments, vivas, graduations &amp; audit logs.</p>
                </div>
                <div class="role-tile">
                    <span class="role-pill">HOD</span>
                    <p>Approve admissions, ethics, readiness, examiners, viva outcomes &amp; degree completions.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-section">
        <div class="cta-banner">
            <div>
                <h2>Ready to begin your postgraduate journey?</h2>
                <p>
                    Submit a new M.Phil. or Ph.D. application online or sign in to access your department dashboard.
                </p>
            </div>
            <div class="actions">
                <a class="btn btn-lg" href="<?= BASE_PATH ?>/apply">Apply now</a>
                <a class="btn btn-lg cta-secondary" href="<?= BASE_PATH ?>/login">Sign in</a>
            </div>
        </div>
    </section>
    <?php
    render_footer();
}
