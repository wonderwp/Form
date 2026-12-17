<?php

declare(strict_types=1);

namespace WonderWp\Component\Form\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\Form\Field\NonceField;
use WonderWp\Component\Form\Form;
use WonderWp\Component\Form\FormValidator;

/**
 * FORM-004: freezes the current, correct NonceField behavior before any other correction touches it.
 */
class NonceFieldTest extends TestCase
{
    private function makeForm(string $action): array
    {
        $field = new NonceField($action);
        $form  = new Form('f');
        $form->addField($field);
        $validator = new FormValidator();
        $validator->setFormInstance($form);

        return [$field, $form, $validator];
    }

    public function testValidNonceProducesNoError()
    {
        [, , $validator] = $this->makeForm('probe_nonce');

        $errors = $validator->validate(['probe_nonce' => 'n-probe_nonce']);

        $this->assertSame([], $errors);
    }

    public function testInvalidNonceIsRejectedUnderFieldKey()
    {
        [, , $validator] = $this->makeForm('probe_nonce');

        $errors = $validator->validate(['probe_nonce' => 'not-the-right-nonce']);

        $this->assertArrayHasKey('probe_nonce', $errors);
    }

    public function testAbsentNonceIsRejected()
    {
        [, , $validator] = $this->makeForm('probe_nonce');

        $errors = $validator->validate([]);

        $this->assertArrayHasKey('probe_nonce', $errors);
    }

    public function testNonceForAnotherActionIsRejected()
    {
        [, , $validator] = $this->makeForm('probe_nonce');

        $errors = $validator->validate(['probe_nonce' => 'n-other_action']);

        $this->assertArrayHasKey('probe_nonce', $errors);
    }

    public function testArrayNonceIsRejected()
    {
        [, , $validator] = $this->makeForm('probe_nonce');

        $errors = $validator->validate(['probe_nonce' => ['x']]);

        $this->assertArrayHasKey('probe_nonce', $errors);
    }

    public function testRuleNameStaysTheActionAcrossRepeatedValidation()
    {
        [, , $validator] = $this->makeForm('probe_nonce');

        $validator->validate(['probe_nonce' => 'n-probe_nonce']);
        $validator->validate(['probe_nonce' => 'bad']);

        $field = $validator->getFormInstance()->getField('probe_nonce');
        $rule  = $field->getValidationRules()[0];

        $this->assertSame('probe_nonce', $rule->getRules()[0]->getName());
    }
}
