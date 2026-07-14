<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:products:assign-categories', description: 'Assign categories to existing products based on SKU prefix')]
class ProductAssignCategoriesCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Assigning Categories to Products');

        $categories = [];
        foreach ($this->entityManager->getRepository(Category::class)->findAll() as $cat) {
            $categories[$cat->getSlug()] = $cat;
        }

        $products = $this->entityManager->getRepository(Product::class)->findAll();
        $count = 0;

        foreach ($products as $product) {
            $sku = $product->getSku();
            $name = strtolower($product->getName());

            $assigned = [];

            if (str_starts_with($sku, 'MB') || str_starts_with($sku, 'MBA') || str_starts_with($sku, 'MMIN') || str_starts_with($sku, 'MSTU') || str_starts_with($sku, 'MPRO') || str_starts_with($sku, 'IMAC') || str_contains($name, 'macbook') || str_contains($name, 'mac mini') || str_contains($name, 'mac studio') || str_contains($name, 'mac pro') || str_contains($name, 'imac')) {
                $assigned[] = 'mac';
            }
            if (str_starts_with($sku, 'IPAD') || str_starts_with($sku, 'IPDP') || str_starts_with($sku, 'IPDA') || str_starts_with($sku, 'IPADM') || str_starts_with($sku, 'APL-PEN') || str_starts_with($sku, 'KB-IPAD') || str_starts_with($sku, 'KB-IPDP') || str_starts_with($sku, 'KB-IPDA') || str_contains($name, 'ipad') || str_contains($name, 'apple pencil')) {
                $assigned[] = 'ipad';
            }
            if (str_starts_with($sku, 'IPH') || str_starts_with($sku, 'CASE-IP') || str_starts_with($sku, 'CHRG-MAGSAFE') || str_contains($name, 'iphone')) {
                $assigned[] = 'iphone';
            }
            if (str_starts_with($sku, 'AW') || str_starts_with($sku, 'BAND-') || str_starts_with($sku, 'CHRG-AW') || str_starts_with($sku, 'DOCK-AW') || str_starts_with($sku, 'PROT-AW') || str_contains($name, 'apple watch')) {
                $assigned[] = 'watch';
            }
            if (str_starts_with($sku, 'APD') || str_starts_with($sku, 'BTS-') || str_starts_with($sku, 'CASE-APD') || str_starts_with($sku, 'CLEAN-APD') || str_starts_with($sku, 'BLK-APD') || str_starts_with($sku, 'TIPS-APD') || str_starts_with($sku, 'CBL-APD') || str_starts_with($sku, 'CASE-APD') || str_contains($name, 'airpod') || str_contains($name, 'beats')) {
                $assigned[] = 'airpods';
            }

            foreach ($assigned as $catSlug) {
                if (isset($categories[$catSlug])) {
                    $product->addCategory($categories[$catSlug]);
                }
            }

            $this->entityManager->persist($product);
            $count++;

            if ($count % 50 === 0) {
                $this->entityManager->flush();
                $io->text("Processed $count products...");
            }
        }

        $this->entityManager->flush();
        $io->success("Done! Categories assigned to $count products.");

        return Command::SUCCESS;
    }
}
