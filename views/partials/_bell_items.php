<?php

foreach ($items as $n) { ?>
  <div class="notif-item"><b><?php echo e($n["message"]); ?></b><small><?php echo e(time_ago($n["created_at"])); ?></small></div>
<?php }
if (!$items) { echo '<p class="muted">Nothing yet.</p>'; }
