<?php

declare(strict_types=1);

namespace App\Controller\Action;

use App\Enum\TransactionType;
use App\Service\FinanceTransactionService;
use FOS\RestBundle\Controller\Annotations as Rest;
use FOS\RestBundle\View\View;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final class GetAggregatedFinanceTransactionsAction
{
    public function __construct(
        private FinanceTransactionService $financeTransactionService
    ) {
    }

    #[Rest\Get(path: '/api/records/aggregated', name: 'api_records_aggregated')]
    public function __invoke(Request $request): View
    {
        try {
            $startTime = $request->query->get('startTime');
            $endTime = $request->query->get('endTime');
            $typeString = $request->query->get('type');

            // Validate query parameters
            if ($startTime && !strtotime($startTime)) {
                return View::create(['error' => 'Invalid startTime format'], Response::HTTP_BAD_REQUEST);
            }

            if ($endTime && !strtotime($endTime)) {
                return View::create(['error' => 'Invalid endTime format'], Response::HTTP_BAD_REQUEST);
            }

            $type = null;
            if ($typeString) {
                if (TransactionType::tryFrom($typeString) === null) {
                    return View::create(['error' => 'Invalid type. Must be "positive" or "negative"'], Response::HTTP_BAD_REQUEST);
                }
                $type = TransactionType::from($typeString);
            }

            $startDateTime = $startTime ? new \DateTimeImmutable($startTime) : null;
            $endDateTime = $endTime ? new \DateTimeImmutable($endTime) : null;

            $aggregatedData = $this->financeTransactionService->getAggregatedData(
                $startDateTime,
                $endDateTime,
                $type
            );

            return View::create([
                'data' => $aggregatedData,
                'filters' => [
                    'startTime' => $startTime,
                    'endTime' => $endTime,
                    'type' => $typeString
                ],
                'totalGroups' => count($aggregatedData)
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            return View::create([
                'error' => 'Failed to retrieve aggregated finance transactions',
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
