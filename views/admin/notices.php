<?php ?>
<div class="page">
  <div class="page-head">
    <div>
      <h1>Notices</h1>
      <p>Publish announcements for users.</p>
    </div>
  </div>

  <div class="report-grid">
    <form class="card" id="noticeForm" novalidate>
      <h3>New notice</h3>
      <div id="msg" class="msg"></div>
      <div class="form-group"><label for="title">Title</label><input type="text" id="title" name="title" placeholder="Blood donation camp this Friday"></div>
      <div class="form-group"><label for="message">Message</label><textarea id="message" name="message" rows="4" placeholder="Write the announcement..."></textarea></div>
      <div class="form-group">
        <label for="audience">Audience</label>
        <select id="audience" name="audience">
          <option value="all">All users</option>
          <option value="donor">Donors</option>
          <option value="recipient">Recipients</option>
          <option value="staff">Hospital staff</option>
        </select>
      </div>
      <button type="submit" class="btn">&#128226; Publish notice</button>
    </form>

    <div class="card">
      <h3>Published notices</h3>
      <div id="noticeList"><?php include ROOT . "/views/admin/_notice_list.php"; ?></div>
    </div>
  </div>
</div>
