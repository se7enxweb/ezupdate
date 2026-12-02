<?php
/**
 * The search asks packagist.org for both names of the extension type, exponential-extension and the original
 * ezpublish-legacy-extension, when either is chosen, and for any other type alone.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

require_once dirname( __DIR__, 2 ) . '/classes/ezupdatepackagist.php';

class ExtensionTypesTest extends PHPUnit\Framework\TestCase
{
    public function testEitherExtensionTypeAsksForBoth()
    {
        $both = array( 'exponential-extension', 'ezpublish-legacy-extension' );
        $this->assertSame( $both, eZUpdatePackagist::typesToAsk( 'exponential-extension' ) );
        $this->assertSame( $both, eZUpdatePackagist::typesToAsk( 'ezpublish-legacy-extension' ) );
    }

    public function testOtherTypesAreAskedAlone()
    {
        $this->assertSame( array( 'library' ), eZUpdatePackagist::typesToAsk( 'library' ) );
        $this->assertSame( array( '' ), eZUpdatePackagist::typesToAsk( '' ) );
    }
}
