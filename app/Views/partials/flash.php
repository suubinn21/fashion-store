<?php

use App\Core\Session;

$flashes = Session::pullAllFlash();
foreach (['success' => 'alert-success', 'error' => 'alert-error', 'info' => 'alert-info'] as $type => $cls):
    if (!empty($flashes[$type])): ?>
        <div class="alert <?= $cls ?>" role="alert">
            <span><?= e($flashes[$type]) ?></span>
        </div>
    <?php endif;
endforeach;
