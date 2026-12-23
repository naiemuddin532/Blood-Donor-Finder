<?php
foreach ($tabs as $name => $n) { ?>
  <button type="button" class="tab<?php echo $name === $filter ? " active" : ""; ?>" data-filter="<?php echo e($name); ?>"><?php echo e(ucfirst($name)); ?> (<?php echo (int)$n; ?>)</button>
<?php }
