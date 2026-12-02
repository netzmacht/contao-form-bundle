# Changelog

## [2.1.0] - Unreleased

### Breaking changes

 - Drop support for Contao 4.13 and Contao < 5.7, Contao `^5.7 || ^6.0` is required
 - Drop support for `netzmacht/contao-toolkit` 3 and 4.0, `^4.1 || ^5.0` is required
 - Drop support for PHP 8.2 and Symfony 5.4, PHP `^8.3` and Symfony `^7.4 || ^8.0` (as required by Contao) are
   required
 - `ContaoInputFilter`, `WidgetClassExtension`, `RichTextExtension` and `ContaoRequestTokenExtension` require
   Contao's `Contao\CoreBundle\Routing\ScopeMatcher` instead of the toolkit `RequestScopeMatcher`, which is removed
   in toolkit 5
 - Remove the `google+` rgxp validation which is not available in Contao 5 anymore. Fields using
   `rgxp => 'google+'` are now passed to the `addCustomRegexp` hook
 - `DcaFormType` requires `Netzmacht\Contao\Toolkit\Dca\DcaManager` instead of the toolkit `Manager`

### Added

 - Support Contao 6, Symfony 8 and `netzmacht/contao-toolkit` 5. With Contao 6 the `ContaoInputFilter` behaves like
   Contao 6 does: the input is not encoded anymore, only the HTML of fields allowing HTML is sanitized
   (`decodeEntities` and `useRawRequestData` are ignored). The rich text editor uses HugeRTE of Contao 6
 - Accessibility of the form themes: a field refers to its help text and its error by `aria-describedby`, an invalid
   field is marked by `aria-invalid="true"`
 - Support the DCA widgets `listWizard` and `keyValueWizard` by the new form types `ListWizardType` and
   `KeyValueWizardType`. The data uses the format of Contao, empty entries are removed (for the key value wizard rows
   without key unless `allowEmptyKeys` is set) and a serialized value of a record is deserialized. The backend form
   theme uses the `contao--row-wizard` controller of Contao 5.6+ to add, copy, delete and sort the rows. Older
   versions render an empty row to add an entry per submit
 - The Twig function `contao_form_backend_icon()` renders an icon of the backend theme in every supported Contao
   version
 - Support the DCA widget `inputUnit` by the new form type `InputUnitType`. The data uses the format of Contao
   (`value`/`unit`), a serialized value of a record is deserialized. Like Contao, `mandatory`, `rgxp`, `minlength` and
   `maxlength` apply to the text field and the options are the units. The backend form theme renders it like Contao
 - `DcaFormType` uses the `default` of the fields if the form is created without data, like Contao does for a new
   record. A closure is called with the data container driver
 - Insert tags in the default value (`value`) of a form generator field are replaced like Contao does it
 - Map the `range` form field of the form generator to the `RangeType`. `minval`, `maxval` and `step` are rendered as
   attributes like Contao does, the range is validated on the server as well
 - Form generator and DCA mappers implementing `FormFieldMapper` or `WidgetMapper` are registered by autoconfiguration.
   The first supporting mapper is used, the mappers of the bundle have the priority `0`, so a mapper with a higher
   priority (e.g. `#[AsTaggedItem(priority: 10)]`) replaces them
 - Support multiple files of the form generator upload field (`multipleFiles`, Contao 5.7+). Every file is validated,
   `UploadHandler::handleForm()` returns a list of results for such a field
 - The upload field of the form generator is validated like Contao does it by the new `Upload` constraint: the file
   name has to be valid, images must not exceed the maximum image width and height of the form field (or the
   `imageWidth` and `imageHeight` settings) and SVG files are sanitized by `enshrined/svg-sanitize` `^1.0`. Version
   `0.22` is affected by security advisories, so Contao versions requiring it are not supported. Only Contao 5.3.52+
   and 5.7.14+ can be installed, the branches 5.4 to 5.6 require `0.22`
 - The backend form theme supports the dynamic features of the Contao backend. New keys of the option `contaoWidget`:
   - `chosen`: searchable select menu like `eval.chosen` (`contao--choices` since Contao 5.5, class `tl_chosen` before)
   - `check_all`: "select all" for an expanded multiple choice (`contao--check-all` since Contao 5.7,
     `Backend.toggleCheckboxGroup()` before)
   - `color_picker`: color picker like `eval.colorpicker` (`contao--color-picker`, Contao 5.5+ only)
   - `autogrow`: a textarea without rich text editor grows with its content (`contao--textarea-autogrow`, Contao 5.7+,
     enabled by default)
 - Forms built from a DCA pass the features on where the widget supports them: `eval.chosen` of a select menu,
   `eval.colorpicker` of a text field and `eval.autogrow` of a textarea. A list of checkboxes offers "select all" unless
   its options are grouped, like in the Contao backend
 - Every backend field stores the scroll position on focus (`contao--scroll-offset`), and a field with errors is the
   scroll target after submitting

### Changed

 - The `Rgxp` constraint accepts named arguments, passing an options array is still supported
 - Use named arguments for the `Length` constraint
 - The fields of the `FieldsetType` option `fields` pass their options by the key `options`
 - `UploadHandler` logs to the Contao channel `contao.files` (service `monolog.logger.contao.files`) like Contao's
   upload field instead of passing a `ContaoContext`. The token checker is injected by the service definition

### Deprecated

 - Passing the options of a field of the `FieldsetType` option `fields` by the key `attr` is deprecated, use
   `options` instead

### Fixed

 - Pass all template variables required by Contao 5 to the rich text editor template so that TinyMCE gets initialized
 - Use the configured `minlength` instead of `maxlength` for the `minlength` attribute of form generator fields
 - The `Rgxp` constraint is validated again. It was assigned to no validation group, so the Contao rgxp rules were
   never checked. **Input which was accepted so far may now be rejected.**
 - `RgxpValidator` could not be created with Symfony 7 because it reset the validator context in its constructor
 - Use Contao's error messages for the `digit_*`, `friendly` and `fieldname` rgxp
 - Support values transformed by a form type (e.g. numbers of a `NumberType`, dates of a `DateType`) in the
   `RgxpValidator`
 - Mandatory fields are validated on the server. The `Required` constraint used so far is ignored outside of a
   `Collection` constraint, so only the `required` HTML attribute was checked. Form generator and DCA forms now use
   `NotBlank`. **Input which was accepted so far may now be rejected.**
 - A form generator form with an upload field could not be created as the `File` constraint was nested in an array.
   Like Contao, the allowed extensions of the upload field are checked by the `extensions` option of the `File`
   constraint, the mime type of the file is not checked
 - The option `ignoreUnsupported: false` of the `FormGeneratorType` throws an exception for an unsupported form field,
   including the fields of a fieldset. The option was not evaluated so far
 - `DcaFormType` can be used without the option `fields` again, so all fields or the fields filtered by `callback`
   are used. A field given by `fields` which is not defined in the data container throws a meaningful exception
 - Only the first supporting mapper builds a field of a DCA form
 - Fields of a DCA form without a `sql` definition caused a warning if their value was `null`
 - `eval.minlength` of `0` adds no `minlength` attribute and constraint to a DCA form field
 - Options of DCA select, radio and checkbox fields are interpreted like Contao does: groups are kept, associative
   options use their keys as values, `reference` is applied and options with the same label are no longer lost. The
   choices are indexed by value and labelled by the `choice_label` option
 - `UploadHandler` does not overwrite a file uploaded in the same request if `doNotOverwrite` is enabled. The cached
   folder scan missed files stored before, so a third file with the same name overwrote the second one
 - `UploadHandler` synchronizes a stored file with the DBAFS again. `Dbafs::shouldBeSynchronized()` got the absolute
   path of the folder instead of the path of the file relative to the project, so files were never synchronized
 - `UploadHandler` stores a file in the upload folder if `useHomeDir` is enabled but the frontend user has no home
   directory, like Contao does. An exception was thrown so far

### Changed (frontend theme)

 - **The markup of the frontend form theme changed** to match the form fields of Contao 5. Custom CSS might need an
   update:
   - The wrapper has the classes `widget widget-<type>` (e.g. `widget-text`, `widget-select`, `widget-checkbox`),
     the CSS class of the widget and `mandatory` and `error`
   - The label is no longer wrapped in `<h3>`. The error (`<p class="error">`) is shown before the field, the help
     text (`<p class="help">`) after it
   - The fields have the classes of Contao (`text`, `textarea`, `select`, `checkbox`, `radio`, `upload`, `range`)
     instead of `widget-text`, `widget-textarea` and `widget-select`
   - Lists of checkboxes and radio buttons are rendered as fieldset (`checkbox_container`, `radio_container`) with a
     legend
   - The submit button is wrapped in `<div class="widget widget-submit">` without `submit_container` and has the
     class `submit`. The fieldset has no class `widget-fieldset` anymore

### Changed (backend theme)

 - Toggleable fieldsets use the `contao--toggle-fieldset` Stimulus controller instead of the deprecated
   `AjaxRequest.toggleFieldset()`. The legend contains a button like in the Contao backend
 - `WidgetClassExtension` requires `BackendFeatures`, which detects the installed Contao version (`contao/core-bundle`,
   in the mono repository `contao/contao`). If the version is unknown, all features are enabled
 - The frontend form theme no longer calls `AjaxRequest.toggleFieldset()`, the backend script is not available in the
   frontend. The option `toggleable` only affects the backend theme

### Removed

 - Remove the obsolete `getExtendedType()` methods of the form type extensions, `getExtendedTypes()` is used instead
 - Remove the dependency `webmozart/path-util` which is abandoned, `symfony/filesystem` is used instead
 - Remove the `HelpMessageExtension` and its service `netzmacht.contao_form.extension.help_message`. The `help`
   option is provided by Symfony itself, the view variable `help` is `null` instead of `''` if no help is given

### [2.0.0] - 2022-08-17

### Changed

 - Use `contaoWidget` instead of `widget`for Contao settings
 - Introduce an own implementation of the fieldset type
 - Make all classes final

### [1.4.0] - 2022-01-18

### Changed

 - Bump dependencies for Contao and Symfony
 - Use `Symfony\Contracts\Translation\TranslatorInterface` insteadof `Symfony\Component\Translation\TranslatorInterface`
 - Use `Contao\CoreBundle\Framework\ContaoFramework` insteadof `Contao\CoreBundle\Framework\ContaoFrameworkInterface`

### [1.3.0] - 2020-11-24

### Added

 - Add experimental support for dca form mapping (checkbox, password, radio, select, textarea, text widgets)
 - Provide an `Rgxp` constraint based on symfony constraints
 - Recognize `rgxp` for form field model (Custom `rgxp` not supported)

### [1.2.1] - 2020-11-09

### Removed

 - Remove token storage alias but utilize crsrf token provider

### [1.2.0] - 2020-04-03

### Improvements

 - Auto detect if Contao request token should be added

### Added

 - Add new form type `ContaoRequestTokenType`
 
### Fixed

 - Support csrf token handling for Contao 4.4 and later on


## [1.1.1] - 2019-09-02

### Fixed

 - Remove dependency of contao.csrf.token_manager which isn't available in Contao 4.4
 - Force `clear:both` for button rows
 
## [1.1.0] - 2019-07-27

### Added

 - Render mandatory hint in the `contao_backend` theme
 - Add `toggleable` option for fieldsets
 - Backport `help` message option from Symfony 4.1
 - Add `rte` option for `TextAreaType` to support RTE in the Contao backend 
 - Add widget option for every form type allowing to define `class`, `fe_class`, `be_class` css attributes
 - Add class `Netzmacht\ContaoFormBundle\Form\FormGenerator\UploadHandler` and service 
   `netzmacht.contao_form.form_generator.upload_handler` to handle form uploads
 - Add File constraint for uploaded files recognizing supported extensions and max size settings
 - Added `contao_request_token()` function for twig
 - Add `contao_frontend` form theme
 
### Changed

 - Apply `tl_edit_form` and `tl_formbody_edit` wrapper in `form_start` and `form_end` blocks instead of in block `form`

## [1.0.2] - 2019-06-20

### Fixed

 - Fix form_themes setting. View template has to be a relative path to a defined 

## [1.0.1] - 2019-02-05 

## Added
 
 - Recognize size option for selects with multiple attribute

### Fixed

 - Do not include invisible form fields
 - Fix choices group for multiple select fields

[2.1.0]: https://github.com/netzmacht/contao-form-bundle/compare/2.0.3...master
[1.3.0]: https://github.com/netzmacht/contao-form-bundle/compare/1.2.1...1.3.0
[1.2.1]: https://github.com/netzmacht/contao-form-bundle/compare/1.2.0...1.2.1
[1.2.0]: https://github.com/netzmacht/contao-form-bundle/compare/1.1.1...1.2.0
[1.1.1]: https://github.com/netzmacht/contao-form-bundle/compare/1.1.0...1.1.1
[1.1.0]: https://github.com/netzmacht/contao-form-bundle/compare/1.0.2...1.1.0
[1.0.1]: https://github.com/netzmacht/contao-form-bundle/compare/1.0.1...1.0.2
[1.0.1]: https://github.com/netzmacht/contao-form-bundle/compare/1.0.0...1.0.1
