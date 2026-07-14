<?php

namespace App\Controller;

use App\Entity\Address;
use App\Entity\Facture;
use App\Entity\Order;
use App\Entity\OrderItem;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CheckoutController extends AbstractController
{
    #[Route('/checkout', name: 'checkout', methods: ['GET', 'POST'])]
    public function checkout(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $cart = $this->getUser()->getCart();

        if (!$cart || $cart->getItems()->isEmpty()) {
            $this->addFlash('error', 'Your cart is empty.');
            return $this->redirectToRoute('cart');
        }

        $form = $this->createForm(\App\Form\CheckoutFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            $address = new Address();
            $address->setStreet($data['street']);
            $address->setCity($data['city']);
            $address->setPostalCode($data['postalCode']);
            $address->setCountry($data['country']);
            $address->setLabel('Shipping');
            $address->setUser($this->getUser());
            $entityManager->persist($address);

            $subtotal = 0;
            foreach ($cart->getItems() as $item) {
                $subtotal += (float) $item->getProduct()->getPrice() * $item->getQuantity();
            }

            $reference = 'ORD-' . strtoupper(bin2hex(random_bytes(8)));

            $order = new Order();
            $order->setReference($reference);
            $order->setSubtotal((string) $subtotal);
            $order->setShippingCost('0');
            $order->setTax('0');
            $order->setTotal((string) $subtotal);
            $order->setUser($this->getUser());
            $order->setShippingAddress($address);
            $entityManager->persist($order);

            foreach ($cart->getItems() as $item) {
                $product = $item->getProduct();

                $orderItem = new OrderItem();
                $orderItem->setOrder($order);
                $orderItem->setProduct($product);
                $orderItem->setProductName($product->getName());
                $orderItem->setProductSku($product->getSku());
                $orderItem->setUnitPrice($product->getPrice());
                $orderItem->setQuantity($item->getQuantity());
                $orderItem->setTotal((string) ((float) $product->getPrice() * $item->getQuantity()));

                $order->addItem($orderItem);
                $entityManager->persist($orderItem);

                $product->setStock(max(0, $product->getStock() - $item->getQuantity()));
            }

            foreach ($cart->getItems() as $item) {
                $cart->removeItem($item);
                $entityManager->remove($item);
            }

            $entityManager->flush();

            $factureNumber = 'FAC-' . strtoupper(bin2hex(random_bytes(6)));
            $facture = new Facture();
            $facture->setInvoiceNumber($factureNumber);
            $facture->setOrder($order);
            $facture->setSubtotal($order->getSubtotal());
            $facture->setTax($order->getTax());
            $facture->setShippingCost($order->getShippingCost());
            $facture->setTotal($order->getTotal());
            $facture->setStatus('issued');
            $entityManager->persist($facture);
            $entityManager->flush();

            $this->addFlash('success', 'Order placed! Your reference is ' . $reference . '.');

            return $this->redirectToRoute('order_confirmation', ['reference' => $reference]);
        }

        return $this->render('pages/checkout.html.twig', [
            'cart' => $cart,
            'form' => $form,
        ]);
    }

    #[Route('/order/{reference}', name: 'order_confirmation')]
    public function confirmation(string $reference, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $order = $entityManager->getRepository(Order::class)->findOneBy([
            'reference' => $reference,
            'user' => $this->getUser(),
        ]);

        if (!$order) {
            throw $this->createNotFoundException('Order not found.');
        }

        return $this->render('pages/confirmation.html.twig', [
            'order' => $order,
        ]);
    }
}
