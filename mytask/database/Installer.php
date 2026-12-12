<?php
/** Shared installer used by the web installer (public/install.php) and CLI (php database/install.php). */
class Installer
{
    public static function runSchema(PDO $pdo): void
    {
        $sql = file_get_contents(__DIR__ . '/schema.sql');
        $sql = preg_replace('/^--.*$/m', '', $sql);
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) $pdo->exec($stmt);
        // a fresh schema already contains every shipped migration
        foreach (glob(__DIR__ . '/migrations/*.sql') ?: [] as $f) $pdo->prepare('INSERT IGNORE INTO schema_migrations (migration) VALUES (?)')->execute([basename($f)]);
    }

    public static function seed(string $adminName, string $adminEmail, string $adminPassword, bool $demo = true): void
    {
        // Modules master list
        foreach (TemplateProvisioner::MODULES as $code => [$name, $cat]) {
            q('INSERT IGNORE INTO modules (code, name, category, is_core) VALUES (?,?,?,?)', [$code, $name, $cat, $cat === 'core' ? 1 : 0]);
        }

        // Super admin
        if (!val('SELECT id FROM users WHERE email=?', [$adminEmail])) {
            insert('users', ['name' => $adminName, 'email' => strtolower($adminEmail), 'password_hash' => password_hash($adminPassword, PASSWORD_DEFAULT), 'is_super_admin' => 1, 'platform_role' => 'super_admin']);
        }
        $adminId = (int) val('SELECT id FROM users WHERE email=?', [$adminEmail]);

        // Industries + templates (published v1)
        $industries = [
            ['salon', 'Salon & Beauty', 'Hair salons, barbershops, beauty salons, bridal salons and spa services.', 'scissors', 1],
            ['photography', 'Photography Studio', 'Portrait studios, wedding photographers, event photography and commercial studios.', 'camera', 2],
        ];
        foreach ($industries as [$code, $name, $desc, $icon, $order]) {
            if (val('SELECT id FROM industries WHERE code=?', [$code])) continue;
            $indId = insert('industries', ['name' => $name, 'code' => $code, 'description' => $desc, 'icon' => $icon, 'status' => 'published', 'display_order' => $order]);
            $cfg = TemplateProvisioner::defaultConfig($code);
            $tplId = insert('industry_templates', ['industry_id' => $indId, 'name' => $name . ' Template', 'code' => $code . '_default', 'description' => $desc,
                'icon' => $icon, 'status' => 'published', 'draft_config' => jenc($cfg), 'created_by' => $adminId]);
            $verId = insert('template_versions', ['template_id' => $tplId, 'version_no' => 1, 'config' => jenc($cfg), 'notes' => 'Initial release', 'published_by' => $adminId]);
            update('industry_templates', ['current_version_id' => $verId], 'id=?', [$tplId]);
            update('industries', ['default_template_id' => $tplId], 'id=?', [$indId]);
        }
        // Coming-soon industry examples (draft) to show the generator is generic
        foreach ([['clinic', 'Clinics & Consultants', 'heart'], ['tutor', 'Tutors & Classes', 'book']] as $i => [$code, $name, $icon]) {
            q('INSERT IGNORE INTO industries (name, code, description, icon, status, display_order) VALUES (?,?,?,?,"draft",?)', [$name, $code, 'Future template', $icon, 10 + $i]);
        }

        // Plans (amounts are examples - set real prices in Super Admin > Plans)
        $allModules = array_keys(TemplateProvisioner::MODULES);
        $plans = [
            ['Free Trial', 'trial', 'Explore core booking features with limited usage.', 0, 0, 0, 0, 14, 1,
                ['max_branches' => 1, 'max_staff' => 3, 'max_services' => 15, 'max_bookings_month' => 100, 'max_customers' => 300, 'storage_mb' => 100, 'gallery_images' => 20, 'email_quota' => 300, 'sms_quota' => 20, 'whatsapp_quota' => 50, 'max_users' => 3, 'enquiries_month' => 50],
                ['public_profile' => true, 'contact_page' => true, 'reviews' => true, 'custom_branding' => true, 'whatsapp' => true, 'sms' => true, 'analytics' => true, 'exports' => true, 'modules' => []]],
            ['Starter', 'starter', 'For a single small business.', 2900, 29000, 0, 5000, 0, 2,
                ['max_branches' => 1, 'max_staff' => 3, 'max_services' => 30, 'max_bookings_month' => 500, 'max_customers' => 2000, 'storage_mb' => 500, 'gallery_images' => 50, 'email_quota' => 2000, 'sms_quota' => 200, 'whatsapp_quota' => 500, 'max_users' => 4, 'enquiries_month' => 300],
                ['public_profile' => true, 'contact_page' => true, 'reviews' => true, 'custom_branding' => true, 'whatsapp' => true, 'sms' => true, 'exports' => true, 'modules' => []]],
            ['Professional', 'professional', 'For a growing salon or photography studio.', 5900, 59000, 0, 10000, 0, 3,
                ['max_branches' => 3, 'max_staff' => 15, 'max_services' => null, 'max_bookings_month' => 3000, 'max_customers' => null, 'storage_mb' => 5000, 'gallery_images' => 500, 'email_quota' => 10000, 'sms_quota' => 1000, 'whatsapp_quota' => 3000, 'max_users' => 20, 'enquiries_month' => null],
                ['public_profile' => true, 'contact_page' => true, 'reviews' => true, 'custom_branding' => true, 'remove_branding' => true, 'advanced_seo' => true, 'analytics' => true, 'whatsapp' => true, 'sms' => true, 'exports' => true, 'modules' => []]],
            ['Enterprise', 'enterprise', 'Multiple branches, custom modules and advanced support. Negotiated pricing.', 0, 0, 0, 0, 0, 4,
                ['max_branches' => null, 'max_staff' => null, 'max_services' => null, 'max_bookings_month' => null, 'max_customers' => null, 'storage_mb' => 50000, 'gallery_images' => null, 'email_quota' => null, 'sms_quota' => null, 'whatsapp_quota' => null, 'max_users' => null, 'enquiries_month' => null],
                ['public_profile' => true, 'contact_page' => true, 'reviews' => true, 'custom_branding' => true, 'remove_branding' => true, 'custom_domain' => true, 'advanced_seo' => true, 'analytics' => true, 'api_access' => true, 'whatsapp' => true, 'sms' => true, 'exports' => true, 'modules' => []]],
            ['One-Time License', 'onetime', 'Pay once. Terms must specify updates, support and hosting.', 0, 0, 150000, 0, 0, 5,
                ['max_branches' => 1, 'max_staff' => 10, 'max_services' => null, 'max_bookings_month' => null, 'max_customers' => null, 'storage_mb' => 2000, 'gallery_images' => 200, 'email_quota' => 5000, 'sms_quota' => 0, 'whatsapp_quota' => 0, 'max_users' => 10, 'enquiries_month' => null],
                ['public_profile' => true, 'contact_page' => true, 'reviews' => true, 'custom_branding' => true, 'exports' => true, 'modules' => []]],
        ];
        foreach ($plans as [$name, $code, $desc, $m, $a, $one, $setup, $trial, $order, $limits, $features]) {
            if (val('SELECT id FROM plans WHERE code=?', [$code])) continue;
            insert('plans', ['name' => $name, 'code' => $code, 'description' => $desc, 'currency' => 'LKR', 'monthly_price' => $m, 'annual_price' => $a, 'onetime_price' => $one,
                'setup_fee' => $setup, 'trial_days' => $trial, 'limits' => jenc($limits), 'features' => jenc($features), 'display_order' => $order,
                'support_tier' => $code === 'enterprise' ? 'Priority + onboarding' : 'Email', 'is_public' => $code === 'onetime' ? 0 : 1]);
        }

        self::seedNotificationTemplates();
        self::seedTutorials();

        foreach (['email_driver' => 'log', 'sms_driver' => 'log', 'whatsapp_driver' => 'log', 'mail_from_name' => 'MyTask', 'platform_currency' => 'LKR',
                     'platform_tax_pct' => '0', 'default_signup_plan' => 'trial', 'maintenance_mode' => '0', 'support_email' => $adminEmail] as $k => $v) {
            q('INSERT IGNORE INTO platform_settings (skey, svalue) VALUES (?,?)', [$k, $v]);
        }

        if ($demo) self::seedDemo();
    }

    public static function seedNotificationTemplates(): void
    {
        $t = [
            ['booking_received', 'customer', 'We received your booking {booking_reference}', "Hi {customer_name},\n\nThank you for booking with {business_name}.\nReference: {booking_reference}\n{service_name}\n{booking_date} at {booking_time}\nStatus: {booking_status}\n\nManage your booking: {manage_booking_url}"],
            ['booking_received', 'business', 'New booking {booking_reference}', "New booking received.\nCustomer: {customer_name}\nService: {service_name}\nWhen: {booking_date} {booking_time}\nStaff: {staff_name}\nRef: {booking_reference}"],
            ['booking_confirmed', 'customer', 'Your booking is confirmed – {booking_reference}', "Hi {customer_name}, your booking with {business_name} is confirmed.\n{service_name}\n{booking_date} at {booking_time}\n{staff_name}\nManage: {manage_booking_url}"],
            ['reminder', 'customer', 'Reminder: {service_name} on {booking_date}', "Hi {customer_name}, this is a reminder of your booking with {business_name} on {booking_date} at {booking_time}. Ref {booking_reference}. Need to change? {manage_booking_url}"],
            ['booking_rescheduled', 'customer', 'Your booking was rescheduled', "Hi {customer_name}, your booking {booking_reference} with {business_name} is now on {booking_date} at {booking_time}. {manage_booking_url}"],
            ['booking_rescheduled', 'business', 'Booking {booking_reference} rescheduled', "Booking {booking_reference} for {customer_name} moved to {booking_date} {booking_time}."],
            ['booking_cancelled', 'customer', 'Booking {booking_reference} cancelled', "Hi {customer_name}, your booking {booking_reference} with {business_name} on {booking_date} has been cancelled."],
            ['booking_cancelled', 'business', 'Booking {booking_reference} cancelled', "Booking {booking_reference} ({customer_name}, {booking_date} {booking_time}) was cancelled."],
            ['payment_received', 'customer', 'Payment received – {booking_reference}', "Hi {customer_name}, we received your payment of {amount_paid_now} for {booking_reference}. Total paid: {amount_paid}. Balance: {amount_due}. Receipt: {manage_booking_url}"],
            ['payment_received', 'business', 'Payment received – {booking_reference}', "Payment of {amount_paid_now} recorded for {booking_reference} ({customer_name}). Balance {amount_due}."],
            ['payment_due', 'customer', 'Balance due for {booking_reference}', "Hi {customer_name}, a balance of {amount_due} is due for your booking {booking_reference} on {booking_date}. Details: {payment_link}"],
            ['job_completed', 'customer', 'Thank you from {business_name}', "Hi {customer_name}, thank you for choosing {business_name}! Your booking {booking_reference} is complete."],
            ['review_request', 'customer', 'How was your experience at {business_name}?', "Hi {customer_name},\nThank you for choosing {business_name}. We hope you enjoyed your experience. Please share your feedback using this link: {review_link}. Your review helps our business improve. Thank you!"],
            ['enquiry_received', 'customer', 'We received your enquiry', "Hi {customer_name}, thank you for contacting {business_name}. {message}"],
            ['enquiry_received', 'business', 'New enquiry: {enquiry_subject}', "New enquiry from {customer_name}.\nSubject: {enquiry_subject}\n\nOpen MyTask to reply."],
            ['quotation_sent', 'customer', 'Your quotation from {business_name}', "Hi {customer_name}, {business_name} has sent you a quotation for {quotation_total}. View and accept it here: {quotation_link}"],
        ];
        foreach ($t as [$event, $recipient, $subject, $body]) {
            foreach (['email', 'sms', 'whatsapp'] as $ch) {
                if ($recipient === 'business' && $ch === 'sms') continue;
                if (val('SELECT id FROM notification_templates WHERE tenant_id IS NULL AND event=? AND channel=? AND recipient=?', [$event, $ch, $recipient])) continue;
                $b = $ch === 'email' ? $body : preg_replace("/\n+/", ' ', $body);
                insert('notification_templates', ['tenant_id' => null, 'event' => $event, 'channel' => $ch, 'recipient' => $recipient, 'subject' => $ch === 'email' ? $subject : null, 'body' => $b]);
            }
        }
    }

    public static function seedTutorials(): void
    {
        if (val('SELECT COUNT(*) FROM tutorials')) return;
        $cats = ['General' => 'all', 'Salon' => 'salon', 'Photography' => 'photography'];
        $ids = [];
        $i = 0;
        foreach ($cats as $c => $aud) $ids[$c] = insert('tutorial_categories', ['name' => $c, 'audience' => $aud, 'display_order' => $i++]);
        $list = [
            ['General', 'Register and start your trial', "1. Click **Start free trial** on the home page.\n2. Enter your name, email and password.\n3. Choose your industry (Salon or Photography) – MyTask sets up your modules, booking form and workflow automatically.\n4. Follow the setup wizard."],
            ['General', 'Configure your booking page', "Go to **Profile & Pages → Business profile**. Add your logo, cover image, description and choose which sections to show. Click **Publish** when ready and share your link or QR code."],
            ['General', 'Connect WhatsApp', "WhatsApp messages use the official WhatsApp Business Platform. Your platform administrator configures the provider. In **Notifications** choose which events send WhatsApp messages. Customers must give consent on the booking form."],
            ['General', 'Set SMS and email', "Open **Notifications** to enable email/SMS per event, set reminder timing (e.g. 24 and 2 hours before) and quiet hours. Use **Send test** to check delivery and **Logs** to see every message."],
            ['General', 'Manage payments', "Open a booking and use **Record payment** for deposits, part payments or full payments (cash, bank or card). Receipts are generated automatically and balances are tracked."],
            ['General', 'View reports and renew plan', "**Reports** shows bookings, revenue, outstanding balances, service performance, staff utilisation, cancellations and repeat customers. Export to CSV. **Billing** shows your plan, usage and invoices."],
            ['Salon', 'Create salon profile', "Add your salon name, address, opening hours and photos under **Settings** and **Profile & Pages**."],
            ['Salon', 'Add services and prices', "Go to **Services**. Create categories (Hair, Nails…) then add each service with its duration, price, deposit and buffer time."],
            ['Salon', 'Add staff and shifts', "Go to **Staff**. Add each stylist, tick the services they can perform and set weekly working hours. Use two rows for a split shift – the gap becomes a break."],
            ['Salon', 'Set staff availability', "Use **Calendar → Block time** for leave, holidays or breaks. Blocks remove availability from the online booking page instantly."],
            ['Salon', 'Manage appointments', "The dashboard shows today's appointments. Open one to confirm, check in, complete, reschedule or cancel. Walk-ins can be added from **New booking**."],
            ['Salon', 'Take deposits and payments', "Set a fixed or percentage deposit on each service. If **Require deposit online** is enabled, unpaid bookings are held for the configured time and released automatically."],
            ['Photography', 'Create photography profile', "Add your studio details, portfolio gallery and team profiles under **Profile & Pages**."],
            ['Photography', 'Create packages', "Under **Services & Packages** create packages with coverage hours, deliverables and deposit. Choose **Enquiry** mode for quote-only packages."],
            ['Photography', 'Add photographers/team', "Add photographers, assistants, videographers and editors under **Team**. Assign team members to each job from the booking page."],
            ['Photography', 'Set event availability', "Set studio hours for instant sessions. Event bookings check that the assigned team is free for the whole date range."],
            ['Photography', 'Manage enquiries and quotations', "New enquiries arrive in **Enquiries**. Create a quotation with line items, travel fee, discount and tax, then send the secure link. When the client accepts, a booking is created automatically."],
            ['Photography', 'Manage shoot and delivery stages', "Move jobs through Shoot Scheduled → Shoot Completed → Editing → Customer Selection → Final Production → Delivered. Track each deliverable with due dates under **Deliverables**."],
        ];
        foreach ($list as $n => [$cat, $title, $body]) {
            insert('tutorials', ['category_id' => $ids[$cat], 'title' => $title, 'slug' => slugify($title), 'type' => 'article', 'body' => $body,
                'audience' => $cats[$cat], 'status' => 'published', 'publish_at' => now_utc(), 'display_order' => $n]);
        }
        insert('tutorials', ['category_id' => $ids['General'], 'title' => 'Frequently asked questions', 'slug' => 'faq', 'type' => 'faq', 'audience' => 'all', 'status' => 'published',
            'body' => "**Is my data deleted when my trial ends?**\nNo. Your account becomes read-only until you choose a plan.\n\n**Can customers book without an account?**\nYes. Customers receive a secure link to view, reschedule or cancel.\n\n**Can I use my own domain?**\nCustom domains are available on eligible plans."]);
    }

    /** Demo businesses so the system can be explored immediately. */
    public static function seedDemo(): void
    {
        if (val('SELECT id FROM tenants WHERE slug="glow-salon"')) return;
        $trial = row('SELECT * FROM plans WHERE code="professional"');
        $demos = [
            ['salon', 'Glow Beauty Salon', 'glow-salon', 'owner@glow.test', 'Glow Owner', ['Nimali Perera' => 'Senior Stylist', 'Kasun Silva' => 'Barber', 'Dilani Fernando' => 'Beautician']],
            ['photography', 'Lens & Light Studio', 'lens-light', 'owner@lens.test', 'Lens Owner', ['Ruwan Jayasinghe' => 'Lead Photographer', 'Sachini De Silva' => 'Photographer', 'Tharindu Perera' => 'Videographer']],
        ];
        foreach ($demos as [$ind, $name, $slug, $email, $owner, $staff]) {
            $uid = insert('users', ['name' => $owner, 'email' => $email, 'password_hash' => password_hash('password', PASSWORD_DEFAULT)]);
            $tplId = (int) val('SELECT t.id FROM industry_templates t JOIN industries i ON i.id=t.industry_id WHERE i.code=? LIMIT 1', [$ind]);
            $tid = TemplateProvisioner::provision(['name' => $name, 'slug' => $slug, 'email' => $email, 'phone' => '0771234567', 'city' => 'Colombo'], $uid, $tplId, (int) $trial['id']);
            q('UPDATE subscriptions SET status="active", current_period_start=UTC_TIMESTAMP(), current_period_end=DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 YEAR) WHERE tenant_id=?', [$tid]);
            q('UPDATE invoices SET status="paid", amount_paid=total, paid_at=UTC_TIMESTAMP() WHERE tenant_id=?', [$tid]);
            update('tenants', ['status' => 'active', 'address' => '123 Galle Road', 'onboarding' => jenc(['step' => 'done', 'done' => ['profile', 'services', 'staff', 'availability', 'form', 'notifications', 'payments', 'branding', 'publish']])], 'id=?', [$tid]);
            $services = array_column(rows('SELECT id FROM services WHERE tenant_id=?', [$tid]), 'id');
            $colors = ['#2563eb', '#16a34a', '#db2777'];
            $i = 0;
            $staffIds = [];
            foreach ($staff as $sname => $role) {
                $sid = insert('staff', ['tenant_id' => $tid, 'name' => $sname, 'role_title' => $role, 'color' => $colors[$i++], 'bio' => "$role with years of experience."]);
                $staffIds[] = $sid;
                foreach ($services as $svc) insert('staff_services', ['staff_id' => $sid, 'service_id' => $svc, 'tenant_id' => $tid]);
                for ($d = 1; $d <= 6; $d++) {
                    insert('staff_schedules', ['tenant_id' => $tid, 'staff_id' => $sid, 'weekday' => $d, 'start_time' => '09:00:00', 'end_time' => '13:00:00']);
                    insert('staff_schedules', ['tenant_id' => $tid, 'staff_id' => $sid, 'weekday' => $d, 'start_time' => '14:00:00', 'end_time' => '18:00:00']);
                }
            }
            update('business_profiles', ['status' => 'published', 'published_at' => now_utc(), 'tagline' => $ind === 'salon' ? 'Look good, feel great' : 'Capturing moments that matter',
                'about' => $ind === 'salon' ? 'Glow is a friendly neighbourhood salon offering hair, skin and nail services by experienced stylists.' : 'Lens & Light is a Colombo photography studio specialising in weddings, portraits and commercial shoots.',
                'short_description' => $ind === 'salon' ? 'Hair • Skin • Nails' : 'Weddings • Portraits • Commercial', 'service_areas' => 'Colombo, Dehiwala, Mount Lavinia', 'languages' => 'English, Sinhala, Tamil'], 'tenant_id=?', [$tid]);
            foreach (['facebook' => 'https://facebook.com/', 'instagram' => 'https://instagram.com/'] as $p => $u) insert('profile_social_links', ['tenant_id' => $tid, 'platform' => $p, 'url' => $u]);

            // A few demo customers & bookings
            $tenant = row('SELECT * FROM tenants WHERE id=?', [$tid]);
            $tenant['cfg'] = jdec($tenant['config']);
            set_tenant($tenant, null);
            $customers = [['Amaya Wickramasinghe', '0711111111', 'amaya@example.com'], ['Chamath Rajapaksha', '0722222222', 'chamath@example.com'], ['Fathima Rizwan', '0733333333', 'fathima@example.com']];
            $tz = new DateTimeZone($tenant['timezone']);
            $n = 0;
            foreach ($customers as $k => [$cn, $cp, $ce]) {
                $cid = BookingService::findOrCreateCustomer($tid, ['name' => $cn, 'phone' => $cp, 'email' => $ce]);
                BookingService::recordConsent($tid, $cid, 'transactional', true, 'demo');
                for ($j = 0; $j < 2; $j++) {
                    $date = new DateTime('now', $tz);
                    $date->modify(($j === 0 ? '-' : '+') . (3 + $k * 2 + $j) . ' days');
                    if ((int) $date->format('w') === 0) $date->modify('+1 day');
                    try {
                        $b = BookingService::create($tenant, ['customer_id' => $cid, 'service_ids' => [$services[$n % 2]], 'staff_id' => $staffIds[$k], 'date' => $date->format('Y-m-d'),
                            'time' => sprintf('%02d:00', 10 + $k), 'source' => 'demo', 'ignore_hours' => true, 'status' => 'confirmed'], 'user', $uid);
                        if ($j === 0) {
                            $done = $tenant['cfg']['workflow']['complete_status'];
                            q('UPDATE bookings SET status=?, completed_at=UTC_TIMESTAMP(), amount_paid=total WHERE id=?', [$done, $b['id']]);
                            insert('payments', ['tenant_id' => $tid, 'booking_id' => $b['id'], 'customer_id' => $cid, 'receipt_no' => 'RC-D' . $b['id'], 'type' => 'full', 'method' => 'cash', 'amount' => $b['total'], 'currency' => 'LKR', 'received_at' => now_utc()]);
                            if ($k < 2) insert('reviews', ['tenant_id' => $tid, 'booking_id' => $b['id'], 'customer_id' => $cid, 'rating' => 5 - $k, 'review_text' => $k ? 'Very professional service, will come again.' : 'Absolutely loved it! Friendly team and great results.', 'display_name' => explode(' ', $cn)[0], 'status' => 'approved', 'is_verified' => 1, 'verified_at' => now_utc()]);
                        }
                    } catch (Throwable $e) { /* skip demo collision */ }
                    $n++;
                }
            }
            if ($ind === 'photography') {
                $cid = BookingService::findOrCreateCustomer($tid, ['name' => 'Ishara & Dinesh', 'phone' => '0744444444', 'email' => 'ishara@example.com']);
                insert('enquiries', ['tenant_id' => $tid, 'customer_id' => $cid, 'source' => 'booking_page', 'service_id' => $services[2] ?? null, 'event_type' => 'Wedding',
                    'event_date' => (new DateTime('+90 days'))->format('Y-m-d'), 'venue' => 'Cinnamon Grand, Colombo', 'budget_range' => '150,000 – 300,000', 'guest_count' => 250,
                    'message' => 'We are looking for full-day wedding coverage with an album.', 'status' => 'new', 'subject' => 'Wedding photography']);
            }
            set_tenant(null);
        }
    }
}
