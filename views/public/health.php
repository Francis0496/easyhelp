<?php

declare(strict_types=1);

use EasyHelp\Core\View;
?>
<section class="hero">
    <div class="eyebrow">Phase 1 foundation</div>
    <h1>System health</h1>
    <p class="lede">
        This page confirms that the EasyHelp PHP foundation is running and reports whether
        the local services required by later phases are ready.
    </p>
</section>

<?php if (!$database['connected']): ?>
    <div class="notice" role="status">
        The web application is running, but the database is not ready. This is expected before
        the Phase 2 schema is installed.
    </div>
<?php endif; ?>

<div class="grid">
    <section class="card" aria-labelledby="runtime-heading">
        <h2 id="runtime-heading">Application runtime</h2>
        <dl class="status-list">
            <div class="status-row">
                <dt>Application</dt>
                <dd><?= View::escape($appName) ?></dd>
            </div>
            <div class="status-row">
                <dt>Environment</dt>
                <dd><?= View::escape($environment) ?></dd>
            </div>
            <div class="status-row">
                <dt>PHP</dt>
                <dd><?= View::escape($phpVersion) ?></dd>
            </div>
            <div class="status-row">
                <dt>Foundation</dt>
                <dd><span class="badge badge--ok">Operational</span></dd>
            </div>
        </dl>
    </section>

    <section class="card" aria-labelledby="database-heading">
        <h2 id="database-heading">Database service</h2>
        <dl class="status-list">
            <div class="status-row">
                <dt>Connection</dt>
                <dd>
                    <span class="badge <?= $database['connected'] ? 'badge--ok' : 'badge--warn' ?>">
                        <?= $database['connected'] ? 'Connected' : 'Not ready' ?>
                    </span>
                </dd>
            </div>
            <div class="status-row">
                <dt>Server version</dt>
                <dd><?= View::escape($database['server_version'] ?? 'Unavailable') ?></dd>
            </div>
            <div class="status-row">
                <dt>Message</dt>
                <dd><?= View::escape($database['message']) ?></dd>
            </div>
        </dl>
    </section>

    <section class="card" aria-labelledby="extensions-heading">
        <h2 id="extensions-heading">Required PHP extensions</h2>
        <dl class="status-list">
            <?php foreach ($extensions as $extension => $loaded): ?>
                <div class="status-row">
                    <dt><?= View::escape($extension) ?></dt>
                    <dd>
                        <span class="badge <?= $loaded ? 'badge--ok' : 'badge--warn' ?>">
                            <?= $loaded ? 'Loaded' : 'Missing' ?>
                        </span>
                    </dd>
                </div>
            <?php endforeach; ?>
        </dl>
    </section>

    <section class="card" aria-labelledby="next-heading">
        <h2 id="next-heading">Foundation boundaries</h2>
        <p>
            No civil registration modules or database tables are included yet. Those capabilities
            will be introduced only in their approved phases.
        </p>
    </section>
</div>

