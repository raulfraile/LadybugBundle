# Upgrading from 1.x to 2.0

LadybugBundle 2 requires PHP 8.4, Symfony 7.4 or 8, and Ladybug 2. Read also the
[upgrade guide of Ladybug](https://github.com/raulfraile/ladybug/blob/master/UPGRADE-2.0.md).

- Remove the option `theme` from the configuration. There is only one theme now.
- Controllers can't usually get services with `$this->get('ladybug')` in current Symfony versions. Inject
  `LadybugDataCollector` instead.
- `LadybugDataCollector::getVars()` is now `getDumps()`, and returns a list of HTML strings.
- `LadybugExtension` has moved from `Twig\Extension` to `Twig`.
- The services `data_collector.ladybug_data_collector` and `ladybug.twig.extension` are now `ladybug` and
  `ladybug.twig_extension`. `LadybugConfigListener` has been removed.
