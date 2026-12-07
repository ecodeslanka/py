-- ============================================================
-- Varan.lk — SAMPLE / DEMO DATA
-- Import AFTER database/schema.sql (phpMyAdmin -> Import).
--
-- Adds 10 sample member accounts, 16 matrimonial ads
-- (12 approved, 3 pending, 1 rejected), success stories and a few
-- ad views, so the homepage, Browse Ads and admin panel look alive.
--
-- * Safe to run on a live database: members are matched by NIC and
--   ads by their note text, so re-importing does not duplicate rows.
-- * Every sample member can log in with password:  Sample@123
--   e.g. NIC 199412345671, mobile 0771000101 or
--   email sivakumar.family@example.com
-- * Sample emails use @example.com (a reserved demo domain), and the
--   phone numbers are dummy numbers — no real person is contacted.
-- * To REMOVE all sample data later, run the block at the very end.
-- ============================================================

SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- 1. Sample members (password for all: Sample@123)
-- ------------------------------------------------------------
INSERT IGNORE INTO users (on_behalf, first_name, last_name, nic, phone, email, email_verified, phone_verified, password, created_at) VALUES ('Son', 'Rajendran', 'Sivakumar', '199412345671', '0771000101', 'sivakumar.family@example.com', 1, 1, '$2y$10$4rCyel0UvpSDtfOkSgDkEerjzDojmytVSyHfhNcG7l.F2oZf.RfsS', '2026-10-02 09:15:00');
INSERT IGNORE INTO users (on_behalf, first_name, last_name, nic, phone, email, email_verified, phone_verified, password, created_at) VALUES ('Daughter', 'Kamala', 'Thevarajah', '199623456782', '0772000202', 'kamala.t@example.com', 1, 1, '$2y$10$4rCyel0UvpSDtfOkSgDkEerjzDojmytVSyHfhNcG7l.F2oZf.RfsS', '2026-10-05 18:40:00');
INSERT IGNORE INTO users (on_behalf, first_name, last_name, nic, phone, email, email_verified, phone_verified, password, created_at) VALUES ('Self', 'Arun', 'Balasingham', '199334567893', '0773000303', 'arun.bala@example.com', 1, 0, '$2y$10$4rCyel0UvpSDtfOkSgDkEerjzDojmytVSyHfhNcG7l.F2oZf.RfsS', '2026-10-09 07:55:00');
INSERT IGNORE INTO users (on_behalf, first_name, last_name, nic, phone, email, email_verified, phone_verified, password, created_at) VALUES ('Self', 'Nivetha', 'Kanagaratnam', '199845678904', '0774000404', 'nivetha.k@example.com', 1, 1, '$2y$10$4rCyel0UvpSDtfOkSgDkEerjzDojmytVSyHfhNcG7l.F2oZf.RfsS', '2026-10-12 20:10:00');
INSERT IGNORE INTO users (on_behalf, first_name, last_name, nic, phone, email, email_verified, phone_verified, password, created_at) VALUES ('Brother', 'Prakash', 'Yogarajah', '198956789015', '0775000505', 'prakash.y@example.com', 0, 1, '$2y$10$4rCyel0UvpSDtfOkSgDkEerjzDojmytVSyHfhNcG7l.F2oZf.RfsS', '2026-10-18 11:30:00');
INSERT IGNORE INTO users (on_behalf, first_name, last_name, nic, phone, email, email_verified, phone_verified, password, created_at) VALUES ('Daughter', 'Vasuki', 'Mahendran', '199767890126', '0776000606', 'vasuki.m@example.com', 1, 1, '$2y$10$4rCyel0UvpSDtfOkSgDkEerjzDojmytVSyHfhNcG7l.F2oZf.RfsS', '2026-10-22 16:05:00');
INSERT IGNORE INTO users (on_behalf, first_name, last_name, nic, phone, email, email_verified, phone_verified, password, created_at) VALUES ('Son', 'Selvi', 'Rasanayagam', '199178901237', '0777000707', 'selvi.r@example.com', 1, 0, '$2y$10$4rCyel0UvpSDtfOkSgDkEerjzDojmytVSyHfhNcG7l.F2oZf.RfsS', '2026-10-28 08:45:00');
INSERT IGNORE INTO users (on_behalf, first_name, last_name, nic, phone, email, email_verified, phone_verified, password, created_at) VALUES ('Self', 'Tharshan', 'Navaratnam', '199589012348', '0778000808', 'tharshan.n@example.com', 1, 1, '$2y$10$4rCyel0UvpSDtfOkSgDkEerjzDojmytVSyHfhNcG7l.F2oZf.RfsS', '2026-11-03 19:20:00');
INSERT IGNORE INTO users (on_behalf, first_name, last_name, nic, phone, email, email_verified, phone_verified, password, created_at) VALUES ('Sister', 'Mathumitha', 'Sritharan', '199990123459', '0779000909', 'mathu.s@example.com', 1, 1, '$2y$10$4rCyel0UvpSDtfOkSgDkEerjzDojmytVSyHfhNcG7l.F2oZf.RfsS', '2026-11-08 13:00:00');
INSERT IGNORE INTO users (on_behalf, first_name, last_name, nic, phone, email, email_verified, phone_verified, password, created_at) VALUES ('Relative', 'Gnanam', 'Arulampalam', '199201234560', '0761001010', 'gnanam.a@example.com', 0, 0, '$2y$10$4rCyel0UvpSDtfOkSgDkEerjzDojmytVSyHfhNcG7l.F2oZf.RfsS', '2026-11-15 10:25:00');

-- ------------------------------------------------------------
-- 2. Sample ads (linked to members by NIC; skipped if already imported)
-- ------------------------------------------------------------
INSERT INTO ads (user_id, looking_for, marital_status, has_children, children_count, gender, dob, caste, complexion, religion, ancestral_origin, zodiac_sign, star_nakshatram, sevvai_dosham, education, field_of_study, career_designation, height_feet, living_country, living_place, partner_from, partner_from_country, note, receive_call, call_country_code, call_phone, receive_whatsapp, whatsapp_same_as_call, whatsapp_country_code, whatsapp_phone, status, otp_verified, created_at)
SELECT u.id, 'Bride', 'Single', NULL, NULL, 'Male', '1994-03-14', 'Vellalar', 'Wheatish', 'Hindu', 'Sri Lankan North Origin', 'Leo (சிம்மம்)', 'Magham (மகம்)', 'No', 'Master Degree', 'Engineering', 'Engineer', '5.9', 'Canada', 'Toronto', 'Both', NULL, 'Software engineer living in Toronto with PR. Parents from Jaffna, settled in Canada. Looking for an educated, family-oriented bride.
கனடாவில் வசிக்கும் மென்பொருள் பொறியியலாளர். குடும்பப் பாங்கான மணமகளைத் தேடுகிறோம்.', 1, '94', '0771000101', 1, 1, '94', '0771000101', 'approved', 1, '2026-10-02 09:30:00'
FROM users u WHERE u.nic = '199412345671'
  AND NOT EXISTS (SELECT 1 FROM ads x WHERE x.note = 'Software engineer living in Toronto with PR. Parents from Jaffna, settled in Canada. Looking for an educated, family-oriented bride.
கனடாவில் வசிக்கும் மென்பொருள் பொறியியலாளர். குடும்பப் பாங்கான மணமகளைத் தேடுகிறோம்.');
INSERT INTO ads (user_id, looking_for, marital_status, has_children, children_count, gender, dob, caste, complexion, religion, ancestral_origin, zodiac_sign, star_nakshatram, sevvai_dosham, education, field_of_study, career_designation, height_feet, living_country, living_place, partner_from, partner_from_country, note, receive_call, call_country_code, call_phone, receive_whatsapp, whatsapp_same_as_call, whatsapp_country_code, whatsapp_phone, status, otp_verified, created_at)
SELECT u.id, 'Groom', 'Single', NULL, NULL, 'Female', '1996-07-22', 'Vellalar', 'Fair', 'Hindu', 'Sri Lankan North Origin', 'Cancer (கடகம்)', 'Poosam (பூசம்)', 'No', 'Bachelor Degree / Undergraduate Degree', 'Medicine (Doctor)', 'Doctor', '5.3', 'Sri Lanka', 'Jaffna', 'Sri Lanka', NULL, 'Medical officer at a government hospital in Jaffna. Religious, soft-spoken, enjoys Carnatic music.
யாழ்ப்பாணத்தில் அரச வைத்தியசாலையில் வைத்திய அதிகாரி. கர்நாடக இசையில் ஆர்வம்.', 1, '94', '0772000202', 1, 1, '94', '0772000202', 'approved', 1, '2026-10-05 19:00:00'
FROM users u WHERE u.nic = '199623456782'
  AND NOT EXISTS (SELECT 1 FROM ads x WHERE x.note = 'Medical officer at a government hospital in Jaffna. Religious, soft-spoken, enjoys Carnatic music.
யாழ்ப்பாணத்தில் அரச வைத்தியசாலையில் வைத்திய அதிகாரி. கர்நாடக இசையில் ஆர்வம்.');
INSERT INTO ads (user_id, looking_for, marital_status, has_children, children_count, gender, dob, caste, complexion, religion, ancestral_origin, zodiac_sign, star_nakshatram, sevvai_dosham, education, field_of_study, career_designation, height_feet, living_country, living_place, partner_from, partner_from_country, note, receive_call, call_country_code, call_phone, receive_whatsapp, whatsapp_same_as_call, whatsapp_country_code, whatsapp_phone, status, otp_verified, created_at)
SELECT u.id, 'Bride', 'Single', NULL, NULL, 'Male', '1993-11-02', 'Karaiyar', 'Wheatish Brown', 'Hindu', 'Sri Lankan Tamil Origin', 'Sagittarius (தனுசு)', 'Moolam (மூலம்)', 'Yes – 7th House', 'Master Degree', 'Accounting & Finance', 'Banking & Finance Professional', '5.8', 'United Kingdom', 'London', 'Abroad', NULL, 'Chartered accountant (ACCA) working in London. Owns a house, close to family. Horoscope available on request.', 1, '44', '7700900303', 1, 1, '44', '7700900303', 'approved', 1, '2026-10-09 08:10:00'
FROM users u WHERE u.nic = '199334567893'
  AND NOT EXISTS (SELECT 1 FROM ads x WHERE x.note = 'Chartered accountant (ACCA) working in London. Owns a house, close to family. Horoscope available on request.');
INSERT INTO ads (user_id, looking_for, marital_status, has_children, children_count, gender, dob, caste, complexion, religion, ancestral_origin, zodiac_sign, star_nakshatram, sevvai_dosham, education, field_of_study, career_designation, height_feet, living_country, living_place, partner_from, partner_from_country, note, receive_call, call_country_code, call_phone, receive_whatsapp, whatsapp_same_as_call, whatsapp_country_code, whatsapp_phone, status, otp_verified, created_at)
SELECT u.id, 'Groom', 'Single', NULL, NULL, 'Female', '1998-01-30', 'Vellalar', 'Fair', 'Hindu', 'Sri Lankan North Origin', 'Aquarius (கும்பம்)', 'Sathayam (சதயம்)', 'No', 'Bachelor Degree / Undergraduate Degree', 'Information Technology', 'IT Professional', '5.4', 'Sri Lanka', 'Colombo', 'Both', NULL, 'Software QA engineer at a leading IT company in Colombo. Simple, cheerful and family-loving.
கொழும்பில் தகவல் தொழில்நுட்பத் துறையில் பணிபுரிகிறார்.', 1, '94', '0774000404', 1, 1, '94', '0774000404', 'approved', 1, '2026-10-12 20:30:00'
FROM users u WHERE u.nic = '199845678904'
  AND NOT EXISTS (SELECT 1 FROM ads x WHERE x.note = 'Software QA engineer at a leading IT company in Colombo. Simple, cheerful and family-loving.
கொழும்பில் தகவல் தொழில்நுட்பத் துறையில் பணிபுரிகிறார்.');
INSERT INTO ads (user_id, looking_for, marital_status, has_children, children_count, gender, dob, caste, complexion, religion, ancestral_origin, zodiac_sign, star_nakshatram, sevvai_dosham, education, field_of_study, career_designation, height_feet, living_country, living_place, partner_from, partner_from_country, note, receive_call, call_country_code, call_phone, receive_whatsapp, whatsapp_same_as_call, whatsapp_country_code, whatsapp_phone, status, otp_verified, created_at)
SELECT u.id, 'Bride', 'Divorced', 'No', NULL, 'Male', '1989-05-09', NULL, 'Brown', 'Hindu', 'Sri Lankan Tamil Origin', 'Taurus (ரிஷபம்)', 'Rohini (ரோகிணி)', 'No', 'Diploma', 'Management', 'Business Owner / Entrepreneur', '5.7', 'Sri Lanka', 'Batticaloa', 'Sri Lanka', NULL, 'Runs a family textile business in Batticaloa. Divorced after a short marriage, no children. Seeking an understanding partner.', 1, '94', '0775000505', 1, 1, '94', '0775000505', 'approved', 1, '2026-10-18 11:45:00'
FROM users u WHERE u.nic = '198956789015'
  AND NOT EXISTS (SELECT 1 FROM ads x WHERE x.note = 'Runs a family textile business in Batticaloa. Divorced after a short marriage, no children. Seeking an understanding partner.');
INSERT INTO ads (user_id, looking_for, marital_status, has_children, children_count, gender, dob, caste, complexion, religion, ancestral_origin, zodiac_sign, star_nakshatram, sevvai_dosham, education, field_of_study, career_designation, height_feet, living_country, living_place, partner_from, partner_from_country, note, receive_call, call_country_code, call_phone, receive_whatsapp, whatsapp_same_as_call, whatsapp_country_code, whatsapp_phone, status, otp_verified, created_at)
SELECT u.id, 'Groom', 'Single', NULL, NULL, 'Female', '1997-09-17', 'Vellalar', 'Wheatish', 'Hindu', 'Sri Lankan North Origin', 'Virgo (கன்னி)', 'Hastham (ஹஸ்தம்)', 'Not Preferred', 'Master Degree', 'Teaching & Education', 'Lecturer / Professor', '5.2', 'Sri Lanka', 'Jaffna', 'Both', NULL, 'Lecturer at the University of Jaffna. Prefers a groom working in Sri Lanka or Canada.
யாழ் பல்கலைக்கழக விரிவுரையாளர்.', 1, '94', '0776000606', 1, 1, '94', '0776000606', 'approved', 1, '2026-10-22 16:20:00'
FROM users u WHERE u.nic = '199767890126'
  AND NOT EXISTS (SELECT 1 FROM ads x WHERE x.note = 'Lecturer at the University of Jaffna. Prefers a groom working in Sri Lanka or Canada.
யாழ் பல்கலைக்கழக விரிவுரையாளர்.');
INSERT INTO ads (user_id, looking_for, marital_status, has_children, children_count, gender, dob, caste, complexion, religion, ancestral_origin, zodiac_sign, star_nakshatram, sevvai_dosham, education, field_of_study, career_designation, height_feet, living_country, living_place, partner_from, partner_from_country, note, receive_call, call_country_code, call_phone, receive_whatsapp, whatsapp_same_as_call, whatsapp_country_code, whatsapp_phone, status, otp_verified, created_at)
SELECT u.id, 'Bride', 'Single', NULL, NULL, 'Male', '1991-12-25', 'Mukkuvar', 'Wheatish', 'Roman Catholic', 'Sri Lankan Tamil Origin', 'Not Applicable', 'Not Applicable', NULL, 'Bachelor Degree / Undergraduate Degree', 'Engineering', 'Engineer', '5.10', 'Australia', 'Melbourne', 'Abroad', NULL, 'Civil engineer in Melbourne, Australian citizen. Catholic family from Mannar. Looking for a God-fearing bride.', 1, '61', '412000707', 1, 1, '61', '412000707', 'approved', 1, '2026-10-28 09:00:00'
FROM users u WHERE u.nic = '199178901237'
  AND NOT EXISTS (SELECT 1 FROM ads x WHERE x.note = 'Civil engineer in Melbourne, Australian citizen. Catholic family from Mannar. Looking for a God-fearing bride.');
INSERT INTO ads (user_id, looking_for, marital_status, has_children, children_count, gender, dob, caste, complexion, religion, ancestral_origin, zodiac_sign, star_nakshatram, sevvai_dosham, education, field_of_study, career_designation, height_feet, living_country, living_place, partner_from, partner_from_country, note, receive_call, call_country_code, call_phone, receive_whatsapp, whatsapp_same_as_call, whatsapp_country_code, whatsapp_phone, status, otp_verified, created_at)
SELECT u.id, 'Bride', 'Single', NULL, NULL, 'Male', '1995-04-03', 'Vellalar', 'Fair', 'Hindu', 'Indian Tamil Origin', 'Aries (மேஷம்)', 'Bharani (பரணி)', 'No', 'Bachelor Degree / Undergraduate Degree', 'Law', 'Lawyer', '5.11', 'Sri Lanka', 'Colombo', 'Sri Lanka', NULL, 'Attorney-at-law practising in Colombo. Hill country roots (Nuwara Eliya). Loves travel and cricket.', 1, '94', '0778000808', 1, 1, '94', '0778000808', 'approved', 1, '2026-11-03 19:35:00'
FROM users u WHERE u.nic = '199589012348'
  AND NOT EXISTS (SELECT 1 FROM ads x WHERE x.note = 'Attorney-at-law practising in Colombo. Hill country roots (Nuwara Eliya). Loves travel and cricket.');
INSERT INTO ads (user_id, looking_for, marital_status, has_children, children_count, gender, dob, caste, complexion, religion, ancestral_origin, zodiac_sign, star_nakshatram, sevvai_dosham, education, field_of_study, career_designation, height_feet, living_country, living_place, partner_from, partner_from_country, note, receive_call, call_country_code, call_phone, receive_whatsapp, whatsapp_same_as_call, whatsapp_country_code, whatsapp_phone, status, otp_verified, created_at)
SELECT u.id, 'Groom', 'Single', NULL, NULL, 'Female', '1999-02-11', 'Vellalar', 'Very Fair', 'Hindu', 'Sri Lankan North Origin', 'Pisces (மீனம்)', 'Revathi (ரேவதி)', 'No', 'Bachelor Degree / Undergraduate Degree', 'Healthcare & Allied Health Sciences', 'Healthcare Professional', '5.3', 'Switzerland', 'Zurich', 'Abroad', NULL, 'Pharmacist living in Zurich with her parents. Speaks Tamil, German and English. Bharatanatyam dancer.
சுவிட்சர்லாந்தில் மருந்தாளராகப் பணிபுரிகிறார். பரதநாட்டியக் கலைஞர்.', 1, '41', '791000909', 1, 1, '41', '791000909', 'approved', 1, '2026-11-08 13:15:00'
FROM users u WHERE u.nic = '199990123459'
  AND NOT EXISTS (SELECT 1 FROM ads x WHERE x.note = 'Pharmacist living in Zurich with her parents. Speaks Tamil, German and English. Bharatanatyam dancer.
சுவிட்சர்லாந்தில் மருந்தாளராகப் பணிபுரிகிறார். பரதநாட்டியக் கலைஞர்.');
INSERT INTO ads (user_id, looking_for, marital_status, has_children, children_count, gender, dob, caste, complexion, religion, ancestral_origin, zodiac_sign, star_nakshatram, sevvai_dosham, education, field_of_study, career_designation, height_feet, living_country, living_place, partner_from, partner_from_country, note, receive_call, call_country_code, call_phone, receive_whatsapp, whatsapp_same_as_call, whatsapp_country_code, whatsapp_phone, status, otp_verified, created_at)
SELECT u.id, 'Bride', 'Single', NULL, NULL, 'Male', '1990-08-19', 'Vellalar', 'Wheatish', 'Hindu', 'Sri Lankan North Origin', 'Libra (துலாம்)', 'Swathi (சுவாதி)', 'No', 'Doctorate / PhD', 'Science / B.Sc.', 'Lecturer / Professor', '5.8', 'Germany', 'Munich', 'Both', NULL, 'PhD researcher in Munich (permanent position). Younger brother of the advertiser. Non-smoker, non-drinker.', 1, '49', '15100000303', 0, 0, '94', NULL, 'approved', 1, '2026-11-10 10:00:00'
FROM users u WHERE u.nic = '199334567893'
  AND NOT EXISTS (SELECT 1 FROM ads x WHERE x.note = 'PhD researcher in Munich (permanent position). Younger brother of the advertiser. Non-smoker, non-drinker.');
INSERT INTO ads (user_id, looking_for, marital_status, has_children, children_count, gender, dob, caste, complexion, religion, ancestral_origin, zodiac_sign, star_nakshatram, sevvai_dosham, education, field_of_study, career_designation, height_feet, living_country, living_place, partner_from, partner_from_country, note, receive_call, call_country_code, call_phone, receive_whatsapp, whatsapp_same_as_call, whatsapp_country_code, whatsapp_phone, status, otp_verified, created_at)
SELECT u.id, 'Groom', 'Widowed', 'Yes', 1, 'Female', '1987-06-28', NULL, 'Brown', 'Hindu', 'Sri Lankan Tamil Origin', 'Gemini (மிதுனம்)', 'Thiruvathirai (திருவாதிரை)', 'No', 'A/L', 'Other', 'Government Employee', '5.1', 'Sri Lanka', 'Trincomalee', 'Sri Lanka', NULL, 'Government officer in Trincomalee, widowed, one daughter (6). Seeking a kind-hearted groom who will accept the child.', 1, '94', '0761001010', 1, 1, '94', '0761001010', 'approved', 1, '2026-11-15 10:40:00'
FROM users u WHERE u.nic = '199201234560'
  AND NOT EXISTS (SELECT 1 FROM ads x WHERE x.note = 'Government officer in Trincomalee, widowed, one daughter (6). Seeking a kind-hearted groom who will accept the child.');
INSERT INTO ads (user_id, looking_for, marital_status, has_children, children_count, gender, dob, caste, complexion, religion, ancestral_origin, zodiac_sign, star_nakshatram, sevvai_dosham, education, field_of_study, career_designation, height_feet, living_country, living_place, partner_from, partner_from_country, note, receive_call, call_country_code, call_phone, receive_whatsapp, whatsapp_same_as_call, whatsapp_country_code, whatsapp_phone, status, otp_verified, created_at)
SELECT u.id, 'Bride', 'Single', NULL, NULL, 'Male', '1996-10-06', 'Vellalar', 'Fair', 'Hindu', 'Sri Lankan North Origin', 'Scorpio (விருச்சிகம்)', 'Anusham (அனுஷம்)', 'No', 'Bachelor Degree / Undergraduate Degree', 'Management', 'Manager / Executive', '5.9', 'United Arab Emirates', 'Dubai', 'Other', 'Canada', 'Operations manager in Dubai, cousin of the advertiser. Hoping to settle in Canada after marriage.', 1, '971', '501000101', 1, 1, '971', '501000101', 'approved', 1, '2026-11-18 21:05:00'
FROM users u WHERE u.nic = '199412345671'
  AND NOT EXISTS (SELECT 1 FROM ads x WHERE x.note = 'Operations manager in Dubai, cousin of the advertiser. Hoping to settle in Canada after marriage.');
INSERT INTO ads (user_id, looking_for, marital_status, has_children, children_count, gender, dob, caste, complexion, religion, ancestral_origin, zodiac_sign, star_nakshatram, sevvai_dosham, education, field_of_study, career_designation, height_feet, living_country, living_place, partner_from, partner_from_country, note, receive_call, call_country_code, call_phone, receive_whatsapp, whatsapp_same_as_call, whatsapp_country_code, whatsapp_phone, status, otp_verified, created_at)
SELECT u.id, 'Groom', 'Single', NULL, NULL, 'Female', '2000-03-29', 'Vellalar', 'Wheatish', 'Hindu', 'Sri Lankan North Origin', 'Aries (மேஷம்)', 'Aswini (அசுவினி)', 'No', 'Higher Diploma', 'Information Technology', 'Private Sector Employee', '5.2', 'Sri Lanka', 'Vavuniya', 'Sri Lanka', NULL, 'Younger sister of the advertiser. Works in a private bank in Vavuniya.', 1, '94', '0774000404', 1, 1, '94', '0774000404', 'pending', 1, '2026-11-22 08:30:00'
FROM users u WHERE u.nic = '199845678904'
  AND NOT EXISTS (SELECT 1 FROM ads x WHERE x.note = 'Younger sister of the advertiser. Works in a private bank in Vavuniya.');
INSERT INTO ads (user_id, looking_for, marital_status, has_children, children_count, gender, dob, caste, complexion, religion, ancestral_origin, zodiac_sign, star_nakshatram, sevvai_dosham, education, field_of_study, career_designation, height_feet, living_country, living_place, partner_from, partner_from_country, note, receive_call, call_country_code, call_phone, receive_whatsapp, whatsapp_same_as_call, whatsapp_country_code, whatsapp_phone, status, otp_verified, created_at)
SELECT u.id, 'Bride', 'Single', NULL, NULL, 'Male', '1992-12-01', 'Vellalar', 'Wheatish', 'Hindu', 'Sri Lankan North Origin', 'Capricorn (மகரம்)', 'Thiruvonam (திருவோணம்)', 'No', 'Master Degree', 'Engineering', 'Engineer', '6.0', 'Canada', 'Montreal', 'Abroad', NULL, 'Mechanical engineer in Montreal. Awaiting admin review.', 1, '1', '5140000808', 1, 1, '1', '5140000808', 'pending', 1, '2026-11-24 17:50:00'
FROM users u WHERE u.nic = '199589012348'
  AND NOT EXISTS (SELECT 1 FROM ads x WHERE x.note = 'Mechanical engineer in Montreal. Awaiting admin review.');
INSERT INTO ads (user_id, looking_for, marital_status, has_children, children_count, gender, dob, caste, complexion, religion, ancestral_origin, zodiac_sign, star_nakshatram, sevvai_dosham, education, field_of_study, career_designation, height_feet, living_country, living_place, partner_from, partner_from_country, note, receive_call, call_country_code, call_phone, receive_whatsapp, whatsapp_same_as_call, whatsapp_country_code, whatsapp_phone, status, otp_verified, created_at)
SELECT u.id, 'Groom', 'Single', NULL, NULL, 'Female', '1995-05-15', 'Vellalar', 'Fair', 'Christianity', 'Sri Lankan North Origin', 'Not Applicable', 'Not Applicable', NULL, 'Bachelor Degree / Undergraduate Degree', 'Arts & Humanities', 'Teacher', '5.4', 'Sri Lanka', 'Kilinochchi', 'Sri Lanka', NULL, 'Teacher in Kilinochchi. Submitted today.', 1, '94', '0776000606', 0, 0, '94', NULL, 'pending', 1, '2026-11-25 07:40:00'
FROM users u WHERE u.nic = '199767890126'
  AND NOT EXISTS (SELECT 1 FROM ads x WHERE x.note = 'Teacher in Kilinochchi. Submitted today.');
INSERT INTO ads (user_id, looking_for, marital_status, has_children, children_count, gender, dob, caste, complexion, religion, ancestral_origin, zodiac_sign, star_nakshatram, sevvai_dosham, education, field_of_study, career_designation, height_feet, living_country, living_place, partner_from, partner_from_country, note, receive_call, call_country_code, call_phone, receive_whatsapp, whatsapp_same_as_call, whatsapp_country_code, whatsapp_phone, status, otp_verified, created_at)
SELECT u.id, 'Bride', 'Single', NULL, NULL, 'Male', '1990-02-02', NULL, NULL, 'Hindu', NULL, NULL, NULL, NULL, 'O/L', 'Other', 'Self Employed', '5.6', 'Sri Lanka', 'Colombo', NULL, NULL, 'Incomplete details — sample of a rejected ad.', 1, '94', '0775000505', 0, 0, '94', NULL, 'rejected', 1, '2026-10-20 12:00:00'
FROM users u WHERE u.nic = '198956789015'
  AND NOT EXISTS (SELECT 1 FROM ads x WHERE x.note = 'Incomplete details — sample of a rejected ad.');

-- Give every ad without a number its Ad No (VRN-000001 style)
UPDATE ads SET ad_no = CONCAT('VRN-', LPAD(id, 6, '0')) WHERE ad_no IS NULL;

-- ------------------------------------------------------------
-- 3. Success stories (homepage) — added only if not present
-- ------------------------------------------------------------
INSERT INTO success_stories (couple_names, subtitle, quote, initials, sort_order)
SELECT 'Kasun & Tharushi', 'Married 2026', 'We connected on WhatsApp within a week using the Ad No, and our families met soon after.', 'K&T', 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM success_stories WHERE couple_names = 'Kasun & Tharushi');
INSERT INTO success_stories (couple_names, subtitle, quote, initials, sort_order)
SELECT 'Mrs. Perera', 'Mother of the bride', 'The horoscope matching and admin review gave our family real peace of mind.', 'S.M', 2
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM success_stories WHERE couple_names = 'Mrs. Perera');
INSERT INTO success_stories (couple_names, subtitle, quote, initials, sort_order)
SELECT 'Ashan & Nimna', 'Married 2026', 'Registering took two minutes and our ad was live the same day. Highly recommend.', 'A&N', 3
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM success_stories WHERE couple_names = 'Ashan & Nimna');
INSERT INTO success_stories (couple_names, subtitle, quote, initials, sort_order)
SELECT 'Sanjeev & Keerthana', 'Married June 2026 · Toronto & Jaffna', 'Our parents found each other''s ad on Varan.lk. The porutham matched perfectly — we married in Nallur six months later. நன்றி Varan.lk!', 'S&K', 4
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM success_stories WHERE couple_names = 'Sanjeev & Keerthana');
INSERT INTO success_stories (couple_names, subtitle, quote, initials, sort_order)
SELECT 'Mr. & Mrs. Thevarajah', 'Parents of the groom', 'As parents abroad we could browse in Tamil, call directly and trust that every ad was checked. Our son is now happily married.', 'T', 5
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM success_stories WHERE couple_names = 'Mr. & Mrs. Thevarajah');
INSERT INTO success_stories (couple_names, subtitle, quote, initials, sort_order)
SELECT 'Dinesh & Abirami', 'Engaged 2026 · London', 'Email verification and the Ad No system made everything feel safe. We got engaged within three months.', 'D&A', 6
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM success_stories WHERE couple_names = 'Dinesh & Abirami');

-- ------------------------------------------------------------
-- 4. A few sample ad views (so view counts show in the admin panel)
-- ------------------------------------------------------------
INSERT INTO ad_views (ad_id, viewer_user_id, ip_address, user_agent, viewed_at)
SELECT a.id, NULL, '203.0.113.10', 'Mozilla/5.0 (Sample data)', DATE_ADD(a.created_at, INTERVAL 1 DAY)
FROM ads a JOIN users u ON u.id = a.user_id
WHERE u.email LIKE '%@example.com' AND a.status = 'approved'
  AND NOT EXISTS (SELECT 1 FROM ad_views v WHERE v.ad_id = a.id AND v.user_agent = 'Mozilla/5.0 (Sample data)');

INSERT INTO ad_views (ad_id, viewer_user_id, ip_address, user_agent, viewed_at)
SELECT a.id, (SELECT id FROM users WHERE nic = '199845678904'), '203.0.113.25', 'Mozilla/5.0 (Sample data, member)', DATE_ADD(a.created_at, INTERVAL 2 DAY)
FROM ads a JOIN users u ON u.id = a.user_id
WHERE u.email LIKE '%@example.com' AND a.status = 'approved' AND a.looking_for = 'Bride'
  AND NOT EXISTS (SELECT 1 FROM ad_views v WHERE v.ad_id = a.id AND v.user_agent = 'Mozilla/5.0 (Sample data, member)');

-- ============================================================
-- REMOVE SAMPLE DATA (run manually when you go live):
--
--   DELETE FROM users WHERE email LIKE '%@example.com';   -- also deletes their ads + views
--   DELETE FROM success_stories WHERE couple_names IN
--     ('Sanjeev & Keerthana','Mr. & Mrs. Thevarajah','Dinesh & Abirami');
-- ============================================================
