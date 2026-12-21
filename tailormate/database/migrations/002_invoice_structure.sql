-- TailorMate 1.1: invoice structure per the eTailor operations document.
-- Per-item fit-on dates; NIC custody tracked at invoice level.

ALTER TABLE invoice_items ADD COLUMN fit_date DATE NULL AFTER item_date;

ALTER TABLE invoices ADD COLUMN nic_received_at DATETIME NULL AFTER deposit_total, ADD COLUMN nic_returned_at DATETIME NULL AFTER nic_received_at;

UPDATE invoice_items ii JOIN invoices i ON i.id = ii.invoice_id SET ii.fit_date = i.fitting_date WHERE ii.fit_date IS NULL AND i.fitting_date IS NOT NULL AND ii.item_kind IN ('tailoring','custom','rentout');

UPDATE invoice_items SET item_date = NULL WHERE item_kind = 'rentout';

UPDATE invoices i JOIN (SELECT invoice_id, MIN(created_at) AS t FROM rental_events WHERE event_type = 'nic_received' GROUP BY invoice_id) r ON r.invoice_id = i.id SET i.nic_received_at = r.t;

UPDATE invoices i JOIN (SELECT invoice_id, MAX(created_at) AS t FROM rental_events WHERE event_type = 'nic_returned' GROUP BY invoice_id) r ON r.invoice_id = i.id SET i.nic_returned_at = r.t WHERE i.nic_received_at IS NOT NULL;
