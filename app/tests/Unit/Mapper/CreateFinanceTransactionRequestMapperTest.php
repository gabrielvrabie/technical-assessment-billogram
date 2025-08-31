<?php

declare(strict_types=1);

namespace App\Tests\Unit\Mapper;

use App\Enum\TransactionType;
use App\Mapper\CreateFinanceTransactionRequestMapper;
use App\Model\CreateFinanceTransactionRequest;
use DateTimeInterface;
use Exception;
use PHPUnit\Framework\TestCase;

class CreateFinanceTransactionRequestMapperTest extends TestCase
{
    private CreateFinanceTransactionRequestMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new CreateFinanceTransactionRequestMapper();
    }

    public function testMapPositiveTransaction(): void
    {
        $request = new CreateFinanceTransactionRequest(
            'test-123',
            '2024-01-01T12:00:00',
            'source-1',
            'dest-1',
            'positive',
            '100.50',
            'USD',
            'ref-123'
        );

        $result = $this->mapper->map($request);

        $this->assertEquals('test-123', $result->recordId);
        $this->assertEquals('source-1', $result->sourceId);
        $this->assertEquals('dest-1', $result->destinationId);
        $this->assertEquals(TransactionType::POSITIVE, $result->type);
        $this->assertEquals('100.50', $result->value);
        $this->assertEquals('USD', $result->unit);
        $this->assertEquals('ref-123', $result->reference);
    }

    public function testMapNegativeTransaction(): void
    {
        $request = new CreateFinanceTransactionRequest(
            'test-456',
            '2024-01-01T15:30:00Z',
            'source-2',
            'dest-2',
            'negative',
            '75.25',
            'EUR',
            'ref-456'
        );

        $result = $this->mapper->map($request);

        $this->assertEquals('test-456', $result->recordId);
        $this->assertEquals('source-2', $result->sourceId);
        $this->assertEquals('dest-2', $result->destinationId);
        $this->assertEquals(TransactionType::NEGATIVE, $result->type);
        $this->assertEquals('75.25', $result->value);
        $this->assertEquals('EUR', $result->unit);
        $this->assertEquals('ref-456', $result->reference);
    }

    public function testMapInvalidTransactionType(): void
    {
        $request = new CreateFinanceTransactionRequest(
            'test-789',
            '2024-01-01T18:00:00Z',
            'source-3',
            'dest-3',
            'invalid',
            '200.00',
            'GBP',
            'ref-789'
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid type: invalid. Must be \'positive\' or \'negative\'');

        $this->mapper->map($request);
    }

    /**
     * @throws Exception
     */
    public function testMapCreatesNewDateTimeInstance(): void
    {
        $request = new CreateFinanceTransactionRequest(
            'test-time',
            '2024-01-01T12:00:00Z',
            'source-time',
            'dest-time',
            'positive',
            '100.00',
            'USD',
            'ref-time'
        );

        $result = $this->mapper->map($request);

        $this->assertInstanceOf(\DateTimeImmutable::class, $result->time);
        $this->assertEquals('2024-01-01T12:00:00+00:00', $result->time->format(DateTimeInterface::ATOM));
    }
}
