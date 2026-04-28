<?php
// src/Twig/SiteCustomizationExtension.php
namespace App\Twig;

use App\Repository\SiteCustomizationRepository;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

class SiteCustomizationExtension extends AbstractExtension implements GlobalsInterface
{
    private array $cache = [];

    public function __construct(private SiteCustomizationRepository $repo) {}

    public function getGlobals(): array
    {
        if (empty($this->cache)) {
            $all = $this->repo->findAll();
            foreach ($all as $item) {
                $this->cache[$item->getConfigKey()] = $item->getConfigValue();
            }
        }
        return ['site_config' => $this->cache];
    }
}