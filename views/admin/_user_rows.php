<?php
$roleName = ["donor" => "Donor", "recipient" => "Recipient", "staff" => "Staff"];
$roleChip = ["donor" => "chip-blue", "recipient" => "chip-green", "staff" => "chip-medium"];
foreach ($users as $u) { $id = (int)$u["id"]; ?>
  <tr>
    <td><div class="user-cell"><div class="mini-av"><?php echo avatar_html($u); ?></div><div><b><?php echo e($u["name"]); ?></b><small><?php echo e($u["email"]); ?></small></div></div></td>
    <td><span class="chip <?php echo e($roleChip[$u["role"]]); ?>"><?php echo e($roleName[$u["role"]]); ?></span></td>
    <td><?php echo e($u["area"] ?: "—"); ?></td>
    <td><?php echo status_chip($u["status"]); ?></td>
    <td><div class="action-row">
      <?php if ($u["status"] === "pending") { ?>
        <button type="button" class="btn small" data-a="approve" data-id="<?php echo $id; ?>">Approve</button>
        <button type="button" class="btn small light" data-a="delete" data-id="<?php echo $id; ?>">Reject</button>
      <?php } else { ?>
        <?php if ($u["status"] === "blocked") { ?>
          <button type="button" class="btn small light" data-a="unblock" data-id="<?php echo $id; ?>">Unblock</button>
        <?php } else { ?>
          <button type="button" class="btn small light" data-a="block" data-id="<?php echo $id; ?>">Block</button>
        <?php } ?>
        <button type="button" class="btn small light" data-a="delete" data-id="<?php echo $id; ?>">Delete</button>
      <?php } ?>
    </div></td>
  </tr>
<?php }
if (!$users) { echo '<tr><td colspan="5" class="empty">No users found.</td></tr>'; } ?>
