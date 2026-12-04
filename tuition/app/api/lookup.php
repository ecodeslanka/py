<?php
// Create a grade / subject / teacher from inside a Select2 box.
$map = ['grade' => 'grades', 'subject' => 'subjects', 'teacher' => 'teachers'];
$table = $map[post('type')] ?? null;
$name = post('name');
if (!$table || $name === '') json_out(['ok' => false, 'error' => 'Name is required']);
$id = qv("SELECT id FROM `$table` WHERE name = ?", [$name]);
if (!$id) {
    q("INSERT INTO `$table` (name) VALUES (?)", [$name]);
    $id = db()->lastInsertId();
}
json_out(['ok' => true, 'id' => (int)$id, 'text' => $name]);
