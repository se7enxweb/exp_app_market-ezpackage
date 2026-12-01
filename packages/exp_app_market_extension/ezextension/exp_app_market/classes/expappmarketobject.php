<?php
/**
 * File containing the expAppMarketObject class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_app_market
 */

/**
 * The base of the market's persistent objects: the eZPersistentObject field list of a table is built from
 * expAppMarketSchema::definition(), so the schema has one source.
 */
abstract class expAppMarketObject extends eZPersistentObject
{
    /** @return array eZPersistentObject "fields" of a market table */
    protected static function fieldsOf( $table )
    {
        static $cache = array();
        if ( isset( $cache[$table] ) )
            return $cache[$table];
        $schema = expAppMarketSchema::definition();
        $fields = array();
        foreach ( $schema[$table]['fields'] as $name => $def )
        {
            $integer = in_array( $def['type'], array( 'int', 'auto_increment' ), true );
            $fields[$name] = array(
                'name' => $name,
                'datatype' => $integer ? 'integer' : 'string',
                'default' => $integer ? 0 : ( isset( $def['default'] ) && $def['default'] !== false ? $def['default'] : '' ),
                'required' => false,
            );
        }
        return $cache[$table] = $fields;
    }

    /** @return array the values of the table's fields as a plain hash (never the function attributes, which may call back here) */
    public function toArray()
    {
        $out = array();
        $definition = static::definition();
        foreach ( array_keys( $definition['fields'] ) as $name )
            $out[$name] = $this->attribute( $name );
        return $out;
    }

    /** Runs an SQL statement and throws when the driver reports a failure. */
    public static function exec( $sql )
    {
        $db = eZDB::instance();
        if ( $db->query( $sql ) === false )
            throw new RuntimeException( 'exp_app_market: the query failed: ' . substr( $sql, 0, 160 ) );
    }
    /** @return array the eZPersistentObject definition of a market table for a class (the id is the increment key when there is one) */
    protected static function tableDefinition( $table, $class, array $more = array() )
    {
        $fields = self::fieldsOf( $table );
        $schema = expAppMarketSchema::definition();
        $keys = $schema[$table]['indexes']['PRIMARY']['fields'];
        $def = array( 'fields' => $fields, 'keys' => $keys, 'class_name' => $class, 'name' => $table, 'sort' => array( $keys[0] => 'desc' ) );
        if ( isset( $fields['id'] ) )
            $def['increment_key'] = 'id';
        return $more + $def;
    }

    /** @return static|null */
    public static function fetch( $id )
    {
        return eZPersistentObject::fetchObject( static::definition(), null, array( 'id' => (int) $id ), true );
    }

    /** @return static|null the first row matching the conditions */
    public static function fetchOne( array $conds, array $sorts = null )
    {
        $rows = static::fetchWhere( $conds, $sorts, 0, 1 );
        return $rows ? $rows[0] : null;
    }

    /** @return static[] */
    public static function fetchWhere( array $conds = array(), array $sorts = null, $offset = 0, $limit = 100 )
    {
        return (array) eZPersistentObject::fetchObjectList( static::definition(), null, $conds ?: null, $sorts ?? array( 'id' => 'desc' ),
                                                            array( 'offset' => (int) $offset, 'length' => (int) $limit ), true );
    }

    public static function countWhere( array $conds = array() )
    {
        return (int) eZPersistentObject::count( static::definition(), $conds ?: null );
    }

    /** Stores the row with its modified (and on first store its created) time. */
    public function save()
    {
        $now = expAppMarket::now();
        if ( $this->hasAttribute( 'created' ) && !(int) $this->attribute( 'created' ) )
            $this->setAttribute( 'created', $now );
        if ( $this->hasAttribute( 'modified' ) )
            $this->setAttribute( 'modified', $now );
        $this->store();
        return $this;
    }

    /** @return array a JSON column decoded ('' and invalid JSON: an empty array) */
    public function json( $attribute )
    {
        $data = json_decode( (string) $this->attribute( $attribute ), true );
        return is_array( $data ) ? $data : array();
    }

    public function setJSON( $attribute, $value )
    {
        $this->setAttribute( $attribute, json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
    }
}
