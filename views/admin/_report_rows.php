<?php
foreach ($reports as $r) { $id = (int)$r["id"]; $sel = ($selected && $selected["id"] == $r["id"]); ?>
  <tr class="report-row<?php echo $sel ? " selected" : ""; ?>" data-id="<?php echo $id; ?>">
    <td data-id="<?php echo $id; ?>"><b data-id="<?php echo $id; ?>">Report #<?php echo $id; ?>: <?php echo e($r["reported_name"]); ?></b></td>
    <td data-id="<?php echo $id; ?>"><?php echo e($r["by_name"]); ?></td>
    <td data-id="<?php echo $id; ?>"><?php echo status_chip($r["status"]); ?></td>
  </tr>
<?php }
if (!$reports) { echo '<tr><td colspan="3" class="empty">No reports.</td></tr>'; } ?>
