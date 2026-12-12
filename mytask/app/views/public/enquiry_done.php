<section class="pub-section center" style="max-width:640px;padding:3rem 1rem">
  <div style="font-size:3rem"><?= icon('inbox') ?></div>
  <h1 style="color:var(--primary)">Enquiry received!</h1>
  <p>Thank you. <?= e(current_tenant()['name']) ?> will review your request and get back to you<?= is_industry('photography') ? ' with a quotation' : '' ?> shortly.</p>
  <a class="btn" href="<?= url('/business/' . current_tenant()['slug']) ?>">Back to <?= e(current_tenant()['name']) ?></a>
</section>
