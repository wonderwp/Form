<?php

declare(strict_types=1);

namespace WonderWp\Component\Form\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Respect\Validation\Validator as v;
use WonderWp\Component\Form\Field\InputField;
use WonderWp\Component\Form\Form;
use WonderWp\Component\Form\FormValidator;

/**
 * D3: a field with several failing rules keeps one message per rule, keyed by the rule's
 * own name instead of the field's label.
 */
class D3MultipleErrorsTest extends TestCase
{
    public function testEachFailingRuleKeepsItsOwnMessage()
    {
        $field = new InputField('msg', null, [], [v::notEmpty(), v::length(3, 5)]);
        $form  = new Form('f');
        $form->addField($field);

        $validator = new FormValidator();
        $validator->setFormInstance($form);
        $errors = $validator->validate(['msg' => '']);

        $this->assertArrayHasKey('notEmpty', $errors['msg']);
        $this->assertArrayHasKey('length', $errors['msg']);
    }

    public function testTwoRulesInOneComposedValidatorBothKeepTheirMessage()
    {
        $field = new InputField('mail', null, [], [v::email()->length(20, 30)]);
        $form  = new Form('f');
        $form->addField($field);

        $validator = new FormValidator();
        $validator->setFormInstance($form);
        $errors = $validator->validate(['mail' => 'ab']);

        $this->assertArrayHasKey('email', $errors['mail']);
        $this->assertArrayHasKey('length', $errors['mail']);
    }

    public function testDeveloperSetNameIsRespectedInsteadOfOverwritten()
    {
        $rule = v::notEmpty()->setName('Custom');

        $field = new InputField('x', null, [], [$rule]);
        $form  = new Form('f');
        $form->addField($field);

        $validator = new FormValidator();
        $validator->setFormInstance($form);
        $validator->validate(['x' => '']);

        $this->assertSame('Custom', $rule->getName());
    }

    public function testBareRuleNotWrappedInAValidatorIsAccepted()
    {
        $field = new InputField('y', null, [], [new \Respect\Validation\Rules\NotEmpty()]);
        $form  = new Form('f');
        $form->addField($field);

        $validator = new FormValidator();
        $validator->setFormInstance($form);
        $errors = $validator->validate(['y' => '']);

        $this->assertArrayHasKey('notEmpty', $errors['y']);
    }
}
