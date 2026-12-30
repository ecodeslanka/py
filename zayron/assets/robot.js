/* <div class="zayron-robot" data-site="..."></div> inside a <form>; adds a hidden field "zayron-robot". */
var me = document.currentScript, api = me.src.replace(/robot\.php.*$/, "api.php"), home = me.src.replace(/robot\.php.*$/, "");
var born = Date.now(), moves = 0, keys = 0, touch = 0;
addEventListener("pointermove", function () { moves++; }, { passive: true });
addEventListener("keydown", function () { keys++; }, { passive: true });
addEventListener("touchstart", function () { touch++; }, { passive: true });

function build(box) {
  if (box.zy) return; box.zy = 1;
  var en = (box.getAttribute("data-lang") || document.documentElement.lang || "si").slice(0, 2) !== "si";
  var T = en ? ["I am not a robot", "Checking…", "Verified", "Could not verify. Press to try again."]
    : ["මම robot කෙනෙක් නොවේ", "පරීක්ෂා කරමින්…", "තහවුරු විය", "තහවුරු කළ නොහැකි විය. නැවත ඔබන්න."];
  var site = box.getAttribute("data-site"), root = box.attachShadow({ mode: "open" });
  root.innerHTML = '<style>button{all:initial;box-sizing:border-box;display:flex;align-items:center;gap:12px;width:100%;max-width:320px;min-height:58px;padding:8px 12px;border:1px solid #c9d0de;border-radius:8px;background:#fff;color:#0b1650;font:15px/1.4 system-ui,sans-serif;cursor:pointer}' +
    'button:focus-visible{outline:3px solid #2f7fe0;outline-offset:2px}i{flex:none;width:24px;height:24px;border:2px solid #6b7691;border-radius:5px;display:grid;place-items:center;font:700 17px system-ui}' +
    '.busy i{border-radius:50%;border-color:#c9d0de;border-top-color:#1558b0;animation:r .8s linear infinite}.ok i{background:#0b7a3b;border-color:#0b7a3b;color:#fff}.bad i{border-color:#c01919}span{flex:1}img{height:34px}' +
    '@keyframes r{to{transform:rotate(1turn)}}@media(prefers-reduced-motion:reduce){.busy i{animation:none}}</style>' +
    '<button type="button" role="checkbox" aria-checked="false"><i aria-hidden="true"></i><span aria-live="polite"></span><img alt="ZAYRON"></button>';
  var b = root.querySelector("button"), t = root.querySelector("span"), i = root.querySelector("i"), field = document.createElement("input");
  root.querySelector("img").src = home + "assets/logo-small.webp";
  field.type = "hidden"; field.name = "zayron-robot"; box.appendChild(field);
  function show(cls, text) { b.className = cls; t.textContent = text; i.textContent = cls === "ok" ? "✓" : ""; b.setAttribute("aria-checked", cls === "ok"); }
  show("", T[0]);
  b.addEventListener("click", function (e) {
    if (b.className === "busy" || b.className === "ok") return;
    var signs = { webdriver: !!navigator.webdriver, trusted: e.isTrusted, wait: Date.now() - born, moves: moves, keys: keys, touch: touch };
    show("busy", T[1]);
    var url = function (a) { return api + "?a=" + a + "&site=" + encodeURIComponent(site); };
    fetch(url("challenge")).then(function (r) { return r.json(); }).then(function (c) {
      if (!c.challenge) throw 0;
      return new Promise(function (ok) { zySolve(c.challenge, c.bits, ok); }).then(function (n) {
        return fetch(url("solve"), { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ challenge: c.challenge, n: String(n), signs: signs }) });
      });
    }).then(function (r) { return r.json(); }).then(function (r) {
      if (!r.token) throw 0;
      field.value = r.token; show("ok", T[2]);
      setTimeout(function () { field.value = ""; show("", T[0]); }, 570000); // the pass is valid for 10 minutes
    }).catch(function () { show("bad", T[3]); });
  });
}
function start() { document.querySelectorAll(".zayron-robot").forEach(build); }
document.readyState === "loading" ? document.addEventListener("DOMContentLoaded", start) : start();
