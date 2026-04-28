<?php

namespace App\Controller;

use App\Entity\FiliereSalleAssignment;
use App\Entity\SoutenanceAssignment;
use App\Entity\Personnel;
use App\Form\FiliereSalleAssignmentType;
use App\Repository\FiliereSalleAssignmentRepository;
use App\Repository\SoutenanceAssignmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Annotation\Route;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/filiere-salle')]
class FiliereSalleAssignmentController extends AbstractController
{
    private $translator;

    public function __construct(TranslatorInterface $translator)
    {
        $this->translator = $translator;
    }

    #[Route('/', name: 'filiere_salle_assignment_index')]
    public function index(Request $request, FiliereSalleAssignmentRepository $repository, EntityManagerInterface $entityManager): Response
    {
        $formSubmitted = false;
        $assignments = $repository->findAll();

        $form = $this->createFormBuilder(['assignments' => [new FiliereSalleAssignment()]])
            ->add('assignments', \Symfony\Component\Form\Extension\Core\Type\CollectionType::class, [
                'entry_type' => FiliereSalleAssignmentType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'prototype' => true,
            ])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    $hasValidAssignments = false;
                    
                    foreach ($form->getData()['assignments'] as $assignment) {
                        if (!$assignment || !$assignment->getFiliere() || !$assignment->getSalle() || 
                            !$assignment->getDateDebut() || !$assignment->getDateFin()) {
                            continue;
                        }

                        $hasValidAssignments = true;

                        $existingAssignments = $repository->findBy(['salle' => $assignment->getSalle()]);
                        foreach ($existingAssignments as $existing) {
                            if ($assignment->getId() !== $existing->getId() &&
                                $assignment->getDateDebut() <= $existing->getDateFin() &&
                                $assignment->getDateFin() >= $existing->getDateDebut()) {
                                $this->addFlash('error', sprintf(
                                    'La salle %s est déjà réservée pour la filière %s du %s au %s.',
                                    $assignment->getSalle(),
                                    $existing->getFiliere()->getNomFiliere(),
                                    $existing->getDateDebut()->format('d/m/Y'),
                                    $existing->getDateFin()->format('d/m/Y')
                                ));
                                return $this->render('filiere_salle_assignment/index.html.twig', [
                                    'form' => $form->createView(),
                                    'assignments' => $assignments,
                                    'form_submitted' => false,
                                    'edit_mode' => false,
                                ]);
                            }
                        }
                        $entityManager->persist($assignment);
                    }
                    
                    if ($hasValidAssignments) {
                        $entityManager->flush();
                        $this->addFlash('success', 'Assignations enregistrées avec succès!');
                        $formSubmitted = true;

                        $form = $this->createFormBuilder(['assignments' => [new FiliereSalleAssignment()]])
                            ->add('assignments', \Symfony\Component\Form\Extension\Core\Type\CollectionType::class, [
                                'entry_type' => FiliereSalleAssignmentType::class,
                                'allow_add' => true,
                                'allow_delete' => true,
                                'by_reference' => false,
                                'prototype' => true,
                            ])
                            ->getForm();

                        $assignments = $repository->findAll();
                    }

                } catch (\Exception $e) {
                    $this->addFlash('error', 'Une erreur est survenue lors de l\'enregistrement: ' . $e->getMessage());
                }
            } else {
                $errors = [];
                foreach ($form->getErrors(true) as $error) {
                    $errors[] = $error->getMessage();
                }
                
                if (empty($errors)) {
                    $this->addFlash('error', 'Veuillez remplir tous les champs obligatoires.');
                } else {
                    foreach ($errors as $error) {
                        $this->addFlash('error', $error);
                    }
                }
            }
        }

        return $this->render('filiere_salle_assignment/index.html.twig', [
            'form' => $form->createView(),
            'assignments' => $assignments,
            'form_submitted' => $formSubmitted,
            'edit_mode' => false,
        ]);
    }

    #[Route('/edit/{id}', name: 'filiere_salle_assignment_edit')]
    public function edit(int $id, Request $request, EntityManagerInterface $entityManager, FiliereSalleAssignmentRepository $repository): Response
    {
        $assignment = $repository->find($id);
    
        if (!$assignment) {
            $this->addFlash('error', 'Assignation non trouvée.');
            return $this->redirectToRoute('filiere_salle_assignment_index');
        }
    
        $form = $this->createForm(FiliereSalleAssignmentType::class, $assignment, [
            'current_salle' => $assignment->getSalle(),
        ]);
        
        $form->handleRequest($request);
    
        $assignments = $repository->findAll();
    
        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $salleExists = $entityManager->getConnection()->fetchOne(
                    'SELECT COUNT(*) FROM salle WHERE salle_name = :salle_name',
                    ['salle_name' => $assignment->getSalle()]
                );
                if (!$salleExists) {
                    $this->addFlash('error', sprintf('La salle %s n\'existe pas.', $assignment->getSalle()));
                    return $this->render('filiere_salle_assignment/edit.html.twig', [
                        'form' => $form->createView(),
                        'edit_mode' => true,
                        'assignment' => $assignment,
                        'assignments' => $assignments,
                        'assignment_id' => $id,
                    ]);
                }
    
                $existingAssignments = $repository->findBy(['salle' => $assignment->getSalle()]);
                foreach ($existingAssignments as $existing) {
                    if ($assignment->getId() !== $existing->getId() &&
                        $assignment->getDateDebut() <= $existing->getDateFin() &&
                        $assignment->getDateFin() >= $existing->getDateDebut()) {
                        $this->addFlash('error', sprintf(
                            'La salle %s est déjà assignée à la filière %s du %s au %s.',
                            $assignment->getSalle(),
                            $existing->getFiliere()->getNomFiliere(),
                            $existing->getDateDebut()->format('d/m/Y'),
                            $existing->getDateFin()->format('d/m/Y')
                        ));
                        return $this->render('filiere_salle_assignment/edit.html.twig', [
                            'form' => $form->createView(),
                            'edit_mode' => true,
                            'assignment' => $assignment,
                            'assignments' => $assignments,
                            'assignment_id' => $id,
                        ]);
                    }
                }
    
                $entityManager->flush();
                $this->addFlash('success', 'Assignation mise à jour avec succès!');
                return $this->redirectToRoute('filiere_salle_assignment_index');
            } else {
                $errors = [];
                foreach ($form->getErrors(true) as $error) {
                    $errors[] = $error->getMessage();
                }
                $this->addFlash('error', 'Veuillez remplir tous les champs obligatoires: ' . implode(', ', $errors));
            }
        }
    
        return $this->render('filiere_salle_assignment/edit.html.twig', [
            'form' => $form->createView(),
            'edit_mode' => true,
            'assignment' => $assignment,
            'assignments' => $assignments,
            'assignment_id' => $id,
        ]);
    }

    #[Route('/delete/{id}', name: 'filiere_salle_assignment_delete', methods: ['POST'])]
    public function delete(int $id, Request $request, EntityManagerInterface $entityManager, FiliereSalleAssignmentRepository $repository): Response
    {
        $assignment = $repository->find($id);

        if (!$assignment) {
            $this->addFlash('error', 'Assignation non trouvée.');
            return $this->redirectToRoute('filiere_salle_assignment_index');
        }

        if ($this->isCsrfTokenValid('delete'.$id, $request->request->get('_token'))) {
            $entityManager->remove($assignment);
            $entityManager->flush();
            $this->addFlash('success', 'Assignation supprimée avec succès!');
        } else {
            $this->addFlash('error', 'Jeton CSRF invalide.');
        }

        return $this->redirectToRoute('filiere_salle_assignment_index');
    }

    #[Route('/booked-dates', name: 'filiere_salle_assignment_booked_dates')]
    public function getBookedDates(Request $request, FiliereSalleAssignmentRepository $repository): JsonResponse
    {
        $salle = $request->query->get('salle');
        $assignmentId = $request->query->get('assignment_id');

        if (!$salle) {
            return new JsonResponse(['success' => false, 'message' => 'Salle non spécifiée'], 400);
        }

        $criteria = ['salle' => $salle];
        $assignments = $repository->findBy($criteria);
        if ($assignmentId) {
            $assignments = array_filter($assignments, function ($assignment) use ($assignmentId) {
                return $assignment->getId() != $assignmentId;
            });
        }

        $bookedDates = [];
        foreach ($assignments as $assignment) {
            $start = $assignment->getDateDebut();
            $end = $assignment->getDateFin();
            $filiere = $assignment->getFiliere()->getNomFiliere();
            if ($start && $end) {
                $current = clone $start;
                while ($current <= $end) {
                    $bookedDates[] = [
                        'date' => $current->format('Y-m-d'),
                        'filiere' => $filiere,
                    ];
                    $current->modify('+1 day');
                }
            }
        }

        return new JsonResponse(['success' => true, 'dates' => $bookedDates]);
    }

    #[Route('/salles', name: 'filiere_salle_assignment_salles')]
    public function getSalles(Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        $salleNames = $entityManager->getConnection()->fetchAllAssociative(
            'SELECT DISTINCT salle_name FROM salle ORDER BY salle_name'
        );

        $salles = array_column($salleNames, 'salle_name');

        return new JsonResponse(['success' => true, 'salles' => $salles]);
    }

    #[Route('/export', name: 'filiere_salle_assignment_export')]
    public function exportAssignments(
        FiliereSalleAssignmentRepository $repository,
        EntityManagerInterface $entityManager
    ): StreamedResponse
    {
        $assignments = $repository->findAll();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Assignations');

        // Set title header
        $sheet->mergeCells('A1:E1');
        $sheet->setCellValue('A1', 'Ecole Nationale des Sciences Appliquées ENSA TANGER - Assignations des salles filières');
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
                'startColor' => ['rgb' => 'E9ECEF'], // Light gray background
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(40);

        // Define headers
        $headers = [
            'A' => $this->translator->trans('filiere'),
            'B' => $this->translator->trans('salle'),
            'C' => $this->translator->trans('type_salle'),
            'D' => $this->translator->trans('date_debut'),
            'E' => $this->translator->trans('date_fin'),
        ];

        // Set headers and style
        $row = 2;
        foreach ($headers as $col => $header) {
            $sheet->setCellValue("{$col}{$row}", $header);
        }

        // Header style
        $sheet->getStyle("A2:E2")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 12,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '007BFF'], // Blue header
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

        // Set row height for header
        $sheet->getRowDimension(2)->setRowHeight(30);

        // Populate data
        $row = 3;
        foreach ($assignments as $assignment) {
            $salleType = $entityManager->getConnection()->fetchOne(
                'SELECT salle_type FROM salle WHERE salle_name = :salle_name',
                ['salle_name' => $assignment->getSalle()]
            );
            $filiereName = $entityManager->getConnection()->fetchOne(
                'SELECT nom_filiere FROM filiere WHERE code_apo = :code_apo',
                ['code_apo' => $assignment->getFiliere()->getCodeApo()]
            );
            $sheet->setCellValue("A{$row}", $filiereName ?: '---');
            $sheet->setCellValue("B{$row}", $assignment->getSalle());
            $sheet->setCellValue("C{$row}", $salleType ?: '---');
            $sheet->setCellValue("D{$row}", $assignment->getDateDebut()->format('d/m/Y'));
            $sheet->setCellValue("E{$row}", $assignment->getDateFin()->format('d/m/Y'));

            // Apply row styling
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray([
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
                    'startColor' => ['rgb' => ($row % 2 == 1 ? 'F8F9FA' : 'FFFFFF')], // Alternating row colors
                ],
            ]);

            $sheet->getRowDimension($row)->setRowHeight(25);
            $row++;
        }

        // Auto-size columns
        foreach (range('A', 'E') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Freeze header rows
        $sheet->freezePane('A3');

        $writer = new Xlsx($spreadsheet);

        $response = new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment;filename="assignations.xlsx"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }

    #[Route('/export-soutenances', name: 'filiere_salle_assignment_export_soutenances')]
    public function exportSoutenancePlanning(
        SoutenanceAssignmentRepository $soutenanceAssignmentRepository,
        EntityManagerInterface $entityManager
    ): StreamedResponse
    {
        $this->denyAccessUnlessGranted('ROLE_DIR_ADJ');

        $soutenances = $soutenanceAssignmentRepository->findAll();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Planning Soutenances');

        // Set title header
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
                'startColor' => ['rgb' => 'E9ECEF'], // Light gray background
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

        // Set headers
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
                'startColor' => ['rgb' => '007BFF'], // Blue header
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

        // Populate data
        $row = 3;
        foreach ($soutenances as $soutenance) {
            $juries = $soutenance->getJuries()->map(fn(Personnel $jury) => $jury->getNom() . ' ' . $jury->getPrenom())->toArray();
            $salleType = $entityManager->getConnection()->fetchOne(
                'SELECT salle_type FROM salle WHERE salle_name = :salle_name',
                ['salle_name' => $soutenance->getSalle()]
            );
            $filiereName = $entityManager->getConnection()->fetchOne(
                'SELECT nom_filiere FROM filiere WHERE code_apo = :code_apo',
                ['code_apo' => $soutenance->getFiliere()]
            );
            $sheet->setCellValue("A{$row}", $soutenance->getStudentCode());
            $sheet->setCellValue("B{$row}", $soutenance->getStudentName());
            $sheet->setCellValue("C{$row}", $soutenance->getDate()->format('d/m/Y'));
            $sheet->setCellValue("D{$row}", $soutenance->getStartHour()->format('H:i'));
            $sheet->setCellValue("E{$row}", $soutenance->getEndHour()->format('H:i'));
            $sheet->setCellValue("F{$row}", $soutenance->getSalle());
            $sheet->setCellValue("G{$row}", $salleType ?: '---');
            $sheet->setCellValue("H{$row}", $filiereName ?: $soutenance->getFiliere());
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

        // Freeze header rows
        $sheet->freezePane('A3');

        // Create writer
        $writer = new Xlsx($spreadsheet);

        // Stream the file
        $response = new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        });

        // Set headers for download
        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment;filename="soutenance_planning_all.xlsx"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }
}