<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\TransactionType;
use App\Repository\FinanceTransactionRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: FinanceTransactionRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_record_source_compound', columns: ['recordId', 'sourceId'])]
class FinanceTransaction
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private ?Uuid $uuid;

    #[ORM\Column(length: 255)]
    private string $recordId;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $time;

    #[ORM\Column(length: 255)]
    private string $sourceId;

    #[ORM\Column(length: 255)]
    private string $destinationId;

    #[ORM\Column(type: 'string', enumType: TransactionType::class)]
    private TransactionType $type;

    #[ORM\Column(type: 'decimal', precision: 20, scale: 8)]
    private string $value;

    #[ORM\Column(length: 50)]
    private string $unit;

    #[ORM\Column(length: 255)]
    private string $reference;

    private function __construct(
        string $recordId,
        \DateTimeImmutable $time,
        string $sourceId,
        string $destinationId,
        TransactionType $type,
        string $value,
        string $unit,
        string $reference
    ) {
        $this->uuid = Uuid::v7();
        $this->recordId = $recordId;
        $this->time = $time;
        $this->sourceId = $sourceId;
        $this->destinationId = $destinationId;
        $this->type = $type;
        $this->value = $value;
        $this->unit = $unit;
        $this->reference = $reference;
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
    ): static {
        return new static($recordId, $time, $sourceId, $destinationId, $type, $value, $unit, $reference);
    }

    public function getUuid(): ?string
    {
        return $this->uuid?->toRfc4122();
    }

    public function getRecordId(): string
    {
        return $this->recordId;
    }

    public function getTime(): \DateTimeImmutable
    {
        return $this->time;
    }

    public function getSourceId(): string
    {
        return $this->sourceId;
    }

    public function getDestinationId(): string
    {
        return $this->destinationId;
    }

    public function getType(): TransactionType
    {
        return $this->type;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function getUnit(): string
    {
        return $this->unit;
    }

    public function getReference(): string
    {
        return $this->reference;
    }
}
