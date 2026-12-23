<?php ?>
<div class="page">
  <div class="page-head">
    <div>
      <h1>Overview</h1>
      <p>Platform activity and items that need your attention.</p>
    </div>
    <a href="<?php echo e(url("admin/notices")); ?>" class="btn">&#128226; Publish notice</a>
  </div>

  <div class="kpi-grid">
    <div class="card kpi"><span>Registered users</span><b><?php echo (int)$totalUsers; ?></b><small>All roles</small></div>
    <div class="card kpi"><span>Active donors</span><b><?php echo (int)$donors; ?></b><small>Can receive alerts</small></div>
    <div class="card kpi"><span>Open requests</span><b><?php echo (int)$openRequests; ?></b><small>Awaiting a donor</small></div>
    <div class="card kpi"><span>Pending actions</span><b id="kPending"><?php echo (int)$pendingCount; ?></b><small id="kPendingSub"><?php echo e($pendingSub); ?></small></div>
  </div>

  <div class="two-col">
    <div class="card"><h3>Donors per blood group</h3><?php echo bar_chart($groups); ?></div>
    <div class="card"><h3>Requests by status</h3><?php echo donut_chart($status, ["#c8102e", "#2f5bd3", "#12b76a", "#f5a524", "#9aa0b8"]); ?></div>
  </div>

  <div class="card">
    <h3>Pending approvals</h3>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Name</th><th>Role</th><th>Area</th><th></th></tr></thead>
        <tbody id="pendingBody"><?php include ROOT . "/views/admin/_pending_rows.php"; ?></tbody>
      </table>
    </div>
  </div>
</div>
