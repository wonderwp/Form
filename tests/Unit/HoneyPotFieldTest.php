<?php

declare(strict_types=1);

namespace WonderWp\Component\Form\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\DependencyInjection\Container;
use WonderWp\Component\Form\Field\HoneyPotField;
use WonderWp\Component\Form\Form;
use WonderWp\Component\Form\FormValidator;

/**
 * Revised on review (PR #14): a honeypot must look like a legitimate field (no tabindex,
 * autocomplete or aria-hidden that would tell a bot it's a trap) and filling it must not fail
 * validate() (that would tell the bot its guess was wrong). "Filled" is exposed separately, via
 * wasFilled(), so the calling code decides what to do with it.
 */
class HoneyPotFieldTest extends TestCase
{
    public function setUp(): void
    {
        $container = Container::getInstance();
        if (!isset($container['wwp.form.validator'])) {
            $container['wwp.form.validator'] = fn () => new FormValidator();
        }
    }

    public function testWasFilledIsFalseByDefault()
    {
        $field = new HoneyPotField('hp', null);

        $this->assertFalse($field->wasFilled());
    }

    public function testWasFilledIsFalseAfterAnEmptyFill()
    {
        $form  = new Form('f');
        $field = new HoneyPotField('hp', null);
        $form->addField($field);

        $form->fill(['hp' => '']);

        $this->assertFalse($field->wasFilled());
    }

    public function testWasFilledIsTrueAfterABotFillsIt()
    {
        $form  = new Form('f');
        $field = new HoneyPotField('hp', null);
        $form->addField($field);

        $form->fill(['hp' => 'bot']);

        $this->assertTrue($field->wasFilled());
    }

    public function testFillingTheHoneypotDoesNotFailValidation()
    {
        $form  = new Form('f');
        $field = new HoneyPotField('hp', null);
        $form->addField($field);

        $form->fill(['hp' => 'bot']);

        $validator = new FormValidator();
        $validator->setFormInstance($form);
        $errors = $validator->validate(['hp' => 'bot']);

        $this->assertSame([], $errors);
        $this->assertTrue($field->wasFilled());
    }

    public function testNoAttributeRevealsItIsAHoneypot()
    {
        $field        = new HoneyPotField('hp', null);
        $displayRules = $field->getDisplayRules();

        $this->assertArrayNotHasKey('tabindex', $displayRules['inputAttributes']);
        $this->assertArrayNotHasKey('autocomplete', $displayRules['inputAttributes']);
        $this->assertArrayNotHasKey('aria-hidden', $displayRules['wrapAttributes']);
    }
}
