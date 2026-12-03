<?php
/**
 * The schema (every name within Oracle's 30 characters, no reserved words, a primary key per table, the generated
 * files in step with the definition) and the styling rules of the templates and stylesheets (no inline CSS or script,
 * admin rules only .a4-appmarket-* with --a4-* tokens, every front token with a dark value).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

class SchemaAndStylingTest extends PHPUnit\Framework\TestCase
{
    const RESERVED = array( 'level', 'number', 'comment', 'interval', 'lines', 'key', 'mode', 'user', 'date', 'size', 'order', 'group', 'value', 'values',
                            'session', 'uid', 'type_', 'resource', 'access', 'file', 'option', 'rows', 'range', 'desc', 'index', 'limit', 'offset', 'table',
                            // MariaDB and MySQL: 'sensitive' broke CREATE TABLE expmkt_mail on the first live install (2026-12-01)
                            'sensitive', 'accessible', 'condition', 'current_user', 'delayed', 'leave', 'lock', 'match', 'purge', 'read',
                            'release', 'require', 'return', 'signal', 'specific', 'usage', 'write', 'window', 'row', 'rank', 'over' );

    private static function ext()
    {
        return dirname( __DIR__, 2 );
    }

    public function testNamesFitEveryEngine()
    {
        foreach ( expAppMarketSchema::definition() as $table => $def )
        {
            $this->assertLessThanOrEqual( 30, strlen( $table ) );
            $this->assertArrayHasKey( 'PRIMARY', $def['indexes'], "$table has a primary key" );
            foreach ( array_keys( $def['fields'] ) as $field )
            {
                $this->assertLessThanOrEqual( 30, strlen( $field ), "$table.$field" );
                $this->assertNotContains( $field, self::RESERVED, "$table.$field is a reserved word" );
            }
            foreach ( array_keys( $def['indexes'] ) as $index )
                $this->assertLessThanOrEqual( 30, strlen( $index ), "$table index $index" );
        }
        $this->assertCount( 13, expAppMarketSchema::tables() );
    }

    public function testGeneratedFilesMatchTheDefinition()
    {
        $this->assertSame( expAppMarketSchema::dbaText(), file_get_contents( self::ext() . '/share/db_schema.dba' ), 'run install-schema --write-files' );
        $mongo = json_decode( (string) file_get_contents( self::ext() . '/sql/mongodb/schema.json' ), true );
        $this->assertSame( expAppMarketSchema::tables(), array_column( $mongo['collections'], 'name' ) );
        foreach ( array( 'mysql', 'postgresql', 'sqlite', 'oracle' ) as $engine )
        {
            $sql = (string) file_get_contents( self::ext() . "/sql/$engine/schema.sql" );
            foreach ( expAppMarketSchema::tables() as $table )
                $this->assertMatchesRegularExpression( '/CREATE TABLE (IF NOT EXISTS )?"?' . $table . '"? /i', $sql, "$engine has $table" );
            $this->assertFileExists( self::ext() . "/sql/$engine/upgrade.sql" );
        }
    }

    private static function files( $suffix )
    {
        $out = array();
        foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( self::ext() . '/design', FilesystemIterator::SKIP_DOTS ) ) as $file )
            if ( substr( $file->getFilename(), -strlen( $suffix ) ) === $suffix )
                $out[] = $file->getPathname();
        sort( $out );
        return $out;
    }

    public function testTemplatesHaveNoInlineCssOrScript()
    {
        $templates = self::files( '.tpl' );
        $this->assertGreaterThan( 15, count( $templates ) );
        foreach ( $templates as $file )
        {
            $source = preg_replace( '/\{\*.*?\*\}/s', '', (string) file_get_contents( $file ) );
            $name = substr( $file, strlen( self::ext() ) + 1 );
            $this->assertSame( 0, preg_match_all( '/<style\b/i', $source ), "$name has a <style> block" );
            $this->assertSame( 0, preg_match_all( '/(?<![\w.\-])style\s*=\s*["\'{]/i', $source ), "$name has a style attribute" );
            $this->assertSame( 0, preg_match_all( '#<script\b(?![^>]*\bsrc=)[^>]*>\s*\S#i', $source ), "$name has an inline script" );
            $this->assertSame( 0, preg_match_all( '/\son[a-z]+\s*=\s*["\']/i', $source ), "$name has an inline event handler" );
        }
    }

    public function testAdminStylesheetUsesOnlyTokensAndItsPrefix()
    {
        $this->assertStringContainsString( 'BackendCSSFileList[]=modules/appmarket.css', (string) file_get_contents( self::ext() . '/settings/design.ini.append.php' ) );
        $css = preg_replace( '{/\*.*?\*/}s', '', (string) file_get_contents( self::ext() . '/design/standard/stylesheets/modules/appmarket.css' ) );
        preg_match_all( '/([^{}]+)\{([^}]*)\}/', $css, $rules, PREG_SET_ORDER );
        $this->assertNotEmpty( $rules );
        foreach ( $rules as $rule )
        {
            $this->assertMatchesRegularExpression( '/\.a4-appmarket/', $rule[1] );
            $this->assertDoesNotMatchRegularExpression( '/#[0-9a-f]{3,8}\b|rgba?\(|\b\d+px\b/i', $rule[2], trim( $rule[1] ) . ' has a hard-coded value' );
            $this->assertDoesNotMatchRegularExpression( '/--[a-z]/', preg_replace( '/var\(--a4-[a-z0-9-]+\)/', '', $rule[2] ), 'only --a4-* tokens' );
        }
    }

    public function testEveryFrontTokenHasADarkValue()
    {
        $css = (string) file_get_contents( self::ext() . '/design/standard/stylesheets/appmarket-front.css' );
        preg_match( '/^:root \{(.*?)\}/ms', $css, $light );
        preg_match( '/:root\[data-theme="dark"\] \{(.*?)\}/s', $css, $dark );
        preg_match_all( '/(--expmkt-[a-z0-9-]+):\s*#/', $light[1], $colours );
        $this->assertNotEmpty( $colours[1] );
        foreach ( $colours[1] as $token )
        {
            $this->assertStringContainsString( "$token:", $dark[1], "$token has no dark value" );
            $this->assertSame( 2, substr_count( $css, "$token: #" ) - 1, "$token in both dark blocks" );
        }
        $this->assertStringContainsString( '@media (prefers-color-scheme: dark)', $css );
        $rules = preg_replace( '/^:root.*?\}/ms', '', $css );
        $rules = preg_replace( '/@media \(prefers-color-scheme: dark\) \{.*?\}\s*\}/s', '', $rules );
        $this->assertDoesNotMatchRegularExpression( '/#[0-9a-f]{3,8}\b/i', $rules, 'colours only from the tokens' );
    }
}
