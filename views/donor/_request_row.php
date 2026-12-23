<div class="list-row">
  <div class="blood-badge"><?php echo e($r["blood_group"]); ?></div>
  <div class="grow">
    <b><?php echo e($r["hospital"] . " (" . $r["area"] . ")"); ?></b>
    <small><?php echo (int)$r["units"]; ?> unit(s), needed by <?php echo e(date("d M, h:i A", strtotime($r["needed_by"]))); ?></small>
  </div>
  <span class="chip chip-<?php echo e($r["urgency"]); ?>"><?php echo e(ucfirst($r["urgency"])); ?></span>
  <span class="chip chip-blue"><?php echo $r["target_donor_id"] ? "Direct to you" : "Area-wide"; ?></span>
  <button type="button" class="btn small request-btn" data-action="accept" data-id="<?php echo (int)$r["id"]; ?>">Accept</button>
  <button type="button" class="btn light small request-btn" data-action="decline" data-id="<?php echo (int)$r["id"]; ?>">Decline</button>
</div>
