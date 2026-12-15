<?php

declare(strict_types=1);

namespace MabarLokal\Turnamen;

use MabarLokal\Core\ServiceException;

/** Memilih kebijakan roster berdasarkan kategori tanpa percabangan di service. */
final class CategoryRosterRuleProvider implements RosterRuleProviderInterface
{
    /** @param array<string, RosterRuleInterface> $rules keyed by category */
    public function __construct(private array $rules)
    {
        foreach ($rules as $category => $rule) {
            if (!$rule instanceof RosterRuleInterface || $rule->category() !== $category) {
                throw new \InvalidArgumentException('Setiap aturan harus cocok dengan key kategori dan RosterRuleInterface.');
            }
        }
    }

    public function forCategory(string $category): RosterRuleInterface
    {
        $rule = $this->rules[strtolower(trim($category))] ?? null;
        if (!$rule instanceof RosterRuleInterface) {
            throw new ServiceException('Aturan roster untuk kategori tersebut belum tersedia.', 422);
        }
        return $rule;
    }
}
