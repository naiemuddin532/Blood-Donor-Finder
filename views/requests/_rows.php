<?php
foreach ($rows as $r) {
  $donorText = "—"; $action = "";
  $btn = function ($act, $label, $class) use ($r) {
      return '<button type="button" class="btn small ' . $class . '" data-action="' . $act . '" data-id="' . (int)$r["id"] . '">' . $label . '</button>';
  };
  if ($r["status"] === "open") {
      $donorText = "Waiting for a donor";
      $action = $btn("cancel", "Cancel", "light");
  } elseif ($r["status"] === "accepted") {

      $donorText = $r["donor_name"] ? "<b>" . e($r["donor_name"]) . "</b> · " . e($r["donor_phone"]) : "Donor removed";
      $action = $btn("fulfill", "Mark fulfilled", "");
  } elseif ($r["status"] === "fulfilled") {
      $donorText = $r["donor_name"] ? e($r["donor_name"]) : "Donor removed";
      $action = $r["rating"] ? '<span class="muted">Rated ' . (int)$r["rating"] . ' &#9733;</span>' : $btn("rate", "Rate donor", "light");
  } elseif ($r["status"] === "expired") {
      $donorText = "No donor accepted";
      $action = $btn("repost", "Repost", "light");
  }
?>
  <tr>
    <td><b><?php echo e($r["blood_group"]); ?> · <?php echo (int)$r["units"]; ?> unit<?php echo $r["units"] > 1 ? "s" : ""; ?></b></td>
    <td><?php echo e($r["hospital"]); ?>, <?php echo e($r["area"]); ?></td>
    <td><?php echo urgency_chip($r["urgency"]); ?></td>
    <td><?php echo status_chip($r["status"]); ?></td>
    <td><?php echo $donorText; ?></td>
    <td><?php echo $action; ?></td>
  </tr>
<?php }
if (!$rows) { echo '<tr><td colspan="6" class="empty">No requests here.</td></tr>'; }
