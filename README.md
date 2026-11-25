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
