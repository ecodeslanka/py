<?php
/** @var Router $router */

// ---------------- Marketing / auth
$router->get('/', 'HomeController@index');
$router->get('/pricing', 'HomeController@pricing');
$router->any('/login', 'AuthController@login');
$router->any('/register', 'AuthController@register');
$router->post('/logout', 'AuthController@logout');
$router->any('/forgot-password', 'AuthController@forgot');
$router->any('/reset-password/{token}', 'AuthController@reset');
$router->any('/onboarding/business', 'AuthController@createBusiness');
$router->post('/switch-business', 'AuthController@switchBusiness');
$router->get('/lang/{code}', 'AuthController@lang');
$router->get('/cron', 'HomeController@cron');

// ---------------- Public tenant pages (resolved by slug)
$router->get('/business/{slug}', 'PublicController@profile');
$router->get('/book/{slug}', 'PublicController@bookForm');
$router->post('/book/{slug}', 'PublicController@bookSubmit');
$router->get('/api/public/{slug}/slots', 'PublicController@slots');
$router->post('/api/public/{slug}/event', 'PublicController@trackEvent');
$router->get('/booking/{token}', 'PublicController@manageBooking');
$router->post('/booking/{token}/cancel', 'PublicController@cancelBooking');
$router->post('/booking/{token}/reschedule', 'PublicController@rescheduleBooking');
$router->post('/booking/{token}/optout', 'PublicController@optOut');
$router->get('/booking/{token}/receipt', 'PublicController@receipt');
$router->get('/contact/{slug}', 'PublicController@contactForm');
$router->post('/contact/{slug}', 'PublicController@contactSubmit');
$router->get('/reviews/{slug}', 'PublicController@reviews');
$router->any('/review/{token}', 'PublicController@reviewForm');
$router->any('/quote/{token}', 'PublicController@quotation');
$router->get('/media/{id}', 'MediaController@show');
$router->get('/help', 'HelpController@index');
$router->get('/help/{slug}', 'HelpController@show');

// ---------------- Business dashboard
$router->get('/app', 'DashboardController@index');
$router->any('/app/setup', 'DashboardController@setup');
$router->post('/app/tutorial/{id}/done', 'HelpController@markDone');

$router->get('/app/bookings', 'BookingController@index');
$router->any('/app/bookings/new', 'BookingController@create');
$router->any('/app/bookings/{id}/bill', 'PackageController@bill');
$router->get('/app/packages', 'PackageController@index');
$router->any('/app/packages/new', 'PackageController@form');
$router->any('/app/packages/{id}/edit', 'PackageController@form');
$router->post('/app/packages/{id}/duplicate', 'PackageController@duplicate');
$router->get('/app/packages/{id}/assign', 'PackageController@assign');
$router->get('/app/bookings/{id}', 'BookingController@show');
$router->post('/app/bookings/{id}/status', 'BookingController@status');
$router->post('/app/bookings/{id}/reschedule', 'BookingController@reschedule');
$router->post('/app/bookings/{id}/payment', 'BookingController@payment');
$router->post('/app/bookings/{id}/team', 'BookingController@team');
$router->post('/app/bookings/{id}/team/{staff}/remove', 'BookingController@teamRemove');
$router->post('/app/bookings/{id}/notes', 'BookingController@notes');
$router->post('/app/bookings/{id}/deliverable', 'BookingController@addDeliverable');
$router->post('/app/bookings/{id}/milestone', 'BookingController@addMilestone');
$router->post('/app/bookings/{id}/review-invite', 'BookingController@reviewInvite');
$router->post('/app/bookings/{id}/remind', 'BookingController@remind');
$router->get('/app/bookings/{id}/receipt/{pid}', 'BookingController@receipt');
$router->get('/app/calendar', 'BookingController@calendar');
$router->get('/app/api/slots', 'BookingController@slots');
$router->any('/app/blocks', 'BookingController@blocks');
$router->post('/app/blocks/{id}/delete', 'BookingController@deleteBlock');
$router->any('/app/waitlist', 'BookingController@waitlist');

$router->get('/app/services', 'CatalogController@services');
$router->any('/app/services/new', 'CatalogController@serviceForm');
$router->any('/app/services/{id}/edit', 'CatalogController@serviceForm');
$router->post('/app/services/{id}/delete', 'CatalogController@serviceDelete');
$router->post('/app/categories', 'CatalogController@categorySave');
$router->post('/app/categories/{id}/delete', 'CatalogController@categoryDelete');
$router->get('/app/staff', 'CatalogController@staff');
$router->any('/app/staff/new', 'CatalogController@staffForm');
$router->any('/app/staff/{id}/edit', 'CatalogController@staffForm');
$router->post('/app/staff/{id}/delete', 'CatalogController@staffDelete');
$router->any('/app/resources', 'CatalogController@resources');
$router->post('/app/resources/{id}/delete', 'CatalogController@resourceDelete');
$router->any('/app/availability', 'CatalogController@availability');
$router->any('/app/offers', 'CatalogController@offers');
$router->post('/app/offers/{id}/delete', 'CatalogController@offerDelete');

$router->get('/app/customers', 'CustomerController@index');
$router->any('/app/customers/new', 'CustomerController@form');
$router->any('/app/customers/{id}/edit', 'CustomerController@form');
$router->get('/app/customers/{id}', 'CustomerController@show');
$router->post('/app/customers/{id}/note', 'CustomerController@note');
$router->get('/app/customers/{id}/export', 'CustomerController@export');
$router->post('/app/customers/{id}/delete', 'CustomerController@delete');

$router->get('/app/enquiries', 'PhotoController@enquiries');
$router->any('/app/enquiries/new', 'PhotoController@enquiryForm');
$router->get('/app/enquiries/{id}', 'PhotoController@enquiry');
$router->post('/app/enquiries/{id}', 'PhotoController@enquiryUpdate');
$router->post('/app/enquiries/{id}/convert', 'PhotoController@enquiryConvert');
$router->get('/app/quotations', 'PhotoController@quotations');
$router->any('/app/quotations/new', 'PhotoController@quotationForm');
$router->any('/app/quotations/{id}/edit', 'PhotoController@quotationForm');
$router->get('/app/quotations/{id}', 'PhotoController@quotation');
$router->post('/app/quotations/{id}/send', 'PhotoController@quotationSend');
$router->post('/app/quotations/{id}/revise', 'PhotoController@quotationRevise');
$router->post('/app/quotations/{id}/accept', 'PhotoController@quotationAccept');
$router->get('/app/deliverables', 'PhotoController@deliverables');
$router->post('/app/deliverables/{id}', 'PhotoController@deliverableUpdate');
$router->post('/app/milestones/{id}/toggle', 'PhotoController@milestoneToggle');

$router->get('/app/payments', 'ReportController@payments');
$router->get('/app/reports', 'ReportController@index');
$router->get('/app/reports/export/{type}', 'ReportController@export');

$router->get('/app/reviews', 'ReviewController@index');
$router->post('/app/reviews/{id}/moderate', 'ReviewController@moderate');
$router->post('/app/reviews/{id}/reply', 'ReviewController@reply');
$router->any('/app/reviews/settings', 'ReviewController@settings');

$router->any('/app/profile', 'PageController@profile');
$router->any('/app/gallery', 'PageController@gallery');
$router->post('/app/gallery/{id}/delete', 'PageController@galleryDelete');
$router->any('/app/contact-page', 'PageController@contactPage');
$router->get('/app/share', 'PageController@share');

$router->any('/app/notifications', 'NotificationController@index');
$router->any('/app/notifications/templates', 'NotificationController@templates');
$router->get('/app/notifications/logs', 'NotificationController@logs');
$router->post('/app/notifications/test', 'NotificationController@test');

$router->any('/app/settings', 'SettingsController@index');
$router->any('/app/settings/booking', 'SettingsController@booking');
$router->any('/app/settings/form', 'SettingsController@form');
$router->any('/app/settings/workflow', 'SettingsController@workflow');
$router->any('/app/settings/branches', 'SettingsController@branches');
$router->any('/app/team', 'SettingsController@team');
$router->post('/app/team/{id}', 'SettingsController@teamUpdate');
$router->get('/app/billing', 'SettingsController@billing');
$router->post('/app/billing/request', 'SettingsController@billingRequest');
$router->get('/app/billing/invoice/{id}', 'SettingsController@invoice');
$router->get('/app/audit', 'SettingsController@audit');
$router->get('/app/support', 'SupportController@index');
$router->any('/app/support/new', 'SupportController@create');
$router->any('/app/support/{id}', 'SupportController@show');
$router->get('/app/help', 'HelpController@app');

// ---------------- Super Admin
$router->get('/admin', 'AdminController@index');
$router->get('/admin/tenants', 'AdminController@tenants');
$router->any('/admin/tenants/new', 'AdminController@tenantCreate');
$router->get('/admin/tenants/{id}', 'AdminController@tenant');
$router->post('/admin/tenants/{id}/status', 'AdminController@tenantStatus');
$router->post('/admin/tenants/{id}/subscription', 'AdminController@tenantSubscription');
$router->post('/admin/tenants/{id}/impersonate', 'AdminController@impersonate');
$router->post('/admin/stop-impersonating', 'AdminController@stopImpersonating');
$router->post('/admin/tenants/{id}/migrate', 'AdminController@tenantMigrate');
$router->post('/admin/tenants/{id}/invoice', 'AdminController@tenantInvoice');

$router->any('/admin/industries', 'TemplateController@industries');
$router->get('/admin/templates', 'TemplateController@index');
$router->any('/admin/templates/new', 'TemplateController@create');
$router->any('/admin/templates/{id}', 'TemplateController@edit');
$router->post('/admin/templates/{id}/publish', 'TemplateController@publish');
$router->post('/admin/templates/{id}/status', 'TemplateController@status');
$router->get('/admin/templates/{id}/preview', 'TemplateController@preview');
$router->post('/admin/templates/{id}/test-tenant', 'TemplateController@testTenant');

$router->get('/admin/plans', 'AdminController@plans');
$router->any('/admin/plans/new', 'AdminController@planForm');
$router->any('/admin/plans/{id}', 'AdminController@planForm');
$router->get('/admin/billing', 'AdminController@billing');
$router->post('/admin/invoices/{id}/pay', 'AdminController@invoicePay');
$router->post('/admin/invoices/{id}/void', 'AdminController@invoiceVoid');
$router->any('/admin/coupons', 'AdminController@coupons');
$router->any('/admin/integrations', 'AdminController@integrations');
$router->post('/admin/integrations/check', 'AdminController@integrationCheck');
$router->get('/admin/system', 'SystemController@index');
$router->post('/admin/system/upload', 'SystemController@upload');
$router->post('/admin/system/install', 'SystemController@install');
$router->post('/admin/system/cancel', 'SystemController@cancel');
$router->post('/admin/system/migrate', 'SystemController@migrate');
$router->post('/admin/system/rollback/{id}', 'SystemController@rollback');
$router->get('/admin/system/backup/{name}', 'SystemController@download');
$router->post('/admin/system/backup/{name}/delete', 'SystemController@deleteBackup');
$router->any('/admin/notification-templates', 'AdminController@notificationTemplates');
$router->get('/admin/messages', 'AdminController@messages');
$router->any('/admin/tutorials', 'AdminController@tutorials');
$router->any('/admin/tutorials/{id}', 'AdminController@tutorialForm');
$router->get('/admin/support', 'SupportController@adminIndex');
$router->any('/admin/support/{id}', 'SupportController@adminShow');
$router->get('/admin/audit', 'AdminController@audit');
$router->any('/admin/settings', 'AdminController@settings');
$router->any('/admin/users', 'AdminController@users');
$router->get('/admin/reviews', 'AdminController@reviews');
$router->post('/admin/reviews/{id}', 'AdminController@reviewModerate');

// ---------------- Provider webhooks
$router->any('/webhooks/{provider}', 'HomeController@webhook');
