<?php

declare(strict_types=1);

namespace MabarLokal\Turnamen;

interface RosterRuleProviderInterface
{
    public function forCategory(string $category): RosterRuleInterface;
}
