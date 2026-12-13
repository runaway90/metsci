<?php

namespace App\Controller;

use App\Entity\Checkpoint;
use App\Entity\Project;
use App\Message\AnalyzeCheckpointMessage;
use App\Repository\FacebookConfigRepository;
use App\Repository\InstagramConfigRepository;
use App\Repository\LinkedInConfigRepository;
use App\Repository\SmsConfigRepository;
use App\Repository\TelegramConfigRepository;
use App\Service\FacebookService;
use App\Service\InstagramService;
use App\Service\LinkedInService;
use App\Service\SmsNotificationService;
use App\Service\TeamsNotificationService;
use App\Service\TelegramNotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[Route('/checkpoints', name: 'checkpoint_')]
class CheckpointController extends AbstractController
{
    #[Route('/new/{projectId}', name: 'new')]
    public function new(int $projectId, Request $request, EntityManagerInterface $em, TeamsNotificationService $teams, SmsNotificationService $sms, SmsConfigRepository $smsRepo, TelegramNotificationService $telegram, TelegramConfigRepository $telegramRepo, FacebookService $facebook, FacebookConfigRepository $facebookRepo, InstagramService $instagram, InstagramConfigRepository $instagramRepo, LinkedInService $linkedin, LinkedInConfigRepository $linkedinRepo): Response
    {
        $project = $em->find(Project::class, $projectId);
        $this->denyAccessUnlessGranted('edit', $project);

        if ($request->isMethod('POST')) {
            $checkpoint = new Checkpoint();
            $checkpoint->setProject($project);
            $checkpoint->setTitle($request->request->get('title'));
            $checkpoint->setNotes($request->request->get('notes'));
            $dateStr = $request->request->get('date', '');
            $date    = $dateStr ? \DateTimeImmutable::createFromFormat('Y-m-d', $dateStr) : false;
            if (!$date) {
                $this->addFlash('error', 'Invalid date. Use YYYY-MM-DD format.');
                return $this->render('checkpoint/new.html.twig', ['project' => $project]);
            }
            $checkpoint->setDate($date);

            $em->persist($checkpoint);
            $em->flush();

            if ($project->getSms()->isEnabled() && $project->getSms()->isOnCheckpoint() && $project->getSms()->getPhones()) {
                $smsCfg = $smsRepo->findConfig();
                if ($smsCfg && $smsCfg->isEnabled() && $smsCfg->getTwilioSid()) {
                    $sms->notifyCheckpointCreated(
                        $project->getTitle(),
                        $checkpoint->getTitle(),
                        $checkpoint->getDate()->format('d M Y'),
                        $project->getSms()->getPhones(),
                        $smsCfg
                    );
                }
            }

            if ($project->getTeams()->isEnabled() && $project->getTeams()->isNotifyOnCheckpoint() && $project->getTeams()->getWebhookUrl()) {
                $url = $this->generateUrl('checkpoint_show', ['id' => $checkpoint->getId()], UrlGeneratorInterface::ABSOLUTE_URL);
                $teams->notifyCheckpointCreated(
                    $project->getTitle(),
                    $checkpoint->getTitle(),
                    $checkpoint->getDate()->format('d M Y'),
                    $url,
                    $project->getTeams()->getWebhookUrl()
                );
            }

            if ($project->getTelegram()->isEnabled() && $project->getTelegram()->isOnCheckpoint() && $project->getTelegram()->getChatId()) {
                $telegramCfg = $telegramRepo->findConfig();
                if ($telegramCfg && $telegramCfg->isEnabled() && $telegramCfg->getBotToken()) {
                    $telegram->notifyCheckpointCreated(
                        $project->getTitle(),
                        $checkpoint->getTitle(),
                        $checkpoint->getDate()->format('d M Y'),
                        $project->getTelegram()->getChatId(),
                        $telegramCfg
                    );
                }
            }

            if ($project->isFacebookEnabled()) {
                $fbCfg = $facebookRepo->findConfig();
                if ($fbCfg && $fbCfg->isEnabled() && $fbCfg->isPostOnCheckpoint() && $fbCfg->getPageId()) {
                    $facebook->notifyCheckpointCreated(
                        $project->getTitle(),
                        $checkpoint->getTitle(),
                        $checkpoint->getDate()->format('d M Y'),
                        $fbCfg
                    );
                }
            }

            if ($project->isInstagramEnabled()) {
                $igCfg = $instagramRepo->findConfig();
                if ($igCfg && $igCfg->isEnabled() && $igCfg->isPostOnCheckpoint() && $igCfg->getIgUserId()) {
                    $instagram->notifyCheckpointCreated(
                        $project->getTitle(),
                        $checkpoint->getTitle(),
                        $checkpoint->getDate()->format('d M Y'),
                        $igCfg
                    );
                }
            }

            if ($project->isLinkedinEnabled()) {
                $liCfg = $linkedinRepo->findConfig();
                if ($liCfg && $liCfg->isEnabled() && $liCfg->isPostOnCheckpoint() && $liCfg->getOrganizationId()) {
                    $linkedin->notifyCheckpointCreated(
                        $project->getTitle(),
                        $checkpoint->getTitle(),
                        $checkpoint->getDate()->format('d M Y'),
                        $liCfg
                    );
                }
            }

            $this->addFlash('success', 'Checkpoint created.');
            return $this->redirectToRoute('checkpoint_show', ['id' => $checkpoint->getId()]);
        }

        return $this->render('checkpoint/new.html.twig', ['project' => $project]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'])]
    public function show(Checkpoint $checkpoint): Response
    {
        $this->denyAccessUnlessGranted('edit', $checkpoint->getProject());

        return $this->render('checkpoint/show.html.twig', ['checkpoint' => $checkpoint]);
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
