<?php

declare(strict_types=1);

namespace WonderWp\Component\Form\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Respect\Validation\Validator as v;
use WonderWp\Component\Form\Field\InputField;
use WonderWp\Component\Form\Form;
use WonderWp\Component\Form\FormValidator;
use WonderWp\Component\Form\FormView;
use WonderWp\Component\Form\Validation\Rules\WpTerm;

/**
 * D2: v::regex() no longer fatals when the view reads its pattern, and v::wpTerm() is
 * compatible with the Respect\Validation 2.x contract.
 */
class D2RegexWpTermTest extends TestCase
{
    public function testRegexFieldRendersPatternAttribute()
    {
        $field = new InputField('zip', null, [], [v::regex('/^[0-9]{5}$/')]);
        $form  = new Form('f');
        $form->addField($field);

        $markup = (new FormView(new FormValidator(), $form))->fieldStart('zip');

        $this->assertStringContainsString('pattern="^[0-9]{5}$"', $markup);
    }

    public function testRegexWithModifiersProducesNoPatternAttribute()
    {
        $field = new InputField('code', null, [], [v::regex('#^[a-z]+$#i')]);
        $form  = new Form('f');
        $form->addField($field);

        $markup = (new FormView(new FormValidator(), $form))->fieldStart('code');

        $this->assertStringNotContainsString('pattern=', $markup);
    }

    public function testWpTermValidateDoesNotFatal()
    {
        $rule = new WpTerm();

        $this->assertIsBool($rule->validate(1));
    }

    public function testWpTermValidateAcceptsNull()
    {
        $rule = new WpTerm();

        $this->assertTrue($rule->validate(null));
    }
}
