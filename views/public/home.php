<?php

declare(strict_types=1);

use EasyHelp\Core\Url;
use EasyHelp\Core\View;
use EasyHelp\Helpers\Icon;
?>
<section class="home-hero">
    <div class="home-hero__visual">
        <img src="<?= View::escape(Url::to('/public/assets/images/homepage-service-hero.png')) ?>" alt="A mother with her newborn receives help from a civil-registration officer using a tablet at a public-service desk.">
    </div>
    <div class="home-hero__copy">
        <div class="eyebrow">Trusted records. Clear services. Controlled access.</div>
        <h1>One platform for civil registration services</h1>
        <p class="lede">EasyHelp connects birth and death registration, citizen records, certificates, public verification, agency checks, reporting, and accountable administration in one secure platform.</p>
        <div class="hero-actions">
            <a class="button" href="<?= View::escape(Url::to('/verify')) ?>">Verify a certificate</a>
            <a class="button button--secondary" href="<?= View::escape(Url::to('/certificate-request')) ?>">Request a certificate</a>
            <?php if ($authUser): ?>
                <a class="text-link" href="<?= View::escape(Url::to('/dashboard')) ?>">Open your dashboard →</a>
            <?php else: ?>
                <a class="text-link" href="<?= View::escape(Url::to('/login')) ?>">Staff and agency sign in →</a>
            <?php endif; ?>
        </div>
    </div>
    <aside class="hero-assurance" aria-label="Platform assurance">
        <p class="hero-assurance__label">Platform principles</p>
        <ul>
            <li><strong>Privacy-aware</strong><span>Limited public and agency disclosure</span></li>
            <li><strong>Permission-led</strong><span>Role and operational-scope controls</span></li>
            <li><strong>Auditable</strong><span>Tracked decisions and verification activity</span></li>
        </ul>
    </aside>
</section>

<section class="service-section" aria-labelledby="public-services">
    <div class="section-heading">
        <div><div class="eyebrow">Public services</div><h2 id="public-services">Start with what you need</h2></div>
        <p>No account is needed for these privacy-limited services.</p>
    </div>
    <div class="service-grid service-grid--public">
        <a class="service-card" href="<?= View::escape(Url::to('/verify')) ?>">
            <span class="service-card__icon" aria-hidden="true">✓</span>
            <span><strong>Verify a certificate</strong><small>Confirm the status of an issued birth or death certificate.</small></span>
            <span aria-hidden="true">→</span>
        </a>
        <a class="service-card" href="<?= View::escape(Url::to('/certificate-request')) ?>">
            <span class="service-card__icon" aria-hidden="true">＋</span>
            <span><strong>Request a certificate</strong><small>Submit a birth or death certificate request.</small></span>
            <span aria-hidden="true">→</span>
        </a>
        <a class="service-card" href="<?= View::escape(Url::to('/request-status')) ?>">
            <span class="service-card__icon" aria-hidden="true">⌕</span>
            <span><strong>Track a request</strong><small>Use your private tracking token to check request progress.</small></span>
            <span aria-hidden="true">→</span>
        </a>
    </div>
</section>

<section class="platform-section" aria-labelledby="platform-capabilities">
    <div class="section-heading">
        <div><div class="eyebrow">Complete platform</div><h2 id="platform-capabilities">Connected from notification to evidence</h2></div>
        <p>Each workspace exposes only the functions permitted for that user and assignment.</p>
    </div>
    <div class="capability-grid">
        <?php foreach ([
            ['Birth registration', 'Facility notification, district registration, national review, parent links, and approval history.', 'births'],
            ['Death registration', 'Cause and certification details, controlled review, and linked citizen status.', 'deaths'],
            ['Citizen registry', 'Scoped profiles, civil-record links, duplicate detection, and family relationships.', 'citizens'],
            ['Certificates', 'Secure issue, print, revoke, reissue, public verification, and request tracking.', 'certificates'],
            ['Agency & API verification', 'Purpose-bound agency checks and six scoped REST verification services.', 'agency'],
            ['Reports & governance', 'Privacy-aware statistics, corrections, notifications, audit evidence, and administration.', 'reports'],
        ] as [$name, $description, $key]): ?>
            <article class="capability-card">
                <?php $icon = ['births' => 'birth', 'deaths' => 'death', 'citizens' => 'citizens', 'certificates' => 'certificate', 'agency' => 'api', 'reports' => 'chart'][$key] ?? 'info'; ?>
                <span class="capability-card__number" aria-hidden="true"><?= Icon::render($icon) ?></span>
                <h3><?= View::escape($name) ?></h3>
                <p><?= View::escape($description) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="workflow-band" aria-labelledby="workflow-title">
    <div><div class="eyebrow">Registration lifecycle</div><h2 id="workflow-title">A controlled path from event to trusted record</h2></div>
    <ol class="workflow-steps">
        <li><span>1</span><strong>Notify</strong><small>Facility captures an event</small></li>
        <li><span>2</span><strong>Review</strong><small>District validates the record</small></li>
        <li><span>3</span><strong>Approve</strong><small>National decision is audited</small></li>
        <li><span>4</span><strong>Issue</strong><small>Certificate lifecycle begins</small></li>
        <li><span>5</span><strong>Verify</strong><small>Limited evidence is shared</small></li>
    </ol>
</section>

<section class="prototype-notice">
    <div><div class="eyebrow">Important notice</div><h2>Protecting your information</h2></div>
    <p>Access to citizen records is restricted to authorized users. Verification services disclose only the information needed for the requested service.</p>
</section>
