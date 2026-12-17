<?php

declare(strict_types=1);

namespace WonderWp\Component\Form\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Respect\Validation\Validator as v;
use WonderWp\Component\Form\Field\InputField;
use WonderWp\Component\Form\Field\SelectField;
use WonderWp\Component\Form\Form;
use WonderWp\Component\Form\FormValidator;
use WonderWp\Component\Form\FormView;

/**
 * FORM-003: attributes, options and error messages are escaped.
 */
class FormViewAttributesTest extends TestCase
{
    public function testAttributeValueIsEscaped()
    {
        $form = new Form('f');
        $form->addField(new InputField('ph', null, ['inputAttributes' => ['placeholder' => 'x" onfocus="y']]));

        $markup = (new FormView(new FormValidator(), $form))->fieldStart('ph');

        $this->assertStringContainsString('placeholder="x&quot; onfocus=&quot;y"', $markup);
    }

    public function testOptionValueAndLabelAreEscaped()
    {
        $field = new SelectField('s', null);
        $field->setOptions(['k"><b>' => '<b>L</b>']);

        $form = new Form('f');
        $form->addField($field);

        $markup = (new FormView(new FormValidator(), $form))->fieldBetween($field);

        $this->assertStringContainsString('value="k&quot;&gt;&lt;b&gt;"', $markup);
        $this->assertStringContainsString('&lt;b&gt;L&lt;/b&gt;', $markup);
    }

    public function testErrorMessageIsEscapedAndNotReTemplated()
    {
        $field = new InputField('f', null, [], [v::call('trim', v::email())]);

        $form = new Form('f');
        $form->addField($field);

        $validator = new FormValidator();
        $validator->setFormInstance($form);
        $validator->validate(['f' => '<b>{{name}}</b>']);

        $markup = (new FormView($validator, $form))->fieldError('f');

        $this->assertStringNotContainsString('<b>', $markup);
        $this->assertSame(1, substr_count($markup, '{{name}}'));
    }

    public function testFormStartActionAttributeIsEscaped()
    {
        $form = new Form('f');

        $markup = (new FormView(new FormValidator(), $form))->formStart(['action' => '/x" onsubmit="y']);

        $this->assertDoesNotMatchRegularExpression('/onsubmit="[^"]*"[^"]* onsubmit=/', $markup);
        $this->assertStringContainsString('action="/x&quot; onsubmit=&quot;y"', $markup);
        $this->assertStringNotContainsString('onsubmit="y"', $markup);
    }
}
