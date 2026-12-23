<?php if ($flash && $showNavbar) { ?>
  <div id="flash" data-type="<?php echo e($flash["type"]); ?>" style="display:none"><?php echo e($flash["text"]); ?></div>
<?php } ?>
<?php foreach ($scripts as $s) { ?>
  <script src="<?php echo e(asset("js/" . $s)); ?>"></script>
<?php } ?>
</body>
</html>
