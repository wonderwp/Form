<?php

namespace WonderWp\Component\Form;

use Respect\Validation\Exceptions\ValidationException;
use Respect\Validation\Rules\AbstractComposite;
use Respect\Validation\Rules\AbstractWrapper;
use Respect\Validation\Rules\Not;
use Respect\Validation\Validatable;
use WonderWp\Component\Form\Field\CheckBoxesField;
use WonderWp\Component\Form\Field\FieldInterface;
use WonderWp\Component\Form\Field\OptionsFieldInterface;

class FormValidator implements FormValidatorInterface
{
    /** @var FormInterface */
    protected $formInstance;

    /** @inheritdoc */
    public function validate(array $data, $translationDomain = 'default')
    {

        $errors = [];

        //Validate flat fields
        $errors = array_merge($errors, $this->validateGroupOfFields($this->formInstance->getFields(), $data, $translationDomain));

        //Validate fields within groups
        $groups = $this->formInstance->getGroups();
        if (!empty($groups)) {
            foreach ($groups as $group) {
                $errors = array_merge($errors, $this->validateGroupOfFields($group->getFields(), $data, $translationDomain));
            }
        }

        $this->formInstance->setErrors($errors);

        return $errors;
    }

    /**
     * @param FieldInterface[] $fields
     * @param array $data
     * @param string $translationDomain
     * @return array
     */
    protected function validateGroupOfFields(array $fields, array $data, $translationDomain = 'default')
    {
        $errors = [];
        if (!empty($fields)) {
            foreach ($fields as $field) {
                $fieldErrors  = [];
                $displayRules = $field->getDisplayRules();
                $htmlName     = (string) ($displayRules['inputAttributes']['name'] ?? $field->getName());
                $isMultiple   = $field instanceof CheckBoxesField || !empty($displayRules['inputAttributes']['multiple']);
                $fieldData    = FieldDataLocator::extract($htmlName, $data, $isMultiple);

                $label = $displayRules['label'] ?? null;
                $name  = is_string($label) && $label !== '' ? wp_strip_all_tags($label) : $field->getName();

                // Built-in checks, before the developer's rules: shape of the value and allowed options.
                $structureError = $this->checkStructure($field, $fieldData, $translationDomain);
                if ($structureError !== null) {
                    $fieldErrors['structure'] = $structureError;
                }

                $validationRules = $field->getValidationRules();

                foreach ($validationRules as $validator) {
                    // Respect a name the developer already set explicitly; only fall back to the
                    // field's own label/name, instead of always overwriting it (D3).
                    if ($validator->getName() === null) {
                        $validator->setName($name);
                    }

                    // Accept any Validatable, not just a composite with getRules() (a bare rule works too).
                    $rules = $validator instanceof AbstractComposite ? $validator->getRules() : [$validator];

                    foreach ($rules as $rule) {
                        try {
                            $rule->assert($fieldData);
                        } catch (ValidationException $exception) {
                            $exception = apply_filters('wwp.formvalidator.exception.triggered', $exception, $this->formInstance, $field, $fieldData);
                            // Translate the final rendered message as a whole: never re-parse it as a
                            // template (FORM-003) -- it may itself contain the submitted value.
                            $errorMsg = __($exception->getMessage(), $translationDomain);
                            $key      = $this->getRuleErrorKey($rule);
                            $fieldErrors[$key] = $errorMsg;
                        }
                    }
                }

                if (!empty($fieldErrors)) {
                    $field->setErrors($fieldErrors);
                    $errors[$field->getName()] = $fieldErrors;
                }
            }
        }
        return $errors;
    }

    /**
     * A single-value field only accepts a scalar. A field with options only accepts its option
     * keys, unless the field opts out with the display rule 'strictOptions' => false (options
     * filled in JS). Emptiness is left to NotEmpty.
     *
     * @param mixed $value
     */
    protected function checkStructure(FieldInterface $field, $value, $translationDomain): ?string
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }

        $displayRules = $field->getDisplayRules();
        $isCheckboxes = $field instanceof CheckBoxesField; // value: [optionKey => optionKey]
        $isMultiple    = $isCheckboxes || !empty($displayRules['inputAttributes']['multiple']);

        if (!$isMultiple && !is_scalar($value)) {
            return __('This field expects a single value.', $translationDomain);
        }
        if ($isMultiple && !is_array($value)) {
            $value = [$value];
        }

        if ($field instanceof OptionsFieldInterface && ($displayRules['strictOptions'] ?? true) && $field->getOptions() !== []) {
            $allowed   = array_map('strval', $this->flattenOptionKeys($field->getOptions()));
            $submitted = $isCheckboxes ? array_keys($value) : ($isMultiple ? array_values($value) : [$value]);
            foreach ($submitted as $choice) {
                if (!is_scalar($choice) || !in_array((string) $choice, $allowed, true)) {
                    return __('This value is not one of the available choices.', $translationDomain);
                }
            }
        }

        return null;
    }

    /** Option keys, optgroups included (['Group' => ['a' => 'A']] gives 'a'). */
    protected function flattenOptionKeys(array $options): array
    {
        $keys = [];
        foreach ($options as $key => $label) {
            $keys = is_array($label) ? array_merge($keys, $this->flattenOptionKeys($label)) : array_merge($keys, [$key]);
        }

        return $keys;
    }

    /**
     * The error-array key for a rule that just failed: the failed rule's own name (e.g.
     * "notEmpty", "email", "structure"), unwrapped through Not/Optional/a single-rule chain so
     * the key names the rule that actually matters instead of its wrapper.
     */
    protected function getRuleErrorKey(Validatable $rule): string
    {
        $rule = $this->unwrapRuleForKey($rule);

        return lcfirst((new \ReflectionClass($rule))->getShortName());
    }

    protected function unwrapRuleForKey(Validatable $rule): Validatable
    {
        if ($rule instanceof Not) {
            return $this->unwrapRuleForKey($rule->getNegatedRule());
        }

        if ($rule instanceof AbstractWrapper) {
            $inner = $this->unwrapValidatable($rule);
            if ($inner !== null) {
                return $this->unwrapRuleForKey($inner);
            }
        }

        if ($rule instanceof AbstractComposite) {
            $children = $rule->getRules();
            if (count($children) === 1) {
                return $this->unwrapRuleForKey(current($children));
            }
        }

        return $rule;
    }

    /** @inheritdoc */
    public static function hasRule(array $validationRules, $ruleName)
    {
        return static::getRule($validationRules, $ruleName) !== null;
    }

    /** @inheritdoc */
    public static function getRule(array $validationRules, $ruleName)
    {
        foreach ($validationRules as $rule) {
            $reflection = new \ReflectionClass($rule);

            if ($ruleName === $reflection->getShortName() || $ruleName === $reflection->getName()) {
                return $rule;
            }

            if ($rule instanceof AbstractComposite) {
                if (null !== $found = static::getRule($rule->getRules(), $ruleName)) {
                    return $found;
                }
            }

            if ($rule instanceof Not) {
                if (null !== $found = static::getRule([$rule->getNegatedRule()], $ruleName)) {
                    return $found;
                }
            }

            if ($rule instanceof AbstractWrapper) {
                $wrapped = static::unwrapValidatable($rule);
                if ($wrapped !== null && null !== $found = static::getRule([$wrapped], $ruleName)) {
                    return $found;
                }
            }
        }

        return null;
    }

    /**
     * AbstractWrapper (Optional, Not's ancestor chain in some versions...) keeps the rule it
     * wraps in a private property with no getter: read it through reflection.
     */
    protected static function unwrapValidatable(AbstractWrapper $wrapper): ?Validatable
    {
        try {
            $property = new \ReflectionProperty(AbstractWrapper::class, 'validatable');

            return $property->getValue($wrapper);
        } catch (\ReflectionException $e) {
            return null;
        }
    }

    /**
     * @param FormInterface $form
     *
     * @return static
     */
    public function setFormInstance(FormInterface $form)
    {
        $this->formInstance = $form;

        return $this;
    }

    /**
     * @return FormInterface
     */
    public function getFormInstance()
    {
        return $this->formInstance;
    }
}
