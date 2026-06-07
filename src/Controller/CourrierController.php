<?php

namespace App\Controller;

use App\Entity\Courrier;
use App\Repository\CourrierRepository;
use App\Repository\CorrespondantRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class CourrierController extends AbstractController
{

    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }


    #[Route('/courrier', name: 'api_courrier_add', methods: ['POST'])]
    public function addCourrier(
        Request $request,
        EntityManagerInterface $entityManager,
        CorrespondantRepository $correspondantRepository,
        ValidatorInterface $validator
    ): JsonResponse {
        $reference = $request->request->get('reference');
        $objet = $request->request->get('objet');
        $situation = $request->request->get('situation');
        $categorie = $request->request->get('categorie');
        $dateArriver = $request->request->get('dateArriver'); // Format: 'Y-m-d H:i:s'
        $dateEnregistrement = $request->request->get('dateEnregistrement'); // Format: 'Y-m-d H:i:s'
        $correspondantId = $request->request->get('correspondant_id'); // ID du correspondant
        $pdfFile = $request->files->get('pdfFile'); // Récupération du fichier PDF

        // Vérification des données
        if (
            empty($reference) || empty($dateArriver) || empty($dateEnregistrement)
            || empty($correspondantId) || empty($objet) || empty($situation) ||
            empty($categorie) ||  !$pdfFile
        ) {
            return new JsonResponse(['error' => 'Données manquantes.'], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Vérification du correspondant
        $correspondant = $correspondantRepository->find($correspondantId);
        if (!$correspondant) {
            return new JsonResponse(['error' => 'Correspondant non trouvé.'], JsonResponse::HTTP_NOT_FOUND);
        }

        // Création d'un nouvel objet Courrier
        $courrier = new Courrier();
        $courrier->setReference($reference);
        $courrier->setObjet($objet);
        $courrier->setSituation($situation);
        $courrier->setCategorie($categorie);
        // Conversion de la date au format \DateTime
        try {
            $dateTime = new \DateTime($dateArriver);
            $dateTime2 = new \DateTime($dateEnregistrement);
            $courrier->SetDateArriver($dateTime);
            $courrier->setDateEnregistrement($dateTime2);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Format de date invalide.'], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Association avec le correspondant
        $courrier->setCorrespondant($correspondant);

        // Gestion de l'upload du fichier PDF
        $pdfFileName = md5(uniqid()) . '.' . $pdfFile->guessExtension();
        try {
            $pdfFile->move(
                $this->getParameter('pdf_directory'), // Chemin où stocker les fichiers PDF
                $pdfFileName
            );
            $courrier->setPdfFile($pdfFileName);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Erreur lors du téléchargement du fichier.'], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }

        // Validation des données
        $errors = $validator->validate($courrier);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[$error->getPropertyPath()] = $error->getMessage();
            }
            return new JsonResponse(['errors' => $errorMessages], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Sauvegarde du courrier
        try {
            $entityManager->persist($courrier);
            $entityManager->flush();
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Erreur lors de l\'ajout du courrier: ' . $e->getMessage()], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }

        return new JsonResponse(['message' => 'Courrier ajouté avec succès.'], JsonResponse::HTTP_CREATED);
    }

    #[Route('/all_courrier', name: 'api_courrier_list', methods: ['GET'])]
    public function getCourriers(): JsonResponse
    {
        $courriers = $this->entityManager->getRepository(Courrier::class)->findAll();

        $courrierData = [];
        foreach ($courriers as $courrier) {
            $correspondant = $courrier->getCorrespondant(); // Récupérer l'objet correspondant
            $courrierData[] = [
                'id' => $courrier->getId(),
                'reference' => $courrier->getReference(),
                'objet' => $courrier->getObjet(),
                'situation' => $courrier->getSituation(),
                'dateArriver' => [
                    'date' => $courrier->getDateArriver()->format('n/j/Y'),
                    'time' => $courrier->getDateArriver()->format('H:i:s'),
                ],
                'dateEnregistrement' => [
                    'date' => $courrier->getDateEnregistrement()->format('n/j/Y'),
                    'time' => $courrier->getDateEnregistrement()->format('H:i:s'),
                ],
                'correspondant' => $correspondant ? [
                    'id' => $correspondant->getId(),  // Récupère l'ID du correspondant
                    'nom' => $correspondant->getNomCorrespondant()  // Suppose qu'il y a une méthode getNom() pour le nom du correspondant
                ] : null,  // Gérer les correspondants nulls
            ];
        }
        return new JsonResponse($courrierData, JsonResponse::HTTP_OK);
    }

    #[Route('/courrier/{id}', name: 'api_get_courrier', methods: ['GET'])]
    public function getCourrierById(
        int $id,
        CourrierRepository $courrierRepository
    ): JsonResponse {
        $courrier = $courrierRepository->find($id);

        if (!$courrier) {
            return $this->json(['error' => 'Courrier not found'], 404);
        }
        $correspondant = $courrier->getCorrespondant();
        $courrierData = [
            'id' => $courrier->getId(),
            'reference' => $courrier->getReference(),
            'situation' => $courrier->getSituation(),
            'objet' => $courrier->getObjet(),
            'dateArriver' => [
                'date' => $courrier->getDateArriver()->format('d-m-Y'),
                'time' => $courrier->getDateArriver()->format('H:i:s'),
            ],
            'dateEnregistrement' => [
                'date' => $courrier->getDateEnregistrement()->format('d-m-Y'),
                'time' => $courrier->getDateEnregistrement()->format('H:i:s'),
            ],
            'pdfFile' => $courrier->getPdfFile(), // Ajout du fichier PDF
            'correspondant' => $correspondant ? [
                'id' => $correspondant->getId(),  // Récupère l'ID du correspondant
                'nom' => $correspondant->getNomCorrespondant()  // Suppose qu'il y a une méthode getNom() pour le nom du correspondant
            ] : null,  // Gérer les correspondants nulls
        ];

        return $this->json($courrierData);
    }

    #[Route('/courrier/{id}/archiver', name: 'archiver_courrier', methods: ['PUT'])]
    public function archiverCourrier($id, EntityManagerInterface $em): JsonResponse
    {
        $courrier = $em->getRepository(Courrier::class)->find($id);
        if (!$courrier) {
            return $this->json(['error' => 'Courrier introuvable'], JsonResponse::HTTP_NOT_FOUND);
        }
        $courrier->setSituation('achevé');
        $em->flush();
        return $this->json(['message' => 'Courrier archivé avec succès']);
    }

    #[Route('/courriers/non-finis', name: 'courriers_non_finis', methods: ['GET'])]
    public function listCourriersNonFinis(CourrierRepository $courrierRepository): JsonResponse
    {
        $courriers = $courrierRepository->findCourriersNotFinished();
        $courriersData = [];
        foreach ($courriers as $courrier) {
            $correspondant = $courrier->getCorrespondant();
            $courriersData[] = [
                'id' => $courrier->getId(),
                'reference' => $courrier->getReference(),
                'objet' => $courrier->getObjet(),
                'situation' => $courrier->getSituation(),
                'dateArriver' => [
                    'date' => $courrier->getDateArriver()->format('n/j/Y'),
                    'time' => $courrier->getDateArriver()->format('H:i:s'),
                ],
                'dateEnregistrement' => [
                    'date' => $courrier->getDateEnregistrement()->format('n/j/Y'),
                    'time' => $courrier->getDateEnregistrement()->format('H:i:s'),
                ],
                'correspondant' => $correspondant ? [
                    'id' => $correspondant->getId(),
                    'nom' => $correspondant->getNomCorrespondant()
                ] : null,
            ];
        }
        return new JsonResponse($courriersData);
    }

    #[Route('/courriers/acheves', name: 'api_courriers_acheves', methods: ['GET'])]
    public function listCourriersAcheves(CourrierRepository $courrierRepository): JsonResponse
    {
        $courriers = $courrierRepository->findCourriersFinished();
        $courriersData = [];
        foreach ($courriers as $courrier) {
            $correspondant = $courrier->getCorrespondant();
            $courriersData[] = [
                'id' => $courrier->getId(),
                'reference' => $courrier->getReference(),
                'objet' => $courrier->getObjet(),
                'situation' => $courrier->getSituation(),
                'dateArriver' => [
                    'date' => $courrier->getDateArriver()->format('n/j/Y'),
                    'time' => $courrier->getDateArriver()->format('H:i:s'),
                ],
                'dateEnregistrement' => [
                    'date' => $courrier->getDateEnregistrement()->format('n/j/Y'),
                    'time' => $courrier->getDateEnregistrement()->format('H:i:s'),
                ],
                'correspondant' => $correspondant ? [
                    'id' => $correspondant->getId(),
                    'nom' => $correspondant->getNomCorrespondant()
                ] : null,
            ];
        }
        return new JsonResponse($courriersData);
    }
}