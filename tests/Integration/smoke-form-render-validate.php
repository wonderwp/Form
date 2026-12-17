<?php
/**
 * Integration smoke: build a form, validate it and render it against a real WordPress.
 *
 * Run from ANY WordPress project where wonderwp/form is installed, e.g.:
 *
 *   wp eval-file vendor/wonderwp/form/tests/Integration/smoke-form-render-validate.php
 *   ddev wp eval-file vendor/wonderwp/form/tests/Integration/smoke-form-render-validate.php
 */

use Respect\Validation\Validator as v;
use WonderWp\Component\Form\Field\HoneyPotField;
use WonderWp\Component\Form\Field\InputField;
use WonderWp\Component\Form\Field\NonceField;
use WonderWp\Component\Form\Field\PasswordField;
use WonderWp\Component\Form\Field\SelectField;
use WonderWp\Component\Form\Form;
use WonderWp\Component\Form\FormValidator;
use WonderWp\Component\Form\FormView;

if (PHP_SAPI !== 'cli') {
    exit;
}

if (!defined('ABSPATH')) {
    fwrite(STDERR, "WordPress is not loaded. Run via WP-CLI from a project that requires wonderwp/form.\n");
    exit(1);
}

$autoloadCandidates = [
    dirname(__DIR__, 4) . '/autoload.php',        // {project}/vendor/autoload.php
    dirname(__DIR__, 2) . '/vendor/autoload.php', // package-local vendor/
];
foreach ($autoloadCandidates as $autoload) {
    if (is_file($autoload)) {
        require_once $autoload;
        break;
    }
}

if (!class_exists(Form::class)) {
    fwrite(STDERR, "wonderwp/form is not autoloadable from this WordPress project.\n");
    exit(1);
}

// Mirrors init.php's registration (normally done on "wonderwp.loader.load"): the custom rule
// namespace (v::wpNonce(), v::wpTerm()) must be available whether or not that hook fired here.
if (method_exists(\Respect\Validation\Factory::class, 'getDefaultInstance')) {
    \Respect\Validation\Factory::setDefaultInstance(
        \Respect\Validation\Factory::getDefaultInstance()
            ->withRuleNamespace('WonderWp\\Component\\Form\\Validation\\Rules')
            ->withExceptionNamespace('WonderWp\\Component\\Form\\Validation\\Exceptions')
    );
}

$failed = 0;

function wwp_form_smoke_assert(bool $condition, string $label): void
{
    global $failed;
    if ($condition) {
        fwrite(STDOUT, "PASS {$label}\n");
    } else {
        fwrite(STDERR, "FAIL {$label}\n");
        $failed++;
    }
}

// Build a form exercising FORM-001/002/003/005 (escaping, structure checks, password) and
// FORM-004 (nonce) together.
$form = new Form('wwp_smoke');
$form->addField(new InputField('name', null, [], [v::notEmpty()]));
$form->addField(new PasswordField('pwd', null));
$form->addField(new SelectField('dest', null, [], [v::notEmpty()]));
$form->getField('dest')->setOptions(['sales' => 'Sales', 'support' => 'Support']);
$form->addField(new HoneyPotField('hp', null));
$form->addField(new NonceField('wwp_smoke_nonce'));

// Capture the nonce created at construction before fill() (a partial submit with no nonce
// key in the data would otherwise blank it out: a known, separately-documented limitation).
$nonceValue = $form->getField('wwp_smoke_nonce')->getValue();

// D4: fill() reads submitted data (and does not crash on a partial submit).
$form->fill(['name' => '"><script>alert(1)</script>', 'pwd' => 'S3cret!', 'hp' => 'a-bot-filled-this']);

wwp_form_smoke_assert($form->getField('name')->getValue() === '"><script>alert(1)</script>', 'fill() keeps the submitted value verbatim');

// FORM-002: a value outside the select's options is rejected.
$validator = new FormValidator();
$validator->setFormInstance($form);

$badErrors = $validator->validate([
    'name' => '"><script>alert(1)</script>',
    'pwd'  => 'S3cret!',
    'dest' => 'not-an-option',
    'hp'   => 'a-bot-filled-this',
    'wwp_smoke_nonce' => $nonceValue,
]);

wwp_form_smoke_assert(isset($badErrors['dest']['structure']), 'FORM-002: an out-of-list select choice is rejected');
wwp_form_smoke_assert(!isset($badErrors['hp']), 'FORM-002: a filled honeypot does not fail validation');
wwp_form_smoke_assert($form->getField('hp')->wasFilled(), 'FORM-002: a filled honeypot is still detectable via wasFilled()');

$goodErrors = $validator->validate([
    'name' => 'Visitor',
    'pwd'  => 'S3cret!',
    'dest' => 'sales',
    'hp'   => '',
    'wwp_smoke_nonce' => $nonceValue,
]);

wwp_form_smoke_assert($goodErrors === [], 'FORM-004: a valid nonce and valid data produce no error');

// FORM-001/FORM-003/FORM-005: render the form and check the markup.
$view   = new FormView($validator, $form);
$markup = $view->render();

wwp_form_smoke_assert(str_contains($markup, '&lt;script&gt;'), 'FORM-001: the rendered value is escaped');
wwp_form_smoke_assert(!str_contains($markup, '<script>alert(1)</script>'), 'FORM-001: the rendered value is not raw HTML');
wwp_form_smoke_assert(!str_contains($markup, 'S3cret!'), 'FORM-005: the password is never re-rendered');
wwp_form_smoke_assert(str_contains($markup, '<form'), 'render() produces a <form> tag');
wwp_form_smoke_assert(str_contains($markup, 'name="wwp_smoke_nonce"'), 'render() includes the nonce field');

if ($failed > 0) {
    exit(1);
}

fwrite(STDOUT, "OK wonderwp/form Integration smoke-form-render-validate\n");
