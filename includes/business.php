<?php
/**
 * Business module for UIBMS SEO.
 *
 * @package UIBMS_SEO
 */

namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Only actual Schema.org LocalBusiness subtypes. ServiceAreaBusiness is a configuration mode, not a Schema.org type.
 *
 * @return array
 */
function business_types(): array {
    return array(
        'LocalBusiness', 'Restaurant', 'Hotel', 'Store', 'TravelAgency',
        'RealEstateAgent', 'AutoRepair', 'HomeAndConstructionBusiness',
        'Electrician', 'Plumber', 'HealthAndBeautyBusiness', 'MedicalClinic',
        'Dentist', 'LegalService', 'AccountingService', 'EntertainmentBusiness',
        'SportsActivityLocation', 'FinancialService',
    );
}

/**
 * Business mode.
 *
 * @param mixed $value Value.
 * @return bool
 */
function business_mode( $value ): bool {
    return in_array( $value, array('LocalBusiness', 'ServiceAreaBusiness'), true );
}

/**
 * Business days.
 *
 * @return array
 */
function business_days(): array {
    return array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday');
}

/**
 * Business text.
 *
 * @param mixed $value Value.
 * @param int   $max   Max.
 * @return string
 */
function business_text( $value, int $max = 200 ): string {
    $text = plain( sanitize_value( 'text', $value ) );
    return preg_match( '/^.{0,' . $max . '}$/usD', $text ) ? $text : '';
}

/**
 * Business country.
 *
 * @param mixed $value Value.
 * @return string
 */
function business_country( $value ): string {
    $code = strtoupper( business_text( $value, 2 ) );
    // ISO 3166-1 alpha-2, not a guess based on site locale or IP.
    static $codes = 'AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS YE YT ZA ZM ZW';
    return preg_match( '/^[A-Z]{2}$/D', $code ) && str_contains( ' ' . $codes . ' ', ' ' . $code . ' ' ) ? $code : '';
}

/**
 * Business lines.
 *
 * @param mixed $value    Value.
 * @param bool  $profiles Profiles.
 * @return array
 */
function business_lines( $value, bool $profiles = false ): array {
    if ( is_string( $value ) ) {
        $value = preg_split( '/\r\n|\n|\r/', substr( $value, 0, 24576 ) );
    }
    $result = array();
    foreach ( array_slice( is_array( $value ) ? $value : array(), 0, 40 ) as $entry ) {
        if ( $profiles ) {
            $entry = absolute_url( $entry );
            // Public stable profile URLs only; do not publish URL tokens.
            if ( !$entry || strlen( $entry ) > 2048 || wp_parse_url( $entry, PHP_URL_QUERY ) !== null ) {
                continue;
            }
        } else {
            $entry = business_text( $entry, 160 );
        }
        if ( '' !== $entry && !in_array( $entry, $result, true ) ) {
            $result[] = $entry;
        }
        if ( count( $result ) >= ( $profiles ? 12 : 20 ) ) {
            break;
        }
    }
    return $result;
}

/**
 * Business phone.
 *
 * @param mixed $value Value.
 * @return string
 */
function business_phone( $value ): string {
    $value = business_text( $value, 40 );
    $digits = preg_replace( '/\D/', '', $value );
    return preg_match( '/^\+?[0-9][0-9 ().-]*$/D', $value ) && strlen( $digits ) >= 5 && strlen( $digits ) <= 15 ? $value : '';
}

/**
 * Business coordinate.
 *
 * @param mixed $value Value.
 * @param int   $limit Limit.
 * @return string
 */
function business_coordinate( $value, int $limit ): string {
    $value = is_scalar( $value ) ? trim( (string) $value ) : '';
    // Do not add fabricated precision. Require explicitly supplied decimals.
    return preg_match( '/^-?\d{1,3}\.\d{5,8}$/D', $value ) && abs( (float) $value ) <= $limit ? $value : '';
}

/**
 * Business time.
 *
 * @param mixed $value Value.
 * @return string
 */
function business_time( $value ): string {
    return is_string( $value ) && preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $value ) ? $value : '';
}

/**
 * Business time range.
 *
 * @param string $opens  Opens.
 * @param string $closes Closes.
 * @return array
 */
function business_time_range( string $opens, string $closes ): array {
    $minutes = static fn( string $time ): int => (int) substr( $time, 0, 2 ) * 60 + (int) substr( $time, 3, 2 );
    $start = $minutes( $opens );
    $end = $minutes( $closes );
    return array($start, $end < $start ? $end + 1440 : $end);
}

/**
 * Business hours.
 *
 * @param mixed $input Input.
 * @return array
 */
function business_hours( $input ): array {
    $input = is_array( $input ) ? $input : array();
    $result = array();
    foreach ( business_days() as $day ) {
        $row = $input[$day] ?? array();
        if ( !is_array( $row ) ) {
            continue;
        }
        $mode = $row['mode'] ?? '';
        if ( in_array( $mode, array('closed', 'all_day'), true ) ) {
            $result[$day] = array('mode' => $mode);
            continue;
        }
        if ( 'open' !== $mode ) {
            continue;
        }
        $opens = business_time( $row['opens'] ?? '' );
        $closes = business_time( $row['closes'] ?? '' );
        if ( !$opens || !$closes || $opens === $closes ) {
            continue;
        }
        $clean = array('mode' => 'open', 'opens' => $opens, 'closes' => $closes);
        if ( !empty( $row['opens2'] ) || !empty( $row['closes2'] ) ) {
            $opens2 = business_time( $row['opens2'] ?? '' );
            $closes2 = business_time( $row['closes2'] ?? '' );
            if ( !$opens2 || !$closes2 || $opens2 === $closes2 ) {
                continue;
            }
            [$a, $b] = business_time_range( $opens, $closes );
            [$c, $d] = business_time_range( $opens2, $closes2 );
            if ( max( $a, $c ) < min( $b, $d ) ) {
                continue;
            }
            $clean['opens2'] = $opens2;
            $clean['closes2'] = $closes2;
        }
        $result[$day] = $clean;
    }
    // Overnight intervals spill into the following weekday. An explicit
    // closed day or another interval overlapping the spill is contradictory.
    // Omit both affected days rather than guessing which is authoritative.
    $conflicts = array();
    $days = business_days();
    foreach ( $days as $i => $day ) {
        $today = $result[$day] ?? array();
        $next_day = $days[( $i + 1 ) % 7];
        $next = $result[$next_day] ?? array();
        if ( 'open' !== ( $today['mode'] ?? '' ) || !$next ) {
            continue;
        }
        $spill = 0;
        foreach ( array(array('opens', 'closes'), array('opens2', 'closes2')) as list($start, $end) ) {
            if ( isset( $today[$start], $today[$end] ) ) {
                list( , $last ) = business_time_range( $today[$start], $today[$end] );
                $spill = max( $spill, $last - 1440 );
            }
        }
        if ( $spill <= 0 ) {
            continue;
        }
        $overlap = in_array( $next['mode'], array('closed', 'all_day'), true );
        if ( 'open' === $next['mode'] ) {
            foreach ( array(array('opens', 'closes'), array('opens2', 'closes2')) as list($start, $end) ) {
                if ( isset( $next[$start], $next[$end] ) ) {
                    list( $first ) = business_time_range( $next[$start], $next[$end] );
                    $overlap = $overlap || $first < $spill;
                }
            }
        }
        if ( $overlap ) {
            $conflicts[$day] = true;
            $conflicts[$next_day] = true;
        }
    }
    return array_diff_key( $result, $conflicts );
}

/**
 * Idempotent for both native form submissions and already-sanitized storage. The service-area mode never retains street/geo/hours in its own settings. Existing independent per-content metadata is not altered.
 *
 * @param mixed  $input Input.
 * @param string $mode  Mode.
 * @return array
 */
function sanitize_business_settings( $input, string $mode ): array {
    $input = is_array( $input ) ? $input : array();
    $email = is_string( $input['email'] ?? null ) ? sanitize_email( $input['email'] ) : '';
    $result = array(
        'confirmed' => in_array( $input['confirmed'] ?? null, array(true, 1, '1'), true ),
        'telephone' => business_phone( $input['telephone'] ?? '' ),
        'email' => $email && is_email( $email ) ? $email : '',
        'areas' => business_lines( $input['areas'] ?? array() ),
        'service_type' => business_text( $input['service_type'] ?? '' ),
        'same_as' => business_lines( $input['same_as'] ?? array(), true ),
        'image' => sanitize_value( 'image', $input['image'] ?? 0 ),
    );
    if ( 'ServiceAreaBusiness' === $mode ) {
        return $result;
    }
    $type = $input['type'] ?? '';
    $result['type'] = in_array( $type, business_types(), true ) ? $type : 'LocalBusiness';
    $address = array();
    $source_address = is_array( $input['address'] ?? null ) ? $input['address'] : array();
    foreach ( array('streetAddress', 'addressLocality', 'addressRegion', 'postalCode') as $key ) {
        $value = business_text( $source_address[$key] ?? '', 'postalCode' === $key ? 32 : 200 );
        if ( '' !== $value ) {
            $address[$key] = $value;
        }
    }
    $country = business_country( $source_address['addressCountry'] ?? '' );
    if ( '' !== $country ) {
        $address['addressCountry'] = $country;
    }
    $result['address'] = $address;
    $lat = business_coordinate( $input['latitude'] ?? '', 90 );
    $lng = business_coordinate( $input['longitude'] ?? '', 180 );
    if ( '' !== $lat && '' !== $lng ) {
        $result['latitude'] = $lat;
        $result['longitude'] = $lng;
    }
    $result['hours'] = business_hours( $input['hours'] ?? array() );
    return $result;
}

/**
 * Business ready.
 *
 * @param string $mode     Mode.
 * @param array  $business Business.
 * @return bool
 */
function business_ready( string $mode, array $business ): bool {
    if ( !business_mode( $mode ) || empty( $business['confirmed'] ) ) {
        return false;
    }
    if ( 'ServiceAreaBusiness' === $mode ) {
        return !empty( $business['areas'] );
    }
    $address = $business['address'] ?? array();
    return !empty( $address['streetAddress'] ) && !empty( $address['addressLocality'] ) && !empty( $address['addressCountry'] );
}

/**
 * Business hours schema.
 *
 * @param array $hours Hours.
 * @return array
 */
function business_hours_schema( array $hours ): array {
    $nodes = array();
    foreach ( $hours as $day => $row ) {
        $intervals = match ( $row['mode'] ) {
            'closed' => array(array('00:00', '00:00')),
            'all_day' => array(array('00:00', '23:59')),
            default => array(array($row['opens'], $row['closes'])),
        };
        if ( isset( $row['opens2'], $row['closes2'] ) ) {
            $intervals[] = array($row['opens2'], $row['closes2']);
        }
        foreach ( $intervals as list($opens, $closes) ) {
            $nodes[] = array(
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => 'https://schema.org/' . $day,
                'opens' => $opens,
                'closes' => $closes,
            );
        }
    }
    return $nodes;
}

/**
 * One stable publisher identity. Detailed location facts appear only on suitable identity pages. Other pages reference a minimal Organization.
 *
 * @param string $mode    Mode.
 * @param array  $options Options.
 * @param string $base    Base.
 * @param string $name    Name.
 * @param bool   $details Details.
 * @return array
 */
function business_identity_nodes( string $mode, array $options, string $base, string $name, bool $details ): array {
    $business = sanitize_business_settings( $options['business'] ?? array(), $mode );
    $business_name = business_text( $options['identity_name'] ?? '' );
    $name = '' !== $business_name ? $business_name : $name;
    if ( '' === $name || !business_ready( $mode, $business ) ) {
        return array();
    }
    $identity = array(
        '@type' => $details && 'LocalBusiness' === $mode ? $business['type'] : 'Organization',
        '@id' => $base . '#identity',
        'name' => $name,
        'url' => $base,
    );
    $logo = public_image( (int) $options['identity_image'] );
    if ( !$logo ) {
        $logo = public_image( (int) get_theme_mod( 'custom_logo', 0 ) );
    }
    if ( $logo ) {
        $identity['logo'] = $logo['url'];
    }
    if ( !$details ) {
        return array($identity);
    }
    foreach ( array('telephone', 'email') as $field ) {
        if ( '' !== $business[$field] ) {
            $identity[$field] = $business[$field];
        }
    }
    if ( $business['same_as'] ) {
        $identity['sameAs'] = $business['same_as'];
    }
    if ( $business['areas'] ) {
        $identity['areaServed'] = $business['areas'];
    }
    $image = public_image( (int) $business['image'] );
    if ( $image ) {
        $identity['image'] = $image['url'];
    }
    if ( 'LocalBusiness' === $mode ) {
        $identity['address'] = array('@type' => 'PostalAddress') + $business['address'];
        if ( isset( $business['latitude'], $business['longitude'] ) ) {
            $identity['geo'] = array(
                '@type' => 'GeoCoordinates',
                'latitude' => (float) $business['latitude'],
                'longitude' => (float) $business['longitude'],
            );
        }
        $hours = business_hours_schema( $business['hours'] );
        if ( $hours ) {
            $identity['openingHoursSpecification'] = $hours;
        }
    }
    $nodes = array($identity);
    if ( '' !== $business['service_type'] ) {
        $service = array(
            '@type' => 'Service',
            '@id' => $base . '#service',
            'name' => $business['service_type'],
            'serviceType' => $business['service_type'],
            'provider' => array('@id' => $identity['@id']),
        );
        if ( $business['areas'] ) {
            $service['areaServed'] = $business['areas'];
        }
        $nodes[] = $service;
    }
    return $nodes;
}
