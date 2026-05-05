<?php

namespace App\Controller;

use App\Entity\Project;
use App\Repository\ProjectRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/projects', name: 'project_')]
class ProjectController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(ProjectRepository $repo): Response
    {
        $projects = $repo->findBy(['manager' => $this->getUser()], ['createdAt' => 'DESC']);

        return $this->render('project/index.html.twig', [
            'projects' => $projects,
        ]);
    }

    #[Route('/new', name: 'new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            $project = new Project();
            $project->setTitle($request->request->get('title'));
            $project->setDescription($request->request->get('description'));
            $project->setCharter($request->request->get('charter'));
            $project->setManager($this->getUser());

            if ($startDate = $request->request->get('start_date')) {
                $project->setStartDate(new \DateTimeImmutable($startDate));
            }
            if ($endDate = $request->request->get('end_date')) {
                $project->setEndDate(new \DateTimeImmutable($endDate));
            }

            $em->persist($project);
            $em->flush();

            $this->addFlash('success', 'Project created.');
            return $this->redirectToRoute('project_show', ['id' => $project->getId()]);
        }

        return $this->render('project/new.html.twig');
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'])]
    public function show(Project $project): Response
    {
        $this->denyAccessUnlessGranted('view', $project);

        return $this->render('project/show.html.twig', [
            'project' => $project,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'])]
    public function edit(Project $project, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('edit', $project);

        if ($request->isMethod('POST')) {
            $project->setTitle($request->request->get('title'));
            $project->setDescription($request->request->get('description'));
            $project->setCharter($request->request->get('charter'));

            if ($startDate = $request->request->get('start_date')) {
                $project->setStartDate(new \DateTimeImmutable($startDate));
            }
            if ($endDate = $request->request->get('end_date')) {
                $project->setEndDate(new \DateTimeImmutable($endDate));
            }

            $em->flush();
            $this->addFlash('success', 'Project updated.');
            return $this->redirectToRoute('project_show', ['id' => $project->getId()]);
        }

        return $this->render('project/edit.html.twig', ['project' => $project]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Project $project, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('edit', $project);
        $em->remove($project);
        $em->flush();
        $this->addFlash('success', 'Project deleted.');
        return $this->redirectToRoute('project_index');
    }
}
