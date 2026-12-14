<?php
/**
 * v1.8.1 - Update emails to company admins (designed template, resend, test, preview)
 * and automatic name with initials / preferred name for customers.
 */
use App\Core\DB;
use App\Core\Migrator;

return function (): void {
    Migrator::addColumn('system_updates', 'emailed_at', "DATETIME NULL AFTER notify_users");
    Migrator::addColumn('system_updates', 'emailed_count', "INT NOT NULL DEFAULT 0 AFTER emailed_at");

    // Existing customers: fill only empty name-with-initials / preferred-name fields from the full name.
    foreach (DB::all("SELECT id, full_name, initials, preferred_name FROM customers WHERE (initials IS NULL OR initials = '' OR preferred_name IS NULL OR preferred_name = '') AND full_name <> ''") as $c) {
        $set = [];
        if (($c['initials'] ?? '') === '') {
            $set['initials'] = \App\Services\NameService::withInitials($c['full_name']) ?: null;
        }
        if (($c['preferred_name'] ?? '') === '') {
            $set['preferred_name'] = \App\Services\NameService::preferred($c['full_name']) ?: null;
        }
        DB::update('customers', $set, ['id' => $c['id']]);
    }

    if (!DB::value("SELECT id FROM system_updates WHERE version = '1.8.1'")) {
        DB::insert('system_updates', [
            'version' => '1.8.1', 'from_version' => '1.8.0', 'title' => 'Name with initials and update emails',
            'notes' => "- **Name with initials** and **preferred name** are filled in for you from the customer's full name (you can still change them).\n- **Update emails**: every company admin now gets a clear email when FINCORE is updated, in their own language, listing what is new and what they need to do.",
            'status' => 'release_note', 'applied_at' => date('Y-m-d H:i:s'),
        ]);
    }
};
