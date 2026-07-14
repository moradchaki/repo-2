<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class SearchController extends AbstractController
{
    #[Route('/search', name: 'search')]
    public function index(Request $request, ProductRepository $productRepository): Response
    {
        $query = trim($request->query->get('q', ''));
        $products = $query !== '' ? $productRepository->search($query) : [];

        return $this->render('pages/search.html.twig', [
            'query' => $query,
            'products' => $products,
        ]);
    }

    #[Route('/search/json', name: 'search_json')]
    public function searchJson(Request $request, ProductRepository $productRepository): JsonResponse
    {
        $query = trim($request->query->get('q', ''));

        if (strlen($query) < 2) {
            return new JsonResponse([]);
        }

        $products = $productRepository->search($query);

        $results = [];
        foreach ($products as $product) {
            $results[] = [
                'id' => $product->getId(),
                'name' => $product->getName(),
                'price' => $product->getPrice(),
                'slug' => $product->getSlug(),
                'imageUrl' => $product->getImageUrl(),
                'sku' => $product->getSku(),
            ];
        }

        return new JsonResponse($results);
    }
}
