<?php

declare(strict_types=1);

use EasyHelp\Core\View;
?>
<section class="error-panel">
    <div class="eyebrow">Error 500</div>
    <h1>System error</h1>
    <p class="lede"><?= View::escape($message) ?></p>
</section>

