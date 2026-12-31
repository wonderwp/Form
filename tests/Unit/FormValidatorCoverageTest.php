<?php

declare(strict_types=1);

namespace WonderWp\Component\Form\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Respect\Validation\Validator as v;
use WonderWp\Component\DependencyInjection\Container;
use WonderWp\Component\Form\Field\CheckBoxesField;
use WonderWp\Component\Form\Field\DateField;
use WonderWp\Component\Form\Field\HoneyPotField;
use WonderWp\Component\Form\Field\InputField;
use WonderWp\Component\Form\Field\RadioField;
use WonderWp\Component\Form\Field\SelectField;
use WonderWp\Component\Form\Form;
use WonderWp\Component\Form\FormValidator;

/**
 * FORM-002: built-in structure checks (reject out-of-list choices, reject arrays for
 * single-value fields, strictOptions escape hatch). HoneyPotField's own behavior -- it must
 * never fail validation -- is covered here too; see HoneyPotFieldTest for wasFilled() itself.
 */
class FormValidatorCoverageTest extends TestCase
{
    public function setUp(): void
    {
        $container = Container::getInstance();
        if (!isset($container['wwp.form.validator'])) {
            $container['wwp.form.validator'] = fn () => new FormValidator();
        }
    }

    private function validate(\WonderWp\Component\Form\Field\FieldInterface $field, array $data): array
    {
        $form = new Form('f');
        $form->addField($field);
        $validator = new FormValidator();
        $validator->setFormInstance($form);

        return $validator->validate($data);
    }

    public function testSelectRejectsOutOfListChoice()
    {
        $field = new SelectField('s', null);
        $field->setOptions(['a' => 'A', 'b' => 'B']);

        $errors = $this->validate($field, ['s' => 'zzz']);

        $this->assertArrayHasKey('structure', $errors['s']);
    }

    public function testSelectAcceptsAllowedChoice()
    {
        $field = new SelectField('s', null);
        $field->setOptions(['a' => 'A', 'b' => 'B']);

        $this->assertSame([], $this->validate($field, ['s' => 'a']));
    }

    public function testSelectAcceptsOptgroupChoice()
    {
        $field = new SelectField('s', null);
        $field->setOptions(['a' => 'A', 'Group' => ['b' => 'B']]);

        $this->assertSame([], $this->validate($field, ['s' => 'b']));
    }

    public function testMultipleSelectRejectsOutOfListChoice()
    {
        $field = new SelectField('s', null, ['inputAttributes' => ['multiple' => 'multiple']]);
        $field->setOptions(['a' => 'A', 'b' => 'B']);

        $errors = $this->validate($field, ['s' => ['a', 'zzz']]);

        $this->assertArrayHasKey('structure', $errors['s']);
    }

    public function testRadioRejectsOutOfListChoice()
    {
        $field = new RadioField('r', null);
        $field->setOptions(['x' => 'X', 'y' => 'Y']);
        $field->generateRadios();

        $errors = $this->validate($field, ['r' => 'zzz']);

        $this->assertArrayHasKey('structure', $errors['r']);
    }

    public function testCheckBoxesRejectsOutOfListChoice()
    {
        $field = new CheckBoxesField('c', null);
        $field->setOptions(['x' => 'X']);
        $field->generateCheckBoxes();

        $errors = $this->validate($field, ['c' => ['zzz' => 'zzz']]);

        $this->assertArrayHasKey('structure', $errors['c']);
    }

    public function testSingleValueFieldRejectsArray()
    {
        $field = new InputField('n', null);

        $errors = $this->validate($field, ['n' => ['x']]);

        $this->assertArrayHasKey('structure', $errors['n']);
        $this->assertStringContainsString('single value', $errors['n']['structure']);
    }

    public function testDateFieldAcceptsDateTimeValue()
    {
        $field = new DateField('dob', null);

        $this->assertSame([], $this->validate($field, ['dob' => new \DateTimeImmutable('1989-02-09')]));
    }

    public function testNestedHtmlNameIsReadByValidator()
    {
        $field = new InputField('email', null, ['inputAttributes' => ['name' => 'contact[email]']], [v::optional(v::email())]);

        $errors = $this->validate($field, ['contact' => ['email' => 'pas-un-email']]);

        $this->assertArrayHasKey('email', $errors);
    }

    /**
     * Revised after review on PR #14: a filled honeypot must not make validate() fail -- that
     * would tell the bot its guess was wrong, defeating the trick. The field's own wasFilled()
     * is how the caller finds out instead, separately from validation (see HoneyPotFieldTest).
     */
    public function testHoneyPotFilledDoesNotFailValidation()
    {
        $field = new HoneyPotField('hp', null);

        $this->assertSame([], $this->validate($field, ['hp' => 'bot']));
    }

    public function testHoneyPotEmptyOrAbsentIsAccepted()
    {
        $field = new HoneyPotField('hp', null);

        $this->assertSame([], $this->validate($field, ['hp' => '']));

        $field2 = new HoneyPotField('hp', null);
        $this->assertSame([], $this->validate($field2, []));
    }

    public function testStrictOptionsFalseAllowsOutOfListChoice()
    {
        $field = new SelectField('s2', null, ['strictOptions' => false]);
        $field->setOptions(['a' => 'A']);

        $this->assertSame([], $this->validate($field, ['s2' => 'js-added']));
    }
}
