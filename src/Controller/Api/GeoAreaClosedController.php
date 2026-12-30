<?php

namespace App\Controller\Api;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Former public geo-area API. Admin maps now call /admin/geo-area.
 * Any remaining request here is rejected.
 */
#[Route('/geo-area', name: 'api_geo_area_closed_')]
class GeoAreaClosedController extends AbstractController
{
    #[Route('', name: 'root', methods: ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'])]
    #[Route('/{path}', name: 'path', requirements: ['path' => '.+'], methods: ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'])]
    public function closed(): JsonResponse
    {
        return $this->json(['error' => 'Forbidden'], JsonResponse::HTTP_FORBIDDEN);
    }
}
