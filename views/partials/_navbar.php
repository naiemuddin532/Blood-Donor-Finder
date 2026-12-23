<?php

$MENU = [
    "recipient" => [["Dashboard", "recipient/dashboard", []], ["Find Donors", "recipient/findDonors", ["request/create"]], ["My Requests", "request/mine", []], ["Profile", "profile/show", []]],
    "donor"     => [["Dashboard", "donor/dashboard", []], ["Blood Requests", "donor/requests", []], ["Donation History", "donor/history", []], ["Profile", "profile/show", []]],
    "staff"     => [["Dashboard", "hospital/dashboard", []], ["Profile", "profile/show", []]],
    "admin"     => [["Overview", "admin/dashboard", []], ["Users", "admin/users", []], ["Reports", "admin/reports", []], ["Notices", "admin/notices", []], ["Analytics", "admin/analytics", []], ["Profile", "profile/show", []]],
];
?>
<header class="topbar">
  <a class="brand" href="<?php echo e(url(home_page($user["role"]))); ?>"><span class="brand-icon">&#129656;</span>Blood Donor Finder</a>
  <nav class="nav-links">
    <?php foreach ($MENU[$user["role"]] as $m) {
      if (!page_exists($m[1])) { continue; }
      $active = ($route == $m[1] || in_array($route, $m[2]));
    ?>
      <a href="<?php echo e(url($m[1])); ?>"<?php echo $active ? ' class="active"' : ""; ?>><?php echo e($m[0]); ?></a>
    <?php } ?>
  </nav>
  <div class="nav-right">
    <div class="bell-wrap">
      <button class="bell" id="bellBtn" type="button">&#128276;<i id="bellBadge"<?php echo $bellUnread > 0 ? "" : ' style="display:none"'; ?>><?php echo (int)$bellUnread; ?></i></button>
      <div class="notif-panel" id="notifPanel">
        <h4>Notifications</h4>
        <div id="bellItems"><?php include ROOT . "/views/partials/_bell_items.php"; ?></div>
      </div>
    </div>
    <a class="avatar" id="navAvatar" href="<?php echo e(url("profile/show")); ?>" title="My profile"><?php echo avatar_html($user); ?></a>
    <a class="logout" href="<?php echo e(url("auth/logout")); ?>">Logout</a>
  </div>
</header>
