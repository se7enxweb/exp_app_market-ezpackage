<?php
/**
 * Bundles (promotion 24): the packages one license of an app opens, its own first, then the bundle's valid, distinct
 * names (never its own twice, never a name Composer would not take).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

class BundleTest extends PHPUnit\Framework\TestCase
{
    public function testLicensedPackagesOfABundle()
    {
        $app = new expAppMarketApp( array( 'package_name' => 'se7enxweb/expmcp',
                                           'bundle' => json_encode( array( 'se7enxweb/xne', 'SE7ENXWEB/XNE', 'se7enxweb/expmcp', 'not a name', ' acme/tool ' ) ) ) );
        $this->assertSame( array( 'se7enxweb/xne', 'acme/tool' ), $app->bundle() );
        $this->assertSame( array( 'se7enxweb/expmcp', 'se7enxweb/xne', 'acme/tool' ), $app->licensedPackages() );
    }

    public function testAnAppWithoutABundleOpensItsOwnPackage()
    {
        $app = new expAppMarketApp( array( 'package_name' => 'se7enxweb/expmcp', 'bundle' => '' ) );
        $this->assertSame( array(), $app->bundle() );
        $this->assertSame( array( 'se7enxweb/expmcp' ), $app->licensedPackages() );
    }
}
