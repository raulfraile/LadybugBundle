<?php

declare(strict_types=1);

namespace RaulFraile\Bundle\LadybugBundle\Tests\App;

final readonly class Money
{
    public function __construct(public int $cents)
    {
    }
}
