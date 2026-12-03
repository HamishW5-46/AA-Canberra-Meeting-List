<?php
/**
 * Run with: php tools/tests/import-locations.php
 * Uses the real importer with in-memory WordPress storage. No live services.
 */
error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// Load only the required helpers to isolate unrelated WordPress side effects.
function load_tsml_test_helpers($file, $names)
{
    $tokens = token_get_all(file_get_contents($file));
    for ($i = 0; $i < count($tokens); $i++) {
        if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_FUNCTION) {
            continue;
        }
        $j = $i + 1;
        while (is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
            $j++;
        }
        if (!is_array($tokens[$j]) || $tokens[$j][0] !== T_STRING || !in_array($tokens[$j][1], $names, true)) {
            continue;
        }
        $code = '';
        $depth = 0;
        $started = false;
        for (; $i < count($tokens); $i++) {
            $token = $tokens[$i];
            $code .= is_array($token) ? $token[1] : $token;
            if ($token === '{') {
                $depth++;
                $started = true;
            }
            if ($token === '}') {
                $depth--;
            }
            if ($started && !$depth) {
                break;
            }
        }
        eval($code);
    }
}

function add_action() {}
function add_filter() {}
function remove_filter() {}
function get_bloginfo() { return 'en-AU'; }
function plugin_basename($path) { return basename($path); }
function get_option($key, $default = false) { return isset($GLOBALS['options'][$key]) ? $GLOBALS['options'][$key] : $default; }
function update_option($key, $value) { $GLOBALS['options'][$key] = $value; }
function delete_option($key) { unset($GLOBALS['options'][$key]); }
function current_time($format) { return $format === 'timestamp' ? time() : date($format); }
function __($text) { return $text; }
function _n($one, $many, $count) { return $count === 1 ? $one : $many; }
function number_format_i18n($number) { return number_format($number); }
function esc_url_raw($value) { return $value; }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function sanitize_title($value) { return strtolower(trim(preg_replace('/[^a-z0-9-]+/i', '-', $value), '-')); }
function get_users() { return []; }
function get_current_user_id() { return 0; }
function get_gmt_from_date($date) { return $date; }
function tsml_timezone_parse($timezone) { return $timezone; }
function tsml_get_option_array($key) { return get_option($key, []); }
function tsml_get_data_source_ids() { return array_column($GLOBALS['local_meetings'], 'id'); }
function tsml_get_meetings() { return $GLOBALS['local_meetings']; }
function tsml_get_locations() { return $GLOBALS['locations']; }
function tsml_get_all_groups() { return [(object) ['post_title' => "Sixth Chapter Men's Group", 'ID' => 27968]]; }
function term_exists() { return ['term_id' => 185]; }
function wp_insert_post($post)
{
    $id = isset($post['ID']) ? $post['ID'] : ++$GLOBALS['next_id'];
    $GLOBALS['posts'][$id] = $post;
    return $id;
}
function wp_update_post($post) { return wp_insert_post($post); }
function update_post_meta($id, $key, $value) { $GLOBALS['meta'][$id][$key] = $value; }
function metadata_exists($type, $id, $key) { return isset($GLOBALS['meta'][$id][$key]); }
function delete_post_meta($id, $key) { unset($GLOBALS['meta'][$id][$key]); }
function wp_set_object_terms($id, $terms, $taxonomy) { $GLOBALS['terms'][$id][$taxonomy] = $terms; }
function tsml_log() {}
function tsml_alert() {}
function tsml_format_day_and_time() { return 'Monday @ 19:00'; }
function tsml_delete_orphans() {}
function tsml_count_meetings() { return count($GLOBALS['local_meetings']); }
function tsml_count_locations() { return count($GLOBALS['locations']); }
function tsml_count_regions() { return 1; }
function tsml_count_groups() { return 1; }
function tsml_cache_rebuild() {}
function tsml_update_types_in_use() {}
function tsml_bounds() {}
function tsml_geocode_geoapify()
{
    $GLOBALS['provider_calls']++;
    return $GLOBALS['provider_response'];
}
function wp_safe_remote_get() { return $GLOBALS['feed_response']; }
function expect($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    $GLOBALS['checks']++;
    echo 'PASS: ' . $message . PHP_EOL;
}

$root = dirname(__DIR__, 2);
define('TSML_GROUP_CONTACT_COUNT', 3);
$options = ['tsml_cache' => '/unused'];
require $root . '/includes/variables.php';
load_tsml_test_helpers($root . '/includes/functions.php', ['tsml_compare_meetings', 'tsml_get_import_hash', 'tsml_geocode', 'tsml_sanitize_text_area', 'tsml_string_ends']);
load_tsml_test_helpers($root . '/includes/functions_format.php', ['tsml_format_time_reverse']);
require $root . '/includes/functions_import.php';
$tsml_custom_meeting_fields = [];
$tsml_geocoding_overrides = [];
$tsml_programs['aa']['types'] = ['M' => 'Men', 'O' => 'Open'];
$tsml_days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$tsml_meeting_attendance_options = ['in_person' => 'In person', 'online' => 'Online', 'hybrid' => 'Hybrid', 'inactive' => 'Inactive'];
$url = 'https://meetings.aa.org.au/wp-admin/admin-ajax.php?action=meetings&region=act';
$raw_feed = [
    'id' => 251323,
    'name' => "Sixth Chapter Men's Tuggeranong Monday",
    'slug' => 'sixth-chapter-mens-tuggeranong-monday',
    'notes' => "Meeting in venue. Zoom no longer available.\nAll males with a desire to stop drinking welcome",
    'updated' => '2026-06-05 03:21:09',
    'day' => 1, 'time' => '19:00', 'end_time' => '20:30', 'types' => ['M', 'O'],
    'location' => 'Salvation Army Tuggeranong Corps, level 2 hall',
    'location_notes' => 'Best parking is in the rear carpark at 121 Reed St N, Greenway.',
    'formatted_address' => 'Anketell St & Reed St N, Greenway ACT 2900, Australia',
    'latitude' => -35.4169362, 'longitude' => 149.0686124, 'approximate' => 'no',
    'timezone' => 'Australia/Sydney', 'region' => 'ACT', 'sub_region' => 'ACT and Surrounds',
    'group' => "Sixth Chapter Men's Group", 'attendance_option' => 'in_person',
];
$feed = tsml_import_sanitize_meetings([$raw_feed], $url)[0];
$wrong = ['formatted_address' => 'Reed St S & Anketell St, Greenway ACT 2900, Australia', 'latitude' => -35.4191395, 'longitude' => 149.0702884, 'approximate' => 'no', 'status' => 'geocode'];
$local = array_merge($feed, $wrong, ['id' => 27970]);
foreach ($tsml_source_fields_map as $source_field => $field) {
    $local[$source_field] = isset($feed[$field]) ? $feed[$field] : '';
}
$local['import_hash'] = tsml_get_import_hash($feed);
$local_meetings = [$local];
$locations = [27969 => ['location_id' => 27969, 'formatted_address' => $wrong['formatted_address']]];
$next_id = 30000;
$checks = $provider_calls = 0;
$meta = $posts = $terms = [];
$options['tsml_data_sources'] = [$url => ['name' => 'Canberra / Queanbeyan', 'parent_region_id' => 0, 'count_meetings' => 1, 'change_detect' => 'disabled']];
$options['tsml_addresses'] = [$feed['formatted_address'] => $wrong];

// Repair an unchanged feed through the same fetch -> queue -> buffer path used by cron.
$feed_response = ['body' => json_encode([$raw_feed])];
tsml_import_data_source($url);
$queued = $options['tsml_import_buffer'];
expect(count($queued) === 1 && $queued[0]['ID'] === 27970, 'unchanged hash still queues the incorrect published location on its existing meeting ID');
expect(strpos($queued[0]['last_import_note'], 'Latitude') !== false && strpos($queued[0]['last_import_note'], 'Address') !== false, 'repair is described in the import log');
$result = tsml_import_buffer_next();
$location_id = $posts[27970]['post_parent'];
expect($result['errors'] === [], 'repair completes without import errors');
expect($meta[$location_id]['formatted_address'] === $raw_feed['formatted_address'] && $meta[$location_id]['latitude'] === $raw_feed['latitude'] && $meta[$location_id]['longitude'] === $raw_feed['longitude'], 'published location preserves the upstream address and coordinates despite a wrong cache entry');
expect($meta[27970]['source_formatted_address'] === $raw_feed['formatted_address'], 'source address tracking is preserved');
expect($provider_calls === 0, 'valid source coordinates require no geocoding request');

// Simulate the next query after WordPress has saved and rebuilt its meeting cache.
$local_meetings[0] = array_merge($local, $meta[$location_id], $meta[27970]);
expect(tsml_import_get_changed_meetings([$feed], $url) === [], 'a repaired location is not reimported repeatedly');
$moved = $feed;
$moved['latitude'] = '-35.416';
$changes = tsml_import_get_changed_meetings([$moved], $url);
expect(count($changes) === 1 && $changes[0]['meeting_id'] === 27970, 'coordinate-only upstream changes queue an update');
unset($local_meetings[0]['import_hash']);
expect(count(tsml_import_get_changed_meetings([$moved], $url)) === 1, 'coordinate changes are also detected without a stored hash');
$local_meetings = [$local];
unset($local_meetings[0]['import_hash']);
expect(count(tsml_import_get_changed_meetings([$feed], $url)) === 1, 'fallback comparison detects a wrong published address hidden by the correct source address');

$zero = array_merge($feed, ['latitude' => '0', 'longitude' => '0']);
$zero_location = tsml_import_source_location($zero);
expect($zero_location['latitude'] === 0.0 && $zero_location['longitude'] === 0.0, 'numeric strings and zero coordinates are valid');
foreach (['', 'invalid', 91, -91, INF, NAN, null] as $latitude) {
    $invalid = array_merge($feed, ['latitude' => $latitude]);
    expect(tsml_import_source_location($invalid) === null, 'invalid latitude falls back to geocoding: ' . var_export($latitude, true));
}
foreach (['', 'invalid', 181, -181, INF, NAN, null] as $longitude) {
    expect(tsml_import_source_location(array_merge($feed, ['longitude' => $longitude])) === null, 'invalid longitude falls back to geocoding: ' . var_export($longitude, true));
}
$incomplete = $feed;
unset($incomplete['longitude']);
expect(tsml_import_source_location($incomplete) === null, 'a partial coordinate pair requires geocoding');
expect(tsml_import_source_location(array_merge($feed, ['formatted_address' => '  '])) === null, 'coordinates without an address are not used');
$boundary = tsml_import_source_location(array_merge($feed, ['latitude' => -90, 'longitude' => 180]));
expect($boundary['latitude'] === -90.0 && $boundary['longitude'] === 180.0, 'coordinate range boundaries are valid');

// Address-only feeds keep their original normalized-address comparison and geocoding path.
$address_only = $feed;
unset($address_only['latitude'], $address_only['longitude']);
$local_meetings = [$local];
$local_meetings[0]['import_hash'] = tsml_get_import_hash($address_only);
expect(tsml_import_get_changed_meetings([$address_only], $url) === [], 'unchanged address-only feeds do not loop on normalized addresses');
$address_only['ID'] = 27970;
$options['tsml_import_buffer'] = [$address_only];
$result = tsml_import_buffer_next();
expect($result['errors'] === [] && $posts[27970]['post_parent'] === 27969, 'address-only imports still use the existing cached geocode');

$provider_response = ['status' => 'error', 'reason' => 'Test provider unavailable'];
$options['tsml_addresses'] = [];
$options['tsml_import_buffer'] = [$address_only];
$result = tsml_import_buffer_next();
expect(count($result['errors']) === 1 && $provider_calls === 1, 'geocoding failures remain visible for address-only imports');

$without_region = $feed;
unset($without_region['region'], $without_region['sub_region']);
$without_region['ID'] = 27970;
$options['tsml_import_buffer'] = [$without_region];
tsml_import_buffer_next();
expect($terms[$posts[27970]['post_parent']]['tsml_region'] === 0, 'a coordinate-bearing feed without region does not inherit another meeting region');

$equivalent = array_merge($feed, ['latitude' => '-35.4169362000000', 'longitude' => '149.0686124000000']);
expect(tsml_import_location_changes($equivalent, $feed) === [], 'equivalent numeric representations do not trigger updates');
$approximate = array_merge($feed, ['approximate' => 'yes']);
expect(in_array('Approximate', tsml_import_location_changes($approximate, $feed), true), 'incorrect published approximate status is detected');
echo 'All ' . $checks . ' regression checks passed.' . PHP_EOL;
