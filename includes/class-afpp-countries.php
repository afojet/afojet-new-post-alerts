<?php
/**
 * Countries and their calling codes, for the country picker on the subscribe form.
 * Names stay in English on purpose: readers find their country by name or by code.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFPP_Countries {

	/** For codes shared by several countries, the one picked when only the code is known. */
	const PREFERRED = array(
		'1'   => 'US',
		'7'   => 'RU',
		'39'  => 'IT',
		'44'  => 'GB',
		'262' => 'RE',
	);

	/** @return array ISO code => array( name, calling code ), sorted by name. */
	public static function all() {
		return (array) apply_filters(
			'afpp_countries',
			array(
			'AF' => array( 'Afghanistan', '93' ),
			'AL' => array( 'Albania', '355' ),
			'DZ' => array( 'Algeria', '213' ),
			'AD' => array( 'Andorra', '376' ),
			'AO' => array( 'Angola', '244' ),
			'AG' => array( 'Antigua and Barbuda', '1' ),
			'AR' => array( 'Argentina', '54' ),
			'AM' => array( 'Armenia', '374' ),
			'AW' => array( 'Aruba', '297' ),
			'AU' => array( 'Australia', '61' ),
			'AT' => array( 'Austria', '43' ),
			'AZ' => array( 'Azerbaijan', '994' ),
			'BS' => array( 'Bahamas', '1' ),
			'BH' => array( 'Bahrain', '973' ),
			'BD' => array( 'Bangladesh', '880' ),
			'BB' => array( 'Barbados', '1' ),
			'BY' => array( 'Belarus', '375' ),
			'BE' => array( 'Belgium', '32' ),
			'BZ' => array( 'Belize', '501' ),
			'BJ' => array( 'Benin', '229' ),
			'BT' => array( 'Bhutan', '975' ),
			'BO' => array( 'Bolivia', '591' ),
			'BA' => array( 'Bosnia and Herzegovina', '387' ),
			'BW' => array( 'Botswana', '267' ),
			'BR' => array( 'Brazil', '55' ),
			'BN' => array( 'Brunei', '673' ),
			'BG' => array( 'Bulgaria', '359' ),
			'BF' => array( 'Burkina Faso', '226' ),
			'BI' => array( 'Burundi', '257' ),
			'KH' => array( 'Cambodia', '855' ),
			'CM' => array( 'Cameroon', '237' ),
			'CA' => array( 'Canada', '1' ),
			'CV' => array( 'Cape Verde', '238' ),
			'CF' => array( 'Central African Republic', '236' ),
			'TD' => array( 'Chad', '235' ),
			'CL' => array( 'Chile', '56' ),
			'CN' => array( 'China', '86' ),
			'CO' => array( 'Colombia', '57' ),
			'KM' => array( 'Comoros', '269' ),
			'CG' => array( 'Congo', '242' ),
			'CD' => array( 'Congo (DRC)', '243' ),
			'CR' => array( 'Costa Rica', '506' ),
			'CI' => array( 'Côte d\'Ivoire', '225' ),
			'HR' => array( 'Croatia', '385' ),
			'CU' => array( 'Cuba', '53' ),
			'CW' => array( 'Curaçao', '599' ),
			'CY' => array( 'Cyprus', '357' ),
			'CZ' => array( 'Czechia', '420' ),
			'DK' => array( 'Denmark', '45' ),
			'DJ' => array( 'Djibouti', '253' ),
			'DM' => array( 'Dominica', '1' ),
			'DO' => array( 'Dominican Republic', '1' ),
			'EC' => array( 'Ecuador', '593' ),
			'EG' => array( 'Egypt', '20' ),
			'SV' => array( 'El Salvador', '503' ),
			'GQ' => array( 'Equatorial Guinea', '240' ),
			'ER' => array( 'Eritrea', '291' ),
			'EE' => array( 'Estonia', '372' ),
			'SZ' => array( 'Eswatini', '268' ),
			'ET' => array( 'Ethiopia', '251' ),
			'FJ' => array( 'Fiji', '679' ),
			'FI' => array( 'Finland', '358' ),
			'FR' => array( 'France', '33' ),
			'GF' => array( 'French Guiana', '594' ),
			'PF' => array( 'French Polynesia', '689' ),
			'GA' => array( 'Gabon', '241' ),
			'GM' => array( 'Gambia', '220' ),
			'GE' => array( 'Georgia', '995' ),
			'DE' => array( 'Germany', '49' ),
			'GH' => array( 'Ghana', '233' ),
			'GI' => array( 'Gibraltar', '350' ),
			'GR' => array( 'Greece', '30' ),
			'GL' => array( 'Greenland', '299' ),
			'GD' => array( 'Grenada', '1' ),
			'GP' => array( 'Guadeloupe', '590' ),
			'GU' => array( 'Guam', '1' ),
			'GT' => array( 'Guatemala', '502' ),
			'GN' => array( 'Guinea', '224' ),
			'GW' => array( 'Guinea-Bissau', '245' ),
			'GY' => array( 'Guyana', '592' ),
			'HT' => array( 'Haiti', '509' ),
			'HN' => array( 'Honduras', '504' ),
			'HK' => array( 'Hong Kong', '852' ),
			'HU' => array( 'Hungary', '36' ),
			'IS' => array( 'Iceland', '354' ),
			'IN' => array( 'India', '91' ),
			'ID' => array( 'Indonesia', '62' ),
			'IR' => array( 'Iran', '98' ),
			'IQ' => array( 'Iraq', '964' ),
			'IE' => array( 'Ireland', '353' ),
			'IL' => array( 'Israel', '972' ),
			'IT' => array( 'Italy', '39' ),
			'JM' => array( 'Jamaica', '1' ),
			'JP' => array( 'Japan', '81' ),
			'JO' => array( 'Jordan', '962' ),
			'KZ' => array( 'Kazakhstan', '7' ),
			'KE' => array( 'Kenya', '254' ),
			'KI' => array( 'Kiribati', '686' ),
			'XK' => array( 'Kosovo', '383' ),
			'KW' => array( 'Kuwait', '965' ),
			'KG' => array( 'Kyrgyzstan', '996' ),
			'LA' => array( 'Laos', '856' ),
			'LV' => array( 'Latvia', '371' ),
			'LB' => array( 'Lebanon', '961' ),
			'LS' => array( 'Lesotho', '266' ),
			'LR' => array( 'Liberia', '231' ),
			'LY' => array( 'Libya', '218' ),
			'LI' => array( 'Liechtenstein', '423' ),
			'LT' => array( 'Lithuania', '370' ),
			'LU' => array( 'Luxembourg', '352' ),
			'MO' => array( 'Macau', '853' ),
			'MG' => array( 'Madagascar', '261' ),
			'MW' => array( 'Malawi', '265' ),
			'MY' => array( 'Malaysia', '60' ),
			'MV' => array( 'Maldives', '960' ),
			'ML' => array( 'Mali', '223' ),
			'MT' => array( 'Malta', '356' ),
			'MH' => array( 'Marshall Islands', '692' ),
			'MQ' => array( 'Martinique', '596' ),
			'MR' => array( 'Mauritania', '222' ),
			'MU' => array( 'Mauritius', '230' ),
			'YT' => array( 'Mayotte', '262' ),
			'MX' => array( 'Mexico', '52' ),
			'FM' => array( 'Micronesia', '691' ),
			'MD' => array( 'Moldova', '373' ),
			'MC' => array( 'Monaco', '377' ),
			'MN' => array( 'Mongolia', '976' ),
			'ME' => array( 'Montenegro', '382' ),
			'MA' => array( 'Morocco', '212' ),
			'MZ' => array( 'Mozambique', '258' ),
			'MM' => array( 'Myanmar', '95' ),
			'NA' => array( 'Namibia', '264' ),
			'NR' => array( 'Nauru', '674' ),
			'NP' => array( 'Nepal', '977' ),
			'NL' => array( 'Netherlands', '31' ),
			'NC' => array( 'New Caledonia', '687' ),
			'NZ' => array( 'New Zealand', '64' ),
			'NI' => array( 'Nicaragua', '505' ),
			'NE' => array( 'Niger', '227' ),
			'NG' => array( 'Nigeria', '234' ),
			'KP' => array( 'North Korea', '850' ),
			'MK' => array( 'North Macedonia', '389' ),
			'NO' => array( 'Norway', '47' ),
			'OM' => array( 'Oman', '968' ),
			'PK' => array( 'Pakistan', '92' ),
			'PW' => array( 'Palau', '680' ),
			'PS' => array( 'Palestine', '970' ),
			'PA' => array( 'Panama', '507' ),
			'PG' => array( 'Papua New Guinea', '675' ),
			'PY' => array( 'Paraguay', '595' ),
			'PE' => array( 'Peru', '51' ),
			'PH' => array( 'Philippines', '63' ),
			'PL' => array( 'Poland', '48' ),
			'PT' => array( 'Portugal', '351' ),
			'PR' => array( 'Puerto Rico', '1' ),
			'QA' => array( 'Qatar', '974' ),
			'RE' => array( 'Réunion', '262' ),
			'RO' => array( 'Romania', '40' ),
			'RU' => array( 'Russia', '7' ),
			'RW' => array( 'Rwanda', '250' ),
			'KN' => array( 'Saint Kitts and Nevis', '1' ),
			'LC' => array( 'Saint Lucia', '1' ),
			'VC' => array( 'Saint Vincent and the Grenadines', '1' ),
			'WS' => array( 'Samoa', '685' ),
			'SM' => array( 'San Marino', '378' ),
			'ST' => array( 'São Tomé and Príncipe', '239' ),
			'SA' => array( 'Saudi Arabia', '966' ),
			'SN' => array( 'Senegal', '221' ),
			'RS' => array( 'Serbia', '381' ),
			'SC' => array( 'Seychelles', '248' ),
			'SL' => array( 'Sierra Leone', '232' ),
			'SG' => array( 'Singapore', '65' ),
			'SK' => array( 'Slovakia', '421' ),
			'SI' => array( 'Slovenia', '386' ),
			'SB' => array( 'Solomon Islands', '677' ),
			'SO' => array( 'Somalia', '252' ),
			'ZA' => array( 'South Africa', '27' ),
			'KR' => array( 'South Korea', '82' ),
			'SS' => array( 'South Sudan', '211' ),
			'ES' => array( 'Spain', '34' ),
			'LK' => array( 'Sri Lanka', '94' ),
			'SD' => array( 'Sudan', '249' ),
			'SR' => array( 'Suriname', '597' ),
			'SE' => array( 'Sweden', '46' ),
			'CH' => array( 'Switzerland', '41' ),
			'SY' => array( 'Syria', '963' ),
			'TW' => array( 'Taiwan', '886' ),
			'TJ' => array( 'Tajikistan', '992' ),
			'TZ' => array( 'Tanzania', '255' ),
			'TH' => array( 'Thailand', '66' ),
			'TL' => array( 'Timor-Leste', '670' ),
			'TG' => array( 'Togo', '228' ),
			'TO' => array( 'Tonga', '676' ),
			'TT' => array( 'Trinidad and Tobago', '1' ),
			'TN' => array( 'Tunisia', '216' ),
			'TR' => array( 'Türkiye', '90' ),
			'TM' => array( 'Turkmenistan', '993' ),
			'TV' => array( 'Tuvalu', '688' ),
			'UG' => array( 'Uganda', '256' ),
			'UA' => array( 'Ukraine', '380' ),
			'AE' => array( 'United Arab Emirates', '971' ),
			'GB' => array( 'United Kingdom', '44' ),
			'US' => array( 'United States', '1' ),
			'UY' => array( 'Uruguay', '598' ),
			'UZ' => array( 'Uzbekistan', '998' ),
			'VU' => array( 'Vanuatu', '678' ),
			'VA' => array( 'Vatican City', '39' ),
			'VE' => array( 'Venezuela', '58' ),
			'VN' => array( 'Vietnam', '84' ),
			'YE' => array( 'Yemen', '967' ),
			'ZM' => array( 'Zambia', '260' ),
			'ZW' => array( 'Zimbabwe', '263' ),
			)
		);
	}

	/** Is this a calling code we know? */
	public static function is_code( $code ) {
		$code = (string) $code;
		foreach ( self::all() as $c ) {
			if ( $c[1] === $code ) {
				return true;
			}
		}
		return false;
	}

	/** ISO code of the country picked by default for a calling code. */
	public static function iso_for_code( $code ) {
		$code = (string) $code;
		$all  = self::all();
		if ( isset( self::PREFERRED[ $code ], $all[ self::PREFERRED[ $code ] ] ) ) {
			return self::PREFERRED[ $code ];
		}
		foreach ( $all as $iso => $c ) {
			if ( $c[1] === $code ) {
				return $iso;
			}
		}
		return '';
	}

	/** Flag emoji from the two-letter code (shown as letters where the system has no flag emoji). */
	public static function flag( $iso ) {
		if ( ! function_exists( 'mb_chr' ) || ! preg_match( '/^[A-Z]{2}$/', (string) $iso ) ) {
			return '';
		}
		return mb_chr( 0x1F1E6 + ord( $iso[0] ) - 65, 'UTF-8' ) . mb_chr( 0x1F1E6 + ord( $iso[1] ) - 65, 'UTF-8' );
	}
}
