# Pimcore Website Settings Bundle

Typed, documented and audited website settings for Pimcore.

## Requirements

- PHP 8.3, 8.4 or 8.5
- Pimcore 11.5, 12.3 or 2026, with Symfony 6.4 or 7.4
- The backend documentation needs the Admin UI Classic (Pimcore 11 and 12)

## Installation

1.  **Require the bundle**

    ```shell
    composer require teamneusta/pimcore-website-settings-bundle
    ```

2.  **Enable the bundle**

    Add the bundle to your `config/bundles.php`:

    ```php
    Neusta\Pimcore\WebsiteSettingsBundle\NeustaPimcoreWebsiteSettingsBundle::class => ['all' => true],
    ```

## Reading website settings

Inject `Neusta\Pimcore\WebsiteSettingsBundle\WebsiteSettingReader` (service id `neusta_pimcore_website_settings.reader`).
It has one getter per Pimcore type, so the type is stated once, at the call site:

```php
use Neusta\Pimcore\WebsiteSettingsBundle\WebsiteSettingReader;

final class MaintenanceService
{
    public function __construct(
        private readonly WebsiteSettingReader $websiteSettings,
    ) {
    }

    public function isMaintenanceMode(): bool
    {
        return $this->websiteSettings->getBool('maintenance_mode') ?? false;
    }
}
```

The getters are `getBool()`, `getString()`, `getAsset()`, `getDocument()` and `getObject()`.
Each returns `null` if the setting does not exist and throws `Exception\TypeMismatch` if it is stored with another type.

The name may also be a case of a string-backed enum, resolved via `->value`:

```php
enum WebsiteSetting: string
{
    case MaintenanceMode = 'maintenance_mode';
}

$this->websiteSettings->getBool(WebsiteSetting::MaintenanceMode);
```

### Formats

A stored value often means more than its Pimcore type, e.g. a text holding a number or a list of ids.
Read it with `get()` and a `ValueFormat`:

```php
use Neusta\Pimcore\WebsiteSettingsBundle\Format\DateValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntList;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\ObjectOf;
use Pimcore\Model\DataObject\Folder;

$maxItems = $this->websiteSettings->get('max_items', new IntValue());                 // ?int
$productIds = $this->websiteSettings->get('featured_product_ids', new IntList());     // ?list<int>
$saleEnd = $this->websiteSettings->get('sale_end', new DateValue('d.m.Y'));           // ?DateTimeImmutable
$folder = $this->websiteSettings->get('product_folder', new ObjectOf(Folder::class)); // ?Folder
```

| Format                    | Stored as  | Result                    | Example value  |
|---------------------------|------------|---------------------------|----------------|
| `IntValue`                | `text`     | `int`                     | `42`           |
| `FloatValue`              | `text`     | `float`                   | `19.5`         |
| `StringList($separator)`  | `text`     | `list<string>`            | `foo, bar`     |
| `IntList($separator)`     | `text`     | `list<int>`               | `1, 2, 3`      |
| `DateValue($format)`      | `text`     | `DateTimeImmutable`       | `2026-11-26`   |
| `AssetOf($class)`         | `asset`    | instance of `$class`      |                |
| `DocumentOf($class)`      | `document` | instance of `$class`      |                |
| `ObjectOf($class)`        | `object`   | instance of `$class`      |                |

`get()` returns `null` if the setting does not exist or holds an empty text. It throws `Exception\TypeMismatch` if
the setting is stored with another type than the format's, and `Exception\InvalidValue` if the format cannot convert
the value at all (a non-numeric text for `IntValue`, an element of another class for `ObjectOf`).
Converting is lenient where a meaningful value remains: `IntValue` cuts off decimals, `IntList` drops parts that are
not numeric, `DateValue` lets an overflowing date like `31.02.2026` roll over.
All exceptions of the bundle implement `Exception\WebsiteSettingException`.

Your own formats are classes implementing `ValueFormat`:
`type()` is the stored Pimcore type, `convert()` interprets the value, `validate()` checks it strictly
and `accepts()` tells which declared formats it can read.

### Site and language

Every getter takes the same optional arguments `$language`, `$siteId` and `$fallbackLanguage`:

```php
$this->websiteSettings->getString('shop_name', language: 'de');
$this->websiteSettings->get('max_items', new IntValue(), siteId: 3);
```

- **Without `$siteId` and `$fallbackLanguage`**, the setting is read from Pimcore's cached website config of the
  current site (`Pimcore\Config::getWebsiteConfigValue()`), including Pimcore's handling of the edit mode.
  This is fast, but Pimcore's cache stores an unset `text` as `""` and an unset `bool` as `false`,
  and drops element settings whose element no longer exists.
- **As soon as either is given**, the setting is looked up directly and uncached (`WebsiteSetting::getByName()`),
  so another site's settings or a fallback language can be read. Here, an unset `text` is `null`.

## Writing website settings

Inject `Neusta\Pimcore\WebsiteSettingsBundle\WebsiteSettingWriteRepository`
(service id `neusta_pimcore_website_settings.write_repository`), e.g. in a migration:

```php
use Neusta\Pimcore\WebsiteSettingsBundle\Data;
use Neusta\Pimcore\WebsiteSettingsBundle\Identifier;
use Neusta\Pimcore\WebsiteSettingsBundle\WebsiteSetting;

$this->websiteSettings->save(new WebsiteSetting(
    new Identifier('maintenance_mode', siteId: null, language: null),
    Data::bool(true),
));

$this->websiteSettings->delete(new Identifier('maintenance_mode', siteId: null, language: null));
```

`Data` has one named constructor per type: `bool()`, `text()`, `asset()`, `document()` and `object()`.
Site and language of the `Identifier` are matched exactly: saving a site-specific setting never overwrites the global
one, even though reading falls back from one to the other.

Saving and deleting clear Pimcore's runtime caches, so a read within the same request sees the change.
One gap remains on the direct path: Pimcore caches which row a name, site and language resolved to.
If a direct read fell back to the global row before a more specific row is saved in the same request,
a later direct read for that site and language still returns the global row.

## Describing website settings

Describe every setting of your project on a string-backed enum. Each case gets a `#[Setting]` attribute,
the enum implements `DescribedWebsiteSetting` with the trait `DescribedByAttribute`:

```php
use Neusta\Pimcore\WebsiteSettingsBundle\DescribedByAttribute;
use Neusta\Pimcore\WebsiteSettingsBundle\DescribedWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntValue;
use Neusta\Pimcore\WebsiteSettingsBundle\LocalizedText;
use Neusta\Pimcore\WebsiteSettingsBundle\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use Symfony\Component\Translation\TranslatableMessage;

enum SettingGroup
{
    case General;
}

enum WebsiteSetting: string implements DescribedWebsiteSetting
{
    use DescribedByAttribute;

    #[Setting(
        description: 'Shows the maintenance page instead of the shop.',
        type: Type::Bool,
        group: SettingGroup::General,
        environments: ['prod'],
    )]
    case MaintenanceMode = 'maintenance_mode';

    #[Setting(
        description: new LocalizedText(en: 'The name of the shop.', de: 'Der Name des Shops.'),
        type: Type::Text,
        localized: true,
    )]
    case ShopName = 'shop_name';

    #[Setting(
        description: new TranslatableMessage('website_settings.max_items', domain: 'admin'),
        format: new IntValue(),
        required: true,
    )]
    case MaxItems = 'max_items';
}
```

| Argument       | Meaning                                                                                       |
|----------------|-----------------------------------------------------------------------------------------------|
| `description`  | For editors, who cannot see the code; state the fallback if the setting is missing.           |
| `type`         | The stored Pimcore type; may be omitted if a `format` is given.                               |
| `format`       | The `ValueFormat` the setting is read with, see [Formats](#formats).                          |
| `group`        | Any enum case to group the settings by topic.                                                 |
| `localized`    | One value per language is expected.                                                           |
| `siteSpecific` | Values per site are expected.                                                                 |
| `required`     | A missing or empty value is an error, there is no fallback.                                   |
| `environments` | The kernel environments the setting may be active in, empty for all.                          |

The description is a plain string, a `LocalizedText` with one text per locale (named arguments, falling back from
`de_CH` to `de` to the first text), or any other `TranslatableInterface` like Symfony's `TranslatableMessage`.

Then list the enum in the bundle configuration:

```yaml
# config/packages/neusta_pimcore_website_settings.yaml
neusta_pimcore_website_settings:
    enums:
        - App\WebsiteSetting
    # optional: validates the environments of the settings against this list
    environments: [dev, test, prod]
```

The enums are validated when the container is built (e.g. by `cache:warmup` or `lint:container`): every enum must
implement `DescribedWebsiteSetting` and be backed by string, every case needs a valid `#[Setting]`,
a name must not be used twice and the environments must be listed in `environments` (if given).

`Neusta\Pimcore\WebsiteSettingsBundle\SettingCatalog` (service id `neusta_pimcore_website_settings.catalog`) gives
access to the described settings: `all()` returns every case, `find()` looks up the case of a name.

## Contribution

Feel free to open issues for any bug, feature request, or other ideas.

Please remember to create an issue before creating large pull requests.

### Local Development

To develop on your local machine, the vendor dependencies are required.

```shell
bin/composer install
```

We use composer scripts for our main quality tools. They can be executed via the `bin/composer` file as well.

```shell
bin/composer cs:fix
bin/composer phpstan
bin/run-tests
```

The tests run against Pimcore 2026 by default. Pimcore 12 and 2026 need a license: copy `compose.override.yaml.dist`
to `compose.override.yaml` and fill in your values. To switch the Pimcore version:

```shell
bin/switch-pimcore-version 11   # or 12, 2026
```
