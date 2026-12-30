# Changelog

## 2.4.0 (2026-12-30)

- Added the command `ladybug:logged`, which prints the variables of the last request that logged something, in a compact
  format
- Symfony AI Mate shows those variables in the same format, instead of the HTML of the profiler. It includes a skill for AI
  assistants

## 2.3.0 (2026-12-30)

- Added the option `summaries`, which also applies to Twig and the profiler. By default, only the relevant data of the
  classes included in PHP is shown. Requires Ladybug 2.2
- New icon in the profiler, which adapts to its colours

## 2.2.0 (2026-12-30)

- Added the options `hide_secrets`, `max_string_length` and `max_items`, which also apply to Twig and the profiler.
  Requires Ladybug 2.1
- The package no longer includes tests nor documentation

## 2.1.0 (2026-12-30)

- Added the helper `ladybug_log()`, to log variables in the profiler without injecting any service (#53)
- Added the Twig function and filter `ladybug_log` (#22)

## 2.0.1 (2026-12-24)

- Added the option `backtrace`, to show the calls that led to the dump. Requires Ladybug 2.0.1

## 2.0.0

See the [upgrade guide](UPGRADE-2.0.md).

- Requires PHP 8.4, Symfony 7.4 or 8, and Ladybug 2
- Added the option `format`
- Services that implement `Ladybug\Inspector\Inspector` are registered automatically
- Removed the option `theme`
- The options also apply to console commands
- `LadybugDataCollector` and `Ladybug\Dumper` can be injected by type
- Dumps in Twig are always HTML. Before, they were not escaped in Ajax requests
- Dumps in Twig show the file and line of the template instead of those of the compiled one
- New profiler panel and toolbar item
