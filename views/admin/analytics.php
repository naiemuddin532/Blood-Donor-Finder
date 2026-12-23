<?php ?>
<div class="page">
  <div class="page-head">
    <div>
      <h1>Analytics</h1>
      <p>How the platform is being used.</p>
    </div>
  </div>

  <div class="two-col">
    <div class="card"><h3>Donors per blood group</h3><?php echo bar_chart($groups); ?></div>
    <div class="card"><h3>Requests per month</h3><?php echo line_chart($months); ?></div>
  </div>
  <div class="two-col">
    <div class="card"><h3>Requests by urgency</h3><?php echo donut_chart($urgency, ["#c8102e", "#f5a524", "#12b76a"]); ?></div>
    <div class="card"><h3>Requests by area</h3><?php echo hbar_chart($areas); ?></div>
  </div>
</div>
