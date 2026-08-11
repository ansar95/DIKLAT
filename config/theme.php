<?php

return [

    'colors' => [
        'primary' => '#6E0323',
        'secondary' => '#14B8B1',
        'background' => '#F8FAFC',
        'surface' => '#FFFFFF',
        'border' => '#E5E7EB',
        'success' => '#16A34A',
        'warning' => '#F59E0B',
        'danger' => '#DC2626',
        'text_primary' => '#111827',
        'text_secondary' => '#6B7280',
        'info' => '#0284C7',
    ],

    'composition' => [
        'background' => 80,
        'primary' => 15,
        'secondary' => 5,
    ],

    'typography' => [
        'font_family' => 'Plus Jakarta Sans',
        'scale' => [
            'display' => ['size' => '2.25rem', 'line' => '2.5rem', 'weight' => 700],
            'h1' => ['size' => '1.875rem', 'line' => '2.25rem', 'weight' => 700],
            'h2' => ['size' => '1.5rem', 'line' => '2rem', 'weight' => 700],
            'h3' => ['size' => '1.25rem', 'line' => '1.75rem', 'weight' => 600],
            'h4' => ['size' => '1.125rem', 'line' => '1.75rem', 'weight' => 600],
            'body' => ['size' => '0.875rem', 'line' => '1.5rem', 'weight' => 400],
            'body_lg' => ['size' => '1rem', 'line' => '1.75rem', 'weight' => 400],
            'caption' => ['size' => '0.75rem', 'line' => '1.25rem', 'weight' => 500],
            'overline' => ['size' => '0.6875rem', 'line' => '1rem', 'weight' => 600],
        ],
    ],

    'radius' => [
        'sm' => '0.5rem',
        'md' => '0.75rem',
        'lg' => '1rem',
        'xl' => '1.25rem',
        'full' => '9999px',
    ],

    'shadow' => [
        'soft' => '0 1px 2px 0 rgb(17 24 39 / 0.04), 0 1px 3px 0 rgb(17 24 39 / 0.06)',
        'card' => '0 1px 2px rgb(17 24 39 / 0.04), 0 4px 16px rgb(17 24 39 / 0.04)',
        'elevated' => '0 10px 30px -12px rgb(17 24 39 / 0.18)',
        'focus' => '0 0 0 4px rgb(110 3 35 / 0.15)',
    ],

    'spacing' => [
        'page_x' => ['mobile' => '1rem', 'tablet' => '1.5rem', 'desktop' => '2rem'],
        'page_y' => '1.5rem',
        'section' => '1.5rem',
        'stack' => '1rem',
        'card_padding' => '1.25rem',
        'form_gap' => '1rem',
    ],

    'sizes' => [
        'button' => [
            'sm' => ['height' => '2rem', 'px' => '0.75rem', 'text' => '0.75rem'],
            'md' => ['height' => '2.5rem', 'px' => '1rem', 'text' => '0.875rem'],
            'lg' => ['height' => '2.75rem', 'px' => '1.25rem', 'text' => '0.875rem'],
        ],
        'input' => [
            'sm' => '2rem',
            'md' => '2.5rem',
            'lg' => '2.75rem',
        ],
        'icon' => [
            'xs' => '0.875rem',
            'sm' => '1rem',
            'md' => '1.25rem',
            'lg' => '1.5rem',
            'xl' => '2rem',
        ],
        'avatar' => [
            'sm' => '2rem',
            'md' => '2.5rem',
            'lg' => '3rem',
            'xl' => '4rem',
        ],
        'sidebar' => [
            'expanded' => '18rem',
            'collapsed' => '5.25rem',
        ],
        'navbar' => '4rem',
        'container' => '80rem',
    ],

    'breakpoints' => [
        'sm' => '640px',
        'md' => '768px',
        'lg' => '1024px',
        'xl' => '1280px',
        '2xl' => '1536px',
    ],

    'z_index' => [
        'base' => 0,
        'dropdown' => 20,
        'sticky' => 30,
        'overlay' => 40,
        'modal' => 50,
        'toast' => 60,
        'tooltip' => 70,
    ],

    'opacity' => [
        'disabled' => 0.6,
        'overlay' => 0.4,
        'muted' => 0.8,
        'hover' => 0.9,
    ],

    'transition' => [
        'fast' => '120ms',
        'base' => '200ms',
        'slow' => '300ms',
        'easing' => 'cubic-bezier(0.22, 1, 0.36, 1)',
    ],

    'animation' => [
        'fade' => '220ms',
        'slide' => '280ms',
        'ripple' => '500ms',
    ],

    'grid' => [
        'columns' => 12,
        'gutter' => '1.5rem',
    ],

];
