<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="app-base" content="<?php echo e(base_path()); ?>">
  <title><?php echo e($title); ?></title>
  <link rel="stylesheet" href="<?php echo e(asset("css/style.css")); ?>">
</head>
<body class="<?php echo e($bodyClass); ?>">
<?php if ($showNavbar && $user) { include ROOT . "/views/partials/_navbar.php"; } ?>
