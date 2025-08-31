<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\FinanceTransaction;
use App\Enum\TransactionType;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<FinanceTransaction>
 *
 * @method FinanceTransaction|null find($id, $lockMode = null, $lockVersion = null)
 * @method FinanceTransaction[]    findAll()
 * @method FinanceTransaction[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class FinanceTransactionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FinanceTransaction::class);
    }

    public function findByRecordId(string $recordId): ?FinanceTransaction
    {
        return $this->findOneBy(['recordId' => $recordId]);
    }

    public function findByRecordIdAndSourceId(string $recordId, string $sourceId): ?FinanceTransaction
    {
        return $this->findOneBy([
            'recordId' => $recordId,
            'sourceId' => $sourceId
        ]);
    }

    /**
     * Acquire a lock on the compound key to prevent race conditions
     * Uses SELECT ... FOR UPDATE to lock the row if it exists
     */
    public function acquireLockOnCompoundKey(string $recordId, string $sourceId): ?FinanceTransaction
    {
        $qb = $this->createQueryBuilder('ft')
            ->where('ft.recordId = :recordId')
            ->andWhere('ft.sourceId = :sourceId')
            ->setParameter('recordId', $recordId)
            ->setParameter('sourceId', $sourceId);

        return $qb->getQuery()->setLockMode(LockMode::PESSIMISTIC_WRITE)->getOneOrNullResult();
    }

    public function findAggregatedByDestination(
        ?DateTimeImmutable $startTime = null,
        ?DateTimeImmutable $endTime = null,
        ?TransactionType $type = null
    ): array {
        $qb = $this->createQueryBuilder('ft')
            ->select('ft.destinationId')
            ->addSelect('SUM(ft.value) as totalValue')
            ->addSelect('COUNT(ft.uuid) as recordCount')
            ->groupBy('ft.destinationId');

        $this->addFilters($qb, $startTime, $endTime, $type);

        return $qb->getQuery()->getResult();
    }

    public function findRecordsByDestination(
        string $destinationId,
        ?DateTimeImmutable $startTime = null,
        ?DateTimeImmutable $endTime = null,
        ?TransactionType $type = null
    ): array {
        $qb = $this->createQueryBuilder('ft')
            ->where('ft.destinationId = :destinationId')
            ->setParameter('destinationId', $destinationId)
            ->orderBy('ft.time', 'ASC');

        $this->addFilters($qb, $startTime, $endTime, $type);

        return $qb->getQuery()->getResult();
    }

    public function getPreviousRecordsSummary(string $destinationId, string $reference): array
    {
        return $this->createQueryBuilder('ft')
            ->select('ft.type')
            ->addSelect('SUM(ft.value) as totalValue')
            ->addSelect('COUNT(ft.uuid) as recordCount')
            ->where('ft.destinationId = :destinationId')
            ->andWhere('ft.reference = :reference')
            ->setParameter('destinationId', $destinationId)
            ->setParameter('reference', $reference)
            ->groupBy('ft.type')
            ->getQuery()
            ->getResult();
    }

    private function addFilters(QueryBuilder $qb, ?DateTimeImmutable $startTime, ?DateTimeImmutable $endTime, ?TransactionType $type): void
    {
        if ($startTime) {
            $qb->andWhere('ft.time >= :startTime')
                ->setParameter('startTime', $startTime);
        }

        if ($endTime) {
            $qb->andWhere('ft.time <= :endTime')
                ->setParameter('endTime', $endTime);
        }

        if ($type) {
            $qb->andWhere('ft.type = :type')
                ->setParameter('type', $type);
        }
    }
}
