<?php

// Šablona akce — a sandbox for settling the design. All of its data is made up.
return [
    'name' => 'Šablona akce',
    // fits the home tab; keep it in step with short_name in www/events/sablona27/site.webmanifest
    'shortName' => 'Šablona',
    'listed' => true,
    'dates' => ['start' => '2027-06-11', 'end' => '2027-06-13'],
    'features' => ['map', 'programs', 'handbook', 'info', 'push', 'inbox'],

    // Square corners; colour lives below, after the Skautské závody web (zavody.skaut.cz).
    // TheMix is the text face that goes with the SKAUT Bold of the title and the headings.
    'theme' => ['font' => "'themix', sans-serif", 'radius' => '0', 'radius-pill' => '0', 'radius-card' => '0', 'radius-sheet' => '0'],

    // What a role falls back to; the screens read 'roles'.
    'colors' => [
        'background' => '#ffffff',
        'link' => '#2f4c89',
        'base' => '#2f4c89',
        'darker' => '#223766',
        'primary' => '#2f4c89',
        'text' => '#13204a',
        'text-invert' => '#ffffff',
    ],

    // Every colour exists twice: change both sets.
    'roles' => [
        'light' => [
            'ground' => '#ffffff',
            'muted' => '#41527f',
            'on-ground' => '#13204a',
            'surface' => '#eef4fb',
            'on-surface' => '#13204a',
            'structure' => '#ffffff',
            'on-structure' => '#13204a',
            'edge-width' => '1px',
            'edge' => '#7b8aa3',
            'bar' => '#ffffff',
            'on-bar' => '#13204a',
            'action' => '#f59e0b',
            'on-action' => '#13204a',
            'action-link' => '#2f4c89',
            'tonal' => '#d3e1f4',
            'on-tonal' => '#13204a',
            'state' => '#2f4c89',
            'on-state' => '#ffffff',
            // the outer bands of the waymark (style.css); the middle one is state
            'mark' => '#b9cfee',
            'heading' => '#2f4c89',
            'emphasis' => '#2f4c89',
            'scrim' => '#13204a',
            // the one large fill that does not follow the mode: under the white bar it makes the
            // top of Domů a waymark, white, blue, white
            'hero' => '#2f4c89',
            'on-hero' => '#ffffff',
            'view-state' => '#2f4c89',
            'on-view-state' => '#ffffff',
            'field' => '#ffffff',
            'on-field' => '#13204a',
            'sheet' => '#ffffff',
            'on-sheet' => '#13204a',
            'sheet-action' => '#f59e0b',
            'on-sheet-action' => '#13204a',
            // the timeline is the page's own ground and its cards the page's own blocks
            'grid' => '#ffffff',
            'grid-structure' => '#eef4fb',
            'on-grid-structure' => '#13204a',
            'grid-edge' => '#7b8aa3',
            'signature' => '#ffffff',
            'on-signature' => '#13204a',
            'stage' => '#ffffff',
            'on-stage' => '#13204a',
            'hairline' => '#41527f',
            // one wash for the reader's own programmes in Přehled, Moje and the timeline
            'mine' => '#d3e1f4',
            'registered-bg' => '#d3e1f4',
            'on-registered' => '#13204a',
            'registered-line' => '#41527f',
            'registered-width' => '1px',
        ],
        'dark' => [
            'ground' => '#0f1729',
            'muted' => '#b6c4e0',
            'on-ground' => '#f4f9ff',
            'surface' => '#1b2743',
            'on-surface' => '#f4f9ff',
            'structure' => '#16213a',
            'on-structure' => '#f4f9ff',
            'edge-width' => '1px',
            'edge' => '#7b8aa3',
            'bar' => '#16213a',
            'on-bar' => '#f4f9ff',
            'action' => '#f59e0b',
            'on-action' => '#13204a',
            'action-link' => '#f99d1d',
            'tonal' => '#2b3c61',
            'on-tonal' => '#ffffff',
            // blue here too: orange is what can be pressed, in both modes
            'state' => '#9cc0f5',
            'on-state' => '#13204a',
            'mark' => '#f4f9ff',
            'heading' => '#f4f9ff',
            'emphasis' => '#f4f9ff',
            'scrim' => '#050b1f',
            'hero' => '#2f4c89',
            'on-hero' => '#ffffff',
            'view-state' => '#9cc0f5',
            'on-view-state' => '#13204a',
            'field' => '#16213a',
            'on-field' => '#f4f9ff',
            'sheet' => '#16213a',
            'on-sheet' => '#f4f9ff',
            'sheet-action' => '#f59e0b',
            'on-sheet-action' => '#13204a',
            'grid' => '#0f1729',
            'grid-structure' => '#1b2743',
            'on-grid-structure' => '#f4f9ff',
            'grid-edge' => '#5d759f',
            'signature' => '#16213a',
            'on-signature' => '#f4f9ff',
            'stage' => '#0f1729',
            'on-stage' => '#f4f9ff',
            'hairline' => '#8b9ab5',
            'mine' => '#2b3c61',
            'registered-bg' => '#2b3c61',
            'on-registered' => '#f4f9ff',
            'registered-line' => '#8b9ab5',
            'registered-width' => '1px',
        ],
    ],

    'assets' => [
        // the favicon's mark, inverted for the blue app bar
        'appBarLogo' => 'events/sablona27/logo-bar.svg',
        'menuLogo' => '',
        'mainLogo' => 'events/sablona27/skaut-logo.svg',
        'mainLogoDark' => 'events/sablona27/skaut-logo-dark.svg',
        'stylesheet' => 'events/sablona27/style.css',
        // generated by bin/event-icons.php from a placeholder mark
        'favicon16' => 'events/sablona27/icon-b1e1727e-16.png',
        'favicon32' => 'events/sablona27/icon-4c290991-32.png',
        'appleTouch' => 'events/sablona27/icon-88488595-180.png',
        'notificationIcon' => 'events/sablona27/icon-520d4f21-192.png',
    ],

    'homepage' => ['footerText' => '', 'footerLinkLabel' => '', 'footerLinkHref' => ''],

    'map' => [
        // REPLACE-ME hides the Google map until there is a real one; the plan shows alone
        'embedUrl' => 'REPLACE-ME',
        'image' => 'events/sablona27/plan.png',
        'imageAlt' => 'Ukázkový plán areálu',
        'planBounds' => ['north' => 50.010, 'south' => 50.000, 'west' => 15.000, 'east' => 15.015],
    ],

    'handbook' => ['file' => 'events/sablona27/handbook.pdf', 'downloadName' => 'Sablona_akce_handbook.pdf'],
];
