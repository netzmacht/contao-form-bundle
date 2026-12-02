Netzmacht Contao Form Bundle
============================

This bundle enables the power of Symfony forms in your Contao project.

The purpose if not (yet) to provide a fully replacement of Contao Core form handling but to enable you to use form 
configurations (form generator, data containers) in your application. 

Features
--------

 - Enables the symfony form component in your application
 - Provides a FormGeneratorType to use form based on the backend
 - Provides a HtmlType to add plain html to a form
 - Provides a backend form theme
 - Adds option for the widget allowing to define `class`, `fe_class`, `be_class` css attributes

Requirements: Contao 5.7 or 6, PHP 8.3+, `netzmacht/contao-toolkit` 4.1 or 5.
 
### Form generator

If you want to use the form generator to configure your symfony forms - you can do it. This extension
ships a FromGeneratorType.

**Usage**

```php
// Symfony form generator, provided as service form.factory
$form = $formFactory->create(Netzmacht\ContaoFormBundle\Form\FormGeneratorType::class, null, ['formId' => 5]);

// That's all. Now you can use a symfon form having your form generator form fields.

```

Supported form fields: `checkbox`, `explanation`, `fieldsetStart`/`fieldsetStop`, `hidden`, `html`, `password`,
`radio`, `range`, `select`, `submit`, `text`, `textarea` and `upload`.

Options:

 - `formId` (required): The ID of the form
 - `ignore`: Types of form fields which are not added to the form
 - `ignoreUnsupported` (default `true`): Unsupported form fields are skipped. Pass `false` to get an exception
   instead

### DCA forms

If you want to create forms based on the data container arrays - you can do it. The extension ships a DcaFormType.

**Usage**

```php
// Symfony form generator, provided as service form.factory
assert($dc instanceof Contao\DataContainer);
$form = $formFactory->create(
    Netzmacht\ContaoFormBundle\Form\DcaFormType::class, 
    null, 
    ['dataContainer' => 'tl_content', 'fields' => ['text'], 'driver' => $dc]
);
```

**Warning** The support for dca forms is experimental and might have some unforseen issues. It's highly recommended to 
pass the data container driver as callbacks might need them. Following types are supported so far:

 - `checkbox`, `checkboxWizard`
 - `inputUnit`
 - `keyValueWizard`
 - `listWizard`
 - `password`
 - `radio`
 - `select`
 - `text`
 - `textarea`

### Custom mappers

The fields of the form generator and of a data container are mapped to Symfony form types by mappers. To support
another field type or to change how a field is mapped, implement
`Netzmacht\ContaoFormBundle\Form\FormGenerator\FormFieldMapper` (form generator) or
`Netzmacht\ContaoFormBundle\Form\DcaForm\WidgetMapper` (DCA forms) in a service with autoconfiguration enabled.
The service is registered automatically.

The first mapper supporting a field is used. The mappers of this bundle have the priority `0`, give your mapper a
higher priority to be checked before them:

```php
use Netzmacht\ContaoFormBundle\Form\FormGenerator\FormFieldMapper;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(priority: 10)]
final class MyTextFieldMapper implements FormFieldMapper
{
    // ...
}
```

Without autoconfiguration, tag the service by `netzmacht.contao_form.form_generator.mapper` or
`netzmacht.contao_form.dca_form.mapper` and pass the priority as attribute `priority` of the tag.

### Backend form theme

This bundle also provides a form theme for the Contao backend. You can enable it in your twig template where the form is
used:

```twig
{% form_theme form '@NetzmachtContaoForm/form/contao_backend.html.twig' %}
{{ form(form) }}
```

### Frontend form theme

The frontend form theme renders the fields like the form fields of Contao 5, so the CSS of a Contao theme applies:

```twig
{% form_theme form '@NetzmachtContaoForm/form/contao_frontend.html.twig' %}
{{ form(form) }}
```

Both form themes mark an invalid field by `aria-invalid` and refer to the help text and the error by
`aria-describedby`.

### CSS attributes

Inside the form theme you can use additional classes to add specific styles, this is done by the `contaoWidget` option 
inside a FormType, there is a generic key `class` and context specific keys for frontend 
`fe_class` and backend `be_class`:

```php
$builder
    ->add(
        'field',
        FieldType::class,
        [
            'contaoWidget' => ['class' => 'generic-class', 'be_class' => 'clr w50', 'fe_class' => 'frontend-class'],
        ]
    )
```

### Input filtering

Be aware that the **Contao input sanitizing is bypassed by default**. If you need the data filtered, especially when 
using it in legacy context (f.e. Contao templates) you can filter the data by using the provided input filter
`Netzmacht\ContaoFormBundle\Filter\ContaoInputFilter` which is provided as service `netzmacht.contao_form.input_filter`.

The filter behaves like the installed Contao version: Contao 5 encodes the input, Contao 6 stores the raw input and
only sanitizes the HTML of fields allowing HTML.

### Upload handler

By default the uploaded file is available as `UploadedFile` instance in the form data. If you want to apply the 
configured setting form the form field, you might use the `Netzmacht\ContaoFormBundle\Form\FormGenerator\UploadHandler` 
class provided as service `netzmacht.contao_form.form_generator.upload_handler`.

Roadmap
-------

 - Support popular 3rd party form fields
 
Known limitations
-----------------

 - Unsupported form fields are ignored by default (form generator), see the option `ignoreUnsupported`
 - Submit buttons with images are not supported.
