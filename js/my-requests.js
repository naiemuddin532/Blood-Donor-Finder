function load(filter) {
  FILTER = filter;
  api("request/mine", { params: { filter: filter } }).then(function (res) {
    if (!res.success) { toast(res.message, "error"); return; }
    document.getElementById("tabs").innerHTML = res.tabs;
    document.getElementById("requestBody").innerHTML = res.rows;
  });
}

function act(action, data) {
  post("request/" + action, data).then(function (res) {
    toast(res.message, res.success ? "" : "error");
    if (res.success) load(FILTER);
  });
}

document.getElementById("tabs").addEventListener("click", function (e) {
  var f = e.target.getAttribute("data-filter");
  if (f) load(f);
});

document.getElementById("requestBody").addEventListener("click", function (e) {
  var action = e.target.getAttribute("data-action");
  var id = e.target.getAttribute("data-id");
  if (!action) return;

  if (action === "cancel") {
    if (confirm("Cancel this request?")) act("cancel", { id: id });
  }
  if (action === "fulfill") act("fulfill", { id: id });
  if (action === "repost") act("repost", { id: id });

  if (action === "rate") {
    openModal(
      "<h3>Rate your donor</h3><p>How was your experience?</p>" +
      '<div class="stars">' +
        [1, 2, 3, 4, 5].map(function (n) { return '<button type="button" data-star="' + n + '">&#9733;</button>'; }).join("") +
      "</div>" +
      '<div class="modal-actions"><button type="button" class="btn light" id="cancelBtn">Cancel</button></div>'
    );
    document.getElementById("cancelBtn").onclick = closeModal;
    document.querySelector(".stars").onclick = function (ev) {
      var star = ev.target.getAttribute("data-star");
      if (star) { closeModal(); act("rate", { id: id, rating: star }); }
    };
  }
});
