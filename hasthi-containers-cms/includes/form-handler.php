<?php
/* Shared form handler for contact.php and quote.php
   - Saves every enquiry in the database (Admin → Enquiries)
   - Emails it to the "Send website enquiries to" address using PHP mail()
*/
require_once __DIR__ . '/init.php';

$form = ['ok' => false, 'error' => '', 'old' => []];

function handle_form($type, array $fields, array $required) {
    global $form;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

    if (!empty($_POST['website']) || !csrf_ok()) { $form['error'] = 'Your session expired. Please try again.'; return; }
    $data = [];
    foreach ($fields as $f) $data[$f] = trim(strip_tags($_POST[$f] ?? ''));
    $form['old'] = $data;

    foreach ($required as $r) if ($data[$r] === '') { $form['error'] = 'Please fill in all required fields.'; return; }
    if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) { $form['error'] = 'Please enter a valid email address.'; return; }

    $extra = array_diff_key($data, array_flip(['name', 'phone', 'email']));
    q('INSERT INTO enquiries (type, name, phone, email, data) VALUES (?, ?, ?, ?, ?)',
      [$type, $data['name'] ?? '', $data['phone'] ?? '', $data['email'] ?? '', json_encode($extra, JSON_UNESCAPED_UNICODE)]);

    $to = s('notify_email') ?: s('email');
    if ($to) {
        $body = "New $type enquiry from the website\n\n";
        foreach ($data as $k => $v) $body .= ucfirst(str_replace('_', ' ', $k)) . ": $v\n";
        $host = preg_replace('/[^a-z0-9.-]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
        $headers  = "From: " . preg_replace('/[\r\n]/', '', s('site_name')) . " Website <no-reply@$host>\r\n";
        if (!empty($data['email'])) $headers .= "Reply-To: {$data['email']}\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        @mail($to, "Website $type: " . preg_replace('/[\r\n]/', '', $data['name'] ?? ''), $body, $headers);
    }

    $form['ok'] = true;
    $form['old'] = [];
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

function old($k) { global $form; return e($form['old'][$k] ?? ''); }
