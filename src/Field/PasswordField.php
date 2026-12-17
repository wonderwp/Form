<?php

namespace WonderWp\Component\Form\Field;

class PasswordField extends InputField
{
    /** @inheritdoc */
    public function __construct($name, $value, array $displayRules = [], array $validationRules = [])
    {
        parent::__construct($name, $value, $displayRules, $validationRules);

        $this->type = 'password';

        if (!array_key_exists('class', $this->displayRules['inputAttributes'])) {
            $this->displayRules['inputAttributes']['class'] = [];
        }

        $this->displayRules['inputAttributes']['class'][] = 'text';
    }

    /**
     * @inheritdoc
     *
     * FormView already renders this field with an empty "value" attribute (it never sends a
     * password back to the browser). That protects the HTML output, but Form::jsonSerialize()
     * is a separate path: it calls get_object_vars() on the form, which reaches every field's
     * raw $value directly, bypassing the view entirely. Without this override, the typed
     * password would still leak through toArray() or json_encode($form) -- for example if a
     * form is logged, cached, or sent to the front end as JSON. Nulling the value here closes
     * that second leak (FORM-005).
     */
    public function jsonSerialize(): mixed
    {
        $vars          = parent::jsonSerialize();
        $vars['value'] = null;

        return $vars;
    }
}
