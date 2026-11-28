<?php
/**
 * Picks the image upload backend.
 *
 * @package Githuber
 */

namespace Githuber\Uploads;

use Githuber\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * The backend table of docs/architecture.md 7.7, with the fallbacks of 1.x.
 */
final class Uploader_Factory {

	/**
	 * Option group of the upload settings.
	 *
	 * @var string
	 */
	const GROUP = 'githuber_modules';

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Set up the factory.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * The backend for `image_paste_src`.
	 *
	 * @return Image_Uploader
	 */
	public function create() {
		$source = $this->settings->get( 'image_paste_src', self::GROUP );

		if ( 'imgur' === $source ) {
			$client_id = $this->settings->get( 'imgur_client_id', self::GROUP );

			if ( ! empty( $client_id ) ) {
				return new Imgur_Uploader( $client_id );
			}
		} elseif ( 'smms' === $source ) {
			return new Smms_Uploader( $this->settings->get( 'smms_api_key', self::GROUP ) );
		} elseif ( 'chevereto' === $source ) {
			$api_url = $this->settings->get( 'chevereto_api_url', self::GROUP );
			$api_key = $this->settings->get( 'chevereto_api_key', self::GROUP );

			if ( ! empty( $api_url ) && ! empty( $api_key ) ) {
				return new Chevereto_Uploader( $api_url, $api_key );
			}
		}

		return new Media_Library_Uploader( 'no' !== $this->settings->get( 'is_image_paste_media_library', self::GROUP ) );
	}
}
