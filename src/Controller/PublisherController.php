<?php

namespace App\Controller;

use App\Entity\Article;
use App\Entity\Checkpoint;
use App\Entity\Project;
use App\Entity\SocialPost;
use App\Enum\ArticleStatus;
use App\Enum\SocialPostStatus;
use App\Repository\ArticleRepository;
use App\Repository\ProjectRepository;
use App\Repository\SocialPostRepository;
use App\Service\FacebookService;
use App\Service\PublisherAiService;
use Symfony\Component\RateLimiter\RateLimiterFactory;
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
    private const PER_PAGE = 20;

    #[Route('', name: 'index')]
    public function index(
        Request $request,
        ArticleRepository $articleRepo,
        SocialPostRepository $socialPostRepo,
        ProjectRepository $projectRepo
    ): Response {
        $projectId = $request->query->getInt('project') ?: null;
        $tab       = $request->query->get('tab', 'articles');
        $page      = max(1, $request->query->getInt('page', 1));
        $offset    = ($page - 1) * self::PER_PAGE;
        $user      = $this->getUser();

        return $this->render('publisher/index.html.twig', [
            'articles'        => $articleRepo->findByUser($user, $projectId, self::PER_PAGE, $offset),
            'totalArticles'   => $articleRepo->countByUser($user, $projectId),
            'socialPosts'     => $socialPostRepo->findByUser($user, $projectId, self::PER_PAGE, $offset),
            'totalPosts'      => $socialPostRepo->countByUser($user, $projectId),
            'projects'        => $projectRepo->findByUser($user),
            'selectedProject' => $projectId ? $projectRepo->find($projectId) : null,
            'tab'             => $tab,
            'page'            => $page,
            'perPage'         => self::PER_PAGE,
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
            $article->setTitle(mb_strimwidth(trim($request->request->get('title', '')), 0, 254, '…'));
            $article->setExcerpt(mb_strimwidth(trim($request->request->get('excerpt', '') ?: ''), 0, 500, '…') ?: null);
            $article->setContent(mb_strimwidth($request->request->get('content', ''), 0, 200000, '…'));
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
            $article->setTitle(mb_strimwidth(trim($request->request->get('title', '')), 0, 254, '…'));
            $article->setExcerpt(mb_strimwidth(trim($request->request->get('excerpt', '') ?: ''), 0, 500, '…') ?: null);
            $article->setContent(mb_strimwidth($request->request->get('content', ''), 0, 200000, '…'));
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
            $article->setStatus(ArticleStatus::Draft->value);
            $article->setPublishedAt(null);
            $this->addFlash('success', 'Article moved back to draft.');
        } else {
            $article->setStatus(ArticleStatus::Published->value);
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
    public function aiDraftArticle(int $projectId, EntityManagerInterface $em, PublisherAiService $publisher, RateLimiterFactory $aiCallsLimiter): JsonResponse
    {
        $limiter = $aiCallsLimiter->create($this->getUser()->getUserIdentifier());
        if (!$limiter->consume()->isAccepted()) {
            return $this->json(['error' => 'Too many requests. Please wait before generating another article.'], 429);
        }

        $project = $em->find(Project::class, $projectId);
        if (!$project) {
            return $this->json(['error' => 'Project not found'], 404);
        }
        $this->denyAccessUnlessGranted('edit', $project);

        try {
            return $this->json($publisher->generateScienceArticle($project));
        } catch (\Throwable) {
            return $this->json(['error' => 'Failed to generate article. Check AI integration settings.'], 500);
        }
    }

    #[Route('/ai/social/{projectId}', name: 'ai_social', methods: ['POST'])]
    public function aiDraftSocialPost(int $projectId, Request $request, EntityManagerInterface $em, PublisherAiService $publisher, RateLimiterFactory $aiCallsLimiter): JsonResponse
    {
        $limiter = $aiCallsLimiter->create($this->getUser()->getUserIdentifier());
        if (!$limiter->consume()->isAccepted()) {
            return $this->json(['error' => 'Too many requests. Please wait before generating another post.'], 429);
        }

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
            $content = $publisher->generateSocialPost($project, $checkpoint);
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
        FacebookService $fb,
        InstagramService $ig,
        LinkedInService $li
    ): Response {
        $projects = $projectRepo->findByUserWithCheckpoints($this->getUser());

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
            $post->setContent(mb_strimwidth($request->request->get('content', ''), 0, 5000, '…'));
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

        return $this->render('publisher/social_new.html.twig', [
            'projects'             => $projects,
            'preselectedProject'   => $preselectedProject,
            'checkpointsByProject' => $this->buildCheckpointsByProject($projects),
            'fbAvailable'          => $fb->isAvailable(),
            'igAvailable'          => $ig->isAvailable(),
            'liAvailable'          => $li->isAvailable(),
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
        FacebookService $fb,
        InstagramService $ig,
        LinkedInService $li
    ): Response {
        $this->denyAccessUnlessGranted('edit', $post->getProject());

        if ($request->isMethod('POST')) {
            $post->setContent(mb_strimwidth($request->request->get('content', ''), 0, 5000, '…'));
            $post->setPlatforms($request->request->all('platforms') ?: []);
            $em->flush();
            $this->addFlash('success', 'Post updated.');
            return $this->redirectToRoute('publisher_social_show', ['id' => $post->getId()]);
        }

        $projects = $projectRepo->findByUserWithCheckpoints($this->getUser());

        return $this->render('publisher/social_edit.html.twig', [
            'post'                 => $post,
            'checkpointsByProject' => $this->buildCheckpointsByProject($projects),
            'fbAvailable'          => $fb->isAvailable(),
            'igAvailable'          => $ig->isAvailable(),
            'liAvailable'          => $li->isAvailable(),
        ]);
    }

    #[Route('/social/{id}/publish', name: 'social_publish', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function socialPublish(
        SocialPost $post,
        EntityManagerInterface $em,
        FacebookService $fb,
        InstagramService $ig,
        LinkedInService $li
    ): Response {
        $this->denyAccessUnlessGranted('edit', $post->getProject());

        $results = [];
        $content = $post->getContent();

        foreach ($post->getPlatforms() as $platform) {
            match ($platform) {
                'facebook'  => $results['facebook']  = $fb->post($content),
                'instagram' => $results['instagram'] = $ig->post($content),
                'linkedin'  => $results['linkedin']  = $li->post($content),
                default     => null,
            };
        }

        $post->setPublishResults($results);
        $post->setStatus(SocialPostStatus::Published->value);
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
