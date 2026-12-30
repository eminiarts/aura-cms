<?php

use Aura\Base\ConditionalLogic;
use Aura\Base\Resource;

// Before each test, create a Superadmin and login
beforeEach(function () {
    $this->actingAs($this->user = createSuperAdmin());
});

class ConditionalLogicWithClosuresModel extends Resource
{
    public static ?string $slug = 'page';

    public static string $type = 'Page';

    public static function getFields(): array
    {
        return [
            [
                'label' => 'Text 1',
                'name' => 'Text 1',
                'type' => 'Aura\\Base\\Fields\\Text',
                'slug' => 'text1',
                'validation' => '',
                'conditional_logic' => [],
            ],
            [
                'label' => 'Text 2',
                'name' => 'Text 2',
                'type' => 'Aura\\Base\\Fields\\Text',
                'validation' => '',
                'conditional_logic' => [
                    function () {
                        return true;
                    },
                ],
                'slug' => 'text2',
            ],
        ];
    }

    public function isAppResource(): bool
    {
        return true;
    }
}
class ConditionalLogicWithoutClosuresModel extends Resource
{
    public static ?string $slug = 'page';

    public static string $type = 'Page';

    public static function getFields(): array
    {
        return [
            [
                'label' => 'Text 1',
                'name' => 'Text 1',
                'type' => 'Aura\\Base\\Fields\\Text',
                'slug' => 'text1',
                'validation' => '',
                'conditional_logic' => [],
            ],
            [
                'label' => 'Text 2',
                'name' => 'Text 2',
                'type' => 'Aura\\Base\\Fields\\Text',
                'validation' => '',
                'conditional_logic' => [
                    [
                        'field' => 'text1',
                        'operator' => '==',
                        'value' => 'test',
                    ],
                ],
                'slug' => 'text2',
            ],
        ];
    }

    public function isAppResource(): bool
    {
        return true;
    }
}

test('Conditional Logic with Closures - true', function () {
    $model = new ConditionalLogicWithClosuresModel;

    $field = collect($model->getFields())->firstWhere('slug', 'text2');

    $check = ConditionalLogic::checkCondition($model, $field);

    expect($check)->toBeTrue();
});

test('Conditional Logic with Closures - false', function () {
    $model = new ConditionalLogicWithClosuresModel;

    $field = collect($model->getFields())->firstWhere('slug', 'text2');

    $field['conditional_logic'] = [
        function () {
            return false;
        },
    ];

    $check = ConditionalLogic::checkCondition($model, $field);

    expect($check)->toBeFalse();
});

test('Conditional Logic with Closures - config true', function () {
    config(['aura.teams' => true]);

    $model = new ConditionalLogicWithClosuresModel;

    $field = collect($model->getFields())->firstWhere('slug', 'text2');

    $field['conditional_logic'] = [
        function () {
            return config('aura.teams');
        },
    ];

    $check = ConditionalLogic::checkCondition($model, $field);

    expect($check)->toBeTrue();
});

test('Conditional Logic with Closures - config false', function () {
    $model = new ConditionalLogicWithClosuresModel;

    $field = collect($model->getFields())->firstWhere('slug', 'text2');

    // set config to false
    config(['aura.teams' => false]);

    $field['conditional_logic'] = [
        function () {
            return config('aura.teams');
        },
    ];

    $check = ConditionalLogic::checkCondition($model, $field);

    expect($check)->toBeFalse();
});

test('Conditional Logic with Closures - returns false for superadmin', function () {
    $model = new ConditionalLogicWithClosuresModel;

    $field = collect($model->getFields())->firstWhere('slug', 'text2');

    // set config to false
    config(['aura.teams' => false]);

    $field['conditional_logic'] = [
        function () {
            return config('aura.teams');
        },
    ];

    $check = ConditionalLogic::checkCondition($model, $field);

    expect($check)->toBeFalse();
});

test('fieldsHaveClosures() without closures', function () {
    $model = new ConditionalLogicWithClosuresModel;

    expect($model->fieldsHaveClosures($model->getFields()))->toBeTrue();

    expect($model->fieldsHaveClosures([
        [
            'label' => 'Text 1',
            'name' => 'Text 1',
            'type' => 'Aura\\Base\\Fields\\Text',
            'slug' => 'text1',
            'validation' => '',
            'conditional_logic' => [],
        ],
        [
            'label' => 'Text 2',
            'name' => 'Text 2',
            'type' => 'Aura\\Base\\Fields\\Text',
            'validation' => '',
            'conditional_logic' => [],
            'slug' => 'text2',
        ],
    ]))->toBeFalse();
});

test('fieldsHaveClosures() with closures', function () {
    $model = new ConditionalLogicWithClosuresModel;

    expect($model->fieldsHaveClosures($model->getFields()))->toBeTrue();

    expect($model->fieldsHaveClosures([
        [
            'label' => 'Text 1',
            'name' => 'Text 1',
            'type' => 'Aura\\Base\\Fields\\Text',
            'slug' => 'text1',
            'validation' => function ($value) {
                return $value === 'test';
            },
            'conditional_logic' => [],
        ],
        [
            'label' => 'Text 2',
            'name' => 'Text 2',
            'type' => 'Aura\\Base\\Fields\\Text',
            'validation' => '',
            'conditional_logic' => [],
            'slug' => 'text2',
        ],
    ]))->toBeTrue();
});
