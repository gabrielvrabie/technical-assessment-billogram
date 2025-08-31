<?php

declare(strict_types=1);

namespace App\Mapper;

use App\Enum\TransactionType;
use App\Model\CreateFinanceTransactionRequest;
use Exception;

class CreateFinanceTransactionRequestMapper
{
    /**
     * @throws Exception
     */
    public function map(CreateFinanceTransactionRequest $request): ApplicationFinanceTransaction
    {
        return ApplicationFinanceTransaction::create(
            $request->recordId,
            new \DateTimeImmutable($request->time),
            $request->sourceId,
            $request->destinationId,
            $this->parseTransactionType($request->type),
            $request->value,
            $request->unit,
            $request->reference
        );
    }

    private function parseTransactionType(string $type): TransactionType
    {
        return match ($type) {
            'positive' => TransactionType::POSITIVE,
            'negative' => TransactionType::NEGATIVE,
            default => throw new \InvalidArgumentException("Invalid type: {$type}. Must be 'positive' or 'negative'")
        };
    }
}
