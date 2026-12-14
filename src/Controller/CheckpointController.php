<?php

namespace App\Controller;

use App\Entity\Checkpoint;
use App\Entity\Project;
use App\Message\AnalyzeCheckpointMessage;
use App\Repository\CheckpointCommentRepository;
use App\Service\NotificationDispatcher;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/checkpoints', name: 'checkpoint_')]
class CheckpointController extends AbstractController
{
    #[Route('/new/{projectId}', name: 'new')]
    public function new(int $projectId, Request $request, EntityManagerInterface $em, NotificationDispatcher $dispatcher): Response
    {
        $project = $em->find(Project::class, $projectId);
        $this->denyAccessUnlessGranted('edit', $project);

        if ($request->isMethod('POST')) {
            $title = mb_strimwidth(trim($request->request->get('title', '')), 0, 254, '…');
            if (!$title) {
                $this->addFlash('error', 'Title is required.');
                return $this->render('checkpoint/new.html.twig', ['project' => $project]);
            }

            $checkpoint = new Checkpoint();
            $checkpoint->setProject($project);
            $checkpoint->setTitle($title);
            $checkpoint->setNotes(mb_strimwidth(trim($request->request->get('notes', '')), 0, 5000, '…') ?: null);
            $dateStr = $request->request->get('date', '');
            $date    = $dateStr ? \DateTimeImmutable::createFromFormat('Y-m-d', $dateStr) : false;
            if (!$date) {
                $this->addFlash('error', 'Invalid date. Use YYYY-MM-DD format.');
                return $this->render('checkpoint/new.html.twig', ['project' => $project]);
            }
            $checkpoint->setDate($date);

            $em->persist($checkpoint);
            $em->flush();

            $dispatcher->notifyCheckpointCreated($checkpoint);

            $this->addFlash('success', 'Checkpoint created.');
            return $this->redirectToRoute('checkpoint_show', ['id' => $checkpoint->getId()]);
        }

        return $this->render('checkpoint/new.html.twig', ['project' => $project]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'])]
    public function show(Checkpoint $checkpoint, CheckpointCommentRepository $commentRepo): Response
    {
        $this->denyAccessUnlessGranted('edit', $checkpoint->getProject());

        return $this->render('checkpoint/show.html.twig', [
            'checkpoint' => $checkpoint,
            'comments'   => $commentRepo->findByCheckpoint($checkpoint),
        ]);
    }

    #[Route('/{id}/analyze', name: 'analyze', methods: ['POST'])]
    public function analyze(Checkpoint $checkpoint, MessageBusInterface $bus): Response
    {
        $this->denyAccessUnlessGranted('edit', $checkpoint->getProject());

        $bus->dispatch(new AnalyzeCheckpointMessage($checkpoint->getId()));

        $this->addFlash('success', 'Analysis started. Results will appear shortly.');
        return $this->redirectToRoute('checkpoint_show', ['id' => $checkpoint->getId()]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Checkpoint $checkpoint, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('edit', $checkpoint->getProject());
        $projectId = $checkpoint->getProject()->getId();
        $em->remove($checkpoint);
        $em->flush();
        $this->addFlash('success', 'Checkpoint deleted.');
        return $this->redirectToRoute('project_show', ['id' => $projectId]);
    }
}
