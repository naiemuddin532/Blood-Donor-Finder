<?php
if (!$selected) { echo '<p class="empty">No reports.</p>'; return; }
$id = (int)$selected["id"];
$doneText = ["blocked" => "user blocked", "warned" => "warning sent", "dismissed" => "dismissed"]; ?>
<h3>Report #<?php echo $id; ?> <?php echo status_chip($selected["status"]); ?></h3>
<b><?php echo e($selected["reported_name"]); ?></b>
<p class="muted">Reported by <?php echo e($selected["by_name"]); ?> · <?php echo e(time_ago($selected["created_at"])); ?></p>
<div class="reason-box">&ldquo;<?php echo e($selected["reason"]); ?>&rdquo;</div>
<?php if ($selected["status"] === "open") { ?>
  <div class="action-row">
    <button type="button" class="btn" data-a="block" data-id="<?php echo $id; ?>">Block user</button>
    <button type="button" class="btn light" data-a="warn" data-id="<?php echo $id; ?>">Send warning</button>
    <button type="button" class="btn light" data-a="dismiss" data-id="<?php echo $id; ?>">Dismiss</button>
  </div>
<?php } else { ?>
  <p class="muted">Resolved: <?php echo e($doneText[$selected["status"]] ?? $selected["status"]); ?></p>
<?php } ?>
