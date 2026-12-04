<?php
/**
 * Media details editing without Posts access: the mapping rule.
 *
 * @package Blt_Toolkit
 */

use PHPUnit\Framework\TestCase;

/**
 * Known-vector tests for BLT_Toolkit_Media::map().
 */
class Test_Media extends TestCase {

	/**
	 * Someone with blt_edit_media and upload_files may edit anyone's media.
	 *
	 * @return void
	 */
	public function test_holder_edits_any_media() {
		$caps = array(
			'blt_edit_media' => true,
			'upload_files'   => true,
		);

		$this->assertSame( array( 'blt_edit_media', 'upload_files' ), BLT_Toolkit_Media::map( array( 'edit_others_posts' ), $caps ) );
		$this->assertSame( array( 'blt_edit_media', 'upload_files' ), BLT_Toolkit_Media::map( array( 'edit_posts' ), $caps ) );
	}

	/**
	 * Without the capability, or with it stored false (SEC-8), or without
	 * upload_files, core's mapping stands.
	 *
	 * @return void
	 */
	public function test_others_keep_core_mapping() {
		$this->assertSame( array( 'edit_others_posts' ), BLT_Toolkit_Media::map( array( 'edit_others_posts' ), array( 'upload_files' => true ) ) );
		$this->assertSame(
			array( 'edit_others_posts' ),
			BLT_Toolkit_Media::map(
				array( 'edit_others_posts' ),
				array(
					'blt_edit_media' => false,
					'upload_files'   => true,
				)
			)
		);
		$this->assertSame( array( 'edit_others_posts' ), BLT_Toolkit_Media::map( array( 'edit_others_posts' ), array( 'blt_edit_media' => true ) ) );
	}

	/**
	 * A do_not_allow is never replaced.
	 *
	 * @return void
	 */
	public function test_do_not_allow_wins() {
		$caps = array(
			'blt_edit_media' => true,
			'upload_files'   => true,
		);

		$this->assertSame( array( 'do_not_allow' ), BLT_Toolkit_Media::map( array( 'do_not_allow' ), $caps ) );
	}
}
