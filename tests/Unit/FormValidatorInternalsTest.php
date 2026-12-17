<?php

declare(strict_types=1);

namespace WonderWp\Component\Form\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Respect\Validation\Validator as v;
use WonderWp\Component\Form\Field\InputField;
use WonderWp\Component\Form\Field\SelectField;
use WonderWp\Component\Form\FormValidator;

/**
 * Review (PR #14): FormValidator::validateField()/resolveRules()/checkRule()/
 * shouldCheckOptions()/checkOptionsChoice() were extracted from validateGroupOfFields() and
 * checkStructure() specifically to be testable on their own. These tests call each one directly
 * through reflection, with no Form/full validate() round trip, to exercise that in isolation.
 */
class FormValidatorInternalsTest extends TestCase
{
    private function call(string $method, array $args)
    {
        $reflection = new \ReflectionMethod(FormValidator::class, $method);

        return $reflection->invoke(new FormValidator(), ...$args);
    }

    public function testValidateFieldReturnsOneMessagePerFailedRule()
    {
        $field = new InputField('name', null, [], [v::notEmpty()->length(2, 50)]);

        $errors = $this->call('validateField', [$field, [], 'default']);

        $this->assertSame(['notEmpty', 'length'], array_keys($errors));
    }

    public function testValidateFieldReturnsNoErrorWhenEverythingPasses()
    {
        $field = new InputField('name', null, [], [v::notEmpty()]);

        $errors = $this->call('validateField', [$field, ['name' => 'Ada'], 'default']);

        $this->assertSame([], $errors);
    }

    public function testResolveRulesSplitsACompositeValidatorIntoItsOwnRules()
    {
        $validator = v::notEmpty()->length(2, 50);

        $rules = $this->call('resolveRules', [$validator, 'Name']);

        $this->assertCount(2, $rules);
        $this->assertSame('Name', $validator->getName());
    }

    public function testResolveRulesKeepsABareRuleAsItsOwnSingleRule()
    {
        $rule = new \Respect\Validation\Rules\NotEmpty();

        $rules = $this->call('resolveRules', [$rule, 'Name']);

        $this->assertSame([$rule], $rules);
    }

    public function testResolveRulesRespectsANameAlreadySetExplicitly()
    {
        $validator = v::notEmpty();
        $validator->setName('Custom name');

        $this->call('resolveRules', [$validator, 'Would overwrite it']);

        $this->assertSame('Custom name', $validator->getName());
    }

    public function testCheckRulePassesReturnsNull()
    {
        $field = new InputField('name', null);

        $result = $this->call('checkRule', [v::notEmpty(), 'Ada', 'default', $field]);

        $this->assertNull($result);
    }

    public function testCheckRuleFailingReturnsTheRuleKeyAndMessage()
    {
        $field = new InputField('name', null);

        [$key, $message] = $this->call('checkRule', [v::notEmpty(), '', 'default', $field]);

        $this->assertSame('notEmpty', $key);
        $this->assertIsString($message);
        $this->assertNotSame('', $message);
    }

    public function testShouldCheckOptionsIsFalseForAPlainField()
    {
        $field = new InputField('name', null);

        $this->assertFalse($this->call('shouldCheckOptions', [$field, []]));
    }

    public function testShouldCheckOptionsIsFalseWhenStrictOptionsIsOff()
    {
        $field = new SelectField('s', null, ['strictOptions' => false]);
        $field->setOptions(['a' => 'A']);

        $this->assertFalse($this->call('shouldCheckOptions', [$field, ['strictOptions' => false]]));
    }

    public function testShouldCheckOptionsIsTrueForAnOptionsFieldWithOptions()
    {
        $field = new SelectField('s', null);
        $field->setOptions(['a' => 'A']);

        $this->assertTrue($this->call('shouldCheckOptions', [$field, []]));
    }

    public function testCheckOptionsChoiceRejectsAValueOutsideTheOptions()
    {
        $field = new SelectField('s', null);
        $field->setOptions(['a' => 'A', 'b' => 'B']);

        $message = $this->call('checkOptionsChoice', [$field, 'js-added', false, false, 'default']);

        $this->assertIsString($message);
    }

    public function testCheckOptionsChoiceAcceptsAValueInsideTheOptions()
    {
        $field = new SelectField('s', null);
        $field->setOptions(['a' => 'A', 'b' => 'B']);

        $message = $this->call('checkOptionsChoice', [$field, 'a', false, false, 'default']);

        $this->assertNull($message);
    }
}
