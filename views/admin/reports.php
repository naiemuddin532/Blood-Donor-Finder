<?php ?>
<div class="page">
  <div class="page-head">
    <div>
      <h1>Reports</h1>
      <p>Review reports about fake donors and false requests.</p>
    </div>
  </div>

  <div class="report-grid">
    <div class="card">
      <div class="table-wrap">
        <table>
          <thead><tr><th>Report</th><th>Reported by</th><th>Status</th></tr></thead>
          <tbody id="reportBody"><?php include ROOT . "/views/admin/_report_rows.php"; ?></tbody>
        </table>
      </div>
    </div>
    <div class="card" id="detail"><?php include ROOT . "/views/admin/_report_detail.php"; ?></div>
  </div>
</div>
