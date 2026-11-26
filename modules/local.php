<?php
/** Local SEO module: business profile settings, sanitization and the LocalBusiness schema node. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Pure helpers. */

/** Returns the allowed LocalBusiness schema types with display labels. */
function sseo_local_business_types() {
	return array(
		'LocalBusiness'              => __( 'Local Business (generic)', 'soradigital-seo-optimizer' ),
		'Store'                      => __( 'Store', 'soradigital-seo-optimizer' ),
		'Restaurant'                 => __( 'Restaurant', 'soradigital-seo-optimizer' ),
		'FoodEstablishment'          => __( 'Food Establishment', 'soradigital-seo-optimizer' ),
		'ProfessionalService'        => __( 'Professional Service', 'soradigital-seo-optimizer' ),
		'LegalService'               => __( 'Legal Service', 'soradigital-seo-optimizer' ),
		'MedicalBusiness'            => __( 'Medical Business', 'soradigital-seo-optimizer' ),
		'HealthAndBeautyBusiness'    => __( 'Health & Beauty Business', 'soradigital-seo-optimizer' ),
		'HomeAndConstructionBusiness' => __( 'Home & Construction Business', 'soradigital-seo-optimizer' ),
		'FinancialService'           => __( 'Financial Service', 'soradigital-seo-optimizer' ),
		'AutomotiveBusiness'         => __( 'Automotive Business', 'soradigital-seo-optimizer' ),
		'EntertainmentBusiness'      => __( 'Entertainment Business', 'soradigital-seo-optimizer' ),
		'ExerciseGym'                => __( 'Exercise Gym', 'soradigital-seo-optimizer' ),
		'LodgingBusiness'            => __( 'Lodging Business', 'soradigital-seo-optimizer' ),
		'RealEstateAgent'            => __( 'Real Estate Agent', 'soradigital-seo-optimizer' ),
		'SportsActivityLocation'     => __( 'Sports Activity Location', 'soradigital-seo-optimizer' ),
		'TouristInformationCenter'   => __( 'Tourist Information Center', 'soradigital-seo-optimizer' ),
	);
}

/** Returns the value as a coordinate string when numeric and in range, else an empty string. */
function sseo_local_sanitize_geo( $value, $min, $max ) {
	$value = is_scalar( $value ) ? trim( (string) $value ) : '';
	if ( '' === $value || ! is_numeric( $value ) ) {
		return '';
	}
	$num = (float) $value;
	if ( $num < (float) $min || $num > (float) $max ) {
		return '';
	}
	return $value;
}

/** Returns a sanitized email address, or an empty string when invalid. */
function sseo_local_sanitize_email( $value ) {
	$email = sanitize_email( is_scalar( $value ) ? (string) $value : '' );
	if ( '' !== $email && function_exists( 'is_email' ) && ! is_email( $email ) ) {
		return '';
	}
	return $email;
}

/** Builds the LocalBusiness schema node from settings, or null when the profile is empty. */
function sseo_local_business_schema( $settings ) {
	$settings = is_array( $settings ) ? $settings : array();
	$name     = isset( $settings['local_business_name'] ) && is_scalar( $settings['local_business_name'] ) ? trim( (string) $settings['local_business_name'] ) : '';
	if ( '' === $name ) {
		$name = isset( $settings['org_name'] ) && is_scalar( $settings['org_name'] ) ? trim( (string) $settings['org_name'] ) : '';
	}
	$address = array( '@type' => 'PostalAddress' );
	$map     = array(
		'local_street'      => 'streetAddress',
		'local_locality'    => 'addressLocality',
		'local_region'      => 'addressRegion',
		'local_postal_code' => 'postalCode',
		'local_country'     => 'addressCountry',
	);
	foreach ( $map as $key => $prop ) {
		$part = isset( $settings[ $key ] ) && is_scalar( $settings[ $key ] ) ? trim( (string) $settings[ $key ] ) : '';
		if ( '' !== $part ) {
			$address[ $prop ] = $part;
		}
	}
	$has_address = count( $address ) > 1;
	if ( '' === $name && ! $has_address ) {
		return null;
	}
	$types = sseo_local_business_types();
	$type  = isset( $settings['local_business_type'] ) && is_scalar( $settings['local_business_type'] ) ? (string) $settings['local_business_type'] : '';
	if ( ! isset( $types[ $type ] ) ) {
		$type = 'LocalBusiness';
	}
	$node = array( '@type' => $type );
	if ( '' !== $name ) {
		$node['name'] = $name;
	}
	if ( $has_address ) {
		$node['address'] = $address;
	}
	$phone = isset( $settings['local_phone'] ) && is_scalar( $settings['local_phone'] ) ? trim( (string) $settings['local_phone'] ) : '';
	if ( '' !== $phone ) {
		$node['telephone'] = $phone;
	}
	$email = isset( $settings['local_email'] ) && is_scalar( $settings['local_email'] ) ? trim( (string) $settings['local_email'] ) : '';
	if ( '' !== $email ) {
		$node['email'] = $email;
	}
	$hours = function_exists( 'sseo_lines' ) ? sseo_lines( isset( $settings['local_hours'] ) && is_scalar( $settings['local_hours'] ) ? (string) $settings['local_hours'] : '' ) : array();
	if ( $hours ) {
		$node['openingHours'] = array_values( $hours );
	}
	$price = isset( $settings['local_price_range'] ) && is_scalar( $settings['local_price_range'] ) ? trim( (string) $settings['local_price_range'] ) : '';
	if ( '' !== $price ) {
		$node['priceRange'] = $price;
	}
	$lat = sseo_local_sanitize_geo( isset( $settings['local_lat'] ) ? $settings['local_lat'] : '', -90, 90 );
	$lng = sseo_local_sanitize_geo( isset( $settings['local_lng'] ) ? $settings['local_lng'] : '', -180, 180 );
	if ( '' !== $lat && '' !== $lng ) {
		$node['geo'] = array( '@type' => 'GeoCoordinates', 'latitude' => (float) $lat, 'longitude' => (float) $lng );
	}
	$map_url = isset( $settings['local_map_url'] ) && is_scalar( $settings['local_map_url'] ) ? trim( (string) $settings['local_map_url'] ) : '';
	if ( '' !== $map_url ) {
		$node['hasMap'] = $map_url;
	}
	return $node;
}

/* Settings form fields (rendered inside the main settings form). */

/** Echoes the Local SEO profile fields as a form table. */
function sseo_local_render_fields( $settings ) {
	$settings = is_array( $settings ) ? $settings : array();
	$get      = function ( $key ) use ( $settings ) {
		return isset( $settings[ $key ] ) && is_scalar( $settings[ $key ] ) ? (string) $settings[ $key ] : '';
	};
	echo '<table class="form-table">';
	echo '<tr><th><label for="sseo_local_name">' . esc_html__( 'Business Name', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_local_name" type="text" name="local_business_name" class="regular-text" value="' . esc_attr( $get( 'local_business_name' ) ) . '"> <span style="color:#666;">' . esc_html__( 'Empty = the Organization Name from the General tab.', 'soradigital-seo-optimizer' ) . '</span></td></tr>';
	echo '<tr><th><label for="sseo_local_type">' . esc_html__( 'Business Type', 'soradigital-seo-optimizer' ) . '</label></th><td><select id="sseo_local_type" name="local_business_type">';
	foreach ( sseo_local_business_types() as $type_value => $type_label ) {
		echo '<option value="' . esc_attr( $type_value ) . '"' . selected( $type_value, $get( 'local_business_type' ), false ) . '>' . esc_html( $type_label ) . '</option>';
	}
	echo '</select></td></tr>';
	echo '<tr><th><label for="sseo_local_street">' . esc_html__( 'Street Address', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_local_street" type="text" name="local_street" class="large-text" value="' . esc_attr( $get( 'local_street' ) ) . '"></td></tr>';
	echo '<tr><th><label for="sseo_local_locality">' . esc_html__( 'City / Locality', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_local_locality" type="text" name="local_locality" class="regular-text" value="' . esc_attr( $get( 'local_locality' ) ) . '"></td></tr>';
	echo '<tr><th><label for="sseo_local_region">' . esc_html__( 'Region / Province', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_local_region" type="text" name="local_region" class="regular-text" value="' . esc_attr( $get( 'local_region' ) ) . '"></td></tr>';
	echo '<tr><th><label for="sseo_local_postal">' . esc_html__( 'Postal Code', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_local_postal" type="text" name="local_postal_code" class="regular-text" value="' . esc_attr( $get( 'local_postal_code' ) ) . '"></td></tr>';
	echo '<tr><th><label for="sseo_local_country">' . esc_html__( 'Country', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_local_country" type="text" name="local_country" class="regular-text" value="' . esc_attr( $get( 'local_country' ) ) . '"> <span style="color:#666;">' . esc_html__( 'Country name or 2-letter code, e.g. ID.', 'soradigital-seo-optimizer' ) . '</span></td></tr>';
	echo '<tr><th><label for="sseo_local_phone">' . esc_html__( 'Phone', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_local_phone" type="text" name="local_phone" class="regular-text" value="' . esc_attr( $get( 'local_phone' ) ) . '"></td></tr>';
	echo '<tr><th><label for="sseo_local_email">' . esc_html__( 'Email', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_local_email" type="email" name="local_email" class="regular-text" value="' . esc_attr( $get( 'local_email' ) ) . '"></td></tr>';
	echo '<tr><th><label for="sseo_local_hours">' . esc_html__( 'Opening Hours', 'soradigital-seo-optimizer' ) . '</label></th><td><textarea id="sseo_local_hours" name="local_hours" rows="4" class="large-text" placeholder="Mo-Fr 09:00-17:00&#10;Sa 09:00-13:00">' . esc_textarea( $get( 'local_hours' ) ) . '</textarea><p style="color:#666;">' . esc_html__( 'One entry per line, in schema.org format, e.g. Mo-Fr 09:00-17:00.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr><th><label for="sseo_local_price">' . esc_html__( 'Price Range', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_local_price" type="text" name="local_price_range" class="small-text" value="' . esc_attr( $get( 'local_price_range' ) ) . '"> <span style="color:#666;">' . esc_html__( 'For example $$ or $$$.', 'soradigital-seo-optimizer' ) . '</span></td></tr>';
	echo '<tr><th><label for="sseo_local_lat">' . esc_html__( 'Latitude', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_local_lat" type="number" name="local_lat" min="-90" max="90" step="any" class="regular-text" value="' . esc_attr( $get( 'local_lat' ) ) . '"></td></tr>';
	echo '<tr><th><label for="sseo_local_lng">' . esc_html__( 'Longitude', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_local_lng" type="number" name="local_lng" min="-180" max="180" step="any" class="regular-text" value="' . esc_attr( $get( 'local_lng' ) ) . '"><p style="color:#666;">' . esc_html__( 'Decimal degrees. Latitude -90 to 90, longitude -180 to 180. Values outside the range are ignored.', 'soradigital-seo-optimizer' ) . '</p></td></tr>';
	echo '<tr><th><label for="sseo_local_map">' . esc_html__( 'Map URL', 'soradigital-seo-optimizer' ) . '</label></th><td><input id="sseo_local_map" type="url" name="local_map_url" class="large-text" value="' . esc_attr( $get( 'local_map_url' ) ) . '"> <span style="color:#666;">' . esc_html__( 'Link to a map of the business location (optional).', 'soradigital-seo-optimizer' ) . '</span></td></tr>';
	echo '</table>';
}
