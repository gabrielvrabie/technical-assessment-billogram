<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\FinanceTransaction;
use App\Enum\TransactionType;
use App\Mapper\ApplicationFinanceTransaction;
use App\Repository\FinanceTransactionRepository;
use DateTimeInterface;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

class FinanceTransactionService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private FinanceTransactionRepository $financeTransactionRepository,
        private MessageBusInterface $messageBus,
        private LoggerInterface $logger,
        private string $alertThreshold
    ) {
    }

    /**
     * Process incoming finance transaction with idempotency
     * @throws \Exception
     */
    public function processRecord(ApplicationFinanceTransaction $transaction): bool
    {
        try {
            // Check for alert threshold first (before any database operations)
            if ($this->shouldEmitAlert($transaction)) {
                $this->emitAlertMessage($transaction);
                return false; // Return false immediately if threshold exceeded
            }

            // Start database transaction for atomicity
            $this->entityManager->beginTransaction();
            
            try {
                // Acquire lock on compound key to prevent race conditions
                $existingRecord = $this->financeTransactionRepository->acquireLockOnCompoundKey(
                    $transaction->recordId, 
                    $transaction->sourceId
                );
                
                // Check for duplicate record by both recordId and sourceId
                if ($existingRecord) {
                    $this->logger->info('Duplicate record skipped', [
                        'recordId' => $transaction->recordId,
                        'sourceId' => $transaction->sourceId
                    ]);
                    $this->entityManager->rollback();
                    return false;
                }

                // Create and persist record
                $record = FinanceTransaction::create(
                    $transaction->recordId,
                    $transaction->time,
                    $transaction->sourceId,
                    $transaction->destinationId,
                    $transaction->type,
                    $transaction->value,
                    $transaction->unit,
                    $transaction->reference
                );

                $this->entityManager->persist($record);
                $this->entityManager->flush();

                // Commit the transaction
                $this->entityManager->commit();

                // Emit notification message (outside transaction)
                $this->emitNotificationMessage($record);

                $this->logger->info('Record processed successfully', ['recordId' => $transaction->recordId]);
                return true;

            } catch (\Exception $e) {
                // Rollback on any error
                $this->entityManager->rollback();
                throw $e;
            }

        } catch (\Exception $e) {
            $this->logger->error('Failed to process record', [
                'recordId' => $transaction->recordId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get aggregated data grouped by destination
     */
    public function getAggregatedData(
        ?\DateTimeImmutable $startTime = null,
        ?\DateTimeImmutable $endTime = null,
        ?TransactionType $type = null
    ): array {
        $aggregated = $this->financeTransactionRepository->findAggregatedByDestination($startTime, $endTime, $type);
        
        $result = [];
        foreach ($aggregated as $group) {
            $destinationId = $group['destinationId'];
            
            if (!isset($result[$destinationId])) {
                $result[$destinationId] = [
                    'destinationId' => $destinationId,
                    'totalValue' => $group['totalValue'],
                    'recordCount' => $group['recordCount'],
                    'records' => []
                ];
            }
            
            // Get individual records for this destination
            $records = $this->financeTransactionRepository->findRecordsByDestination(
                $destinationId,
                $startTime,
                $endTime,
                $type
            );
            
            $result[$destinationId]['records'] = array_map(fn(FinanceTransaction $record) => [
                'recordId' => $record->getRecordId(),
                'time' => $record->getTime()->format('c'),
                'sourceId' => $record->getSourceId(),
                'type' => $record->getType()->value,
                'value' => $record->getValue(),
                'unit' => $record->getUnit()
            ], $records);
        }
        
        return array_values($result);
    }

    private function emitNotificationMessage(FinanceTransaction $record): void
    {
        $previousSummary = $this->financeTransactionRepository->getPreviousRecordsSummary(
            $record->getDestinationId(),
            $record->getReference()
        );

        $message = [
            'type' => 'record_processed',
            'record' => [
                'recordId' => $record->getRecordId(),
                'time' => $record->getTime()->format(DateTimeInterface::ATOM),
                'sourceId' => $record->getSourceId(),
                'destinationId' => $record->getDestinationId(),
                'type' => $record->getType()->value,
                'value' => $record->getValue(),
                'unit' => $record->getUnit(),
                'reference' => $record->getReference()
            ],
            'previousSummary' => $previousSummary
        ];

        // In a real implementation, you would use a proper message bus
        // For now, we'll log the message
        $this->logger->info('Notification message emitted', $message);
    }

    private function emitAlertMessage(ApplicationFinanceTransaction $transaction): void
    {
        $message = [
            'type' => 'threshold_alert',
            'record' => [
                'recordId' => $transaction->recordId,
                'time' => $transaction->time->format(DateTimeInterface::ATOM),
                'sourceId' => $transaction->sourceId,
                'destinationId' => $transaction->destinationId,
                'value' => $transaction->value,
                'unit' => $transaction->unit,
                'threshold' => $this->alertThreshold
            ]
        ];

        // In a real implementation, I would use a proper message bus
        // For now, we'll log the message
        $this->logger->warning('Alert message emitted', $message);
    }

    private function shouldEmitAlert(ApplicationFinanceTransaction $transaction): bool
    {
        return (float) $transaction->value > (float) $this->alertThreshold;
    }
}
