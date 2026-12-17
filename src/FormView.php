<?php

namespace WonderWp\Component\Form;

use Respect\Validation\Rules\NotEmpty;
use Respect\Validation\Rules\Regex;
use Respect\Validation\Validator;
use WonderWp\Component\DependencyInjection\Container;
use WonderWp\Component\Form\Field\FieldGroupInterface;
use WonderWp\Component\Form\Field\FieldInterface;
use WonderWp\Component\Form\Field\SelectField;
use function WonderWp\Functions\array_merge_recursive_distinct;

class FormView implements FormViewInterface
{
    /** @var FormInterface */
    protected $formInstance;

    /** @var FormValidatorInterface */
    protected $validator;

    /**
     * @param FormValidatorInterface|null $validator
     * @param FormInterface|null $formInstance
     */
    public function __construct(?FormValidatorInterface $validator = null, ?FormInterface $formInstance = null)
    {
        $this->validator    = $validator;
        $this->formInstance = $formInstance;
    }

    /** Constructor */


    /** @inheritdoc */
    public function setFormInstance(FormInterface $form)
    {
        $this->formInstance = $form;

        return $this;
    }

    /** @inheritdoc */
    public function getFormInstance()
    {
        return $this->formInstance;
    }

    /** @inheritdoc */
    public function render(array $opts = [])
    {
        $markup           = '';
        $optsStart        = array_key_exists('formStart', $opts) ? $opts['formStart'] : [];
        $optsBeforeFields = array_key_exists('formBeforeFields', $opts) ? $opts['formBeforeFields'] : [];
        $optsEnd          = array_key_exists('formEnd', $opts) ? $opts['formEnd'] : [];

        $markup .= $this->formStart($optsStart);
        $markup .= $this->formErrors();
        $markup .= $this->formBeforeFields($optsBeforeFields);

        $fields        = $this->getFormInstance()->getFields();
        $allowedFields = array_key_exists('allowFields', $opts) ? $opts['allowFields'] : array_keys($fields);

        if (array_key_exists('excludeFields', $opts)) {
            $allowedFields = array_diff($allowedFields, $opts['excludeFields']);
        }

        foreach ($fields as $i => $field) {
            if (in_array($i, $allowedFields)) {
                $markup .= $this->renderField($field->getName());
            }
        }

        $groups = $this->getFormInstance()->getGroups();

        foreach ($groups as $group) {
            $markup .= $this->renderGroup($group);
        }

        $markup .= $this->formEnd($optsEnd);

        return $markup;
    }

    /** @inheritdoc */
    public function formStart(array $optsStart = [])
    {
        $defaultOptions = [
            'showFormTag' => true,
            'method'      => 'post',
            'enctype'     => 'multipart/form-data',
            'class'       => ['wwpform', $this->formInstance->getName()],
        ];

        $options = array_merge_recursive_distinct($defaultOptions, $optsStart);

        if (!$options['showFormTag']) {
            return '';
        }

        unset($options['showFormTag']);

        $htmlOptions = $this->htmlAttributes($options);

        return "<form {$htmlOptions}>";
    }

    /** @inheritdoc */
    public function formErrors()
    {
        $markup = '';

        $errors = $this->formInstance->getErrors();
        if (!empty($errors)) {
            $markup .= '<div class="form-errors"></div>';
        }

        return $markup;
    }

    /** {@inheritdoc} */
    public function formBeforeFields($optsBeforeFields = [])
    {
        // Init
        $markup = '';

        // Options given
        if (count($optsBeforeFields) > 0) {
            $markup .= '<div class="form-before-fields">';
            foreach ($optsBeforeFields as $str) {
                $markup .= $str;
            }
            $markup .= '</div>';
        }

        // Result
        return $markup;
    }

    /** @inheritdoc */
    public function renderGroup(FormGroup $group)
    {
        $markup = '';
        $fields = $group->getFields();

        if (!empty($fields)) {
            $displayRules = $this->htmlAttributes($group->getDisplayRules());
            $markup       .= "<fieldset {$displayRules}>";
            $markup       .= '<legend class="hndle ui-sortable-handle">';
            $markup       .= $group->getTitle();
            $markup       .= '</legend>';
            $markup       .= '<div class="inside">';

            foreach ($fields as $field) {
                $markup .= $this->renderField($field);
            }

            $markup .= '</div>';
            $markup .= '</fieldset>';
        }

        return $markup;
    }

    /** @inheritdoc */
    public function renderField($field)
    {
        if (is_string($field)) {
            $field = $this->formInstance->getField($field);
        }

        if ($field === null || $field->isRendered()) {
            return '';
        }

        $field->setRendered(true);

        $type          = $field->getType();
        $markup        = $this->fieldWrapStart($field);
        $displayRules  = $field->getDisplayRules();
        $labelInverted = (isset($displayRules['labelInverted']) && $displayRules['labelInverted']);

        if (!$labelInverted) {
            $markup .= $this->fieldLabel($field);
        }

        $markup .= $this->fieldStart($field);
        $markup .= $this->fieldBetween($field);
        $markup .= $this->fieldEnd($field);

        if ($labelInverted) {
            $markup .= $this->fieldLabel($field);
        }

        $markup .= $this->fieldError($field);
        $markup .= $this->fieldHelp($field);
        $markup .= $this->fieldWrapEnd($field);

        return $markup;
    }

    /** @inheritdoc */
    public function fieldWrapStart($field)
    {
        if (is_string($field)) {
            $field = $this->formInstance->getField($field);
        }

        if ($field === null) {
            return '';
        }

        $displayRules   = $field->getDisplayRules();
        $wrapAttributes = array_key_exists('wrapAttributes', $displayRules) ? $displayRules['wrapAttributes'] : [];

        if (array_key_exists('no-wrap', $wrapAttributes) && $wrapAttributes['no-wrap']) {
            return '';
        }

        // CSS classes
        if (!array_key_exists('class', $wrapAttributes)) {
            $wrapAttributes['class'] = [];
        }

        if (!is_array($wrapAttributes['class'])) {
            $wrapAttributes['class'] = [$wrapAttributes['class']];
        }

        $wrapAttributes['class'][] = 'form-group';
        $wrapAttributes['class'][] = "{$field->getTag()}-wrap";
        $wrapAttributes['class'][] = "{$field->getName()}-wrap";

        if (count($field->getErrors()) > 0) {
            $wrapAttributes['class'][] = 'has-error';
        }

        $markup = '';

        if (!empty($displayRules['before-wrap'])) {
            $markup .= $displayRules['before-wrap'];
        }

        $markup .= '<div ' . $this->htmlAttributes($wrapAttributes) . '>';

        if (!empty($displayRules['before'])) {
            $markup .= $displayRules['before'];
        }

        return $markup;
    }

    /** @inheritdoc */
    public function fieldLabel($field)
    {
        if (is_string($field)) {
            $field = $this->formInstance->getField($field);
        }

        if ($field === null) {
            return '';
        }

        // Fields that  use the label differently:
        if ($field->getTag() === 'button') {
            return '';
        }

        $displayRules = $field->getDisplayRules();

        if (!array_key_exists('label', $displayRules) || $displayRules['label'] === false) {
            return '';
        }

        $validationRules      = $field->getValidationRules();
        $attributes           = array_key_exists('labelAttributes', $displayRules) ? $displayRules['labelAttributes'] : [];
        $validationAttributes = $this->getValidationLabelAttributes($validationRules);
        if (array_key_exists('inputAttributes', $displayRules) && array_key_exists('id', $displayRules['inputAttributes'])) {
            $attributes['for'] = $displayRules['inputAttributes']['id'];
        }
        $attributes = array_merge_recursive_distinct($validationAttributes, $attributes);

        $htmlAttributes = $this->htmlAttributes($attributes);
        $markup         = "<label {$htmlAttributes}>";
        $markup         .= $this->getValidationLabelContent($displayRules['label'], $field);
        $markup         .= '</label>';

        return $markup;
    }

    /** @inheritdoc */
    public function fieldStart($field)
    {
        if (is_string($field)) {
            $field = $this->formInstance->getField($field);
        }

        if ($field === null) {
            return '';
        }

        $tag                  = $field->getTag();
        $type                 = $field->getType();
        $displayRules         = $field->getDisplayRules();
        $validationRules      = $field->getValidationRules();
        $attributes = array_key_exists('inputAttributes', $displayRules) ? $displayRules['inputAttributes'] : [];
        // A group's own wrapping tag (a <div>) is not the input itself: attributes derived from
        // validation rules (e.g. "required") belong on its rendered sub-fields, not on it (D5).
        if (!$field instanceof FieldGroupInterface) {
            $validationAttributes = $this->getValidationInputAttributes($validationRules);
            $attributes           = array_merge_recursive_distinct($validationAttributes, $attributes);
        }

        //Classes
        if (empty($attributes['class'])) {
            $attributes['class'] = [];
        }

        $attributes['class'][] = 'form-control';

        if ($tag === 'input') {
            $attributes['class'][] = $type;
        }

        if ($field instanceof FieldGroupInterface && array_key_exists('name', $attributes)) {
            unset($attributes['name']);
        }

        $markup = '';
        if ($tag === 'select') {
            $markup .= '<div class="select-style ' . (isset($attributes['multiple']) ? ' multiple' : '') . '">';
        }

        //Open tag
        $markup .= "<{$tag}";

        //Type
        if ($tag === 'input') {
            $markup .= " type=\"{$field->getType()}\" ";
        }

        $isMultiple = !empty($attributes['multiple']);
        if ($isMultiple) {
            $attributes['name'] .= '[]';
        }

        //Add input parameters
        if ($tag == 'div') {
            if (isset($attributes['name'])) {
                unset($attributes['name']);
            }
        }
        $markup .= ' ' . $this->htmlAttributes($attributes);

        //Close opening tag
        if ($tag != 'input') {
            $markup .= '>';
        }

        return $markup;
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

        $markup       = '';
        $displayRules = $field->getDisplayRules();

        $tag  = $field->getTag();
        $val  = $field->getValue();
        $type = $field->getType();

        //If group -> recurse
        if ($field instanceof FieldGroupInterface) {
            $group = $field->getGroup();

            foreach ($group as $fFromFroup) {
                $markup .= $this->renderField($fFromFroup);
            }
        }

        if ($val instanceof \DateTime) {
            $val = ($type === 'date') ? $val->format('Y-m-d') : $val->format('Y-m-d H:i:s');
        }

        //Value
        if ($tag === 'input') {
            if ($type === 'checkbox') {
                //The value markup has been handled via input attributes in this case
                $cbValue = $displayRules['inputAttributes']['value'];
                $markup  .= \checked($field->getValue(), $cbValue, false);
            } elseif (array_key_exists('value', $displayRules['inputAttributes'] ?? [])) {
                // A value already set via display rules (e.g. a radio button's own option value)
                // is already rendered by fieldStart(): do not render a second "value" attribute (D5).
            } else {
                if ($type === 'password') {
                    $val = null; // never send a password back to the browser (FORM-005)
                }
                $markup .= ' value="' . esc_attr($this->stringifyValue($val)) . '" ';
            }
        }

        if ($tag === 'textarea') {
            $markup .= esc_textarea($this->stringifyValue($val));
        }

        if ($tag === 'button' && array_key_exists('label', $displayRules) && $displayRules['label'] !== false) {
            $markup .= $displayRules['label'];
        }

        //Select Options
        if ($tag === 'select') {
            /** @var $field SelectField */
            $opts       = $field->getOptions();
            $isMultiple = !empty($displayRules['inputAttributes']['multiple']);

            foreach ($opts as $key => $val) {
                $markup .= $this->buildSelectOption($field, $val, $key, $isMultiple);
            }
        }

        if ($tag === 'div' && !$field instanceof FieldGroupInterface) {
            // This is the markup wp_editor() produced for an EditorField: trusted HTML, not escaped.
            if (is_string($val)) {
                $markup .= $val;
            }
        }

        return $markup;
    }

    /**
     * The string written in the markup for a field value, BEFORE escaping.
     * Arrays and objects (unexpected for a single input) stay JSON encoded, as before.
     *
     * @param mixed $val
     */
    protected function stringifyValue($val): string
    {
        if ($val === null || $val === false) {
            return '';
        }
        if (is_array($val) || is_object($val)) {
            return (string) wp_json_encode($val);
        }

        return (string) $val;
    }

    /**
     * @param SelectField $field
     * @param string $label
     * @param mixed $value
     * @param bool $isMultiple
     *
     * @return string
     */
    protected function buildSelectOption(SelectField $field, $label, $value, $isMultiple)
    {
        if (is_array($label)) {
            $markup = '<optgroup label="' . esc_attr((string) $value) . '">';

            foreach ($label as $value => $realLabel) {
                $markup .= $this->buildSelectOption($field, $realLabel, $value, $isMultiple);
            }

            $markup .= '</optgroup>';

            return $markup;
        }

        if ($isMultiple) {
            $selected = is_array($field->getValue()) && in_array($value, $field->getValue()) ? 'selected="selected"' : '';
        } else {
            $selected = \selected($field->getValue(), $value, false);
        }

        return '<option value="' . esc_attr((string) $value) . '" ' . $selected . '>' . esc_html((string) $label) . '</option>';
    }

    /** @inheritdoc */
    public function fieldEnd($field)
    {
        if (is_string($field)) {
            $field = $this->formInstance->getField($field);
        }

        if ($field === null) {
            return '';
        }

        $tag          = $field->getTag();
        $displayRules = $field->getDisplayRules();

        $markup = '';

        if ($tag === 'input') {
            $markup .= ' />';
        } else {
            $markup .= "</{$tag}>";
        }

        if ($tag === 'select') {
            $markup .= '</div>'; // select-style
        }

        if (array_key_exists('after', $displayRules)) {
            $markup .= $displayRules['after'];
        }

        return $markup;
    }

    /** @inheritdoc */
    public function fieldError($field)
    {
        if (is_string($field)) {
            $field = $this->formInstance->getField($field);
        }

        if ($field === null) {
            return '';
        }

        $errors = $field->getErrors();

        if (count($errors) < 1) {
            return '';
        }

        $displayRules = $field->getDisplayRules();
        $attributes   = [
            'class' => 'label-error',
        ];

        if (array_key_exists('inputAttributes', $displayRules) && array_key_exists('id', $displayRules['inputAttributes'])) {
            $attributes['for'] = $displayRules['inputAttributes']['id'];
        }

        $attributesHtml = $this->htmlAttributes($attributes);
        $markup         = "<label {$attributesHtml}>";
        $markup         .= implode(', ', array_map(static fn ($e) => esc_html((string) $e), $errors));
        $markup         .= '</label>';

        return $markup;
    }

    /** @inheritdoc */
    public function fieldHelp($field)
    {
        if (is_string($field)) {
            $field = $this->formInstance->getField($field);
        }

        if ($field === null) {
            return '';
        }

        $displayRules = $field->getDisplayRules();

        if (!array_key_exists('help', $displayRules) || $displayRules['help'] === false) {
            return '';
        }

        return "<div class=\"help\"><span>{$displayRules['help']}</span></div>";
    }

    /** @inheritdoc */
    public function fieldWrapEnd($field)
    {
        if (is_string($field)) {
            $field = $this->formInstance->getField($field);
        }

        if ($field === null) {
            return '';
        }

        $displayRules   = $field->getDisplayRules();
        $wrapAttributes = array_key_exists('wrapAttributes', $displayRules) ? $displayRules['wrapAttributes'] : [];

        if (array_key_exists('no-wrap', $wrapAttributes) && $wrapAttributes['no-wrap']) {
            return '';
        }

        $markup = '</div>';

        if (!empty($displayRules['after-wrap'])) {
            $markup .= $displayRules['after-wrap'];
        }

        return $markup;
    }

    /** @inheritdoc */
    public function formEnd(array $optsEnd = [])
    {
        $markup = '';

        $defaultOptions = [
            'showFormTag'        => true,
            'showSubmit'         => true,
            'submitLabel'        => __('submit'),
            'showReset'          => false,
            'resetLabel'         => __('reset'),
            'btnAttributes'      => [
                'type'  => 'submit',
                'class' => 'btn button',
            ],
            'resetbtnAttributes' => [
                'type'  => 'reset',
                'class' => 'btn button btn-secondary',
            ],
        ];

        $options = array_merge_recursive_distinct($defaultOptions, $optsEnd);

        if ($options['showSubmit']) {
            $markup .= '<div class="submitFormField">
                <button ' . $this->htmlAttributes($options['btnAttributes']) . '>' . $options['submitLabel'] . '</button>';
            if ($options['showReset']) {
                $markup .= '  <button ' . $this->htmlAttributes($options['resetbtnAttributes']) . '>' . $options['resetLabel'] . '</button>';
            }
            $markup .= '</div>';
        }

        if ($options['showFormTag']) {
            $markup .= '</form>';
        }

        return $markup;
    }

    /**
     * @param Validator[] $validationRules
     *
     * @return array
     */
    protected function getValidationInputAttributes(array $validationRules)
    {
        $attributes = [];
        $validator  = $this->getFormValidator();

        if ($validator::hasRule($validationRules, NotEmpty::class)) {
            $attributes['required'] = 'required';
        }
        
        $regexRule = $validator::getRule($validationRules, Regex::class);
        if ($regexRule instanceof Regex) {
            $pattern = $this->getRegexPattern($regexRule);
            if ($pattern !== null) {
                $attributes['pattern'] = htmlentities($pattern);
            }
        }

        return $attributes;
    }

    /**
     * Regex::$regex is private in Respect\Validation 2.x: read it through reflection. Only
     * returns a pattern usable as the HTML "pattern" attribute: a "/.../ " delimited regex with
     * no modifier (a "#...#i" pattern, for instance, would give a wrong HTML pattern) (D2).
     */
    protected function getRegexPattern(Regex $regexRule): ?string
    {
        try {
            $property = new \ReflectionProperty(Regex::class, 'regex');
            $regex    = $property->getValue($regexRule);
        } catch (\ReflectionException $e) {
            return null;
        }

        if (!is_string($regex) || $regex === '' || $regex[0] !== '/') {
            return null;
        }

        $closingPos = strrpos($regex, '/');
        if ($closingPos === 0) {
            return null;
        }

        $modifiers = substr($regex, $closingPos + 1);
        if ($modifiers !== '') {
            return null;
        }

        return substr($regex, 1, $closingPos - 1);
    }

    /**
     * @param Validator[] $validationRules
     *
     * @return array
     */
    protected function getValidationLabelAttributes(array $validationRules)
    {
        return [];
    }

    /**
     * @param string $label
     * @param FieldInterface $field
     *
     * @return string
     */
    protected function getValidationLabelContent($label, FieldInterface $field)
    {
        $validator       = $this->getFormValidator();
        if(empty($validator)){
            return $label;
        }

        $validationRules = $field->getValidationRules();
        if(empty($validationRules)){
            return $label;
        }

        $isRadio = $field->getType() === 'radio';
        $hasNotEmptyRule = $validator::hasRule($validationRules, NotEmpty::class);

        if (!$isRadio && $hasNotEmptyRule) {
            $label .= wp_required_field_indicator();
        }

        return $label;
    }

    /**
     * @return FormValidator
     */
    protected function getFormValidator()
    {
        return $this->validator;
    }

    /**
     * HTML attribute string. Values are escaped with esc_attr(); names that are not valid
     * attribute names are dropped. An array value is joined with spaces (classes), a null
     * value renders a bare attribute (e.g. "required").
     *
     * This duplicates what WonderWp\Functions\paramsToHtml() is meant to do, on purpose for
     * now: the wonderwp/functions package hasn't had its own security pass in this campaign
     * yet, and paramsToHtml() doesn't escape its values. Fixing that here would mean reaching
     * into a package that isn't in scope. Once wonderwp/functions escapes paramsToHtml()
     * itself, this method should be removed and every call site above should call the fixed
     * paramsToHtml() instead.
     */
    protected function htmlAttributes(array $attributes): string
    {
        $html = '';
        foreach ($attributes as $name => $value) {
            if (!is_string($name) || !preg_match('/^[a-zA-Z_:][a-zA-Z0-9_:.-]*$/', $name)) {
                continue;
            }
            if (is_array($value)) {
                $value = implode(' ', array_filter(array_map(static fn ($v) => is_scalar($v) ? (string) $v : '', $value), 'strlen'));
            } elseif (is_object($value)) {
                $value = method_exists($value, '__toString') ? (string) $value : '';
            }
            if ($value === null) {
                $html .= ' ' . $name;
                continue;
            }
            $html .= ' ' . $name . '="' . esc_attr((string) $value) . '"';
        }

        return $html;
    }
}
