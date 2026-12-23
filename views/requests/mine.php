<?php ?>
<div class="page">
  <div class="page-head">
    <div>
      <h1>My requests</h1>
      <p>Track every request you have posted.</p>
    </div>
    <a href="<?php echo e(url("request/create")); ?>" class="btn">+ Post new request</a>
  </div>

  <div class="tabs" id="tabs"><?php include ROOT . "/views/requests/_tabs.php"; ?></div>

  <div class="card">
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Request</th><th>Hospital</th><th>Urgency</th><th>Status</th><th>Donor</th><th></th></tr>
        </thead>
        <tbody id="requestBody"><?php include ROOT . "/views/requests/_rows.php"; ?></tbody>
      </table>
    </div>
    <p class="table-note">&#128274; A donor's phone number appears only after the request is accepted.</p>
  </div>
</div>
<script>var FILTER = <?php echo json_encode($filter); ?>;</script>
