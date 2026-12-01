<?php

namespace Core;

class Validator
{
    public static function integer($value)
    {
        return is_numeric($value) && (int)$value == $value;
    }

    public static function greaterThan(int $value, int $greaterThan): bool
    {
        return $value > $greaterThan;
    }

    public static function caseExists($array, $value)
    {
        return array_key_exists($value, $array);
    }
}
