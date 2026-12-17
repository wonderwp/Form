<?php

declare(strict_types=1);

namespace WonderWp\Component\Form\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Respect\Validation\Validator as v;
use WonderWp\Component\DependencyInjection\Container;
use WonderWp\Component\Form\Field\CategoryField;
use WonderWp\Component\Form\Field\InputField;
use WonderWp\Component\Form\Field\RadioField;
use WonderWp\Component\Form\Field\TranslatedCategoryField;
use WonderWp\Component\Form\Form;
use WonderWp\Component\Form\FormValidator;
use WonderWp\Component\Form\FormViewWpOptions;

/**
 * D5: small, unrelated bugs fixed in one batch.
 */
class D5BundledBugsTest extends TestCase
{
    public function setUp(): void
    {
        $container = Container::getInstance();
        if (!isset($container['wwp.form.validator'])) {
            $container['wwp.form.validator'] = fn () => new FormValidator();
        }

        $GLOBALS['wwp_test_categories'] = [
            (object) ['term_id' => 1, 'name' => 'Top', 'slug' => 'top', 'parent' => 0],
            (object) ['term_id' => 2, 'name' => 'Child', 'slug' => 'child', 'parent' => 1],
        ];
    }

    public function testCategoryFieldWithoutExplicitParentShowsTopLevelCategories()
    {
        $field = new CategoryField('cat', null);

        $this->assertSame(['' => '', 1 => 'Top', 2 => '- Child'], $field->getOptions());
    }

    public function testTranslatedCategoryFieldFallsBackToCategoryNameWhenUntranslated()
    {
        $field = new TranslatedCategoryField('tcat', null);

        $this->assertSame(['' => '', 1 => 'Top', 2 => 'Child'], $field->getOptions());
    }

    /**
     * Review question (PR #14): does moving TranslatedCategoryField onto TranslatableFieldTrait
     * "untranslate" the options? It changes where the text domain comes from (setTextDomain() or
     * the wwp_forms.translatable_field.default_textdomain filter, no longer the removed
     * WWP_THEME_TEXTDOMAIN constant -- an intentional, already-decided change, D5), but the
     * translation itself still runs through __('term_<slug>', $domain) exactly as before. These
     * two tests prove the new text-domain source is honored, and the next one proves the
     * extracted translateCategoryName() still falls back correctly when untranslated.
     */
    public function testTranslatedCategoryFieldUsesAnExplicitTextDomainWhenSet()
    {
        $field = new TranslatedCategoryField('tcat', null);
        $field->setTextDomain('shop');

        $this->assertSame('shop', $field->getTextDomain());
    }

    public function testTranslatedCategoryFieldUsesTheDefaultTextdomainFilterWhenNoneSet()
    {
        $GLOBALS['wwp_test_filters']['wwp_forms.translatable_field.default_textdomain'] = 'theme-domain';

        try {
            $field = new TranslatedCategoryField('tcat', null);

            $this->assertSame('theme-domain', $field->getTextDomain());
        } finally {
            unset($GLOBALS['wwp_test_filters']['wwp_forms.translatable_field.default_textdomain']);
        }
    }

    public function testTranslateCategoryNameFallsBackToCategoryNameWhenUntranslated()
    {
        $field    = new TranslatedCategoryField('tcat', null);
        $category = (object) ['term_id' => 9, 'name' => "Kids' shoes", 'slug' => 'kids-shoes'];

        $method = new \ReflectionMethod($field, 'translateCategoryName');

        $this->assertSame("Kids' shoes", $method->invoke($field, $category));
    }

    public function testOnlyFirstGeneratedRadioCarriesTheGroupsNotEmptyRule()
    {
        $field = new RadioField('size', null, [], [v::notEmpty()]);
        $field->setOptions(['s' => 'S', 'm' => 'M']);
        $field->generateRadios();

        $group = array_values($field->getGroup());

        $this->assertCount(1, $group[0]->getValidationRules());
        $this->assertCount(0, $group[1]->getValidationRules());
    }

    public function testWpOptionsViewClosesTheTableRow()
    {
        $form = new Form('f');
        $form->addField(new InputField('x', null));

        $markup = (new FormViewWpOptions(new FormValidator(), $form))->renderField('x');

        $this->assertStringContainsString('</tr>', $markup);
        $this->assertSame(1, substr_count($markup, '<tr'));
        $this->assertSame(1, substr_count($markup, '</tr>'));
    }

    public function testAddingAFieldToAnUnknownGroupWarnsAndDropsIt()
    {
        $GLOBALS['wwp_test_doing_it_wrong'] = [];

        $form = new Form('f');
        $form->addField(new InputField('y', null), 'unknown-group');

        $this->assertSame([], $form->getFields());
        $this->assertNotEmpty($GLOBALS['wwp_test_doing_it_wrong']);
    }

    public function testAddFieldToNamedGroupWarnsInIsolation()
    {
        $GLOBALS['wwp_test_doing_it_wrong'] = [];

        $form   = new Form('f');
        $field  = new InputField('y', null);
        $method = new \ReflectionMethod($form, 'addFieldToNamedGroup');

        $method->invoke($form, $field, 'unknown-group');

        $this->assertNotEmpty($GLOBALS['wwp_test_doing_it_wrong']);
    }

    public function testAddFieldToNamedGroupAddsToAnExistingGroupInIsolation()
    {
        $form  = new Form('f');
        $group = new \WonderWp\Component\Form\FormGroup('g', 'title');
        $form->addGroup($group);
        $field  = new InputField('y', null);
        $method = new \ReflectionMethod($form, 'addFieldToNamedGroup');

        $method->invoke($form, $field, 'g');

        $this->assertArrayHasKey('y', $group->getFields());
    }
}
