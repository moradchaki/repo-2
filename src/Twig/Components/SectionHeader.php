<?php

namespace App\Twig\Components;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent('section_header')]
class SectionHeader
{
    public string $title;
    public string $subtitle = '';
    public string $alignment = 'center';
}
