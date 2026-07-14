<?php

namespace App\Controller;

use App\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class InvoiceController extends AbstractController
{
    #[Route('/order/{reference}/invoice', name: 'order_invoice')]
    public function download(string $reference, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $order = $entityManager->getRepository(Order::class)->findOneBy([
            'reference' => $reference,
            'user' => $this->getUser(),
        ]);

        if (!$order) {
            throw $this->createNotFoundException('Order not found.');
        }

        $html = $this->renderView('pages/invoice.html.twig', [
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
                    'inline; filename="invoice-%s.pdf"',
                    $order->getReference()
                ),
            ]
        );
    }
}
