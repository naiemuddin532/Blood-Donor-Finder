<div class="page">
  <div class="page-head">
    <div>
      <h1>Donation History</h1>
      <p>Every donation you have made and its verification status.</p>
    </div>
  </div>

  <div class="kpi-grid">
    <div class="card kpi"><span>Total donations</span><b><?php echo count($donations); ?></b></div>
    <div class="card kpi"><span>Last donation</span><b><?php echo e($status["last"] ?: "None"); ?></b></div>
    <div class="card kpi"><span>Next eligible date</span><b><?php echo $status["eligible"] ? "Eligible now" : e($status["next"]); ?></b></div>
  </div>

  <div class="two-col">
    <div class="card">
      <h3>Past donations</h3>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>Date</th><th>Hospital</th><th>Verified by</th><th>Status</th></tr>
          </thead>
          <tbody>
            <?php foreach ($donations as $d) { ?>
              <tr>
                <td><?php echo e($d["donation_date"]); ?></td>
                <td><?php echo e($d["hospital"]); ?></td>
                <td><?php echo e($d["verifier"] ?? "-"); ?></td>
                <td><?php echo status_chip($d["status"]); ?></td>
              </tr>
            <?php } ?>
            <?php if (empty($donations)) { ?>
              <tr><td colspan="4" class="muted">No donations yet.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <h3>Add a past donation</h3>
      <form id="donationForm" action="<?php echo e(url("donor/addDonation")); ?>" method="POST" novalidate>
        <input type="hidden" name="csrf" value="<?php echo e($csrf); ?>">
        <div class="form-group">
          <label for="donation_date">Donation date</label>
          <input type="date" id="donation_date" name="donation_date" max="<?php echo date("Y-m-d"); ?>">
        </div>
        <div class="form-group">
          <label for="hospital">Hospital or camp</label>
          <select id="hospital" name="hospital">
            <option value="">-- Select --</option>
            <?php foreach ($hospitals as $h) { ?>
              <option value="<?php echo e($h); ?>" <?php if ($h === $lastHospital) echo "selected"; ?>><?php echo e($h); ?></option>
            <?php } ?>
          </select>
        </div>
        <p class="field-error" id="formError"></p>
        <button type="submit" class="btn full">Add donation</button>
      </form>
    </div>
  </div>
</div>
