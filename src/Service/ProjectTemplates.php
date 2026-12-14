<?php

namespace App\Service;

final class ProjectTemplates
{
    public static function all(): array
    {
        return [
            'phd' => [
                'label'  => 'PhD Dissertation',
                'icon'   => '🎓',
                'values' => [
                    ['name' => 'Publications', 'metrics' => [
                        ['name' => 'Papers submitted',  'unit' => 'count', 'target' => null,  'direction' => 'up'],
                        ['name' => 'Papers published',  'unit' => 'count', 'target' => null,  'direction' => 'up'],
                        ['name' => 'Citations',          'unit' => 'count', 'target' => null,  'direction' => 'up'],
                        ['name' => 'Conferences attended','unit' => 'count','target' => null,  'direction' => 'up'],
                    ]],
                    ['name' => 'Research Progress', 'metrics' => [
                        ['name' => 'Experiments completed', 'unit' => '%',     'target' => 100, 'direction' => 'up'],
                        ['name' => 'Chapters written',      'unit' => 'count', 'target' => null,'direction' => 'up'],
                        ['name' => 'Data collected',        'unit' => '%',     'target' => 100, 'direction' => 'up'],
                    ]],
                    ['name' => 'Team & Supervision', 'metrics' => [
                        ['name' => 'Supervisor meetings',   'unit' => 'count', 'target' => null, 'direction' => 'up'],
                        ['name' => 'Peer feedback sessions','unit' => 'count', 'target' => null, 'direction' => 'up'],
                    ]],
                ],
            ],
            'clinical' => [
                'label'  => 'Clinical Trial',
                'icon'   => '🏥',
                'values' => [
                    ['name' => 'Enrollment', 'metrics' => [
                        ['name' => 'Patients screened',  'unit' => 'count', 'target' => null, 'direction' => 'up'],
                        ['name' => 'Patients enrolled',  'unit' => 'count', 'target' => null, 'direction' => 'up'],
                        ['name' => 'Dropout rate',       'unit' => '%',     'target' => 10,   'direction' => 'down'],
                    ]],
                    ['name' => 'Safety', 'metrics' => [
                        ['name' => 'Adverse events',         'unit' => 'count', 'target' => 0, 'direction' => 'down'],
                        ['name' => 'Serious adverse events', 'unit' => 'count', 'target' => 0, 'direction' => 'down'],
                        ['name' => 'Protocol deviations',    'unit' => 'count', 'target' => 0, 'direction' => 'down'],
                    ]],
                    ['name' => 'Efficacy', 'metrics' => [
                        ['name' => 'Primary endpoint met',  'unit' => '%',   'target' => null, 'direction' => 'up'],
                        ['name' => 'Response rate',         'unit' => '%',   'target' => null, 'direction' => 'up'],
                    ]],
                    ['name' => 'Operations', 'metrics' => [
                        ['name' => 'Sites active',          'unit' => 'count', 'target' => null, 'direction' => 'up'],
                        ['name' => 'CRF completion rate',   'unit' => '%',     'target' => 95,   'direction' => 'up'],
                    ]],
                ],
            ],
            'software' => [
                'label'  => 'Software R&D',
                'icon'   => '💻',
                'values' => [
                    ['name' => 'Development Velocity', 'metrics' => [
                        ['name' => 'Features shipped',    'unit' => 'count', 'target' => null, 'direction' => 'up'],
                        ['name' => 'Bug fix rate',        'unit' => '%',     'target' => 90,   'direction' => 'up'],
                        ['name' => 'Sprint velocity',     'unit' => 'pts',   'target' => null, 'direction' => 'up'],
                    ]],
                    ['name' => 'Quality', 'metrics' => [
                        ['name' => 'Test coverage',      'unit' => '%',   'target' => 80,   'direction' => 'up'],
                        ['name' => 'Open critical bugs', 'unit' => 'count','target' => 0,  'direction' => 'down'],
                        ['name' => 'Code review time',   'unit' => 'hrs', 'target' => 24,   'direction' => 'down'],
                    ]],
                    ['name' => 'Performance', 'metrics' => [
                        ['name' => 'API response time p95', 'unit' => 'ms',  'target' => 200,  'direction' => 'down'],
                        ['name' => 'Error rate',            'unit' => '%',   'target' => 0.1,  'direction' => 'down'],
                        ['name' => 'Uptime',                'unit' => '%',   'target' => 99.9, 'direction' => 'up'],
                    ]],
                ],
            ],
            'agro' => [
                'label'  => 'Agricultural Research',
                'icon'   => '🌱',
                'values' => [
                    ['name' => 'Crop Performance', 'metrics' => [
                        ['name' => 'Yield',             'unit' => 'kg/ha', 'target' => null, 'direction' => 'up'],
                        ['name' => 'Germination rate',  'unit' => '%',     'target' => 90,   'direction' => 'up'],
                        ['name' => 'Plant height',      'unit' => 'cm',    'target' => null, 'direction' => 'up'],
                    ]],
                    ['name' => 'Soil & Environment', 'metrics' => [
                        ['name' => 'Soil moisture',    'unit' => '%',  'target' => null, 'direction' => 'none'],
                        ['name' => 'Soil pH',          'unit' => 'pH', 'target' => null, 'direction' => 'none'],
                        ['name' => 'Temperature avg',  'unit' => '°C', 'target' => null, 'direction' => 'none'],
                    ]],
                    ['name' => 'Resource Use', 'metrics' => [
                        ['name' => 'Water usage',      'unit' => 'L/m²', 'target' => null, 'direction' => 'down'],
                        ['name' => 'Fertiliser used',  'unit' => 'kg/ha','target' => null, 'direction' => 'down'],
                    ]],
                ],
            ],
        ];
    }

    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }
}
