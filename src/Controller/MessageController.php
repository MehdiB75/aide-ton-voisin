<?php

namespace App\Controller;

use App\Entity\Message;
use App\Entity\User;
use App\Form\MessageType;
use App\Repository\AnnonceRepository;
use App\Repository\MessageRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Messagerie privée. Un membre ne voit que ses propres conversations :
 * toutes les recherches partent de $this->getUser(), jamais d'un numéro dans l'adresse.
 *
 * @Route("/messages")
 */
class MessageController extends AbstractController
{
    /**
     * Liste des conversations
     *
     * @Route("", name="app_message_index", methods={"GET"})
     */
    public function index(MessageRepository $messageRepository): Response
    {
        return $this->render('message/index.html.twig', [
            'conversations' => $messageRepository->findConversations($this->getUser()),
        ]);
    }

    /**
     * La conversation avec un voisin. ?annonce=12 indique de quelle annonce on parle.
     *
     * @Route("/{id<\d+>}", name="app_message_show", methods={"GET", "POST"})
     */
    public function show(User $voisin, Request $request, MessageRepository $messageRepository, AnnonceRepository $annonceRepository): Response
    {
        // deux personnes : $membre est connecté, $voisin est dans l'adresse
        $membre = $this->getUser();
        $messages = $messageRepository->findConversation($membre, $voisin);

        // on peut écrire à un membre qui a publié une annonce, ou avec qui on parle déjà
        if ($voisin === $membre || (!$messages && $voisin->getAnnonces()->isEmpty())) {
            // 404 plutôt que 403 : on ne révèle pas si ce membre existe
            throw $this->createNotFoundException();
        }

        // l'annonce doit appartenir à l'un des deux membres
        $annonce = $annonceRepository->find((int) $request->query->get('annonce'));
        if ($annonce && !in_array($annonce->getUser(), [$membre, $voisin], true)) {
            $annonce = null;
        }

        // expéditeur et destinataire sont fixés ici, le formulaire ne contient que le texte
        $message = (new Message())->setSender($membre)->setRecipient($voisin)->setAnnonce($annonce);
        $form = $this->createForm(MessageType::class, $message);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $messageRepository->add($message, true);

            // #dernier fait descendre la page jusqu'au message envoyé
            return $this->redirectToRoute('app_message_show', ['id' => $voisin->getId(), '_fragment' => 'dernier'], Response::HTTP_SEE_OTHER);
        }

        // ouvrir la conversation = avoir lu les messages reçus
        $messageRepository->marquerLus($membre, $voisin);

        return $this->renderForm('message/show.html.twig', [
            'voisin' => $voisin,
            'messages' => $messages,
            'annonce' => $annonce,
            'form' => $form,
        ]);
    }
}
