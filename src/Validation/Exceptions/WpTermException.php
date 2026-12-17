<?php

namespace WonderWp\Component\Form\Validation\Exceptions;

use Respect\Validation\Exceptions\ValidationException;

class WpTermException extends ValidationException
{
    // Not static: Respect\Validation 2.x's own ValidationException declares $defaultTemplates
    // as an instance property, and PHP fatals with "Cannot redeclare non static property as
    // static" if a subclass redeclares it static. This was one of the two crashes WpTerm had
    // (the other was in the WpTerm rule itself). WpNonceException, which already works, is not
    // static either -- this just brings WpTermException in line with it.
    public $defaultTemplates = [
        self::MODE_DEFAULT  => [
            self::STANDARD => '{{name}} is not valid',
        ],
        self::MODE_NEGATIVE => [
            self::STANDARD => '{{name}} is not valid',
        ],
    ];
}
