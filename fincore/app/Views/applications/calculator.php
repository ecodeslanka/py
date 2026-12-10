<div class="fc-page-head"><h1><?= e(t('menu.calculator')) ?></h1><span class="fc-sub">Indicative schedule using current product versions</span></div>
<div class="row g-3"><div class="col-xl-3"><div class="card"><div class="card-body">
 <label class="form-label">Product</label><select class="form-select form-select-sm mb-2" id="cp"><?php foreach ($products as $p): ?><option value="<?= (int)$p['product_id'] ?>" data-freq="<?= e($p['frequencies']) ?>" data-rate="<?= e((float)$p['interest_rate']) ?>" data-def="<?= e($p['default_amount']) ?>" data-t="<?= (int)$p['min_term'] ?>" <?= get_int('product_id') === (int)$p['product_id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select>
 <label class="form-label">Amount</label><input class="form-control form-control-sm mb-2" id="ca" value="100000">
 <label class="form-label">Instalments</label><input class="form-control form-control-sm mb-2" id="ct" type="number" value="12">
 <label class="form-label">Frequency</label><select class="form-select form-select-sm mb-2" id="cf"></select>
 <label class="form-label">Rate % (blank = product rate)</label><input class="form-control form-control-sm mb-2" id="cr">
 <label class="form-label">Start / disbursement date</label><input class="form-control form-control-sm mb-2" id="cs" type="date" value="<?= today() ?>">
 <button class="btn btn-primary btn-sm w-100" id="cgo">Calculate</button>
</div></div></div><div class="col-xl-9"><div class="card"><div class="card-body" id="cout"><p class="text-muted">Select options and calculate.</p></div></div></div></div>
<?php push_script('<script>
(function(){const p=document.getElementById("cp"),f=document.getElementById("cf");
function fill(){const o=p.selectedOptions[0]; if(!o) return; f.innerHTML=o.dataset.freq.split(",").map(x=>`<option value="${x}">${x}</option>`).join(""); document.getElementById("ca").value=o.dataset.def||100000; document.getElementById("ct").value=o.dataset.t;}
p.addEventListener("change",fill); fill();
document.getElementById("cgo").addEventListener("click",async()=>{const q=new URLSearchParams({r:"applications/preview",product_id:p.value,amount:document.getElementById("ca").value.replace(/,/g,""),term:document.getElementById("ct").value,frequency:f.value,rate:document.getElementById("cr").value,start:document.getElementById("cs").value});
 const r=await (await fetch("index.php?"+q)).json(); const out=document.getElementById("cout"); if(!r.ok){out.innerHTML="<div class=\"text-danger\">"+r.error+"</div>";return;} fcRenderSchedule(out,r.calc);});
})();</script>'); ?>
