<?php $o = fn($k) => old($k, $a[$k] ?? ''); ?>
<div class="fc-page-head"><h1><?= e($title) ?></h1></div>
<?php if (($a['status'] ?? '') === 'approved'): ?><div class="alert alert-warning py-2">This application is approved. Saving changes will cancel the approval and require re-approval.</div><?php endif; ?>
<form method="post" id="appForm"><?= csrf_field() ?>
<div class="row g-3">
 <div class="col-xl-5">
  <div class="card mb-3"><div class="card-header"><?= e(t('common.customer')) ?></div><div class="card-body">
   <input type="hidden" name="customer_id" id="customerId" value="<?= e($o('customer_id')) ?>">
   <div id="custSel" class="<?= $customer ? '' : 'd-none' ?>"><div class="d-flex justify-content-between"><div><strong id="custName"><?= e($customer['full_name'] ?? '') ?></strong><div class="small text-muted" id="custMeta"><?= e(($customer['customer_no'] ?? '') . ' · ' . ($customer['nic'] ?? '') . ' · ' . ($customer['mobile'] ?? '')) ?></div></div>
    <?php if (empty($a['id'])): ?><button type="button" class="btn btn-sm btn-light" id="custChange">Change</button><?php endif; ?></div></div>
   <div id="custSearch" class="<?= $customer ? 'd-none' : '' ?>">
    <input class="form-control" id="custQ" placeholder="Search name, NIC, mobile or customer no…" autocomplete="off">
    <div class="list-group mt-1" id="custResults"></div>
    <div class="small mt-2">Not registered? <a href="<?= url('customers/new') ?>">Register a new customer</a></div>
   </div>
  </div></div>
  <div class="card mb-3"><div class="card-header">Loan request</div><div class="card-body"><div class="row g-2">
   <div class="col-12"><label class="form-label req">Loan product</label><select class="form-select" name="product_id" id="productId" required>
     <option value="">-- Select --</option>
     <?php foreach ($products as $p): ?><option value="<?= (int)$p['product_id'] ?>" data-min="<?= e($p['min_amount']) ?>" data-max="<?= e($p['max_amount']) ?>" data-def="<?= e($p['default_amount']) ?>" data-tmin="<?= (int)$p['min_term'] ?>" data-tmax="<?= (int)$p['max_term'] ?>" data-freq="<?= e($p['frequencies']) ?>" data-rate="<?= e((float)$p['interest_rate']) ?>" data-rp="<?= e($p['rate_period']) ?>" data-method="<?= e($p['interest_method']) ?>" <?= (string)$o('product_id') === (string)$p['product_id'] ? 'selected' : '' ?>><?= e($p['name']) ?> (<?= e($p['code']) ?>)</option><?php endforeach; ?>
   </select><div class="form-text" id="prodInfo"></div></div>
   <div class="col-md-5"><label class="form-label req">Amount</label><input class="form-control" name="requested_amount" id="amount" value="<?= e($o('requested_amount')) ?>" required inputmode="decimal"></div>
   <div class="col-md-3"><label class="form-label req">Instalments</label><input class="form-control" type="number" min="1" name="requested_term" id="term" value="<?= e($o('requested_term')) ?>" required></div>
   <div class="col-md-4"><label class="form-label req">Frequency</label><select class="form-select" name="frequency" id="freq"><?= options(['daily' => t('freq.daily'), 'weekly' => t('freq.weekly'), 'fortnightly' => t('freq.fortnightly'), 'monthly' => t('freq.monthly')], $o('frequency')) ?></select></div>
   <div class="col-12"><label class="form-label">Purpose of loan</label><input class="form-control" name="purpose" value="<?= e($o('purpose')) ?>"></div>
   <div class="col-md-6"><label class="form-label">Monthly income</label><input class="form-control" name="monthly_income" value="<?= e($o('monthly_income')) ?>" inputmode="decimal"></div>
   <div class="col-md-6"><label class="form-label">Monthly expenses</label><input class="form-control" name="monthly_expenses" value="<?= e($o('monthly_expenses')) ?>" inputmode="decimal"></div>
   <div class="col-12"><label class="form-label">Officer assessment / site visit notes</label><textarea class="form-control" name="assessment_notes" rows="3"><?= e($o('assessment_notes')) ?></textarea></div>
  </div></div></div>
  <div class="d-flex gap-2">
   <button class="btn btn-light" name="submit_action" value="draft"><i class="bi bi-save"></i> Save draft</button>
   <button class="btn btn-primary" name="submit_action" value="submit"><i class="bi bi-send"></i> Submit for review</button>
  </div>
  <p class="small text-muted mt-2">Guarantors, collateral and documents can be attached on the application page after saving.</p>
 </div>
 <div class="col-xl-7"><div class="card"><div class="card-header">Repayment preview</div><div class="card-body" id="preview"><p class="text-muted small">Choose a product, amount and term to preview instalments, fees, interest and total payable.</p></div></div></div>
</div></form>
<?php push_script('<script>
(function(){
 const q=document.getElementById("custQ"), res=document.getElementById("custResults"); let t;
 if(q) q.addEventListener("input",()=>{clearTimeout(t); t=setTimeout(async()=>{ if(q.value.length<2){res.innerHTML="";return;}
   const rows=await (await fetch("index.php?r=customers/search&q="+encodeURIComponent(q.value))).json();
   res.innerHTML=rows.map(r=>`<button type="button" class="list-group-item list-group-item-action py-1 small" data-id="${r.id}" data-name="${r.full_name.replace(/"/g,"&quot;")}" data-meta="${r.customer_no} · ${r.nic||""} · ${r.mobile}">${r.full_name.replace(/</g,"&lt;")} <span class="text-muted">${r.customer_no} · ${r.nic||""}</span></button>`).join("")||"<div class=\"small text-muted p-1\">No match</div>";
 },300);});
 res && res.addEventListener("click",e=>{const b=e.target.closest("button"); if(!b) return;
   document.getElementById("customerId").value=b.dataset.id; document.getElementById("custName").textContent=b.dataset.name; document.getElementById("custMeta").textContent=b.dataset.meta;
   document.getElementById("custSel").classList.remove("d-none"); document.getElementById("custSearch").classList.add("d-none");});
 const ch=document.getElementById("custChange"); ch&&ch.addEventListener("click",()=>{document.getElementById("custSel").classList.add("d-none");document.getElementById("custSearch").classList.remove("d-none");});
 const prod=document.getElementById("productId"), amt=document.getElementById("amount"), term=document.getElementById("term"), freq=document.getElementById("freq");
 function prodChange(initial){ const o=prod.selectedOptions[0]; if(!o||!o.value) return;
   document.getElementById("prodInfo").textContent=`${o.dataset.method} · ${o.dataset.rate}% ${o.dataset.rp==="monthly"?"p.m.":"p.a."} · amount ${fcMoney(o.dataset.min)}–${fcMoney(o.dataset.max)} · ${o.dataset.tmin}–${o.dataset.tmax} instalments`;
   const allowed=o.dataset.freq.split(","); [...freq.options].forEach(op=>{op.disabled=!allowed.includes(op.value);}); if(!allowed.includes(freq.value)) freq.value=allowed[0];
   if(!initial){ if(!amt.value && o.dataset.def) amt.value=o.dataset.def; if(!term.value) term.value=o.dataset.tmin; }
   amt.min=o.dataset.min; term.min=o.dataset.tmin; term.max=o.dataset.tmax; preview(); }
 let pt; function preview(){ clearTimeout(pt); pt=setTimeout(async()=>{ if(!prod.value||!amt.value||!term.value) return;
   const r=await (await fetch("index.php?"+new URLSearchParams({r:"applications/preview",product_id:prod.value,amount:amt.value.replace(/,/g,""),term:term.value,frequency:freq.value}))).json();
   const el=document.getElementById("preview"); if(!r.ok){el.innerHTML="<div class=\"text-danger small\">"+r.error+"</div>";return;} fcRenderSchedule(el,r.calc); },350); }
 prod.addEventListener("change",()=>prodChange(false)); [amt,term,freq].forEach(x=>x.addEventListener("input",preview)); freq.addEventListener("change",preview);
 if(prod.value) prodChange(true);
})();
</script>'); ?>
