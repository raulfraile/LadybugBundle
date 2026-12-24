# LadybugBundle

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

See the [Ladybug documentation](https://github.com/raulfraile/ladybug/blob/2.x/doc/usage.md) for the rest.

### Twig

As functions, which accept several values, or as filters. The long name is `ladybug_dump`:

```twig
{{ ld(user, products) }}
{{ user|ld }}
```

The dumps show the file and line of the template.

### Profiler

To see the variables in the profiler instead of in the page, log them:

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

## Configuration

These are the default values:

```yaml
# config/packages/raul_fraile_ladybug.yaml
raul_fraile_ladybug:
    format: null                 # Format of the helpers: html, console, text, json, xml, yaml, toon or llm.
                                 # By default, it depends on the environment
    expanded: false              # Whether HTML blocks are open
    silenced: false              # Disables all the dumps
    array_max_nesting_level: 9   # Depth at which the contents of arrays are omitted
    object_max_nesting_level: 3  # Depth at which the contents of objects are omitted
```

Twig and the profiler always use HTML. Inject `Ladybug\Dumper` to get the instance used by the helpers.

## Credits

- Raul Fraile ([@raulfraile](https://twitter.com/raulfraile))
- [All contributors](https://github.com/raulfraile/LadybugBundle/contributors)

## License

LadybugBundle is released under the MIT License. See the [LICENSE](LICENSE) file for details.
