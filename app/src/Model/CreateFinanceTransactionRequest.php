<?php

declare(strict_types=1);

namespace App\Model;

use Symfony\Component\Validator\Constraints as Assert;

class CreateFinanceTransactionRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'recordId is required')]
        #[Assert\Type('string', message: 'recordId must be a string')]
        public string $recordId,

        #[Assert\NotBlank(message: 'time is required')]
        #[Assert\Type('string', message: 'time must be a string')]
        public string $time,

        #[Assert\NotBlank(message: 'sourceId is required')]
        #[Assert\Type('string', message: 'sourceId must be a string')]
        public string $sourceId,

        #[Assert\NotBlank(message: 'destinationId is required')]
        #[Assert\Type('string', message: 'destinationId must be a string')]
        public string $destinationId,

        #[Assert\NotBlank(message: 'type is required')]
        #[Assert\Choice(['positive', 'negative'], message: 'type must be either "positive" or "negative"')]
        public string $type,

        #[Assert\NotBlank(message: 'value is required')]
        #[Assert\Type('numeric', message: 'value must be a number')]
        #[Assert\Positive(message: 'value must be positive')]
        public string $value,

        #[Assert\NotBlank(message: 'unit is required')]
        #[Assert\Type('string', message: 'unit must be a string')]
        public string $unit,

        #[Assert\NotBlank(message: 'reference is required')]
        #[Assert\Type('string', message: 'reference must be a string')]
        public string $reference
    ) {
    }
}
