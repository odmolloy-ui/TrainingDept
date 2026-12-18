<?php
/**
 * Funnel: shortcode, data/basket endpoints, minimal page template, noindex, settings.
 *
 * @package EHS_SPB
 */

defined( 'ABSPATH' ) || exit;

class EHS_SPB {

	const SHORTCODE = 'ehs_safe_pass_booking';
	const TEMPLATE  = 'ehs-spb-funnel-page.php';
	const OPTION    = 'ehs_spb_settings';

	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );

		// Data + basket endpoints (admin-ajax, so a logged-in customer keeps their own basket).
		foreach ( array( 'ehs_spb_data' => 'ajax_data', 'ehs_spb_add' => 'ajax_add' ) as $action => $cb ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $cb ) );
			add_action( 'wp_ajax_nopriv_' . $action, array( __CLASS__, $cb ) );
		}

		// Minimal page template (logo + funnel, no site menu).
		add_filter( 'theme_page_templates', array( __CLASS__, 'add_template' ) );
		add_filter( 'template_include', array( __CLASS__, 'load_template' ), 99 );

		// Keep funnel pages out of Google (core + Yoast).
		add_filter( 'wp_robots', array( __CLASS__, 'wp_robots' ) );
		add_filter( 'wpseo_robots', array( __CLASS__, 'yoast_robots' ) );
		add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', array( __CLASS__, 'yoast_sitemap_exclude' ) );

		if ( is_admin() ) {
			add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
			add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		}
	}

	/* ---------------------------------------------------------------- Settings */

	public static function settings() {
		return wp_parse_args(
			get_option( self::OPTION, array() ),
			array(
				'photo_id'   => 10558, // "Passport Sized Photo" on the live site.
				'sae_id'     => 0,     // No S.A.E. product exists yet: create one and enter its ID.
				'mh_enabled' => 1,
				'logo_url'   => '',
			)
		);
	}

	public static function admin_menu() {
		add_submenu_page( 'woocommerce', 'Safe Pass Booking', 'Safe Pass Booking', 'manage_woocommerce', 'ehs-spb', array( __CLASS__, 'settings_page' ) );
	}

	public static function register_settings() {
		register_setting(
			'ehs_spb',
			self::OPTION,
			array(
				'sanitize_callback' => static function ( $in ) {
					return array(
						'photo_id'   => absint( $in['photo_id'] ?? 0 ),
						'sae_id'     => absint( $in['sae_id'] ?? 0 ),
						'mh_enabled' => empty( $in['mh_enabled'] ) ? 0 : 1,
						'logo_url'   => esc_url_raw( $in['logo_url'] ?? '' ),
					);
				},
			)
		);
	}

	public static function settings_page() {
		$s = self::settings();
		?>
		<div class="wrap">
			<h1>Safe Pass Booking Funnel</h1>
			<p>Add the shortcode <code>[<?php echo esc_html( self::SHORTCODE ); ?>]</code> to a page and set its template to <strong>Safe Pass Funnel (minimal page)</strong>. Link to a location directly with <code>?location=cork</code> (dublin, cork, galway, limerick, waterford).</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'ehs_spb' ); ?>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><label for="ehs-spb-photo">Passport photo product ID</label></th>
						<td><input id="ehs-spb-photo" name="<?php echo esc_attr( self::OPTION ); ?>[photo_id]" type="number" min="0" value="<?php echo esc_attr( $s['photo_id'] ); ?>"> <?php self::product_hint( $s['photo_id'] ); ?><p class="description">Offered as an add-on (one per attendee). 0 = don't offer.</p></td></tr>
					<tr><th scope="row"><label for="ehs-spb-sae">S.A.E. product ID</label></th>
						<td><input id="ehs-spb-sae" name="<?php echo esc_attr( self::OPTION ); ?>[sae_id]" type="number" min="0" value="<?php echo esc_attr( $s['sae_id'] ); ?>"> <?php self::product_hint( $s['sae_id'] ); ?><p class="description">Stamped addressed envelope add-on (one per attendee). Create a simple product for it first. 0 = don't offer.</p></td></tr>
					<tr><th scope="row">Manual Handling offer</th>
						<td><label><input name="<?php echo esc_attr( self::OPTION ); ?>[mh_enabled]" type="checkbox" value="1" <?php checked( $s['mh_enabled'], 1 ); ?>> Offer Manual Handling dates at the same location before checkout</label></td></tr>
					<tr><th scope="row"><label for="ehs-spb-logo">Logo URL</label></th>
						<td><input id="ehs-spb-logo" class="regular-text" name="<?php echo esc_attr( self::OPTION ); ?>[logo_url]" type="url" value="<?php echo esc_attr( $s['logo_url'] ); ?>"><p class="description">Shown in the minimal page header. Empty = site name.</p></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	private static function product_hint( $id ) {
		$p = $id ? wc_get_product( $id ) : null;
		if ( $id && ! $p ) {
			echo '<strong style="color:#b32d2e">Product not found</strong>';
		} elseif ( $p ) {
			echo esc_html( $p->get_name() . ' – ' . wp_strip_all_tags( wc_price( $p->get_price() ) ) );
		}
	}

	/* ---------------------------------------------------------------- Front end */

	public static function register_assets() {
		wp_register_style( 'ehs-spb', EHS_SPB_URL . 'assets/funnel.css', array(), EHS_SPB_VERSION );
		wp_register_script( 'ehs-spb', EHS_SPB_URL . 'assets/funnel.js', array(), EHS_SPB_VERSION, true );
		if ( self::is_funnel_page() ) {
			wp_enqueue_style( 'ehs-spb' ); // In <head>, so the page doesn't flash unstyled.
		}
	}

	public static function shortcode() {
		wp_enqueue_style( 'ehs-spb' );
		wp_enqueue_script( 'ehs-spb' );
		wp_localize_script(
			'ehs-spb',
			'EHS_SPB',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'location' => isset( $_GET['location'] ) ? sanitize_key( wp_unslash( $_GET['location'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			)
		);

		$links = '';
		foreach ( EHS_SPB_Catalogue::locations() as $loc ) {
			$links .= '<li>' . esc_html( $loc['label'] ) . '</li>';
		}

		ob_start();
		?>
		<div class="ehs-spb" id="ehs-spb" aria-live="polite">
			<div class="ehs-spb__loading"><span class="ehs-spb__spinner" aria-hidden="true"></span> Loading course dates…</div>
			<noscript><p>Please enable JavaScript to book online, or call Dublin 01-905 8899 / Cork 021 206 6006.</p></noscript>
		</div>
		<?php
		return ob_get_clean();
	}

	/** Course dates, extras and Manual Handling dates as JSON. Never cached, so places left stay current. */
	public static function ajax_data() {
		nocache_headers();
		wp_send_json_success( self::payload() );
	}

	private static function payload() {
		$s       = self::settings();
		$courses = EHS_SPB_Catalogue::courses_by_location( EHS_SPB_Catalogue::safe_pass_categories() );
		$mh      = $s['mh_enabled'] ? EHS_SPB_Catalogue::courses_by_location( EHS_SPB_Catalogue::manual_handling_categories() ) : array();

		$locations = array();
		foreach ( EHS_SPB_Catalogue::locations() as $key => $loc ) {
			$locations[] = array(
				'key'   => $key,
				'label' => $loc['label'],
				'count' => count( array_filter( $courses[ $key ], static function ( $c ) { return $c['inStock']; } ) ),
			);
		}

		return array(
			'locations'      => $locations,
			'courses'        => $courses,
			'manualHandling' => $mh,
			'extras'         => self::extras(),
			'currency'       => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
		);
	}

	/** Add-ons offered per attendee (photo, S.A.E.), only if the product exists and can be bought. */
	private static function extras() {
		$s   = self::settings();
		$out = array();
		foreach ( array( 'photo' => $s['photo_id'], 'sae' => $s['sae_id'] ) as $key => $id ) {
			$p = $id ? wc_get_product( $id ) : null;
			if ( ! $p || 'publish' !== $p->get_status() || ! $p->is_purchasable() || ! $p->is_in_stock() ) {
				continue;
			}
			$out[] = array(
				'id'    => $p->get_id(),
				'key'   => $key,
				'name'  => $p->get_name(),
				'desc'  => wp_strip_all_tags( $p->get_short_description() ),
				'price' => (float) $p->get_price(),
			);
		}
		return $out;
	}

	/**
	 * Add the chosen items to the normal WooCommerce basket and return the checkout URL.
	 * Every ID is checked against what the funnel offers, so only those products can be added.
	 */
	public static function ajax_add() {
		nocache_headers();
		// phpcs:disable WordPress.Security.NonceVerification -- No nonce: pages may be cached, and adding to a basket is not a privileged action (WooCommerce's own ?add-to-cart= works the same way).
		$course_id = absint( $_POST['course'] ?? 0 );
		$qty       = absint( $_POST['qty'] ?? 1 );
		$extra_ids = array_map( 'absint', (array) ( $_POST['extras'] ?? array() ) );
		$mh_id     = absint( $_POST['mh'] ?? 0 );
		// phpcs:enable

		$payload = self::payload();
		$course  = self::find( $payload['courses'], $course_id );
		if ( ! $course || ! $course['inStock'] ) {
			wp_send_json_error( array( 'message' => 'Sorry, that date is no longer available. Please choose another date.' ), 409 );
		}
		if ( $qty < 1 || $qty > $course['max'] ) {
			wp_send_json_error( array( 'message' => sprintf( 'Sorry, only %d place(s) are left on that date.', $course['max'] ) ), 409 );
		}

		if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}
		if ( WC()->session && ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}

		if ( ! WC()->cart->add_to_cart( $course_id, $qty ) ) {
			wp_send_json_error( array( 'message' => self::pop_wc_error( 'Sorry, we could not add that course to your basket.' ) ), 409 );
		}

		$skipped = array();
		$allowed = wp_list_pluck( $payload['extras'], 'id' );
		foreach ( array_unique( $extra_ids ) as $id ) {
			if ( in_array( $id, $allowed, true ) && ! WC()->cart->add_to_cart( $id, $qty ) ) {
				$skipped[] = self::pop_wc_error( 'extra' );
			}
		}
		if ( $mh_id ) {
			$mh = self::find( $payload['manualHandling'], $mh_id );
			if ( $mh && $mh['inStock'] && $qty <= $mh['max'] && ! WC()->cart->add_to_cart( $mh_id, $qty ) ) {
				$skipped[] = self::pop_wc_error( 'manual handling' );
			}
		}
		wc_clear_notices(); // Don't show "added to basket" messages on the checkout page.

		wp_send_json_success(
			array(
				'redirect' => wc_get_checkout_url(),
				'skipped'  => $skipped,
			)
		);
	}

	private static function find( array $by_location, $id ) {
		foreach ( $by_location as $list ) {
			foreach ( $list as $c ) {
				if ( (int) $c['id'] === (int) $id ) {
					return $c;
				}
			}
		}
		return null;
	}

	private static function pop_wc_error( $fallback ) {
		$errors = wc_get_notices( 'error' );
		wc_clear_notices();
		if ( $errors ) {
			$first = reset( $errors );
			return wp_strip_all_tags( is_array( $first ) ? $first['notice'] : $first );
		}
		return $fallback;
	}

	/* ---------------------------------------------------------------- Page template + SEO */

	public static function add_template( $templates ) {
		$templates[ self::TEMPLATE ] = 'Safe Pass Funnel (minimal page)';
		return $templates;
	}

	public static function load_template( $template ) {
		if ( is_singular( 'page' ) && self::TEMPLATE === get_page_template_slug( get_queried_object_id() ) ) {
			return EHS_SPB_DIR . 'templates/funnel-page.php';
		}
		return $template;
	}

	private static function is_funnel_page() {
		if ( ! is_singular() ) {
			return false;
		}
		$post = get_post( get_queried_object_id() );
		return $post && ( self::TEMPLATE === get_page_template_slug( $post ) || has_shortcode( $post->post_content, self::SHORTCODE ) );
	}

	public static function wp_robots( $robots ) {
		if ( self::is_funnel_page() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
			unset( $robots['index'] );
		}
		return $robots;
	}

	public static function yoast_robots( $robots ) {
		return self::is_funnel_page() ? 'noindex, follow' : $robots;
	}

	public static function yoast_sitemap_exclude( $ids ) {
		$pages = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'fields'      => 'ids',
				'numberposts' => 20,
				'meta_key'    => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => self::TEMPLATE,      // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return array_merge( (array) $ids, $pages );
	}
}
