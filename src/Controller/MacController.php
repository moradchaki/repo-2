<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Order;
use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MacController extends AbstractController
{
    #[Route('/', name: 'home')]
    public function index(): Response
    {
        return $this->render('home/index.html.twig');
    }

    #[Route('/mac', name: 'mac')]
    public function mac(EntityManagerInterface $entityManager): Response
    {
        $category = $entityManager->getRepository(Category::class)->findOneBy(['slug' => 'mac']);
        $products = $category ? $category->getProducts() : [];

        return $this->render('pages/mac.html.twig', [
            'products' => $products,
        ]);
    }

    #[Route('/ipad', name: 'ipad')]
    public function ipad(EntityManagerInterface $entityManager): Response
    {
        $category = $entityManager->getRepository(Category::class)->findOneBy(['slug' => 'ipad']);
        $products = $category ? $category->getProducts() : [];

        return $this->render('pages/ipad.html.twig', [
            'products' => $products,
        ]);
    }

    #[Route('/iphone', name: 'iphone')]
    public function iphone(EntityManagerInterface $entityManager): Response
    {
        $category = $entityManager->getRepository(Category::class)->findOneBy(['slug' => 'iphone']);
        $products = $category ? $category->getProducts() : [];

        return $this->render('pages/iphone.html.twig', [
            'products' => $products,
        ]);
    }

    #[Route('/watch', name: 'watch')]
    public function watch(EntityManagerInterface $entityManager): Response
    {
        $category = $entityManager->getRepository(Category::class)->findOneBy(['slug' => 'watch']);
        $products = $category ? $category->getProducts() : [];

        return $this->render('pages/watch.html.twig', [
            'products' => $products,
        ]);
    }

    #[Route('/airpods', name: 'airpods')]
    public function airpods(EntityManagerInterface $entityManager): Response
    {
        $category = $entityManager->getRepository(Category::class)->findOneBy(['slug' => 'airpods']);
        $products = $category ? $category->getProducts() : [];

        return $this->render('pages/airpods.html.twig', [
            'products' => $products,
        ]);
    }

    #[Route('/support', name: 'support')]
    public function support(): Response
    {
        return $this->render('pages/support.html.twig');
    }

    #[Route('/products', name: 'products')]
    public function products(EntityManagerInterface $entityManager): Response
    {
        $products = $entityManager->getRepository(Product::class)->findBy(['isActive' => true], ['createdAt' => 'DESC']);

        return $this->render('pages/products.html.twig', [
            'products' => $products,
        ]);
    }

    #[Route('/orders', name: 'orders')]
    public function orders(EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $orders = $entityManager->getRepository(Order::class)->findBy(
            ['user' => $this->getUser()],
            ['createdAt' => 'DESC']
        );

        return $this->render('pages/orders.html.twig', [
            'orders' => $orders,
        ]);
    }

    #[Route('/product/{slug}', name: 'product_show')]
    public function show(string $slug, EntityManagerInterface $entityManager): Response
    {
        $product = $entityManager->getRepository(Product::class)->findOneBy(['slug' => $slug]);

        if (!$product) {
            throw $this->createNotFoundException('Product not found.');
        }

        return $this->render('pages/show.html.twig', [
            'product' => $product,
        ]);
    }
}
