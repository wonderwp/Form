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
            $this->selectOptions[$category->term_id] = $this->translateCategoryName($category);
        }

        $this->setOptions($this->selectOptions);

        return $this;
    }

    /**
     * The option label for one category: its translation under "term_<slug>", or the category's
     * own name when there is none.
     *
     * This field used to read the WWP_THEME_TEXTDOMAIN constant directly for its text domain.
     * That constant was removed by the framework in 1.0.11 in favor of the
     * wwp_forms.translatable_field.default_textdomain filter (TranslatableFieldTrait, shared
     * with CategoryRadioField/CategoriesCheckBoxesField); this field now follows the same
     * convention instead of reading a removed constant. A project that still defines
     * WWP_THEME_TEXTDOMAIN for this field specifically must call setTextDomain() or hook the
     * filter instead -- decided and accepted as a minor breaking change (D5, 16/12).
     *
     * @param \WP_Term $category
     */
    protected function translateCategoryName($category): string
    {
        $tradKey = 'term_' . $category->slug;
        $trad    = __($tradKey, $this->getTextDomain());

        return $trad === $tradKey ? stripslashes($category->name) : $trad;
    }
}
