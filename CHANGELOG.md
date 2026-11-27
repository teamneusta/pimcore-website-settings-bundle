# Changelog

## Unreleased

- Add the bundle
- Add the `WebsiteSettingReader` with a getter per Pimcore type and `get()` for a `ValueFormat`
- Add the formats `IntValue`, `FloatValue`, `StringList`, `IntList`, `DateValue`, `EnumValue`, `UrlValue`, `EmailValue`,
  `AssetOf`, `DocumentOf` and `ObjectOf`
- Add the `WebsiteSettingWriter`
- Add the `#[Setting]` attribute, `DescribedWebsiteSetting` with `DescribedByAttribute` and `LocalizedText`
  to describe the website settings of a project
- Add the `SettingCatalog` of the enums configured in `enums`, validated when the container is built
- Add the decorators of the reader: getter verification (`verify_getters`), the `WebsiteSettingReadEvent` (`events`)
  and the environment restriction (`restrict_environments`), and `AbstractWebsiteSettingReaderDecorator` for your own
- Add the `WebsiteSettingAuditor` and the command `neusta:website-settings:audit` to check the stored settings,
  with the output formats `table`, `json`, `gitlab` and `github`
- Add the documentation of the website settings in the Admin UI Classic, fed by a JSON endpoint
- Add the Twig function `website_settings()`
- Optionally deprecate or remove Pimcore's Twig function `pimcore_website_config()` (`pimcore_website_config`)
- Add `default` and `deprecated` to `#[Setting]`, and `attribute()` to read attributes of the project on a case
  and in the `ReadContext`
- Add `Test\InMemoryWebsiteSettingReader` and `Test\WebsiteSettingAssertions` for the tests of projects
- Add `AddWebsiteSettingsMigration` and `MigratesWebsiteSettings` to add and delete website settings in Doctrine migrations
- Reject saving a described setting with an invalid value, in the backend and in code (`validate_on_save`)
- Add a PHPStan extension that reports reads with a getter or format that does not fit the description of a setting,
  reads of deprecated settings and names backed by int, and optionally the use of Pimcore's API for website settings
- Add `Reader\ReadsWebsiteSetting` to mark the methods of a project's own reader for the PHPStan extension,
  with `classParameter` for the class of an element a typed getter reads
- Remove `null` from the type of a read of a setting with a `default` in the PHPStan extension
- Add a panel to the Symfony profiler with the website settings read and written, and hints from their descriptions
- Add `Test\WithWebsiteSetting` to store website settings in kernel tests of teamneusta/pimcore-testing-framework
