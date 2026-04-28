<?php

namespace App\Controller;

use App\Entity\SoutenanceAssignment;
use App\Entity\Personnel;
use App\Entity\Stageencad;
use App\Repository\FiliereRepository;
use App\Repository\FiliereSalleAssignmentRepository;
use App\Repository\SoutenanceAssignmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Security;
use Psr\Log\LoggerInterface;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/soutenance-assignment')]
class SoutenanceAssignmentController extends AbstractController
{
    private $security;
    private $logger;
    private $translator;

    public function __construct(
        Security $security,
        LoggerInterface $logger,
        TranslatorInterface $translator
    ) {
        $this->security = $security;
        $this->logger = $logger;
        $this->translator = $translator;
    }

    #[Route('/assign', name: 'soutenance_assignment_assign', methods: ['POST'])]
    public function assign(
        Request $request,
        EntityManagerInterface $entityManager,
        FiliereSalleAssignmentRepository $filiereSalleRepository,
        SoutenanceAssignmentRepository $soutenanceAssignmentRepository
    ): JsonResponse {
        $this->denyAccessUnlessGranted('ROLE_CHEF_FIL');

        $data = json_decode($request->getContent(), true);
        $this->logger->debug('Soutenance assignment data received', ['data' => $data]);

        $studentCode = $data['studentCode'] ?? null;
        $studentName = $data['studentName'] ?? null;
        $filiereSalleId = $data['filiereSalleId'] ?? null;
        $date = $data['date'] ?? null;
        $startHour = $data['startHour'] ?? null;
        $endHour = $data['endHour'] ?? null;
        $juries = $data['juries'] ?? [];
        $codeStage = $data['codeStage'] ?? null;

        // Log the received codeStage for debugging
        $this->logger->debug('Received codeStage value', [
            'codeStage' => $codeStage,
            'type' => gettype($codeStage),
            'isEmpty' => empty($codeStage)
        ]);

        if (!$studentCode || !$studentName || !$filiereSalleId || !$date || !$startHour || !$endHour || empty($juries) || !$codeStage) {
            $this->logger->warning('Missing required fields', ['data' => $data]);
            return new JsonResponse(['success' => false, 'message' => 'Tous les champs sont requis, y compris le code de stage.'], 400);
        }

        $filiereSalle = $filiereSalleRepository->find($filiereSalleId);
        if (!$filiereSalle) {
            $this->logger->error('Filiere salle assignment not found', ['filiereSalleId' => $filiereSalleId]);
            return new JsonResponse(['success' => false, 'message' => 'Assignation de salle non trouvée.'], 404);
        }

        $dateObj = \DateTime::createFromFormat('Y-m-d', $date);
        if (!$dateObj || $dateObj < $filiereSalle->getDateDebut() || $dateObj > $filiereSalle->getDateFin()) {
            $this->logger->warning('Invalid date or outside assigned period', ['date' => $date]);
            return new JsonResponse(['success' => false, 'message' => 'Date hors de la période assignée.'], 400);
        }

        $startHourObj = \DateTime::createFromFormat('H:i', $startHour);
        $endHourObj = \DateTime::createFromFormat('H:i', $endHour);
        if (!$startHourObj || !$endHourObj || $endHourObj <= $startHourObj) {
            $this->logger->warning('Invalid hours', ['startHour' => $startHour, 'endHour' => $endHour]);
            return new JsonResponse(['success' => false, 'message' => 'Heures invalides.'], 400);
        }

        // Check for overlapping soutenances
        $overlapping = $soutenanceAssignmentRepository->findOverlapping(
            $filiereSalle,
            $dateObj,
            $startHourObj,
            $endHourObj
        );
        if (!empty($overlapping)) {
            $this->logger->warning('Schedule conflict detected', [
                'filiereSalleId' => $filiereSalleId,
                'date' => $date,
                'startHour' => $startHour,
                'endHour' => $endHour,
                'overlapping' => array_map(fn($s) => [
                    'studentCode' => $s->getStudentCode(),
                    'startHour' => $s->getStartHour()->format('H:i'),
                    'endHour' => $s->getEndHour()->format('H:i')
                ], $overlapping)
            ]);
            return new JsonResponse(['success' => false, 'message' => 'Conflit d\'horaire: cette plage horaire est déjà réservée.'], 400);
        }

        // Convert codeStage to integer
        $codeStageInt = (int) $codeStage;
        $this->logger->debug('Converted codeStage', [
            'original' => $codeStage,
            'converted' => $codeStageInt
        ]);

        if ($codeStageInt <= 0) {
            $this->logger->warning('Invalid codeStage value after conversion', ['codeStage' => $codeStage]);
            return new JsonResponse(['success' => false, 'message' => 'Code de stage invalide.'], 400);
        }

        // Fetch encadrant details from stageencad and personnel tables
        $stageencad = $entityManager->getRepository(Stageencad::class)->findOneBy(['stage' => $codeStageInt]);
        if (!$stageencad) {
            $this->logger->warning('No stageencad record found for stage', ['stage' => $codeStageInt]);
            return new JsonResponse(['success' => false, 'message' => 'Aucun encadrant trouvé pour ce code de stage.'], 404);
        }

        $encadrantId = $stageencad->getEncadrant();
        if (!$encadrantId) {
            $this->logger->warning('No encadrant ID found in stageencad', ['stage' => $codeStageInt]);
            return new JsonResponse(['success' => false, 'message' => 'Aucun encadrant associé à ce stage.'], 404);
        }

        $encadrant = $entityManager->getRepository(Personnel::class)->find($encadrantId);
        if (!$encadrant) {
            $this->logger->warning('No personnel record found for encadrant ID', ['encadrantId' => $encadrantId]);
            return new JsonResponse(['success' => false, 'message' => 'Encadrant non trouvé dans la table personnel.'], 404);
        }

        $encadrantName = $encadrant->getNom() . ' ' . $encadrant->getPrenom();
        $this->logger->debug('Fetched encadrant name', ['encadrantName' => $encadrantName]);

        // Create new SoutenanceAssignment
        $soutenance = new SoutenanceAssignment();
        $soutenance->setStudentCode($studentCode);
        $soutenance->setStudentName($studentName);
        $soutenance->setFiliereSalleAssignment($filiereSalle);
        $soutenance->setDate($dateObj);
        $soutenance->setStartHour($startHourObj);
        $soutenance->setEndHour($endHourObj);
        $soutenance->setSalle($filiereSalle->getSalle());
        $soutenance->setFiliere($filiereSalle->getFiliere()->getCodeApo());
        $soutenance->setStageencadId($codeStageInt);
        $soutenance->setEncadrant($encadrantName); // Set the encadrant name

        foreach ($juries as $juryId) {
            $jury = $entityManager->getRepository(Personnel::class)->find($juryId);
            if ($jury) {
                $soutenance->addJury($jury);
            } else {
                $this->logger->warning('Jury not found', ['juryId' => $juryId]);
            }
        }

        if ($soutenance->getJuries()->isEmpty()) {
            $this->logger->error('No valid juries selected', ['juries' => $juries]);
            return new JsonResponse(['success' => false, 'message' => 'Aucun jury valide sélectionné.'], 400);
        }

        try {
            $entityManager->persist($soutenance);
            $entityManager->flush();
            $this->logger->info('Soutenance assigned successfully', [
                'studentCode' => $studentCode,
                'codeStage' => $codeStageInt,
                'encadrant' => $encadrantName
            ]);
            $this->addFlash('success', 'Soutenance assignée avec succès!');
            return new JsonResponse(['success' => true, 'message' => 'Soutenance assignée avec succès!']);
        } catch (\Exception $e) {
            $this->logger->error('Error saving soutenance', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'studentCode' => $studentCode,
                'codeStage' => $codeStageInt,
                'encadrant' => $encadrantName
            ]);
            return new JsonResponse(['success' => false, 'message' => 'Erreur lors de l\'enregistrement: ' . $e->getMessage()], 500);
        }
    }

    #[Route('/get-available-dates', name: 'soutenance_assignment_available_dates', methods: ['GET'])]
    public function getAvailableDates(
        FiliereRepository $filiereRepository,
        FiliereSalleAssignmentRepository $filiereSalleRepository
    ): JsonResponse {
        $this->denyAccessUnlessGranted('ROLE_CHEF_FIL');

        $filiereCode = $this->getFiliereCode();
        if (!$filiereCode) {
            return new JsonResponse(['success' => false, 'message' => 'Code de filière non trouvé pour l\'utilisateur.'], 400);
        }

        $filiere = $filiereRepository->findOneBy(['codeApo' => $filiereCode]);
        if (!$filiere) {
            return new JsonResponse(['success' => false, 'message' => 'Filière non trouvée dans la base de données.'], 404);
        }

        $assignments = $filiereSalleRepository->findBy(['filiere' => $filiere]);
        if (empty($assignments)) {
            return new JsonResponse(['success' => false, 'message' => 'Aucune salle assignée pour cette filière.'], 404);
        }

        $availableDates = [];
        foreach ($assignments as $assignment) {
            $current = clone $assignment->getDateDebut();
            while ($current <= $assignment->getDateFin()) {
                $availableDates[] = [
                    'id' => $assignment->getId(),
                    'salle' => $assignment->getSalle(),
                    'date' => $current->format('Y-m-d'),
                ];
                $current->modify('+1 day');
            }
        }

        return new JsonResponse(['success' => true, 'dates' => $availableDates]);
    }

    #[Route('/get-juries', name: 'soutenance_assignment_juries', methods: ['GET'])]
    public function getJuries(EntityManagerInterface $entityManager): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_CHEF_FIL');

        $query = $entityManager->createQuery(
            'SELECT p.id, p.nom, p.prenom
             FROM App\Entity\Personnel p
             INNER JOIN App\Entity\Utilisateurs u WITH p.idUser = u.id
             WHERE u.roles LIKE :role'
        )->setParameter('role', '%ROLE_PROF%');

        try {
            $juries = $query->getResult();
            if (empty($juries)) {
                return new JsonResponse(['success' => false, 'message' => 'Aucun jury trouvé avec le rôle PROF.'], 404);
            }
            return new JsonResponse(['success' => true, 'juries' => $juries]);
        } catch (\Exception $e) {
            return new JsonResponse(['success' => false, 'message' => 'Erreur lors de la récupération des juries: ' . $e->getMessage()], 500);
        }
    }

    #[Route('/get-reserved-hours/{filiereSalleId}/{date}', name: 'soutenance_assignment_reserved_hours', methods: ['GET'])]
    public function getReservedHours(
        int $filiereSalleId,
        string $date,
        FiliereSalleAssignmentRepository $filiereSalleRepository,
        SoutenanceAssignmentRepository $soutenanceAssignmentRepository
    ): JsonResponse {
        $this->denyAccessUnlessGranted('ROLE_CHEF_FIL');

        $filiereSalle = $filiereSalleRepository->find($filiereSalleId);
        if (!$filiereSalle) {
            $this->logger->error('Filiere salle assignment not found', ['filiereSalleId' => $filiereSalleId]);
            return new JsonResponse(['success' => false, 'message' => 'Assignation de salle non trouvée.'], 404);
        }

        $dateObj = \DateTime::createFromFormat('Y-m-d', $date);
        if (!$dateObj) {
            $this->logger->warning('Invalid date format', ['date' => $date]);
            return new JsonResponse(['success' => false, 'message' => 'Format de date invalide.'], 400);
        }

        $reservedHours = $soutenanceAssignmentRepository->findReservedHours($filiereSalle, $dateObj);
        $formattedHours = array_map(function ($item) {
            return [
                'studentCode' => $item['studentCode'],
                'studentName' => $item['studentName'],
                'startHour' => $item['startHour']->format('H:i'),
                'endHour' => $item['endHour']->format('H:i'),
            ];
        }, $reservedHours);

        $this->logger->debug('Reserved hours fetched', [
            'filiereSalleId' => $filiereSalleId,
            'date' => $date,
            'reservedHours' => $formattedHours
        ]);

        return new JsonResponse(['success' => true, 'reservedHours' => $formattedHours]);
    }

    #[Route('/export', name: 'soutenance_assignment_export', methods: ['GET'])]
    public function exportSoutenancePlanning(
        SoutenanceAssignmentRepository $soutenanceAssignmentRepository,
        EntityManagerInterface $entityManager
    ): StreamedResponse
    {
        $this->denyAccessUnlessGranted('ROLE_CHEF_FIL');

        $filiereCode = $this->getFiliereCode();
        if (!$filiereCode) {
            $this->logger->error('Filiere code not found for user');
            throw $this->createAccessDeniedException('Code de filière non trouvé pour l\'utilisateur.');
        }

        $filiereName = $entityManager->getConnection()->fetchOne(
            'SELECT nom_filiere FROM filiere WHERE code_apo = :code_apo',
            ['code_apo' => $filiereCode]
        );
        if (!$filiereName) {
            $this->logger->error('Filiere not found', ['filiereCode' => $filiereCode]);
            throw $this->createNotFoundException('Filière non trouvée dans la base de données.');
        }

        $soutenances = $soutenanceAssignmentRepository->findBy(['filiere' => $filiereCode]);
        $this->logger->info('Exporting soutenance planning', ['filiereCode' => $filiereCode, 'count' => count($soutenances)]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Planning Soutenances');

        // Setting up the title row
        $sheet->mergeCells('A1:N1');
        $sheet->setCellValue('A1', 'Ecole Nationale des Sciences Appliquées ENSA TANGER - Planning des soutenances PFE');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
                'color' => ['rgb' => '000000'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E9ECEF'],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(40);

        // Define headers
        $headers = [
            'A' => $this->translator->trans('code_etudiant'),
            'B' => $this->translator->trans('nom_etudiant'),
            'C' => $this->translator->trans('date'),
            'D' => $this->translator->trans('heure_debut'),
            'E' => $this->translator->trans('heure_fin'),
            'F' => $this->translator->trans('salle'),
            'G' => $this->translator->trans('type_salle'),
            'H' => $this->translator->trans('filiere'),
            'I' => $this->translator->trans('encadrant'),
            'J' => $this->translator->trans('jury_1'),
            'K' => $this->translator->trans('jury_2'),
            'L' => $this->translator->trans('jury_3'),
            'M' => $this->translator->trans('jury_4'),
            'N' => $this->translator->trans('jury_5'),
        ];

        // Set header row
        $row = 2;
        foreach ($headers as $col => $header) {
            $sheet->setCellValue("{$col}{$row}", $header);
        }

        // Define distinct colors for jury columns
        $juryColors = [
            'J' => 'CCE5FF', // Light Blue for Jury 1
            'K' => 'D4EDDA', // Light Green for Jury 2
            'L' => 'F8D7DA', // Light Red for Jury 3
            'M' => 'D1C4E9', // Light Purple for Jury 4
            'N' => 'FFF3CD', // Light Yellow for Jury 5
        ];

        // Apply styling to header row (row 2)
        $sheet->getStyle("A2:I2")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 12,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '007BFF'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ]);

        // Apply distinct styling to jury headers
        foreach ($juryColors as $col => $color) {
            $sheet->getStyle("{$col}2")->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                    'size' => 12,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $color],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ],
            ]);
        }

        $sheet->getRowDimension(2)->setRowHeight(30);

        // Populate data rows
        $row = 3;
        foreach ($soutenances as $soutenance) {
            $juries = $soutenance->getJuries()->map(fn(Personnel $jury) => $jury->getNom() . ' ' . $jury->getPrenom())->toArray();
            $salleType = $entityManager->getConnection()->fetchOne(
                'SELECT salle_type FROM salle WHERE salle_name = :salle_name',
                ['salle_name' => $soutenance->getSalle()]
            );
            $sheet->setCellValue("A{$row}", $soutenance->getStudentCode());
            $sheet->setCellValue("B{$row}", $soutenance->getStudentName());
            $sheet->setCellValue("C{$row}", $soutenance->getDate()->format('d/m/Y'));
            $sheet->setCellValue("D{$row}", $soutenance->getStartHour()->format('H:i'));
            $sheet->setCellValue("E{$row}", $soutenance->getEndHour()->format('H:i'));
            $sheet->setCellValue("F{$row}", $soutenance->getSalle());
            $sheet->setCellValue("G{$row}", $salleType ?: '---');
            $sheet->setCellValue("H{$row}", $filiereName);
            $sheet->setCellValue("I{$row}", $soutenance->getEncadrant() ?: '---');
            // Populate jury columns (up to 5)
            for ($i = 0; $i < 5; $i++) {
                $juryColumn = chr(ord('J') + $i);
                $sheet->setCellValue("{$juryColumn}{$row}", isset($juries[$i]) ? $juries[$i] : '---');
            }

            // Apply styling to non-jury columns (A to I)
            $sheet->getStyle("A{$row}:I{$row}")->applyFromArray([
                'font' => [
                    'size' => 11,
                    'color' => ['rgb' => '333333'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => ($row % 2 == 1 ? 'F8F9FA' : 'FFFFFF')],
                ],
            ]);

            // Apply distinct styling to jury columns
            foreach ($juryColors as $col => $color) {
                $sheet->getStyle("{$col}{$row}")->applyFromArray([
                    'font' => [
                        'size' => 11,
                        'color' => ['rgb' => '333333'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '000000'],
                        ],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => $color],
                    ],
                ]);
            }

            $sheet->getRowDimension($row)->setRowHeight(25);
            $row++;
        }

        // Auto-size columns
        foreach (range('A', 'N') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $sheet->freezePane('A3');

        $writer = new Xlsx($spreadsheet);

        $response = new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment;filename="soutenance_planning.xlsx"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }

    private function getFiliereCode(): ?string
    {
        $user = $this->security->getUser();
        if (!in_array('ROLE_CHEF_FIL', $user->getRoles())) {
            return null;
        }

        $codes = implode(',', $user->getCodes());
        if (strpos($codes, 'FIL_') === false) {
            return null;
        }

        $filiereCode = substr($codes, strpos($codes, 'FIL_') + 4);
        $filiereCode = substr($filiereCode, 0, strpos($filiereCode, ',') !== false ? strpos($filiereCode, ',') : strlen($filiereCode));

        return $filiereCode;
    }
}