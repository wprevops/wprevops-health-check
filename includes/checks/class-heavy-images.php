<?php
/**
 * P3: Heavy images in the Media Library.
 *
 * @package WPRevOps\HealthCheck
 */

namespace WPRevOps\HealthCheck\Checks;

use WP_Query;
use WPRevOps\HealthCheck\Result;

defined( 'ABSPATH' ) || exit;

/**
 * Counts original image uploads over 500 KB.
 */
final class Heavy_Images extends Check {

	const MAX_BYTES  = 500 * 1024;
	const THRESHOLD  = 20;
	const BATCH      = 200;
	const MAX_IMAGES = 5000;

	/** {@inheritDoc} */
	public function id(): string {
		return 'P3';
	}

	/** {@inheritDoc} */
	public function group(): string {
		return self::PERFORMANCE;
	}

	/** {@inheritDoc} */
	public function label(): string {
		return __( 'Heavy images', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function why(): string {
		return __( 'Images over 500 KB are usually far bigger than they need to be. They slow down every page they’re on and fill up your hosting space and backups.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	public function impact(): string {
		return __( 'Oversized images are the most common reason pages feel slow on phones.', 'wprevops-health-check' );
	}

	/** {@inheritDoc} */
	protected function guide_slug(): string {
		return 'heavy-images';
	}

	/** {@inheritDoc} */
	public function run(): Result {
		$heavy   = array();
		$scanned = 0;
		$page    = 1;

		do {
			$query = new WP_Query(
				array(
					'post_type'              => 'attachment',
					'post_status'            => 'inherit',
					'post_mime_type'         => 'image',
					'posts_per_page'         => self::BATCH,
					'paged'                  => $page,
					'orderby'                => 'ID',
					'order'                  => 'DESC',
					'fields'                 => 'ids',
					'no_found_rows'          => true,
					'update_post_term_cache' => false,
				)
			);

			$ids = array_map( 'intval', $query->posts );
			if ( ! $ids ) {
				break;
			}

			update_meta_cache( 'post', $ids );

			foreach ( $ids as $id ) {
				$size = $this->filesize( $id );
				if ( $size > self::MAX_BYTES ) {
					$heavy[ $id ] = $size;
				}
				wp_cache_delete( $id, 'post_meta' );
			}

			$scanned += count( $ids );
			++$page;
		} while ( count( $ids ) === self::BATCH && $scanned < self::MAX_IMAGES );

		$count = count( $heavy );
		$data  = array(
			'count'   => $count,
			'scanned' => $scanned,
		);

		if ( ! $scanned ) {
			return Result::good( __( 'There are no images in your Media Library yet.', 'wprevops-health-check' ), array(), $data );
		}

		arsort( $heavy );
		$details = array();
		foreach ( array_slice( $heavy, 0, 10, true ) as $id => $size ) {
			/* translators: 1: file name, 2: file size. */
			$details[] = sprintf( __( '%1$s: %2$s', 'wprevops-health-check' ), wp_basename( (string) get_attached_file( $id ) ), size_format( $size, 1 ) );
		}
		if ( $count > 10 ) {
			/* translators: %d: number of other images. */
			$details[] = sprintf( _n( '…and %d more.', '…and %d more.', $count - 10, 'wprevops-health-check' ), $count - 10 );
		}
		if ( $scanned >= self::MAX_IMAGES ) {
			/* translators: %s: number of images. */
			$details[] = sprintf( __( 'We checked your newest %s images.', 'wprevops-health-check' ), number_format_i18n( $scanned ) );
		}

		$summary = sprintf(
			/* translators: 1: number of heavy images, 2: number of images checked. */
			_n( '%1$d of %2$s images is over 500 KB.', '%1$d of %2$s images are over 500 KB.', $count, 'wprevops-health-check' ),
			$count,
			number_format_i18n( $scanned )
		);

		return $count >= self::THRESHOLD ? Result::warning( $summary, $details, $data ) : Result::good( $summary, $details, $data );
	}

	/**
	 * Size of the original upload in bytes.
	 *
	 * @param int $id Attachment ID.
	 */
	private function filesize( int $id ): int {
		$meta = wp_get_attachment_metadata( $id );
		if ( is_array( $meta ) && ! empty( $meta['filesize'] ) ) {
			return (int) $meta['filesize'];
		}

		$file = get_attached_file( $id );
		if ( $file && file_exists( $file ) ) {
			return (int) filesize( $file );
		}

		return 0;
	}
}
