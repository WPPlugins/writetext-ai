<?php
/**
 * Minimal WooCommerce attribute boundary for casing regressions.
 *
 * @package WriteTextAI
 */

/** Product attribute fixture. */
class Casing_Test_Attribute {
	/**
	 * Attribute properties.
	 *
	 * @var array
	 */
	private $values = array(
		'id'        => 1,
		'name'      => 'pa_color',
		'options'   => array( 72 ),
		'position'  => 0,
		'visible'   => true,
		'variation' => false,
	);
	/**
	 * Return the name for callers that check whether the getter exists.
	 *
	 * @return string
	 */
	public function get_name() {
		return $this->values['name'];
	}

	/** Return fixture properties through WooCommerce getter/setter signatures.
	 *
	 * @param string $method Method.
	 * @param array  $args Arguments.
	 * @return mixed
	 */
	public function __call( $method, $args ) {
		if ( 'is_taxonomy' === $method ) {
			return $this->values['id'] > 0;
		}
		$key = substr( $method, 4 );
		if ( 0 === strpos( $method, 'set_' ) ) {
			$this->values[ $key ] = $args[0];
			return null;
		}
		return $this->values[ $key ];
	}
}
class_alias( Casing_Test_Attribute::class, 'WC_Product_Attribute' );
