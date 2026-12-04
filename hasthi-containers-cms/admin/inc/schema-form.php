<?php
/* Shared save + render for Site Settings and Page Content (key/value settings) */
function save_schema_fields(array $fields) {
    $errors = [];
    foreach ($fields as $key => $def) {
        if (!array_key_exists($key, $_POST['f'] ?? []) && $def[1] !== 'image') continue;
        $old = s($key);
        [$v, $err] = field_value($key, $def, $old);
        if ($err) { $errors[] = $err; continue; }
        save_setting($key, $v);
        if ($def[1] === 'image' && $old !== $v) delete_upload($old);
    }
    return $errors;
}
function render_schema_group(array $group) {
    echo '<div class="form-grid">';
    foreach ($group['fields'] as $key => $def) field($key, $def, s($key));
    echo '</div>';
}
