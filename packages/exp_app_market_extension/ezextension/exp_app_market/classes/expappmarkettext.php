<?php
/**
 * File containing the expAppMarketText class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * The long text of an app page, written by the seller in a small, safe part of Markdown and shown as HTML: paragraphs
 * (blank lines between them), lists ("- " or "* ", a following indented line continues the item), headings ("## " and
 * "### ", shown one level below the page's own), **bold** and `code`. Everything is escaped first; no HTML, link or
 * image of the text ever reaches the page.
 */
class expAppMarketText
{
    /** @return string HTML of a text ('' for an empty text) */
    public static function html( $text )
    {
        $text = str_replace( array( "\r\n", "\r" ), "\n", trim( (string) $text ) );
        if ( $text === '' )
            return '';
        $out = array();
        foreach ( preg_split( "/\n\s*\n/", $text ) as $block )
        {
            $lines = explode( "\n", rtrim( $block ) );
            if ( preg_match( '/^(#{2,3})\s+(.+)$/', $lines[0], $m ) && count( $lines ) === 1 )
            {
                $level = strlen( $m[1] ) + 1;
                $out[] = "<h$level>" . self::inline( $m[2] ) . "</h$level>";
                continue;
            }
            if ( preg_match( '/^\s*[-*]\s+/', $lines[0] ) )
            {
                $items = array();
                foreach ( $lines as $line )
                {
                    if ( preg_match( '/^\s*[-*]\s+(.*)$/', $line, $m ) )
                        $items[] = $m[1];
                    elseif ( $items )
                        $items[count( $items ) - 1] .= ' ' . trim( $line );
                }
                $out[] = '<ul>' . implode( '', array_map( function ( $item ) { return '<li>' . expAppMarketText::inline( $item ) . '</li>'; }, $items ) ) . '</ul>';
                continue;
            }
            $out[] = '<p>' . self::inline( implode( ' ', array_map( 'trim', $lines ) ) ) . '</p>';
        }
        return implode( "\n", $out );
    }

    /** @return string one line: escaped, then **bold** and `code` */
    public static function inline( $text )
    {
        $html = htmlspecialchars( (string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
        $html = preg_replace( '/`([^`]+)`/', '<code>$1</code>', $html );
        return preg_replace( '/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $html );
    }
}
