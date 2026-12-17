<?php

namespace WonderWp\Component\Form;

/**
 * Reads a submitted value by the field's HTML input name ("contact[email]", "tags[]"),
 * the same way PHP nests form data under $_POST/$_GET for a bracketed name. Shared by
 * Form::fill() and FormValidator::validate() so both read the exact same value for a field.
 */
class FieldDataLocator
{
    /**
     * @param string $htmlName
     * @param mixed  $data
     * @param bool   $multiple whether a missing value should default to [] instead of null
     *
     * @return mixed
     */
    public static function extract($htmlName, $data, $multiple = false)
    {
        $name = str_replace(']', '', $htmlName);
        $path = array_values(array_filter(explode('[', $name), 'strlen'));

        $value = $data;
        foreach ($path as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $multiple ? [] : null;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}
