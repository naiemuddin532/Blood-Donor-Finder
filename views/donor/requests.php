<?php
$tabs = ["all" => "All", "direct" => "Direct to me", "area" => "Area-wide"];
$count = ["all" => 0, "direct" => 0, "area" => 0];
foreach ($requests as $r) {
    $count["all"]++;
    $count[$r["target_donor_id"] ? "direct" : "area"]++;
}
?>
<div class="page">
  <input type="hidden" id="donorCsrf" value="<?php echo e($csrf); ?>">
  <div class="page-head">
    <div>
      <h1>Blood Requests</h1>
      <p>Most urgent first.</p>
    </div>
  </div>

  <div class="tabs">
    <?php foreach ($tabs as $key => $label) { ?>
      <a class="tab <?php if ($tab === $key) echo "active"; ?>" href="<?php echo e(url("donor/requests", ["tab" => $key])); ?>">
        <?php echo e($label . " (" . $count[$key] . ")"); ?>
      </a>
    <?php } ?>
  </div>

  <div class="card" style="margin-bottom:20px;">
    <h3>Open requests</h3>
    <?php
    $shown = 0;
    foreach ($requests as $r) {
        if ($tab === "direct" && !$r["target_donor_id"]) continue;
        if ($tab === "area" && $r["target_donor_id"]) continue;
        include ROOT . "/views/donor/_request_row.php";
        $shown++;
    }
    if ($shown === 0) {
        echo '<p class="muted">No open requests here.</p>';
    }
    ?>
  </div>

  <div class="card">
    <h3>Accepted by you</h3>
    <?php foreach ($accepted as $a) { ?>
      <div class="list-row">
        <div class="blood-badge"><?php echo e($a["blood_group"]); ?></div>
        <div class="grow">
          <b><?php echo e($a["hospital"]); ?></b>
          <small>Recipient: <?php echo e($a["name"] . ", " . $a["phone"]); ?></small>
        </div>
        <a class="btn small" href="tel:<?php echo e($a["phone"]); ?>">Call recipient</a>
      </div>
    <?php } ?>
    <?php if (empty($accepted)) { ?><p class="muted">You have not accepted any requests yet.</p><?php } ?>
  </div>
</div>
