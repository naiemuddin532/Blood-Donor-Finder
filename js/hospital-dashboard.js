(function () {
  var baseMeta = document.querySelector('meta[name="app-base"]');
  var basePath = baseMeta ? baseMeta.getAttribute("content") : "";
  var csrfToken = document.getElementById("csrfToken").value;
  var currentReqFilter = "All";

  function routeUrl(route, query) {
    return basePath + "/index.php?url=" + route + (query ? "&" + query : "");
  }

  function showToast(text, type) {
    if (typeof toast === "function") {
      toast(text, type || "");
      return;
    }
    var t = document.createElement("div");
    t.className = "toast " + (type || "");
    t.textContent = text;
    document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, 3000);
  }

  async function apiGet(route, query) {
    var response = await fetch(routeUrl(route, query), {
      headers: { "X-Requested-With": "XMLHttpRequest" }
    });
    var data = await response.json();
    if (!response.ok) {
      throw new Error(data.error || ("HTTP " + response.status));
    }
    return data;
  }

  async function apiPost(route, payload) {
    payload.csrf = csrfToken;
    var response = await fetch(routeUrl(route), {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-Requested-With": "XMLHttpRequest"
      },
      body: JSON.stringify(payload)
    });
    var data = await response.json();
    if (!response.ok) {
      throw new Error(data.error || ("HTTP " + response.status));
    }
    return { status: response.status, data: data };
  }

  document.querySelectorAll(".tabs button.tab[data-tab]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var tabId = btn.getAttribute("data-tab");
      btn.parentElement.querySelectorAll(".tab").forEach(function (b) { b.classList.remove("active"); });
      btn.classList.add("active");
      document.querySelectorAll(".tab-content").forEach(function (c) { c.classList.remove("active"); });
      var target = document.getElementById(tabId);
      if (target) target.classList.add("active");
    });
  });

  async function loadStock() {
    var tbody = document.getElementById("stockTableBody");
    var stockAlertEl = document.getElementById("stockAlert");
    var dashAlertEl = document.getElementById("dashAlertText");

    try {
      var rows = await apiGet("hospital/stock");
      tbody.innerHTML = "";
      var total = 0;
      var lowGroups = [];

      rows.forEach(function (row) {
        var units = Number(row.units);
        total += units;

        var badgeClass = units < 5 ? "badge-red" : units < 8 ? "badge-amber" : "badge-green";
        var statusText = units < 5 ? "Critical" : units < 8 ? "Low" : "Healthy";
        if (units < 8) {
          lowGroups.push(row.blood_group + " (" + units + " units)");
        }

        var tr = document.createElement("tr");

        var tdGrp = document.createElement("td");
        var b = document.createElement("b");
        b.textContent = row.blood_group;
        tdGrp.appendChild(b);

        var tdUnits = document.createElement("td");
        tdUnits.textContent = units + " units";

        var tdStatus = document.createElement("td");
        var badge = document.createElement("span");
        badge.className = "badge " + badgeClass;
        badge.textContent = statusText;
        tdStatus.appendChild(badge);

        tr.appendChild(tdGrp);
        tr.appendChild(tdUnits);
        tr.appendChild(tdStatus);
        tbody.appendChild(tr);
      });

      document.getElementById("dashTotal").textContent = total;
      document.getElementById("dashLow").textContent = lowGroups.length;

      if (lowGroups.length > 0) {
        var msg = "Urgent Reserve Warning: " + lowGroups.join(", ") + " below minimum threshold (8 units).";
        stockAlertEl.textContent = msg;
        dashAlertEl.textContent = msg;
      } else {
        stockAlertEl.textContent = "All blood stock levels are healthy across all groups.";
        dashAlertEl.textContent = "All blood stock levels are currently healthy and sufficient.";
      }
    } catch (err) {
      dashAlertEl.textContent = "Could not load stock: " + err.message;
    }
  }

  document.getElementById("stockForm").addEventListener("submit", async function (e) {
    e.preventDefault();
    var grpInput = document.getElementById("stockGroup");
    var unitsInput = document.getElementById("stockUnits");
    var grpErr = document.getElementById("stockGroupErr");
    var unitsErr = document.getElementById("stockUnitsErr");
    var success = document.getElementById("stockSuccess");

    grpErr.textContent = "";
    unitsErr.textContent = "";
    success.textContent = "";
    grpInput.classList.remove("errorBorder", "successBorder");
    unitsInput.classList.remove("errorBorder", "successBorder");

    var valid = true;
    if (!grpInput.value) {
      grpErr.textContent = "Please select a blood group.";
      grpInput.classList.add("errorBorder");
      valid = false;
    }
    var val = Number(unitsInput.value);
    if (unitsInput.value === "" || isNaN(val) || !Number.isInteger(val) || val < 0) {
      unitsErr.textContent = "Enter a valid whole number (0 or more).";
      unitsInput.classList.add("errorBorder");
      valid = false;
    }
    if (!valid) return;

    try {
      var result = await apiPost("hospital/stock", {
        blood_group: grpInput.value,
        units: val
      });
      grpInput.classList.add("successBorder");
      unitsInput.classList.add("successBorder");
      success.textContent = "Stock updated: " + result.data.blood_group + " is now " + result.data.units + " units.";
      showToast("Stock saved!", "success");
      await loadStock();
      await loadActivity();
    } catch (err) {
      unitsErr.textContent = err.message;
      showToast(err.message, "error");
    }
  });

  document.querySelectorAll("#requestFilterBtns .tab").forEach(function (btn) {
    btn.addEventListener("click", function () {
      document.querySelectorAll("#requestFilterBtns .tab").forEach(function (b) { b.classList.remove("active"); });
      btn.classList.add("active");
      currentReqFilter = btn.getAttribute("data-filter");
      loadRequests();
    });
  });

  async function loadRequests() {
    var container = document.getElementById("requestsList");
    try {
      var reqs = await apiGet("hospital/requests", "urgency=" + encodeURIComponent(currentReqFilter));
      container.innerHTML = "";

      if (currentReqFilter === "All") {
        document.getElementById("dashRequests").textContent = reqs.length;
      }

      if (reqs.length === 0) {
        var empty = document.createElement("p");
        empty.className = "muted";
        empty.style.padding = "12px 0";
        empty.textContent = "No matching requests in this category.";
        container.appendChild(empty);
        return;
      }

      reqs.forEach(function (r) {
        var row = document.createElement("div");
        row.className = "item-row";

        var left = document.createElement("div");
        var title = document.createElement("b");
        title.textContent = r.blood_group + " · " + r.units + " unit" + (Number(r.units) > 1 ? "s" : "");
        var br = document.createElement("br");
        var meta = document.createElement("small");
        meta.className = "muted";
        meta.textContent = r.hospital + " · " + (r.needed_text || r.needed_by) + " · Contact: " + (r.recipient_name || "Patient");
        left.appendChild(title);
        left.appendChild(br);
        left.appendChild(meta);

        var right = document.createElement("div");
        var chip = document.createElement("span");
        chip.className = "chip chip-" + r.urgency;
        chip.textContent = r.urgency.charAt(0).toUpperCase() + r.urgency.slice(1);
        right.appendChild(chip);

        row.appendChild(left);
        row.appendChild(right);
        container.appendChild(row);
      });
    } catch (err) {
      container.textContent = "Could not load requests: " + err.message;
    }
  }

  async function loadDonations() {
    var pendingDiv = document.getElementById("pendingList");
    var logDiv = document.getElementById("verifiedList");

    try {
      var allDonations = await apiGet("hospital/donations");
      pendingDiv.innerHTML = "";
      logDiv.innerHTML = "";

      var pending = allDonations.filter(function (d) { return d.status === "pending"; });
      var verified = allDonations.filter(function (d) { return d.status === "verified"; });

      document.getElementById("dashPending").textContent = pending.length;
      document.getElementById("verifBadge").textContent = pending.length;

      if (pending.length === 0) {
        var empty = document.createElement("p");
        empty.className = "muted";
        empty.style.padding = "12px 0";
        empty.textContent = "No donations awaiting verification.";
        pendingDiv.appendChild(empty);
      }

      pending.forEach(function (d) {
        var row = document.createElement("div");
        row.className = "item-row";

        var left = document.createElement("div");
        var b = document.createElement("b");
        b.textContent = d.donor_name + " (" + d.blood_group + ")";
        var br = document.createElement("br");
        var meta = document.createElement("small");
        meta.className = "muted";
        meta.textContent = "Donated on " + d.donation_date + " · " + d.hospital;
        left.appendChild(b);
        left.appendChild(br);
        left.appendChild(meta);

        var actions = document.createElement("div");
        actions.style.display = "flex";
        actions.style.gap = "6px";

        var verifyBtn = document.createElement("button");
        verifyBtn.type = "button";
        verifyBtn.className = "btn small btn-verify";
        verifyBtn.textContent = "Verify";
        verifyBtn.addEventListener("click", function () { processDonation(d.id, "verify"); });

        var rejectBtn = document.createElement("button");
        rejectBtn.type = "button";
        rejectBtn.className = "btn small btn-reject";
        rejectBtn.textContent = "Reject";
        rejectBtn.addEventListener("click", function () { processDonation(d.id, "reject"); });

        actions.appendChild(verifyBtn);
        actions.appendChild(rejectBtn);

        row.appendChild(left);
        row.appendChild(actions);
        pendingDiv.appendChild(row);
      });

      verified.slice(0, 8).forEach(function (v) {
        var li = document.createElement("li");
        li.style.padding = "8px 0";
        li.style.borderBottom = "1px solid #f0f1f6";

        var chip = document.createElement("span");
        chip.className = "chip chip-green";
        chip.style.fontSize = "11px";
        chip.style.marginRight = "6px";
        chip.textContent = "Verified";

        var nameEl = document.createElement("b");
        nameEl.textContent = v.donor_name;

        var detail = document.createElement("small");
        detail.className = "muted";
        detail.textContent = " (" + v.blood_group + ") · " + v.donation_date + " at " + v.hospital;

        li.appendChild(chip);
        li.appendChild(nameEl);
        li.appendChild(detail);
        logDiv.appendChild(li);
      });
    } catch (err) {
      pendingDiv.textContent = "Could not load donations: " + err.message;
    }
  }

  async function processDonation(id, action) {
    try {
      var result = await apiPost("hospital/donations", { id: id, action: action });
      if (action === "verify") {
        showToast("Donation verified! Added 1 unit to " + result.data.blood_group + " stock.", "success");
        await loadStock();
      } else {
        showToast("Donation marked as rejected.", "success");
      }
      await loadDonations();
      await loadActivity();
    } catch (err) {
      showToast(err.message, "error");
    }
  }

  async function loadCamps() {
    var list = document.getElementById("campsList");
    try {
      var camps = await apiGet("hospital/camps");
      list.innerHTML = "";

      if (camps.length === 0) {
        var empty = document.createElement("p");
        empty.className = "muted";
        empty.style.padding = "12px 0";
        empty.textContent = "No camps scheduled.";
        list.appendChild(empty);
        return;
      }

      camps.forEach(function (c) {
        var row = document.createElement("div");
        row.className = "item-row";

        var left = document.createElement("div");
        var b = document.createElement("b");
        b.textContent = c.title;
        var br = document.createElement("br");
        var meta = document.createElement("small");
        meta.className = "muted";
        meta.textContent = c.camp_date + " · " + c.location;
        left.appendChild(b);
        left.appendChild(br);
        left.appendChild(meta);

        var mapLink = document.createElement("a");
        mapLink.className = "btn small light";
        mapLink.href = "https://www.google.com/maps/search/?api=1&query=" + encodeURIComponent(c.location);
        mapLink.target = "_blank";
        mapLink.textContent = "Map";

        row.appendChild(left);
        row.appendChild(mapLink);
        list.appendChild(row);
      });
    } catch (err) {
      list.textContent = "Could not load camps: " + err.message;
    }
  }

  document.getElementById("campForm").addEventListener("submit", async function (e) {
    e.preventDefault();
    var title = document.getElementById("campTitle");
    var date = document.getElementById("campDate");
    var loc = document.getElementById("campLoc");
    var success = document.getElementById("campSuccess");

    document.getElementById("campTitleErr").textContent = "";
    document.getElementById("campDateErr").textContent = "";
    document.getElementById("campLocErr").textContent = "";
    success.textContent = "";

    [title, date, loc].forEach(function (el) { el.classList.remove("errorBorder", "successBorder"); });

    var valid = true;
    if (title.value.trim().length < 3) {
      document.getElementById("campTitleErr").textContent = "Title must be at least 3 characters.";
      title.classList.add("errorBorder");
      valid = false;
    }
    if (!date.value.trim()) {
      document.getElementById("campDateErr").textContent = "Please provide date and time.";
      date.classList.add("errorBorder");
      valid = false;
    }
    if (loc.value.trim().length < 3) {
      document.getElementById("campLocErr").textContent = "Enter a valid location.";
      loc.classList.add("errorBorder");
      valid = false;
    }
    if (!valid) return;

    try {
      await apiPost("hospital/camps", {
        title: title.value.trim(),
        camp_date: date.value.trim(),
        location: loc.value.trim()
      });
      success.textContent = "Donation drive published and notified to active donors!";
      showToast("Donation drive published!", "success");
      this.reset();
      await loadCamps();
      await loadActivity();
    } catch (err) {
      document.getElementById("campLocErr").textContent = err.message;
      showToast(err.message, "error");
    }
  });

  async function loadActivity() {
    var list = document.getElementById("activityLogList");
    try {
      var lines = await apiGet("hospital/activity");
      list.innerHTML = "";
      if (lines.length === 0) {
        var li = document.createElement("li");
        li.className = "muted";
        li.textContent = "No activity logged yet.";
        list.appendChild(li);
        return;
      }
      lines.forEach(function (line) {
        var li = document.createElement("li");
        li.style.padding = "6px 0";
        li.style.borderBottom = "1px solid #f0f1f6";
        li.style.fontSize = "13px";
        li.textContent = line;
        list.appendChild(li);
      });
    } catch (err) {
      list.textContent = "Could not load log: " + err.message;
    }
  }

  loadStock();
  loadRequests();
  loadDonations();
  loadCamps();
  loadActivity();
})();
