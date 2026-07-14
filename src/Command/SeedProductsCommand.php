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
use Symfony\Component\String\Slugger\SluggerInterface;

#[AsCommand(name: 'app:seed:products', description: 'Seed 150 products across all categories.')]
class SeedProductsCommand extends Command
{
    private const CATEGORIES = [
        ['name' => 'Mac', 'position' => 1, 'description' => 'MacBook Air, MacBook Pro, iMac, Mac mini, Mac Studio, Mac Pro'],
        ['name' => 'iPad', 'position' => 2, 'description' => 'iPad Pro, iPad Air, iPad, iPad mini'],
        ['name' => 'iPhone', 'position' => 3, 'description' => 'iPhone 16 Pro, iPhone 16, iPhone 15, iPhone SE'],
        ['name' => 'Watch', 'position' => 4, 'description' => 'Apple Watch Ultra, Apple Watch Series, Apple Watch SE'],
        ['name' => 'AirPods', 'position' => 5, 'description' => 'AirPods Pro, AirPods, AirPods Max'],
        ['name' => 'Accessories', 'position' => 6, 'description' => 'Cables, adapters, cases, chargers, keyboards, mice'],
    ];

    private const PRODUCTS_BY_CATEGORY = [
        'Mac' => [
            ['MacBook Air 13" M4', 1099, 899, 'MAC-AIR-13-M4'],
            ['MacBook Air 15" M4', 1299, 1099, 'MAC-AIR-15-M4'],
            ['MacBook Pro 14" M4 Pro', 1999, 1799, 'MAC-PRO-14-M4P'],
            ['MacBook Pro 16" M4 Max', 2499, 2299, 'MAC-PRO-16-M4M'],
            ['iMac 24" M4', 1299, 1199, 'MAC-IMAC-24-M4'],
            ['Mac mini M4', 599, 499, 'MAC-MINI-M4'],
            ['Mac mini M4 Pro', 1399, 1299, 'MAC-MINI-M4P'],
            ['Mac Studio M4 Max', 1999, 1799, 'MAC-STUDIO-M4M'],
            ['Mac Studio M4 Ultra', 3999, 3699, 'MAC-STUDIO-M4U'],
            ['Mac Pro M4 Ultra', 6999, 6499, 'MAC-PRO-M4U'],
            ['MacBook Air 13" M3', 999, 899, 'MAC-AIR-13-M3'],
            ['MacBook Air 15" M3', 1199, 1099, 'MAC-AIR-15-M3'],
            ['MacBook Pro 14" M3 Pro', 1799, 1599, 'MAC-PRO-14-M3P'],
            ['MacBook Pro 16" M3 Max', 2199, 1999, 'MAC-PRO-16-M3M'],
            ['iMac 24" M3', 1199, 1099, 'MAC-IMAC-24-M3'],
            ['MacBook Air 13" M2', 899, 799, 'MAC-AIR-13-M2'],
            ['MacBook Air 15" M2', 1049, 949, 'MAC-AIR-15-M2'],
            ['MacBook Pro 13" M2', 1299, 1149, 'MAC-PRO-13-M2'],
            ['Mac mini M2', 499, 449, 'MAC-MINI-M2'],
            ['Mac mini M2 Pro', 1299, 1199, 'MAC-MINI-M2P'],
            ['Studio Display 27"', 1599, 1499, 'MAC-STUDIO-DISP'],
            ['Pro Display XDR 32"', 4999, 4799, 'MAC-PRO-DISP'],
            ['Magic Keyboard', 99, 89, 'MAC-KEYBOARD'],
            ['Magic Mouse', 79, 69, 'MAC-MOUSE'],
            ['Magic Trackpad', 129, 119, 'MAC-TRACKPAD'],
            ['MacBook Pro 14" M4', 1799, 1699, 'MAC-PRO-14-M4'],
            ['MacBook Pro 16" M4', 2199, 2099, 'MAC-PRO-16-M4'],
            ['iMac 24" M4 2TB', 1499, 1399, 'MAC-IMAC-24-M4-2TB'],
            ['MacBook Air 13" M4 24GB', 1299, 1199, 'MAC-AIR-13-M4-24'],
            ['Mac mini M4 512GB', 799, 699, 'MAC-MINI-M4-512'],
        ],
        'iPad' => [
            ['iPad Pro 11" M4', 999, 899, 'IPAD-PRO-11-M4'],
            ['iPad Pro 13" M4', 1299, 1199, 'IPAD-PRO-13-M4'],
            ['iPad Air 11" M2', 599, 549, 'IPAD-AIR-11-M2'],
            ['iPad Air 13" M2', 799, 749, 'IPAD-AIR-13-M2'],
            ['iPad 10th Gen', 349, 329, 'IPAD-10'],
            ['iPad 9th Gen', 299, 279, 'IPAD-9'],
            ['iPad mini 7th Gen', 499, 479, 'IPAD-MINI-7'],
            ['iPad mini 6th Gen', 449, 399, 'IPAD-MINI-6'],
            ['Apple Pencil Pro', 129, 119, 'IPAD-PENCIL-PRO'],
            ['Apple Pencil USB-C', 79, 69, 'IPAD-PENCIL-USBC'],
            ['Magic Keyboard for iPad Pro', 349, 329, 'IPAD-KEY-PRO'],
            ['Magic Keyboard for iPad Air', 299, 279, 'IPAD-KEY-AIR'],
            ['Smart Folio for iPad Pro 11"', 79, 69, 'IPAD-FOLIO-11'],
            ['Smart Folio for iPad Pro 13"', 99, 89, 'IPAD-FOLIO-13'],
            ['iPad Pro 12.9" M2', 1099, 999, 'IPAD-PRO-129-M2'],
            ['iPad Air 10.9" M1', 549, 499, 'IPAD-AIR-109-M1'],
            ['iPad 10th Gen Smart Keyboard', 159, 149, 'IPAD-SMART-KEY'],
            ['iPad USB-C Charger 20W', 19, 15, 'IPAD-CHARGER-20'],
            ['iPad USB-C Cable 1m', 19, 15, 'IPAD-CABLE-1M'],
            ['iPad Pro Camera Adapter', 69, 59, 'IPAD-CAM-ADAPT'],
            ['iPad Air 11" M2 512GB', 799, 749, 'IPAD-AIR-11-M2-512'],
            ['iPad Pro 11" M4 1TB', 1299, 1199, 'IPAD-PRO-11-M4-1TB'],
            ['iPad Pro 13" M4 1TB', 1599, 1499, 'IPAD-PRO-13-M4-1TB'],
            ['iPad mini 7th Gen 256GB', 649, 599, 'IPAD-MINI-7-256'],
            ['iPad 10th Gen 256GB', 499, 449, 'IPAD-10-256'],
        ],
        'iPhone' => [
            ['iPhone 16 Pro Max', 1199, 1099, 'IPH-16-PRO-MAX'],
            ['iPhone 16 Pro', 999, 899, 'IPH-16-PRO'],
            ['iPhone 16 Plus', 899, 829, 'IPH-16-PLUS'],
            ['iPhone 16', 799, 729, 'IPH-16'],
            ['iPhone 15 Pro Max', 1099, 999, 'IPH-15-PRO-MAX'],
            ['iPhone 15 Pro', 899, 799, 'IPH-15-PRO'],
            ['iPhone 15 Plus', 799, 729, 'IPH-15-PLUS'],
            ['iPhone 15', 699, 629, 'IPH-15'],
            ['iPhone 14 Pro Max', 999, 899, 'IPH-14-PRO-MAX'],
            ['iPhone 14 Pro', 799, 699, 'IPH-14-PRO'],
            ['iPhone 14 Plus', 699, 629, 'IPH-14-PLUS'],
            ['iPhone 14', 599, 529, 'IPH-14'],
            ['iPhone SE 3rd Gen', 429, 399, 'IPH-SE-3'],
            ['iPhone SE 2nd Gen', 349, 319, 'IPH-SE-2'],
            ['iPhone 13', 499, 449, 'IPH-13'],
            ['iPhone 13 mini', 429, 399, 'IPH-13-MINI'],
            ['iPhone 12', 399, 349, 'IPH-12'],
            ['iPhone 12 mini', 349, 299, 'IPH-12-MINI'],
            ['iPhone 11', 299, 249, 'IPH-11'],
            ['MagSafe Charger', 39, 35, 'IPH-MAGSAFE'],
            ['MagSafe Battery Pack', 99, 89, 'IPH-MAGSAFE-BAT'],
            ['iPhone Silicone Case', 49, 39, 'IPH-SILICONE-CASE'],
            ['iPhone Clear Case', 49, 39, 'IPH-CLEAR-CASE'],
            ['iPhone Leather Wallet', 59, 49, 'IPH-LEATHER-WALLET'],
            ['20W USB-C Power Adapter', 19, 15, 'IPH-CHARGER-20'],
            ['iPhone 16 Pro Max 1TB', 1599, 1499, 'IPH-16-PRO-MAX-1TB'],
            ['iPhone 16 Pro 1TB', 1299, 1199, 'IPH-16-PRO-1TB'],
            ['iPhone FineWoven Case', 59, 49, 'IPH-FINEWOVEN-CASE'],
            ['iPhone MagSafe Clear Case', 49, 39, 'IPH-MAGS-CLEAR'],
            ['iPhone MagSafe Silicone Case', 49, 39, 'IPH-MAGS-SILICONE'],
        ],
        'Watch' => [
            ['Apple Watch Ultra 2', 799, 749, 'WATCH-ULTRA-2'],
            ['Apple Watch Ultra', 699, 649, 'WATCH-ULTRA-1'],
            ['Apple Watch Series 10 46mm', 429, 399, 'WATCH-S10-46'],
            ['Apple Watch Series 10 42mm', 399, 379, 'WATCH-S10-42'],
            ['Apple Watch Series 9 45mm', 399, 349, 'WATCH-S9-45'],
            ['Apple Watch Series 9 41mm', 369, 319, 'WATCH-S9-41'],
            ['Apple Watch SE 2nd Gen 44mm', 249, 229, 'WATCH-SE2-44'],
            ['Apple Watch SE 2nd Gen 40mm', 219, 199, 'WATCH-SE2-40'],
            ['Apple Watch Series 8 45mm', 349, 299, 'WATCH-S8-45'],
            ['Apple Watch Series 8 41mm', 329, 279, 'WATCH-S8-41'],
            ['Apple Watch Series 7 45mm', 309, 269, 'WATCH-S7-45'],
            ['Apple Watch Series 7 41mm', 289, 249, 'WATCH-S7-41'],
            ['Nike Sport Band', 49, 39, 'WATCH-NIKE-BAND'],
            ['Solo Loop Band', 49, 39, 'WATCH-SOLO-LOOP'],
            ['Braided Solo Loop', 99, 89, 'WATCH-BRAIDED-LOOP'],
            ['Modern Buckle Band', 149, 129, 'WATCH-MODERN-BUCKLE'],
            ['Leather Link Band', 99, 89, 'WATCH-LEATHER-LINK'],
            ['Milanese Loop Band', 99, 89, 'WATCH-MILANESE'],
            ['Sport Loop Band', 49, 39, 'WATCH-SPORT-LOOP'],
            ['Apple Watch Magnetic Charger', 29, 25, 'WATCH-CHARGER'],
            ['Ocean Band for Ultra', 99, 89, 'WATCH-OCEAN-BAND'],
            ['Alpine Loop for Ultra', 99, 89, 'WATCH-ALPINE-LOOP'],
            ['Trail Loop for Ultra', 99, 89, 'WATCH-TRAIL-LOOP'],
            ['Titanium Link Bracelet', 449, 399, 'WATCH-TI-BRACELET'],
            ['Hermes Band', 499, 449, 'WATCH-HERMES-BAND'],
        ],
        'AirPods' => [
            ['AirPods Pro 2 USB-C', 249, 229, 'AIRPODS-PRO-2'],
            ['AirPods Pro 2 Lightning', 229, 199, 'AIRPODS-PRO-2-L'],
            ['AirPods 4 ANC', 179, 169, 'AIRPODS-4-ANC'],
            ['AirPods 4', 129, 119, 'AIRPODS-4'],
            ['AirPods 3', 169, 149, 'AIRPODS-3'],
            ['AirPods 2', 99, 89, 'AIRPODS-2'],
            ['AirPods Max USB-C', 549, 529, 'AIRPODS-MAX-USB'],
            ['AirPods Max Lightning', 499, 479, 'AIRPODS-MAX-L'],
            ['AirPods Pro Silicone Tips S', 7, 5, 'AIRPODS-TIPS-S'],
            ['AirPods Pro Silicone Tips M', 7, 5, 'AIRPODS-TIPS-M'],
            ['AirPods Pro Silicone Tips L', 7, 5, 'AIRPODS-TIPS-L'],
            ['AirPods Wireless Charging Case', 79, 69, 'AIRPODS-CASE-WIRELESS'],
            ['AirPods Pro MagSafe Case', 99, 89, 'AIRPODS-CASE-MAGS'],
            ['AirPods Max Smart Case', 69, 59, 'AIRPODS-MAX-CASE'],
            ['AirPods USB-C Cable', 19, 15, 'AIRPODS-CABLE-USB'],
        ],
        'Accessories' => [
            ['USB-C to Lightning Cable 2m', 29, 25, 'ACC-CABLE-UC2L-2M'],
            ['USB-C to Lightning Cable 1m', 19, 15, 'ACC-CABLE-UC2L-1M'],
            ['USB-C Charge Cable 2m', 29, 25, 'ACC-CABLE-UC-2M'],
            ['USB-C Charge Cable 1m', 19, 15, 'ACC-CABLE-UC-1M'],
            ['35W Dual USB-C Charger', 59, 49, 'ACC-CHARGER-35W'],
            ['70W USB-C Power Adapter', 59, 49, 'ACC-CHARGER-70W'],
            ['96W USB-C Power Adapter', 79, 69, 'ACC-CHARGER-96W'],
            ['140W USB-C Power Adapter', 99, 89, 'ACC-CHARGER-140W'],
            ['MagSafe Duo Charger', 129, 109, 'ACC-MAGS-DUO'],
            ['MagSafe Cable 1m', 39, 35, 'ACC-MAGS-CABLE-1M'],
            ['MagSafe Cable 2m', 49, 45, 'ACC-MAGS-CABLE-2M'],
            ['Belkin 3-in-1 MagSafe Stand', 149, 129, 'ACC-BELKIN-3IN1'],
            ['Belkin BoostCharge Pro', 99, 89, 'ACC-BELKIN-BOOST'],
            ['AirTag', 29, 25, 'ACC-AIRTAG'],
            ['AirTag Leather Key Ring', 35, 29, 'ACC-AIRTAG-KEY'],
            ['AirTag Loop', 29, 25, 'ACC-AIRTAG-LOOP'],
            ['HomePod mini', 99, 89, 'ACC-HOMEPOD-MINI'],
            ['HomePod 2nd Gen', 299, 279, 'ACC-HOMEPOD-2'],
            ['Apple TV 4K 64GB', 129, 119, 'ACC-ATV-4K-64'],
            ['Apple TV 4K 128GB', 149, 139, 'ACC-ATV-4K-128'],
            ['USB-C to SD Card Reader', 29, 25, 'ACC-SD-READER'],
            ['USB-C Digital AV Adapter', 69, 59, 'ACC-DIGITAL-AV'],
            ['USB-C VGA Adapter', 69, 59, 'ACC-VGA-ADAPT'],
            ['Thunderbolt 4 Cable 2m', 69, 59, 'ACC-TB4-2M'],
            ['Thunderbolt 4 Pro Cable 3m', 159, 139, 'ACC-TB4-3M'],
        ],
    ];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private SluggerInterface $slugger,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $categoryRepo = $this->entityManager->getRepository(Category::class);
        $productRepo = $this->entityManager->getRepository(Product::class);

        $categories = [];
        foreach (self::CATEGORIES as $data) {
            $category = $categoryRepo->findOneBy(['slug' => $this->slugger->slug($data['name'])->lower()]);
            if (!$category) {
                $category = new Category();
                $category->setName($data['name']);
                $category->setSlug($this->slugger->slug($data['name'])->lower());
                $category->setDescription($data['description']);
                $category->setPosition($data['position']);
                $this->entityManager->persist($category);
                $io->note("Created category: {$data['name']}");
            }
            $categories[$data['name']] = $category;
        }
        $this->entityManager->flush();

        $total = 0;
        $descriptions = [
            'Experience unparalleled performance with the latest Apple technology.',
            'Designed to elevate your workflow with stunning display and all-day battery.',
            'Packed with groundbreaking features that redefine what is possible.',
            'Engineered for those who demand the very best in every detail.',
            'Seamless integration across all your Apple devices for a magical experience.',
            'Built with sustainable materials without compromising on performance.',
            'The perfect balance of power, portability, and precision engineering.',
            'Pushing the boundaries of innovation with every generation.',
            'Crafted from premium materials with an attention to detail like no other.',
            'Unlock your creative potential with professional-grade capabilities.',
            'Lightning-fast performance that keeps up with your busiest days.',
            'Immersive audio and crystal-clear display for entertainment on the go.',
            'The ultimate tool for professionals who refuse to compromise.',
            'Designed around your workflow with intuitive controls and powerful internals.',
            'A masterpiece of industrial design and engineering innovation.',
            'Reliable performance you can count on, day in and day out.',
            'Compact yet powerful, designed to fit seamlessly into your lifestyle.',
            'Next-generation technology that anticipates your every move.',
            'Stunningly thin and light without sacrificing an ounce of performance.',
            'Built to inspire creativity and empower your everyday.',
        ];

        foreach (self::PRODUCTS_BY_CATEGORY as $catName => $products) {
            $category = $categories[$catName];

            foreach ($products as [$name, $price, $compareAt, $sku]) {
                $slug = strtolower($this->slugger->slug($name)) . '-' . bin2hex(random_bytes(4));

                $existing = $productRepo->findOneBy(['sku' => $sku]);
                if ($existing) {
                    $io->warning("SKU $sku already exists. Skipping.");
                    continue;
                }

                $product = new Product();
                $product->setName($name);
                $product->setSlug($slug);
                $product->setDescription($descriptions[array_rand($descriptions)]);
                $product->setPrice((string) $price);
                $product->setCompareAtPrice((string) $compareAt);
                $product->setSku($sku);
                $product->setStock(random_int(5, 150));
                $product->setIsActive(true);
                $product->setImageUrl(null);
                $product->addCategory($category);

                $this->entityManager->persist($product);
                $total++;
            }
        }

        $this->entityManager->flush();
        $io->success("Seeded $total products across " . count(self::CATEGORIES) . " categories.");

        return Command::SUCCESS;
    }
}
