# Changelog

## Unreleased

- Add the bundle
- Add the `WebsiteSettingReader` with a getter per Pimcore type and `get()` for a `ValueFormat`
- Add the formats `IntValue`, `FloatValue`, `StringList`, `IntList`, `DateValue`, `AssetOf`, `DocumentOf` and `ObjectOf`
- Add the `WebsiteSettingWriteRepository`
- Add the `#[Setting]` attribute, `DescribedWebsiteSetting` with `DescribedByAttribute` and `LocalizedText`
  to describe the website settings of a project
- Add the `SettingCatalog` of the enums configured in `enums`, validated when the container is built
- Add the decorators of the reader: getter verification (`verify_getters`), the `WebsiteSettingReadEvent` (`events`)
  and the environment restriction (`restrict_environments`), and `AbstractWebsiteSettingReaderDecorator` for your own
- Add the `WebsiteSettingAuditor` and the command `neusta:website-settings:audit` to check the stored settings
- Add the documentation of the website settings in the Admin UI Classic, fed by a JSON endpoint (`config/routes.php`)
- Add `AddWebsiteSettingsMigration` and `MigratesWebsiteSettings` to add and delete website settings in Doctrine migrations
