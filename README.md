# WonderWp Form Component

Form definition, Form Types, Form Validation, Form View 

## Documentation

Documentation about the form component can be found [here](http://wonderwp.net/Framewok_components/Forms/The_Form_Builder.html).

## Testing

### Unit (CI)

```bash
composer install
composer test
```

### Integration (real WordPress — any host project)

From the root of a WordPress project that requires the package (prefix with `ddev` under DDEV). The smoke script builds a form, validates it and renders it against real WordPress functions.

```bash
wp eval-file vendor/wonderwp/form/tests/Integration/smoke-form-render-validate.php
```

Testing strategy: [wonderwp/docs/testing.md](https://github.com/wonderwp/wonderwp/blob/chore/deps-max/docs/testing.md)
