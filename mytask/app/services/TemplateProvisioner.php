<?php
/**
 * Industry templates: default configurations, provisioning a tenant from a published template version,
 * and safe migrations of tenants to newer template versions.
 */
class TemplateProvisioner
{
    /** Master list of modules a template can activate. */
    public const MODULES = [
        'services' => ['Service catalogue', 'core'],
        'staff' => ['Staff & skills', 'core'],
        'appointments' => ['Appointment booking', 'core'],
        'multi_service' => ['Multi-service booking', 'salon'],
        'resources' => ['Resources / equipment', 'core'],
        'customer_history' => ['Customer history & treatment notes', 'core'],
        'offers' => ['Packages, vouchers & promo codes', 'salon'],
        'walk_ins' => ['Walk-ins & waitlist', 'salon'],
        'payments' => ['Payments & receipts', 'core'],
        'deposits' => ['Deposits', 'core'],
        'rebooking' => ['Rebooking prompts', 'salon'],
        'packages' => ['Photography packages', 'photography'],
        'events' => ['Event details & multi-day bookings', 'photography'],
        'enquiries' => ['Enquiries & leads', 'photography'],
        'quotations' => ['Quotation builder', 'photography'],
        'team' => ['Team assignment', 'photography'],
        'deliverables' => ['Deliverables & delivery tracking', 'photography'],
        'milestones' => ['Shoot schedule & milestones', 'photography'],
        'customer_files' => ['Customer files & reference uploads', 'photography'],
        'gallery' => ['Gallery / portfolio', 'pages'],
        'public_profile' => ['Business profile page', 'pages'],
        'contact_page' => ['Contact page', 'pages'],
        'reviews' => ['Customer reviews', 'pages'],
        'notifications' => ['Notifications & automation', 'core'],
        'reports' => ['Reports & analytics', 'core'],
        'branches' => ['Branches / locations', 'core'],
    ];

    public const FIELD_TYPES = ['text', 'textarea', 'number', 'date', 'time', 'select', 'multiselect', 'checkbox', 'radio', 'file', 'image', 'phone', 'email'];
    public const PRICING_MODELS = ['fixed', 'starting_from', 'hourly', 'per_person', 'quote', 'free'];

    public static function defaultConfig(string $industry): array
    {
        $common = [
            'notifications' => [
                'events' => [
                    'booking_received' => ['customer' => ['email', 'whatsapp'], 'business' => ['email']],
                    'booking_confirmed' => ['customer' => ['email', 'whatsapp'], 'business' => []],
                    'reminder' => ['customer' => ['whatsapp', 'sms'], 'business' => []],
                    'booking_rescheduled' => ['customer' => ['email', 'whatsapp'], 'business' => ['email']],
                    'booking_cancelled' => ['customer' => ['email', 'whatsapp'], 'business' => ['email']],
                    'payment_received' => ['customer' => ['email'], 'business' => ['email']],
                    'payment_due' => ['customer' => ['email'], 'business' => []],
                    'job_completed' => ['customer' => ['email'], 'business' => []],
                    'review_request' => ['customer' => ['whatsapp', 'email'], 'business' => []],
                    'enquiry_received' => ['customer' => ['email'], 'business' => ['email']],
                    'quotation_sent' => ['customer' => ['email', 'whatsapp'], 'business' => []],
                ],
                'reminder_hours' => [24, 2],
                'quiet_hours' => ['start' => '21:00', 'end' => '08:00'],
                'fallback_to_sms' => true,
                'max_attempts' => 5,
            ],
            'review' => ['enabled' => true, 'auto_publish' => false, 'invite_delay_hours' => 2, 'public_form' => false,
                'dimensions' => ['service_quality' => 'Service quality', 'communication' => 'Communication', 'punctuality' => 'Punctuality'],
                'show_name' => true, 'show_date' => true, 'show_summary' => true],
        ];

        if ($industry === 'photography') {
            return array_merge($common, [
                'industry' => 'photography',
                'terminology' => ['staff' => 'Photographer', 'staff_plural' => 'Team', 'service' => 'Service', 'services' => 'Services & Packages',
                    'booking' => 'Job', 'bookings' => 'Jobs & Bookings', 'customer' => 'Client', 'customers' => 'Clients'],
                'modules' => ['services', 'packages', 'staff', 'appointments', 'events', 'enquiries', 'quotations', 'team', 'resources',
                    'deliverables', 'milestones', 'customer_files', 'payments', 'deposits', 'gallery', 'public_profile', 'contact_page',
                    'reviews', 'notifications', 'reports', 'customer_history'],
                'booking' => ['slot_interval' => 30, 'lead_time_min' => 1440, 'horizon_days' => 365, 'auto_confirm' => false,
                    'allow_staff_choice' => false, 'allow_multi_service' => false, 'require_email' => true, 'allow_same_day' => false,
                    'cancel_cutoff_hours' => 72, 'reschedule_cutoff_hours' => 72, 'deposit_hold_minutes' => 1440, 'require_deposit_online' => false,
                    'waitlist' => false, 'branch_selection' => false, 'capacity' => 1, 'max_events_per_day' => 2,
                    'modes' => ['instant', 'package', 'enquiry', 'multi_day', 'location'], 'date_hold_days' => 3, 'quote_validity_days' => 14,
                    'default_tax_pct' => 0, 'travel_fee_per_km' => 0, 'travel_buffer_min' => 60, 'max_upload_mb' => 8,
                    'policies' => "A booking deposit secures your date. Balance is due on or before the shoot date. Cancellations within 72 hours are non-refundable."],
                'form_fields' => [
                    ['key' => 'photography_type', 'label' => 'Photography type', 'type' => 'select', 'required' => true, 'visible' => true,
                        'options' => ['Portrait', 'Passport', 'Family', 'Pre-shoot', 'Wedding', 'Event', 'Product', 'Commercial'], 'help' => ''],
                    ['key' => 'event_type', 'label' => 'Event type', 'type' => 'text', 'required' => false, 'visible' => true, 'options' => [], 'help' => 'e.g. Wedding, Birthday, Corporate'],
                    ['key' => 'venue', 'label' => 'Venue / location', 'type' => 'textarea', 'required' => false, 'visible' => true, 'options' => [], 'help' => 'Address and venue name (event bookings)'],
                    ['key' => 'indoor_outdoor', 'label' => 'Indoor / outdoor', 'type' => 'radio', 'required' => false, 'visible' => true, 'options' => ['Indoor', 'Outdoor', 'Both'], 'help' => ''],
                    ['key' => 'guest_count', 'label' => 'Estimated guest count', 'type' => 'number', 'required' => false, 'visible' => true, 'options' => [], 'help' => ''],
                    ['key' => 'special_requirements', 'label' => 'Special requirements', 'type' => 'textarea', 'required' => false, 'visible' => true, 'options' => [], 'help' => ''],
                    ['key' => 'reference_files', 'label' => 'Reference images / mood board', 'type' => 'file', 'required' => false, 'visible' => true, 'options' => [], 'help' => 'JPG, PNG or PDF'],
                    ['key' => 'preferred_contact', 'label' => 'Preferred contact method', 'type' => 'select', 'required' => false, 'visible' => true, 'options' => ['WhatsApp', 'Phone call', 'Email'], 'help' => ''],
                ],
                'workflow' => [
                    'initial' => 'pending', 'auto_confirm_status' => 'confirmed', 'deposit_status' => 'awaiting_deposit', 'complete_status' => 'delivered',
                    'statuses' => [
                        ['key' => 'pending', 'label' => 'New Booking Request', 'color' => '#f59e0b', 'blocking' => true, 'final' => false],
                        ['key' => 'awaiting_deposit', 'label' => 'Awaiting Deposit', 'color' => '#f97316', 'blocking' => true, 'final' => false],
                        ['key' => 'confirmed', 'label' => 'Confirmed', 'color' => '#2563eb', 'blocking' => true, 'final' => false, 'notify' => 'booking_confirmed'],
                        ['key' => 'shoot_scheduled', 'label' => 'Shoot Scheduled', 'color' => '#4f46e5', 'blocking' => true, 'final' => false],
                        ['key' => 'shoot_completed', 'label' => 'Shoot Completed', 'color' => '#7c3aed', 'blocking' => true, 'final' => false],
                        ['key' => 'editing', 'label' => 'Editing', 'color' => '#9333ea', 'blocking' => true, 'final' => false],
                        ['key' => 'customer_selection', 'label' => 'Customer Selection', 'color' => '#c026d3', 'blocking' => true, 'final' => false],
                        ['key' => 'final_production', 'label' => 'Final Production', 'color' => '#db2777', 'blocking' => true, 'final' => false],
                        ['key' => 'delivered', 'label' => 'Delivered', 'color' => '#16a34a', 'blocking' => true, 'final' => false, 'notify' => 'job_completed', 'review' => true],
                        ['key' => 'closed', 'label' => 'Closed', 'color' => '#15803d', 'blocking' => true, 'final' => true],
                        ['key' => 'lost', 'label' => 'Lost', 'color' => '#6b7280', 'blocking' => false, 'final' => true],
                        ['key' => 'cancelled', 'label' => 'Cancelled', 'color' => '#6b7280', 'blocking' => false, 'final' => true, 'notify' => 'booking_cancelled'],
                        ['key' => 'refunded', 'label' => 'Refunded', 'color' => '#dc2626', 'blocking' => false, 'final' => true],
                    ],
                    'transitions' => [
                        'pending' => ['awaiting_deposit', 'confirmed', 'cancelled', 'lost'],
                        'awaiting_deposit' => ['confirmed', 'cancelled', 'lost'],
                        'confirmed' => ['shoot_scheduled', 'shoot_completed', 'cancelled'],
                        'shoot_scheduled' => ['shoot_completed', 'cancelled'],
                        'shoot_completed' => ['editing', 'customer_selection', 'final_production', 'delivered'],
                        'editing' => ['customer_selection', 'final_production', 'delivered'],
                        'customer_selection' => ['final_production', 'editing', 'delivered'],
                        'final_production' => ['delivered'],
                        'delivered' => ['closed'],
                        'closed' => [],
                        'cancelled' => ['refunded'],
                        'lost' => [], 'refunded' => [],
                    ],
                    'staff_allowed' => ['shoot_scheduled', 'shoot_completed', 'editing', 'customer_selection', 'final_production', 'delivered'],
                ],
                'enquiry_statuses' => ['new' => 'New Enquiry', 'contacted' => 'Contacted', 'in_progress' => 'Quotation Draft', 'quoted' => 'Quotation Sent / Awaiting Customer', 'converted' => 'Accepted', 'lost' => 'Lost', 'closed' => 'Closed'],
                'team_roles' => ['lead' => 'Lead photographer', 'assistant' => 'Assistant', 'videographer' => 'Videographer', 'editor' => 'Editor', 'drone' => 'Drone operator'],
                'page' => ['theme' => 'elegant', 'sections' => ['hero', 'about', 'services', 'gallery', 'team', 'reviews', 'hours', 'contact', 'policies'],
                    'cta' => 'quote', 'cta_label' => 'Check Availability'],
                'sample_categories' => ['Studio Sessions', 'Weddings & Events', 'Commercial'],
                'sample_services' => [
                    ['category' => 'Studio Sessions', 'kind' => 'service', 'name' => 'Studio Portrait Session', 'duration' => 60, 'price' => 15000, 'price_type' => 'fixed', 'deposit_type' => 'percent', 'deposit_value' => 25, 'mode' => 'instant'],
                    ['category' => 'Studio Sessions', 'kind' => 'service', 'name' => 'Passport Photos', 'duration' => 15, 'price' => 1500, 'price_type' => 'fixed', 'deposit_type' => 'none', 'deposit_value' => 0, 'mode' => 'instant'],
                    ['category' => 'Weddings & Events', 'kind' => 'package', 'name' => 'Wedding Silver Package', 'duration' => 480, 'price' => 150000, 'price_type' => 'starting_from', 'deposit_type' => 'percent', 'deposit_value' => 30, 'mode' => 'enquiry', 'coverage_hours' => 8, 'deliverables' => "300 edited photos\nOnline gallery\n1 photo album (30 pages)"],
                    ['category' => 'Weddings & Events', 'kind' => 'package', 'name' => 'Pre-shoot Package', 'duration' => 180, 'price' => 45000, 'price_type' => 'fixed', 'deposit_type' => 'percent', 'deposit_value' => 30, 'mode' => 'instant', 'coverage_hours' => 3, 'deliverables' => "80 edited photos\nOnline gallery"],
                    ['category' => 'Commercial', 'kind' => 'service', 'name' => 'Product Photography', 'duration' => 120, 'price' => 0, 'price_type' => 'quote', 'deposit_type' => 'none', 'deposit_value' => 0, 'mode' => 'enquiry'],
                ],
            ]);
        }

        // Salon (default)
        return array_merge($common, [
            'industry' => 'salon',
            'terminology' => ['staff' => 'Stylist', 'staff_plural' => 'Staff', 'service' => 'Service', 'services' => 'Services',
                'booking' => 'Appointment', 'bookings' => 'Appointments', 'customer' => 'Client', 'customers' => 'Clients'],
            'modules' => ['services', 'staff', 'appointments', 'multi_service', 'resources', 'customer_history', 'offers', 'walk_ins',
                'payments', 'deposits', 'rebooking', 'gallery', 'public_profile', 'contact_page', 'reviews', 'notifications', 'reports'],
            'booking' => ['slot_interval' => 15, 'lead_time_min' => 60, 'horizon_days' => 60, 'auto_confirm' => true,
                'allow_staff_choice' => true, 'allow_multi_service' => true, 'require_email' => false, 'allow_same_day' => true,
                'cancel_cutoff_hours' => 12, 'reschedule_cutoff_hours' => 12, 'deposit_hold_minutes' => 60, 'require_deposit_online' => false,
                'waitlist' => true, 'branch_selection' => false, 'capacity' => 1, 'max_events_per_day' => 0,
                'modes' => ['instant'], 'rebook_after_days' => 28, 'late_arrival_minutes' => 15, 'default_tax_pct' => 0, 'max_upload_mb' => 5,
                'policies' => "Please arrive 5 minutes early. Late arrivals of more than 15 minutes may need to be rescheduled. Please cancel at least 12 hours in advance."],
            'form_fields' => [
                ['key' => 'special_request', 'label' => 'Special request', 'type' => 'textarea', 'required' => false, 'visible' => true, 'options' => [], 'help' => ''],
                ['key' => 'first_visit', 'label' => 'Is this your first visit?', 'type' => 'radio', 'required' => false, 'visible' => true, 'options' => ['Yes', 'No'], 'help' => ''],
            ],
            'workflow' => [
                'initial' => 'pending', 'auto_confirm_status' => 'confirmed', 'deposit_status' => 'awaiting_deposit', 'complete_status' => 'completed',
                'statuses' => [
                    ['key' => 'pending', 'label' => 'Waiting Confirmation', 'color' => '#f59e0b', 'blocking' => true, 'final' => false],
                    ['key' => 'awaiting_deposit', 'label' => 'Awaiting Deposit', 'color' => '#f97316', 'blocking' => true, 'final' => false],
                    ['key' => 'confirmed', 'label' => 'Confirmed', 'color' => '#2563eb', 'blocking' => true, 'final' => false, 'notify' => 'booking_confirmed'],
                    ['key' => 'checked_in', 'label' => 'Checked In', 'color' => '#7c3aed', 'blocking' => true, 'final' => false],
                    ['key' => 'completed', 'label' => 'Completed', 'color' => '#16a34a', 'blocking' => true, 'final' => true, 'notify' => 'job_completed', 'review' => true],
                    ['key' => 'cancelled', 'label' => 'Cancelled', 'color' => '#6b7280', 'blocking' => false, 'final' => true, 'notify' => 'booking_cancelled'],
                    ['key' => 'no_show', 'label' => 'No-show', 'color' => '#dc2626', 'blocking' => false, 'final' => true],
                ],
                'transitions' => [
                    'pending' => ['confirmed', 'awaiting_deposit', 'cancelled'],
                    'awaiting_deposit' => ['confirmed', 'cancelled'],
                    'confirmed' => ['checked_in', 'completed', 'cancelled', 'no_show'],
                    'checked_in' => ['completed', 'cancelled'],
                    'completed' => [], 'cancelled' => [], 'no_show' => [],
                ],
                'staff_allowed' => ['checked_in', 'completed', 'no_show'],
            ],
            'page' => ['theme' => 'fresh', 'sections' => ['hero', 'about', 'services', 'team', 'gallery', 'hours', 'reviews', 'contact', 'policies'],
                'cta' => 'book', 'cta_label' => 'Book Appointment'],
            'sample_categories' => ['Hair', 'Skin & Face', 'Nails'],
            'sample_services' => [
                ['category' => 'Hair', 'kind' => 'service', 'name' => 'Haircut', 'duration' => 30, 'price' => 1500, 'price_type' => 'fixed', 'deposit_type' => 'none', 'deposit_value' => 0, 'buffer_after' => 5],
                ['category' => 'Hair', 'kind' => 'service', 'name' => 'Hair Colour', 'duration' => 120, 'price' => 8500, 'price_type' => 'starting_from', 'deposit_type' => 'fixed', 'deposit_value' => 2000, 'buffer_after' => 10],
                ['category' => 'Skin & Face', 'kind' => 'service', 'name' => 'Facial', 'duration' => 60, 'price' => 4500, 'price_type' => 'fixed', 'deposit_type' => 'none', 'deposit_value' => 0, 'buffer_after' => 10],
                ['category' => 'Nails', 'kind' => 'service', 'name' => 'Manicure', 'duration' => 45, 'price' => 2500, 'price_type' => 'fixed', 'deposit_type' => 'none', 'deposit_value' => 0],
            ],
        ]);
    }

    /** Validate a template configuration before publishing. Returns list of errors. */
    public static function validate(array $cfg): array
    {
        $errors = [];
        if (empty($cfg['industry'])) $errors[] = 'Industry code is missing.';
        if (empty($cfg['modules'])) $errors[] = 'Select at least one module.';
        foreach (($cfg['modules'] ?? []) as $m) if (!isset(self::MODULES[$m])) $errors[] = "Unknown module: $m";
        $keys = [];
        foreach (($cfg['form_fields'] ?? []) as $f) {
            if (empty($f['key']) || !preg_match('/^[a-z][a-z0-9_]*$/', $f['key'])) $errors[] = 'Form field keys must be lower_snake_case: ' . ($f['key'] ?? '?');
            if (in_array($f['key'] ?? '', $keys, true)) $errors[] = 'Duplicate form field key: ' . $f['key'];
            $keys[] = $f['key'] ?? '';
            if (!in_array($f['type'] ?? '', self::FIELD_TYPES, true)) $errors[] = 'Invalid field type for ' . ($f['key'] ?? '?');
            if (in_array($f['type'] ?? '', ['select', 'multiselect', 'radio'], true) && empty($f['options'])) $errors[] = 'Field "' . $f['key'] . '" needs options.';
        }
        $statusKeys = array_column($cfg['workflow']['statuses'] ?? [], 'key');
        if (!$statusKeys) $errors[] = 'Workflow needs at least one status.';
        foreach (['initial', 'complete_status'] as $k) {
            if (!empty($cfg['workflow'][$k]) && !in_array($cfg['workflow'][$k], $statusKeys, true)) $errors[] = "Workflow $k status '{$cfg['workflow'][$k]}' is not defined.";
        }
        if (!in_array('cancelled', $statusKeys, true)) $errors[] = 'Workflow must include a "cancelled" status.';
        foreach (($cfg['workflow']['transitions'] ?? []) as $from => $tos) {
            if (!in_array($from, $statusKeys, true)) $errors[] = "Transition from unknown status: $from";
            foreach ((array) $tos as $to) if (!in_array($to, $statusKeys, true)) $errors[] = "Transition to unknown status: $to";
        }
        foreach (['slot_interval', 'horizon_days'] as $k) {
            if (isset($cfg['booking'][$k]) && (int) $cfg['booking'][$k] <= 0) $errors[] = "Booking setting $k must be positive.";
        }
        $allowedVars = NotificationService::VARIABLES;
        foreach (($cfg['notification_templates'] ?? []) as $t) {
            preg_match_all('/\{([a-z_]+)\}/', $t['body'] ?? '', $mm);
            foreach ($mm[1] as $v) if (!in_array($v, $allowedVars, true)) $errors[] = "Unknown placeholder {{$v}} in template.";
        }
        return array_values(array_unique($errors));
    }

    /**
     * Provision a new business from a published template (spec 14.1). Runs in a transaction.
     * @return int tenant id
     */
    public static function provision(array $data, int $ownerUserId, int $templateId, int $planId, bool $withSamples = true): int
    {
        return transaction(function () use ($data, $ownerUserId, $templateId, $planId, $withSamples) {
            $tpl = row('SELECT * FROM industry_templates WHERE id=?', [$templateId]);
            if (!$tpl || !$tpl['current_version_id']) throw new RuntimeException('Template is not published.');
            $ver = row('SELECT * FROM template_versions WHERE id=?', [$tpl['current_version_id']]);
            $cfg = jdec($ver['config']);
            $plan = row('SELECT * FROM plans WHERE id=? AND is_active=1', [$planId]);
            if (!$plan) throw new RuntimeException('Plan not available.');

            // Activate only modules permitted by the selected plan
            $features = jdec($plan['features']);
            if (!empty($features['modules'])) $cfg['modules'] = array_values(array_intersect($cfg['modules'], $features['modules']));

            $slug = self::uniqueSlug($data['slug'] ?? $data['name']);
            $tenantId = insert('tenants', [
                'uuid' => uuid4(), 'name' => $data['name'], 'slug' => $slug,
                'industry_id' => $tpl['industry_id'], 'template_id' => $tpl['id'], 'template_version_id' => $ver['id'],
                'config' => jenc($cfg), 'config_defaults' => $ver['config'],
                'timezone' => $data['timezone'] ?? 'Asia/Colombo', 'currency' => $data['currency'] ?? $plan['currency'],
                'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null, 'whatsapp' => $data['phone'] ?? null,
                'city' => $data['city'] ?? null, 'status' => 'trial',
                'onboarding' => jenc(['step' => 'profile', 'done' => []]),
            ]);
            insert('tenant_users', ['tenant_id' => $tenantId, 'user_id' => $ownerUserId, 'role' => 'owner']);

            // Default business hours: Mon-Sat 09:00-18:00
            for ($d = 1; $d <= 6; $d++) insert('business_hours', ['tenant_id' => $tenantId, 'weekday' => $d, 'open_time' => '09:00:00', 'close_time' => '18:00:00']);

            // Sample catalogue (owner can change everything; values are not hardcoded in the engine)
            if ($withSamples) {
                $catIds = [];
                foreach (($cfg['sample_categories'] ?? []) as $i => $c) $catIds[$c] = insert('service_categories', ['tenant_id' => $tenantId, 'name' => $c, 'display_order' => $i]);
                foreach (($cfg['sample_services'] ?? []) as $i => $s) {
                    insert('services', [
                        'tenant_id' => $tenantId, 'category_id' => $catIds[$s['category']] ?? null, 'kind' => $s['kind'] ?? 'service',
                        'name' => $s['name'], 'duration_min' => $s['duration'], 'price' => $s['price'], 'price_type' => $s['price_type'],
                        'deposit_type' => $s['deposit_type'], 'deposit_value' => $s['deposit_value'],
                        'buffer_after' => $s['buffer_after'] ?? 0, 'booking_mode' => $s['mode'] ?? 'instant',
                        'coverage_hours' => $s['coverage_hours'] ?? null, 'deliverables' => $s['deliverables'] ?? null, 'display_order' => $i,
                    ]);
                }
            }

            // Booking page draft + contact page
            $page = $cfg['page'] ?? [];
            insert('business_profiles', [
                'tenant_id' => $tenantId, 'status' => 'draft', 'theme' => $page['theme'] ?? 'fresh',
                'primary_cta' => $page['cta'] ?? 'book', 'cta_label' => $page['cta_label'] ?? null,
                'sections' => jenc(array_map(fn($k) => ['key' => $k, 'visible' => true], $page['sections'] ?? [])),
                'tagline' => $data['tagline'] ?? null, 'policies' => $cfg['booking']['policies'] ?? null,
                'seo_title' => $data['name'],
            ]);
            insert('contact_pages', [
                'tenant_id' => $tenantId, 'heading' => 'Contact ' . $data['name'],
                'intro' => 'Send us a message and we will get back to you shortly.',
                'fields_config' => jenc(PageService::defaultContactFields($cfg['industry'] ?? 'salon')),
                'auto_reply' => 'Thank you for contacting {business_name}. We have received your message and will reply soon.',
            ]);

            SubscriptionService::start($tenantId, $plan);
            audit('tenant.provisioned', 'tenant', $tenantId, ['template' => $tpl['code'], 'version' => $ver['version_no'], 'plan' => $plan['code']], $tenantId);
            return $tenantId;
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreTenant = null): string
    {
        $base = substr(slugify($name), 0, 100);
        $reserved = ['admin', 'app', 'api', 'login', 'register', 'help', 'www', 'mail', 'book', 'business'];
        if (in_array($base, $reserved, true)) $base .= '-biz';
        $slug = $base; $i = 2;
        while (val('SELECT id FROM tenants WHERE slug=?' . ($ignoreTenant ? ' AND id<>' . (int) $ignoreTenant : ''), [$slug])) $slug = $base . '-' . $i++;
        return $slug;
    }

    /**
     * Compute what migrating a tenant to the latest template version would change (spec 3.3).
     * Only settings the tenant never touched (still equal to their original defaults) are updated automatically.
     */
    public static function migrationPlan(array $tenant): array
    {
        $tpl = row('SELECT * FROM industry_templates WHERE id=?', [$tenant['template_id']]);
        if (!$tpl || !$tpl['current_version_id'] || $tpl['current_version_id'] == $tenant['template_version_id']) return ['changes' => [], 'conflicts' => [], 'version' => null];
        $new = jdec(val('SELECT config FROM template_versions WHERE id=?', [$tpl['current_version_id']]));
        $old = jdec($tenant['config_defaults']);
        $cur = jdec($tenant['config']);
        $changes = []; $conflicts = [];
        foreach ($new as $key => $newVal) {
            if (in_array($key, ['sample_services', 'sample_categories'], true)) continue;
            $oldVal = $old[$key] ?? null; $curVal = $cur[$key] ?? null;
            if ($newVal == $oldVal) continue;                // template did not change this key
            if ($curVal == $oldVal) $changes[$key] = $newVal; // tenant untouched -> safe to update
            else $conflicts[$key] = ['tenant' => $curVal, 'template' => $newVal];
        }
        // Always add brand new modules / form fields without removing tenant ones (additive merge for conflicts)
        return ['changes' => $changes, 'conflicts' => $conflicts, 'version' => (int) $tpl['current_version_id'], 'new' => $new];
    }

    public static function migrate(int $tenantId, bool $includeConflicts = false): array
    {
        $tenant = row('SELECT * FROM tenants WHERE id=?', [$tenantId]);
        $plan = self::migrationPlan($tenant);
        if (!$plan['version']) return $plan;
        $cur = jdec($tenant['config']);
        foreach ($plan['changes'] as $k => $v) $cur[$k] = $v;
        foreach ($plan['conflicts'] as $k => $c) {
            if ($includeConflicts) { $cur[$k] = $c['template']; continue; }
            // Additive merge: keep tenant customisations, add new modules / fields / statuses
            if ($k === 'modules') $cur[$k] = array_values(array_unique(array_merge((array) $c['tenant'], (array) $c['template'])));
            if ($k === 'form_fields') {
                $have = array_column((array) $c['tenant'], 'key');
                foreach ((array) $c['template'] as $f) if (!in_array($f['key'], $have, true)) $cur[$k][] = $f;
            }
        }
        update('tenants', ['config' => jenc($cur), 'config_defaults' => jenc($plan['new']), 'template_version_id' => $plan['version']], 'id=?', [$tenantId]);
        audit('tenant.template_migrated', 'tenant', $tenantId, ['version_id' => $plan['version'], 'applied' => array_keys($plan['changes']), 'conflicts' => array_keys($plan['conflicts']), 'forced' => $includeConflicts], $tenantId);
        return $plan;
    }
}
