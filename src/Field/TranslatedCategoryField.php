<?php

namespace WonderWp\Component\Form\Field;

class TranslatedCategoryField extends AbstractCategoryField
{
    use TranslatableFieldTrait;

    /**
     * @inheritDoc
     */
    protected function doSetOptions()
    {
        foreach ($this->categories as $category) {
            /** @var \WP_Term $category */
            $tradKey = 'term_' . $category->slug;
            $trad    = __($tradKey, $this->getTextDomain());
            if ($trad === $tradKey) {
                $trad = stripslashes($category->name);
            }
            $this->selectOptions[$category->term_id] = $trad;
        }

        $this->setOptions($this->selectOptions);

        return $this;
    }

}
