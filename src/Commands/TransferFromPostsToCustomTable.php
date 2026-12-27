<?php

namespace Aura\Base\Commands;

use Aura\Base\Facades\Aura;
use Aura\Base\Resource;
use Illuminate\Console\Command;
use RuntimeException;

use function Laravel\Prompts\select;

class TransferFromPostsToCustomTable extends Command
{
    protected $description = 'Copy posts and meta into an empty, migrated custom table';

    protected $signature = 'aura:transfer-from-posts-to-custom-table {resource? : The fully qualified resource class, e.g. "App\\Aura\\Resources\\Article"}';

    public function handle(): int
    {
        $class = $this->argument('resource');

        if (! $class && $this->input->isInteractive()) {
            $resources = collect(Aura::getAppResources())
                ->filter(fn (string $class): bool => $class::usesCustomTable() && ! $class::usesMeta())
                ->values()->all();

            if ($resources) {
                $class = select('Which resource do you want to migrate?', $resources);
            }
        }

        if (! $class || ! is_subclass_of($class, Resource::class) || ! $class::usesCustomTable() || $class::usesMeta()) {
            $this->error('Choose an Aura resource with a custom table and meta storage disabled.');

            return self::FAILURE;
        }

        $resource = app($class);
        $transfer = new ResourceTableTransfer($resource, $resource->getTable());

        try {
            $count = $transfer->copy();
        } catch (RuntimeException $exception) {
            $this->error('Transfer stopped. '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Copied {$count} records to {$resource->getTable()}. Original posts and meta were kept.");

        return self::SUCCESS;
    }
}
