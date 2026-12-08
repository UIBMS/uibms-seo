<?php
// Only the disposable loopback CI site. The Python harness restores state.
if (home_url('/') !== 'http://127.0.0.1:8080/') {
    throw new RuntimeException('Disposable local site required.');
}
require_once dirname(UIBMS\SEO\FILE) . '/includes/business.php';
if (!function_exists('add_settings_error')) {
    require_once ABSPATH . 'wp-admin/includes/template.php';
}
use const UIBMS\SEO\SETTINGS_KEY;
use function UIBMS\SEO\sanitize_settings;
use function UIBMS\SEO\sanitize_business_settings;
use function UIBMS\SEO\business_ready;

function business_assert($value, string $message): void {
    if (!$value) {
        throw new RuntimeException('FAILED: ' . $message);
    }
    echo "PASS: $message\n";
}
$fixture = json_decode(file_get_contents(getenv('FIXTURE_FILE')), true, 512, JSON_THROW_ON_ERROR);
$path = getenv('BUSINESS_FIXTURE_BACKUP');
$mode = getenv('BUSINESS_FIXTURE_MODE');
$pages = [$fixture['front_id'], $fixture['about_id'], $fixture['contact_id']];
if ($mode === 'backup') {
    $backup = ['settings' => get_option(SETTINGS_KEY), 'logo' => get_theme_mod('custom_logo', false),
        'public' => get_option('blog_public'), 'pages' => []];
    foreach ($pages as $id) {
        $backup['pages'][$id] = get_post_field('post_content', $id, 'raw');
    }
    file_put_contents($path, wp_json_encode($backup));
    return;
}
if ($mode === 'restore') {
    $backup = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    update_option(SETTINGS_KEY, $backup['settings']);
    update_option('blog_public', $backup['public']);
    if ($backup['logo'] === false) {
        remove_theme_mod('custom_logo');
    } else {
        set_theme_mod('custom_logo', $backup['logo']);
    }
    foreach ($backup['pages'] as $id => $content) {
        wp_update_post(['ID' => (int) $id, 'post_content' => $content]);
    }
    business_assert(get_option(SETTINGS_KEY) === $backup['settings'], 'Restored original settings after business fixtures');
    return;
}
if ($mode === 'private') {
    update_option('blog_public', '0');
    return;
}
$input = UIBMS\SEO\settings();
$input['output_enabled'] = true;
$input['schema_enabled'] = true;
$input['identity_image'] = 0;
set_theme_mod('custom_logo', $fixture['logo_id']);
$input['identity_type'] = 'LocalBusiness';
$input['identity_name'] = '';
$input['business'] = [
    'confirmed' => '1', 'type' => 'Restaurant',
    'address' => ['streetAddress' => '1 Fixture Street', 'addressLocality' => 'Paphos',
        'addressRegion' => 'Paphos District', 'postalCode' => '8000', 'addressCountry' => 'cy'],
    'telephone' => '+357 99123456', 'email' => 'public@example.com',
    'areas' => "Paphos, Cyprus\nLimassol, Cyprus\nPaphos, Cyprus",
    'service_type' => 'Catering',
    'same_as' => "https://example.com/fixture-official\nhttps://example.com/fixture-official\nhttps://example.com/private?token=SECRET-TOKEN\njavascript:bad\nhttps://username:password@example.com/",
    'image' => $fixture['business_photo_id'], 'latitude' => '34.77555', 'longitude' => '32.42111',
    'hours' => [
        'Monday' => ['mode' => 'open', 'opens' => '09:00', 'closes' => '13:00', 'opens2' => '17:00', 'closes2' => '22:00'],
        'Tuesday' => ['mode' => 'closed'],
        'Wednesday' => ['mode' => 'all_day'],
        'Thursday' => ['mode' => 'open', 'opens' => '18:00', 'closes' => '03:00'],
        'Friday' => ['mode' => 'open', 'opens' => '09:00', 'closes' => '13:00', 'opens2' => '12:00', 'closes2' => '14:00'],
        'Saturday' => ['mode' => 'open', 'opens' => '25:00', 'closes' => '18:00'],
        'Sunday' => ['mode' => ''],
    ],
];
$content = '<p>Fixture restaurant at 1 Fixture Street, Paphos, Paphos District, 8000, Cyprus. Public phone +357 99123456. Email public@example.com. Catering in Paphos and Limassol. Coordinates 34.77555, 32.42111. Monday 09:00–13:00 and 17:00–22:00; Tuesday closed; Wednesday 24 hours; Thursday 18:00–03:00. Official profile <a href="https://example.com/fixture-official">profile</a>.</p>';
switch ($mode) {
    case 'local':
        break;
    case 'service':
    case 'stale':
    case 'unconfirmed':
        $input['identity_type'] = 'ServiceAreaBusiness';
        $input['identity_name'] = 'Fixture Mobile Services';
        $input['business']['service_type'] = 'Mobile DJ services';
        $input['business']['address']['streetAddress'] = 'PRIVATE ADDRESS SENTINEL';
        $input['business']['confirmed'] = $mode === 'unconfirmed' ? '0' : '1';
        $content = '<p>Fixture Mobile Services offers mobile DJ services in Paphos and Limassol, Cyprus. Public phone +357 99123456. Email public@example.com. <a href="https://example.com/fixture-official">Official profile</a>.</p>';
        break;
    case 'incomplete':
        unset($input['business']['address']['addressCountry']);
        break;
    case 'invalid_optional':
        $input['business']['latitude'] = '91.00000';
        $input['business']['longitude'] = '32.4';
        $input['business']['telephone'] = 'not a phone';
        $input['business']['email'] = 'not an email';
        $input['business']['same_as'] = ['javascript:bad', 'https://example.com/?token=SECRET-TOKEN'];
        $input['business']['hours'] = ['Monday' => ['mode' => 'open', 'opens' => '09:00', 'closes' => '09:00']];
        break;
    default:
        throw new RuntimeException('Unknown business fixture mode');
}
$clean = sanitize_settings($input);
$business = $clean['business'];
business_assert($business === sanitize_business_settings($business, $input['identity_type']), 'Business sanitization is idempotent');
business_assert(business_ready($input['identity_type'], $business) === !in_array($mode, ['incomplete', 'unconfirmed'], true), 'Business publication gate matches explicit confirmed facts');
if ($mode === 'local') {
    business_assert($business['address']['addressCountry'] === 'CY', 'Normalize valid supplied ISO country code');
    business_assert(count($business['areas']) === 2 && count($business['same_as']) === 1, 'Deduplicate public areas/profiles and omit unsafe URLs');
    business_assert(array_keys($business['hours']) === ['Monday', 'Tuesday', 'Wednesday', 'Thursday'], 'Invalid and overlapping hours rejected without invented hours');
}
if ($input['identity_type'] === 'ServiceAreaBusiness') {
    business_assert(!isset($business['address'], $business['latitude'], $business['longitude'], $business['hours'])
        && !array_intersect(['address','latitude','longitude','hours','type'], array_keys($business)), 'Service-area save strips stored premises data');
}
if ($mode === 'invalid_optional') {
    business_assert(!isset($business['latitude']) && !isset($business['longitude']) && $business['telephone'] === ''
        && $business['email'] === '' && !$business['same_as'] && !$business['hours'], 'Invalid optional business facts are omitted');
}
if ($mode === 'stale') {
    // Programmatic writes may bypass native settings sanitization. Rendering
    // must independently fail closed for stale private premises fields.
    $clean['business']['address'] = ['streetAddress' => 'PRIVATE ADDRESS SENTINEL'];
    $clean['business']['latitude'] = '34.77555';
    $clean['business']['longitude'] = '32.42111';
    $clean['business']['hours'] = $input['business']['hours'];
}
update_option(SETTINGS_KEY, $clean);
foreach ($pages as $id) {
    wp_update_post(['ID' => (int) $id, 'post_content' => $content]);
}
if ($mode === 'service') {
    // Verify native option persistence rather than the in-memory array only.
    $stored = get_option(SETTINGS_KEY)['business'];
    business_assert(!array_intersect(['address','latitude','longitude','hours'], array_keys($stored)), 'No physical address remains in saved service-area option');
}
