<?php
/** Business Profile & Public Page Builder, gallery, contact page settings, share/QR (spec addendum 23, 25, 26). */
class PageController
{
    public function profile(): void
    {
        $t = require_tenant('profile.edit');
        $tid = (int) $t['id'];
        $p = PageService::profile($tid);
        if (!$p) { insert('business_profiles', ['tenant_id' => $tid]); $p = PageService::profile($tid); }
        if (method() === 'POST') {
            require_writable();
            $advanced = EntitlementService::feature('advanced_seo');
            $branding = EntitlementService::feature('custom_branding');
            // business details stored on tenant
            $td = ['name' => trim((string) input('name')) ?: $t['name'], 'phone' => normalize_phone((string) input('phone')) ?: null, 'whatsapp' => normalize_phone((string) input('whatsapp')) ?: null,
                'email' => valid_email((string) input('email')) ? input('email') : null, 'website' => preg_match('#^https?://#', (string) input('website')) ? input('website') : null,
                'address' => input('address'), 'city' => input('city')];
            try {
                if ($logo = MediaService::upload($_FILES['logo'] ?? [], $tid, 'logo', $tid, true, true, 4)) $td['logo_media_id'] = $logo;
                if ($cover = MediaService::upload($_FILES['cover'] ?? [], $tid, 'cover', $tid, true, true)) $p['cover_media_id'] = $cover;
            } catch (DomainException $e) { flash('error', $e->getMessage()); }
            update('tenants', $td, 'id=?', [$tid]);
            // section order + visibility
            $order = array_values(array_filter((array) ($_POST['section_order'] ?? []), fn($k) => isset(PageService::SECTIONS[$k])));
            foreach (array_keys(PageService::SECTIONS) as $k) if (!in_array($k, $order, true)) $order[] = $k;
            $sections = array_map(fn($k) => ['key' => $k, 'visible' => !empty($_POST['section_visible'][$k])], $order);
            $status = in_array(input('status'), ['draft', 'published', 'unpublished', 'closed'], true) ? input('status') : $p['status'];
            $data = ['status' => $status, 'visibility' => in_array(input('visibility'), ['full', 'selected', 'contact_only'], true) ? input('visibility') : 'full',
                'tagline' => mb_substr((string) input('tagline'), 0, 160), 'short_description' => mb_substr((string) input('short_description'), 0, 300), 'about' => input('about'),
                'contact_person' => input('contact_person'), 'service_areas' => input('service_areas'), 'languages' => input('languages'), 'holiday_notice' => input('holiday_notice'),
                'map_embed_url' => preg_match('#^https://(www\.)?google\.[a-z.]+/maps/embed#', (string) input('map_embed_url')) ? input('map_embed_url') : null,
                'cover_media_id' => $p['cover_media_id'], 'theme' => in_array(input('theme'), ['fresh', 'elegant', 'bold'], true) ? input('theme') : 'fresh',
                'primary_cta' => in_array(input('primary_cta'), ['book', 'quote', 'contact', 'whatsapp'], true) ? input('primary_cta') : 'book', 'cta_label' => mb_substr((string) input('cta_label'), 0, 60) ?: null,
                'sections' => jenc($sections), 'policies' => input('policies'),
                'show_prices' => checkbox('show_prices'), 'show_staff' => checkbox('show_staff'), 'show_gallery' => checkbox('show_gallery'), 'show_reviews' => checkbox('show_reviews'),
                'show_address' => checkbox('show_address'), 'show_contact' => checkbox('show_contact'),
                'seo_title' => mb_substr((string) input('seo_title'), 0, 70) ?: null, 'seo_description' => mb_substr((string) input('seo_description'), 0, 170) ?: null];
            if ($branding) foreach (['primary_color', 'accent_color'] as $c) if (preg_match('/^#[0-9a-f]{6}$/i', (string) input($c))) $data[$c] = input($c);
            if ($advanced) $data['noindex'] = checkbox('noindex');
            if ($status === 'published' && !$p['published_at']) $data['published_at'] = now_utc();
            update('business_profiles', $data, 'tenant_id=?', [$tid]);
            q('DELETE FROM profile_social_links WHERE tenant_id=?', [$tid]);
            $i = 0;
            foreach ((array) ($_POST['social'] ?? []) as $platform => $u) {
                if (isset(PageService::SOCIAL[$platform]) && preg_match('#^https?://#i', trim($u))) insert('profile_social_links', ['tenant_id' => $tid, 'platform' => $platform, 'url' => trim($u), 'display_order' => $i++]);
            }
            audit('profile.updated', 'business_profile', (int) $p['id'], ['status' => $status]);
            flash('success', 'Profile saved.' . ($status === 'published' ? ' Your page is live.' : ''));
            redirect('/app/profile');
        }
        $sections = jdec($p['sections']) ?: array_map(fn($k) => ['key' => $k, 'visible' => true], array_keys(PageService::SECTIONS));
        $known = array_column($sections, 'key');
        foreach (array_keys(PageService::SECTIONS) as $k) if (!in_array($k, $known, true)) $sections[] = ['key' => $k, 'visible' => false];
        $social = [];
        foreach (rows('SELECT * FROM profile_social_links WHERE tenant_id=?', [$tid]) as $s) $social[$s['platform']] = $s['url'];
        render('app/pages/profile', ['title' => 'Business profile', 'p' => $p, 'sections' => $sections, 'social' => $social, 't' => row('SELECT * FROM tenants WHERE id=?', [$tid])]);
    }

    public function gallery(): void
    {
        $t = require_tenant('profile.edit');
        $tid = (int) $t['id'];
        if (method() === 'POST') {
            require_writable();
            if (input('action') === 'captions') {
                foreach ((array) ($_POST['caption'] ?? []) as $id => $cap) update('profile_media', ['caption' => mb_substr((string) $cap, 0, 200), 'category' => mb_substr((string) ($_POST['category'][$id] ?? ''), 0, 60) ?: null, 'display_order' => (int) ($_POST['order'][$id] ?? 0)], 'id=? AND tenant_id=?', [(int) $id, $tid]);
                flash('success', 'Gallery updated.');
                redirect('/app/gallery');
            }
            $files = MediaService::files('images');
            $limit = EntitlementService::limit($t, 'gallery_images');
            $n = 0;
            foreach ($files as $f) {
                if ($limit !== null && (int) val('SELECT COUNT(*) FROM profile_media WHERE tenant_id=?', [$tid]) >= $limit) { flash('warn', "Your plan allows $limit gallery images."); break; }
                try {
                    if ($mid = MediaService::upload($f, $tid, 'gallery', null, true, true)) { insert('profile_media', ['tenant_id' => $tid, 'media_file_id' => $mid, 'category' => input('category') ?: null]); $n++; }
                } catch (DomainException $e) { flash('error', $f['name'] . ': ' . $e->getMessage()); }
            }
            if ($n) flash('success', "$n image(s) uploaded.");
            redirect('/app/gallery');
        }
        render('app/pages/gallery', ['title' => 'Gallery', 'items' => rows('SELECT * FROM profile_media WHERE tenant_id=? ORDER BY display_order, id DESC', [$tid]),
            'limit' => EntitlementService::limit($t, 'gallery_images')]);
    }

    public function galleryDelete(string $id): void
    {
        $t = require_tenant('profile.edit');
        $pm = row('SELECT * FROM profile_media WHERE id=? AND tenant_id=?', [(int) $id, $t['id']]);
        if ($pm) { q('DELETE FROM profile_media WHERE id=?', [$pm['id']]); MediaService::delete((int) $pm['media_file_id'], (int) $t['id']); }
        flash('success', 'Image removed.');
        redirect('/app/gallery');
    }

    public function contactPage(): void
    {
        $t = require_tenant('profile.edit');
        $tid = (int) $t['id'];
        $cp = row('SELECT * FROM contact_pages WHERE tenant_id=?', [$tid]);
        if (!$cp) { insert('contact_pages', ['tenant_id' => $tid, 'fields_config' => jenc(PageService::defaultContactFields(tcfg('industry', 'salon')))]); $cp = row('SELECT * FROM contact_pages WHERE tenant_id=?', [$tid]); }
        if (method() === 'POST') {
            require_writable();
            $fields = [];
            foreach ((array) ($_POST['fields'] ?? []) as $f) {
                $label = trim((string) ($f['label'] ?? ''));
                if ($label === '') continue;
                $key = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($f['key'] ?? ''))) ?: str_replace('-', '_', slugify($label));
                $type = in_array($f['type'] ?? '', ['text', 'textarea', 'email', 'phone', 'date', 'number', 'select'], true) ? $f['type'] : 'text';
                $fields[] = ['key' => $key, 'label' => mb_substr($label, 0, 80), 'type' => $type, 'required' => !empty($f['required']) || in_array($key, ['name', 'phone'], true),
                    'visible' => !empty($f['visible']) || in_array($key, ['name', 'phone'], true), 'options' => array_values(array_filter(array_map('trim', explode(',', (string) ($f['options'] ?? '')))))];
            }
            update('contact_pages', ['status' => in_array(input('status'), ['draft', 'published', 'unpublished'], true) ? input('status') : 'published',
                'heading' => input('heading'), 'intro' => input('intro'), 'fields_config' => jenc($fields),
                'show_phone' => checkbox('show_phone'), 'show_whatsapp' => checkbox('show_whatsapp'), 'show_email' => checkbox('show_email'), 'show_address' => checkbox('show_address'), 'show_hours' => checkbox('show_hours'),
                'recipient_email' => valid_email((string) input('recipient_email')) ? input('recipient_email') : null, 'auto_reply' => input('auto_reply')], 'id=?', [$cp['id']]);
            audit('contact_page.updated', 'contact_page', (int) $cp['id']);
            flash('success', 'Contact page saved.');
            redirect('/app/contact-page');
        }
        render('app/pages/contact', ['title' => 'Contact page', 'cp' => $cp, 'fields' => jdec($cp['fields_config']) ?: PageService::defaultContactFields(tcfg('industry', 'salon')),
            'recent' => rows('SELECT e.*, c.name FROM enquiries e LEFT JOIN customers c ON c.id=e.customer_id WHERE e.tenant_id=? AND e.source="contact_page" ORDER BY e.id DESC LIMIT 10', [$tid])]);
    }

    public function share(): void
    {
        $t = require_tenant('profile.edit');
        $links = ['Business profile' => url('/business/' . $t['slug']), 'Booking page' => url('/book/' . $t['slug'])];
        if (module_on('contact_page')) $links['Contact page'] = url('/contact/' . $t['slug']);
        if (module_on('reviews')) $links['Reviews page'] = url('/reviews/' . $t['slug']);
        if ($t['custom_domain'] && EntitlementService::feature('custom_domain')) $links['Custom domain'] = 'https://' . $t['custom_domain'];
        render('app/pages/share', ['title' => 'Share & QR codes', 'links' => $links, 'profile' => PageService::profile((int) $t['id'])]);
    }
}
