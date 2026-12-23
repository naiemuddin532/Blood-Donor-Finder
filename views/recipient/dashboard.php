<?php ?>
<div class="page">
  <div class="page-head">
    <div>
      <h1>Welcome back, <?php echo e(explode(" ", $user["name"])[0]); ?></h1>
      <p>Find donors fast and track your blood requests.</p>
    </div>
    <a href="<?php echo e(url("request/create")); ?>" class="btn">&#128276; Post blood request</a>
  </div>

  <div class="kpi-grid">
    <div class="card kpi"><span>Active requests</span><b><?php echo $count["open"] + $count["accepted"]; ?></b><small><?php echo $count["open"]; ?> open · <?php echo $count["accepted"]; ?> accepted</small></div>
    <div class="card kpi"><span>Accepted</span><b><?php echo $count["accepted"]; ?></b><small>Donor on the way</small></div>
    <div class="card kpi"><span>Fulfilled</span><b><?php echo $count["fulfilled"]; ?></b><small>All time</small></div>
    <div class="card kpi"><span>Expired</span><b><?php echo $count["expired"]; ?></b><small>Not answered in time</small></div>
  </div>

  <?php foreach ($notices as $n) { ?>
    <div class="card" style="border-left:4px solid #c8102e">
      <b>&#128226; <?php echo e($n["title"]); ?></b>
      <p class="muted" style="margin:4px 0 0"><?php echo e($n["message"]); ?> · <?php echo e(time_ago($n["created_at"])); ?></p>
    </div>
  <?php } ?>

  <div class="dash-grid">
    <div>
      <div class="quick-grid">
        <div class="card quick-card">
          <div class="icon">&#128269;</div>
          <h3>Find a donor</h3>
          <p>Search available donors by blood group and area.</p>
          <a href="<?php echo e(url("recipient/findDonors")); ?>" class="btn small">Search now</a>
        </div>
        <div class="card quick-card">
          <div class="icon">&#128276;</div>
          <h3>Post a request</h3>
          <p>Alert all matching donors and blood banks nearby.</p>
          <a href="<?php echo e(url("request/create")); ?>" class="btn small">Post request</a>
        </div>
      </div>

      <div class="card">
        <div class="card-title"><h3>Recent requests</h3><a href="<?php echo e(url("request/mine")); ?>">View all</a></div>
        <div id="recentList">
          <?php foreach ($recent as $r) { ?>
            <div class="list-row">
              <div class="blood-badge"><?php echo e($r["blood_group"]); ?></div>
              <div class="grow">
                <b><?php echo e($r["blood_group"]); ?> · <?php echo (int)$r["units"]; ?> unit<?php echo $r["units"] > 1 ? "s" : ""; ?> · <?php echo e($r["hospital"]); ?></b>
                <small><?php echo ($r["status"] === "accepted" && $r["donor_name"]) ? "Accepted by " . e($r["donor_name"]) : e(needed_text($r)); ?></small>
              </div>
              <div class="chips"><?php echo urgency_chip($r["urgency"]) . status_chip($r["status"]); ?></div>
            </div>
          <?php } ?>
          <?php if (!$recent) { echo '<p class="empty">No requests yet. Post your first request.</p>'; } ?>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-title">
        <h3>Notifications</h3>
        <?php if ($unread > 0) { echo '<span class="chip chip-high">' . (int)$unread . ' new</span>'; } ?>
      </div>
      <div id="notifList">
        <?php foreach ($notifs as $n) { ?>
          <div class="list-row"><div class="grow"><b><?php echo e($n["message"]); ?></b><small><?php echo e(time_ago($n["created_at"])); ?></small></div></div>
        <?php } ?>
        <?php if (!$notifs) { echo '<p class="empty">No notifications yet.</p>'; } ?>
      </div>
    </div>
  </div>
</div>
