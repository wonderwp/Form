<?php

namespace WonderWp\Component\Form;

use JsonSerializable;
use WonderWp\Component\DependencyInjection\Container;
use WonderWp\Component\Form\Field\CheckBoxesField;
use WonderWp\Component\Form\Field\FieldGroup;
use WonderWp\Component\Form\Field\FieldInterface;
use WonderWp\Component\Form\Field\OptionsFieldInterface;

class Form implements FormInterface, JsonSerializable
{
    /** @var string */
    protected $name;
    /** @var FieldInterface[] */
    protected $fields = [];
    /** @var array */
    protected $errors = [];
    /** @var array */
    protected $groups = [];

    /**
     * @param string $name
     * @param FieldInterface[] $fields
     */
    public function __construct($name = '', array $fields = [])
    {
        $this->name   = $name;
        $this->fields = $fields;
    }

    /** @inheritdoc */
    public function renderView(array $opts = [])
    {
        $formView = $this->getView();

        return $formView->render($opts);
    }


    /** @inheritdoc */
    public function getView()
    {
        $container = Container::getInstance();
        /** @var FormViewInterface $formView */
        $formView = $container['wwp.form.view'];
        $formView->setFormInstance($this);

        return $formView;
    }

    /** @inheritdoc */
    public function getName()
    {
        return $this->name;
    }

    /** @inheritdoc */
    public function setName($name)
    {
        $this->name = $name;

        return $this;
    }

    /** @inheritdoc */
    public function getFields()
    {
        return $this->fields;
    }

    /** @inheritdoc */
    public function setFields(array $fields)
    {
        $this->fields = $fields;

        return $this;
    }

    /** @inheritdoc */
    public function getErrors()
    {
        return $this->errors;
    }

    /** @inheritdoc */
    public function setErrors($errors)
    {
        $this->errors = $errors;

        return $this;
    }

    /** @inheritdoc */
    public function addField(?FieldInterface $field = null, $groupName = '')
    {
        if (is_null($field)) {
            return $this;
        }
        if (!empty($groupName)) {
            $this->addFieldToNamedGroup($field, $groupName);
        } else {
            $this->fields[$field->getName()] = $field;
        }

        return $this;
    }

    /**
     * Adds a field to one of the form's own groups, by name. Warns and drops the field when the
     * group doesn't exist, instead of failing silently (D5).
     */
    protected function addFieldToNamedGroup(FieldInterface $field, $groupName): void
    {
        /** @var FormGroup|null $group */
        $group = isset($this->groups[$groupName]) ? $this->groups[$groupName] : null;
        if (is_object($group)) {
            $group->addField($field);
        } else {
            _doing_it_wrong(
                __METHOD__,
                sprintf('Unknown group "%s" ; field "%s" was not added to the form.', $groupName, $field->getName()),
                '1.1.0'
            );
        }
    }

    /** @inheritdoc */
    public function removeFields(array $fieldNames)
    {
        if (!empty($fieldNames)) {
            foreach ($fieldNames as $fieldName) {
                if (isset($this->fields[$fieldName])) {
                    unset($this->fields[$fieldName]);
                }
            }
        }

        return $this;
    }

    /** @inheritdoc */
    public function getField($name)
    {
        return !empty($this->fields[$name]) ? $this->fields[$name] : null;
    }

    /** @inheritdoc */
    public function getGroups()
    {
        return $this->groups;
    }

    /** @inheritdoc */
    public function setGroups(array $groups)
    {
        $this->groups = $groups;

        return $this;
    }

    /** @inheritdoc */
    public function getGroup($name)
    {
        return array_key_exists($name, $this->groups) ? $this->groups[$name] : null;
    }

    /** @inheritdoc */
    public function addGroup(FormGroup $group)
    {
        $this->groups[$group->getName()] = $group;

        return $this;
    }

    /** @inheritdoc */
    public function removeGroup($name)
    {
        if (array_key_exists($name, $this->groups)) {
            unset($this->groups[$name]);
        }

        return $this;
    }

    /** @inheritdoc */
    public function fill(array $data)
    {
        $fields = $this->getFields();
        if (!empty($fields)) {
            foreach ($fields as $f) {
                $this->fillField($f, $data);
            }
        }

        $groups = $this->getGroups();
        /** @var $group FormGroup */
        if (!empty($groups)) {
            foreach ($groups as $group) {
                $fields = $group->getFields();
                if (!empty($fields)) {
                    foreach ($fields as $f) {
                        $this->fillField($f, $data);
                    }
                }
            }
        }

        return $this;
    }

    /**
     * Reads the field's value from $data by its HTML name ("contact[email]", "tags[]"),
     * exactly like FormValidator::validate() does, and sets it on the field. A field absent
     * from $data becomes empty (null, or [] for a field that holds several values): this call
     * replaces the field's value, it never merges with whatever value it held before.
     *
     * A plain FieldGroup (a visual container, e.g. a fieldset of otherwise unrelated fields) is
     * transparent here: its own sub-fields are filled by their own name, not the group's. A group
     * that also implements OptionsFieldInterface (RadioField, CheckBoxesField) is different: one
     * value is submitted for the whole group, and its own setValue() already knows how to
     * distribute it (by option key) across its generated sub-inputs.
     *
     * @param FieldInterface $f
     * @param array $data
     *
     * @return static
     */
    protected function fillField(FieldInterface $f, array $data)
    {
        if ($f instanceof FieldGroup && !$f instanceof OptionsFieldInterface) {
            foreach ($f->getGroup() as $subField) {
                $this->fillField($subField, $data);
            }

            return $this;
        }

        $displayRules = $f->getDisplayRules();
        if (!is_array($displayRules) || empty($displayRules['inputAttributes']['name'])) {
            return $this;
        }

        $htmlName   = (string) $displayRules['inputAttributes']['name'];
        $isMultiple = $f instanceof CheckBoxesField || !empty($displayRules['inputAttributes']['multiple']);

        $f->setValue(FieldDataLocator::extract($htmlName, $data, $isMultiple));

        return $this;
    }

    /** @inheritdoc */
    public function getValues()
    {
        $values = [];

        $fields = $this->getFields();
        if (!empty($fields)) {
            foreach ($fields as $f) {
                $values[$f->getName()] = $f->getValue();
            }
        }

        $groups = $this->getGroups();
        /** @var $group FormGroup */
        if (!empty($groups)) {
            foreach ($groups as $group) {
                $fields = $group->getFields();
                if (!empty($fields)) {
                    foreach ($fields as $f) {
                        if ($f instanceof FieldGroup) {
                            $groupedFields = $f->getGroup();
                            if (!empty($groupedFields)) {
                                foreach ($groupedFields as $groupedField) {
                                    $values[$groupedField->getName()] = $groupedField->getValue();
                                }
                            }
                        } else {
                            $values[$f->getName()] = $f->getValue();
                        }
                    }
                }
            }
        }


        return $values;
    }

    /** @inheritdoc */
    public function jsonSerialize(): mixed
    {
        $vars = get_object_vars($this);

        return $vars;
    }

    /**
     * @return string
     */
    public function __toString()
    {
        return json_encode($this);
    }

    public function toArray()
    {
        return json_decode(json_encode($this), true);
    }
}
