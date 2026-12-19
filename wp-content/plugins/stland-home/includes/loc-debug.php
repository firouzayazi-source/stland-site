<?php
/**
 * عیب‌یابیِ فهرستِ استان/شهر (افزونه‌ی «جایگاه» و پاپ‌آپِ آدرسِ قالب) — فقط‌خواندنی، فقط مدیرِ کل. موقت (۲۷ آذر ۱۴۰۵).
 * `GET /wp-json/stland/v1/loc-debug` ← استان‌هایی که ووکامرس و جایگاه می‌بینند، و شهرهای قم.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', static function (): void {
	register_rest_route( 'stland/v1', '/loc-debug', [
		'methods'             => 'GET',
		'permission_callback' => static fn() => current_user_can( 'manage_options' ),
		'callback'            => static function () {
			$o   = [];
			$wc  = WC()->countries->get_states( 'IR' );
			$o['wc_states_n']      = is_array( $wc ) ? count( $wc ) : -1;
			$o['wc_states_sample'] = is_array( $wc ) ? array_slice( $wc, 0, 6, true ) : $wc;
			$o['wc_default']       = get_option( 'woocommerce_default_country' );
			$o['wc_allowed']       = [ get_option( 'woocommerce_allowed_countries' ), get_option( 'woocommerce_specific_allowed_countries' ), get_option( 'woocommerce_ship_to_countries' ) ];
			if ( function_exists( 'mns_jaayegah' ) ) {
				try {
					$L               = \MNS\Jaayegah\Includes\Locales::instance();
					$o['jg_provider'] = $L->get_provider();
					$s               = $L->get_states( 'IR' );
					$o['jg_states_n']      = count( $s );
					$o['jg_states_sample'] = array_slice( $s, 0, 6, true );
					$cs              = $L->get_checkout_states();
					$o['jg_checkout_states_n'] = isset( $cs['IR'] ) ? count( $cs['IR'] ) : -1;
					$o['jg_qom_cities']       = $L->get_cities( 'QHM', 'IR' );
					$raw = get_option( 'mnsjay_jaayegah_locales' );
					$o['raw_state_keys']  = array_slice( array_keys( (array) ( $raw['IR']['states'] ?? [] ) ), 0, 5 );
					$st = reset( $raw['IR']['states'] );
					$o['raw_first_state'] = [ 'key' => $st['key'] ?? null, 'name' => $st['name'] ?? null, 'city0' => array_slice( (array) $st['cities'], 0, 2, true ) ];
					$o['regions_opt']     = get_option( 'mnsjay_shipping_regions' );
				} catch ( \Throwable $e ) {
					$o['jg_error'] = $e->getMessage();
				}
			}
			$ct = function_exists( 'stlh_loc_cities_table' ) ? stlh_loc_cities_table() : [];
			$o['cities_table_states'] = count( $ct );
			$o['cities_table_qom']    = $ct['QHM'] ?? null;
			$o['filters'] = [];
			foreach ( [ 'woocommerce_states', 'woocommerce_countries_allowed_country_states', 'woocommerce_checkout_fields' ] as $f ) {
				global $wp_filter;
				$o['filters'][ $f ] = isset( $wp_filter[ $f ] ) ? count( $wp_filter[ $f ]->callbacks ) : 0;
			}
			// داده‌ی JSِ پاپ‌آپِ آدرسِ قالب (APB) — صفحه‌ی تسویه را شبیه‌سازی می‌کنیم
			try {
				global $wp_query;
				$cid = wc_get_page_id( 'checkout' );
				$wp_query = new WP_Query( [ 'page_id' => $cid ] );
				$GLOBALS['post'] = get_post( $cid );
				add_filter( 'woocommerce_is_checkout', '__return_true' );
				do_action( 'wp_enqueue_scripts' );
				$o['is_checkout'] = is_checkout();
				$o['apb'] = [];
				foreach ( wp_scripts()->registered as $h => $sc ) {
					$d = (string) ( $sc->extra['data'] ?? '' );
					if ( false !== stripos( $h, 'apb' ) || false !== strpos( $d, 'chooseState' ) || false !== strpos( $d, 'states' ) ) {
						$o['apb'][ $h ] = mb_substr( $d, 0, 1800 );
					}
				}
			} catch ( \Throwable $e ) {
				$o['apb_error'] = $e->getMessage();
			}

			// فراخوانی مستقیمِ اجکسِ استان/شهر/نقشه (فقط خواندنی)
			$o['ajax'] = [];
			$nonce = '';
			if ( preg_match( '/"nonce":"([a-z0-9]+)"/i', (string) ( $o['apb']['apb-front'] ?? '' ), $m ) ) { $nonce = $m[1]; }
			$o['nonce_found'] = (bool) $nonce;
			foreach ( [
				'apb_cities'  => [ 'state' => 'QHM' ],
				'apb_geocode' => [ 'state' => 'QHM', 'city' => '' ],
				'apb_geocode2' => [ 'state' => 'QHM', 'city' => 'قم' ],
			] as $act => $args ) {
				$real = str_replace( '2', '', $act );
				$_POST = $_REQUEST = array_merge( [ 'action' => $real, 'nonce' => $nonce ], $args );
				add_filter( 'wp_doing_ajax', '__return_true' );
				add_filter( 'wp_die_ajax_handler', static function () { return static function ( $m = '' ) { throw new \RuntimeException( 'die:' . ( is_scalar( $m ) ? $m : '' ) ); }; }, 99 );
				ob_start();
				try { do_action( 'wp_ajax_' . $real ); } catch ( \Throwable $e ) { $o['ajax'][ $act . '_err' ] = $e->getMessage(); }
				$o['ajax'][ $act ] = mb_substr( (string) ob_get_clean(), 0, 700 );
			}
			return $o;
		},
	] );
} );
