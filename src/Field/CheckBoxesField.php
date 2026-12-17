<?php

namespace WonderWp\Component\Form\Field;

use function WonderWp\Functions\array_merge_recursive_distinct;

class CheckBoxesField extends FieldGroup implements OptionsFieldInterface
{
    /** @inheritdoc */
    public function __construct($name, $value = null, array $displayRules = [], array $validationRules = [])
    {
        parent::__construct($name, $value, $displayRules, $validationRules);

        if (!array_key_exists('class', $this->displayRules['wrapAttributes'])) {
            $this->displayRules['wrapAttributes']['class'] = [];
        }

        $this->displayRules['wrapAttributes']['class'][] = 'checkbox-group';
    }

    /**
     * @param array $passedGroupedDisplayRules
     * @param array $passedGroupedValidationRules
     *
     * @return static
     */
    public function generateCheckBoxes(array $passedGroupedDisplayRules = [], array $passedGroupedValidationRules = [])
    {
        $name = $this->getName();

        foreach ($this->options as $val => $label) {
            $optFieldName           = $name . '.' . $val . '';
            $defaultOptDisplayRules = [
                'label'           => esc_html((string) $label),
                'inputAttributes' => [
                    'name'  => $name . '[' . $val . ']',
                    'value' => $val,
                ],
            ];
            $passedOptDisplayRules  = isset($passedGroupedDisplayRules[$val]) ? $passedGroupedDisplayRules[$val] : [];
            $optDisplayRules        = array_merge_recursive_distinct($defaultOptDisplayRules, $passedOptDisplayRules);

            $optField = new CheckBoxField($optFieldName, isset($this->value[$val]) ? $this->value[$val] : null, $optDisplayRules);
            $this->addFieldToGroup($optField);
        }

        return $this;
    }

    /** @inheritdoc */
    public function setValue($value)
    {
        parent::setValue($value);

        if (!empty($this->group)) {
            foreach ($this->group as $cbField) {
                /** @var CheckBoxField $cbField */
                $displayRules = $cbField->getDisplayRules();
                $value        = !empty($displayRules['inputAttributes']['value']) ? $displayRules['inputAttributes']['value'] : null;
                if (!empty($value) && isset($this->value[$value])) {
                    $cbField->setValue($this->value[$value]);
                }
            }
        }

        return $this;
    }
}
