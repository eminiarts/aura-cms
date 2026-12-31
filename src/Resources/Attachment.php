<?php

namespace Aura\Base\Resources;

use Aura\Base\Jobs\GenerateImageThumbnail;
use Aura\Base\Livewire\Table\Table;
use Aura\Base\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Attachment extends Resource
{
    use DispatchesJobs;

    /**
     * Quick-filter media types: filter key => label.
     * 'document' means everything that is not image, video, or audio.
     */
    public const MEDIA_TYPES = [
        'image' => 'Images',
        'video' => 'Video',
        'audio' => 'Audio',
        'document' => 'Documents',
    ];

    public array $actions = [
        'deleteAttachment' => [
            'label' => 'Delete',
            'icon-view' => 'aura::components.actions.trash',
            'class' => 'hover:text-red-700 text-red-500 font-bold',
            'confirm' => true,
            'confirm-title' => 'Delete Post?',
            'confirm-content' => 'Are you sure you want to delete this post?',
            'confirm-button' => 'Delete',
            'confirm-button-class' => 'ml-3 bg-red-600 hover:bg-red-700',
            'ability' => 'delete',
        ],
    ];

    public array $bulkActions = [
        'deleteSelected' => [
            'label' => 'Delete',
            'method' => 'collection',
            'ability' => 'delete',
        ],
    ];

    public static $contextMenu = false;

    public static ?string $name = 'Media';

    public static ?string $slug = 'attachment';

    public static ?int $sort = 2;

    public static string $type = 'Attachment';

    protected static ?string $group = 'Aura';

    // Files show their own thumbnail in the media views.
    public function avatarShape(): ?string
    {
        return null;
    }

    public function defaultPerPage()
    {
        return 25;
    }

    public function defaultTableView()
    {
        return 'grid';
    }

    public function deleteAttachment()
    {
        Gate::authorize('delete', $this);

        parent::delete();

        return redirect()->route('aura.attachment.index');
    }

    public function deleteSelected($ids)
    {
        $ids = array_values(array_filter((array) $ids, fn ($id) => $id !== null && $id !== ''));

        foreach (self::query()->whereKey($ids)->get() as $attachment) {
            Gate::authorize('delete', $attachment);
            $attachment->delete();
        }
    }

    public function filePath($size = null)
    {
        // Base storage directory
        $basePath = storage_path('app/public');

        if ($size) {
            $relativePath = Str::after($this->url, config('aura.media.path', 'media').'/');

            return $basePath.'/'.$size.'/'.$relativePath;
        }

        return $basePath.'/'.$this->url;
    }

    public static function getFields(): array
    {
        return [
            [
                'name' => 'Attachment',
                'type' => 'Aura\\Base\\Fields\\Panel',
                'slug' => 'panel1',
                'style' => [
                    'width' => '50',
                ],
            ],
            [
                'name' => 'Preview',
                'type' => 'Aura\\Base\\Fields\\Embed',
                'validation' => '',
                // The list shows the thumbnail in the Name cell (attachment/list), not as a column.
                'on_index' => false,
                'slug' => 'embed',
                'style' => [
                    'width' => '100',
                ],
                'display_view' => 'aura::components.fields.embed-index',
            ],
            [
                'name' => 'Details',
                'type' => 'Aura\\Base\\Fields\\Panel',
                'slug' => 'panel2',
                'style' => [
                    'width' => '50',
                ],
            ],
            [
                'name' => 'Name',
                'type' => 'Aura\\Base\\Fields\\Text',
                'validation' => 'required',
                'on_index' => true,
                'searchable' => true,
                'slug' => 'name',
                'style' => [
                    'width' => '100',
                ],
            ],
            [
                'name' => 'Alt Text',
                'type' => 'Aura\\Base\\Fields\\Text',
                'validation' => '',
                'on_index' => false,
                'slug' => 'alt_text',
                'instructions' => 'Describes the file for screen readers and search engines.',
                'style' => [
                    'width' => '100',
                ],
            ],
            [
                'name' => 'Url',
                'type' => 'Aura\\Base\\Fields\\Text',
                'searchable' => true,
                'on_index' => false,
                'on_forms' => false,
                'slug' => 'url',
                'style' => [
                    'width' => '100',
                ],
            ],
            [
                'name' => 'Url',
                'type' => 'Aura\\Base\\Fields\\ViewValue',
                'searchable' => true,
                'validation' => 'required',
                'on_index' => false,
                'slug' => 'url',
                'style' => [
                    'width' => '100',
                ],
            ],
            // [
            //     'name' => 'Tags',
            //     'type' => 'Aura\\Base\\Fields\\Tags',
            //     'resource' => 'Aura\\Base\\Resources\\Tag',
            //     'validation' => '',
            //     'slug' => 'tags',
            //     'style' => [
            //         'width' => '100',
            //     ],
            // ],
            [
                'name' => 'Thumbnail',
                'type' => 'Aura\\Base\\Fields\\ViewValue',
                'validation' => '',
                'on_index' => false,
                'slug' => 'thumbnail_url',
                'style' => [
                    'width' => '100',
                ],
            ],

            [
                'name' => 'Type',
                'type' => 'Aura\\Base\\Fields\\ViewValue',
                'validation' => 'required',
                'searchable' => true,
                'on_index' => true,
                'slug' => 'mime_type',
                'style' => [
                    'width' => '33',
                ],
                'display_view' => 'aura::attachment.mime_type',
            ],
            [
                'name' => 'Size',
                'type' => 'Aura\\Base\\Fields\\Number',
                'validation' => 'required',
                'on_index' => true,
                'slug' => 'size',
                'style' => [
                    'width' => '33',
                ],
                'display_view' => 'aura::attachment.size',
            ],
            [
                'name' => 'Width',
                'type' => 'Aura\\Base\\Fields\\ViewValue',
                'validation' => '',
                'on_index' => false,
                'slug' => 'width',
                'style' => [
                    'width' => '33',
                ],
            ],
            [
                'name' => 'Height',
                'type' => 'Aura\\Base\\Fields\\ViewValue',
                'validation' => '',
                'on_index' => false,
                'slug' => 'height',
                'style' => [
                    'width' => '33',
                ],
            ],
            // [
            //     'name' => 'Created at',
            //     'slug' => 'created_at',
            //     'type' => 'Aura\\Base\\Fields\\Date',
            //     'validation' => '',
            //     'enable_time' => true,
            //     'conditional_logic' => [],
            //     'wrapper' => '',
            //     'on_index' => true,
            //     'on_forms' => true,
            //     'on_view' => true,
            //     'style' => [
            //         'width' => '50',
            //     ],
            // ],
            // [
            //     'name' => 'Updated at',
            //     'slug' => 'updated_at',
            //     'type' => 'Aura\\Base\\Fields\\Date',
            //     'validation' => '',
            //     'conditional_logic' => [],
            //     'wrapper' => '',
            //     'enable_time' => true,
            //     'on_index' => true,
            //     'on_forms' => true,
            //     'on_view' => true,
            //     'style' => [
            //         'width' => '50',
            //     ],
            // ],
        ];
    }

    public function getIcon()
    {
        return view('aura::components.icon.attachment')->render();
    }

    public function getReadableFilesizeAttribute()
    {
        $bytes = $this->size;

        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];

        for ($i = 0; $bytes >= 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        // B and KB rounded to whole numbers, larger units to two decimals: the formatter of the
        // media library plugin too, so a file shows one size in list, grid and details.
        return round($bytes, $i <= 1 ? 0 : 2).' '.$units[$i];
    }

    public function getReadableMimeTypeAttribute()
    {
        $mimeTypeToReadable = [
            'image/jpeg' => 'JPEG',
            'image/png' => 'PNG',
            'application/pdf' => 'PDF',
            'application/docx' => 'DOCX',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'DOCX',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'XLSX',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'PPTX',
            'application/vnd.ms-excel' => 'XLS',
            'application/vnd.ms-powerpoint' => 'PPT',
            'application/vnd.ms-word' => 'DOC',
            'video/quicktime' => 'MOV',
            'video/mp4' => 'MP4',
            'video/x-msvideo' => 'AVI',
            'video/x-ms-wmv' => 'WMV',
            'audio/mpeg' => 'MP3',
            'audio/mp3' => 'MP3',
            'audio/x-mpeg' => 'MP3',
            'audio/x-mp3' => 'MP3',
            'audio/mpeg3' => 'MP3',
            'audio/x-mpeg3' => 'MP3',
            'audio/mpg' => 'MP3',
            'audio/x-mpg' => 'MP3',
            'audio/x-mpegaudio' => 'MP3',
        ];

        return $mimeTypeToReadable[$this->mime_type] ?? $this->mime_type;
    }

    public static function getWidgets(): array
    {
        return [];
    }

    /**
     * Apply the table's quick filters (media type, upload month).
     */
    public function indexQuery(Builder $query, ?Table $table = null): Builder
    {
        $filters = $table?->quickFilters ?? [];

        $type = $filters['type'] ?? null;

        if ($type !== null && array_key_exists($type, self::MEDIA_TYPES)) {
            if ($this->isMetaField('mime_type')) {
                $query->whereHas('meta', function (Builder $meta) use ($type): void {
                    $meta->where('key', 'mime_type');

                    if ($type === 'document') {
                        $meta->where(function (Builder $value): void {
                            foreach (['image/%', 'video/%', 'audio/%'] as $prefix) {
                                $value->where('value', 'not like', $prefix);
                            }
                        });
                    } else {
                        $meta->where('value', 'like', $type.'/%');
                    }
                });
            } else {
                $mimeTypeColumn = $this->qualifyColumn('mime_type');

                if ($type === 'document') {
                    $query->where(function (Builder $value) use ($mimeTypeColumn): void {
                        foreach (['image/%', 'video/%', 'audio/%'] as $prefix) {
                            $value->where($mimeTypeColumn, 'not like', $prefix);
                        }
                    });
                } else {
                    $query->where($mimeTypeColumn, 'like', $type.'/%');
                }
            }
        }

        $month = $filters['month'] ?? null;

        if (is_string($month) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay();

            $query->whereBetween($this->getTable().'.created_at', [$start, $start->copy()->endOfMonth()]);
        }

        return $query;
    }

    public function isImage()
    {
        return Str::startsWith($this->mime_type, 'image/');
    }

    /** The sidebar uses the title of the page it opens. Beside a media library plugin page that is "Files". */
    public function navigation()
    {
        return [
            ...parent::navigation(),
            'name' => Route::has('aura.media-library.index') ? __('Files') : __('Media library'),
        ];
    }

    public function path($size = null)
    {
        $disk = config('aura.media.disk', 'public');
        $mediaPath = config('aura.media.path', 'media');

        if ($size) {
            $url = Str::after($this->url, $mediaPath.'/');

            $assetPath = 'storage/'.$size.'/'.$url;

            if (file_exists(public_path($assetPath))) {
                return asset($assetPath);
            }
        }

        // The default public disk is served through the `public/storage`
        // symlink, so preserve the existing asset() URLs. Any other configured
        // disk resolves its own public URL.
        $url = $this->url;

        if ($disk === 'public') {
            return asset('storage/'.$url);
        }

        return Storage::disk($disk)->url($url);
    }

    public function tableComponentView()
    {
        return 'aura::attachment.table';
    }

    public function tableGridView()
    {
        return 'aura::attachment.grid';
    }

    public function tableRowView()
    {
        return 'aura::attachment.row';
    }

    public function tableView()
    {
        return 'aura::attachment.list';
    }

    /**
     * Get the thumbnail URL for the attachment
     *
     * @param  string|null  $size  The size identifier (xs, sm, md, lg)
     * @return string The URL to the thumbnail
     */
    public function thumbnail(?string $size = 'sm'): string
    {
        if (! $this->isImage()) {
            return $this->path(); // Return original path for non-images
        }

        // Get configured dimensions from config
        $configuredDimensions = config('aura.media.dimensions', []);

        // Find the requested size in the config
        $dimension = collect($configuredDimensions)
            ->firstWhere('name', $size);

        if (! $dimension) {
            // Fallback to original if size not found
            return $this->path();
        }

        // Generate the image URL using the named route
        return route('aura.image', [
            'path' => $this->url,
            'width' => $dimension['width'],
            'height' => $dimension['height'] ?? null,
        ]);
    }

    public function thumbnail_path()
    {
        $disk = config('aura.media.disk', 'public');
        $thumbnailUrl = $this->thumbnail_url;

        if ($disk === 'public') {
            return asset('storage/'.$thumbnailUrl);
        }

        return Storage::disk($disk)->url($thumbnailUrl);
    }

    /** Files are known by their name, in search as in the media library. */
    public function title()
    {
        // Not $this->name: the class has a static property of that name.
        return $this->__get('name') ?: parent::title();
    }

    /**
     * Distinct upload months ('YYYY-MM', newest first) for the date quick filter.
     *
     * @return array<int, string>
     */
    public static function uploadMonths(): array
    {
        $expression = match (static::query()->getModel()->getConnection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', created_at)",
            'mysql', 'mariadb' => "DATE_FORMAT(created_at, '%Y-%m')",
            'pgsql' => "to_char(created_at, 'YYYY-MM')",
            default => null,
        };

        if ($expression === null) {
            return [];
        }

        return static::query()
            ->whereNotNull('created_at')
            ->selectRaw("{$expression} as month")
            ->distinct()
            ->orderByDesc('month')
            ->pluck('month')
            ->all();
    }

    protected static function booted()
    {
        parent::booted();

        // when model saved and status is "eingang" and doctor_id is set, change status to "erstellt"
        // static::creating(function ($model) {
        //     if (! $model->team_id) {
        //         $model->team_id = 1;
        //     }
        // });

        static::saved(function (Attachment $attachment) {
            // Check if the attachment has a file

            // Dispatch the GenerateThumbnail job
            if ($attachment->isImage()) {
                GenerateImageThumbnail::dispatch($attachment);
            }
        });
    }
}
