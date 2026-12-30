<p align="center">
  <img src="doc/images/logo.svg" width="128" height="128" alt="">
</p>

<h1 align="center">LadybugBundle</h1>

Symfony bundle for [Ladybug](https://github.com/raulfraile/ladybug), a simple PHP variable dumper. It adds:

- The Ladybug helpers, configured from your application
- Functions and filters to dump variables in Twig templates
- A panel in the Symfony profiler with the variables that you log

Requires PHP 8.4 and Symfony 7.4 or 8. For older versions, use LadybugBundle 1.x.

![Ladybug panel in the Symfony profiler](doc/profiler.png)

## Installation

```bash
composer require --dev raulfraile/ladybug-bundle
```

If your application doesn't use Symfony Flex, enable the bundle in `config/bundles.php`:

```php
return [
    // ...
    RaulFraile\Bundle\LadybugBundle\RaulFraileLadybugBundle::class => ['dev' => true, 'test' => true],
];
```

## Usage

### Helpers

```php
ld($user);   // or ladybug_dump($user)
ldd($user);  // or ladybug_dump_die($user)
```

See the [Ladybug documentation](https://github.com/raulfraile/ladybug/blob/main/doc/usage.md) for the rest.

### Twig

As functions, which accept several values, or as filters. The long name is `ladybug_dump`:

```twig
{{ ld(user, products) }}
{{ user|ld }}
```

The dumps show the file and line of the template.

### Profiler

To see the variables in the profiler instead of in the page, log them from anywhere:

```php
ladybug_log($user, $products);
```

Or from a template, as a function or a filter:

```twig
{{ ladybug_log(user, products) }}
{{ user|ladybug_log }}
```

They are kept if the request ends with an exception, so you can see them in the profile linked from the error page.

`ladybug_log()` only exists where the package is installed. If you prefer to inject a service, use the data collector:

```php
use RaulFraile\Bundle\LadybugBundle\DataCollector\LadybugDataCollector;

final class UserController extends AbstractController
{
    #[Route('/users/{id}')]
    public function show(User $user, LadybugDataCollector $ladybug): Response
    {
        $ladybug->log($user);

        // ...
    }
}
```

### AI assistants

An assistant can log a variable with `ladybug_log()`, repeat the request, and read its value in the console:

```bash
bin/console ladybug:logged                # The last request that logged something
bin/console ladybug:logged --format=toon  # llm (by default), toon or text
bin/console ladybug:logged --url=/orders  # Only requests whose URL contains this text
```

```
GET http://localhost/orders/7 2026-01-02 10:00:00 a1b2c3

src/Controller/OrderController.php:25
App\Entity\Order{-id:7,-total:"12.50",-apiToken:(hidden)}
```

It needs the profiler. With [Symfony AI Mate](https://symfony.com/doc/current/ai/components/mate.html) and its Symfony
extension, the assistant can also read them over MCP, in the `ladybug` collector of each profile, and gets a skill that
explains all this.

Passwords and tokens are not shown, but **other personal data, such as names and emails, is**, and the assistant sends what it
reads to its provider.

### Custom inspectors

To choose what to show of your own classes, create a service that implements `Ladybug\Inspector\Inspector`. With
autoconfiguration, it's registered automatically; otherwise, add the tag `ladybug.inspector`:

```php
use Ladybug\Inspector\Inspector;
use Ladybug\Node\Node;

final class MoneyInspector implements Inspector
{
    public function inspect(mixed $value, \Closure $analyze): ?Node
    {
        return $value instanceof Money ? $analyze($value->format()) : null;
    }
}
```

If several support the same value, the one with the highest tag priority is used. See the
[Ladybug documentation](https://github.com/raulfraile/ladybug/blob/main/doc/usage.md#custom-inspectors) for more.

## Configuration

These are the default values:

```yaml
# config/packages/raul_fraile_ladybug.yaml
raul_fraile_ladybug:
    format: null                 # Format of the helpers: html, console, text, json, xml, toon or llm.
                                 # By default, it depends on the environment
    expanded: false              # Whether HTML blocks are open
    silenced: false              # Disables all the dumps
    backtrace: false             # Shows the calls that led to the dump, in html, console and text
    array_max_nesting_level: 9   # Depth at which the contents of arrays are omitted
    object_max_nesting_level: 3  # Depth at which the contents of objects are omitted
    hide_secrets: true           # Hides passwords, tokens, API keys and similar values
    max_string_length: 10000     # Characters at which strings are cut. 0 for no limit
    max_items: 1000              # Items of each array that are shown. 0 for no limit
    summaries: true              # Shows only the relevant data of the classes included in PHP, such as dates
```

Twig and the profiler always use HTML. Inject `Ladybug\Dumper` to get the instance used by the helpers.

## Credits

- Raul Fraile ([@raulfraile](https://twitter.com/raulfraile))
- [All contributors](https://github.com/raulfraile/LadybugBundle/contributors)

## License

LadybugBundle is released under the MIT License. See the [LICENSE](LICENSE) file for details.
