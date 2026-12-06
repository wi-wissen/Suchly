<?php if (!empty($flashError)): ?>
    <div class="alert alert-error" role="alert"><?= e($flashError) ?></div>
<?php endif; ?>
<?php if (!empty($flashSuccess)): ?>
    <?php /* Success messages appear as a toast at the bottom right and disappear by themselves (CSS only). */ ?>
    <div class="toast" role="status"><?= e($flashSuccess) ?></div>
<?php endif; ?>
