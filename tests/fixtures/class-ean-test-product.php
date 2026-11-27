<?php
/**
 * EAN translation persistence fixture.
 *
 * @package WriteTextAI
 */

// phpcs:disable Generic.CodeAnalysis.UnusedFunctionParameter -- Match integration signatures.

/** Observable product persistence and native-style barcode duplicate checks. */
class EAN_Test_Product {
	/**
	 * Fixture id.
	 *
	 * @var mixed
	 */
	public $id;
	/**
	 * Fixture value.
	 *
	 * @var mixed
	 */
	public $value;
	/**
	 * Fixture pending.
	 *
	 * @var mixed
	 */
	public $pending;
	/**
	 * Fixture saves.
	 *
	 * @var mixed
	 */
	public $saves = 0;
	/**
	 * Fixture fail.
	 *
	 * @var mixed
	 */
	public $fail = false;
	/**
	 * Initialize product identity and persisted barcode.
	 *
	 * @param int    $id Product ID.
	 * @param string $value Barcode.
	 */
	public function __construct( $id, $value ) {
		$this->id    = $id;
		$this->value = $value;
	}
	/**
	 * Stage a barcode after duplicate validation.
	 *
	 * @param string $value Barcode.
	 * @throws Exception When validation or persistence fails.
	 */
	public function set_global_unique_id( $value ) {
		$value   = preg_replace( '/[^0-9\-]/', '', (string) $value );
		$allowed = apply_filters( 'wc_product_pre_has_global_unique_id', null, $this->id, $value );
		if ( true === $allowed ) {
			ean_check( null === apply_filters( 'wc_product_pre_has_global_unique_id', null, 99, $value ), 'Override allowed an unrelated product' );
			ean_check( null === apply_filters( 'wc_product_pre_has_global_unique_id', null, $this->id, 'different-value' ), 'Override allowed another value' );
		}
		if ( null === $allowed && '' !== $value ) {
			foreach ( $GLOBALS['ean_products'] as $product ) {
				if ( $product && $product->id !== $this->id && $product->value === $value ) {
					throw new Exception( 'Duplicate barcode' );
				}
			}
		}
		$this->pending = $value;
	}
	/**
	 * Read pending barcode changes.
	 *
	 * @return array
	 */
	public function get_changes() {
		return $this->value === $this->pending ? array() : array( 'global_unique_id' => $this->pending );
	}
	/**
	 * Persist the staged barcode and update timestamps.
	 *
	 * @throws Exception When validation or persistence fails.
	 */
	public function save() {
		if ( $this->fail ) {
			throw new Exception( 'Save failed' );
		}
		$this->value = $this->pending;
		++$this->saves;
		$GLOBALS['ean_dates'][ $this->id ]['post_modified'] = 'changed';
	}
}
