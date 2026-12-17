<?php

declare(strict_types=1);

namespace WonderWp\Component\Form\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\DependencyInjection\Container;
use WonderWp\Component\Form\Field\CheckBoxesField;
use WonderWp\Component\Form\Field\CheckBoxField;
use WonderWp\Component\Form\Field\InputField;
use WonderWp\Component\Form\Field\RadioField;
use WonderWp\Component\Form\Form;
use WonderWp\Component\Form\FormValidator;

/**
 * D4: fill() replaces instead of merging (so a checkbox can be unchecked and an absent field
 * becomes empty), fills radio/checkbox groups, and reads nested HTML names exactly like
 * FormValidator::validate() does.
 */
class D4FillAndValidateTest extends TestCase
{
    public function setUp(): void
    {
        $container = Container::getInstance();
        if (!isset($container['wwp.form.validator'])) {
            $container['wwp.form.validator'] = fn () => new FormValidator();
        }
    }

    public function testDefaultCheckedCheckboxIsUncheckedByAnEmptyFill()
    {
        $field = new CheckBoxField('agree', 1);
        $form  = new Form('f');
        $form->addField($field);

        $form->fill([]);

        $this->assertNull($field->getValue());
    }

    public function testRadioGroupRefilledWithADifferentChoiceShowsTheNewChoice()
    {
        $field = new RadioField('size', 's');
        $field->setOptions(['s' => 'S', 'm' => 'M']);
        $field->generateRadios();

        $form = new Form('f');
        $form->addField($field);
        $form->fill(['size' => 'm']);

        $checked = [];
        foreach ($field->getGroup() as $subField) {
            $displayRules = $subField->getDisplayRules();
            if (array_key_exists('checked', $displayRules['inputAttributes'])) {
                $checked[] = $displayRules['inputAttributes']['value'];
            }
        }

        $this->assertSame(['m'], $checked);
    }

    public function testCheckBoxesGroupRefilledWithADifferentChoiceShowsTheNewChoice()
    {
        $field = new CheckBoxesField('colors', ['blue' => 'blue']);
        $field->setOptions(['blue' => 'Blue', 'red' => 'Red']);
        $field->generateCheckBoxes();

        $form = new Form('f');
        $form->addField($field);
        $form->fill(['colors' => ['red' => 'red']]);

        $this->assertSame(['red' => 'red'], $field->getValue());
    }

    public function testFieldAbsentFromPartialSubmitBecomesEmpty()
    {
        $field = new InputField('q', 'old-value');
        $form  = new Form('f');
        $form->addField($field);

        $form->fill([]);

        $this->assertNull($field->getValue());
    }

    public function testNestedHtmlNameIsReadIdenticallyByFillAndValidate()
    {
        $field = new InputField('email', null, ['inputAttributes' => ['name' => 'contact[email]']]);
        $form  = new Form('f');
        $form->addField($field);

        $data = ['contact' => ['email' => 'a@b.com']];
        $form->fill($data);

        $this->assertSame('a@b.com', $field->getValue());

        $validator = new FormValidator();
        $validator->setFormInstance($form);
        $validator->validate($data);

        // No "structure"/notEmpty-style error: the validator read the same value fill() did.
        $this->assertSame([], $form->getErrors());
    }
}
