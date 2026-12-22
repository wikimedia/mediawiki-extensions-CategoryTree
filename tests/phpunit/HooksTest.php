<?php

namespace MediaWiki\Extension\CategoryTree\Tests;

use MediaWiki\Parser\ParserOptions;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Parser\ParserOutputLinkTypes;
use MediaWiki\Title\Title;
use MediaWiki\Title\TitleValue;
use MediaWikiIntegrationTestCase;

/**
 * @group Database
 * @covers \MediaWiki\Extension\CategoryTree\Hooks
 * @covers \MediaWiki\Extension\CategoryTree\CategoryTree
 */
class HooksTest extends MediaWikiIntegrationTestCase {

	public function addDBDataOnce() {
		$this->editPage( new TitleValue( NS_CATEGORY, 'CategoryTreeFull' ), 'Full' );
		$this->editPage( new TitleValue( NS_CATEGORY, 'CategoryTreeEmpty' ), 'Empty' );
		$this->editPage( new TitleValue( NS_MAIN, 'CategoryTreeMember' ), '[[Category:CategoryTreeFull]]' );
		$this->runJobs( [ 'minJobs' => 1 ], [ 'type' => 'CategoryCountUpdateJob' ] );
	}

	public static function provideCacheExpiry() {
		yield 'collapsed' => [ 'CategoryTreeFull|mode=pages|depth=0', false, 'CategoryTreeToggle' ];
		yield 'collapsed, parents' => [ 'CategoryTreeFull|mode=parents|depth=0', false, 'CategoryTreeToggle' ];
		yield 'members listed' => [ 'CategoryTreeFull|mode=pages|depth=1', true, 'CategoryTreeMember' ];
		yield 'members listed without the root' =>
			[ 'CategoryTreeFull|mode=pages|depth=0|hideroot=on', true, 'CategoryTreeMember' ];
		yield 'member counts' =>
			[ 'CategoryTreeFull|mode=pages|depth=0|showcount=on', true, 'CategoryTreeToggle' ];
		yield 'empty category' => [ 'CategoryTreeEmpty|mode=pages|depth=0', true, 'CategoryTreeEmptyBullet' ];
		yield 'missing category' => [ 'CategoryTreeMissing|depth=0', false, 'CategoryTreeNotice' ];
	}

	/**
	 * @dataProvider provideCacheExpiry
	 */
	public function testCacheExpiry( string $args, bool $reduced, string $expectedHtml ) {
		$this->overrideConfigValue( 'CategoryTreeDisableCache', 1234 );

		$output = $this->parse( "{{#categorytree:$args}}" );

		$this->assertStringContainsString( $expectedHtml, $output->getContentHolderText() );
		$this->assertSame( $reduced, $output->hasReducedExpiry() );
		if ( $reduced ) {
			$this->assertSame( 1234, $output->getCacheExpiry() );
		}
	}

	/**
	 * @dataProvider provideExistenceDependency
	 */
	public function testExistenceDependency( string $category ) {
		$links = $this->parse( "{{#categorytree:$category|depth=0}}" )
			->getLinkList( ParserOutputLinkTypes::EXISTENCE );

		$this->assertCount( 1, $links );
		$this->assertSame( NS_CATEGORY, $links[0]['link']->getNamespace() );
		$this->assertSame( $category, $links[0]['link']->getDBkey() );
	}

	public static function provideExistenceDependency() {
		yield 'existing category' => [ 'CategoryTreeFull' ];
		yield 'missing category' => [ 'CategoryTreeMissing' ];
	}

	private function parse( string $wikitext ): ParserOutput {
		return $this->getServiceContainer()->getParserFactory()->create()->parse(
			$wikitext,
			Title::makeTitle( NS_MAIN, 'CategoryTreeTest' ),
			ParserOptions::newFromAnon()
		);
	}
}
