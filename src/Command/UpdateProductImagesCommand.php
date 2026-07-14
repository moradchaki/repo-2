<?php

namespace App\Command;

use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:update:product-images', description: 'Replace all product image_url with real Apple.com images.')]
class UpdateProductImagesCommand extends Command
{
    private const MAC = [
        'MAC-AIR-13-' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/macbook-air-midnight-select-2022?wid=400&hei=400&fmt=jpeg&qlt=95&.v=202203220585',
        'MAC-AIR-15-' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/macbook-air-midnight-select-2022?wid=400&hei=400&fmt=jpeg&qlt=95&.v=202203220585',
        'MAC-PRO-14-' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/macbook-pro-14-space-black-select-202310?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1693332374902',
        'MAC-PRO-16-' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/macbook-pro-16-space-black-select-202310?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1693332381701',
        'MAC-PRO-13-' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/macbook-pro-13-space-gray-select-2020?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1610388645000',
        'MAC-IMAC-24-' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/imac-24-blue-select-202310?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1693375024010',
        'MAC-MINI-' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/mac-mini-silver-select-202310?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1693333108769',
        'MAC-STUDIO-' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/mac-studio-silver-select-202306?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1686261365105',
        'MAC-PRO-M4U' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/mac-pro-silver-select-202306?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1686261360132',
        'MAC-PRO-DISP' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/pro-display-xdr-hero?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1572369508000',
        'MAC-STUDIO-DISP' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/studio-display-hero-202203?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1647266770000',
        'MAC-KEYBOARD' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/magic-keyboard-hero-202311?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1698978111392',
        'MAC-MOUSE' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/magic-mouse-hero-202311?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1698978307373',
        'MAC-TRACKPAD' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/magic-trackpad-hero-202311?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1698978400298',
    ];

    private const IPAD = [
        'IPAD-PRO-11-M4' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/ipad-pro-11-select-202405?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1713402431620',
        'IPAD-PRO-13-M4' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/ipad-pro-13-select-202405?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1713402443131',
        'IPAD-AIR-11-M2' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/ipad-air-11-select-202405?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1713401848556',
        'IPAD-AIR-13-M2' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/ipad-air-13-select-202405?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1713401860559',
        'IPAD-10' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/ipad-10th-gen-select-202210?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1664419923000',
        'IPAD-9' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/ipad-9th-gen-select-202109?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1631754328000',
        'IPAD-MINI-7' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/ipad-mini-select-202405?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1713401746608',
        'IPAD-MINI-6' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/ipad-mini-select-202109?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1631157053000',
    ];

    private const IPHONE = [
        'IPH-16-PRO-MAX' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/iphone-16-pro-max-desert-titanium-select?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1725567191000',
        'IPH-16-PRO' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/iphone-16-pro-desert-titanium-select?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1725567135071',
        'IPH-16-PLUS' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/iphone-16-plus-ultramarine-select?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1725559200319',
        'IPH-16' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/iphone-16-ultramarine-select?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1725559194584',
        'IPH-15-PRO-MAX' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/iphone-15-pro-max-natural-titanium-select?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1693059079098',
        'IPH-15-PRO' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/iphone-15-pro-natural-titanium-select?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1692992318722',
        'IPH-15-PLUS' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/iphone-15-plus-pink-select?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1692992293414',
        'IPH-15' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/iphone-15-pink-select?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1692992253775',
        'IPH-14-PRO-MAX' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/iphone-14-pro-max-deep-purple-select?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1663163218266',
        'IPH-14-PRO' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/iphone-14-pro-deep-purple-select?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1663163193200',
        'IPH-14-PLUS' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/iphone-14-plus-blue-select?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1663163137833',
        'IPH-14' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/iphone-14-blue-select?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1663163156291',
        'IPH-SE-3' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/iphone-se-midnight-select-202203?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1646118503000',
        'IPH-13' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/iphone-13-midnight-select-2021?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1631817738000',
        'IPH-13-MINI' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/iphone-13-mini-midnight-select-2021?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1631813151000',
        'IPH-12' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/iphone-12-black-select-2020?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1603764831000',
        'IPH-11' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/iphone-11-black-select-2019?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1568385214000',
    ];

    private const WATCH = [
        'WATCH-ULTRA-2' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/watch-ultra-2-titanium-case-ocean-band-orange-select?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1692846276775',
        'WATCH-S10-46' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/watch-series-10-46-aluminum-rose-gold-select?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1725627791000',
        'WATCH-S10-42' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/watch-series-10-42-aluminum-rose-gold-select?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1725627788000',
        'WATCH-S9-45' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/watch-series-9-aluminum-midnight-45mm-select?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1692844984497',
        'WATCH-SE2-44' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/watch-se-aluminum-midnight-44mm-select?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1692844943918',
    ];

    private const AIRPODS = [
        'AIRPODS-PRO-2' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/airpods-pro-2-hero-select-202409?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1725490857208',
        'AIRPODS-4-ANC' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/airpods-4-anc-hero-select-202409?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1725424469410',
        'AIRPODS-4' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/airpods-4-hero-select-202409?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1725424476410',
        'AIRPODS-3' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/airpods-3-hero-select-2021?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1632260345000',
        'AIRPODS-MAX-USB' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/airpods-max-hero-select-202409?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1725515236575',
    ];

    private const ACCESSORIES = [
        'ACC-CABLE' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/usb-c-charge-cable-1m-hero?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1664482435000',
        'ACC-CHARGER' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/35w-dual-usb-c-charger-hero?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1710204246255',
        'ACC-MAGS' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/magsafe-charger-hero-202409?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1725439124950',
        'ACC-AIRTAG' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/airtag-hero-select-202104?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1617916477000',
        'ACC-HOMEPOD-MINI' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/homepod-mini-hero-select-white-202310?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1697215445000',
        'ACC-ATV' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/apple-tv-4k-hero-select-202210?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1665851026000',
        'ACC-SD-READER' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/usb-c-to-sd-card-reader-hero?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1666022207000',
        'ACC-DIGITAL-AV' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/usb-c-digital-av-multiport-adapter-hero?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1666022153000',
        'ACC-TB4' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/thunderbolt-4-cable-pro-3m-hero?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1648824106000',
    ];

    private const FALLBACKS = [
        'Mac' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/store-card-40-macbook-air-202503?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1741205392692',
        'iPad' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/store-card-40-ipad-pro-202405?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1713394405264',
        'iPhone' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/store-card-40-iphone-16-pro-202409?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1725558130644',
        'Watch' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/store-card-40-watch-ultra-202409?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1725455319878',
        'AirPods' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/store-card-40-airpods-pro-202409?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1725540231347',
        'Accessories' => 'https://store.storeimages.cdn-apple.com/1/as-images.apple.com/is/store-card-40-accessories-202503?wid=400&hei=400&fmt=jpeg&qlt=95&.v=1742232650608',
    ];

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $repo = $this->entityManager->getRepository(Product::class);
        $products = $repo->findAll();

        if (empty($products)) {
            $io->warning('No products found in the database.');
            return Command::SUCCESS;
        }

        $mapped = array_merge(self::MAC, self::IPAD, self::IPHONE, self::WATCH, self::AIRPODS, self::ACCESSORIES);

        $updated = 0;
        foreach ($products as $product) {
            $sku = $product->getSku();
            $url = null;

            foreach ($mapped as $prefix => $imageUrl) {
                if (str_starts_with($sku, $prefix)) {
                    $url = $imageUrl;
                    break;
                }
            }

            if (!$url) {
                $category = $product->getCategories()->first();
                $catName = $category ? $category->getName() : 'Accessories';
                $url = self::FALLBACKS[$catName] ?? self::FALLBACKS['Accessories'];
            }

            $product->setImageUrl($url);
            $updated++;
        }

        $this->entityManager->flush();
        $io->success("Updated $updated products with Apple.com image URLs.");

        return Command::SUCCESS;
    }
}
