<?php ?>
  <div class="page">
    <div class="page-head">
      <div>
        <h1>My profile</h1>
        <p>View, edit or delete your account. Every role has this page.</p>
      </div>
    </div>

    <div class="profile-grid">

      <div class="card profile-side">
        <div class="profile-photo" id="photo"><?php echo avatar_html($user); ?></div>
        <h2 id="sideName"><?php echo e($user["name"]); ?></h2>
        <p><span class="chip chip-blue"><?php echo e($roleName); ?></span></p>
        <p class="muted" style="margin:10px 0">Member since <?php echo e(date("M Y", strtotime($user["created_at"]))); ?></p>
        <form id="photoForm">
          <input type="file" id="photoInput" name="photo" accept="image/*" style="display:none">
          <button type="button" class="btn small light" id="photoBtn">Change photo</button>
        </form>
        <div class="info">
          <p id="sideEmail">&#9993; <?php echo e($user["email"]); ?></p>
          <p id="sideArea"><?php echo $user["area"] ? "&#128205; " . e($user["area"]) . ", Dhaka" : ""; ?></p>
        </div>
      </div>

      <div class="profile-right">

        <form class="card" id="infoForm" novalidate>
          <h3>Personal information</h3>
          <div id="msg" class="msg"></div>
          <div class="row-2">
            <div class="form-group"><label for="name">Full name</label><input type="text" id="name" name="name" value="<?php echo e($user["name"]); ?>"></div>
            <div class="form-group"><label for="email">Email address</label><input type="email" id="email" name="email" value="<?php echo e($user["email"]); ?>"></div>
            <div class="form-group"><label for="phone">Phone number</label><input type="text" id="phone" name="phone" value="<?php echo e($user["phone"]); ?>"></div>
            <?php if ($user["role"] === "staff") { ?>
              <div class="form-group" id="hospitalGroup"><label for="hospital">Hospital / blood bank</label><input type="text" id="hospital" name="hospital" value="<?php echo e($user["hospital"]); ?>"></div>
            <?php } ?>
            <?php if ($user["role"] !== "admin") { ?>
              <div class="form-group" id="areaGroup"><label for="area">Area</label><select id="area" name="area"><?php echo options(AREAS, $user["area"]); ?></select></div>
            <?php } ?>
          </div>
          <div class="btn-row">
            <button type="submit" class="btn">Save changes</button>
            <button type="button" class="btn light" id="cancelEdit">Cancel</button>
          </div>
        </form>

        <div class="bottom-two">

          <form class="card" id="passForm" novalidate>
            <h3>Change password</h3>
            <div id="passMsg" class="msg"></div>
            <div class="form-group"><label for="oldPass">Current password</label><input type="password" id="oldPass" name="old_pass"></div>
            <div class="form-group"><label for="newPass">New password</label><input type="password" id="newPass" name="new_pass" placeholder="At least 8 characters"></div>
            <button type="submit" class="btn">Update password</button>
          </form>

          <form class="card" id="deleteForm">
            <h3 class="danger-title">Delete account</h3>
            <p class="muted" style="margin-bottom:14px">This permanently removes your profile and request history. This cannot be undone.</p>
            <button type="submit" class="btn danger-btn" id="deleteBtn">Delete my account</button>
          </form>
        </div>

      </div>
    </div>
  </div>
