<?php

namespace WonderWp\Component\Form\Field;

use Respect\Validation\Validator;

class HoneyPotField extends InputField
{

    const HONEYPOT_FIELD_NAME = 'raison_societe_name';

    /** @inheritdoc */
    public function __construct($name, $value = null, array $displayRules = [], array $validationRules = [])
    {
        if(empty($displayRules['label'])){
            $displayRules['label'] = __('Leave this field empty');
        }
        if(empty($displayRules['inputAttributes'])){
            $displayRules['inputAttributes'] = [];
        }
        if(empty($displayRules['inputAttributes']['class'])){
            $displayRules['inputAttributes']['class']=[];
        }
        $displayRules['inputAttributes']['class'][] = 'shouldbefilled';
        $displayRules['inputAttributes']['tabindex'] = -1;
        $displayRules['inputAttributes']['autocomplete'] = 'off';
        $displayRules['wrapAttributes']['style'] = 'display: none';
        $displayRules['wrapAttributes']['aria-hidden'] = 'true';

        // Humans never see this field: any value means a bot (FORM-002).
        $validationRules[] = Validator::not(Validator::notEmpty());

        parent::__construct($name, $value, $displayRules, $validationRules);
    }
}
