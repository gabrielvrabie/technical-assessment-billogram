<?php

declare(strict_types=1);

namespace App\Mapper;

use App\Enum\TransactionType;

readonly class ApplicationFinanceTransaction
{
    private function __construct(
        public string $recordId,
        public \DateTimeImmutable $time,
        public string $sourceId,
        public string $destinationId,
        public TransactionType $type,
        public string $value,
        public string $unit,
        public string $reference
    ) {
    }

    public static function create(
        string $recordId,
        \DateTimeImmutable $time,
        string $sourceId,
        string $destinationId,
        TransactionType $type,
        string $value,
        string $unit,
        string $reference
    ): self {
        return new self(
            $recordId,
            $time,
            $sourceId,
            $destinationId,
            $type,
            $value,
            $unit,
            $reference
        );
    }
}
