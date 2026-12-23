<div class="page">
  <input type="hidden" id="donorCsrf" value="<?php echo e($csrf); ?>">
  <div class="page-head">
    <div>
      <h1>Hello, <?php echo e($donor["name"]); ?></h1>
      <p>You are helping save lives in <?php echo e($donor["area"]); ?>.</p>
    </div>
    <div class="switch-row" style="gap:12px;">
      <b>Available to donate</b>
      <label class="switch">
        <input type="checkbox" id="availToggle" <?php if ((int)$donor["available"] === 1) echo "checked"; ?>>
        <span class="slider"></span>
      </label>
    </div>
  </div>

  <div class="kpi-grid">
    <div class="card kpi"><span>Blood group</span><b><?php echo e($donor["blood_group"]); ?></b></div>
    <div class="card kpi"><span>Total donations</span><b><?php echo count($donations); ?></b><small>Last: <?php echo e($status["last"] ?: "None"); ?></small></div>
    <div class="card kpi"><span>Eligibility</span><b><?php echo $status["eligible"] ? "Eligible now" : "Not yet"; ?></b><small><?php echo e($status["next"]); ?></small></div>
    <div class="card kpi"><span>Requests answered</span><b><?php echo (int)$answered; ?></b></div>
  </div>

  <div class="card" style="margin-bottom:20px;">
    <div class="card-title">
      <h3>Matching blood requests</h3>
      <a href="<?php echo e(url("donor/requests")); ?>">View all</a>
    </div>
    <?php foreach (array_slice($requests, 0, 3) as $r) { include ROOT . "/views/donor/_request_row.php"; } ?>
    <?php if (empty($requests)) { ?><p class="muted">No open requests right now.</p><?php } ?>
  </div>

  <div class="card">
    <div class="card-title">
      <h3>Donation history</h3>
      <a href="<?php echo e(url("donor/history")); ?>">View all</a>
    </div>
    <?php foreach (array_slice($donations, 0, 3) as $d) { ?>
      <div class="timeline-item">
        <b><?php echo e($d["donation_date"]); ?></b>
        <span><?php echo e($d["hospital"]); ?> (<?php echo e($d["status"]); ?>)</span>
      </div>
    <?php } ?>
    <?php if (empty($donations)) { ?><p class="muted">No donations recorded yet.</p><?php } ?>
  </div>
</div>
