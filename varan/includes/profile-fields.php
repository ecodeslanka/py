<?php
/**
 * includes/profile-fields.php
 * ------------------------------------------------------------------
 * ONE definition of every field on the matrimonial application form.
 * The same list drives:
 *   - the member form   (post-ad.php)
 *   - the admin form    (admin/ad-form.php)
 *   - validation + saving (adCollectInput / adSaveRow)
 *   - the public ad page (view-ad.php) and admin review (admin/view-ad.php)
 *
 * Storage
 *   'col'  => true   the value lives in its own `ads` column (searchable)
 *   otherwise        the value lives inside the JSON column ads.profile_details
 *
 * Who can see a value on the website ('show'):
 *   'public'  everyone who opens the ad
 *   'members' only logged-in members
 *   'admin'   only the admin panel (names, addresses, workplace …)
 * Change 'show' on any field below to publish / hide it.
 * ------------------------------------------------------------------
 */

if (!defined('PHOTO_DIR')) define('PHOTO_DIR', UPLOAD_DIR . 'photos/');
if (!defined('PHOTO_URL')) define('PHOTO_URL', UPLOAD_URL . 'photos/');

/* ============================================================
   Option lists (value stored in English => label shown on screen)
   ============================================================ */

function pfYesNo() {
    return ['No' => 'No / இல்லை', 'Yes' => 'Yes / ஆம்'];
}

function pfYesNoPrivate() {
    return ['No' => 'No / இல்லை', 'Yes' => 'Yes / ஆம்', 'Prefer Not to Say' => 'Prefer not to say / கூற விரும்பவில்லை'];
}

function pfMaritalStatus() {
    return [
        'Single'        => 'Single / திருமணமாகாதவர்',
        'Divorced'      => 'Divorced / விவாகரத்தானவர்',
        'Widowed'       => 'Widowed / விதவை',
        'Widower'       => 'Widower / தபுதாரன்',
        'Single Mother' => 'Single Mother / தனித்து வாழும் தாய்',
        'Single Father' => 'Single Father / தனித்து வாழும் தந்தை',
    ];
}

/** Marital statuses that ask "Do you have children?" */
function pfMaritalWithChildren() {
    return ['Divorced', 'Widowed', 'Widower', 'Single Mother', 'Single Father', 'Separated', 'Awaiting Divorce', 'Annulled'];
}

function pfPaatham() {
    return ['1' => '1st Paatham / 1ம் பாதம்', '2' => '2nd Paatham / 2ம் பாதம்', '3' => '3rd Paatham / 3ம் பாதம்', '4' => '4th Paatham / 4ம் பாதம்', 'Not Known' => 'Not known / தெரியாது'];
}

function pfDistricts() {
    return [
        'Jaffna' => 'Jaffna / யாழ்ப்பாணம்', 'Kilinochchi' => 'Kilinochchi / கிளிநொச்சி', 'Mannar' => 'Mannar / மன்னார்',
        'Mullaitivu' => 'Mullaitivu / முல்லைத்தீவு', 'Vavuniya' => 'Vavuniya / வவுனியா', 'Trincomalee' => 'Trincomalee / திருகோணமலை',
        'Batticaloa' => 'Batticaloa / மட்டக்களப்பு', 'Ampara' => 'Ampara / அம்பாறை', 'Colombo' => 'Colombo / கொழும்பு',
        'Gampaha' => 'Gampaha / கம்பஹா', 'Kalutara' => 'Kalutara / களுத்துறை', 'Kandy' => 'Kandy / கண்டி',
        'Matale' => 'Matale / மாத்தளை', 'Nuwara Eliya' => 'Nuwara Eliya / நுவரெலியா', 'Badulla' => 'Badulla / பதுளை',
        'Monaragala' => 'Monaragala / மொனராகலை', 'Ratnapura' => 'Ratnapura / இரத்தினபுரி', 'Kegalle' => 'Kegalle / கேகாலை',
        'Kurunegala' => 'Kurunegala / குருநாகல்', 'Puttalam' => 'Puttalam / புத்தளம்', 'Anuradhapura' => 'Anuradhapura / அனுராதபுரம்',
        'Polonnaruwa' => 'Polonnaruwa / பொலன்னறுவை', 'Galle' => 'Galle / காலி', 'Matara' => 'Matara / மாத்தறை',
        'Hambantota' => 'Hambantota / அம்பாந்தோட்டை', 'India' => 'India / இந்தியா', 'Other' => 'Other / வேறு',
    ];
}

function pfLanguages() {
    return [
        'Tamil' => 'Tamil / தமிழ்', 'English' => 'English / ஆங்கிலம்', 'Sinhala' => 'Sinhala / சிங்களம்',
        'Hindi' => 'Hindi / இந்தி', 'Malayalam' => 'Malayalam / மலையாளம்', 'French' => 'French / பிரெஞ்சு',
        'German' => 'German / ஜெர்மன்', 'Other' => 'Other / வேறு',
    ];
}

function pfBloodGroups() {
    $g = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    $out = array_combine($g, $g);
    $out['Not Known'] = 'Not known / தெரியாது';
    return $out;
}

function pfDiet() {
    return [
        'Vegetarian'     => 'Vegetarian / சைவம்',
        'Non-Vegetarian' => 'Non-vegetarian / அசைவம்',
        'Eggetarian'     => 'Eggetarian / முட்டை மட்டும்',
    ];
}

function pfHabit() {
    return ['No' => 'No / இல்லை', 'Occasionally' => 'Occasionally / எப்போதாவது', 'Yes' => 'Yes / ஆம்'];
}

function pfPartnerFrom() {
    return [
        'Sri Lanka'     => 'Local (Sri Lanka) / உள்நாடு',
        'Abroad'        => 'Abroad / வெளிநாடு',
        'Both'          => 'Local or Abroad / உள்நாடு அல்லது வெளிநாடு',
        'No Preference' => 'No preference / விருப்பம் இல்லை',
        'Other'         => 'Specific country / குறிப்பிட்ட நாடு',
    ];
}

function pfMarryOutside() {
    return ['Yes' => 'Yes / ஆம்', 'No' => 'No / இல்லை', 'Open to Discuss' => 'Open to discuss / கலந்துரையாடலாம்'];
}

function pfPanchangam() {
    return [
        'Vakkiya'       => 'Vakkiya Panchangam / வாக்கிய பஞ்சாங்கம்',
        'Thirukkanitha' => 'Thirukkanitha Panchangam / திருக்கணித பஞ்சாங்கம்',
    ];
}

function pfSiblingRelations() {
    return [
        'Elder Brother'   => 'Elder Brother / அண்ணன்',
        'Younger Brother' => 'Younger Brother / தம்பி',
        'Elder Sister'    => 'Elder Sister / அக்கா',
        'Younger Sister'  => 'Younger Sister / தங்கை',
    ];
}

function pfSiblingMarital() {
    return ['Unmarried' => 'Unmarried / திருமணமாகாதவர்', 'Married' => 'Married / திருமணமானவர்', 'Other' => 'Other / வேறு'];
}

/** Turn a plain list into value => value. */
function pfList(array $list) {
    return array_combine($list, $list);
}

/* ============================================================
   Field definitions, grouped into form sections (in form order)
   ============================================================ */
function profileSections() {
    static $sections = null;
    if ($sections !== null) return $sections;

    $religions = pfList(optionsReligion());
    $countries = pfList(array_keys(optionsCountries()));

    // Helpers to build the repetitive family blocks.
    $parent = function ($p, $en, $ta) use ($religions) {
        return [
            ['type' => 'heading', 'en' => $en, 'ta' => $ta, 'icon' => $p === 'father' ? 'fa-person' : 'fa-person-dress'],
            ['key' => "{$p}_name", 'en' => ($p === 'father' ? "Father's Full Name" : "Mother's Full Name"), 'ta' => ($p === 'father' ? 'தந்தையின் முழுப்பெயர்' : 'தாயாரின் முழுப்பெயர்'), 'type' => 'text', 'show' => 'admin', 'wide' => true],
            ['key' => "{$p}_religion", 'en' => 'Religion', 'ta' => 'சமயம்', 'type' => 'select', 'options' => $religions, 'default' => 'Hindu'],
            ['key' => "{$p}_community", 'en' => 'Community', 'ta' => 'சமூகம்', 'type' => 'text'],
            ['key' => "{$p}_birth_place", 'en' => 'Place of birth', 'ta' => 'பிறந்த இடம்', 'type' => 'text', 'show' => 'admin'],
            ['key' => "{$p}_dob", 'en' => 'Date of birth', 'ta' => 'பிறந்த திகதி', 'type' => 'date', 'show' => 'admin'],
            ['key' => "{$p}_occupation", 'en' => 'Occupation', 'ta' => 'தொழில்', 'type' => 'text'],
            ['key' => "{$p}_current_occupation", 'en' => 'Current occupation', 'ta' => 'தற்போதைய தொழில்', 'type' => 'text'],
            ['key' => "{$p}_retired", 'en' => 'Retired?', 'ta' => 'ஓய்வூதியரா', 'type' => 'select', 'options' => pfYesNo()],
            ['key' => "{$p}_deceased", 'en' => 'Deceased?', 'ta' => 'மரணித்தவரா', 'type' => 'select', 'options' => pfYesNo()],
        ];
    };
    $grand = function ($p, $en, $ta) use ($religions) {
        return [
            ['type' => 'heading', 'en' => $en, 'ta' => $ta, 'icon' => 'fa-user-group', 'small' => true],
            ['key' => "{$p}_name", 'en' => 'Name', 'ta' => 'பெயர்', 'type' => 'text', 'show' => 'admin', 'wide' => true],
            ['key' => "{$p}_religion", 'en' => 'Religion', 'ta' => 'மதம்', 'type' => 'select', 'options' => $religions],
            ['key' => "{$p}_origin", 'en' => 'Ancestral Origin', 'ta' => 'பூர்வீகம்', 'type' => 'text'],
        ];
    };

    $sections = [
        'looking' => [
            'en' => 'Looking for', 'ta' => 'தேடுபவர்', 'icon' => 'fa-heart',
            'fields' => [
                ['key' => 'looking_for', 'col' => true, 'type' => 'looking_for', 'en' => 'Looking for', 'ta' => 'தேடுபவர்', 'req' => true,
                 'options' => ['Bride' => 'Bride / மணமகள்', 'Groom' => 'Groom / மணமகன்']],
            ],
        ],
        'marital' => [
            'en' => 'Marital Status', 'ta' => 'திருமண நிலை', 'icon' => 'fa-ring',
            'fields' => [
                ['key' => 'marital_status', 'col' => true, 'type' => 'radio', 'en' => 'Marital Status', 'ta' => 'திருமண நிலை', 'options' => pfMaritalStatus(), 'wide' => true,
                 'legacy' => ['Separated', 'Awaiting Divorce', 'Annulled']],
                ['key' => 'has_children', 'col' => true, 'type' => 'select', 'en' => 'Do you have children?', 'ta' => 'பிள்ளைகள் உண்டா?', 'options' => pfYesNo(),
                 'show_if' => ['marital_status', pfMaritalWithChildren()]],
                ['key' => 'children_count', 'col' => true, 'type' => 'number', 'en' => 'Number of Children', 'ta' => 'பிள்ளைகளின் எண்ணிக்கை', 'min' => 1, 'max' => 20,
                 'show_if' => ['has_children', ['Yes']]],
            ],
        ],
        'personal' => [
            'en' => 'Personal & Background Details', 'ta' => 'தனிப்பட்ட மற்றும் பின்னணி விவரங்கள்', 'icon' => 'fa-id-card',
            'fields' => [
                ['key' => 'full_name', 'en' => 'Name (Groom / Bride)', 'ta' => 'பெயர் (மணமகன் / மணமகள்)', 'type' => 'text', 'show' => 'admin'],
                ['key' => 'name_english', 'en' => 'Name in English', 'ta' => 'ஆங்கிலத்தில் பெயர்', 'type' => 'text', 'show' => 'admin'],
                ['key' => 'dob', 'col' => true, 'en' => 'Date of Birth', 'ta' => 'பிறந்த திகதி', 'type' => 'date', 'req' => true, 'show' => 'admin', 'age_preview' => true],
                ['key' => 'birth_time', 'en' => 'Time of Birth', 'ta' => 'பிறந்த நேரம்', 'type' => 'time', 'show' => 'members'],
                ['key' => 'birth_place', 'en' => 'Place of Birth', 'ta' => 'பிறந்த இடம்', 'type' => 'text', 'show' => 'members'],
                ['key' => 'zodiac_sign', 'col' => true, 'en' => 'Zodiac Sign (Rasi)', 'ta' => 'ராசி', 'type' => 'select', 'options' => pfList(optionsZodiac())],
                ['key' => 'star_nakshatram', 'col' => true, 'en' => 'Star', 'ta' => 'நட்சத்திரம்', 'type' => 'select', 'options' => pfList(optionsStar())],
                ['key' => 'star_paatham', 'en' => 'Paatham', 'ta' => 'பாதம்', 'type' => 'select', 'options' => pfPaatham()],
                ['key' => 'native_district', 'en' => 'Native District', 'ta' => 'பூர்வீக மாவட்டம்', 'type' => 'select', 'options' => pfDistricts()],
                ['key' => 'caste', 'col' => true, 'en' => 'Origin Community', 'ta' => 'பூர்வீக சமூகம்', 'type' => 'text', 'placeholder' => 'e.g. Vellalar'],
                ['key' => 'ancestral_origin', 'col' => true, 'en' => 'Ancestral Origin', 'ta' => 'வம்சாவளி', 'type' => 'select', 'options' => pfList(optionsAncestralOrigin())],
                ['key' => 'religion', 'col' => true, 'en' => 'Religion', 'ta' => 'சமயம்', 'type' => 'select', 'options' => $religions],
                ['key' => 'living_country', 'col' => true, 'en' => 'Current Living Country', 'ta' => 'வசிக்கும் நாடு', 'type' => 'select', 'options' => $countries, 'default' => 'Sri Lanka', 'no_blank' => true],
                ['key' => 'living_place', 'col' => true, 'en' => 'Current Living Place (town / city)', 'ta' => 'வசிக்கும் இடம்', 'type' => 'text', 'placeholder' => 'e.g. Jaffna / Colombo / Toronto'],
                ['key' => 'current_address', 'en' => 'Current Address', 'ta' => 'முகவரி', 'type' => 'textarea', 'show' => 'admin', 'wide' => true],
                ['key' => 'permanent_address', 'en' => 'Permanent Address', 'ta' => 'பூர்வீக முகவரி', 'type' => 'textarea', 'show' => 'admin'],
                ['key' => 'temporary_address', 'en' => 'Temporary Address', 'ta' => 'தற்காலிக முகவரி', 'type' => 'textarea', 'show' => 'admin'],
                ['key' => 'languages', 'en' => 'Known Languages', 'ta' => 'தெரிந்த மொழிகள்', 'type' => 'checkboxes', 'options' => pfLanguages(), 'wide' => true],
            ],
        ],
        'education' => [
            'en' => 'Education & Career', 'ta' => 'கல்வி மற்றும் தொழில்', 'icon' => 'fa-graduation-cap',
            'fields' => [
                ['key' => 'career_designation', 'col' => true, 'en' => 'Position / Designation', 'ta' => 'பதவி', 'type' => 'select', 'options' => 'optionsCareer'],
                ['key' => 'education', 'col' => true, 'en' => 'Educational Qualifications', 'ta' => 'கல்வித்தன்மை', 'type' => 'select', 'options' => pfList(optionsEducation())],
                ['key' => 'field_of_study', 'col' => true, 'en' => 'Field of Study', 'ta' => 'கற்கை துறை', 'type' => 'select', 'options' => 'optionsFieldOfStudy'],
                ['type' => 'heading', 'en' => 'School', 'ta' => 'பாடசாலை', 'icon' => 'fa-school', 'small' => true],
                ['key' => 'school_name', 'en' => 'School attended', 'ta' => 'படித்த பாடசாலை', 'type' => 'text'],
                ['key' => 'school_period', 'en' => 'Period', 'ta' => 'காலம்', 'type' => 'text', 'placeholder' => 'e.g. 2005 – 2017'],
                ['key' => 'school_address', 'en' => 'School address', 'ta' => 'பாடசாலை முகவரி', 'type' => 'text', 'show' => 'admin', 'wide' => true],
                ['type' => 'heading', 'en' => 'University', 'ta' => 'பல்கலைக்கழகம்', 'icon' => 'fa-building-columns', 'small' => true],
                ['key' => 'university_name', 'en' => 'University attended', 'ta' => 'படித்த பல்கலைக்கழகம்', 'type' => 'text'],
                ['key' => 'university_period', 'en' => 'Period', 'ta' => 'காலம்', 'type' => 'text', 'placeholder' => 'e.g. 2018 – 2022'],
                ['key' => 'university_address', 'en' => 'University address', 'ta' => 'பல்கலைக்கழக முகவரி', 'type' => 'text', 'show' => 'admin', 'wide' => true],
                ['type' => 'heading', 'en' => 'Qualifications & Work', 'ta' => 'தகைமைகள் மற்றும் தொழில்', 'icon' => 'fa-briefcase', 'small' => true],
                ['key' => 'qualifications', 'en' => 'Qualifications', 'ta' => 'தகைமைகள்', 'type' => 'textarea'],
                ['key' => 'special_qualifications', 'en' => 'Special qualifications', 'ta' => 'விசேட தகைமைகள்', 'type' => 'textarea'],
                ['key' => 'extra_curricular', 'en' => 'Extra-curricular activities', 'ta' => 'மேலதிக செயற்பாடுகள்', 'type' => 'textarea', 'wide' => true],
                ['key' => 'employer', 'en' => 'Workplace / Employer', 'ta' => 'தொழில் நிறுவனம்', 'type' => 'text', 'show' => 'admin'],
                ['key' => 'workplace_address', 'en' => 'Workplace Address', 'ta' => 'தொழில் முகவரி', 'type' => 'text', 'show' => 'admin'],
            ],
        ],
        'lifestyle' => [
            'en' => 'Physical & Lifestyle Details', 'ta' => 'உடல் மற்றும் வாழ்க்கை முறை', 'icon' => 'fa-person-running',
            'fields' => [
                ['key' => 'complexion', 'col' => true, 'en' => 'Complexion', 'ta' => 'நிறம்', 'type' => 'select', 'options' => pfList(optionsComplexion())],
                ['key' => 'height_feet', 'col' => true, 'en' => 'Height (in feet)', 'ta' => 'உயரம் (அடி)', 'type' => 'text', 'placeholder' => '5.6', 'suffix' => 'ft'],
                ['key' => 'weight_kg', 'en' => 'Weight (kg)', 'ta' => 'எடை (கி.கி)', 'type' => 'number', 'min' => 30, 'max' => 250, 'suffix' => 'kg'],
                ['key' => 'blood_group', 'en' => 'Blood Group', 'ta' => 'இரத்தப் பிரிவு', 'type' => 'select', 'options' => pfBloodGroups()],
                ['key' => 'diet', 'en' => 'Dietary Habit (Vegetarian / Non-vegetarian)', 'ta' => 'உணவுப் பழக்கம் (சைவம் / அசைவம்)', 'type' => 'select', 'options' => pfDiet()],
                ['key' => 'diet_compatible', 'en' => 'Can live together with a vegetarian / non-vegetarian?', 'ta' => 'சைவம் / அசைவம் கூடி வாழ முடியுமா?', 'type' => 'select', 'options' => pfYesNo()],
                ['key' => 'sports', 'en' => 'Sports activities', 'ta' => 'விளையாட்டு நடவடிக்கைகள்', 'type' => 'text'],
                ['key' => 'hobbies', 'en' => 'Hobbies', 'ta' => 'பொழுதுபோக்குகள்', 'type' => 'text'],
                ['type' => 'heading', 'en' => 'Habits', 'ta' => 'பழக்க வழக்கங்கள்', 'icon' => 'fa-smoking', 'small' => true],
                ['key' => 'smoking', 'en' => 'Smoking habit?', 'ta' => 'புகைத்தல் பழக்கம் உள்ளவரா?', 'type' => 'select', 'options' => pfHabit(), 'show' => 'members'],
                ['key' => 'drinking', 'en' => 'Do you drink alcohol?', 'ta' => 'மதுபானம் குடிப்பவரா?', 'type' => 'select', 'options' => pfHabit(), 'show' => 'members'],
                ['key' => 'drugs', 'en' => 'Do you use drugs?', 'ta' => 'போதைப் பொருள் பாவிப்பவரா?', 'type' => 'select', 'options' => pfYesNo(), 'show' => 'members'],
                ['type' => 'heading', 'en' => 'Health', 'ta' => 'ஆரோக்கியம்', 'icon' => 'fa-heart-pulse', 'small' => true],
                ['key' => 'health_status', 'en' => 'Health status', 'ta' => 'ஆரோக்கிய நிலை', 'type' => 'text', 'placeholder' => 'e.g. Good', 'show' => 'members'],
                ['key' => 'disability_status', 'col' => true, 'en' => 'Physical Disability', 'ta' => 'உடல் ஊனம் / மாற்றுத்திறனாளி', 'type' => 'select', 'options' => pfYesNoPrivate(), 'show' => 'members'],
                ['key' => 'disability_details', 'col' => true, 'en' => 'Physical disability — details', 'ta' => 'விபரம்', 'type' => 'text', 'show' => 'members', 'show_if' => ['disability_status', ['Yes']], 'wide' => true],
                ['key' => 'genetic_disease', 'en' => 'Genetic or Hereditary Disease', 'ta' => 'மரபணு அல்லது பரம்பரை நோய்', 'type' => 'select', 'options' => pfYesNoPrivate(), 'show' => 'members'],
                ['key' => 'genetic_disease_details', 'en' => 'Genetic / hereditary disease — details', 'ta' => 'விபரம்', 'type' => 'text', 'show' => 'members', 'show_if' => ['genetic_disease', ['Yes']]],
                ['key' => 'chronic_disease', 'en' => 'Chronic Disease', 'ta' => 'நீண்டகால / நாள்பட்ட நோய்', 'type' => 'select', 'options' => pfYesNoPrivate(), 'show' => 'members'],
                ['key' => 'chronic_disease_details', 'en' => 'Chronic disease — details', 'ta' => 'விபரம்', 'type' => 'text', 'show' => 'members', 'show_if' => ['chronic_disease', ['Yes']]],
                ['key' => 'hereditary_notes', 'en' => 'Hereditary conditions / notes', 'ta' => 'பரம்பரை வியாதிகள் / குறிப்புகள்', 'type' => 'textarea', 'show' => 'members', 'wide' => true,
                 'hint' => 'பரம்பரை வியாதிகளை வெளிப்படுத்துவது உங்கள் கடமை ஆகும் — It is your duty to disclose hereditary conditions.'],
            ],
        ],
        'expectations' => [
            'en' => 'Expectations from a Life Partner', 'ta' => 'வாழ்க்கைத் துணையிடம் எதிர்பார்ப்புகள்', 'icon' => 'fa-hand-holding-heart',
            'fields' => [
                ['key' => 'partner_from', 'col' => true, 'en' => 'Local / Abroad', 'ta' => 'உள்நாடு / வெளிநாடு', 'type' => 'select', 'options' => pfPartnerFrom()],
                ['key' => 'partner_from_country', 'col' => true, 'en' => 'Preferred country', 'ta' => 'விரும்பும் நாடு', 'type' => 'select', 'options' => $countries,
                 'show_if' => ['partner_from', ['Abroad', 'Both', 'Other']]],
                ['key' => 'pref_age_min', 'en' => 'Preferred age — from', 'ta' => 'விரும்பிய வயதெல்லை — இருந்து', 'type' => 'number', 'min' => 18, 'max' => 80],
                ['key' => 'pref_age_max', 'en' => 'Preferred age — to', 'ta' => 'விரும்பிய வயதெல்லை — வரை', 'type' => 'number', 'min' => 18, 'max' => 80],
                ['key' => 'pref_religion', 'en' => 'Preferred religion', 'ta' => 'விரும்பும் சமயம்', 'type' => 'select', 'options' => ['Any' => 'Any / எதுவும்'] + $religions],
                ['key' => 'pref_community', 'en' => 'Preferred community', 'ta' => 'விரும்பும் சமூகம்', 'type' => 'text'],
                ['key' => 'marry_outside', 'en' => 'Willing to marry outside religion / community?', 'ta' => 'பிற சமயம் / சமூகத்துடன் திருமணம் செய்வதற்கான விருப்பம்', 'type' => 'select', 'options' => pfMarryOutside(), 'wide' => true],
                ['key' => 'pref_religion_details', 'en' => 'Details on preferred religion / community', 'ta' => 'விரும்பும் சமயம் / சமூகம் பற்றிய விபரம்', 'type' => 'textarea', 'wide' => true],
                ['key' => 'pref_occupation', 'en' => 'Occupation', 'ta' => 'தொழில்', 'type' => 'text'],
                ['key' => 'pref_job_details', 'en' => 'Suitable job details', 'ta' => 'பொருத்தமான தொழில் விபரம்', 'type' => 'text'],
                ['key' => 'pref_stars', 'en' => 'Preferred or compatible stars', 'ta' => 'விரும்பும் அல்லது பொருந்தக்கூடிய நட்சத்திரங்கள்', 'type' => 'multiselect', 'options' => pfList(array_values(array_diff(optionsStar(), ['Not Applicable']))), 'wide' => true],
                ['key' => 'pref_numbers', 'en' => 'Preferred or compatible numbers', 'ta' => 'விரும்பும் அல்லது பொருந்தக்கூடிய எண்கள்', 'type' => 'text', 'placeholder' => 'e.g. 1, 3, 9'],
                ['key' => 'min_education', 'en' => 'Minimum educational qualification', 'ta' => 'ஆகக் குறைந்த கல்வித் தகைமை', 'type' => 'select', 'options' => pfList(optionsEducation())],
                ['key' => 'min_income', 'en' => 'Minimum monthly income', 'ta' => 'ஆகக் குறைந்த மாத வருமானம்', 'type' => 'text', 'placeholder' => 'e.g. LKR 150,000'],
                ['key' => 'min_assets', 'en' => 'Minimum assets / property', 'ta' => 'ஆகக் குறைந்த பொருள் / சொத்து', 'type' => 'text'],
            ],
        ],
        'family' => [
            'en' => 'Parent & Family Details', 'ta' => 'பெற்றோர் மற்றும் குடும்ப விவரங்கள்', 'icon' => 'fa-people-roof',
            'fields' => array_merge(
                $parent('father', "Father's Side", 'தந்தை வழி விவரங்கள்'),
                $grand('pgf', 'Paternal Grandfather', 'தந்தை வழி தாத்தா'),
                $grand('pgm', 'Paternal Grandmother', 'தந்தை வழி பாட்டி'),
                $parent('mother', "Mother's Side", 'தாய் வழி விவரங்கள்'),
                $grand('mgf', 'Maternal Grandfather', 'தாய் வழி தாத்தா'),
                $grand('mgm', 'Maternal Grandmother', 'தாய் வழி பாட்டி')
            ),
        ],
        'siblings' => [
            'en' => 'Brothers & Sisters', 'ta' => 'மணமகன் / மணமகளின் சகோதர, சகோதரிகளின் முழு விபரங்கள்', 'icon' => 'fa-children',
            'fields' => [
                ['key' => 'siblings', 'type' => 'siblings', 'en' => 'Brothers & Sisters', 'ta' => 'சகோதர, சகோதரிகள்', 'wide' => true],
            ],
        ],
        'additional' => [
            'en' => 'Additional Details', 'ta' => 'மேலதிக விவரங்கள்', 'icon' => 'fa-circle-plus',
            'fields' => [
                ['key' => 'travel_document', 'en' => 'Foreign travel / residence history — if abroad, do you hold travel documents to come to Sri Lanka?', 'ta' => 'வெளிநாடு எனின் இலங்கைக்கு வருவதற்கான பயண ஆவணம் உண்டா?', 'type' => 'textarea', 'wide' => true],
                ['key' => 'total_income', 'en' => 'Total Income', 'ta' => 'மொத்த வருமானம்', 'type' => 'text', 'show' => 'members', 'placeholder' => 'e.g. LKR 200,000 per month'],
                ['key' => 'note', 'col' => true, 'en' => 'Extra details you would like to share', 'ta' => 'மேலே குறிப்பிட்ட விபரங்களுக்கு மேலதிகமாக தெரிவிக்க விரும்பும் தகவல்கள்', 'type' => 'textarea', 'wide' => true],
            ],
        ],
        'horoscope' => [
            'en' => 'Horoscope Details', 'ta' => 'ஜாதக விவரங்கள்', 'icon' => 'fa-scroll',
            'fields' => [
                ['key' => 'birth_horoscope', 'col' => true, 'type' => 'file', 'kind' => 'horoscope', 'en' => 'Add Horoscope Chart Photo', 'ta' => 'ஜாதகக் கட்ட புகைப்படத்தை இணைக்கவும்'],
                ['key' => 'navamsam_horoscope', 'col' => true, 'type' => 'file', 'kind' => 'horoscope', 'en' => 'Navamsam Chart (optional)', 'ta' => 'நவாம்சம்'],
                ['key' => 'panchangam_type', 'en' => 'Panchangam Type', 'ta' => 'பஞ்சாங்க வகை', 'type' => 'checkboxes', 'options' => pfPanchangam(), 'wide' => true, 'tick' => true],
                ['type' => 'heading', 'en' => 'Dosham & Planetary Position', 'ta' => 'தோஷம் மற்றும் கிரக நிலை', 'icon' => 'fa-star', 'small' => true],
                ['key' => 'sevvai_dosham', 'col' => true, 'en' => 'Sevvai Dosham', 'ta' => 'செவ்வாய் தோஷம்', 'type' => 'select', 'options' => pfList(optionsSevvaiDosham())],
                ['key' => 'kiraha_pavam', 'en' => 'Kiraha Pavam', 'ta' => 'கிரக பாவம்', 'type' => 'text', 'placeholder' => 'e.g. 32 / Not calculated'],
            ],
        ],
        'photo' => [
            'en' => 'Profile Photo', 'ta' => 'புகைப்படம்', 'icon' => 'fa-camera',
            'fields' => [
                ['key' => 'profile_photo', 'col' => true, 'type' => 'file', 'kind' => 'photo', 'show' => 'members', 'wide' => true,
                 'en' => 'Add Photo of Groom / Bride', 'ta' => 'மணமகன் / மணமகளின் புகைப்படத்தை இணைக்கவும்',
                 'hint' => 'JPG, PNG or WEBP, max 6MB. Shown only to logged-in members.'],
            ],
        ],
    ];
    return $sections;
}

/** Flat list of every input field (headings removed), keyed by field key. */
function profileFields() {
    static $flat = null;
    if ($flat !== null) return $flat;
    $flat = [];
    foreach (profileSections() as $sKey => $section) {
        foreach ($section['fields'] as $f) {
            if (($f['type'] ?? '') === 'heading') continue;
            $f['section'] = $sKey;
            $flat[$f['key']] = $f;
        }
    }
    return $flat;
}

/** Resolve a field's options (an array, or the name of a function returning a list). */
function pfOptions(array $f) {
    $o = $f['options'] ?? [];
    if (is_string($o) && function_exists($o)) {
        return pfList($o());
    }
    return is_array($o) ? $o : [];
}

/** "English / தமிழ்" label for a field or section. */
function pfLabel(array $f) {
    $en = $f['en'] ?? '';
    $ta = $f['ta'] ?? '';
    if ($ta === '' || $ta === $en) return $en;
    return isTamil() ? ($ta . ' / ' . $en) : ($en . ' / ' . $ta);
}

/** Human label for a stored value (uses the option label when there is one). */
function pfValueLabel(array $f, $value) {
    if (is_array($value)) {
        $out = [];
        foreach ($value as $v) $out[] = pfValueLabel($f, $v);
        return implode(', ', $out);
    }
    $value = (string)$value;
    if ($value === '') return '';
    $opts = pfOptions($f);
    if (isset($opts[$value]) && $opts[$value] !== $value) return $opts[$value];
    return t($value);
}

/* ============================================================
   Reading values back from an ad row
   ============================================================ */

/** Decode ads.profile_details safely. */
function adDetails(array $ad) {
    $raw = $ad['profile_details'] ?? '';
    if ($raw === '' || $raw === null) return [];
    $d = json_decode($raw, true);
    return is_array($d) ? $d : [];
}

/** Flat key => value array for every field of an existing ad (columns + JSON). */
function adFormValues(array $ad) {
    $details = adDetails($ad);
    $vals = [];
    foreach (profileFields() as $key => $f) {
        if (!empty($f['col'])) {
            $vals[$key] = $ad[$key] ?? '';
        } else {
            $vals[$key] = $details[$key] ?? ($f['type'] === 'checkboxes' || $f['type'] === 'multiselect' || $f['type'] === 'siblings' ? [] : '');
        }
    }
    return $vals;
}

/* ============================================================
   Collect + validate a submitted form
   ============================================================ */

/**
 * Read $_POST for every field, validate, and split into columns + JSON.
 * Files are NOT handled here (see adHandleUploads).
 *
 * @return array ['values' => flat values for re-display, 'cols' => column values,
 *                'details' => JSON values, 'errors' => list of messages]
 */
function adCollectInput($admin = false) {
    $fields = profileFields();
    $values = [];
    $errors = [];

    // 1) Raw read (trimmed, never HTML-escaped — output is escaped on display).
    foreach ($fields as $key => $f) {
        $type = $f['type'];
        if ($type === 'file') continue;
        if ($type === 'checkboxes' || $type === 'multiselect') {
            $raw = $_POST[$key] ?? [];
            $raw = is_array($raw) ? $raw : [];
            $opts = pfOptions($f);
            $values[$key] = array_values(array_filter(array_map('strval', $raw), function ($v) use ($opts) { return isset($opts[$v]); }));
        } elseif ($type === 'siblings') {
            $values[$key] = pfCollectSiblings($_POST[$key] ?? []);
        } else {
            $values[$key] = trim((string)($_POST[$key] ?? ''));
        }
    }

    // 2) Hide-rules: a field whose condition isn't met is cleared.
    foreach ($fields as $key => $f) {
        if (empty($f['show_if'])) continue;
        [$ctrl, $wanted] = $f['show_if'];
        if (!in_array((string)($values[$ctrl] ?? ''), $wanted, true)) {
            $values[$key] = '';
        }
    }

    // 3) Validation.
    foreach ($fields as $key => $f) {
        $type = $f['type'];
        if (in_array($type, ['file', 'checkboxes', 'multiselect', 'siblings'], true)) continue;
        $v = $values[$key];
        $label = $f['en'];
        if ($v === '') {
            if (!empty($f['req'])) {
                $errors[] = t('{field} is required.', ['field' => pfLabel($f)]);
            }
            continue;
        }
        if (in_array($type, ['select', 'radio', 'looking_for'], true)) {
            $opts = pfOptions($f);
            $legacy = $f['legacy'] ?? [];
            if (!isset($opts[$v]) && !in_array($v, $legacy, true)) {
                $errors[] = t('Invalid selection for {field}.', ['field' => pfLabel($f)]);
                $values[$key] = '';
            }
        } elseif ($type === 'number') {
            if (!preg_match('/^\d+(\.\d+)?$/', $v) || (isset($f['min']) && $v < $f['min']) || (isset($f['max']) && $v > $f['max'])) {
                $errors[] = t('Please enter a valid number for {field}.', ['field' => pfLabel($f)]);
            }
        } elseif ($type === 'date') {
            $d = DateTime::createFromFormat('Y-m-d', $v);
            if (!$d || $d->format('Y-m-d') !== $v) {
                $errors[] = t('Please enter a valid date for {field}.', ['field' => pfLabel($f)]);
            }
        } elseif ($type === 'time') {
            if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $v)) {
                $errors[] = t('Please enter a valid time for {field}.', ['field' => pfLabel($f)]);
            }
        } else {
            $max = ($type === 'textarea') ? 3000 : 255;
            if (mb_strlen($v) > $max) {
                $values[$key] = mb_substr($v, 0, $max);
            }
        }
    }

    // Field-specific rules.
    if (($values['dob'] ?? '') !== '') {
        $age = calculateAge($values['dob']);
        if ($age === null || $age < 18) {
            $errors[] = t('The person in this ad must be at least 18 years old.');
        }
    }
    if (($values['has_children'] ?? '') === 'Yes' && ($values['children_count'] ?? '') === '') {
        $errors[] = t('Please enter a valid number of children (1-20).');
    }
    if (($values['pref_age_min'] ?? '') !== '' && ($values['pref_age_max'] ?? '') !== ''
        && (int)$values['pref_age_min'] > (int)$values['pref_age_max']) {
        $errors[] = t('Preferred age "from" must be lower than "to".');
    }

    // 4) Split into columns and JSON.
    $cols = [];
    $details = [];
    foreach ($fields as $key => $f) {
        if ($f['type'] === 'file') continue;
        $v = $values[$key];
        if (!empty($f['col'])) {
            $cols[$key] = ($v === '') ? null : $v;
        } else {
            if ($v !== '' && $v !== []) $details[$key] = $v;
        }
    }
    // Columns that must never be NULL.
    $cols['living_country'] = $cols['living_country'] ?? 'Sri Lanka';
    // Gender is derived from "Looking For": an ad seeking a Bride is posted for a groom.
    $cols['gender'] = (($values['looking_for'] ?? '') === 'Groom') ? 'Female' : 'Male';

    return ['values' => $values, 'cols' => $cols, 'details' => $details, 'errors' => $errors];
}

/** Clean the repeatable siblings rows; drops empty rows. */
function pfCollectSiblings($raw) {
    $out = [];
    if (!is_array($raw)) return $out;
    $rel = pfSiblingRelations();
    $mar = pfSiblingMarital();
    foreach ($raw as $row) {
        if (!is_array($row)) continue;
        $r = [
            'relation'   => trim((string)($row['relation'] ?? '')),
            'name'       => mb_substr(trim((string)($row['name'] ?? '')), 0, 150),
            'age'        => preg_replace('/\D/', '', (string)($row['age'] ?? '')),
            'marital'    => trim((string)($row['marital'] ?? '')),
            'occupation' => mb_substr(trim((string)($row['occupation'] ?? '')), 0, 150),
            'details'    => mb_substr(trim((string)($row['details'] ?? '')), 0, 500),
        ];
        if (!isset($rel[$r['relation']])) $r['relation'] = '';
        if (!isset($mar[$r['marital']])) $r['marital'] = '';
        if ($r['age'] !== '' && ((int)$r['age'] < 0 || (int)$r['age'] > 120)) $r['age'] = '';
        if (implode('', $r) === '') continue;
        $out[] = $r;
        if (count($out) >= 15) break;
    }
    return $out;
}

/* ============================================================
   File uploads (horoscope charts + profile photo)
   ============================================================ */

/** Validate + store an uploaded profile photo. null = none sent, false = invalid. */
function uploadProfilePhoto($file) {
    if (!isset($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    try {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
    } catch (Throwable $e) {
        return false;
    }
    if (!isset($allowed[$mime]) || $file['size'] > 6 * 1024 * 1024) return false;
    if (!is_dir(PHOTO_DIR)) mkdir(PHOTO_DIR, 0755, true);
    $filename = 'photo_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    return move_uploaded_file($file['tmp_name'], PHOTO_DIR . $filename) ? $filename : false;
}

/** Public URL of a stored file for a file field. */
function pfFileUrl(array $f, $filename) {
    if ($filename === '' || $filename === null) return '';
    return (($f['kind'] ?? '') === 'photo' ? PHOTO_URL : HOROSCOPE_URL) . rawurlencode($filename);
}

/**
 * Handle every file field. Keeps the existing file (edit mode) when nothing new is sent;
 * an admin can also tick "remove".
 * @return array [column => filename|null, ...] plus 'errors'
 */
function adHandleUploads(array $existing = [], $allowRemove = false) {
    $out = [];
    $errors = [];
    foreach (profileFields() as $key => $f) {
        if ($f['type'] !== 'file') continue;
        $current = $existing[$key] ?? null;
        if ($allowRemove && !empty($_POST['remove_' . $key])) $current = null;
        $file = $_FILES[$key] ?? null;
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $stored = ($f['kind'] === 'photo') ? uploadProfilePhoto($file) : uploadHoroscopeFile($file);
            if ($stored === false) {
                $errors[] = ($f['kind'] === 'photo')
                    ? t('The profile photo must be a JPG, PNG or WEBP image under 6MB.')
                    : t('{field}: the file must be a JPG, PNG, WEBP or PDF under 6MB.', ['field' => pfLabel($f)]);
            } elseif ($stored !== null) {
                $current = $stored;
            }
        }
        $out[$key] = $current;
    }
    return ['files' => $out, 'errors' => $errors];
}

/* ============================================================
   Saving
   ============================================================ */

/**
 * INSERT (no $id) or UPDATE (with $id) an ad from a column => value map.
 * Column names come only from profileFields() / fixed code, never from user input.
 * Returns the ad id.
 */
function adSaveRow(array $cols, $id = 0) {
    $conn = db();
    $names = array_keys($cols);
    foreach ($names as $n) {
        if (!preg_match('/^[a-z_]+$/', $n)) throw new RuntimeException('Bad column name');
    }
    $params = array_values($cols);
    if ($id) {
        $sql = 'UPDATE ads SET ' . implode(', ', array_map(function ($n) { return "`$n` = ?"; }, $names)) . ' WHERE id = ?';
        $params[] = (int)$id;
    } else {
        $sql = 'INSERT INTO ads (`' . implode('`, `', $names) . '`) VALUES (' . implode(', ', array_fill(0, count($names), '?')) . ')';
    }
    $stmt = $conn->prepare($sql);
    $types = '';
    foreach ($params as $p) {
        $types .= is_int($p) ? 'i' : 's';
    }
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return $id ? (int)$id : (int)$stmt->insert_id;
}

/** Merge collected columns + JSON + files into one column map ready for adSaveRow(). */
function adBuildColumns(array $input, array $files) {
    $cols = $input['cols'];
    foreach ($files as $k => $v) $cols[$k] = $v;
    $cols['profile_details'] = json_encode($input['details'], JSON_UNESCAPED_UNICODE);
    if (isset($cols['children_count']) && $cols['children_count'] !== null) $cols['children_count'] = (int)$cols['children_count'];
    return $cols;
}

/* ============================================================
   Self-healing migration for the new columns
   ============================================================ */
function ensureProfileColumns() {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $conn = db();
        $existing = [];
        $res = $conn->query('SHOW COLUMNS FROM ads');
        if ($res) while ($row = $res->fetch_assoc()) $existing[$row['Field']] = $row;
        $alters = [];
        if (!isset($existing['profile_photo']))   $alters[] = 'ADD COLUMN profile_photo VARCHAR(255) DEFAULT NULL AFTER navamsam_horoscope';
        if (!isset($existing['profile_details'])) $alters[] = 'ADD COLUMN profile_details LONGTEXT DEFAULT NULL AFTER note';
        if ($alters) $conn->query('ALTER TABLE ads ' . implode(', ', $alters));
    } catch (Throwable $e) {
        // Already applied by a concurrent request, or no database yet — ignore.
    }
}

/* ============================================================
   Rendering — form inputs
   ============================================================ */

/**
 * Render one form section's fields.
 * $ctx: 'site' (member form, Select2 via .select2-field) or 'admin'.
 */
function renderProfileSection($sKey, array $values, $ctx = 'site', array $existingFiles = []) {
    $sections = profileSections();
    $section = $sections[$sKey];
    $GLOBALS['__pfValues'] = $values;
    foreach ($section['fields'] as $f) {
        if (($f['type'] ?? '') === 'heading') {
            echo '<div class="pf-subheading' . (!empty($f['small']) ? ' pf-subheading--small' : '') . '"><i class="fa-solid ' . sanitize($f['icon'] ?? 'fa-circle') . '"></i> ' . sanitize(pfLabel($f)) . '</div>';
            continue;
        }
        renderProfileField($f, $values[$f['key']] ?? ($f['default'] ?? ''), $ctx, $existingFiles[$f['key']] ?? null);
    }
}

function renderProfileField(array $f, $value, $ctx, $existingFile = null) {
    $key = $f['key'];
    $type = $f['type'];
    $id = 'pf_' . $key;
    $sel2 = $ctx === 'site' ? ' select2-field' : '';
    $wide = !empty($f['wide']) || in_array($type, ['radio', 'looking_for', 'siblings'], true);
    $attrs = '';
    if (!empty($f['show_if'])) {
        $attrs .= ' data-show-if="' . sanitize(json_encode(['field' => $f['show_if'][0], 'values' => $f['show_if'][1]])) . '"';
        if (!in_array((string)($GLOBALS['__pfValues'][$f['show_if'][0]] ?? ''), $f['show_if'][1], true)) {
            $attrs .= ' style="display:none;"';
        }
    }
    $req = !empty($f['req']) ? ' <span class="req">*</span>' : '';
    $label = sanitize(pfLabel($f));

    echo '<div class="field pf-field pf-type-' . $type . ($wide ? ' field-wide' : '') . '"' . $attrs . '>';

    switch ($type) {
        case 'looking_for':
            echo '<div class="looking-choice">';
            foreach (pfOptions($f) as $val => $lab) {
                $icon = $val === 'Bride' ? 'fa-person-dress' : 'fa-person';
                $parts = explode(' / ', $lab);
                echo '<label class="looking-card looking-card--' . strtolower($val) . '">'
                    . '<input type="radio" name="looking_for" value="' . sanitize($val) . '"' . ($value === $val ? ' checked' : '') . ' required>'
                    . '<span class="looking-icon"><i class="fa-solid ' . $icon . '"></i></span>'
                    . '<span class="looking-ta">' . sanitize($parts[1] ?? '') . '</span>'
                    . '<span class="looking-en">' . sanitize($parts[0]) . '</span>'
                    . '</label>';
            }
            echo '</div>';
            break;

        case 'radio':
            echo '<label>' . $label . $req . '</label><div class="radio-row pf-radio-row">';
            $opts = pfOptions($f);
            if ($value !== '' && !isset($opts[$value])) $opts[$value] = $value; // legacy value
            foreach ($opts as $val => $lab) {
                echo '<label class="radio-pill"><input type="radio" name="' . sanitize($key) . '" value="' . sanitize($val) . '"' . ((string)$value === (string)$val ? ' checked' : '') . '> ' . sanitize($lab) . '</label>';
            }
            echo '</div>';
            break;

        case 'select':
            echo '<label for="' . $id . '">' . $label . $req . '</label>';
            echo '<select name="' . sanitize($key) . '" id="' . $id . '" class="pf-control' . $sel2 . '">';
            if (empty($f['no_blank'])) echo '<option value="">' . te('Select') . '</option>';
            $opts = pfOptions($f);
            if ($value !== '' && $value !== null && !isset($opts[$value])) $opts[$value] = $value;
            foreach ($opts as $val => $lab) {
                echo '<option value="' . sanitize($val) . '"' . ((string)$value === (string)$val ? ' selected' : '') . '>' . sanitize($val === $lab ? t($lab) : $lab) . '</option>';
            }
            echo '</select>';
            break;

        case 'multiselect':
            $value = is_array($value) ? $value : [];
            echo '<label for="' . $id . '">' . $label . '</label>';
            echo '<select name="' . sanitize($key) . '[]" id="' . $id . '" class="pf-control' . $sel2 . '" multiple data-placeholder="' . te('Select') . '">';
            foreach (pfOptions($f) as $val => $lab) {
                echo '<option value="' . sanitize($val) . '"' . (in_array((string)$val, $value, true) ? ' selected' : '') . '>' . sanitize($lab) . '</option>';
            }
            echo '</select>';
            break;

        case 'checkboxes':
            $value = is_array($value) ? $value : [];
            echo '<label>' . $label . '</label><div class="pf-checks' . (!empty($f['tick']) ? ' pf-checks--tick' : '') . '">';
            foreach (pfOptions($f) as $val => $lab) {
                echo '<label class="pf-check"><input type="checkbox" name="' . sanitize($key) . '[]" value="' . sanitize($val) . '"' . (in_array((string)$val, $value, true) ? ' checked' : '') . '> <span>' . sanitize($lab) . '</span></label>';
            }
            echo '</div>';
            break;

        case 'textarea':
            echo '<label for="' . $id . '">' . $label . $req . '</label>';
            echo '<textarea name="' . sanitize($key) . '" id="' . $id . '" rows="3" placeholder="' . sanitize($f['placeholder'] ?? '') . '">' . sanitize($value) . '</textarea>';
            break;

        case 'file':
            $accept = ($f['kind'] === 'photo') ? 'image/png, image/jpeg, image/webp' : 'image/png, image/jpeg, image/webp, application/pdf';
            $icon = ($f['kind'] === 'photo') ? 'fa-camera' : 'fa-cloud-arrow-up';
            echo '<label for="' . $id . '">' . $label . '</label>';
            echo '<div class="file-upload-box"><input type="file" name="' . sanitize($key) . '" id="' . $id . '" accept="' . $accept . '">'
                . '<label for="' . $id . '" class="file-upload-btn"><i class="fa-solid ' . $icon . '"></i> <span data-default="' . sanitize(pfLabel($f)) . '">' . sanitize(pfLabel($f)) . '</span></label></div>';
            echo '<small class="field-hint">' . te($f['hint'] ?? 'JPG, PNG, WEBP or PDF, max 6MB.') . '</small>';
            if ($existingFile) {
                $url = pfFileUrl($f, $existingFile);
                echo '<small class="field-hint pf-current-file">' . te('Current file') . ': <a href="' . sanitize($url) . '" target="_blank" rel="noopener">' . te('view') . '</a> — ' . te('leave blank to keep');
                if ($ctx === 'admin') {
                    echo ' &middot; <label class="checkbox-inline" style="display:inline-flex;gap:5px;"><input type="checkbox" name="remove_' . sanitize($key) . '" value="1" style="width:auto;"> ' . te('remove') . '</label>';
                }
                echo '</small>';
            }
            break;

        case 'siblings':
            renderSiblingsEditor(is_array($value) ? $value : [], $ctx);
            break;

        default: // text, number, date, time
            $htmlType = in_array($type, ['number', 'date', 'time'], true) ? $type : 'text';
            $extra = '';
            if (isset($f['min'])) $extra .= ' min="' . (int)$f['min'] . '"';
            if (isset($f['max'])) $extra .= ' max="' . (int)$f['max'] . '"';
            if ($key === 'dob') $extra .= ' max="' . date('Y-m-d', strtotime('-18 years')) . '" required';
            if ($type === 'number') $extra .= ' step="any"';
            echo '<label for="' . $id . '">' . $label . $req . '</label>';
            echo '<input type="' . $htmlType . '" name="' . sanitize($key) . '" id="' . ($key === 'dob' ? 'dob' : $id) . '" value="' . sanitize($value) . '" placeholder="' . sanitize($f['placeholder'] ?? '') . '"' . $extra . '>';
            if (!empty($f['age_preview'])) echo '<small id="agePreview" class="field-hint"></small>';
    }

    if (!empty($f['hint']) && $type !== 'file') {
        echo '<small class="field-hint">' . sanitize($f['hint']) . '</small>';
    }
    echo '</div>';
}

/** Repeatable "Add brother / sister" rows. */
function renderSiblingsEditor(array $rows, $ctx) {
    $rowHtml = function ($i, array $r) {
        $sel = function ($name, $opts, $cur) {
            $h = '<select name="' . $name . '" class="no-select2"><option value="">' . te('Select') . '</option>';
            foreach ($opts as $v => $l) $h .= '<option value="' . sanitize($v) . '"' . ((string)$cur === (string)$v ? ' selected' : '') . '>' . sanitize($l) . '</option>';
            return $h . '</select>';
        };
        $p = 'siblings[' . $i . ']';
        return '<div class="sibling-row">'
            . '<div class="sibling-row-head"><strong><i class="fa-solid fa-user"></i> ' . te('Sibling') . ' <span class="sibling-no"></span></strong>'
            . '<button type="button" class="btn btn-ghost btn-sm sibling-remove"><i class="fa-solid fa-trash"></i> ' . te('Remove') . '</button></div>'
            . '<div class="sibling-grid">'
            . '<div class="field"><label>' . te('Relationship') . ' / உறவு</label>' . $sel($p . '[relation]', pfSiblingRelations(), $r['relation'] ?? '') . '</div>'
            . '<div class="field"><label>' . te('Name') . ' / பெயர்</label><input type="text" name="' . $p . '[name]" value="' . sanitize($r['name'] ?? '') . '"></div>'
            . '<div class="field"><label>' . te('Age') . ' / வயது</label><input type="number" min="0" max="120" name="' . $p . '[age]" value="' . sanitize($r['age'] ?? '') . '"></div>'
            . '<div class="field"><label>' . te('Marital Status') . ' / திருமண நிலை</label>' . $sel($p . '[marital]', pfSiblingMarital(), $r['marital'] ?? '') . '</div>'
            . '<div class="field"><label>' . te('Occupation') . ' / தொழில்</label><input type="text" name="' . $p . '[occupation]" value="' . sanitize($r['occupation'] ?? '') . '"></div>'
            . '<div class="field"><label>' . te('Other details') . ' / மேலதிக விபரம்</label><input type="text" name="' . $p . '[details]" value="' . sanitize($r['details'] ?? '') . '" placeholder="' . te('e.g. spouse, living country') . '"></div>'
            . '</div></div>';
    };
    echo '<div class="siblings-editor" data-next-index="' . count($rows) . '">';
    echo '<p class="field-hint" style="margin:0 0 10px;">' . te('Add every brother and sister — use the button below for each one.') . '</p>';
    echo '<div class="siblings-list">';
    foreach (array_values($rows) as $i => $r) echo $rowHtml($i, $r);
    echo '</div>';
    echo '<template class="sibling-template">' . $rowHtml('__i__', []) . '</template>';
    echo '<button type="button" class="btn btn-ghost sibling-add"><i class="fa-solid fa-user-plus"></i> ' . te('Add Brother / Sister') . ' <span style="opacity:.8">/ சகோதரரைச் சேர்க்க</span></button>';
    echo '</div>';
}

/** Small script: conditional fields + sibling add/remove. Print once per form page. */
function renderProfileFormScript() {
    ?>
<script>
(function () {
  function valueOf(name) {
    var els = document.querySelectorAll('[name="' + name + '"]');
    for (var i = 0; i < els.length; i++) {
      var el = els[i];
      if (el.type === 'radio') { if (el.checked) return el.value; } else { return el.value; }
    }
    return '';
  }
  function syncAll() {
    document.querySelectorAll('[data-show-if]').forEach(function (box) {
      var rule; try { rule = JSON.parse(box.getAttribute('data-show-if')); } catch (e) { return; }
      var ctrl = document.querySelector('[name="' + rule.field + '"]');
      var ctrlBox = ctrl ? ctrl.closest('.pf-field') : null;
      var ctrlVisible = !ctrlBox || ctrlBox.style.display !== 'none';
      box.style.display = (ctrlVisible && rule.values.indexOf(valueOf(rule.field)) !== -1) ? '' : 'none';
    });
  }
  document.addEventListener('change', syncAll);
  // Select2 fires jQuery-only change events; jQuery loads after this script, so bind on load.
  window.addEventListener('load', function () {
    if (window.jQuery) window.jQuery(document).on('change', 'select', syncAll);
    syncAll();
  });
  syncAll();

  document.querySelectorAll('.siblings-editor').forEach(function (ed) {
    var list = ed.querySelector('.siblings-list');
    var tpl = ed.querySelector('.sibling-template');
    function renumber() {
      list.querySelectorAll('.sibling-row').forEach(function (row, i) {
        var n = row.querySelector('.sibling-no'); if (n) n.textContent = i + 1;
      });
    }
    ed.querySelector('.sibling-add').addEventListener('click', function () {
      var idx = parseInt(ed.getAttribute('data-next-index') || '0', 10);
      ed.setAttribute('data-next-index', idx + 1);
      var wrap = document.createElement('div');
      wrap.innerHTML = tpl.innerHTML.replace(/__i__/g, idx);
      var row = wrap.firstElementChild;
      list.appendChild(row);
      renumber();
      var first = row.querySelector('select, input'); if (first) first.focus();
    });
    list.addEventListener('click', function (e) {
      var btn = e.target.closest('.sibling-remove');
      if (!btn) return;
      btn.closest('.sibling-row').remove();
      renumber();
    });
    if (!list.children.length) ed.querySelector('.sibling-add').click();
    renumber();
  });
})();
</script>
    <?php
}

/* ============================================================
   Rendering — read-only ad details
   ============================================================ */

/** Can this audience see a field? $audience: 'public' | 'members' | 'admin' */
function pfVisible(array $f, $audience) {
    $show = $f['show'] ?? 'public';
    if ($audience === 'admin') return true;
    if ($audience === 'members') return $show !== 'admin';
    return $show === 'public';
}

/**
 * Render every section of an ad as read-only detail tables.
 * Sections with nothing to show are skipped. $skip = section keys not to render.
 */
function renderAdDetails(array $ad, $audience = 'public', array $skip = []) {
    $values = adFormValues($ad);
    foreach (profileSections() as $sKey => $section) {
        if (in_array($sKey, $skip, true)) continue;
        $rows = [];
        $pendingHeading = null;
        foreach ($section['fields'] as $f) {
            if (($f['type'] ?? '') === 'heading') { $pendingHeading = $f; continue; }
            if (!pfVisible($f, $audience)) continue;
            if (in_array($f['type'], ['file', 'looking_for'], true)) continue;
            $v = $values[$f['key']] ?? '';
            if ($f['type'] === 'siblings') {
                if (!empty($v)) $rows[] = ['siblings', $v];
                continue;
            }
            if ($v === '' || $v === null || $v === []) continue;
            if ($pendingHeading) { $rows[] = ['heading', $pendingHeading]; $pendingHeading = null; }
            $text = pfValueLabel($f, $v);
            if (!empty($f['suffix'])) $text .= ' ' . t($f['suffix']);
            if ($f['type'] === 'time') $text = date('h:i A', strtotime($v));
            if ($f['type'] === 'date') $text = date('d M Y', strtotime($v));
            $rows[] = ['field', $f, $text];
        }
        if (!$rows) continue;

        echo '<div class="pf-view-section">';
        echo '<h4 class="pf-view-title"><i class="fa-solid ' . sanitize($section['icon']) . '"></i> ' . sanitize(pfLabel($section)) . '</h4>';
        $open = false;
        foreach ($rows as $row) {
            if ($row[0] === 'heading') {
                if ($open) { echo '</div>'; $open = false; }
                echo '<div class="pf-view-sub">' . sanitize(pfLabel($row[1])) . '</div>';
            } elseif ($row[0] === 'siblings') {
                if ($open) { echo '</div>'; $open = false; }
                renderSiblingsView($row[1], $audience);
            } else {
                if (!$open) { echo '<div class="profile-detail-table">'; $open = true; }
                $wide = in_array($row[1]['type'], ['textarea', 'checkboxes', 'multiselect'], true);
                $lock = ($audience === 'admin' && ($row[1]['show'] ?? 'public') !== 'public')
                    ? ' <i class="fa-solid fa-lock pf-lock" title="' . (($row[1]['show'] ?? '') === 'members' ? 'Logged-in members only' : 'Admin only') . '"></i>' : '';
                echo '<div' . ($wide ? ' class="pf-wide"' : '') . '><span>' . sanitize(pfLabel($row[1])) . $lock . '</span><strong>' . nl2br(sanitize($row[2])) . '</strong></div>';
            }
        }
        if ($open) echo '</div>';
        echo '</div>';
    }
}

function renderSiblingsView(array $rows, $audience) {
    $rel = pfSiblingRelations();
    $mar = pfSiblingMarital();
    echo '<div class="sibling-cards">';
    foreach ($rows as $i => $r) {
        echo '<div class="sibling-card"><strong>' . sanitize($rel[$r['relation'] ?? ''] ?? t('Sibling') . ' ' . ($i + 1)) . '</strong><ul>';
        if ($audience === 'admin' && !empty($r['name'])) echo '<li><span>' . te('Name') . ':</span> ' . sanitize($r['name']) . '</li>';
        if (!empty($r['age'])) echo '<li><span>' . te('Age') . ':</span> ' . (int)$r['age'] . '</li>';
        if (!empty($r['marital'])) echo '<li><span>' . te('Marital Status') . ':</span> ' . sanitize($mar[$r['marital']] ?? $r['marital']) . '</li>';
        if (!empty($r['occupation'])) echo '<li><span>' . te('Occupation') . ':</span> ' . sanitize($r['occupation']) . '</li>';
        if (!empty($r['details'])) echo '<li><span>' . te('Details') . ':</span> ' . sanitize($r['details']) . '</li>';
        echo '</ul></div>';
    }
    echo '</div>';
}

/* ============================================================
   Contact channels (call / WhatsApp) — shared by both forms
   ============================================================ */
function adCollectContact() {
    $receiveCall     = isset($_POST['receive_call']);
    $callCountryCode = preg_replace('/\D/', '', $_POST['call_country_code'] ?? '94');
    $callPhone       = preg_replace('/\D/', '', $_POST['call_phone'] ?? '');
    $receiveWa       = isset($_POST['receive_whatsapp']);
    $waSame          = isset($_POST['whatsapp_same_as_call']);
    $waCountryCode   = preg_replace('/\D/', '', $_POST['whatsapp_country_code'] ?? '94');
    $waPhone         = preg_replace('/\D/', '', $_POST['whatsapp_phone'] ?? '');
    if ($waSame) {
        $waCountryCode = $callCountryCode;
        $waPhone = $callPhone;
    }
    $errors = [];
    if (!$receiveCall && !$receiveWa) {
        $errors[] = t('Please enable at least one contact method (Call or WhatsApp) so interested members can reach you.');
    }
    if ($receiveCall && $callPhone === '') $errors[] = t('Please enter a phone number to receive calls.');
    if ($receiveWa && $waPhone === '') $errors[] = t('Please enter a WhatsApp number (or tick "Same as above").');

    return [
        'cols' => [
            'receive_call' => $receiveCall ? 1 : 0,
            'call_country_code' => $callCountryCode ?: '94',
            'call_phone' => $callPhone,
            'receive_whatsapp' => $receiveWa ? 1 : 0,
            'whatsapp_same_as_call' => $waSame ? 1 : 0,
            'whatsapp_country_code' => $waCountryCode ?: '94',
            'whatsapp_phone' => $waPhone,
        ],
        'errors' => $errors,
    ];
}

/** Order of the sections on the application form. */
function adFormSectionOrder() {
    return ['looking', 'marital', 'personal', 'education', 'lifestyle', 'expectations', 'family', 'siblings', 'additional', 'horoscope', 'photo'];
}
