<?php

namespace Aura\Base\Commands;

use Aura\Base\Resource;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

final readonly class ResourceTableTransfer
{
    public function __construct(private Resource $resource, private string $table) {}

    public function checkSource(): void
    {
        if ($this->table === 'posts' || $this->resource->getConnection() !== DB::connection()) {
            throw new RuntimeException('Choose a dedicated destination table on the default connection.');
        }

        $types = [$this->resource::class, $this->resource->getMorphClass()];

        if ($this->resource->mappedFields()->contains(fn (array $field): bool => $field['field']->isRelation() || isset($field['resource']))
            || DB::table('post_relations')->whereIn('resource_type', $types)->orWhereIn('related_type', $types)->exists()) {
            throw new RuntimeException('This resource has relationships. Write a migration that preserves their storage and links.');
        }

        $sourceColumns = Schema::getColumnListing('posts');

        if (in_array('team_id', $sourceColumns, true) !== (bool) config('aura.teams')) {
            throw new RuntimeException('The posts schema does not match the configured teams mode.');
        }

        $metaKeys = array_diff($this->resource->inputFieldsSlugs(), $sourceColumns);
        $meta = DB::table('meta')
            ->whereIn('metable_type', $types)
            ->whereIn('metable_id', DB::table('posts')->where('type', $this->resource->getType())->select('id'));

        if ((clone $meta)->where(fn ($query) => $query->whereNull('key')->orWhereNotIn('key', $metaKeys))->exists()
            || $meta->select('metable_id', 'key')->groupBy('metable_id', 'key')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('The resource has unmapped or duplicate meta values. Resolve them before copying records.');
        }
    }

    public function copy(): int
    {
        return DB::transaction(function (): int {
            $this->checkSource();

            $columns = Schema::getColumnListing($this->table);
            $required = ['id', 'user_id', 'created_at', 'updated_at', ...$this->resource->inputFieldsSlugs()];

            if ($missing = array_diff($required, $columns)) {
                throw new RuntimeException("Missing columns in {$this->table}: ".implode(', ', $missing).'.');
            }

            if (in_array('team_id', $columns, true) !== (bool) config('aura.teams')) {
                throw new RuntimeException('The destination does not match the configured teams mode.');
            }

            if (DB::table($this->table)->exists()) {
                throw new RuntimeException("Destination table {$this->table} must be empty.");
            }

            $count = 0;
            $lastId = null;
            $allowed = array_flip($columns);
            $posts = DB::table('posts')->where('type', $this->resource->getType());

            // Bypass model hooks: the resource class loaded during conversion still writes to posts.
            $posts->chunkById(100, function (Collection $posts) use ($allowed, &$count, &$lastId): void {
                $meta = DB::table('meta')
                    ->whereIn('metable_type', [$this->resource::class, $this->resource->getMorphClass()])
                    ->whereIn('metable_id', $posts->pluck('id'))
                    ->get()
                    ->groupBy('metable_id');

                foreach ($posts as $post) {
                    $attributes = (array) $post;
                    $unmapped = array_diff_key($attributes, $allowed, ['type' => true]);
                    $unmapped = array_filter($unmapped, fn ($value): bool => $value !== null);

                    if ($unmapped) {
                        throw new RuntimeException('Unmapped post columns: '.implode(', ', array_keys($unmapped)).'.');
                    }

                    $values = $meta->get($post->id)?->pluck('value', 'key')->all() ?? [];
                    DB::table($this->table)->insert(array_intersect_key($attributes, $allowed) + $values);
                    $lastId = $post->id;
                    $count++;
                }
            });

            // PostgreSQL's sequence is independent of explicit inserts.
            if ($lastId !== null && DB::getDriverName() === 'pgsql') {
                DB::selectOne("SELECT setval(pg_get_serial_sequence(?, 'id'), ?, true)", [DB::getQueryGrammar()->wrapTable($this->table), $lastId]);
            }

            return $count;
        });
    }
}
