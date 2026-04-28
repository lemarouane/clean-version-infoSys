<?php
// src/Controller/SiteCustomizationController.php
namespace App\Controller;

use App\Entity\SiteCustomization;
use App\Repository\SiteCustomizationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/customization')]
#[IsGranted('ROLE_ADMIN')]
class SiteCustomizationController extends AbstractController
{
public function __construct(
    private SiteCustomizationRepository $repo,
    private EntityManagerInterface $em,
    private string $customizationDirectory  // ← injected via bind or explicit config
) {}

    #[Route('/', name: 'app_customization_index')]
    public function index(): Response
    {
        $configs = $this->repo->findAll();
        $grouped = [];
        foreach ($configs as $config) {
            $grouped[$config->getConfigType()][] = $config;
        }

        return $this->render('customization/index.html.twig', [
            'grouped' => $grouped,
            'configs' => $configs,
        ]);
    }

    #[Route('/update', name: 'app_customization_update', methods: ['POST'])]
    public function update(Request $request): Response
    {
        $data = $request->request->all();
        $files = $request->files->all();

        foreach ($data as $key => $value) {
            if (str_starts_with($key, 'config_')) {
                $configKey = substr($key, 7);
                $config = $this->repo->findByKey($configKey);
                if ($config) {
                    $config->setConfigValue($value);
                    $this->em->persist($config);
                }
            }
        }

        // Handle image uploads
        foreach ($files as $key => $file) {
            if (str_starts_with($key, 'image_') && $file) {
                $configKey = substr($key, 6);
                $config = $this->repo->findByKey($configKey);
                if ($config && $file->isValid()) {
                    $uploadDir = $this->customizationDirectory . '/';

                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    $filename = $configKey . '_' . uniqid() . '.' . $file->guessExtension();
                    $file->move($uploadDir, $filename);
                    $config->setConfigValue('uploads/customization/' . $filename);
                    $this->em->persist($config);
                }
            }
        }

        $this->em->flush();
        $this->addFlash('success', 'Paramètres mis à jour avec succès.');

        return $this->redirectToRoute('app_customization_index');
    }
}