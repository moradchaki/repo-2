<?php

namespace App\Twig\Components;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent('feature_item')]
class FeatureItem
{
    public string $text;
    public string $icon = 'check_circle';
}
