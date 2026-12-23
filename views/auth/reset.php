<?php ?>
  <div class="reset-box">
    <div class="logo-dark">&#129656; Blood Donor Finder</div>
    <h1>Reset your password</h1>
    <p>Verify your account, then choose a new password.</p>

    <div id="msg" class="msg"></div>

    <div class="steps">

      <form class="step<?php echo $step === 1 ? " active" : ""; ?>" id="verifyForm" novalidate>
                <h3><span>1</span> Verify your account</h3>
        <div class="form-group">
          <label for="email">Email address</label>
          <input type="email" id="email" name="email" placeholder="karim@example.com">
        </div>
        <div class="form-group">
          <label for="phone">Phone number</label>
          <input type="text" id="phone" name="phone" placeholder="01700000000">
        </div>
        <button type="submit" class="btn full">Verify and continue</button>
      </form>

      <form class="step<?php echo $step === 2 ? " active" : ""; ?>" id="newPassForm" novalidate>
                <h3><span>2</span> Set a new password</h3>
        <div class="form-group">
          <label for="newPass">New password</label>
          <input type="password" id="newPass" name="new_pass" placeholder="At least 8 characters">
        </div>
        <div class="form-group">
          <label for="confirmPass">Confirm new password</label>
          <input type="password" id="confirmPass" name="confirm_pass" placeholder="Re-enter password">
        </div>
        <button type="submit" class="btn light full">Save new password</button>
      </form>
    </div>

    <a class="back" href="<?php echo e(url("auth/login")); ?>">Back to login</a>
  </div>
