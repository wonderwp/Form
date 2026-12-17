<?php

namespace WonderWp\Component\Form;

use WonderWp\Component\Form\Field\FieldGroupInterface;
use WonderWp\Component\Form\Field\HiddenField;
use WonderWp\Component\Form\Field\OptionsFieldInterface;
use function WonderWp\Functions\array_merge_recursive_distinct;

class FormViewReadOnly extends FormView
{
    /** @inheritdoc */
    public function formStart(array $optsStart = [])
    {
        $defaultOptions = [
            'class' => ['wwpReadonlyForm'],
        ];
        $options        = array_merge_recursive_distinct($defaultOptions, $optsStart);

        return parent::formStart($options);
    }

    /** @inheritdoc */
    public function renderField($field)
    {
        if (is_string($field)) {
            $field = $this->formInstance->getField($field);
        }

        if ($field === null) {
            return '';
        }

        if ($field->isRendered()) {
            return '';
        }

        $markup = $this->fieldWrapStart($field);
        $markup .= $this->fieldLabel($field);
        $markup .= $this->fieldStart($field);
        $markup .= $this->fieldBetween($field);
        $markup .= $this->fieldEnd($field);
        $markup .= $this->fieldWrapEnd($field);

        $field->setRendered(true);

        return $markup;
    }

    /** @inheritdoc */
    public function fieldStart($field)
    {
        return '<span class="readOnlyVal">';
    }

    /** @inheritdoc */
    public function fieldBetween($field)
    {
        if (is_string($field)) {
            $field = $this->formInstance->getField($field);
        }

        if ($field === null) {
            return '';
        }

        $markup = '';

        $val = $field->getValue();

        //If group -> recurse
        if ($field instanceof FieldGroupInterface) {
            $group = $field->getGroup();

            foreach ($group as $fFromFroup) {
                $markup .= $this->renderField($fFromFroup);
            }
        }

        if ($val instanceof \DateTime) {
            $val = $val->format('d/m/Y');
        }

        if ($field instanceof HiddenField) {
            return '';
        }

        if ($field instanceof OptionsFieldInterface) {
            $opts = $field->getOptions();

            // A select/radio holds one option key; a checkbox group or multiple select holds several.
            $labels = [];
            foreach ((array) $val as $optionKey) {
                if (is_scalar($optionKey) && !empty($opts[$optionKey]) && is_scalar($opts[$optionKey])) {
                    $labels[] = esc_html((string) $opts[$optionKey]);
                }
            }
            $markup .= implode(', ', $labels);
        } else {
            $markup .= esc_html(is_scalar($val) || $val === null ? (string) $val : (string) wp_json_encode($val));
        }

        return $markup;
    }

    /** @inheritdoc */
    public function fieldEnd($field)
    {
        return '</span>';
    }

    public function formEnd(array $optsEnd = [])
    {
        if(!isset($optsEnd['showSubmit'])){
            $optsEnd['showSubmit'] = false;
        }
        return parent::formEnd($optsEnd);
    }
}
