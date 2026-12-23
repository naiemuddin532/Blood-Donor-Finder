<?php ?>
<div class="page">
  <div class="page-head">
    <div>
      <h1>Users</h1>
      <p>Approve, block or delete accounts.</p>
    </div>
  </div>

  <div class="admin-tools">
    <input type="text" id="search" placeholder="Search name or email">
    <div class="tabs" id="tabs" style="margin:0"><?php include ROOT . "/views/admin/_user_tabs.php"; ?></div>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table>
        <thead><tr><th>User</th><th>Role</th><th>Area</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody id="userBody"><?php include ROOT . "/views/admin/_user_rows.php"; ?></tbody>
      </table>
    </div>
  </div>
</div>
