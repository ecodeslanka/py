document.addEventListener("click", function (e) {
  var b = e.target.closest(".copy");
  if (!b) return;
  navigator.clipboard.writeText(b.parentNode.querySelector("pre").textContent).then(function () {
    var t = b.textContent; b.textContent = "✓"; setTimeout(function () { b.textContent = t; }, 1500);
  });
});
document.addEventListener("submit", function (e) {
  var b = e.target.querySelector("button.slow");
  if (b) { b.disabled = true; b.textContent = document.documentElement.lang === "en" ? "Working, please wait…" : "කරුණාකර රැඳී සිටින්න…"; }
});
document.querySelectorAll(".plot").forEach(function (plot) {
  var tip = plot.querySelector(".tip");
  function show(e) {
    var r = e.target.closest(".hit"); if (!r) return hide();
    tip.textContent = r.dataset.tip; tip.hidden = false;
    var a = r.getBoundingClientRect(), p = plot.getBoundingClientRect(), x = a.left - p.left + a.width / 2;
    tip.style.left = Math.max(tip.offsetWidth / 2, Math.min(p.width - tip.offsetWidth / 2, x)) + "px";
  }
  function hide() { tip.hidden = true; }
  plot.addEventListener("pointermove", show); plot.addEventListener("focusin", show);
  plot.addEventListener("pointerleave", hide); plot.addEventListener("focusout", hide);
});
