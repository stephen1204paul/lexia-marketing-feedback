<?php

namespace App\Models;

use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Validation\Rules\In;
use Laravel\Jetstream\Events\TeamCreated;
use Laravel\Jetstream\Events\TeamDeleted;
use Laravel\Jetstream\Events\TeamUpdated;
use Laravel\Jetstream\Team as JetstreamTeam;

class Team extends JetstreamTeam
{
    /** @use HasFactory<TeamFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'personal_team',
        'ai_model',
        'auto_analyze_on_upload',
    ];

    /**
     * The event map for the model.
     *
     * @var array<string, class-string>
     */
    protected $dispatchesEvents = [
        'created' => TeamCreated::class,
        'updated' => TeamUpdated::class,
        'deleted' => TeamDeleted::class,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'personal_team' => 'boolean',
            'auto_analyze_on_upload' => 'boolean',
        ];
    }

    public function aiModel(): string
    {
        return $this->ai_model ?? config('ai-models.default');
    }

    public static function aiModelValidationRule(): In
    {
        return new In(array_keys(static::availableAiModels()));
    }

    /**
     * @return array<string, array{provider: string, provider_label: string, label: string, model_id: string}>
     */
    public static function availableAiModels(): array
    {
        $models = [];

        foreach (config('ai-models.providers', []) as $providerKey => $provider) {
            if (empty($provider['api_key'])) {
                continue;
            }

            foreach ($provider['models'] as $modelId => $modelConfig) {
                if (! ($modelConfig['vision'] ?? false)) {
                    continue;
                }

                $key = "{$providerKey}/{$modelId}";
                $models[$key] = [
                    'provider' => $providerKey,
                    'provider_label' => $provider['label'],
                    'label' => $modelConfig['label'],
                    'model_id' => $modelId,
                ];
            }
        }

        return $models;
    }
}
