<?php
// Create a grade / subject / teacher from inside a Select2 box.
$map = ['grade' => 'grades', 'subject' => 'subjects', 'teacher' => 'teachers'];
$table = $map[post('type')] ?? null;
$name = post('name');
if (!$table || $name === '') json_out(['ok' => false, 'error' => 'Name is required']);
require_perm("$table.create", true);
$id = qv("SELECT id FROM `$table` WHERE name = ? AND institute_id = ?", [$name, iid()]);
if (!$id) {
    q("INSERT INTO `$table` (institute_id, name) VALUES (?, ?)", [iid(), $name]);
    $id = db()->lastInsertId();
    audit('create', post('type'), (int)$id, 'Added ' . post('type') . " $name (created inside a select box)");
}
json_out(['ok' => true, 'id' => (int)$id, 'text' => $name]);
