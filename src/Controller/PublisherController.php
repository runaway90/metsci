<?php

namespace App\Controller;

use App\Entity\Article;
use App\Entity\Project;
use App\Repository\ArticleRepository;
use App\Repository\ProjectRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/publisher', name: 'publisher_')]
#[IsGranted('ROLE_USER')]
class PublisherController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(Request $request, ArticleRepository $repo, ProjectRepository $projectRepo): Response
    {
        $projectId = $request->query->getInt('project') ?: null;
        $articles  = $repo->findByUser($this->getUser(), $projectId);
        $projects  = $projectRepo->findByUser($this->getUser());

        $selectedProject = $projectId
            ? $projectRepo->find($projectId)
            : null;

        return $this->render('publisher/index.html.twig', [
            'articles'        => $articles,
            'projects'        => $projects,
            'selectedProject' => $selectedProject,
        ]);
    }

    #[Route('/new', name: 'new')]
    public function new(Request $request, EntityManagerInterface $em, ProjectRepository $projectRepo): Response
    {
        $projects = $projectRepo->findByUser($this->getUser());

        if ($request->isMethod('POST')) {
            $projectId = (int) $request->request->get('project');
            $project   = $em->find(Project::class, $projectId);

            if (!$project) {
                throw $this->createNotFoundException();
            }
            $this->denyAccessUnlessGranted('edit', $project);

            $article = new Article();
            $article->setProject($project);
            $article->setAuthor($this->getUser());
            $article->setTitle($request->request->get('title', ''));
            $article->setExcerpt($request->request->get('excerpt') ?: null);
            $article->setContent($request->request->get('content', ''));

            $em->persist($article);
            $em->flush();

            $this->addFlash('success', 'Article created.');
            return $this->redirectToRoute('publisher_show', ['id' => $article->getId()]);
        }

        $preselectedProject = null;
        if ($pid = $request->query->getInt('project')) {
            $preselectedProject = $projectRepo->find($pid);
        }

        return $this->render('publisher/new.html.twig', [
            'projects'           => $projects,
            'preselectedProject' => $preselectedProject,
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'])]
    public function show(Article $article): Response
    {
        $this->denyAccessUnlessGranted('edit', $article->getProject());

        return $this->render('publisher/show.html.twig', ['article' => $article]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'])]
    public function edit(Article $article, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('edit', $article->getProject());

        if ($request->isMethod('POST')) {
            $article->setTitle($request->request->get('title', ''));
            $article->setExcerpt($request->request->get('excerpt') ?: null);
            $article->setContent($request->request->get('content', ''));
            $em->flush();

            $this->addFlash('success', 'Article updated.');
            return $this->redirectToRoute('publisher_show', ['id' => $article->getId()]);
        }

        return $this->render('publisher/edit.html.twig', ['article' => $article]);
    }

    #[Route('/{id}/publish', name: 'publish', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function publish(Article $article, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('edit', $article->getProject());

        if ($article->isPublished()) {
            $article->setStatus(Article::STATUS_DRAFT);
            $article->setPublishedAt(null);
            $this->addFlash('success', 'Article moved back to draft.');
        } else {
            $article->setStatus(Article::STATUS_PUBLISHED);
            $article->setPublishedAt(new \DateTimeImmutable());
            $this->addFlash('success', 'Article published.');
        }

        $em->flush();
        return $this->redirectToRoute('publisher_show', ['id' => $article->getId()]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Article $article, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('edit', $article->getProject());
        $em->remove($article);
        $em->flush();
        $this->addFlash('success', 'Article deleted.');
        return $this->redirectToRoute('publisher_index');
    }
}
