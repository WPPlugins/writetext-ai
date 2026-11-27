<?php
/**
 * In-memory capture of transfer diagnostics without writing plugin logs.
 *
 * @package WriteTextAI
 */

/** REST boundary with configurable logging. */
class Transfer_Logging_Test_Rest extends WTAI_Rest {
	/**
	 * Captured log entries.
	 *
	 * @var array
	 */
	public $entries = array();
	/**
	 * Fixture logging state.
	 *
	 * @var bool
	 */
	public $logging_enabled = true;

	/** Do not register WordPress hooks. */
	public function __construct() {}

	/**
	 * Avoid changing authentication constants in the fixture.
	 *
	 * @param int $user_id User ID.
	 */
	public function define_rest_api_constants( $user_id = 0 ) {}

	/**
	 * Read the fixture logging setting.
	 *
	 * @return bool
	 */
	public function is_logging_enabled() {
		return $this->logging_enabled;
	}

	/**
	 * Capture messages only in memory.
	 *
	 * @param string $message Log message.
	 * @param string $log_file Target log file.
	 * @param bool   $seperate_log_by_date Separate logs by date.
	 */
	public function log( $message, $log_file = 'writextai-rest.log', $seperate_log_by_date = true ) {
		if ( $this->logging_enabled ) {
			$this->entries[] = array(
				'file'    => $log_file,
				'message' => $message,
			);
		}
	}

	/**
	 * Decode only the new outcome entries, excluding legacy request/summary lines.
	 *
	 * @return array
	 */
	public function outcomes() {
		$outcomes = array();
		foreach ( $this->entries as $entry ) {
			if ( 0 === strpos( $entry['message'], 'Transfer outcome ' ) ) {
				$value         = json_decode( substr( $entry['message'], strlen( 'Transfer outcome ' ) ), true );
				$value['file'] = $entry['file'];
				$outcomes[]    = $value;
			}
		}
		return $outcomes;
	}
}
