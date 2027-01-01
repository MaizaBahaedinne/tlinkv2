<?php

/* Pages vitrines : libellés communs et textes de départ des applications (modifiables dans Admin > Pages vitrines). */
return [
    'by' => 'By Tunivisions Foundation',
    'by_link' => 'Site de la Fondation Tunivisions',
    'menu' => 'Menu',
    'nav' => ['goal' => 'Objectif', 'services' => 'Services', 'steps' => 'Comment faire', 'events' => 'Événements', 'news' => 'Actualités', 'contact' => 'Contact'],
    'cta' => ['open' => 'Ouvrir :name', 'join' => 'Rejoindre le projet', 'contact' => 'Nous contacter', 'soon' => 'Ouverture prochainement'],
    'figures' => ['title' => 'En chiffres', 'members' => 'Membres', 'clubs' => 'Clubs actifs', 'governorates' => 'Gouvernorats', 'events' => 'Événements', 'courses' => 'Cours publiés', 'lessons' => 'Leçons', 'products' => 'Articles', 'live' => 'Chiffre à jour'],
    'goal' => ['title' => 'Notre objectif', 'problem' => 'Le constat', 'action' => 'Ce que nous faisons', 'progress' => 'Avancement'],
    'services' => ['title' => 'Ce que nous proposons', 'audience' => 'Pour'],
    'steps' => ['title' => 'Comment faire ?'],
    'gallery' => ['title' => 'En images', 'photo' => ':name, photo :number'],
    'events' => ['title' => 'Événements'],
    'news' => ['title' => 'Actualités'],
    'team' => ['title' => 'L\'équipe'],
    'partners' => ['title' => 'Partenaires'],
    'faq' => ['title' => 'Questions fréquentes'],
    'contact' => ['title' => 'Parlons-en', 'text' => 'Une question, une idée, une proposition de partenariat ? Écrivez-nous.', 'subject' => 'Question sur :name'],

    'join_steps' => [
        ['title' => 'Créez votre compte T.Link', 'text' => 'L\'inscription est gratuite et se fait en ligne.'],
        ['title' => 'Complétez votre profil', 'text' => 'Quelques informations suffisent pour que l\'équipe sache qui vous êtes.'],
        ['title' => 'Demandez votre adhésion', 'text' => 'Choisissez le projet dans « Mes adhésions » et envoyez votre demande.'],
        ['title' => 'Participez', 'text' => 'Une fois la demande validée, retrouvez les activités du projet dans T.Link.'],
    ],

    'pages' => [
        'tlink' => [
            'tagline' => 'Le réseau qui relie les membres, les clubs et les projets de la Fondation Tunivisions.',
            'problem' => 'Les clubs et les projets de la Fondation sont présents dans de nombreuses régions. Sans espace commun, les informations se dispersent et les membres se connaissent peu.',
            'action' => 'T.Link rassemble la vie de la Fondation au même endroit : les publications, les clubs, les activités et le parcours de chaque membre.',
            'goals' => [
                ['title' => 'Relier', 'text' => 'Permettre à chaque membre de trouver les clubs, les projets et les personnes du réseau.'],
                ['title' => 'Simplifier', 'text' => 'Réunir l\'adhésion, l\'inscription aux activités et la carte de membre dans un seul espace.'],
                ['title' => 'Valoriser', 'text' => 'Garder la trace de l\'engagement : postes occupés, activités et badges.'],
            ],
            'services' => [
                ['title' => 'Fil d\'actualité', 'text' => 'Suivez et commentez ce que publient les clubs et les membres.', 'audience' => 'Tous les membres'],
                ['title' => 'Clubs et adhésions', 'text' => 'Trouvez un club, demandez votre adhésion et suivez la réponse.', 'audience' => 'Nouveaux membres'],
                ['title' => 'Activités', 'text' => 'Inscrivez-vous aux activités et confirmez votre présence par QR code.', 'audience' => 'Membres des clubs'],
                ['title' => 'Carte de membre', 'text' => 'Une carte numérique avec un QR code à présenter à l\'entrée.', 'audience' => 'Adhérents'],
                ['title' => 'Agenda et tâches', 'text' => 'Retrouvez vos dates et les tâches qui vous sont confiées.', 'audience' => 'Bureaux des clubs'],
                ['title' => 'Mentorat', 'text' => 'Demandez un accompagnement et échangez avec un mentor.', 'audience' => 'Membres et clubs'],
            ],
            'steps' => [
                ['title' => 'Créez votre compte', 'text' => 'L\'inscription est gratuite et se fait en ligne.'],
                ['title' => 'Complétez votre profil', 'text' => 'Ajoutez votre photo et vos informations.'],
                ['title' => 'Rejoignez un club', 'text' => 'Choisissez un club et envoyez votre demande d\'adhésion.'],
                ['title' => 'Participez', 'text' => 'Inscrivez-vous aux activités et suivez la vie du réseau.'],
            ],
            'faq' => [
                ['question' => 'T.Link est-il gratuit ?', 'answer' => 'Oui, la création d\'un compte T.Link est gratuite.'],
                ['question' => 'Faut-il déjà être membre d\'un club ?', 'answer' => 'Non. Vous pouvez créer un compte, découvrir les clubs, puis demander votre adhésion.'],
                ['question' => 'Peut-on utiliser T.Link sur téléphone ?', 'answer' => 'Oui. T.Link s\'adapte au téléphone et peut être installé depuis le navigateur.'],
            ],
        ],
        'messenger' => [
            'tagline' => 'La messagerie des membres de la Fondation Tunivisions.',
            'problem' => 'Les échanges d\'un club passent souvent par des groupes dispersés, avec des numéros personnels partagés à tous.',
            'action' => 'T.Link Messenger permet aux membres de se parler avec leur compte T.Link, sans échanger leur numéro de téléphone.',
            'goals' => [
                ['title' => 'Échanger simplement', 'text' => 'Retrouver un membre par son nom et lui écrire directement.'],
                ['title' => 'Protéger les numéros', 'text' => 'Discuter sans partager ses coordonnées personnelles.'],
                ['title' => 'Organiser les équipes', 'text' => 'Donner à chaque équipe un groupe pour se coordonner.'],
            ],
            'services' => [
                ['title' => 'Messages privés', 'text' => 'Écrivez à un membre du réseau.', 'audience' => 'Tous les membres'],
                ['title' => 'Groupes', 'text' => 'Créez un groupe pour une équipe ou une activité.', 'audience' => 'Bureaux et équipes'],
                ['title' => 'Photos et messages vocaux', 'text' => 'Envoyez une image ou enregistrez un message audio.', 'audience' => 'Tous les membres'],
                ['title' => 'Blocage', 'text' => 'Bloquez une personne dont vous ne voulez plus recevoir de messages.', 'audience' => 'Tous les membres'],
            ],
            'steps' => [
                ['title' => 'Connectez-vous', 'text' => 'Utilisez votre compte T.Link, il n\'y a rien d\'autre à créer.'],
                ['title' => 'Cherchez un membre', 'text' => 'Tapez son nom pour commencer une conversation.'],
                ['title' => 'Écrivez', 'text' => 'Envoyez un texte, une photo ou un message vocal.'],
            ],
            'faq' => [
                ['question' => 'Faut-il un compte séparé ?', 'answer' => 'Non, le compte T.Link suffit.'],
                ['question' => 'Mon numéro de téléphone est-il visible ?', 'answer' => 'Non, les conversations utilisent votre nom et votre photo de profil T.Link.'],
            ],
        ],
        'store' => [
            'tagline' => 'La boutique officielle de la Fondation : vêtements, accessoires et packs.',
            'problem' => 'Les membres souhaitent porter les couleurs de leur club, mais chaque commande s\'organisait séparément.',
            'action' => 'Tunivisions Stores réunit les articles officiels de la Fondation et de ses clubs, avec une commande suivie du panier à la livraison.',
            'goals' => [
                ['title' => 'Une identité commune', 'text' => 'Proposer des articles officiels aux couleurs de la Fondation et de ses clubs.'],
                ['title' => 'Un achat simple', 'text' => 'Commander en ligne et suivre sa commande depuis son compte.'],
            ],
            'services' => [
                ['title' => 'Articles officiels', 'text' => 'Vêtements et accessoires, avec tailles et couleurs au choix.', 'audience' => 'Membres'],
                ['title' => 'Packs', 'text' => 'Plusieurs articles réunis dans une seule commande.', 'audience' => 'Membres et clubs'],
                ['title' => 'Suivi et retours', 'text' => 'Suivez votre commande et demandez un retour depuis votre compte.', 'audience' => 'Acheteurs'],
            ],
            'steps' => [
                ['title' => 'Connectez-vous', 'text' => 'La boutique utilise votre compte T.Link.'],
                ['title' => 'Choisissez vos articles', 'text' => 'Sélectionnez la taille et la couleur, puis ajoutez au panier.'],
                ['title' => 'Validez la commande', 'text' => 'Vérifiez vos informations et confirmez.'],
                ['title' => 'Suivez la livraison', 'text' => 'L\'avancement s\'affiche dans « Commandes ».'],
            ],
            'faq' => [
                ['question' => 'Qui peut commander ?', 'answer' => 'La boutique est réservée aux personnes qui ont un compte T.Link.'],
                ['question' => 'Puis-je retourner un article ?', 'answer' => 'Oui, une demande de retour se fait depuis la page de votre commande, dans le délai indiqué par la boutique.'],
            ],
        ],
        'academy' => [
            'tagline' => 'Apprenez à votre rythme, avec des certificats que l\'on peut vérifier.',
            'problem' => 'S\'engager dans un club demande des compétences que l\'on apprend rarement en cours : organiser, communiquer, diriger une équipe.',
            'action' => 'Tunivisions Academy propose des cours en ligne et des sessions en direct, avec un suivi de la progression et un certificat à la fin.',
            'goals' => [
                ['title' => 'Former', 'text' => 'Donner accès à des cours clairs, disponibles à tout moment.'],
                ['title' => 'Accompagner', 'text' => 'Suivre la progression, leçon après leçon.'],
                ['title' => 'Certifier', 'text' => 'Délivrer des certificats dont l\'authenticité se contrôle en ligne.'],
            ],
            'services' => [
                ['title' => 'Cours en ligne', 'text' => 'Des modules et des leçons à suivre à votre rythme.', 'audience' => 'Membres'],
                ['title' => 'Sessions en direct', 'text' => 'Des rendez-vous avec les formateurs, annoncés dans le calendrier.', 'audience' => 'Inscrits aux cours'],
                ['title' => 'Quiz, points et badges', 'text' => 'Testez vos connaissances et gagnez des points à chaque leçon.', 'audience' => 'Inscrits aux cours'],
                ['title' => 'Certificats vérifiables', 'text' => 'Chaque certificat porte un code que tout le monde peut contrôler.', 'audience' => 'Diplômés et recruteurs'],
            ],
            'steps' => [
                ['title' => 'Connectez-vous', 'text' => 'Academy utilise votre compte T.Link.'],
                ['title' => 'Choisissez un cours', 'text' => 'Consultez le programme et le niveau avant de commencer.'],
                ['title' => 'Suivez les leçons', 'text' => 'Avancez à votre rythme et passez les quiz.'],
                ['title' => 'Obtenez votre certificat', 'text' => 'Il est délivré à la fin du cours, avec son code de vérification.'],
            ],
            'faq' => [
                ['question' => 'Les cours sont-ils payants ?', 'answer' => 'Le prix de chaque cours, ou sa gratuité, est indiqué sur sa fiche.'],
                ['question' => 'Comment vérifier un certificat ?', 'answer' => 'Le code inscrit sur le certificat ouvre une page publique qui confirme son authenticité.'],
            ],
        ],
    ],
];
