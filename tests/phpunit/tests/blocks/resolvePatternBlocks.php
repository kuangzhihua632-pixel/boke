<?php
/**
 * Tests for resolve_pattern_blocks.
 *
 * @package WordPress
 * @subpackage Blocks
 *
 * @since 6.6.0
 *
 * @group blocks
 * @covers resolve_pattern_blocks
 */
class Tests_Blocks_ResolvePatternBlocks extends WP_UnitTestCase {
	public function set_up() {
		parent::set_up();

		register_block_pattern(
			'core/test',
			array(
				'title'       => 'Test',
				'content'     => '<!-- wp:paragraph -->Hello<!-- /wp:paragraph --><!-- wp:paragraph -->World<!-- /wp:paragraph -->',
				'description' => 'Test pattern.',
			)
		);
		register_block_pattern(
			'core/recursive',
			array(
				'title'       => 'Recursive',
				'content'     => '<!-- wp:paragraph -->Recursive<!-- /wp:paragraph --><!-- wp:pattern {"slug":"core/recursive"} /-->',
				'description' => 'Recursive pattern.',
			)
		);
		register_block_pattern(
			'core/single-root',
			array(
				'title'       => 'Single Root Pattern',
				'content'     => '<!-- wp:paragraph -->Single root content<!-- /wp:paragraph -->',
				'description' => 'A single root pattern.',
			)
		);
		register_block_pattern(
			'core/with-attrs',
			array(
				'title'       => 'Pattern With Attrs',
				'content'     => '<!-- wp:paragraph {"className":"custom-class"} -->Content<!-- /wp:paragraph -->',
				'description' => 'A pattern with existing attributes.',
			)
		);
		register_block_pattern(
			'core/nested-single',
			array(
				'title'       => 'Nested Pattern',
				'content'     => '<!-- wp:group --><!-- wp:paragraph -->Nested content<!-- /wp:paragraph --><!-- wp:pattern {"slug":"core/single-root"} /--><!-- /wp:group -->',
				'description' => 'A nested single root pattern.',
			)
		);
	}

	public function tear_down() {
		unregister_block_pattern( 'core/test' );
		unregister_block_pattern( 'core/recursive' );
		unregister_block_pattern( 'core/single-root' );
		unregister_block_pattern( 'core/with-attrs' );
		parent::tear_down();
	}

	/**
	 * @dataProvider data_should_resolve_pattern_blocks_as_expected
	 *
	 * @ticket 61228
	 *
	 * @param string $blocks   A string representing blocks that need resolving.
	 * @param string $expected Expected result.
	 */
	public function test_should_resolve_pattern_blocks_as_expected( $blocks, $expected ) {
		$actual = resolve_pattern_blocks( parse_blocks( $blocks ) );
		$this->assertSame( $expected, serialize_blocks( $actual ) );
	}

	/**
	 * Data provider.
	 *
	 * @return array
	 */
	public function data_should_resolve_pattern_blocks_as_expected() {
		return array(
			// Works without attributes, leaves the block as is.
			'pattern with no slug attribute' => array( '<!-- wp:pattern /-->', '<!-- wp:pattern /-->' ),
			// Resolves the pattern.
			'test pattern'                   => array( '<!-- wp:pattern {"slug":"core/test"} /-->', '<!-- wp:paragraph -->Hello<!-- /wp:paragraph --><!-- wp:paragraph -->World<!-- /wp:paragraph -->' ),
			// Skips recursive patterns.
			'recursive pattern'              => array( '<!-- wp:pattern {"slug":"core/recursive"} /-->', '<!-- wp:paragraph -->Recursive<!-- /wp:paragraph -->' ),
			// Resolves the pattern within a block.
			'pattern within a block'         => array( '<!-- wp:group --><!-- wp:paragraph -->Before<!-- /wp:paragraph --><!-- wp:pattern {"slug":"core/test"} /--><!-- wp:paragraph -->After<!-- /wp:paragraph --><!-- /wp:group -->', '<!-- wp:group --><!-- wp:paragraph -->Before<!-- /wp:paragraph --><!-- wp:paragraph -->Hello<!-- /wp:paragraph --><!-- wp:paragraph -->World<!-- /wp:paragraph --><!-- wp:paragraph -->After<!-- /wp:paragraph --><!-- /wp:group -->' ),
			// Resolves the single-root pattern and adds metadata.
			'single-root pattern'            => array( '<!-- wp:pattern {"slug":"core/single-root"} /-->', '<!-- wp:paragraph {"metadata":{"patternName":"core/single-root","name":"Single Root Pattern"}} -->Single root content<!-- /wp:paragraph -->' ),
			// Existing attributes are preserved when adding metadata.
			'existing attributes preserved'  => array( '<!-- wp:pattern {"slug":"core/with-attrs"} /-->', '<!-- wp:paragraph {"className":"custom-class","metadata":{"patternName":"core/with-attrs","name":"Pattern With Attrs"}} -->Content<!-- /wp:paragraph -->' ),
			// Resolves the nested single-root pattern and adds metadata.
			'nested single-root pattern'     => array( '<!-- wp:pattern {"slug":"core/nested-single"} /-->', '<!-- wp:group {"metadata":{"patternName":"core/nested-single","name":"Nested Pattern"}} --><!-- wp:paragraph -->Nested content<!-- /wp:paragraph --><!-- wp:paragraph {"metadata":{"patternName":"core/single-root","name":"Single Root Pattern"}} -->Single root content<!-- /wp:paragraph --><!-- /wp:group -->' ),
		);
	}
}
