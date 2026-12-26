<?php
/**
 * Settings-seo08 module for UIBMS SEO.
 *
 * @package UIBMS_SEO
 */

namespace UIBMS\SEO;

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/business.php';

/**
 * Business setting input.
 *
 * @param string $key         Key.
 * @param string $label       Label.
 * @param string $value       Value.
 * @param string $type        Type.
 * @param string $placeholder Placeholder.
 * @param bool   $wide        Wide.
 */
function business_setting_input( string $key, string $label, string $value, string $type = 'text', string $placeholder = '', bool $wide = false ): void {
    $id = 'uibms_business_' . str_replace( array('][', '[', ']'), '_', $key );
    ?>
    <div class="uibms-business-field<?php echo $wide ? ' uibms-business-field-wide' : ''; ?>">
        <label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
        <input class="regular-text" id="<?php echo esc_attr( $id ); ?>" name="uibms_seo_settings[business][<?php echo esc_attr( $key ); ?>]" type="<?php echo esc_attr( $type ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>">
    </div>
    <?php
}

/**
 * Business setting lines.
 *
 * @param string $key    Key.
 * @param array  $values Values.
 * @param string $hint   Hint.
 */
function business_setting_lines( string $key, array $values, string $hint ): void {
    // The native row heading already provides the explicit visible label.
    ?>
    <textarea class="large-text" rows="3" id="uibms_business_<?php echo esc_attr( $key ); ?>" name="uibms_seo_settings[business][<?php echo esc_attr( $key ); ?>]" aria-describedby="uibms_business_<?php echo esc_attr( $key ); ?>_hint"><?php echo esc_textarea( implode( "\n", $values ) ); ?></textarea>
    <p class="description" id="uibms_business_<?php echo esc_attr( $key ); ?>_hint"><?php echo esc_html( $hint ); ?></p>
    <?php
}

/**
 * Business settings rows.
 *
 * @param array $options Options.
 */
function business_settings_rows( array $options ): void {
    $mode = (string) $options['identity_type'];
    $business = sanitize_business_settings( $options['business'] ?? array(), $mode );
    $address = $business['address'] ?? array();
    $labels = array(
        'LocalBusiness' => __( 'General local business', 'uibms-seo' ),
        'Restaurant' => __( 'Restaurant', 'uibms-seo' ), 'Hotel' => __( 'Hotel', 'uibms-seo' ),
        'Store' => __( 'Retail store', 'uibms-seo' ), 'TravelAgency' => __( 'Travel agency', 'uibms-seo' ),
        'RealEstateAgent' => __( 'Real estate agency', 'uibms-seo' ), 'AutoRepair' => __( 'Auto repair', 'uibms-seo' ),
        'HomeAndConstructionBusiness' => __( 'Home and construction business', 'uibms-seo' ),
        'Electrician' => __( 'Electrician', 'uibms-seo' ), 'Plumber' => __( 'Plumber', 'uibms-seo' ),
        'HealthAndBeautyBusiness' => __( 'Health and beauty business', 'uibms-seo' ),
        'MedicalClinic' => __( 'Medical clinic', 'uibms-seo' ), 'Dentist' => __( 'Dentist', 'uibms-seo' ),
        'LegalService' => __( 'Legal service', 'uibms-seo' ), 'AccountingService' => __( 'Accounting service', 'uibms-seo' ),
        'EntertainmentBusiness' => __( 'Entertainment business', 'uibms-seo' ),
        'SportsActivityLocation' => __( 'Sports activity location', 'uibms-seo' ),
        'FinancialService' => __( 'Financial service', 'uibms-seo' ),
    );
    ?>
    <tr data-uibms-business-row="both"><th scope="row"><?php esc_html_e( 'Public business identity', 'uibms-seo' ); ?></th><td>
        <p class="description"><?php esc_html_e( 'Use only accurate information already visible on your website. Detailed markup appears on the homepage and eligible About or Contact pages. This does not manage Google Business Profile.', 'uibms-seo' ); ?></p>
        <input type="hidden" name="uibms_seo_settings[business][confirmed]" value="0">
        <label class="uibms-business-confirm"><input id="uibms_business_confirmed" type="checkbox" name="uibms_seo_settings[business][confirmed]" value="1" <?php checked( $business['confirmed'] ); ?>> <?php esc_html_e( 'I confirm these details are public and accurate.', 'uibms-seo' ); ?></label>
        <?php if ( business_mode( $mode ) && !business_ready( $mode, $business ) ) : ?>
            <p class="description" role="status"><?php esc_html_e( 'Not published: confirmation and a complete public address or service areas are required.', 'uibms-seo' ); ?></p>
        <?php endif; ?>
    </td></tr>
    <tr data-uibms-business-row="local"><th scope="row"><label for="uibms_business_type"><?php esc_html_e( 'Business type', 'uibms-seo' ); ?></label></th><td>
        <select id="uibms_business_type" name="uibms_seo_settings[business][type]">
            <?php foreach ( business_types() as $type ) : ?>
                <option value="<?php echo esc_attr( $type ); ?>" <?php selected( $business['type'] ?? 'LocalBusiness', $type ); ?>><?php echo esc_html( $labels[$type] ); ?></option>
            <?php endforeach; ?>
        </select>
    </td></tr>
    <tr data-uibms-business-row="local"><th scope="row"><?php esc_html_e( 'Public business address', 'uibms-seo' ); ?></th><td>
        <div class="uibms-business-fields">
            <?php
            $address_fields = array(
                'streetAddress' => __( 'Street address', 'uibms-seo' ),
                'addressLocality' => __( 'City / locality', 'uibms-seo' ),
                'addressRegion' => __( 'Region', 'uibms-seo' ),
                'postalCode' => __( 'Postal code', 'uibms-seo' ),
                'addressCountry' => __( 'Country (two-letter ISO code)', 'uibms-seo' ),
            );
            foreach ( $address_fields as $key => $label ) :
                ?>
                <?php business_setting_input( 'address][' . $key, $label, $address[$key] ?? '', 'text', '', 'streetAddress' === $key ); ?>
            <?php endforeach; ?>
        </div>
        <p class="description"><?php esc_html_e( 'Street, locality and country are required for location markup. Never enter a private home address for a service-area business.', 'uibms-seo' ); ?></p>
    </td></tr>
    <tr data-uibms-business-row="service"><th scope="row"><?php esc_html_e( 'Address privacy', 'uibms-seo' ); ?></th><td>
        <p><?php esc_html_e( 'No street address or coordinates are published for this business identity. Saving this mode clears the previously stored physical location and premises hours from these settings. Existing independent page metadata is not changed.', 'uibms-seo' ); ?></p>
    </td></tr>
    <tr data-uibms-business-row="both"><th scope="row"><?php esc_html_e( 'Public contact', 'uibms-seo' ); ?></th><td>
        <div class="uibms-business-fields">
            <?php business_setting_input( 'telephone', __( 'Telephone', 'uibms-seo' ), $business['telephone'], 'tel' ); ?>
            <?php business_setting_input( 'email', __( 'Email', 'uibms-seo' ), $business['email'], 'email' ); ?>
        </div>
        <p class="description"><?php esc_html_e( 'Optional public contact details. The WordPress administration email is never used as a fallback.', 'uibms-seo' ); ?></p>
    </td></tr>
    <tr data-uibms-business-row="both"><th scope="row"><label for="uibms_business_areas"><?php esc_html_e( 'Service areas', 'uibms-seo' ); ?></label></th><td>
        <?php business_setting_lines( 'areas', $business['areas'], __( 'One actual city, region or country per line, up to 20. Required in service-area mode; optional for a business with premises.', 'uibms-seo' ) ); ?>
        <div class="uibms-business-fields uibms-business-extra">
            <?php business_setting_input( 'service_type', __( 'Service offered (optional)', 'uibms-seo' ), $business['service_type'], 'text', '', true ); ?>
        </div>
    </td></tr>
    <tr data-uibms-business-row="both"><th scope="row"><label for="uibms_business_same_as"><?php esc_html_e( 'Official profiles', 'uibms-seo' ); ?></label></th><td>
        <?php business_setting_lines( 'same_as', $business['same_as'], __( 'Optional. One stable public profile URL per line, up to 12. URLs with credentials, fragments or query parameters are omitted. Use only profiles representing this business.', 'uibms-seo' ) ); ?>
    </td></tr>
    <tr data-uibms-business-row="both"><th scope="row"><?php esc_html_e( 'Business photo', 'uibms-seo' ); ?></th><td>
        <?php image_control( 'uibms_seo_settings[business][image]', (int) $business['image'] ); ?>
        <p class="description"><?php esc_html_e( 'Optional actual business photo. The logo above is separate and inherits the native WordPress logo when available.', 'uibms-seo' ); ?></p>
    </td></tr>
    <tr data-uibms-business-row="local"><th scope="row"><?php esc_html_e( 'Geographic coordinates', 'uibms-seo' ); ?></th><td>
        <div class="uibms-business-fields">
            <?php business_setting_input( 'latitude', __( 'Latitude', 'uibms-seo' ), $business['latitude'] ?? '' ); ?>
            <?php business_setting_input( 'longitude', __( 'Longitude', 'uibms-seo' ), $business['longitude'] ?? '' ); ?>
        </div>
        <p class="description"><?php esc_html_e( 'Optional. Enter both verified coordinates with at least five decimal places. No geolocation or mapping service is used.', 'uibms-seo' ); ?></p>
    </td></tr>
    <tr data-uibms-business-row="local"><th scope="row"><?php esc_html_e( 'Opening hours', 'uibms-seo' ); ?></th><td>
        <details class="uibms-business-week"><summary><?php esc_html_e( 'Configure regular weekly hours (optional)', 'uibms-seo' ); ?></summary>
            <p class="description"><?php esc_html_e( 'Leave unknown days unspecified. Use local time. Overnight hours may close on the following day. Up to two non-overlapping intervals per day; invalid or incomplete days are omitted. Holiday and seasonal exceptions are not inferred.', 'uibms-seo' ); ?></p>
            <?php
            $day_labels = array(
                'Monday' => __( 'Monday', 'uibms-seo' ),
                'Tuesday' => __( 'Tuesday', 'uibms-seo' ),
                'Wednesday' => __( 'Wednesday', 'uibms-seo' ),
                'Thursday' => __( 'Thursday', 'uibms-seo' ),
                'Friday' => __( 'Friday', 'uibms-seo' ),
                'Saturday' => __( 'Saturday', 'uibms-seo' ),
                'Sunday' => __( 'Sunday', 'uibms-seo' ),
            );
            foreach ( business_days() as $day ) :
                $row = $business['hours'][$day] ?? array();
                $day_label = $day_labels[$day] ?? $day;
            ?>
                <fieldset data-uibms-business-hours>
                    <legend class="screen-reader-text"><?php echo esc_html( $day_label ); ?></legend>
                    <div class="uibms-business-day">
                    <label for="uibms_hours_<?php echo esc_attr( $day ); ?>"><?php echo esc_html( $day_label ); ?><span class="screen-reader-text"> <?php esc_html_e( 'opening status', 'uibms-seo' ); ?></span></label>
                    <select id="uibms_hours_<?php echo esc_attr( $day ); ?>" data-uibms-hours-mode name="uibms_seo_settings[business][hours][<?php echo esc_attr( $day ); ?>][mode]">
                        <?php foreach ( array('' => __( 'Not specified', 'uibms-seo' ), 'closed' => __( 'Closed', 'uibms-seo' ), 'all_day' => __( 'Open 24 hours', 'uibms-seo' ), 'open' => __( 'Custom hours', 'uibms-seo' )) as $value => $label ) : ?>
                            <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $row['mode'] ?? '', $value ); ?>><?php echo esc_html( $label ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    </div>
                    <div class="uibms-business-intervals" data-uibms-hours-intervals>
                        <?php foreach ( array('opens' => __( 'Opens', 'uibms-seo' ), 'closes' => __( 'Closes', 'uibms-seo' ), 'opens2' => __( 'Second opening (optional)', 'uibms-seo' ), 'closes2' => __( 'Second closing (optional)', 'uibms-seo' )) as $key => $label ) : ?>
                            <div class="uibms-business-field"><label for="uibms_hours_<?php echo esc_attr( $day . '_' . $key ); ?>"><?php echo esc_html( $label ); ?></label>
                                <input id="uibms_hours_<?php echo esc_attr( $day . '_' . $key ); ?>" type="time" name="uibms_seo_settings[business][hours][<?php echo esc_attr( $day ); ?>][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $row[$key] ?? '' ); ?>"></div>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>
        </details>
    </td></tr>
    <?php
}
