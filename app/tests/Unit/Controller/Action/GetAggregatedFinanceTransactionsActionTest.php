<?php

declare(strict_types=1);

namespace App\Tests\Unit\Controller\Action;

use App\Controller\Action\GetAggregatedFinanceTransactionsAction;
use App\Enum\TransactionType;
use App\Service\DataProcessingService;
use App\Service\FinanceTransactionService;
use FOS\RestBundle\View\View;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class GetAggregatedFinanceTransactionsActionTest extends TestCase
{
    private GetAggregatedFinanceTransactionsAction $action;
    private FinanceTransactionService $financeTransactionService;

    protected function setUp(): void
    {
        $this->financeTransactionService = $this->createMock(FinanceTransactionService::class);
        $this->action = new GetAggregatedFinanceTransactionsAction($this->financeTransactionService);
    }

    public function testGetAggregatedDataWithoutFilters(): void
    {
        $request = new Request();
        
        $mockData = [
            [
                'destinationId' => 'dest-1',
                'reference' => 'ref-1',
                'unit' => 'USD',
                'totalValue' => '350.25',
                'recordCount' => 2,
                'records' => []
            ]
        ];

        $this->financeTransactionService->expects($this->once())
            ->method('getAggregatedData')
            ->with(null, null, null)
            ->willReturn($mockData);

        $result = $this->action->__invoke($request);

        $this->assertInstanceOf(View::class, $result);
        $this->assertEquals(Response::HTTP_OK, $result->getStatusCode());
        
        $data = $result->getData();
        $this->assertEquals($mockData, $data['data']);
        $this->assertEquals(1, $data['totalGroups']);
        $this->assertArrayHasKey('filters', $data);
    }

    public function testGetAggregatedDataWithTimeFilters(): void
    {
        $request = new Request([
            'startTime' => '2024-01-01T10:00:00Z',
            'endTime' => '2024-01-01T12:00:00Z'
        ]);
        
        $mockData = [
            [
                'destinationId' => 'dest-1',
                'reference' => 'ref-1',
                'unit' => 'USD',
                'totalValue' => '200.50',
                'recordCount' => 1,
                'records' => []
            ]
        ];

        $this->financeTransactionService->expects($this->once())
            ->method('getAggregatedData')
            ->willReturn($mockData);

        $result = $this->action->__invoke($request);

        $this->assertEquals(Response::HTTP_OK, $result->getStatusCode());
        
        $data = $result->getData();
        $this->assertEquals('2024-01-01T10:00:00Z', $data['filters']['startTime']);
        $this->assertEquals('2024-01-01T12:00:00Z', $data['filters']['endTime']);
    }

    public function testGetAggregatedDataWithTypeFilter(): void
    {
        $request = new Request(['type' => 'positive']);
        
        $mockData = [
            [
                'destinationId' => 'dest-1',
                'reference' => 'ref-1',
                'unit' => 'USD',
                'totalValue' => '150.75',
                'recordCount' => 1,
                'records' => []
            ]
        ];

        $this->financeTransactionService->expects($this->once())
            ->method('getAggregatedData')
            ->with(null, null, TransactionType::POSITIVE)
            ->willReturn($mockData);

        $result = $this->action->__invoke($request);

        $this->assertEquals(Response::HTTP_OK, $result->getStatusCode());
        
        $data = $result->getData();
        $this->assertEquals('positive', $data['filters']['type']);
    }

    public function testGetAggregatedDataWithAllFilters(): void
    {
        $request = new Request([
            'startTime' => '2024-01-01T10:00:00Z',
            'endTime' => '2024-01-01T12:00:00Z',
            'type' => 'negative'
        ]);
        
        $mockData = [
            [
                'destinationId' => 'dest-2',
                'reference' => 'ref-2',
                'unit' => 'USD',
                'totalValue' => '75.25',
                'recordCount' => 1,
                'records' => []
            ]
        ];

        $this->financeTransactionService->expects($this->once())
            ->method('getAggregatedData')
            ->willReturn($mockData);

        $result = $this->action->__invoke($request);

        $this->assertEquals(Response::HTTP_OK, $result->getStatusCode());
        
        $data = $result->getData();
        $this->assertEquals('2024-01-01T10:00:00Z', $data['filters']['startTime']);
        $this->assertEquals('2024-01-01T12:00:00Z', $data['filters']['endTime']);
        $this->assertEquals('negative', $data['filters']['type']);
    }

    public function testInvalidStartTimeFormat(): void
    {
        $request = new Request(['startTime' => 'invalid-date']);
        
        $result = $this->action->__invoke($request);

        $this->assertInstanceOf(View::class, $result);
        $this->assertEquals(Response::HTTP_BAD_REQUEST, $result->getStatusCode());
        
        $data = $result->getData();
        $this->assertEquals('Invalid startTime format', $data['error']);
    }

    public function testInvalidEndTimeFormat(): void
    {
        $request = new Request(['endTime' => 'invalid-date']);
        
        $result = $this->action->__invoke($request);

        $this->assertInstanceOf(View::class, $result);
        $this->assertEquals(Response::HTTP_BAD_REQUEST, $result->getStatusCode());
        
        $data = $result->getData();
        $this->assertEquals('Invalid endTime format', $data['error']);
    }

    public function testInvalidTypeValue(): void
    {
        $request = new Request(['type' => 'invalid']);
        
        $result = $this->action->__invoke($request);

        $this->assertEquals(Response::HTTP_BAD_REQUEST, $result->getStatusCode());
        
        $data = $result->getData();
        $this->assertEquals('Invalid type. Must be "positive" or "negative"', $data['error']);
    }

    public function testServiceException(): void
    {
        $request = new Request();
        
        $this->financeTransactionService->expects($this->once())
            ->method('getAggregatedData')
            ->willThrowException(new \RuntimeException('Database connection failed'));

        $result = $this->action->__invoke($request);

        $this->assertEquals(Response::HTTP_INTERNAL_SERVER_ERROR, $result->getStatusCode());
        
        $data = $result->getData();
        $this->assertEquals('Failed to retrieve aggregated finance transactions', $data['error']);
        $this->assertEquals('Database connection failed', $data['message']);
    }
}
