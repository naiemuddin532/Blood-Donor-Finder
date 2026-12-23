<?php
foreach ($donors as $d) {
  $eligible   = is_eligible($d["last_donated"]);
  $canRequest = $d["available"] && $eligible;
?>
  <div class="card donor-card">
    <div class="donor-top">
      <div class="blood-badge"><?php echo e($d["blood_group"]); ?></div>
      <div><b><?php echo e($d["name"]); ?></b><small>&#128205; <?php echo e($d["area"]); ?>, Dhaka</small></div>
    </div>
    <div class="chips">
      <?php echo $d["available"] ? '<span class="chip chip-green">Available</span>' : '<span class="chip chip-grey">Unavailable</span>'; ?>
      <?php echo $eligible ? '<span class="chip chip-blue">Eligible</span>' : '<span class="chip chip-medium">Not eligible yet</span>'; ?>
    </div>
    <p class="last">Last donated: <?php echo e(last_donated_text($d["last_donated"])); ?></p>
    <div class="donor-bottom">
      <span>&#128274; Phone after accept</span>
      <span>
        <button type="button" class="link-btn" data-report="<?php echo (int)$d["id"]; ?>" data-name="<?php echo e($d["name"]); ?>">Report</button>
        <button type="button" class="btn small" data-id="<?php echo (int)$d["id"]; ?>" data-name="<?php echo e($d["name"]); ?>" data-group="<?php echo e($d["blood_group"]); ?>" data-area="<?php echo e($d["area"]); ?>"<?php echo $canRequest ? "" : " disabled"; ?>>Request Blood</button>
      </span>
    </div>
  </div>
<?php }
if (!$donors) { echo '<p class="empty">No donors found. Try another area, or post an area-wide request.</p>'; }
