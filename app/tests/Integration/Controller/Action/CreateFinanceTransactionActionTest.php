<?php

declare(strict_types=1);

namespace App\Tests\Integration\Controller\Action;

use App\Controller\Action\CreateFinanceTransactionAction;
use App\Enum\TransactionType;
use App\Mapper\ApplicationFinanceTransaction;
use App\Mapper\CreateFinanceTransactionRequestMapper;
use App\Model\CreateFinanceTransactionRequest;
use App\Service\FinanceTransactionService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class CreateFinanceTransactionActionTest extends KernelTestCase
{
    private CreateFinanceTransactionAction $action;
    private FinanceTransactionService $service;
    private CreateFinanceTransactionRequestMapper $mapper;

    protected function setUp(): void
    {
        self::bootKernel();
        
        $container = static::getContainer();
        
        $this->action = $container->get(CreateFinanceTransactionAction::class);
        $this->service = $this->createMock(FinanceTransactionService::class);
        $this->mapper = $this->createMock(CreateFinanceTransactionRequestMapper::class);
        $validator = $container->get(ValidatorInterface::class);
        
        $this->action = new CreateFinanceTransactionAction(
            $this->service,
            $this->mapper,
            $validator
        );
    }

    public function testCreateFinanceTransactionSuccess(): void
    {
        $request = new CreateFinanceTransactionRequest(
            'test-123',
            '2024-01-01T12:00:00Z',
            'source-1',
            'dest-1',
            'positive',
            '100.50',
            'USD',
            'ref-123'
        );

        // Mock the mapper to return an ApplicationFinanceTransaction
        $applicationTransaction = ApplicationFinanceTransaction::create(
            'test-123',
            new \DateTimeImmutable('2024-01-01T12:00:00Z'),
            'source-1',
            'dest-1',
            TransactionType::POSITIVE,
            '100.50',
            'USD',
            'ref-123'
        );
        
        $this->mapper->expects($this->once())
            ->method('map')
            ->with($request)
            ->willReturn($applicationTransaction);

        // Mock the service to return success
        $this->service->expects($this->once())
            ->method('processRecord')
            ->with($applicationTransaction)
            ->willReturn(true);

        $response = $this->action->__invoke($request);

        $this->assertEquals(Response::HTTP_CREATED, $response->getStatusCode());
        $this->assertEquals([
            'message' => 'Finance transaction processed successfully',
            'recordId' => 'test-123'
        ], $response->getData());
    }

    public function testCreateFinanceTransactionFailure(): void
    {
        $request = new CreateFinanceTransactionRequest(
            'test-123',
            '2024-01-01T12:00:00Z',
            'source-1',
            'dest-1',
            'positive',
            '100.50',
            'USD',
            'ref-123'
        );

        // Mock the mapper to return an ApplicationFinanceTransaction
        $applicationTransaction = ApplicationFinanceTransaction::create(
            'test-123',
            new \DateTimeImmutable('2024-01-01T12:00:00Z'),
            'source-1',
            'dest-1',
            TransactionType::POSITIVE,
            '100.50',
            'USD',
            'ref-123'
        );
        
        $this->mapper->expects($this->once())
            ->method('map')
            ->with($request)
            ->willReturn($applicationTransaction);

        // Mock the service to return false (could be threshold exceeded or duplicate)
        $this->service->expects($this->once())
            ->method('processRecord')
            ->with($applicationTransaction)
            ->willReturn(false);

        $response = $this->action->__invoke($request);

        $this->assertEquals(Response::HTTP_ACCEPTED, $response->getStatusCode());
        $this->assertEquals([
            'message' => 'Finance transaction processing completed with alert or duplicate detection',
            'recordId' => 'test-123',
            'processed' => false
        ], $response->getData());
    }
}
