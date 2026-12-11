# Import config data

Import configuration values in Magento in an automated way instead of manually clicking through the store configuration.

## Usage

```bash
$ php bin/magento config:data:import --help
 Usage:
  config:data:import [--base[="..."]] [-m|--format[="..."]] folder environment

 Arguments:
  folder                           Import folder name
  environment                      Environment name. SubEnvs separated by slash e.g.: development/osx/developer01

 Options:
  --base (-b)                      Base folder name (default: "base")
  --format (-m)                    Format: yaml, json (Default: yaml)
  --no-cache                       Do not clear cache after config data import.
  --recursive (-r)                 Recursively go over subdirectories and import configs.
  --prompt-missing-env-vars (-p)   Prompt in interactive mode when environment variables are found but not configured (Default: true, disable with "=0")
  --allow-empty-directories (-e)   Do not throw error if import directories are empty.
  --lock (-l)                      Additionally lock imported values in app/etc/config.php (read-only in Admin).
  --fail-on-error                  Import nothing and return an error code when a value cannot be imported.
```

:exclamation: Only use the `no-cache` option if you clear the cache afterwards, e.g. in a deployment process. Otherwise the changes will have no effect.


## Folder Setup

To import the Magento configuration you'll need to setup a specific folder structure in the root directory of your Magento installation:

```
magento_root
├── app
├── bin
│   └── magento
├── config
│   └── store
│       ├── base
│       │   ├── allowsymlinks.yaml
│       │   └── general.yaml
│       ├── dev
│       │   ├── admin.yaml
│       │   └── therouv
│       │       └── web.yaml
│       ├── production
│       │   └── web.yaml
│       └── staging
│           └── web.yaml
├── lib
└── pub
```

To import the Magento configuration settings for ([@therouv](https://github.com/therouv)), you would run the following command in the "magento_root" directory:

```bash
php bin/magento config:data:import config/store dev/therouv
```

The files in the `base` folder will always be imported (if they exist), regardless of which environment parameter has been passed. If the base and environment configurations have the same configuration field set, then the environment value for that configuration will overwrite the base configuration.

Within a folder, the files are imported in alphabetical order of their path. If two of them set the same configuration field, the value of the file that comes later is used.

### Theme code substitution

If you do not want to store hard-coded theme IDs in your files, but rather the theme code, you can use placeholders for theme codes in the configuration files. This is done with the notation `%theme(path)%` (make sure to put quotes around it).

For example, this might be the content of your config file:

```
design/theme/theme_id:
  default:
    0: '%theme(frontend/Vendor/theme)%'
```

Always use theme path that is defined as component name in the `registration.php` file of your theme (including the area (e.g. `frontend`) in front), e.g. `frontend/Vendor/theme` and never `Vendor/theme`.

### Environment Variables substitution

If you do not want to store your secrets in version control, you can use placeholders for environment variables in the configuration files. This is done with the notation `%env(ENV_VAR_NAME)%` (make sure to put quotes around it).

For example, this might be the content of your config file:

```
vendorx/general/api_key:
  default:
    0: '%env(VENDORX_API_KEY)%'
```

You can then set the environment variable `VENDORX_API_KEY` in your CI/CD configuration to the secret API key. 

The name of the environment variable has to consist of at least three characters `A-Z`, `0-9` or `_` and must not start with `PHP_`, `HTTP_`, `SERVER_`, `SCRIPT_`, `QUERY_` or `DOCUMENT_`. A placeholder with any other name, e.g. `%env(my_var)%`, is not resolved: it is imported as it is, and the import prints a note about it.

If the environment variable is not set and the command runs on a terminal, the import asks you for the value. Switch that off with `--prompt-missing-env-vars=0` (or `=false`). Without a terminal, e.g. in a deployment, the import never asks. A value whose environment variable is missing is reported and not imported.

### Encryption Value Substitution

For importing encrypted configuration data, such as passwords and API keys, into fields utilizing Magento's `\Magento\Config\Model\Config\Backend\Encrypted` backend model, use `%encrypt(value)%` (make sure to put quotes around it) placeholder within your configuration files.

For example, this could be the content of your configuration file:

```
payment/provider/secret_key:
  default:
    0: '%encrypt(mySecretKey)%'
```

You can also combine the placeholder with an environment variable, so the secret itself never has to be stored in your repository. The environment variable is resolved first and its value is then encrypted:

```
payment/provider/secret_key:
  default:
    0: '%encrypt(%env(VENDORX_SECRET_KEY)%)%'
```

:exclamation: It is generally not recommended to store sensitive data in your GIT repository but instead keep it securely in the environment's database. Please use this option with caution and at your own risk.

### Delete Config

Sometimes, it might be helpful to be able to delete certain config values and get back to the default behavior. To do so, your config value has to be a magic-ish string. 

```yaml
vendorx/general/api_key:
  default:
    0: "!!DELETE"
```

### Keep Config

To ensure that a specific configuration value will not be changed by the config importer, please use the following string as configuration value:

```yaml
vendorx/general/api_key:
  default:
    0: "!!KEEP"
```

This is helpful when you've got the same settings across different environments but want to keep one environment ( `X` env) unchanged without showing the exact value in the config file. It's a common scenario, especially when dealing with sensitive data. You really should only keep that kind of info in the environment’s database, not in your GIT repo.

### If-Not-Set Modifier

To import a configuration value only when no value has been stored for the path yet, add the `if: not-set` modifier to the config path. This is useful to seed initial configuration for third-party extensions (similar to `<default>` values in a `config.xml`) without overwriting values that were already changed in the environment:

```yaml
path/to/config:
  if: not-set
  default:
    0: 1
```

If a value for the path/scope combination already exists in the `core_config_data` table, the import reports `SKIPPED (already set)` and leaves the existing value untouched. Only actual database values count as "set" — defaults from `config.xml` or values in `app/etc/config.php` do not.

The modifier applies to all scopes declared for the config path. If a later environment file re-declares the same path without the modifier, the value is imported unconditionally.

### Lock Config

By default, imported values are written to the database (`core_config_data`) and remain editable in the Admin panel. If you want to additionally lock the values so they become **read-only in Admin**, use the `--lock` option:

```bash
php bin/magento config:data:import config/store production --lock
```

This writes the imported values to both the database **and** `app/etc/config.php`. Values stored in `config.php` take precedence over database values and appear greyed out (non-editable) in Admin > Stores > Configuration.

After writing the file, the import updates Magento's configuration hash, like `config:set --lock-config` does. You do not have to run `app:config:import` afterwards.

:exclamation: If `app/etc/config.php` already contained changes that were not imported yet (for example a new version of the file from your repository), the hash is left untouched and the import tells you so. Run `app:config:import` or `setup:upgrade` in that case, otherwise Magento keeps answering with "The configuration file has changed".

:exclamation: When using `--lock` together with `!!DELETE`, the value is removed from the database but **not** from `config.php`. If the value was previously locked, you need to remove it from `app/etc/config.php` manually.

:exclamation: The `--lock` option writes to the filesystem. Make sure `app/etc/config.php` is writable by the PHP process.

### Fail On Errors

When a value cannot be imported, the import reports it and carries on with the other values. That is the case for a store or website that does not exist, an unknown scope, an environment variable that is not set, a theme that cannot be found, an invalid `if` modifier, and an entry that lacks its scope or scope ID. The command still ends with exit code `0`, so that a file can contain values for stores that only exist in some environments.

If you want a deployment to stop instead, add the `--fail-on-error` option:

```bash
php bin/magento config:data:import config/store production --fail-on-error
```

All files are checked before the first value is written. If one of them contains a value that cannot be imported, the command imports nothing, lists the problems and ends with an error code.

### Recursive folder setup

If you choose to store your configuration files in subdirectories, e.g. per vendor, the recommended folder setup should look like this:

```
magento_root
├── app
├── bin
│   └── magento
├── config
│   └── store
│       ├── base
│       │   ├── allowsymlinks.yaml
│       │   └── general.yaml
│       │   └── vendor
│       │       └── package1.yaml
│       │       └── package2.yaml
│       ├── dev
│       │   ├── admin.yaml
│       │   ├── web.yaml
│       │   └── vendor
│       │       └── package1.yaml
│       ├── production
│       │   └── web.yaml
│       └── staging
│           └── web.yaml
├── lib
└── pub
```

You would run the following command in the "magento_root" directory to import the configuration settings:

```bash
php bin/magento config:data:import config/store dev --recursive
```

Or with shortcut:

```bash
php bin/magento config:data:import config/store dev -r
```

:exclamation: With `--recursive`, every subfolder of the base folder and of the environment folders is imported. The folder of a sub-environment is such a subfolder: `config:data:import config/store dev --recursive` also imports the files in `dev/therouv`, and `config:data:import config/store dev/therouv --recursive` also imports every other folder below `dev`. Only combine sub-environments with `--recursive` if that is what you want.
