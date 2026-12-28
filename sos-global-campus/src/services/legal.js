// Privacy Policy and Terms & Conditions, written for the Personal Data Protection Act, No. 9 of 2022 (Sri Lanka)
// as amended by Act No. 22 of 2025, whose controller / processor duties apply from 1 January 2027.
// Text is generated from Settings so the institute only edits its own details. Have a lawyer review before relying on it.
const POLICY_VERSION = '2027-01-01';

function ctx(S) {
  return {
    name: S.institute_name || 'the Institute',
    legal: S.legal_name || S.institute_name || 'the Institute',
    addr: S.address || '', email: S.email || '', phone: S.mobile || S.support_mobile || '',
    dpoName: S.dpo_name || 'Data Protection Officer', dpoEmail: S.dpo_email || S.email || '', dpoPhone: S.dpo_phone || S.mobile || '',
    keepYears: S.retention_years || '7', breachHrs: S.breach_hours || '72',
    web: S.website || '', eff: S.legal_effective || '2027-01-01',
  };
}

function privacy(S) {
  const c = ctx(S);
  return {
    title: 'Privacy Policy', effective: c.eff, version: POLICY_VERSION,
    intro: `${c.legal} ("${c.name}", "we", "us") runs this student portal and staff system. This policy explains what personal data we collect, why, who sees it, how long we keep it and what choices you have. It follows the Personal Data Protection Act, No. 9 of 2022 of Sri Lanka, as amended (the "PDPA"). We are the "controller" of the data described here.`,
    sections: [
      { h: '1. Who we are and who to contact', p: [`Controller: ${c.legal}${c.addr ? ', ' + c.addr : ''}.`, `Data Protection Officer / privacy contact: ${c.dpoName} — ${c.dpoEmail}${c.dpoPhone ? ' — ' + c.dpoPhone : ''}.`, 'Write to this contact for any question about your data or to use the rights in section 8.'] },
      { h: '2. Personal data we collect', ul: [
        '<b>Student details:</b> name, student ID, mobile and WhatsApp numbers, email (optional), branch, class type and class, photo (optional), login PIN (stored only as a one-way hash).',
        '<b>Parent / guardian details:</b> name and mobile number, so we can reach a family and for students under 18.',
        '<b>Learning records:</b> attendance (including QR scans), exam and practice-test marks, class updates about the class, assignments and the files or answers you submit, speaking-practice recordings and scores.',
        '<b>Payment records:</b> fee type (full, half card, free card or special fee), amounts, dates, method, receipt numbers and any payment slip you upload. We do <b>not</b> store card numbers; online card payments are handled by our payment provider.',
        '<b>Messages:</b> a log of SMS, WhatsApp, email and in-app notifications sent to you, and push-notification tokens if you turn notifications on.',
        '<b>Staff details:</b> name, username, role, branch, mobile/WhatsApp, email, and the actions you take in the system.',
        '<b>Technical data:</b> a login session cookie and basic security logs (such as IP address) to keep the system safe.',
      ] },
      { h: '3. Why we use your data and our legal basis', ul: [
        '<b>To provide classes and the portal</b> (registration, classes, attendance, exams, assignments, class links) — performance of our agreement with you.',
        '<b>To handle fees</b> (invoices, collecting and approving payments, receipts, reports) — performance of our agreement and our legal and accounting duties.',
        '<b>To contact you</b> about your class, payments, results and changes (SMS, WhatsApp, email, notifications) — our legitimate interest in running the service; promotional messages are sent only where you have agreed or the law allows.',
        '<b>AI-assisted features</b> (practice marking, speaking-test practice) — your consent, given when you register or accept this policy. You can ask for these features to be switched off for you.',
        '<b>Security, fraud prevention and record keeping</b> — our legitimate interests and legal obligations.',
        '<b>Where we rely on consent</b>, you may withdraw it at any time (section 8). Withdrawal does not affect what we did before.',
      ] },
      { h: '4. Children and young people', p: ['Many of our students are under 18. For a student under 18, registration and consent must be given by, or with the knowledge of, a parent or guardian. We use a child\'s data only to run their education and fees, and we do not use it for profiling or advertising.'] },
      { h: '5. Who we share data with', p: ['We do not sell personal data. We share it only when needed, with processors who act on our instructions under a written agreement, and with authorities when the law requires:'],
        ul: [
          'Our teachers and staff — only the data their role needs (for example, teachers do not see student phone numbers unless given that permission).',
          'Cloud hosting and file storage (for example Cloudflare R2) for photos, slips and uploaded files.',
          'Messaging providers (SMS gateway, WhatsApp sending service, email) to deliver messages.',
          'Payment provider (PayHere) for online card payments.',
          'Google (Gemini) for AI features. Only the text, audio or answer needed for the task is sent, not your contact details.',
          'Zoom or similar tools for online classes.',
          'Courts, regulators, the Data Protection Authority, police or other bodies when we are legally required to.',
        ] },
      { h: '6. Sending data outside Sri Lanka', p: ['Some providers above store or process data in other countries. We transfer personal data abroad only where permitted by the PDPA — for example to a provider that gives an adequate level of protection, under a contract that requires equal protection, or with your consent — and we keep a record of these transfers.'] },
      { h: '7. How long we keep data and how we protect it', p: [`<b>Retention:</b> account and learning records are kept while you are a student and for a reasonable period afterwards. Payment and accounting records are kept for ${c.keepYears} years, as financial rules require. Messages logs and uploaded slips are removed when no longer needed. After that period data is deleted or made anonymous.`, '<b>Security:</b> access is limited by staff role and permissions; PINs and passwords are hashed; connections use HTTPS; uploaded files are kept on our own server or our cloud storage account and are not listed publicly; and we review access regularly.', `<b>Data breaches:</b> if a breach is likely to harm people, we will notify the Data Protection Authority and affected people as the PDPA requires, within ${c.breachHrs} hours of becoming aware where required. We keep an internal breach register.`] },
      { h: '8. Your rights', p: ['Under the PDPA, you may ask us to:'], ul: [
        '<b>Access</b> — tell you what data we hold and give you a copy (you can also download it from <i>Portal → Privacy &amp; my data</i>).',
        '<b>Correct</b> — fix data that is wrong or incomplete.',
        '<b>Delete / erase</b> — remove your data where we no longer need it. Records we must keep by law (such as payment records) are kept but made anonymous where possible.',
        '<b>Withdraw consent</b> and <b>object</b> to processing based on our legitimate interests or to direct marketing.',
        '<b>Review</b> a decision made only by automated means. We do not make decisions about you solely by automated means; AI marking is a practice aid reviewed by teachers.',
      ], p2: [`Make a request in the portal (<i>Privacy &amp; my data</i>) or contact ${c.dpoName}. We reply within the time the law sets, normally within 21 days, and we may ask you to prove your identity first. If you are not satisfied, you may complain to the Data Protection Authority of Sri Lanka.`] },
      { h: '9. Cookies', p: ['We use one essential session cookie to keep you signed in. We do not use advertising or tracking cookies. The app may store a small amount of data on your device (for example for offline use and notifications); you can clear it from your browser at any time.'] },
      { h: '10. Changes to this policy', p: [`We may update this policy when the law or our services change. The current version is dated ${c.eff} (version ${POLICY_VERSION}). When it changes in a way that matters, we will ask you to read and accept it again the next time you sign in.`] },
    ],
  };
}

function terms(S) {
  const c = ctx(S);
  return {
    title: 'Terms & Conditions', effective: c.eff, version: POLICY_VERSION,
    intro: `These terms apply when you register with or use ${c.legal} ("${c.name}") and its student portal. By registering or signing in you agree to them and to our Privacy Policy. If the student is under 18, a parent or guardian agrees on their behalf.`,
    sections: [
      { h: '1. Your account', ul: ['Give correct details and keep them up to date (especially mobile numbers, so we can reach you).', 'Your Student ID and PIN are personal. Do not share them. You are responsible for activity under your account; tell us at once if you think someone else has used it.', 'We may suspend an account that is shared, misused or breaks these terms.'] },
      { h: '2. Classes, fees and payments', ul: ['Class fees are set per class. A student may have a full fee, half card, free card or special fee, set by the institute; the fee shown in your portal is the fee that applies to you.', 'Monthly fees fall due on the due day of your class each month. Access to class content may be limited while a fee is overdue.', 'Pay only through the ways we offer (branch collection, offline upload of a slip, or online payment). A payment counts once it is approved and a receipt is issued.', 'Fees are not refundable except where we decide otherwise in writing or the law requires. Admission and course fees are one-off unless stated.', 'Slips you upload must be genuine. Fake or altered slips may lead to suspension and being reported.'] },
      { h: '3. Using the portal', ul: ['Use it only for your own learning. Do not try to access other people\'s data, disrupt the system or upload harmful or unlawful content.', 'Class links, recordings, notes and materials are for enrolled students only. Do not copy, record, share or publish them without written permission.', 'Be respectful in classes and messages. We may remove content and remove students for abuse or harassment.'] },
      { h: '4. Assignments and your work', p: ['Work you submit stays yours, but you allow us and your teachers to store, view and mark it, and to use it internally to improve teaching. Submit your own work; copying may be marked down or rejected.'] },
      { h: '5. AI features', p: ['Some practice tools use artificial intelligence (for example speaking practice or marking). Results are a learning aid and may contain mistakes; they do not replace your teacher\'s judgement and are not official results.'] },
      { h: '6. Our content and service', p: ['The portal, materials and branding belong to us or our licensors. We try to keep the service available but do not promise it will be uninterrupted or error-free, and we may change or pause features, for example for maintenance.'] },
      { h: '7. Our responsibility', p: ['We take reasonable care in running classes and the portal. To the extent the law allows, we are not liable for indirect or consequential loss, or for events outside our control (such as power or internet failures). Nothing in these terms limits rights you cannot lose under Sri Lankan law.'] },
      { h: '8. Personal data', p: ['How we use personal data is described in the Privacy Policy, which forms part of these terms. By using the service you confirm that you (or your parent/guardian) have read it.'] },
      { h: '9. Changes and ending', ul: [`We may change these terms. Important changes take effect after we tell you, and we may ask you to accept them again when you sign in.`, 'You may stop at any time by telling us; fees already due remain payable. We may end access if these terms are broken.'] },
      { h: '10. Law and contact', p: [`These terms are governed by the laws of Sri Lanka and the courts of Sri Lanka have jurisdiction. Questions: ${c.email}${c.phone ? ' · ' + c.phone : ''}.`] },
    ],
  };
}

module.exports = { POLICY_VERSION, privacy, terms };
