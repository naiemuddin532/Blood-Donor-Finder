<?php
$roleName = ["donor" => "Donor", "recipient" => "Recipient", "staff" => "Hospital staff"];
foreach ($pendingList as $u) { ?>
  <tr>
    <td><b><?php echo e($u["name"]); ?></b><?php if ($u["hospital"]) { echo '<br><small class="muted">' . e($u["hospital"]) . '</small>'; } ?></td>
    <td><?php echo e($roleName[$u["role"]] ?? $u["role"]); ?></td>
    <td><?php echo e($u["area"] ?: "—"); ?></td>
    <td><div class="action-row">
      <button type="button" class="btn small" data-a="approve" data-id="<?php echo (int)$u["id"]; ?>">Approve</button>
      <button type="button" class="btn small light" data-a="reject" data-id="<?php echo (int)$u["id"]; ?>">Reject</button>
    </div></td>
  </tr>
<?php }
if (!$pendingList) { echo '<tr><td colspan="4" class="empty">No pending accounts.</td></tr>'; } ?>
