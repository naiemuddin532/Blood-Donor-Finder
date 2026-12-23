<?php
$audienceName = ["all" => "All users", "donor" => "Donors", "recipient" => "Recipients", "staff" => "Hospital staff"];
foreach ($notices as $n) { ?>
  <div class="list-row">
    <div class="grow"><b><?php echo e($n["title"]); ?></b><small><?php echo e($n["message"]); ?> · <?php echo e(time_ago($n["created_at"])); ?></small></div>
    <span class="chip chip-blue"><?php echo e($audienceName[$n["audience"]]); ?></span>
    <button type="button" class="btn small light" data-id="<?php echo (int)$n["id"]; ?>">Delete</button>
  </div>
<?php }
if (!$notices) { echo '<p class="empty">No notices yet.</p>'; } ?>
