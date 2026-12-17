<?php

namespace WonderWp\Component\Form\Field;

use Respect\Validation\Validator;

class HoneyPotField extends InputField
{

    const HONEYPOT_FIELD_NAME = 'raison_societe_name';

    /**
     * @inheritdoc
     *
     * Deliberately as plain and unremarkable as any other text input: no attribute that would
     * tell a bot parsing the markup that this one is a trap (reverted on review, PR #14). The
     * trick relies on it looking like a legitimate field that a script fills blindly and a human
     * never sees, not on it being invisible to a bot too.
     */
    public function __construct($name, $value = null, array $displayRules = [], array $validationRules = [])
    {
        if(empty($displayRules['label'])){
            $displayRules['label'] = __($name.'.trad');
        }
        if(empty($displayRules['inputAttributes'])){
            $displayRules['inputAttributes'] = [];
        }
        if(empty($displayRules['inputAttributes']['class'])){
            $displayRules['inputAttributes']['class']=[];
        }
        $displayRules['inputAttributes']['class'][] = 'shouldbefilled';
        $displayRules['wrapAttributes']['style'] = 'display: none';

        parent::__construct($name, $value, $displayRules, $validationRules);
    }

    /**
     * Whether this field was filled in: real visitors never see it, so only a script filling in
     * every input blindly does. Not a validation rule on purpose (reverted on review, PR #14): a
     * honeypot that makes the whole form submission fail tells the bot its guess was wrong,
     * which defeats the trick, and takes the decision for what to do about a suspicious
     * submission away from the calling code. Call this after fill() (or on the form's own field)
     * and decide yourself: drop it silently, log it, flag the sender, anything but surfacing it
     * as a visible form error.
     */
    public function wasFilled(): bool
    {
        return Validator::notEmpty()->validate($this->getValue());
    }
}
