<?php

declare(strict_types=1);

namespace App\Dashboard\Presentation\Controller;

use App\Dashboard\Application\Query\GetDashboardHandler;
use App\Dashboard\Application\Query\GetDashboardQuery;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class DashboardController extends AbstractController
{
    public function __construct(
        private readonly GetDashboardHandler $queryHandler,
    ) {
    }

    #[Route('/dashboard', name: 'dashboard_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        // 1. Extract and sanitize Pagination
        $page  = max(1, $request->query->getInt('page', 1));
        $limit = $request->query->getInt('limit', 50);
        
        // Enforce sensible boundary limits
        if ($limit < 1 || $limit > 500) {
            $limit = 50;
        }

        // 2. Extract Sorting
        $sortBy    = (string) $request->query->get('sort', 'created_at');
        $direction = strtoupper((string) $request->query->get('direction', 'DESC'));
        
        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            $direction = 'DESC';
        }

        // 3. Extract Filtering
        $statusFilter = $request->query->get('status');
        $statusFilter = (is_string($statusFilter) && $statusFilter !== '') ? $statusFilter : null;

        // 4. Construct Query Model
        $query = new GetDashboardQuery(
            page: $page,
            limit: $limit,
            sortBy: $sortBy,
            direction: $direction,
            statusFilter: $statusFilter,
        );

        // 5. Execute via Handler
        $result = $this->queryHandler->__invoke($query);

        return $this->render('dashboard/index.html.twig', [
            'data' => $result,
        ]);
    }
}
