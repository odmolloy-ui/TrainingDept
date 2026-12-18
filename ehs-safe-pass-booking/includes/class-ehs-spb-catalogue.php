<?php
/**
 * Reads the existing WooCommerce products and turns them into bookable course dates.
 *
 * How the live site stores a course (one WooCommerce product per course date):
 * - Location: a product tag (Dublin, Cork, Drumcronda Dublin, Galway, Limerick, Waterford).
 * - Date:     "Course date: dd-mm-yyyy" (or "Date: dd-mm-yyyy") in the short description.
 * - Venue:    "Location: ..." text in the short description.
 *
 * @package EHS_SPB
 */

defined( 'ABSPATH' ) || exit;

class EHS_SPB_Catalogue {

	/**
	 * Funnel locations, in display order. Each maps to one or more product tag slugs.
	 * Change with the `ehs_spb_locations` filter.
	 */
	public static function locations() {
		return apply_filters(
			'ehs_spb_locations',
			array(
				'dublin'    => array( 'label' => 'Dublin',    'tags' => array( 'dublin', 'drumcronda-dublin' ) ),
				'cork'      => array( 'label' => 'Cork',      'tags' => array( 'cork' ) ),
				'galway'    => array( 'label' => 'Galway',    'tags' => array( 'galway' ) ),
				'limerick'  => array( 'label' => 'Limerick',  'tags' => array( 'limerick' ) ),
				'waterford' => array( 'label' => 'Waterford', 'tags' => array( 'waterford' ) ),
			)
		);
	}

	/** Product category slugs that hold Safe Pass course dates. */
	public static function safe_pass_categories() {
		return apply_filters( 'ehs_spb_safe_pass_categories', array( 'safe-pass', 'safe-pass-galway', 'safe-pass-limerick', 'safe-pass-waterford' ) );
	}

	/** Product category slugs that hold Manual Handling course dates. */
	public static function manual_handling_categories() {
		return apply_filters( 'ehs_spb_manual_handling_categories', array( 'manual-handling' ) );
	}

	/**
	 * Future, bookable course dates grouped by location key.
	 *
	 * @param string[] $categories Category slugs to read.
	 * @return array<string, array[]> location key => list of course arrays, sorted by date.
	 */
	public static function courses_by_location( array $categories ) {
		$out   = array();
		$today = current_time( 'Y-m-d' );

		foreach ( self::locations() as $key => $loc ) {
			$products = wc_get_products(
				array(
					'status'   => 'publish',
					'limit'    => -1,
					'category' => $categories,
					'tag'      => $loc['tags'],
					'return'   => 'objects',
				)
			);

			$list = array();
			foreach ( $products as $product ) {
				$course = self::course_from_product( $product );
				// Only dates after today (courses start 07:45, so same-day booking is not offered).
				if ( ! $course || $course['date'] <= $today ) {
					continue;
				}
				$list[ $course['id'] ] = $course;
			}

			usort(
				$list,
				static function ( $a, $b ) {
					return strcmp( $a['date'], $b['date'] );
				}
			);
			$out[ $key ] = array_values( $list );
		}

		return $out;
	}

	/**
	 * Convert a product to a course array, or null if it is not a bookable public course.
	 *
	 * @param WC_Product $product Product.
	 */
	public static function course_from_product( $product ) {
		if ( ! $product || ! $product->is_type( 'simple' ) ) {
			return null;
		}
		$price = (float) $product->get_price();
		if ( $price <= 0 ) {
			return null;
		}
		$short = $product->get_short_description();
		$date  = self::parse_date( $short );
		if ( ! $date ) {
			return null;
		}
		$venue = self::parse_venue( $short );
		if ( 0 === stripos( $venue, 'on-site' ) ) {
			return null; // Private on-site courses are not publicly bookable.
		}

		$in_stock = $product->is_in_stock() && $product->is_purchasable();
		$left     = ( $product->managing_stock() && null !== $product->get_stock_quantity() ) ? max( 0, (int) $product->get_stock_quantity() ) : null;
		if ( null !== $left && $left < 1 && ! $product->backorders_allowed() ) {
			$in_stock = false;
		}
		$max = (int) apply_filters( 'ehs_spb_max_attendees', 10 );
		if ( null !== $left && ! $product->backorders_allowed() ) {
			$max = min( $max, $left );
		}
		$max_purchase = $product->get_max_purchase_quantity();
		if ( $max_purchase > 0 ) {
			$max = min( $max, $max_purchase );
		}

		return array(
			'id'       => $product->get_id(),
			'date'     => $date,
			'venue'    => $venue,
			'price'    => $price,
			'inStock'  => $in_stock && $max > 0,
			'left'     => $left,
			'max'      => max( 0, $max ),
		);
	}

	/** "Course date: 28-01-2027" (or "Date: 28-01-2027") => "2027-01-28". */
	public static function parse_date( $html ) {
		$text = self::plain( $html );
		foreach ( array( '/Course date:\s*(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})/i', '/\bDate:\s*(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})/i' ) as $pattern ) {
			if ( preg_match( $pattern, $text, $m ) && checkdate( (int) $m[2], (int) $m[1], (int) $m[3] ) ) {
				return sprintf( '%04d-%02d-%02d', $m[3], $m[2], $m[1] );
			}
		}
		return null;
	}

	/** "Location: Maldron Hotel, Galway.  Date: ..." => "Maldron Hotel, Galway". */
	public static function parse_venue( $html ) {
		$text = self::plain( $html );
		if ( preg_match( '/Location:\s*(.+?)(?=\s+(?:Course\s+)?Date:|$)/is', $text, $m ) ) {
			return trim( preg_replace( '/\s+/', ' ', $m[1] ), " .,\t\n" );
		}
		return '';
	}

	private static function plain( $html ) {
		$text = html_entity_decode( wp_strip_all_tags( str_replace( array( '<br>', '<br/>', '<br />' ), ' ', (string) $html ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return str_replace( "\xC2\xA0", ' ', $text );
	}
}
