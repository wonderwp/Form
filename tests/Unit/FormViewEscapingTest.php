<?php

declare(strict_types=1);

namespace WonderWp\Component\Form\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\Form\Field\CheckBoxesField;
use WonderWp\Component\Form\Field\InputField;
use WonderWp\Component\Form\Field\PasswordField;
use WonderWp\Component\Form\Field\TextAreaField;
use WonderWp\Component\Form\Form;
use WonderWp\Component\Form\FormValidator;
use WonderWp\Component\Form\FormView;
use WonderWp\Component\Form\FormViewReadOnly;

/**
 * FORM-001 / FORM-005: the view escapes rendered values by default.
 */
class FormViewEscapingTest extends TestCase
{
    private function makeView(Form $form): FormView
    {
        return new FormView(new FormValidator(), $form);
    }

    public function testFilledInputValueIsEscaped()
    {
        $form = new Form('f');
        $form->addField(new InputField('nom', null));
        $form->fill(['nom' => '"><img src=x onerror=alert(1)>']);

        $markup = $this->makeView($form)->renderField('nom');

        $this->assertStringContainsString('value="&quot;&gt;&lt;img', $markup);
        $this->assertStringNotContainsString('<img', $markup);
    }

    public function testTextAreaValueIsEscapedAndNotClosedEarly()
    {
        $form = new Form('f');
        $form->addField(new TextAreaField('msg', null));
        $form->fill(['msg' => '</textarea><script>alert(1)</script>']);

        $markup = $this->makeView($form)->renderField('msg');

        $this->assertSame(1, substr_count($markup, '</textarea>'));
        $this->assertStringContainsString('&lt;script&gt;', $markup);
    }

    public function testArrayValueDoesNotLeakRawHtml()
    {
        $form = new Form('f');
        $form->addField(new InputField('n', null));
        $form->fill(['n' => ['"><img src=x onerror=alert(1)>']]);

        $markup = $this->makeView($form)->renderField('n');

        $this->assertStringNotContainsString('<img', $markup);
    }

    public function testArrayValueWithStringKeyDoesNotLeakRawHtml()
    {
        $form = new Form('f');
        $form->addField(new InputField('n', null));
        $form->fill(['n' => ['"><img src=x onerror=alert(1)>' => '1']]);

        $markup = $this->makeView($form)->renderField('n');

        $this->assertStringNotContainsString('<img', $markup);
    }

    public function testReadOnlyViewEscapesValue()
    {
        $form = new Form('f');
        $form->addField(new InputField('nom', null));
        $form->fill(['nom' => '"><img src=x onerror=alert(1)>']);

        $markup = (new FormViewReadOnly())->fieldBetween($form->getField('nom'));

        $this->assertStringNotContainsString('<img', $markup);
        $this->assertStringContainsString('&lt;img', $markup);
    }

    public function testReadOnlyViewRendersCheckBoxesGroupWithoutTypeError()
    {
        $field = new CheckBoxesField('choices', null, [], []);
        $field->setOptions(['a' => 'A', 'b' => 'B']);
        $field->generateCheckBoxes();
        $field->setValue(['a' => 'a']);

        $markup = (new FormViewReadOnly())->fieldBetween($field);

        $this->assertStringContainsString('A', $markup);
    }

    public function testPasswordIsNeverReRendered()
    {
        $form = new Form('f');
        $form->addField(new PasswordField('pwd', null));
        $form->fill(['pwd' => 'S3cret!']);

        $markup = $this->makeView($form)->renderField('pwd');

        $this->assertStringContainsString('value=""', $markup);
        $this->assertStringNotContainsString('S3cret!', $markup);
    }

    public function testPasswordIsNeverInJsonExport()
    {
        $form = new Form('f');
        $form->addField(new PasswordField('pwd', null));
        $form->fill(['pwd' => 'S3cret!']);

        $json = json_encode($form);

        $this->assertStringNotContainsString('S3cret!', $json);
    }
}
