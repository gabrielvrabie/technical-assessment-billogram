<?php

declare(strict_types=1);

namespace App\Tests\Integration\Service;

use App\Entity\FinanceTransaction;
use App\Enum\TransactionType;
use App\Mapper\ApplicationFinanceTransaction;
use App\Repository\FinanceTransactionRepository;
use App\Service\FinanceTransactionService;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\MessageBusInterface;

class FinanceTransactionServiceTest extends KernelTestCase
{
    private FinanceTransactionService $service;
    private EntityManagerInterface $entityManager;
    private FinanceTransactionRepository $repository;
    private MessageBusInterface $messageBus;
    private LoggerInterface $logger;

    protected function setUp(): void
    {
        self::bootKernel();
        
        // Mock Doctrine dependencies
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->repository = $this->createMock(FinanceTransactionRepository::class);
        $this->messageBus = $this->createMock(MessageBusInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        
        // Create service with mocked dependencies
        $this->service = new FinanceTransactionService(
            $this->entityManager,
            $this->repository,
            $this->messageBus,
            $this->logger,
            '1000' // Set threshold to 1000 for testing
        );
    }

    /**
     * @throws Exception
     */
    public function testProcessRecordSuccess(): void
    {
        $transaction = ApplicationFinanceTransaction::create(
            'test-success-' . uniqid(),
            new \DateTimeImmutable('2024-01-01T12:00:00Z'),
            'source-success-' . uniqid(),
            'dest-success-' . uniqid(),
            TransactionType::POSITIVE,
            '10.50',
            'USD',
            'ref-success-' . uniqid()
        );

        // Mock repository to return null (no duplicate)
        $this->repository->expects($this->once())
            ->method('acquireLockOnCompoundKey')
            ->with($transaction->recordId, $transaction->sourceId)
            ->willReturn(null);

        // Mock entity manager
        $this->entityManager->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(FinanceTransaction::class));

        $this->entityManager->expects($this->once())
            ->method('flush');

        // Mock transaction management
        $this->entityManager->expects($this->once())
            ->method('beginTransaction');

        $this->entityManager->expects($this->once())
            ->method('commit');

        $result = $this->service->processRecord($transaction);
        
        $this->assertTrue($result);
    }

    public function testProcessRecordDuplicate(): void
    {
        $recordId = 'test-duplicate-' . uniqid();
        $sourceId = 'source-duplicate-' . uniqid();
        
        $transaction = ApplicationFinanceTransaction::create(
            $recordId,
            new \DateTimeImmutable('2024-01-01T12:00:00Z'),
            $sourceId,
            'dest-duplicate-' . uniqid(),
            TransactionType::POSITIVE,
            '100.50',
            'USD',
            'ref-duplicate-' . uniqid()
        );

        $existingRecord = $this->createMock(FinanceTransaction::class);
        $this->repository->expects($this->once())
            ->method('acquireLockOnCompoundKey')
            ->with($recordId, $sourceId)
            ->willReturn($existingRecord);

        // Mock transaction management for duplicate case
        $this->entityManager->expects($this->once())
            ->method('beginTransaction');

        $this->entityManager->expects($this->once())
            ->method('rollback');

        $result = $this->service->processRecord($transaction);
        
        $this->assertFalse($result);
    }

    /**
     * @throws Exception
     */
    public function testProcessRecordThresholdExceeded(): void
    {
        // Create a transaction with a very high value that will exceed the threshold
        $transaction = ApplicationFinanceTransaction::create(
            'test-threshold-' . uniqid(),
            new \DateTimeImmutable('2024-01-01T12:00:00Z'),
            'source-threshold-' . uniqid(),
            'dest-threshold-' . uniqid(),
            TransactionType::POSITIVE,
            '999999.99', // Very high value that should exceed threshold of 1000
            'USD',
            'ref-threshold-' . uniqid()
        );

        // Verify that alert logging happens
        $this->logger->expects($this->once())
            ->method('warning')
            ->with('Alert message emitted', $this->anything());

        $result = $this->service->processRecord($transaction);
        
        // Should return false because threshold was exceeded
        $this->assertFalse($result);
    }

    public function testProcessRecordDifferentSourceIdSameRecordId(): void
    {
        $recordId = 'test-same-record-' . uniqid();
        $sourceId1 = 'source-1-' . uniqid();
        $sourceId2 = 'source-2-' . uniqid();
        
        // First transaction with sourceId1
        $transaction1 = ApplicationFinanceTransaction::create(
            $recordId,
            new \DateTimeImmutable('2024-01-01T12:00:00Z'),
            $sourceId1,
            'dest-1-' . uniqid(),
            TransactionType::POSITIVE,
            '100.50',
            'USD',
            'ref-1-' . uniqid()
        );

        // Second transaction with same recordId but different sourceId
        $transaction2 = ApplicationFinanceTransaction::create(
            $recordId,
            new \DateTimeImmutable('2024-01-01T13:00:00Z'),
            $sourceId2,
            'dest-2-' . uniqid(),
            TransactionType::NEGATIVE,
            '75.25',
            'EUR',
            'ref-2-' . uniqid()
        );

        // Mock repository for first transaction
        $this->repository->expects($this->once())
            ->method('acquireLockOnCompoundKey')
            ->with($recordId, $sourceId1)
            ->willReturn(null);

        // Mock entity manager for first transaction
        $this->entityManager->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(FinanceTransaction::class));

        $this->entityManager->expects($this->once())
            ->method('flush');

        // Mock transaction management for first transaction
        $this->entityManager->expects($this->once())
            ->method('beginTransaction');

        $this->entityManager->expects($this->once())
            ->method('commit');

        // Process first transaction - should succeed
        $result1 = $this->service->processRecord($transaction1);
        $this->assertTrue($result1);

        // Reset mocks for second transaction
        $this->repository = $this->createMock(FinanceTransactionRepository::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        
        // Create new service instance with new mocks
        $this->service = new FinanceTransactionService(
            $this->entityManager,
            $this->repository,
            $this->messageBus,
            $this->logger,
            '1000'
        );

        // Mock repository for second transaction
        $this->repository->expects($this->once())
            ->method('acquireLockOnCompoundKey')
            ->with($recordId, $sourceId2)
            ->willReturn(null);

        // Mock entity manager for second transaction
        $this->entityManager->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(FinanceTransaction::class));

        $this->entityManager->expects($this->once())
            ->method('flush');

        // Mock transaction management for second transaction
        $this->entityManager->expects($this->once())
            ->method('beginTransaction');

        $this->entityManager->expects($this->once())
            ->method('commit');

        // Process second transaction - should also succeed
        $result2 = $this->service->processRecord($transaction2);
        $this->assertTrue($result2);
    }
}
