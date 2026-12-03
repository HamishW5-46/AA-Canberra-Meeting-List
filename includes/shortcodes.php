<?php

// make shortcodes from functions in functions.php
add_shortcode('tsml_group_count', 'tsml_count_groups');
add_shortcode('tsml_location_count', 'tsml_count_locations');
add_shortcode('tsml_meeting_count', 'tsml_count_meetings');
add_shortcode('tsml_region_count', 'tsml_count_regions');

// function for shortcode: get a table of the next $count meetings
// used here and in widgets.php
// Function for shortcode: get the next meetings.
function tsml_next_meetings($arguments)
{
    global $tsml_meeting_attendance_options;

    tsml_assets();

    $arguments = shortcode_atts(
        [
            'count' => 5,
            'message' => '',
            'region' => '',
            'layout' => 'table',
        ],
        $arguments,
        'tsml_next_meetings'
    );

    $count = max(1, absint($arguments['count']));
    $region = sanitize_title($arguments['region']);
    $layout = sanitize_title($arguments['layout']);

    if (!in_array($layout, ['table', 'compact'], true)) {
        $layout = 'table';
    }

    /*
     * Work through the next seven days until we have enough meetings.
     *
     * For today, only include meetings that are still upcoming.
     * For future days, include all active meetings on that weekday.
     */
    $meetings = [];
    $current_day = (int) current_time('w');

    for ($offset = 0; $offset < 7 && count($meetings) < $count; $offset++) {
        $day = ($current_day + $offset) % 7;

        $filters = [
            'day' => $day,
            'attendance_option' => 'active',
        ];

        if ($region !== '') {
            $filters['region'] = $region;
        }

        if ($offset === 0) {
            $filters['time'] = 'upcoming';
        }

        $day_meetings = tsml_get_meetings($filters);

        foreach ($day_meetings as $meeting) {
            // Keep track of how far into the future this meeting occurs.
            $meeting['_day_offset'] = $offset;
            $meetings[] = $meeting;

            if (count($meetings) >= $count) {
                break;
            }
        }
    }

    if (!count($meetings) && empty($arguments['message'])) {
        return false;
    }

    if (!count($meetings) && !empty($arguments['message'])) {
        return '<div class="tsml-no-upcoming-meetings">'
            . esc_html($arguments['message'])
            . '</div>';
    }

    if ($layout === 'compact') {
        $output = '<div class="tsml-next-meetings-compact">';

        $current_day_offset = null;

        foreach ($meetings as $meeting) {
            $day_offset = isset($meeting['_day_offset'])
                ? (int) $meeting['_day_offset']
                : 0;

            /*
             * Output a day heading whenever we cross into another day.
             */
            if ($day_offset !== $current_day_offset) {
                $current_day_offset = $day_offset;

                $timestamp = current_datetime()
                    ->modify('+' . $day_offset . ' days')
                    ->getTimestamp();

                if ($day_offset === 0) {
                    $day_label = __('Today', '12-step-meeting-list');
                } elseif ($day_offset === 1) {
                    $day_label = __('Tomorrow', '12-step-meeting-list');
                } else {
                    $day_label = wp_date('l', $timestamp);
                }

                $output .= '<div class="tsml-next-meetings-day">'
                    . esc_html($day_label)
                    . '</div>';
            }

            $attendance_option = $meeting['attendance_option'] ?? 'in_person';

            /*
             * In-person meetings use their location name.
             * Online-only meetings simply display "Online".
             */
            if ($attendance_option === 'online') {
                $location = __('Online', '12-step-meeting-list');
            } elseif (!empty($meeting['location'])) {
                $location = $meeting['location'];
            } else {
                $location = '';
            }

            $output .= '<article class="tsml-next-meeting attendance-'
                . esc_attr($attendance_option)
                . '">';

            $output .= '<time class="tsml-next-meeting-time">'
                . esc_html(tsml_format_time($meeting['time']))
                . '</time>';

            $output .= '<div class="tsml-next-meeting-details">';

            $output .= '<a class="tsml-next-meeting-name" href="'
                . esc_url($meeting['url'])
                . '">'
                . esc_html($meeting['name'])
                . '</a>';

            if ($location !== '') {
                $output .= '<div class="tsml-next-meeting-location">'
                    . esc_html($location)
                    . '</div>';
            }

            $output .= '</div>';
            $output .= '</article>';
        }

        $output .= '<div class="tsml-next-meetings-footer">
            <a href="' . esc_url(home_url('/meetings/')) . '">'
            . esc_html__('Find more meetings', '12-step-meeting-list')
            . ' <span aria-hidden="true">&rarr;</span></a>
        </div>';

        $output .= '</div>';

        return $output;
    }

    $rows = '';

    foreach ($meetings as $meeting) {
        $meeting_types = '';
        $classes = '';

        if (!empty($meeting['types'])) {
            $classes = tsml_to_css_classes($meeting['types']);
            $meeting_types = ' <small><span class="meeting_types">'
                . tsml_format_types($meeting['types'])
                . '</span></small>';
        }

        if (!empty($meeting['notes'])) {
            $classes .= ' notes';
        }

        $meeting_location = '';

        if (!empty($meeting['location'])) {
            $meeting_location = $meeting['location'];
        }

        if (
            $meeting['attendance_option'] === 'online'
            || $meeting['attendance_option'] === 'inactive'
        ) {
            $meeting_location = !empty($meeting['group'])
                ? $meeting['group']
                : '';
        }

        $region_name = '';

        if (!empty($meeting['sub_region'])) {
            $region_name = $meeting['sub_region'];
        } elseif (!empty($meeting['region'])) {
            $region_name = $meeting['region'];
        }

        $rows .= '<tr class="meeting '
            . esc_attr(trim($classes))
            . ' attendance-'
            . esc_attr($meeting['attendance_option'])
            . '">
                <td class="time">'
            . esc_html(tsml_format_time($meeting['time']))
            . '</td>
                <td class="name"><a href="'
            . esc_url($meeting['url'])
            . '">'
            . esc_html($meeting['name'])
            . '</a>'
            . $meeting_types
            . '</td>
                <td class="location">
                    <div class="location-name">'
            . esc_html($meeting_location)
            . '</div>
                    <div class="attendance-option attendance-'
            . esc_attr($meeting['attendance_option'])
            . '"><small>'
            . (
                $meeting['attendance_option'] !== 'in_person'
                ? esc_html($tsml_meeting_attendance_options[$meeting['attendance_option']] ?? '')
                : ''
            )
            . '</small></div>
                </td>
                <td class="region">'
            . esc_html($region_name)
            . '</td>
            </tr>';
    }

    return '
    <style>
        table.tsml_next_meetings div.attendance-hybrid small,
        table.tsml_next_meetings div.attendance-online small {
            color: green;
        }

        table.tsml_next_meetings div.attendance-inactive small {
            color: #d40047;
        }
    </style>
    <table class="tsml_next_meetings table table-striped">
        <thead>
            <tr>
                <th class="time">'
        . __('Time', '12-step-meeting-list')
        . '</th>
                <th class="name">'
        . __('Meeting', '12-step-meeting-list')
        . '</th>
                <th class="location">'
        . __('Location', '12-step-meeting-list')
        . '</th>
                <th class="region">'
        . __('Region', '12-step-meeting-list')
        . '</th>
            </tr>
        </thead>
        <tbody>'
        . $rows
        . '</tbody>
    </table>';
}
add_shortcode('tsml_next_meetings', 'tsml_next_meetings');

// output a list of types with links for AA-DC
add_shortcode('tsml_types_list', function () {
    global $tsml_types_in_use, $tsml_programs, $tsml_program, $tsml_user_interface;
    $types = [];
    foreach ($tsml_types_in_use as $type) {
        if ($tsml_user_interface === 'tsml_ui') {
            $filter_url = tsml_meetings_url([
                'type' => str_replace(' ', '-', strtolower($tsml_programs[$tsml_program]['types'][$type]))
            ]);
        } else {
            $filter_url = tsml_meetings_url(['tsml-day' => 'any', 'tsml-type' => $type]);
        }
        $types[$tsml_programs[$tsml_program]['types'][$type]] = '<li><a href="' . $filter_url . '">' . $tsml_programs[$tsml_program]['types'][$type] . '</a></li>';
    }
    ksort($types);
    return '<h3>Types</h3><ul>' . implode($types) . '</ul>';
});

// output a react meeting finder widget https://github.com/code4recovery/tsml-ui
function tsml_ui($arguments = [])
{
    global $tsml_nonce, $tsml_conference_providers, $tsml_language, $tsml_programs, $tsml_program, $tsml_ui_config,
    $tsml_feedback_addresses, $tsml_cache, $tsml_cache_writable, $tsml_distance_units, $tsml_columns, $tsml_timezone,
    $tsml_slug;

    $defaults = shortcode_atts([
        'distance' => '',
        'language' => '',
        'mode' => '',
        'region' => '',
        'search' => '',
        'time' => '',
        'type' => '',
        'view' => '',
        'weekday' => '',
    ], $arguments, 'tsml_ui');

    // sanitize arrays
    foreach (['region', 'time', 'type', 'weekday'] as $key) {
        $defaults[$key] = explode(',', $defaults[$key]);
        $defaults[$key] = array_map('sanitize_title', $defaults[$key]);
        $defaults[$key] = array_filter($defaults[$key]);
    }

    // sanitize language
    $defaults['language'] = sanitize_text_field($defaults['language']);

    // sanitize search
    $defaults['search'] = sanitize_text_field($defaults['search']);

    // view must either be table or map
    if (!in_array($defaults['view'], ['table', 'map'])) {
        $defaults['view'] = 'table';
    }

    // mode must either be search, location, or me
    if (!in_array($defaults['mode'], ['search', 'location', 'me'])) {
        $defaults['mode'] = 'search';
    }

    // distance must be an integer
    $defaults['distance'] = intval($defaults['distance']);
    $defaults['distance'] = in_array($defaults['distance'], [1, 2, 5, 10, 15, 25, 50, 100])
        ? strval($defaults['distance'])
        : '';
    if (empty($defaults['distance'])) {
        unset($defaults['distance']);
    }

    $feedback_form = [
        'action' => 'aa_canberra_meeting_feedback',
        'endpoint' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('aa_canberra_meeting_feedback'),
    ];
    if (defined('CF_TURNSTILE_SITE_KEY') && CF_TURNSTILE_SITE_KEY) {
        $feedback_form['turnstile_site_key'] = CF_TURNSTILE_SITE_KEY;
    }

    // enqueue app script
    $local_js_path = plugin_dir_path(__FILE__) . '../assets/js/app.js';
    $js = defined('TSML_UI_PATH') ? TSML_UI_PATH : plugins_url('../assets/js/app.js', __FILE__);
    $js_version = defined('TSML_UI_PATH') || !file_exists($local_js_path) ? TSML_VERSION : filemtime($local_js_path);
    wp_enqueue_script('tsml_ui', $js, [], $js_version, ['in_footer' => true, 'strategy' => 'async']);

    // get program types and type descriptions
    $types = !empty($tsml_programs[$tsml_program]['types'])
        ? $tsml_programs[$tsml_program]['types']
        : [];
    $type_descriptions = !empty($tsml_programs[$tsml_program]['type_descriptions'])
        ? $tsml_programs[$tsml_program]['type_descriptions']
        : [];

    // apply settings
    wp_localize_script(
        'tsml_ui',
        'tsml_react_config',
        array_replace_recursive(
            [
                'columns' => array_keys($tsml_columns),
                'defaults' => $defaults,
                'conference_providers' => $tsml_conference_providers,
                'custom_links' => defined('AA_CANBERRA_TSML_UI_CUSTOM_LINKS')
                    ? array_values(AA_CANBERRA_TSML_UI_CUSTOM_LINKS)
                    : [],
                'distance_unit' => $tsml_distance_units,
                'feedback_emails' => array_values($tsml_feedback_addresses),
                'feedback_form' => $feedback_form,
                'feedback_public_origin' => defined('AA_CANBERRA_TSML_UI_FEEDBACK_PUBLIC_ORIGIN')
                    ? AA_CANBERRA_TSML_UI_FEEDBACK_PUBLIC_ORIGIN
                    : '',
                'flags' => $tsml_programs[$tsml_program]['flags'],
                'language' => $defaults['language'],
                'strings' => [
                    $tsml_language => array_replace_recursive(
                        $tsml_columns,
                        compact('types', 'type_descriptions'),
                        // Get any existing strings for this language if they exist
                        !empty($tsml_ui_config['strings'][$tsml_language]) ? $tsml_ui_config['strings'][$tsml_language] : []
                    ),
                ],
            ],
            $tsml_ui_config
        )
    );

    // use meetings.json if it's writable, otherwise use the admin-ajax URL to the feed
    $data = $tsml_cache_writable && file_exists(WP_CONTENT_DIR . $tsml_cache)
        ? content_url($tsml_cache) . '?' . filemtime(WP_CONTENT_DIR . $tsml_cache)
        : admin_url('admin-ajax.php') . '?action=meetings&nonce=' . wp_create_nonce($tsml_nonce);

    // remove URL domain to fix CORS issues caused by GoDaddy Managed WP
    $url = parse_url($data);
    $data = $url['path'] . '?' . $url['query'];

    // pretty permalinks
    $meeting_finder = parse_url(tsml_meetings_url());
    $request_starts_with_meeting_finder_path = substr($_SERVER['REQUEST_URI'], 0, strlen($meeting_finder['path'])) === $meeting_finder['path'];
    $tsml_path = empty($meeting_finder['query']) && $request_starts_with_meeting_finder_path ? $meeting_finder['path'] : '';

    return "<div id='tsml-ui' data-src='$data' data-timezone='$tsml_timezone' data-path='$tsml_path'></div>";
}
add_shortcode('tsml_react', 'tsml_ui');
add_shortcode('tsml_ui', 'tsml_ui');

// output a list of regions with links for AA-DC
add_shortcode('tsml_regions_list', function () {
    // run function recursively
    function get_regions($parent = 0)
    {
        global $tsml_user_interface;
        $taxonomy = 'tsml_region';
        // phpcs:ignore
        $terms = get_terms(compact('taxonomy', 'parent'));
        if (!count($terms)) {
            return;
        }

        foreach ($terms as &$term) {
            if ($tsml_user_interface === 'tsml_ui') {
                $filter_url = tsml_meetings_url(['region' => $term->slug]);
            } else {
                $filter_url = tsml_meetings_url(
                    ['tsml-day' => 'any', 'tsml-region' => $term->slug]
                );
            }
            $term = '<li><a href="' . $filter_url . '">' . $term->name . '</a>' . get_regions($term->term_id) . '</li>';
        }
        return '<ul>' . implode($terms) . '</ul>';
    }

    return '<h3>Regions</h3>' . get_regions();
});
