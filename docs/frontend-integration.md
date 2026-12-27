# Frontend integration

Aura provides an authenticated admin panel and Eloquent resource classes. Your Laravel application decides which records, related data, and files visitors may see. This guide uses the same query for a Blade page and a read-only JSON API.

## Define a resource

Save the following class as `app/Aura/Resources/BlogPost.php`. Editors choose a publication status in the admin. The public query below matches only the explicit value `published`. Records created with the shared `posts.status` database default of `publish` stay out of this listing.

```php
<?php

namespace App\Aura\Resources;

use Aura\Base\Fields\Image;
use Aura\Base\Fields\Slug;
use Aura\Base\Fields\Status;
use Aura\Base\Fields\Tags;
use Aura\Base\Fields\Text;
use Aura\Base\Fields\Textarea;
use Aura\Base\Fields\Wysiwyg;
use Aura\Base\Resource;
use Aura\Base\Resources\Tag;

class BlogPost extends Resource
{
    public static ?string $slug = 'blog-post';

    public static string $type = 'BlogPost';

    public static function getFields(): array
    {
        return [
            [
                'name' => 'Title',
                'type' => Text::class,
                'slug' => 'title',
                'validation' => 'required|string|max:255',
                'searchable' => true,
            ],
            [
                'name' => 'Slug',
                'type' => Slug::class,
                'slug' => 'slug',
                'based_on' => 'title',
                'disabled' => true,
                'custom' => true,
                'validation' => 'required|string|alpha_dash|max:255',
            ],
            [
                'name' => 'Status',
                'type' => Status::class,
                'slug' => 'status',
                'default' => 'draft',
                'options' => [
                    ['key' => 'draft', 'value' => 'Draft', 'color' => 'bg-gray-100 text-gray-800'],
                    ['key' => 'published', 'value' => 'Published', 'color' => 'bg-green-100 text-green-800'],
                ],
                'validation' => 'required|in:draft,published',
            ],
            [
                'name' => 'Excerpt',
                'type' => Textarea::class,
                'slug' => 'excerpt',
                'searchable' => true,
            ],
            [
                'name' => 'Content',
                'type' => Wysiwyg::class,
                'slug' => 'content',
                'on_index' => false,
            ],
            [
                'name' => 'Featured image',
                'type' => Image::class,
                'slug' => 'featured_image',
                'max_files' => 1,
                'validation' => 'nullable|array|max:1',
            ],
            [
                'name' => 'Categories',
                'type' => Tags::class,
                'slug' => 'categories',
                'resource' => Tag::class,
            ],
        ];
    }

    public function title(): string
    {
        return (string) $this->title;
    }
}
```

## Understand storage

`title`, `slug`, `status`, and `content` are columns on the shared `posts` table. The excerpt and image IDs use `meta`. The `Tags` field links the post to Aura's built-in `Tag` resource through the `post_relations` pivot table.

```php
use App\Aura\Resources\BlogPost;

$post = new BlogPost;

$post->isTableField('status');         // true
$post->isMetaField('featured_image');  // true
```

For [custom tables](/docs/custom-tables), adapt column names to the migration. With `$usesMeta = true`, the original `$fillable` list determines which values use columns. With `$usesMeta = false`, every ordinary input field needs its own column.

## Protect public reads

Aura's team scope adds **no team condition for guests**. A plain `BlogPost::where('status', 'published')` query can return content from every team. Apply the site's team to the query and to each related resource, including attachments. Keep Aura's global scopes in place.

In your application, use middleware to resolve the request host to a published site and reject unknown hosts. With teams enabled, set the trusted integer team ID in `$request->attributes` under `public_team_id`. Never take it from a query parameter or form field.

Save this query as `app/Queries/PublicBlog.php`. Both the index and detail routes will use it. This example considers a tag public when its status is `publish`, the default for a tag created in the shared table. Use your own tag publication rule if it differs.

```php
<?php

namespace App\Queries;

use App\Aura\Resources\BlogPost;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Http\Request;

class PublicBlog
{
    public static function posts(Request $request): Builder
    {
        $teams = config('aura.teams');
        $teamId = $request->attributes->get('public_team_id');

        abort_if($teams && (! is_int($teamId) || $teamId < 1), 404);

        return BlogPost::query()
            ->where('posts.status', 'published')
            ->where('posts.slug', '<>', '')
            ->whereNull('posts.deleted_at')
            ->when($teams, fn (Builder $query) => $query->where('posts.team_id', $teamId))
            ->with([
                'categories' => function (MorphToMany $categories) use ($teams, $teamId): void {
                    $categories->where('posts.status', 'publish')
                        ->whereNull('posts.deleted_at');

                    if ($teams) {
                        $categories->where('posts.team_id', $teamId);
                    }
                },
            ])
            ->latest('posts.created_at')
            ->orderByDesc('posts.id');
    }
}
```

The tag query joins `posts` to `post_relations`, so qualify shared column names such as `posts.slug`. Laravel passes the relationship object to the eager-loading callback. For a `Tags` field this is a `MorphToMany`.

## Query base and meta fields

Use `where()` for physical columns. For values in the meta table, use [Aura's meta scopes](/docs/meta-fields).

```php
use App\Queries\PublicBlog;

$posts = PublicBlog::posts($request)
    ->whereMeta('excerpt', 'like', 'Laravel%')
    ->get();

$post = PublicBlog::posts($request)->findOrFail($id);
```

The `searchIn` builder macro handles both kinds of storage. For a public endpoint, allow only fields you intend to make searchable by visitors. The list of `searchable` fields on the resource describes admin search and may include private fields.

```php
$input = $request->validate(['q' => ['required', 'string', 'max:100']]);
$query = PublicBlog::posts($request);

$matches = $query
    ->searchIn(['title', 'excerpt'], $input['q'], $query->getModel())
    ->paginate(12);
```

## Read resolved field values

```php
$post->title;                  // posts.title
$post->excerpt;                // decoded meta value
$post->fields['excerpt'];      // same value in the computed field map
$post->featured_image;         // attachment IDs, or null if unset
$post->fields['categories'];   // related IDs
$post->categories;             // eager-loaded Tag models
```

The `fields` collection is a convenience for rendering. Return an explicit list of public values in an API response. Display flags and conditional logic do not authorize public access.

`Tags` and `HasMany` fields support eager loading by field slug. A `BelongsTo` field stores a selected ID. It does not define an Eloquent relationship called `author` for a field named `author_id`. Define that relationship in PHP or query the related resource explicitly, including its own publication rules.

## Resolve images and files

An `Image` or `File` field stores attachment IDs. The following example assumes each image in the site's team may be published. Use this code only after fetching the post through `PublicBlog::posts()`. If only some media are public, apply your own media policy before returning a URL.

```php
use Aura\Base\Resources\Attachment;
use Illuminate\Support\Arr;

$attachmentClass = config('aura.resources.attachment', Attachment::class);
$imageId = Arr::first(Arr::wrap($post->featured_image));
$image = null;

if ($imageId) {
    $image = $attachmentClass::query()
        ->when(config('aura.teams'), fn ($query) => $query->where('team_id', $post->team_id))
        ->whereNull('deleted_at')
        ->find($imageId);
}
```

For a list, collect all the IDs and load them with one scoped `whereKey($ids)` query. Index the results with `keyBy('id')` to avoid a query per post.

`$image->path()` returns a URL for the original file. The default `public` disk needs the `public/storage` link. Other disks delegate to the disk's `url()` method. For private media, use a host route that checks access and serves the file or issues a temporary URL.

`$image->thumbnail('md')` normally points to `aura.image`. This route uses the authenticated admin middleware and checks `view` on the attachment. A public site needs its own thumbnail route or a publicly available derivative. See [Media Library](/docs/media-manager#image-processing).

## Build a custom API

Aura does not register a public posts endpoint. In the host application, save this response class as `app/Http/Resources/BlogPostResource.php`:

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BlogPostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'slug' => $this->slug,
            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'categories' => $this->whenLoaded(
                'categories',
                fn () => $this->categories->map(fn ($category) => [
                    'id' => $category->getKey(),
                    'title' => $category->title(),
                ])->values(),
            ),
        ];
    }
}
```

Save the controller as `app/Http/Controllers/Api/BlogPostController.php`. Lookup by ID avoids depending on unique slugs. The shared `posts.slug` column is indexed but allows duplicates.

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\BlogPostResource;
use App\Queries\PublicBlog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BlogPostController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $input = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'between:1,50'],
        ]);

        $query = PublicBlog::posts($request);

        if ($request->filled('q')) {
            $query->searchIn(['title', 'excerpt'], $input['q'], $query->getModel());
        }

        return BlogPostResource::collection($query->paginate($input['per_page'] ?? 12));
    }

    public function show(Request $request, int $id): BlogPostResource
    {
        return new BlogPostResource(PublicBlog::posts($request)->findOrFail($id));
    }
}
```

In the host application's `routes/api.php`, attach the site resolver and request limits to both routes:

```php
use App\Http\Controllers\Api\BlogPostController;
use Illuminate\Support\Facades\Route;

Route::middleware(['resolve.public.site', 'throttle:60,1'])->group(function () {
    Route::get('/blog-posts', [BlogPostController::class, 'index']);
    Route::get('/blog-posts/{id}', [BlogPostController::class, 'show'])->whereNumber('id');
});
```

`resolve.public.site` is the application middleware described above. For an authenticated API, see the [policy-based API example](/docs/api-reference#building-a-host-api).

## Render in Blade

Pass the scoped post and optional image to the view. Blade escapes text by default. The stored WYSIWYG value contains HTML, so run it through Aura's sanitizer before rendering it as markup.

```blade
{{-- resources/views/blog/show.blade.php --}}
<article>
    <h1>{{ $post->title }}</h1>

    @if ($image)
        <img src="{{ $image->path() }}" alt="{{ $image->alt_text ?: $post->title }}">
    @endif

    <p>{{ $post->excerpt }}</p>
    <div>{!! \Aura\Base\Fields\Wysiwyg::sanitize($post->content) !!}</div>

    @foreach ($post->categories as $category)
        <span>{{ $category->title() }}</span>
    @endforeach
</article>
```

## Related documentation

- [Meta fields](/docs/meta-fields) explains meta storage and query scopes.
- [Fields](/docs/fields) lists field classes and their options.
- [Media Library](/docs/media-manager) explains attachments, storage, and thumbnails.
- [Resources](/docs/resources) explains resource definitions and field configuration.
