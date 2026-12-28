<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegisterType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * L'inscription d'un nouveau membre.
 */
class RegisterController extends AbstractController
{   //initialisation de la variable doctrine = $entityManager (convention)
    private $entityManager;
    
    //injection de EntityManager
    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    /**
     * @Route("/inscription", name="app_register")
     */

    //injection de la dépendance pour que Symfony comprenne la requête envoyée. 
    //Méthode UserPasswordHasherInterface pour encoder les MDP
    public function index(Request $request, UserPasswordHasherInterface $hasher): Response
    {
        // le formulaire remplit directement cet objet User
        $user = new User();
        $form = $this->createForm(RegisterType::class, $user);

        $form->handleRequest($request);

        //vérification de soumission et validité du formulaire
        if ($form->isSubmitted() && $form->isValid() )
        {
            $user = $form->getData();
            
            // le mot de passe est haché : même en lisant la base, on ne peut pas le retrouver
            $password = $hasher->hashPassword($user, $user->getPassword());
            $user->setPassword($password);
            //persite les infos de user = figer les infos
            $this->entityManager->persist($user);
            //flush les infos = execution et enregistrement en BDD
            $this->entityManager->flush();

            $this->addFlash('success', 'Bienvenue ! Ton compte est créé, tu peux te connecter.');

            return $this->redirectToRoute('app_login', [], Response::HTTP_SEE_OTHER);
        }

        // premier affichage, ou formulaire avec des erreurs
        return $this->renderForm('register/index.html.twig', [
            'form' => $form,
        ]);
    }
}
