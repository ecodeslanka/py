<?php
use App\Controllers\CustomerController;
$v = fn($k) => e(old($k, $c[$k] ?? ''));
$isNew = empty($c['id']);
?>
<div class="fc-page-head"><h1><?= e($title) ?></h1><?php if (!$isNew): ?><span class="fc-sub"><?= e($c['customer_no']) ?></span><?php endif; ?></div>
<form method="post" id="custForm" autocomplete="off">
<?= csrf_field() ?>
<div class="row g-3">
 <div class="col-xl-8">
  <div class="card mb-3"><div class="card-body">
   <fieldset><legend>Personal details</legend>
    <div class="row g-2">
      <div class="col-md-2"><label class="form-label">Title</label><select class="form-select" name="title"><?= options(['' => '', 'Mr' => 'Mr', 'Mrs' => 'Mrs', 'Miss' => 'Miss', 'Ms' => 'Ms', 'Rev' => 'Rev', 'Dr' => 'Dr'], old('title', $c['title'])) ?></select></div>
      <div class="col-md-10"><label class="form-label req">Full name</label><input class="form-control" name="full_name" id="fullName" value="<?= $v('full_name') ?>" required maxlength="200"></div>
      <div class="col-md-4"><label class="form-label">Name with initials</label><input class="form-control" name="initials" id="nameIni" maxlength="50" value="<?= $v('initials') ?>" placeholder="e.g. H.M.N. Perera"><div class="form-text">Filled in from the full name. You can change it.</div></div>
      <div class="col-md-3"><label class="form-label">Preferred name</label><input class="form-control" name="preferred_name" id="namePref" maxlength="100" value="<?= $v('preferred_name') ?>"></div>
      <div class="col-md-5"><label class="form-label">Name in Sinhala / Tamil</label><input class="form-control" name="name_local" value="<?= $v('name_local') ?>"></div>
      <div class="col-md-3"><label class="form-label req">ID type</label><select class="form-select" name="id_type" id="idType"><?= options(['nic' => 'NIC', 'passport' => 'Passport', 'driving_licence' => 'Driving licence', 'other' => 'Other'], old('id_type', $c['id_type'])) ?></select></div>
      <div class="col-md-3"><label class="form-label">ID / NIC number</label><input class="form-control text-uppercase" name="nic" id="nic" value="<?= $v('nic') ?>" maxlength="20"><div class="form-text" id="nicInfo"></div></div>
      <div class="col-md-3"><label class="form-label">Date of birth</label><input class="form-control" type="date" name="dob" id="dob" value="<?= $v('dob') ?>"></div>
      <div class="col-md-3"><label class="form-label">Gender</label><select class="form-select" name="gender" id="gender"><?= options(['' => '', 'male' => 'Male', 'female' => 'Female', 'other' => 'Other'], old('gender', $c['gender'])) ?></select></div>
      <div class="col-12"><div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="nic_override" id="nicOv" value="1"><label class="form-check-label small" for="nicOv">Authorised exception: save even if the NIC format is not recognised</label></div></div>
    </div>
   </fieldset>
  </div></div>
  <div class="card mb-3"><div class="card-body">
   <fieldset><legend>Contact & address</legend>
    <div class="row g-2">
      <div class="col-md-4"><label class="form-label req">Mobile</label><input class="form-control" name="mobile" id="mobile" value="<?= $v('mobile') ?>" required placeholder="07XXXXXXXX" inputmode="tel"></div>
      <div class="col-md-4"><label class="form-label">Alternative number</label><input class="form-control" name="mobile2" value="<?= $v('mobile2') ?>" inputmode="tel"></div>
      <div class="col-md-4"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= $v('email') ?>"></div>
      <div class="col-md-6"><label class="form-label">Permanent address</label><input class="form-control" name="perm_address" value="<?= $v('perm_address') ?>"></div>
      <div class="col-md-6"><label class="form-label">Current address</label><input class="form-control" name="curr_address" value="<?= $v('curr_address') ?>"></div>
      <div class="col-md-4"><label class="form-label">District</label><select class="form-select" name="district"><?= options(array_combine(CustomerController::DISTRICTS, CustomerController::DISTRICTS), old('district', $c['district']), true) ?></select></div>
      <div class="col-md-4"><label class="form-label">Divisional Secretariat</label><input class="form-control" name="ds_division" value="<?= $v('ds_division') ?>"></div>
      <div class="col-md-4"><label class="form-label">GN division</label><input class="form-control" name="gn_division" value="<?= $v('gn_division') ?>"></div>
      <div class="col-md-4"><label class="form-label">Preferred language</label><select class="form-select" name="language"><?= options(['en' => 'English', 'si' => 'සිංහල', 'ta' => 'தமிழ்'], old('language', $c['language'])) ?></select></div>
      <div class="col-md-8 pt-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="sms_opt_in" id="optin" value="1" <?= old('sms_opt_in', $c['sms_opt_in']) ? 'checked' : '' ?>><label class="form-check-label" for="optin">Customer consents to receive SMS notifications</label></div></div>
    </div>
   </fieldset>
  </div></div>
  <div class="card mb-3"><div class="card-body">
   <fieldset><legend>Occupation & affordability</legend>
    <div class="row g-2">
      <div class="col-md-4"><label class="form-label">Occupation</label><input class="form-control" name="occupation" value="<?= $v('occupation') ?>"></div>
      <div class="col-md-4"><label class="form-label">Employer / business</label><input class="form-control" name="employer" value="<?= $v('employer') ?>"></div>
      <div class="col-md-2"><label class="form-label">Monthly income</label><input class="form-control" name="monthly_income" value="<?= $v('monthly_income') ?>" inputmode="decimal"></div>
      <div class="col-md-2"><label class="form-label">Monthly expenses</label><input class="form-control" name="monthly_expenses" value="<?= $v('monthly_expenses') ?>" inputmode="decimal"></div>
    </div>
   </fieldset>
   <fieldset class="mt-3"><legend>Emergency contact</legend>
    <div class="row g-2">
      <div class="col-md-5"><label class="form-label">Name</label><input class="form-control" name="emergency_name" value="<?= $v('emergency_name') ?>"></div>
      <div class="col-md-4"><label class="form-label">Phone</label><input class="form-control" name="emergency_phone" value="<?= $v('emergency_phone') ?>"></div>
      <div class="col-md-3"><label class="form-label">Relationship</label><input class="form-control" name="emergency_relation" value="<?= $v('emergency_relation') ?>"></div>
    </div>
   </fieldset>
  </div></div>
 </div>
 <div class="col-xl-4">
  <div class="card mb-3"><div class="card-body">
   <fieldset><legend>Assignment</legend>
    <label class="form-label req">Branch</label><select class="form-select mb-2" name="branch_id" required><?= options($branches, old('branch_id', $c['branch_id'])) ?></select>
    <label class="form-label">Responsible officer</label><select class="form-select mb-2" name="officer_id"><?= options($officers, old('officer_id', $c['officer_id']), true) ?></select>
    <label class="form-label">Center</label><select class="form-select mb-2" name="center_id" id="centerSel"><option value="">-- No center --</option><?php foreach ($centers as $ce): ?><option value="<?= (int)$ce['id'] ?>" data-branch="<?= (int)$ce['branch_id'] ?>" <?= (int)old('center_id', $c['center_id']) === (int)$ce['id'] ? 'selected' : '' ?>><?= e($ce['code'] . ' · ' . $ce['name']) ?></option><?php endforeach; ?></select>
    <label class="form-label">Group</label><select class="form-select mb-2" name="group_id" id="groupSel" data-selected="<?= (int)old('group_id', $c['group_id']) ?>"></select>
    <label class="form-label">Status</label><select class="form-select" name="status"><?= options(['active' => 'Active', 'inactive' => 'Inactive', 'blacklisted' => 'Blacklisted'], old('status', $c['status'])) ?></select>
   </fieldset>
  </div></div>
  <div class="card mb-3 d-none" id="dupCard"><div class="card-header text-danger"><i class="bi bi-exclamation-triangle"></i> Possible duplicates</div><div class="card-body" id="dupList"></div>
    <div class="card-body pt-0"><div class="form-check"><input class="form-check-input" type="checkbox" name="dup_override" id="dupOv" value="1"><label class="form-check-label small" for="dupOv">I have reviewed the duplicate warning; this is a different person (audited)</label></div></div></div>
  <div class="d-grid gap-2"><button class="btn btn-primary"><i class="bi bi-check2"></i> <?= e(t('common.save')) ?></button>
  <a class="btn btn-light" href="<?= $isNew ? url('customers') : url('customers/view', ['id' => $c['id']]) ?>"><?= e(t('common.cancel')) ?></a></div>
  <p class="small text-muted mt-2">NIC validation supports old (9 digits + V/X) and new (12 digit) formats and auto-fills date of birth and gender. It does not replace manual identity verification.</p>
 </div>
</div>
</form>
<?php
push_script('<script>
(function(){
  const nic=document.getElementById("nic"), mob=document.getElementById("mobile"), nm=document.getElementById("fullName");
  let tmr; const exclude=' . (int)($c['id'] ?? 0) . ';
  function check(){ clearTimeout(tmr); tmr=setTimeout(async()=>{
    const q=new URLSearchParams({r:"customers/dupcheck",nic:nic.value,mobile:mob.value,name:nm.value,exclude});
    const res=await (await fetch("index.php?"+q,{credentials:"same-origin"})).json();
    const info=document.getElementById("nicInfo");
    if(document.getElementById("idType").value==="nic" && nic.value){
      if(res.nic){ info.innerHTML="<span class=\"text-success\">Valid NIC · DOB "+res.nic.dob+" · "+res.nic.gender+"</span>";
        const dob=document.getElementById("dob"); if(!dob.value) dob.value=res.nic.dob;
        const g=document.getElementById("gender"); if(!g.value) g.value=res.nic.gender; }
      else info.innerHTML="<span class=\"text-danger\">Unrecognised NIC format</span>";
    } else info.textContent="";
    const card=document.getElementById("dupCard"), list=document.getElementById("dupList");
    if(res.matches.length){ card.classList.remove("d-none");
      list.innerHTML=res.matches.map(m=>"<div class=\"small\"><a target=\"_blank\" href=\"index.php?r=customers/view&id="+m.id+"\">"+m.customer_no+"</a> · "+m.full_name.replace(/</g,"&lt;")+" · "+(m.nic||"")+" · "+m.mobile+"</div>").join("");
    } else card.classList.add("d-none");
  },400); }
  [nic,mob,nm].forEach(el=>el.addEventListener("input",check)); if(nic.value) check();
})();
</script>');
?>
<?php push_script('<script>window.FC_GROUPS = ' . json_encode($groups, JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>' . <<<'JS'
<script>
(() => {
  const cs = document.getElementById('centerSel'), gs = document.getElementById('groupSel'), bs = document.querySelector('select[name=branch_id]');
  if (!cs) return;
  function fill() {
    const sel = gs.value || gs.dataset.selected; gs.innerHTML = '<option value="">-- No group --</option>';
    (window.FC_GROUPS || []).filter(g => String(g.center_id) === cs.value).forEach(g => { const o = new Option(g.code + ' · ' + g.name, g.id); if (String(g.id) === String(sel)) o.selected = true; gs.add(o); });
    gs.dataset.selected = '';
  }
  cs.addEventListener('change', () => { const o = cs.selectedOptions[0]; if (o && o.dataset.branch && bs) bs.value = o.dataset.branch; fill(); });
  fill();
})();
</script>
JS); ?>
<?php push_script(<<<'JS'
<script>
(function(){
  // Same rules as App\Services\NameService: "Herath Mudiyanselage Nimal Perera" -> "H.M.N. Perera" / "Nimal"
  const full = document.getElementById('fullName'), ini = document.getElementById('nameIni'), pref = document.getElementById('namePref');
  if (!full || !ini || !pref) return;
  const TITLES = ['mr','mrs','miss','ms','dr','rev','prof','mst','master'];
  const words = (s) => { const w = s.trim().split(/[\s,]+/).filter(Boolean); while (w.length && TITLES.includes(w[0].replace(/\.$/, '').toLowerCase())) w.shift(); return w; };
  const cap = (w) => w.charAt(0).toUpperCase() + w.slice(1);
  const isGe = (w) => w.length > 3 && (/ge$/i.test(w) || /ගේ$/.test(w));
  const first = (w) => { const m = w.match(/^.\p{M}*/u); return (m ? m[0] : w.charAt(0)).toUpperCase(); };
  const withInitials = (s) => { const w = words(s); if (!w.length) return ''; const last = cap(w.pop()); return (w.map((x) => first(x) + '.').join('') + ' ' + last).trim().slice(0, 50); };
  const preferred = (s) => { const w = words(s); let st = 0; w.forEach((y, i) => { if (isGe(y)) st = i + 1; }); return cap(w[st] || w[0] || '').slice(0, 100); };
  // A box follows the full name until someone types their own value in it.
  [[ini, withInitials], [pref, preferred]].forEach(([el, fn]) => { el.dataset.auto = el.value === '' || el.value === fn(full.value) ? '1' : ''; el.addEventListener('input', () => { el.dataset.auto = el.value === '' ? '1' : ''; }); });
  full.addEventListener('input', () => { [[ini, withInitials], [pref, preferred]].forEach(([el, fn]) => { if (el.dataset.auto === '1') el.value = fn(full.value); }); });
})();
</script>
JS); ?>
