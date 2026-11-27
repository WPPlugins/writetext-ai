<?php
/**
 * Configurable WooCommerce prices for isolated REST export regression.
 *
 * @package WriteTextAI
 */

/** Product fixture with distinct current, regular and sale prices. */
class Price_Test_Product extends System_Meta_Product {
	/**
	 * Method results supplied by the test.
	 *
	 * @var array
	 */
	private $values;

	/**
	 * Construct a product without WordPress or database access.
	 *
	 * @param array $values Getter results keyed by method name.
	 */
	public function __construct( $values ) {
		$this->values = $values;
	}

	/**
	 * Get the fixture identity.
	 *
	 * @return int
	 */
	public function get_id() {
		return $this->values['get_id'];
	}

	/**
	 * Supply product getters, preserving the shared fixture defaults.
	 *
	 * @param string $name Method name.
	 * @param array  $args Method arguments.
	 * @return mixed
	 */
	public function __call( $name, $args ) {
		if ( 'is_type' === $name ) {
			return $args[0] === $this->values['get_type'];
		}
		return array_key_exists( $name, $this->values ) ? $this->values[ $name ] : parent::__call( $name, $args );
	}
}
