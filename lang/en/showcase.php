<?php

/* Showcase pages: shared labels and starting texts of the applications (editable in Admin > Pages vitrines). */
return [
    'by' => 'By Tunivisions Foundation',
    'by_link' => 'Tunivisions Foundation website',
    'menu' => 'Menu',
    'nav' => ['goal' => 'Our goal', 'services' => 'Services', 'steps' => 'How it works', 'events' => 'Events', 'news' => 'News', 'contact' => 'Contact'],
    'cta' => ['open' => 'Open :name', 'join' => 'Join the project', 'contact' => 'Contact us', 'soon' => 'Opening soon'],
    'figures' => ['title' => 'In figures', 'members' => 'Members', 'clubs' => 'Active clubs', 'governorates' => 'Governorates', 'events' => 'Events', 'courses' => 'Published courses', 'lessons' => 'Lessons', 'products' => 'Items', 'live' => 'Live figure'],
    'goal' => ['title' => 'Our goal', 'problem' => 'Why it exists', 'action' => 'What we do', 'progress' => 'Progress'],
    'services' => ['title' => 'What we offer', 'audience' => 'For'],
    'steps' => ['title' => 'How does it work?'],
    'gallery' => ['title' => 'In pictures', 'photo' => ':name, photo :number'],
    'events' => ['title' => 'Events'],
    'news' => ['title' => 'News'],
    'team' => ['title' => 'The team'],
    'partners' => ['title' => 'Partners'],
    'faq' => ['title' => 'Frequently asked questions'],
    'contact' => ['title' => 'Get in touch', 'text' => 'A question, an idea, a partnership proposal? Write to us.', 'subject' => 'Question about :name'],

    'join_steps' => [
        ['title' => 'Create your T.Link account', 'text' => 'Signing up is free and done online.'],
        ['title' => 'Complete your profile', 'text' => 'A few details are enough for the team to know who you are.'],
        ['title' => 'Apply for membership', 'text' => 'Choose the project in your memberships and send your request.'],
        ['title' => 'Take part', 'text' => 'Once your request is approved, find the project\'s activities in T.Link.'],
    ],

    'pages' => [
        'tlink' => [
            'tagline' => 'The network that connects the members, clubs and projects of the Tunivisions Foundation.',
            'problem' => 'The Foundation\'s clubs and projects are spread across many regions. Without a shared space, information gets scattered and members hardly know each other.',
            'action' => 'T.Link brings the life of the Foundation together in one place: posts, clubs, activities and each member\'s journey.',
            'goals' => [
                ['title' => 'Connect', 'text' => 'Help every member find the clubs, projects and people of the network.'],
                ['title' => 'Simplify', 'text' => 'Bring membership, activity registration and the member card into one space.'],
                ['title' => 'Recognise', 'text' => 'Keep a record of commitment: positions held, activities and badges.'],
            ],
            'services' => [
                ['title' => 'News feed', 'text' => 'Follow and comment on what clubs and members publish.', 'audience' => 'All members'],
                ['title' => 'Clubs and memberships', 'text' => 'Find a club, apply for membership and follow the answer.', 'audience' => 'New members'],
                ['title' => 'Activities', 'text' => 'Register for activities and confirm your attendance with a QR code.', 'audience' => 'Club members'],
                ['title' => 'Member card', 'text' => 'A digital card with a QR code to show at the entrance.', 'audience' => 'Approved members'],
                ['title' => 'Calendar and tasks', 'text' => 'Find your dates and the tasks assigned to you.', 'audience' => 'Club boards'],
                ['title' => 'Mentoring', 'text' => 'Ask for support and talk with a mentor.', 'audience' => 'Members and clubs'],
            ],
            'steps' => [
                ['title' => 'Create your account', 'text' => 'Signing up is free and done online.'],
                ['title' => 'Complete your profile', 'text' => 'Add your photo and your details.'],
                ['title' => 'Join a club', 'text' => 'Choose a club and send your membership request.'],
                ['title' => 'Take part', 'text' => 'Register for activities and follow the life of the network.'],
            ],
            'faq' => [
                ['question' => 'Is T.Link free?', 'answer' => 'Yes, creating a T.Link account is free.'],
                ['question' => 'Do I need to belong to a club already?', 'answer' => 'No. You can create an account, explore the clubs, then apply for membership.'],
                ['question' => 'Can I use T.Link on my phone?', 'answer' => 'Yes. T.Link adapts to phones and can be installed from the browser.'],
            ],
        ],
        'messenger' => [
            'tagline' => 'The messaging app for members of the Tunivisions Foundation.',
            'problem' => 'Club conversations are often spread over separate groups, with personal phone numbers shared with everyone.',
            'action' => 'T.Link Messenger lets members talk using their T.Link account, without exchanging phone numbers.',
            'goals' => [
                ['title' => 'Talk easily', 'text' => 'Find a member by name and write to them directly.'],
                ['title' => 'Protect phone numbers', 'text' => 'Chat without sharing personal contact details.'],
                ['title' => 'Organise teams', 'text' => 'Give each team a group to coordinate.'],
            ],
            'services' => [
                ['title' => 'Private messages', 'text' => 'Write to a member of the network.', 'audience' => 'All members'],
                ['title' => 'Groups', 'text' => 'Create a group for a team or an activity.', 'audience' => 'Boards and teams'],
                ['title' => 'Photos and voice messages', 'text' => 'Send a picture or record an audio message.', 'audience' => 'All members'],
                ['title' => 'Blocking', 'text' => 'Block someone you no longer want to receive messages from.', 'audience' => 'All members'],
            ],
            'steps' => [
                ['title' => 'Sign in', 'text' => 'Use your T.Link account, there is nothing else to create.'],
                ['title' => 'Find a member', 'text' => 'Type their name to start a conversation.'],
                ['title' => 'Write', 'text' => 'Send a text, a photo or a voice message.'],
            ],
            'faq' => [
                ['question' => 'Do I need a separate account?', 'answer' => 'No, your T.Link account is enough.'],
                ['question' => 'Is my phone number visible?', 'answer' => 'No, conversations use your T.Link name and profile photo.'],
            ],
        ],
        'store' => [
            'tagline' => 'The Foundation\'s official shop: clothing, accessories and packs.',
            'problem' => 'Members want to wear their club\'s colours, but every order had to be organised separately.',
            'action' => 'Tunivisions Stores gathers the official items of the Foundation and its clubs, with orders tracked from cart to delivery.',
            'goals' => [
                ['title' => 'A shared identity', 'text' => 'Offer official items in the colours of the Foundation and its clubs.'],
                ['title' => 'Simple shopping', 'text' => 'Order online and follow your order from your account.'],
            ],
            'services' => [
                ['title' => 'Official items', 'text' => 'Clothing and accessories, with a choice of sizes and colours.', 'audience' => 'Members'],
                ['title' => 'Packs', 'text' => 'Several items in a single order.', 'audience' => 'Members and clubs'],
                ['title' => 'Tracking and returns', 'text' => 'Follow your order and request a return from your account.', 'audience' => 'Buyers'],
            ],
            'steps' => [
                ['title' => 'Sign in', 'text' => 'The shop uses your T.Link account.'],
                ['title' => 'Choose your items', 'text' => 'Pick the size and colour, then add to the cart.'],
                ['title' => 'Confirm the order', 'text' => 'Check your details and confirm.'],
                ['title' => 'Follow the delivery', 'text' => 'Progress is shown in your orders.'],
            ],
            'faq' => [
                ['question' => 'Who can order?', 'answer' => 'The shop is reserved for people who have a T.Link account.'],
                ['question' => 'Can I return an item?', 'answer' => 'Yes, a return is requested from your order page, within the period stated by the shop.'],
            ],
        ],
        'academy' => [
            'tagline' => 'Learn at your own pace, with certificates anyone can verify.',
            'problem' => 'Being active in a club takes skills that are rarely taught in class: organising, communicating, leading a team.',
            'action' => 'Tunivisions Academy offers online courses and live sessions, with progress tracking and a certificate at the end.',
            'goals' => [
                ['title' => 'Train', 'text' => 'Give access to clear courses, available at any time.'],
                ['title' => 'Support', 'text' => 'Follow progress, lesson after lesson.'],
                ['title' => 'Certify', 'text' => 'Issue certificates whose authenticity can be checked online.'],
            ],
            'services' => [
                ['title' => 'Online courses', 'text' => 'Modules and lessons to follow at your own pace.', 'audience' => 'Members'],
                ['title' => 'Live sessions', 'text' => 'Meetings with the trainers, announced in the calendar.', 'audience' => 'Enrolled learners'],
                ['title' => 'Quizzes, points and badges', 'text' => 'Test your knowledge and earn points with every lesson.', 'audience' => 'Enrolled learners'],
                ['title' => 'Verifiable certificates', 'text' => 'Each certificate carries a code anyone can check.', 'audience' => 'Graduates and recruiters'],
            ],
            'steps' => [
                ['title' => 'Sign in', 'text' => 'Academy uses your T.Link account.'],
                ['title' => 'Choose a course', 'text' => 'Look at the programme and the level before you start.'],
                ['title' => 'Follow the lessons', 'text' => 'Move at your own pace and take the quizzes.'],
                ['title' => 'Get your certificate', 'text' => 'It is issued at the end of the course, with its verification code.'],
            ],
            'faq' => [
                ['question' => 'Do I have to pay for courses?', 'answer' => 'The price of each course, or the fact that it is free, is shown on its page.'],
                ['question' => 'How do I verify a certificate?', 'answer' => 'The code printed on the certificate opens a public page that confirms its authenticity.'],
            ],
        ],
    ],
];
