<?php
/**
 * File containing the ezDemoUnknownContentTypeTest class
 *
 * @copyright Copyright (C) 1998 - 2027 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/autoloads/eztagcloud.php';

/**
 * The tag cloud is asked for a content type that the installation does not have: nothing is found, and no statement
 * fails. PostgreSQL refuses an empty text as the id of a content type, where MySQL and SQLite find nothing.
 *
 * Runs with the test tools of the kernel, from the directory of the installation:
 * php tests/runtests.php --dsn postgresql://user@host/database --db-per-test extension/ezdemo/tests
 */
class ezDemoUnknownContentTypeTest extends ezpDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // A failed statement is an exception that the test shows; in a transaction the kernel would end the run
        eZDB::instance()->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        expDegradedRender::reset();
    }

    public function testTheTagCloudOfAnUnknownContentTypeIsEmpty()
    {
        $this->assertFalse( eZContentClass::classIDByIdentifier( 'no_such_type' ) );
        $db = eZDB::instance();
        $db->begin();
        $this->tagCloud( array( 'class_identifier' => 'no_such_type' ) );
        $this->assertNoFailedStatement();
        $this->assertTrue( (bool)$db->commit() );
    }

    public function testTheTagCloudOfAContentType()
    {
        $class = new ezpClass( 'Tagged', 'tagged', '<title>' );
        $class->add( 'Title', 'title' );
        $class->add( 'Tags', 'tags', 'ezkeyword' );
        $class->store();
        $object = new ezpObject( 'tagged', 2 );
        $object->title = 'With a keyword';
        $object->tags = 'lighthouse';
        $object->publish();

        $this->assertSame( array( 'lighthouse' ), $this->tagCloud( array( 'class_identifier' => 'tagged' ) ) );
        $this->assertSame( array(), $this->tagCloud( array( 'class_identifier' => 'folder' ) ) );
        $this->assertNoFailedStatement();
    }

    /** @return string[] the keywords the operator hands to its template */
    private function tagCloud( array $parameters )
    {
        $tpl = eZTemplate::factory();
        $namespace = '';
        $value = null;
        $named = array( 'params' => $parameters );
        $operator = new eZTagCloud();
        $operator->modify( $tpl, 'eztagcloud', array(), $namespace, $namespace, $value, $named );
        return array_map( 'strval', array_column( $tpl->variable( 'tag_cloud' ), 'tag' ) );
    }

    /**
     * On PostgreSQL a failed statement makes every later one of the same transaction fail. The kernel also keeps what
     * a page shows after one out of the caches, and counts them.
     */
    private function assertNoFailedStatement()
    {
        $this->assertSame( array(), expDegradedRender::reasons(), 'failed statements' );
        $rows = eZDB::instance()->arrayQuery( 'SELECT count(*) AS count FROM ezcontentclass' );
        $this->assertIsArray( $rows, 'the next statement fails too' );
        $this->assertGreaterThan( 0, (int)$rows[0]['count'] );
    }
}
