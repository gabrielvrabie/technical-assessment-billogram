<?php

declare(strict_types=1);

namespace App\Controller\Action;

use App\Mapper\CreateFinanceTransactionRequestMapper;
use App\Model\CreateFinanceTransactionRequest;
use App\Service\FinanceTransactionService;
use FOS\RestBundle\Controller\Annotations as Rest;
use FOS\RestBundle\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsController]
final readonly class CreateFinanceTransactionAction
{
    public function __construct(
        private FinanceTransactionService $financeTransactionService,
        private CreateFinanceTransactionRequestMapper $mapper,
        private ValidatorInterface $validator
    ) {
    }

    #[Rest\Post(path: '/api/records', name: 'api_records_create')]
    public function __invoke(#[MapRequestPayload] CreateFinanceTransactionRequest $request): View
    {
        try {
            // Validate the DTO
            $violations = $this->validator->validate($request);
            if (count($violations) > 0) {
                $errors = [];
                foreach ($violations as $violation) {
                    $errors[] = $violation->getPropertyPath() . ': ' . $violation->getMessage();
                }
                return View::create(['errors' => $errors], Response::HTTP_BAD_REQUEST);
            }

            // Map DTO to ApplicationFinanceTransaction
            $applicationTransaction = $this->mapper->map($request);

            // Process the application transaction
            $processed = $this->financeTransactionService->processRecord($applicationTransaction);
            
            if ($processed === true) {
                return View::create([
                    'message' => 'Finance transaction processed successfully',
                    'recordId' => $request->recordId
                ], Response::HTTP_CREATED);
            } else {
                // Could be due to threshold exceeded or duplicate
                return View::create([
                    'message' => 'Finance transaction processing completed with alert or duplicate detection',
                    'recordId' => $request->recordId,
                    'processed' => false
                ], Response::HTTP_ACCEPTED);
            }

        } catch (\Exception $e) {
            return View::create([
                'error' => 'Failed to process finance transaction',
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
