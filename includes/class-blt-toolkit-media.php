<?php
/**
 * Editing media details without Posts permissions.
 *
 * WordPress registers attachments with Posts' capabilities, so editing an
 * image's alt text, title, caption or description asks for `edit_posts`
 * (your own uploads) or `edit_others_posts` (everyone else's). A role kept
 * out of Posts, for example one that edits only an isolated content type
 * (RS-30), can upload files but cannot fix any image's details, and the
 * only way around it in Simple view was to open up Posts.
 *
 * `blt_edit_media` closes that gap. Someone who holds it may edit the
 * details of any item in the Media Library, and nothing else: it does not
 * let them delete media, and it gives no access to Posts. It only ever
 * widens access (it replaces the Posts capabilities core asked for with
 * `blt_edit_media`, and only for someone who holds it), so nobody loses
 * anything they had, and a `do_not_allow` from core or another filter
 * always wins.
 *
 * Cost (SEC-9): one closure on `map_meta_cap` that returns at once for any
 * capability other than `edit_post`.
 *
 * @package Blt_Toolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Media details editing for roles without Posts access.
 */
class BLT_Toolkit_Media {

	/**
	 * The capability that allows editing any media item's details.
	 */
	const CAP = 'blt_edit_media';

	/**
	 * Priority of the `map_meta_cap` filter: after core's mapping, before
	 * read-only enforcement (20) and the Guard (9999).
	 */
	const PRIORITY = 15;

	/**
	 * Whether register() has run.
	 *
	 * @var bool
	 */
	private static $registered = false;

	/**
	 * Add the `map_meta_cap` filter. Called once by BLT_Toolkit_Plugin::boot().
	 *
	 * @return void
	 */
	public static function register() {
		if ( self::$registered ) {
			return;
		}

		self::$registered = true;

		add_filter(
			'map_meta_cap',
			static function ( $caps, $cap, $user_id, $args ) {
				if ( 'edit_post' !== $cap ) {
					return $caps;
				}

				return BLT_Toolkit_Media::map_meta_cap( $caps, $cap, $user_id, $args );
			},
			self::PRIORITY,
			4
		);
	}

	/**
	 * `map_meta_cap` for `edit_post` on an attachment.
	 *
	 * It does not touch `edit_post_meta`: core refuses that for the alt text's
	 * protected key (`_wp_attachment_image_alt`) even for administrators.
	 * The Media modal and the REST API check `edit_post` and then write the
	 * meta directly, so this mapping is what lets the alt text save.
	 *
	 * @param string[] $caps    Primitive capabilities core mapped to.
	 * @param string   $cap     Meta capability being checked.
	 * @param int      $user_id User being checked.
	 * @param array    $args    The post ID, first.
	 * @return string[]
	 */
	public static function map_meta_cap( $caps, $cap, $user_id, $args ) {
		$caps = (array) $caps;
		$post = isset( $args[0] ) ? get_post( $args[0] ) : null;

		if ( ! $post instanceof WP_Post || 'attachment' !== $post->post_type ) {
			return $caps;
		}

		$user = get_current_user_id() === (int) $user_id ? wp_get_current_user() : get_userdata( (int) $user_id );

		if ( ! $user instanceof WP_User || ! $user->exists() ) {
			return $caps;
		}

		return self::map( $caps, (array) $user->allcaps );
	}

	/**
	 * The capabilities to require for editing an attachment. Pure.
	 *
	 * Someone holding `blt_edit_media` (stored true, SEC-8) and `upload_files`
	 * is asked for those instead of what core mapped to. Anyone else is asked
	 * for exactly what core asked, and `do_not_allow` is never replaced.
	 *
	 * @param string[] $caps    What core mapped `edit_post` to.
	 * @param array    $allcaps The user's effective capabilities.
	 * @return string[]
	 */
	public static function map( array $caps, array $allcaps ) {
		if ( in_array( 'do_not_allow', $caps, true ) ) {
			return $caps;
		}

		if ( empty( $allcaps[ self::CAP ] ) || empty( $allcaps['upload_files'] ) ) {
			return $caps;
		}

		return array( self::CAP, 'upload_files' );
	}
}
