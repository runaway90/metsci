<?php

namespace App\Controller;

use App\Entity\Article;
use App\Entity\Checkpoint;
use App\Entity\Project;
use App\Entity\SocialPost;
use App\Repository\ArticleRepository;
use App\Repository\FacebookConfigRepository;
use App\Repository\InstagramConfigRepository;
use App\Repository\LinkedInConfigRepository;
use App\Repository\ProjectRepository;
use App\Repository\SocialPostRepository;
use App\Service\ClaudeAnalysisService;
use App\Service\FacebookService;
use App\Service\InstagramService;
use App\Service\LinkedInService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/publisher', name: 'publisher_')]
#[IsGranted('ROLE_USER')]
class PublisherController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(
        Request $request,
        ArticleRepository $articleRepo,
        SocialPostRepository $socialPostRepo,
        ProjectRepository $projectRepo
    ): Response {
        $projectId = $request->query->getInt('project') ?: null;
        $tab       = $request->query->get('tab', 'articles');

        return $this->render('publisher/index.html.twig', [
            'articles'        => $articleRepo->findByUser($this->getUser(), $projectId),
            'socialPosts'     => $socialPostRepo->findByUser($this->getUser(), $projectId),
            'projects'        => $projectRepo->findByUser($this->getUser()),
            'selectedProject' => $projectId ? $projectRepo->find($projectId) : null,
            'tab'             => $tab,
        ]);
    }

    // ── Science Articles ──────────────────────────────────────────────────────

    #[Route('/new', name: 'new')]
    public function new(Request $request, EntityManagerInterface $em, ProjectRepository $projectRepo): Response
    {
        $projects = $projectRepo->findByUser($this->getUser());

        if ($request->isMethod('POST')) {
            $project = $em->find(Project::class, (int) $request->request->get('project'));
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

    // ── AI Drafting (AJAX) ────────────────────────────────────────────────────

    #[Route('/ai/article/{projectId}', name: 'ai_article', methods: ['POST'])]
    public function aiDraftArticle(int $projectId, EntityManagerInterface $em, ClaudeAnalysisService $claude): JsonResponse
    {
        $project = $em->find(Project::class, $projectId);
        if (!$project) {
            return $this->json(['error' => 'Project not found'], 404);
        }
        $this->denyAccessUnlessGranted('edit', $project);

        try {
            return $this->json($claude->generateScienceArticle($project));
        } catch (\Throwable) {
            return $this->json(['error' => 'Failed to generate article. Check AI integration settings.'], 500);
        }
    }

    #[Route('/ai/social/{projectId}', name: 'ai_social', methods: ['POST'])]
    public function aiDraftSocialPost(int $projectId, Request $request, EntityManagerInterface $em, ClaudeAnalysisService $claude): JsonResponse
    {
        $project = $em->find(Project::class, $projectId);
        if (!$project) {
            return $this->json(['error' => 'Project not found'], 404);
        }
        $this->denyAccessUnlessGranted('edit', $project);

        $data       = json_decode($request->getContent(), true) ?? [];
        $checkpoint = null;
        if (!empty($data['checkpointId'])) {
            $checkpoint = $em->find(Checkpoint::class, (int) $data['checkpointId']);
        }

        try {
            $content = $claude->generateSocialPost($project, $checkpoint);
            return $this->json(['content' => $content]);
        } catch (\Throwable) {
            return $this->json(['error' => 'Failed to generate post. Check AI integration settings.'], 500);
        }
    }

    // ── Social Media Posts ────────────────────────────────────────────────────

    #[Route('/social/new', name: 'social_new')]
    public function socialNew(
        Request $request,
        EntityManagerInterface $em,
        ProjectRepository $projectRepo,
        FacebookConfigRepository $fbRepo,
        InstagramConfigRepository $igRepo,
        LinkedInConfigRepository $liRepo
    ): Response {
        $projects = $projectRepo->findByUser($this->getUser());

        if ($request->isMethod('POST')) {
            $project = $em->find(Project::class, (int) $request->request->get('project'));
            if (!$project) {
                throw $this->createNotFoundException();
            }
            $this->denyAccessUnlessGranted('edit', $project);

            $cpId       = $request->request->getInt('checkpoint') ?: null;
            $checkpoint = $cpId ? $em->find(Checkpoint::class, $cpId) : null;

            $post = new SocialPost();
            $post->setProject($project);
            $post->setAuthor($this->getUser());
            $post->setContent($request->request->get('content', ''));
            $post->setPlatforms($request->request->all('platforms') ?: []);
            if ($checkpoint) {
                $post->setSourceCheckpoint($checkpoint);
            }

            $em->persist($post);
            $em->flush();

            $this->addFlash('success', 'Post saved as draft.');
            return $this->redirectToRoute('publisher_social_show', ['id' => $post->getId()]);
        }

        $preselectedProject = null;
        if ($pid = $request->query->getInt('project')) {
            $preselectedProject = $projectRepo->find($pid);
        }

        $fbCfg = $fbRepo->findConfig();
        $igCfg = $igRepo->findConfig();
        $liCfg = $liRepo->findConfig();

        return $this->render('publisher/social_new.html.twig', [
            'projects'             => $projects,
            'preselectedProject'   => $preselectedProject,
            'checkpointsByProject' => $this->buildCheckpointsByProject($projects),
            'fbAvailable'          => $fbCfg && $fbCfg->isEnabled() && $fbCfg->getPageId(),
            'igAvailable'          => $igCfg && $igCfg->isEnabled() && $igCfg->getIgUserId(),
            'liAvailable'          => $liCfg && $liCfg->isEnabled() && $liCfg->getOrganizationId(),
        ]);
    }

    #[Route('/social/{id}', name: 'social_show', requirements: ['id' => '\d+'])]
    public function socialShow(SocialPost $post): Response
    {
        $this->denyAccessUnlessGranted('edit', $post->getProject());
        return $this->render('publisher/social_show.html.twig', ['post' => $post]);
    }

    #[Route('/social/{id}/edit', name: 'social_edit', requirements: ['id' => '\d+'])]
    public function socialEdit(
        SocialPost $post,
        Request $request,
        EntityManagerInterface $em,
        ProjectRepository $projectRepo,
        FacebookConfigRepository $fbRepo,
        InstagramConfigRepository $igRepo,
        LinkedInConfigRepository $liRepo
    ): Response {
        $this->denyAccessUnlessGranted('edit', $post->getProject());

        if ($request->isMethod('POST')) {
            $post->setContent($request->request->get('content', ''));
            $post->setPlatforms($request->request->all('platforms') ?: []);
            $em->flush();
            $this->addFlash('success', 'Post updated.');
            return $this->redirectToRoute('publisher_social_show', ['id' => $post->getId()]);
        }

        $projects = $projectRepo->findByUser($this->getUser());
        $fbCfg    = $fbRepo->findConfig();
        $igCfg    = $igRepo->findConfig();
        $liCfg    = $liRepo->findConfig();

        return $this->render('publisher/social_edit.html.twig', [
            'post'                 => $post,
            'checkpointsByProject' => $this->buildCheckpointsByProject($projects),
            'fbAvailable'          => $fbCfg && $fbCfg->isEnabled() && $fbCfg->getPageId(),
            'igAvailable'          => $igCfg && $igCfg->isEnabled() && $igCfg->getIgUserId(),
            'liAvailable'          => $liCfg && $liCfg->isEnabled() && $liCfg->getOrganizationId(),
        ]);
    }

    #[Route('/social/{id}/publish', name: 'social_publish', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function socialPublish(
        SocialPost $post,
        EntityManagerInterface $em,
        FacebookService $fb,
        FacebookConfigRepository $fbRepo,
        InstagramService $ig,
        InstagramConfigRepository $igRepo,
        LinkedInService $li,
        LinkedInConfigRepository $liRepo
    ): Response {
        $this->denyAccessUnlessGranted('edit', $post->getProject());

        $results = [];
        $content = $post->getContent();

        foreach ($post->getPlatforms() as $platform) {
            switch ($platform) {
                case 'facebook':
                    $cfg                 = $fbRepo->findConfig();
                    $results['facebook'] = $cfg && $cfg->isEnabled() && $cfg->getPageId()
                        ? $fb->post($content, $cfg)
                        : false;
                    break;
                case 'instagram':
                    $cfg                  = $igRepo->findConfig();
                    $results['instagram'] = $cfg && $cfg->isEnabled() && $cfg->getIgUserId()
                        ? $ig->post($content, $cfg)
                        : false;
                    break;
                case 'linkedin':
                    $cfg                 = $liRepo->findConfig();
                    $results['linkedin'] = $cfg && $cfg->isEnabled() && $cfg->getOrganizationId()
                        ? $li->post($content, $cfg)
                        : false;
                    break;
            }
        }

        $post->setPublishResults($results);
        $post->setStatus(SocialPost::STATUS_PUBLISHED);
        $post->setPublishedAt(new \DateTimeImmutable());
        $em->flush();

        $succeeded = array_keys(array_filter($results));
        if ($succeeded) {
            $this->addFlash('success', 'Published to ' . implode(', ', $succeeded) . '.');
        } else {
            $this->addFlash('error', 'Publishing failed — check platform credentials in Settings → Social Media.');
        }

        return $this->redirectToRoute('publisher_social_show', ['id' => $post->getId()]);
    }

    #[Route('/social/{id}/delete', name: 'social_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function socialDelete(SocialPost $post, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('edit', $post->getProject());
        $em->remove($post);
        $em->flush();
        $this->addFlash('success', 'Post deleted.');
        return $this->redirectToRoute('publisher_index', ['tab' => 'social']);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function buildCheckpointsByProject(array $projects): array
    {
        $map = [];
        foreach ($projects as $project) {
            $cps = [];
            foreach (array_reverse($project->getCheckpoints()->toArray()) as $cp) {
                $cps[] = [
                    'id'    => $cp->getId(),
                    'title' => $cp->getTitle(),
                    'date'  => $cp->getDate()->format('d M Y'),
                ];
            }
            $map[$project->getId()] = $cps;
        }
        return $map;
    }
}
