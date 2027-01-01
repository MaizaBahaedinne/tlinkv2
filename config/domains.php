<?php

/*
|--------------------------------------------------------------------------
| Sous-domaines (une seule base de code, une seule base de données)
|--------------------------------------------------------------------------
| Chaque hôte est facultatif : s'il est vide, la section correspondante reste servie par l'hôte principal, sous son
| chemin habituel (/boutique, /academy, /fr…). Exemple en production :
|   DOMAIN_SITE=tunivisionsfoundation.org  DOMAIN_APP=link.tunivisionsfoundation.org
|   DOMAIN_STORE=store.tunivisionsfoundation.org  DOMAIN_ACADEMY=academy.tunivisionsfoundation.org
| Pour partager la session entre les sous-domaines : SESSION_DOMAIN=.tunivisionsfoundation.org.
*/
return [
    'hosts' => [
        // Site vitrine de la Fondation (/, /fr, /ar, /en…).
        'site' => env('DOMAIN_SITE'),
        // T.Link : fil, profil, administration, connexion, organigramme, messagerie…
        'app' => env('DOMAIN_APP'),
        // Tunivisions Stores.
        'store' => env('DOMAIN_STORE'),
        // Tunivisions Academy (et certificats publics).
        'academy' => env('DOMAIN_ACADEMY'),
        // T.Link Messenger : application de messagerie (mêmes routes /messagerie, racine redirigée vers la messagerie).
        'messenger' => env('DOMAIN_MESSENGER'),
        'webmail' => env('DOMAIN_WEBMAIL'),
    ],

    // Pages vitrines des projets, une adresse par projet (clé : périmètre du projet), séparées par des virgules :
    //   DOMAIN_PROJECTS=we-are-carthage=carthage.exemple.org,we-are-campers=campers.exemple.org
    'projects' => env('DOMAIN_PROJECTS'),

    // Routes techniques communes à toutes les applications (médias, appareils, manifeste, déconnexion…) : elles s'exécutent sur l'hôte courant,
    // la session étant partagée. Toutes les autres routes appartiennent à UNE application (T.Link, Store, Academy ou Messenger) et sont
    // introuvables (404) depuis les autres hôtes : voir App\Http\Middleware\IsolateSections.
    'shared_routes' => [
        'app.root',
        'seo.*',
        'media.*',
        'devices.*',
        'native.*',
        'manifest',
        'well-known.*',
        'storage.*',
        'impersonation.stop',
        'simulation.stop',
        'boost.*',
        'logout',
        'showcase.contact',
        'showcase.image',
        'showcase.login*',
        'showcase.register*',
    ],
];
