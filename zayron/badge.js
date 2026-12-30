/* <script src=".../badge.js" data-site="..." data-position="left|right" async></script> */
(function () {
  var me = document.currentScript, base = me.src.replace(/badge\.js.*$/, ""), site = me.getAttribute("data-site");
  var side = me.getAttribute("data-position") === "left" ? "left" : "right";
  fetch(base + "api.php?a=badge&site=" + encodeURIComponent(site)).then(function (r) { return r.json(); }).then(function (d) {
    var host = location.host.toLowerCase();
    if (!d.domain || (host !== d.domain && location.hostname.toLowerCase() !== d.domain && host.slice(-d.domain.length - 1) !== "." + d.domain)) return;
    // "Secured by" only while the protection is really running.
    var text = d.state === "active" ? "Secured by" : (d.proved ? "Verified by" : "Approved by");
    var el = document.createElement("div"), root = el.attachShadow({ mode: "open" });
    root.innerHTML = '<style>a{all:initial;position:fixed;' + side + ':0;top:50%;transform:translateY(-50%);z-index:2147483000;box-sizing:border-box;width:104px;padding:8px 6px 7px;background:#fff;border:1px solid #d5dbe7;border-' + side + ':0;' +
      'border-radius:' + (side === "right" ? "12px 0 0 12px" : "0 12px 12px 0") + ';box-shadow:0 4px 18px rgba(11,22,80,.18);text-align:center;font:600 11px/1.3 system-ui,sans-serif;color:#0b1650;cursor:pointer;transition:width .15s}' +
      'a:hover{width:114px}a:focus-visible{outline:3px solid #2f7fe0}img{display:block;width:100%;height:auto;margin-top:3px}' +
      '@media(max-width:600px){a{top:auto;bottom:14px;transform:none;width:78px;font-size:9px}a:hover{width:78px}}@media print{a{display:none}}</style><a target="_blank" rel="noopener"></a>';
    var a = root.querySelector("a"), img = document.createElement("img");
    a.href = base + "site.php?id=" + encodeURIComponent(site);
    a.setAttribute("aria-label", text + " ZAYRON");
    img.src = base + "assets/logo-small.webp"; img.alt = "ZAYRON LK"; img.width = 220; img.height = 183;
    a.appendChild(document.createTextNode(text)); a.appendChild(img);
    document.body.appendChild(el);
  }).catch(function () {});
})();
