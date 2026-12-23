<?php
$message = $reason; $type = "error";
if ($flash) { $message = $flash["text"]; $type = $flash["type"]; }
?>
<div class="auth-wrap">

  <div class="auth-hero">
    <div class="logo"><span>&#129656;</span> Blood Donor Finder</div>
    <h2>Every drop counts. Find a donor in minutes.</h2>
    <p>One trusted place for donors, patients and hospitals to connect when blood is needed most.</p>
    <div class="hero-point"><i>&#128269;</i><div><b>Search by blood group and area</b><small>Find matching, available donors in seconds.</small></div></div>
    <div class="hero-point"><i>&#128276;</i><div><b>Instant area-wide alerts</b><small>Donors and blood banks nearby are notified at once.</small></div></div>
    <div class="hero-point"><i>&#128274;</i><div><b>Privacy first</b><small>Phone numbers stay hidden until a request is accepted.</small></div></div>
  </div>

  <div class="auth-panel">
    <div class="auth-card">
      <h1>Welcome back</h1>
      <p class="subtitle">Sign in to your account to continue.</p>

      <div class="auth-tabs">
        <a href="<?php echo e(url("auth/login")); ?>" class="active">Login</a>
        <a href="<?php echo e(url("auth/register")); ?>">Register</a>
      </div>

      <div id="msg" class="msg<?php echo $message !== "" ? " " . e($type) : ""; ?>"><?php echo e($message); ?></div>

      <form id="loginForm" novalidate>
        <div class="form-group">
          <label for="email">Email address</label>
          <input type="email" id="email" name="email" placeholder="you@example.com" value="<?php echo e($rememberedEmail); ?>">
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" placeholder="Your password">
        </div>
        <label class="checkbox"><input type="checkbox" name="remember" id="remember"<?php echo $rememberedEmail !== "" ? " checked" : ""; ?>> Remember me for <?php echo REMEMBER_DAYS; ?> days</label>
        <p class="forgot"><a href="<?php echo e(url("auth/reset")); ?>">Forgot password?</a></p>
        <button type="submit" class="btn full">Sign in</button>
      </form>

      <p class="switch-text">New here? <a href="<?php echo e(url("auth/register")); ?>">Create an account</a> as a donor or recipient</p>
    </div>
  </div>

</div>
