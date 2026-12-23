<?php
$labels = ["all" => "All", "donor" => "Donors", "recipient" => "Recipients", "staff" => "Staff", "pending" => "Pending"];
foreach ($labels as $key => $label) { ?>
  <button type="button" class="tab<?php echo $key === $filter ? " active" : ""; ?>" data-filter="<?php echo e($key); ?>"><?php echo e($label); ?><?php echo $key === "pending" ? " (" . (int)$counts["pending"] . ")" : ""; ?></button>
<?php }
