<?php

namespace App\Controller;

use App\Form\ContactType;
use App\Service\Demo;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

/**
 * Le formulaire de contact, ouvert à tous.
 */
class ContactController extends AbstractController
{
    /**
     * @Route("/contact", name="app_contact")
     */
    public function index(Request $request, MailerInterface $mailer, string $contactEmail, Demo $demo): Response
    {
        // crée le formulaire décrit dans ContactType, puis lit ce que le visiteur a envoyé
        $form = $this->createForm(ContactType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) 
        {
            // la démo n'envoie aucun e-mail : on le dit plutôt que de faire semblant
            if ($demo->estActive()) {
                $this->addFlash('warning', 'Ceci est une démo : ton message n\'a pas été envoyé.');

                return $this->redirectToRoute('app_contact', [], Response::HTTP_SEE_OTHER);
            }

            // un tableau : ['firstname' => ..., 'email' => ..., 'content' => ...]
            $data = $form->getData();

            //l'e-mail part de l'adresse du site ; "répondre" écrit au visiteur
            $email = (new Email())
                ->from($contactEmail)
                ->to($contactEmail)
                ->replyTo(new Address($data['email'], $data['firstname'].' '.$data['lastname']))
                ->subject('Demande de contact')
                ->text($data['content']);

            // l'envoi peut échouer (serveur de mail en panne) : on prévient au lieu de planter
            try {
                $mailer->send($email);
                $this->addFlash('success', 'Merci, ton message a bien été envoyé.');

                // redirection après l'envoi : recharger la page ne renvoie pas le message
                return $this->redirectToRoute('app_contact', [], Response::HTTP_SEE_OTHER);
            } catch (TransportExceptionInterface $e) {
                $this->addFlash('danger', 'Ton message n\'a pas pu être envoyé. Écris-nous directement par e-mail.');
            }
        }

        // premier affichage, ou formulaire avec des erreurs
        return $this->renderForm('contact/index.html.twig', [
            'form' => $form,
            'contact_email' => $contactEmail,
        ]);
    }
}
