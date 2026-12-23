<?php ?>
<div class="page">
  <div class="page-head">
    <div>
      <h1>Find a blood donor</h1>
      <p>Search available donors in your area, or alert everyone nearby at once.</p>
    </div>
    <a href="<?php echo e(url("request/create")); ?>" class="btn">&#128276; Post area-wide request</a>
  </div>

  <form class="card filter-bar" id="searchForm">
    <div class="form-group">
      <label for="group">Blood group</label>
      <select id="group" name="group"><?php echo options(GROUPS, $group); ?></select>
    </div>
    <div class="form-group">
      <label for="area">Area</label>
      <select id="area" name="area"><?php echo options(AREAS, $area); ?></select>
    </div>
    <div class="form-group">
      <label>Availability</label>
      <div class="switch-row">
        Available now
        <label class="switch"><input type="checkbox" id="onlyAvailable" name="only" value="1"<?php echo $onlyAvailable ? " checked" : ""; ?>><span class="slider"></span></label>
      </div>
    </div>
    <button type="submit" class="btn">&#128269; Search</button>
  </form>

  <div class="result-head">
    <b id="resultTitle"><?php echo e($resultTitle); ?></b>
    <span class="muted">Sorted by last donation</span>
  </div>

  <div class="donor-grid" id="donorGrid"><?php include ROOT . "/views/recipient/_donor_cards.php"; ?></div>
</div>
