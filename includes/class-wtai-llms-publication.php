<?php
/**
 * Inspect and conditionally publish a scoped WooCommerce llms.txt file.
 *
 * @package WriteText
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inspect and atomically update a trusted physical storefront destination.
 */
class WTAI_Llms_Publication {
	const MAX_BYTES         = 51200;
	const MAX_INSPECT_BYTES = 1048576;
	const FILENAME          = 'llms.txt';

	/**
	 * Use a virtual language URL only when there is no existing file or unsafe directory.
	 *
	 * @param string $root     Trusted document root.
	 * @param string $relative Language directory relative to the root.
	 * @return bool
	 */
	public static function can_route( $root, $relative ) {
		$directory = self::directory(
			array(
				'root'     => $root,
				'relative' => $relative,
			),
			false
		);
		if ( is_wp_error( $directory ) ) {
			return false;
		}
		if ( null === $directory ) {
			return true;
		}
		$physical = $directory . '/' . self::FILENAME;
		return ! file_exists( $physical ) && ! is_link( $physical );
	}

	/**
	 * Inspect the managed record or physical file. The storefront response is checked separately.
	 *
	 * @param array $binding Trusted store language binding.
	 * @param bool  $with_content Include bounded, valid UTF-8 text for comparison.
	 * @return array|WP_Error
	 */
	public static function inspect( $binding, $with_content ) {
		if ( ! empty( $binding['routed'] ) ) {
			$record = self::managed_record( $binding );
			$state  = array(
				'managedContentHash' => $record ? hash( 'sha256', $record['content'] ) : null,
				'detectedProvider'   => self::provider(),
				'routeToken'         => self::route_token( $binding ),
			);
			if ( $record && $with_content ) {
				$state['managedContent'] = $record['content'];
			}
			return $state;
		}

		$directory = self::directory( $binding, false );
		if ( is_wp_error( $directory ) ) {
			return $directory;
		}

		$state = self::read_file( $directory, $with_content );
		if ( is_wp_error( $state ) ) {
			return $state;
		}

		unset( $state['fileMode'] );
		$state['detectedProvider'] = self::provider();
		return $state;
	}

	/**
	 * Validate and publish the exact request bytes using an optimistic precondition.
	 *
	 * @param array $binding Trusted store language binding.
	 * @param array $input JSON request fields.
	 * @return array|WP_Error
	 */
	public static function write( $binding, $input ) {
		$content = $input['content'] ?? null;
		$id      = $input['operationId'] ?? null;
		if ( ! is_string( $id ) || ! preg_match( '/\A[A-Za-z0-9_-]{1,100}\z/', $id ) ||
			! array_key_exists( 'expectedFileHash', $input ) || ! is_string( $content ) ) {
			return self::error( 'invalid_request', 400 );
		}

		$expected = $input['expectedFileHash'];
		if ( null !== $expected && ( ! is_string( $expected ) || ! preg_match( '/\A[a-f0-9]{64}\z/i', $expected ) ) ) {
			return self::error( 'invalid_request', 400 );
		}
		$expected = null === $expected ? null : strtolower( $expected );

		if ( strlen( $content ) > self::MAX_BYTES ) {
			return self::error( 'file_too_large', 413 );
		}
		if ( ! self::is_text( $content ) ) {
			return self::error( 'invalid_content', 400 );
		}

		// Check the first nonempty line without changing the bytes that are written.
		$heading = '';
		$lines   = preg_split( '/\r\n?|\n/', preg_replace( '/\A\x{FEFF}/u', '', $content ) );
		foreach ( $lines as $line ) {
			if ( preg_match( '/\S/u', $line ) ) {
				$heading = $line;
				break;
			}
		}
		if ( ! preg_match( '/\A#[ \t]+.*[^\s#]/u', $heading ) ) {
			return self::error( 'invalid_h1', 400 );
		}

		$routed = ! empty( $binding['routed'] );
		if ( ! $routed ) {
			$directory = self::directory( $binding, false );
			if ( is_wp_error( $directory ) ) {
				return $directory;
			}
		}

		global $wpdb;
		$target_key = $routed
			? hash( 'sha256', 'managed:' . get_current_blog_id() . ':' . $binding['language'] )
			: hash( 'sha256', $binding['root'] . '/' . $binding['relative'] . self::FILENAME );
		$lock_name  = 'wtai_llms_' . substr( $target_key, 0, 48 );
		// Serialize the destination write and its retry receipt.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 3)', $lock_name ) ) ) {
			return self::error( 'write_busy', 503 );
		}

		try {
			return $routed ? self::write_managed( $binding, $id, $expected, $content )
				: self::write_locked( $binding, $target_key, $id, $expected, $content );
		} finally {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
		}
	}

	/**
	 * Read the previously published bytes for this exact site, locale and URL.
	 *
	 * @param array $binding Trusted store language binding.
	 * @return array|null
	 */
	public static function managed_record( $binding ) {
		$record = get_option( self::managed_option( $binding ), null );
		return is_array( $record ) && ( $record['url'] ?? null ) === $binding['publicUrl']
			&& is_string( $record['content'] ?? null ) ? $record : null;
	}

	/**
	 * Let the REST client verify that the public request reached this binding.
	 *
	 * @param array $binding Trusted store language binding.
	 * @return string
	 */
	public static function route_token( $binding ) {
		return hash( 'sha256', get_current_blog_id() . ':' . $binding['language'] . ':' . $binding['publicUrl'] );
	}

	/**
	 * Resolve the option name for this locale on the current site.
	 *
	 * @param array $binding Trusted store language binding.
	 * @return string
	 */
	private static function managed_option( $binding ) {
		return 'wtai_llms_managed_' . hash( 'sha256', strtolower( $binding['language'] ) );
	}

	/**
	 * Save content and its operation receipt together under the destination lock.
	 *
	 * @param array       $binding Trusted store language binding.
	 * @param string      $id Operation ID.
	 * @param string|null $expected Expected hash, or null if no file has been published.
	 * @param string      $content Exact file contents.
	 * @return array|WP_Error
	 */
	private static function write_managed( $binding, $id, $expected, $content ) {
		$record    = self::managed_record( $binding );
		$operation = hash( 'sha256', $id );
		$desired   = hash( 'sha256', $content );
		$signature = hash( 'sha256', $binding['publicUrl'] . ':' . ( $expected ?? 'missing' ) . ':' . $desired );
		$journal   = $record['receipts'] ?? array();
		$previous  = $journal[ $operation ] ?? null;
		if ( $previous ) {
			return $previous['signature'] === $signature ? $previous['receipt'] : self::error( 'operation_conflict', 409 );
		}
		if ( ( $record ? hash( 'sha256', $record['content'] ) : null ) !== $expected ) {
			return self::error( 'file_conflict', 409 );
		}

		$receipt               = array(
			'written'   => true,
			'publicUrl' => $binding['publicUrl'],
			'writtenAt' => gmdate( 'Y-m-d\TH:i:s\Z' ),
		);
		$journal[ $operation ] = array(
			'signature' => $signature,
			'receipt'   => $receipt,
		);
		$saved                 = update_option(
			self::managed_option( $binding ),
			array(
				'url'      => $binding['publicUrl'],
				'content'  => $content,
				'receipts' => array_slice( $journal, -32, null, true ),
			),
			false
		);
		return $saved ? $receipt : self::error( 'write_failed', 503 );
	}

	/**
	 * Write using a same-directory temporary file and retain bounded retry receipts.
	 *
	 * @param array       $binding Trusted store language binding.
	 * @param string      $target_key Physical file key.
	 * @param string      $id Operation ID.
	 * @param string|null $expected Expected raw hash, or null for missing.
	 * @param string      $content Bytes to publish.
	 * @return array|WP_Error
	 */
	private static function write_locked( $binding, $target_key, $id, $expected, $content ) {
		$directory = self::directory( $binding, false );
		if ( is_wp_error( $directory ) ) {
			return $directory;
		}
		$state = self::read_file( $directory, false );
		if ( is_wp_error( $state ) ) {
			return $state;
		}

		$operation = hash( 'sha256', $id );
		$option    = 'wtai_llms_receipts_' . $target_key;
		$desired   = hash( 'sha256', $content );
		$signature = hash( 'sha256', $binding['publicUrl'] . ':' . ( $expected ?? 'missing' ) . ':' . $desired );
		$current   = $state['physicalFileHash'];
		$journal   = get_option( $option, array() );
		$previous  = $journal[ $operation ] ?? null;

		if ( $previous && $previous['signature'] !== $signature ) {
			return self::error( 'operation_conflict', 409 );
		}
		if ( $previous && ( $previous['complete'] || $current === $desired ) ) {
			// A process may stop after the atomic write and before committing the receipt.
			$journal[ $operation ]['complete'] = true;
			update_option( $option, $journal, false );
			return $previous['receipt'];
		}
		if ( $expected !== $current ) {
			return self::error( 'file_conflict', 409 );
		}

		$directory = self::directory( $binding, true );
		if ( is_wp_error( $directory ) ) {
			return $directory;
		}
		$receipt               = $previous['receipt'] ?? array(
			'written'   => true,
			'publicUrl' => $binding['publicUrl'],
			'writtenAt' => gmdate( 'Y-m-d\TH:i:s\Z' ),
		);
		$journal[ $operation ] = array(
			'signature' => $signature,
			'complete'  => false,
			'receipt'   => $receipt,
		);
		$journal               = array_slice( $journal, -32, null, true );
		if ( ! $previous && ! update_option( $option, $journal, false ) ) {
			return self::error( 'write_failed', 503 );
		}

		$temporary = $directory . '/.wtai-llms-' . wp_generate_uuid4() . '.tmp';
		$target    = $directory . '/' . self::FILENAME;
		// An exclusive local open avoids following a pre-existing link. Native I/O is necessary
		// for exact bytes and atomic link/rename operations on the same filesystem.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.PHP.NoSilencedErrors.Discouraged
		$handle = @fopen( $temporary, 'xb' );
		if ( false === $handle ) {
			return self::error( 'write_failed', 503 );
		}
		try {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite, WordPress.PHP.NoSilencedErrors.Discouraged
			$ready = @fwrite( $handle, $content ) === strlen( $content ) && @fflush( $handle );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			fclose( $handle );

			// Preserve an existing public file's permissions; new files default to readable.
			$mode = null === $expected ? 0644 : ( $state['fileMode'] & 0777 );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod, WordPress.PHP.NoSilencedErrors.Discouraged
			if ( ! $ready || 0 === $mode || ! @chmod( $temporary, $mode ) ) {
				return self::error( 'write_failed', 503 );
			}

			$checked = self::directory( $binding, false );
			$state   = $directory === $checked ? self::read_file( $directory, false ) : self::error( 'inspection_failed', 503 );
			if ( is_wp_error( $state ) ) {
				return $state;
			}
			if ( $state['physicalFileHash'] !== $expected ) {
				return self::error( 'file_conflict', 409 );
			}

			// link() is an atomic create-if-absent. rename() replaces a regular file atomically
			// while other connector requests are excluded by the target lock.
			// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename, WordPress.PHP.NoSilencedErrors.Discouraged
			$written = null === $expected ? @link( $temporary, $target ) : @rename( $temporary, $target );
			if ( ! $written ) {
				$state = self::read_file( $directory, false );
				return ! is_wp_error( $state ) && $state['physicalFileHash'] !== $expected
					? self::error( 'file_conflict', 409 ) : self::error( 'write_failed', 503 );
			}
		} finally {
			if ( is_file( $temporary ) ) {
				wp_delete_file( $temporary );
			}
		}

		$journal[ $operation ]['complete'] = true;
		update_option( $option, $journal, false );
		return $receipt;
	}

	/**
	 * Walk trusted URL segments below the canonical document root, rejecting symlinks.
	 *
	 * @param array $binding Trusted binding.
	 * @param bool  $create Whether to create missing directories.
	 * @return string|null|WP_Error Null denotes a confirmed missing directory during inspection.
	 */
	private static function directory( $binding, $create ) {
		$root = $binding['root'];
		if ( ! $root || realpath( $root ) !== $root || ! is_dir( $root ) || ! is_readable( $root ) || ! is_executable( $root ) ) {
			return self::error( 'inspection_failed', 503 );
		}

		$directory = $root;
		foreach ( explode( '/', trim( $binding['relative'], '/' ) ) as $component ) {
			if ( '' === $component ) {
				continue;
			}
			if ( ! preg_match( '/\A[A-Za-z0-9][A-Za-z0-9_-]*\z/', $component ) ) {
				return self::error( 'inspection_failed', 503 );
			}
			$directory .= '/' . $component;

			clearstatcache( true, $directory );
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( false === @lstat( $directory ) ) {
				if ( ! $create ) {
					return null;
				}
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir, WordPress.PHP.NoSilencedErrors.Discouraged
				if ( ! @mkdir( $directory, 0755 ) && ! is_dir( $directory ) ) {
					return self::error( 'write_failed', 503 );
				}
			}
			if ( realpath( $directory ) !== $directory || ! is_dir( $directory ) || ! is_readable( $directory ) || ! is_executable( $directory ) ) {
				return self::error( 'inspection_failed', 503 );
			}
		}
		return $directory;
	}

	/**
	 * Inspect a bounded regular file. Never read symlinks, hardlinks, or special files.
	 *
	 * @param string|null $directory Target directory, or null for confirmed missing.
	 * @param bool        $with_content Include bounded comparison text.
	 * @return array|WP_Error
	 */
	private static function read_file( $directory, $with_content ) {
		$state = array( 'physicalFileHash' => null );
		if ( null === $directory ) {
			return $state;
		}
		$target = $directory . '/' . self::FILENAME;
		clearstatcache( true, $target );
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		$stat = @lstat( $target );
		if ( false === $stat ) {
			return $state;
		}
		if ( 0100000 !== ( $stat['mode'] & 0170000 ) || 1 !== $stat['nlink'] || $stat['size'] > self::MAX_INSPECT_BYTES ) {
			return self::error( 'inspection_failed', 503 );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.PHP.NoSilencedErrors.Discouraged
		$handle = @fopen( $target, 'rb' );
		if ( false === $handle ) {
			return self::error( 'inspection_failed', 503 );
		}
		try {
			$opened = fstat( $handle );
			if ( false === $opened || $opened['dev'] !== $stat['dev'] || $opened['ino'] !== $stat['ino'] ) {
				return self::error( 'inspection_failed', 503 );
			}
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$bytes = @stream_get_contents( $handle, self::MAX_INSPECT_BYTES + 1 );
			clearstatcache( true, $target );
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$after = @lstat( $target );
			// Reads can change atime. Compare the stable identity and change metadata.
			$fields = array_flip( array( 'dev', 'ino', 'mode', 'nlink', 'size', 'mtime', 'ctime' ) );
			if ( false === $bytes || strlen( $bytes ) !== $stat['size'] || false === $after ||
				array_diff_assoc( array_intersect_key( $stat, $fields ), $after ) ) {
				return self::error( 'inspection_failed', 503 );
			}
		} finally {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			fclose( $handle );
		}

		$state['physicalFileHash'] = hash( 'sha256', $bytes );
		$state['fileMode']         = $stat['mode'];
		if ( $with_content && strlen( $bytes ) <= self::MAX_BYTES && self::is_text( $bytes ) ) {
			$state['physicalFileContent'] = $bytes;
		}
		return $state;
	}

	/**
	 * Restrict comparison and publication to UTF-8 text.
	 *
	 * @param string $content Bytes.
	 * @return bool
	 */
	private static function is_text( $content ) {
		return 1 === preg_match( '//u', $content ) && 0 === preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F-\x{009F}]/u', $content );
	}

	/**
	 * Recognize llms.txt providers only when their feature is enabled.
	 *
	 * @return string|null
	 */
	private static function provider() {
		if ( class_exists( 'WPSEO_Options' ) && WPSEO_Options::get( 'enable_llms_txt', false ) ) {
			return 'Yoast SEO';
		}
		if ( function_exists( 'aioseo' ) && ! empty( aioseo()->options->sitemap->llms->enable ) ) {
			return 'All in One SEO';
		}
		if ( class_exists( '\RankMath\Helper' ) && \RankMath\Helper::is_module_active( 'llms-txt' ) ) {
			return 'Rank Math SEO';
		}
		return null;
	}

	/**
	 * Report a stable REST error without exposing filesystem paths.
	 *
	 * @param string $code Error code suffix.
	 * @param int    $status HTTP status.
	 * @return WP_Error
	 */
	public static function error( $code, $status ) {
		$messages = array(
			'invalid_request'                   => __( 'Invalid llms.txt request.', 'writetext-ai' ),
			'file_too_large'                    => __( 'The llms.txt file exceeds the size limit.', 'writetext-ai' ),
			'invalid_content'                   => __( 'The llms.txt file must contain valid UTF-8 text.', 'writetext-ai' ),
			'invalid_h1'                        => __( 'Start the file with your store name on a line that begins with #, then send it again.', 'writetext-ai' ),
			'inspection_failed'                 => __( 'The llms.txt destination could not be inspected.', 'writetext-ai' ),
			'write_busy'                        => __( 'The llms.txt file is being updated. Try again shortly.', 'writetext-ai' ),
			'write_failed'                      => __( 'The llms.txt file could not be written.', 'writetext-ai' ),
			'file_conflict'                     => __( 'The llms.txt file changed. Check the current file before trying again.', 'writetext-ai' ),
			'operation_conflict'                => __( 'This operation ID was already used with a different request.', 'writetext-ai' ),
			'site_language_context_unavailable' => __( 'This subsite needs a direct connection to load its multilingual settings.', 'writetext-ai' ),
			'unknown_store'                     => __( 'The store is not part of this WriteText.ai connection.', 'writetext-ai' ),
			'unsupported_locale'                => __( 'This store language has no independently publishable llms.txt location.', 'writetext-ai' ),
		);
		return new WP_Error( 'wtai_llms_' . $code, $messages[ $code ], array( 'status' => $status ) );
	}
}
