<?php

namespace App\Controller;

use App\Entity\Devis;
use App\Entity\Order;
use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DevisController extends AbstractController
{
    #[Route('/product/{slug}/devis', name: 'product_devis')]
    public function download(string $slug, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $product = $entityManager->getRepository(Product::class)->findOneBy(['slug' => $slug]);

        if (!$product) {
            throw $this->createNotFoundException('Product not found.');
        }

        $devisNumber = 'DEV-' . strtoupper(bin2hex(random_bytes(6)));
        $total = $product->getPrice();

        $devis = new Devis();
        $devis->setDevisNumber($devisNumber);
        $devis->setProduct($product);
        $devis->setUser($this->getUser());
        $devis->setUnitPrice($product->getPrice());
        $devis->setQuantity(1);
        $devis->setTotal($total);
        $devis->setStatus('issued');
        $entityManager->persist($devis);
        $entityManager->flush();

        $html = $this->renderView('pages/devis.html.twig', [
            'devis' => $devis,
            'product' => $product,
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return new Response(
            $dompdf->output(),
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => sprintf(
                    'inline; filename="devis-%s.pdf',
                    $devisNumber
                ),
            ]
        );
    }

    #[Route('/order/{reference}/devis', name: 'order_devis')]
    public function orderDevis(string $reference, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $order = $entityManager->getRepository(Order::class)->findOneBy([
            'reference' => $reference,
            'user' => $this->getUser(),
        ]);

        if (!$order) {
            throw $this->createNotFoundException('Order not found.');
        }

        $items = $order->getItems();
        if ($items->isEmpty()) {
            throw $this->createNotFoundException('Order has no items.');
        }

        $firstItem = $items->first();
        $product = $firstItem->getProduct();

        $devisNumber = 'DEV-' . strtoupper(bin2hex(random_bytes(6)));

        $devis = new Devis();
        $devis->setDevisNumber($devisNumber);
        $devis->setProduct($product);
        $devis->setUser($this->getUser());
        $devis->setUnitPrice($order->getSubtotal());
        $devis->setQuantity(1);
        $devis->setTotal($order->getTotal());
        $devis->setStatus('issued');
        $entityManager->persist($devis);
        $entityManager->flush();

        $html = $this->renderView('pages/order_devis.html.twig', [
            'devis' => $devis,
            'order' => $order,
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return new Response(
            $dompdf->output(),
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => sprintf(
                    'inline; filename="devis-%s.pdf"',
                    $devisNumber
                ),
            ]
        );
    }
}
