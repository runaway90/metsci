<?php

namespace App\Controller;

use App\Entity\Checkpoint;
use App\Entity\CheckpointComment;
use App\Repository\CheckpointCommentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/checkpoints/{checkpointId}/comments', name: 'checkpoint_comment_')]
class CheckpointCommentController extends AbstractController
{
    #[Route('', name: 'create', methods: ['POST'])]
    public function create(
        int $checkpointId,
        Request $request,
        EntityManagerInterface $em,
    ): JsonResponse {
        $checkpoint = $em->find(Checkpoint::class, $checkpointId);
        if (!$checkpoint) {
            return $this->json(['error' => 'Not found'], 404);
        }

        $this->denyAccessUnlessGranted('view', $checkpoint->getProject());

        $content = trim($request->request->get('content', ''));
        if ($content === '') {
            return $this->json(['error' => 'Comment cannot be empty'], 422);
        }
        if (mb_strlen($content) > 2000) {
            return $this->json(['error' => 'Comment too long (max 2000 chars)'], 422);
        }

        $comment = new CheckpointComment();
        $comment->setCheckpoint($checkpoint);
        $comment->setAuthor($this->getUser());
        $comment->setContent($content);

        $em->persist($comment);
        $em->flush();

        return $this->json([
            'id'        => $comment->getId(),
            'content'   => $comment->getContent(),
            'author'    => $comment->getAuthor()->getFullName(),
            'createdAt' => $comment->getCreatedAt()->format('d M Y, H:i'),
        ], 201);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(
        int $checkpointId,
        int $id,
        CheckpointCommentRepository $repo,
        EntityManagerInterface $em,
    ): JsonResponse {
        $comment = $repo->find($id);
        if (!$comment || $comment->getCheckpoint()->getId() !== $checkpointId) {
            return $this->json(['error' => 'Not found'], 404);
        }

        if ($comment->getAuthor()->getId() !== $this->getUser()->getId()) {
            $this->denyAccessUnlessGranted('manage', $comment->getCheckpoint()->getProject());
        }

        $em->remove($comment);
        $em->flush();

        return $this->json(['ok' => true]);
    }
}
