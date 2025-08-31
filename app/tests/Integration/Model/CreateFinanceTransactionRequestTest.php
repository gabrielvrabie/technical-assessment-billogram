<?php

declare(strict_types=1);

namespace App\Tests\Integration\Model;

use App\Model\CreateFinanceTransactionRequest;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class CreateFinanceTransactionRequestTest extends KernelTestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->validator = static::getContainer()->get(ValidatorInterface::class);
    }

    public function testValidRequest(): void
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

        $violations = $this->validator->validate($request);
        $this->assertCount(0, $violations);
    }

    public function testPublicPropertiesReturnCorrectValues(): void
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

        $this->assertEquals('test-123', $request->recordId);
        $this->assertEquals('2024-01-01T12:00:00Z', $request->time);
        $this->assertEquals('source-1', $request->sourceId);
        $this->assertEquals('dest-1', $request->destinationId);
        $this->assertEquals('positive', $request->type);
        $this->assertEquals('100.50', $request->value);
        $this->assertEquals('USD', $request->unit);
        $this->assertEquals('ref-123', $request->reference);
    }

    public function testValidationFailsWithEmptyRecordId(): void
    {
        $request = new CreateFinanceTransactionRequest(
            '', // Empty recordId
            '2024-01-01T12:00:00Z',
            'source-1',
            'dest-1',
            'positive',
            '100.50',
            'USD',
            'ref-123'
        );

        $violations = $this->validator->validate($request);
        $this->assertCount(1, $violations);
        $this->assertEquals('recordId is required', $violations[0]->getMessage());
    }

    public function testValidationFailsWithInvalidType(): void
    {
        $request = new CreateFinanceTransactionRequest(
            'test-123',
            '2024-01-01T12:00:00Z',
            'source-1',
            'dest-1',
            'invalid', // Invalid type
            '100.50',
            'USD',
            'ref-123'
        );

        $violations = $this->validator->validate($request);
        $this->assertCount(1, $violations);
        $this->assertEquals('type must be either "positive" or "negative"', $violations[0]->getMessage());
    }

    public function testValidationFailsWithNegativeValue(): void
    {
        $request = new CreateFinanceTransactionRequest(
            'test-123',
            '2024-01-01T12:00:00Z',
            'source-1',
            'dest-1',
            'positive',
            '-100.50', // Negative value
            'USD',
            'ref-123'
        );

        $violations = $this->validator->validate($request);
        $this->assertCount(1, $violations);
        $this->assertEquals('value must be positive', $violations[0]->getMessage());
    }

    public function testValidationFailsWithNonNumericValue(): void
    {
        $request = new CreateFinanceTransactionRequest(
            'test-123',
            '2024-01-01T12:00:00Z',
            'source-1',
            'dest-1',
            'positive',
            'not-a-number', // Non-numeric value
            'USD',
            'ref-123'
        );

        $violations = $this->validator->validate($request);
        $this->assertCount(1, $violations);
        $this->assertEquals('value must be a number', $violations[0]->getMessage());
    }

    public function testValidationFailsWithEmptyTime(): void
    {
        $request = new CreateFinanceTransactionRequest(
            'test-123',
            '', // Empty time
            'source-1',
            'dest-1',
            'positive',
            '100.50',
            'USD',
            'ref-123'
        );

        $violations = $this->validator->validate($request);
        $this->assertCount(1, $violations);
        $this->assertEquals('time is required', $violations[0]->getMessage());
    }

    public function testValidationFailsWithEmptySourceId(): void
    {
        $request = new CreateFinanceTransactionRequest(
            'test-123',
            '2024-01-01T12:00:00Z',
            '', // Empty sourceId
            'dest-1',
            'positive',
            '100.50',
            'USD',
            'ref-123'
        );

        $violations = $this->validator->validate($request);
        $this->assertCount(1, $violations);
        $this->assertEquals('sourceId is required', $violations[0]->getMessage());
    }

    public function testValidationFailsWithEmptyDestinationId(): void
    {
        $request = new CreateFinanceTransactionRequest(
            'test-123',
            '2024-01-01T12:00:00Z',
            'source-1',
            '', // Empty destinationId
            'positive',
            '100.50',
            'USD',
            'ref-123'
        );

        $violations = $this->validator->validate($request);
        $this->assertCount(1, $violations);
        $this->assertEquals('destinationId is required', $violations[0]->getMessage());
    }

    public function testValidationFailsWithEmptyUnit(): void
    {
        $request = new CreateFinanceTransactionRequest(
            'test-123',
            '2024-01-01T12:00:00Z',
            'source-1',
            'dest-1',
            'positive',
            '100.50',
            '', // Empty unit
            'ref-123'
        );

        $violations = $this->validator->validate($request);
        $this->assertCount(1, $violations);
        $this->assertEquals('unit is required', $violations[0]->getMessage());
    }

    public function testValidationFailsWithEmptyReference(): void
    {
        $request = new CreateFinanceTransactionRequest(
            'test-123',
            '2024-01-01T12:00:00Z',
            'source-1',
            'dest-1',
            'positive',
            '100.50',
            'USD',
            '' // Empty reference
        );

        $violations = $this->validator->validate($request);
        $this->assertCount(1, $violations);
        $this->assertEquals('reference is required', $violations[0]->getMessage());
    }

    public function testMultipleValidationViolations(): void
    {
        $request = new CreateFinanceTransactionRequest(
            '', // Empty recordId
            '', // Empty time
            '', // Empty sourceId
            '', // Empty destinationId
            'invalid', // Invalid type
            '-100', // Negative value
            '', // Empty unit
            '' // Empty reference
        );

        $violations = $this->validator->validate($request);
        $this->assertCount(8, $violations);
        
        $messages = array_map(fn($v) => $v->getMessage(), iterator_to_array($violations));
        $this->assertContains('recordId is required', $messages);
        $this->assertContains('time is required', $messages);
        $this->assertContains('sourceId is required', $messages);
        $this->assertContains('destinationId is required', $messages);
        $this->assertContains('type must be either "positive" or "negative"', $messages);
        $this->assertContains('value must be positive', $messages);
        $this->assertContains('unit is required', $messages);
        $this->assertContains('reference is required', $messages);
    }
}
