<?php
/**
 * eZUpdateSnapshot: a snapshot keeps composer.json and composer.lock, a second take under the same id keeps the
 * first state, restore puts both files back (the current ones kept beside), the lock's versions and their
 * difference, and the paths of composer status.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class SnapshotTest extends PHPUnit\Framework\TestCase
{
    private $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/ezupdate-snap-' . bin2hex( random_bytes( 4 ) );
        mkdir( $this->dir . '/root', 0775, true );
        eZUpdateSnapshot::$directory = $this->dir . '/snapshots';
        $this->write( array( 'vendor/a' => '1.0.0' ) );
    }

    protected function tearDown(): void
    {
        eZUpdateSnapshot::$directory = null;
        exec( 'rm -rf ' . escapeshellarg( $this->dir ) );
    }

    private function write( array $versions )
    {
        file_put_contents( $this->dir . '/root/composer.json', json_encode( array( 'require' => array_map( function ( $v ) { return '^' . $v; }, $versions ) ) ) );
        $packages = array();
        foreach ( $versions as $name => $version )
        {
            $packages[] = array( 'name' => $name, 'version' => $version );
        }
        file_put_contents( $this->dir . '/root/composer.lock', json_encode( array( 'packages' => $packages, 'packages-dev' => array() ) ) );
    }

    public function testTakeAndRestore()
    {
        $meta = eZUpdateSnapshot::take( 'run-0001abcd', 'Install vendor/b', $this->dir . '/root' );
        $this->assertIsArray( $meta );
        $this->assertSame( array( 'vendor/a' => '1.0.0' ), $meta['versions'] );

        $this->write( array( 'vendor/a' => '1.0.0', 'vendor/b' => '2.0.0' ) );
        // a second take under the same id keeps the state before the run
        $again = eZUpdateSnapshot::take( 'run-0001abcd', 'again', $this->dir . '/root' );
        $this->assertSame( 'Install vendor/b', $again['label'] );

        $result = eZUpdateSnapshot::restore( 'run-0001abcd', null, $this->dir . '/root', false );
        $this->assertTrue( $result['restored'] );
        $this->assertSame( array( 'vendor/a' => '1.0.0' ), eZUpdateSnapshot::lockVersions( $this->dir . '/root/composer.lock' ) );
        $kept = glob( $this->dir . '/snapshots/run-0001abcd/before-rollback-*.lock' );
        $this->assertCount( 1, $kept );
        $this->assertArrayHasKey( 'vendor/b', eZUpdateSnapshot::lockVersions( $kept[0] ) );
        $this->assertCount( 1, eZUpdateSnapshot::fetchList() );
    }

    public function testIdsAreChecked()
    {
        $this->assertIsString( eZUpdateSnapshot::take( '../etc', '', $this->dir . '/root' ) );
        $this->assertNull( eZUpdateSnapshot::fetch( 'nope' ) );
        $this->assertFalse( eZUpdateSnapshot::isId( 'a b' ) );
    }

    public function testDiff()
    {
        $diff = eZUpdateSnapshot::diff( array( 'a/a' => '1.0', 'b/b' => '1.0' ), array( 'a/a' => '1.1', 'c/c' => '3.0' ) );
        $this->assertSame( array( 'a/a' => array( '1.0', '1.1' ) ), $diff['changed'] );
        $this->assertSame( array( 'c/c' => '3.0' ), $diff['added'] );
        $this->assertSame( array( 'b/b' => '1.0' ), $diff['removed'] );
    }

    public function testOperations()
    {
        $output = "Lock file operations: 1 install, 1 update, 0 removals\n"
                . "  - Locking \x1b[32mse7enxweb/xne\x1b[39m (v0.3.0.24)\n"
                . "  - Upgrading symfony/yaml (v7.4.0 => v7.4.25)\n"
                . "Package operations: 1 install, 0 updates, 1 removal\n"
                . "  - Installing se7enxweb/xne (v0.3.0.24): Extracting archive\n"
                . "  - Removing acme/old (1.0.0)\n";
        $this->assertSame( array( 'se7enxweb/xne' => 'install', 'symfony/yaml' => 'update', 'acme/old' => 'remove' ),
            eZUpdateSnapshot::parseOperations( $output ) );
    }

    public function testComposerStatusPaths()
    {
        $output = "\x1b[33mYou have changes in the following dependencies:\x1b[0m\n"
                . "/var/www/site/extension/git_manager:\n"
                . "    M classes/git_manager.php\n"
                . "vendor/se7enxweb/expcomponents-base:\n"
                . "    M src/base.php\n"
                . "Use --verbose (-v) to see a list of files\n";
        $this->assertSame( array( '/var/www/site/extension/git_manager', 'vendor/se7enxweb/expcomponents-base' ),
            eZUpdateSnapshot::parseStatus( $output ) );
        $this->assertSame( array(), eZUpdateSnapshot::parseStatus( 'No local changes' ) );
    }
}
