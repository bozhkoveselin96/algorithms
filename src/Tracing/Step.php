<?php

declare(strict_types=1);

namespace Algorithms\Tracing;

use JsonSerializable;
use Override;

/**
 * One recorded operation, e.g. "compare positions 3 and 4".
 */
final readonly class Step implements JsonSerializable
{
    /**
     * @param list<int> $indices the array positions the step touches
     * @param int|null  $value   the written value, only for `StepType::Set`
     */
    public function __construct(
        public StepType $type,
        public array $indices,
        public ?int $value = null,
    ) {
    }

    /**
     * @return array{type: string, indices: list<int>, value?: int}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        $json = ['type' => $this->type->value, 'indices' => $this->indices];

        if ($this->value !== null) {
            $json['value'] = $this->value;
        }

        return $json;
    }
}
