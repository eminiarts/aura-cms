<?php

namespace Aura\Base\Livewire;

use Aura\Base\Mail\TeamInvitation;
use Aura\Base\Mail\UserInvitation as UserInvitationMail;
use Aura\Base\Resources\Role;
use Aura\Base\Resources\User;
use Aura\Base\Resources\UserInvitation;
use Aura\Base\Rules\CaseInsensitiveUniqueEmail;
use Aura\Base\Traits\InputFields;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Livewire\Component;

class InviteUser extends Component
{
    use InputFields;

    public $form = [
        'fields' => [
            'email' => '',
            'role' => '',
        ],
    ];

    public static function canInvite(): bool
    {
        if (! config('aura.auth.user_invitations')) {
            return false;
        }

        if (! config('aura.teams')) {
            return Gate::allows('create', app(config('aura.resources.user')));
        }

        $actor = auth()->user();
        $team = $actor instanceof User ? $actor->currentTeam : null;

        return $team && Gate::allows('invite-users', $team);
    }

    public static function getFields(): array
    {
        return [
            [
                'name' => 'Email',
                'type' => 'Aura\\Base\\Fields\\Email',
                'placeholder' => 'email@example.com',
                'validation' => 'required|email',
                'slug' => 'email',
                'style' => [
                    'width' => '50',
                ],
            ],
            [
                'name' => 'Role',
                'type' => 'Aura\\Base\\Fields\\Select',
                'validation' => 'required',
                'slug' => 'role',
                // Offer the merged, shadow-resolved catalog — each slug once,
                // the team's Shadow winning over the Global Role it shadows —
                // the same set the Roles index and the user-form picker show.
                'options' => static::availableRoles()->pluck('name', 'id')->toArray(),
                'style' => [
                    'width' => '50',
                ],
            ],
        ];
    }

    public function getFieldsProperty()
    {
        // Role choices depend on the current actor and must not use static field caches.
        return $this->fieldsForView(collect(static::getFields()));
    }

    public function mount(): void
    {
        $this->authorizeInvitation();
    }

    public function render()
    {
        $this->authorizeInvitation();

        return view('aura::livewire.user.invite-user');
    }

    public function rules(): array
    {
        $this->authorizeInvitation();

        $emailRules = ['bail', 'required', 'string', 'email', 'max:255'];

        if (! config('aura.teams')) {
            $emailRules[] = new CaseInsensitiveUniqueEmail;
        }

        $emailRules[] = function (string $attribute, string $value, Closure $fail): void {
            if (config('aura.teams')) {
                $team = auth()->user()->currentTeam;

                if ($team->users()->whereEmailMatches($value)->exists()) {
                    $fail(__('User already exists.'));

                    return;
                }

                $pending = $team->teamInvitations();
            } else {
                // Only team invitations can be resent or revoked after expiry.
                $pending = UserInvitation::where('created_at', '>=', now()->subDays((int) config('aura.auth.invitation_expiry', 7)));
            }

            if ($pending->whereHas('meta', fn (Builder $query) => $query
                ->where('key', 'email')
                ->whereRaw('lower(value) = ?', [mb_strtolower($value)]))->exists()) {
                $fail(__('User already invited.'));
            }
        };

        return [
            'form.fields.email' => $emailRules,
            'form.fields.role' => ['bail', 'required', 'integer', Rule::in(static::availableRoles()->pluck('id')->all())],
        ];
    }

    public function save(): void
    {
        $this->authorizeInvitation();

        $fields = $this->validate()['form']['fields'];

        if (config('aura.teams')) {
            $invitation = auth()->user()->currentTeam->teamInvitations()->create($fields);
            Mail::to($invitation->email)->send(new TeamInvitation($invitation));
        } else {
            $invitation = UserInvitation::create($fields);
            Mail::to($invitation->email)->send(new UserInvitationMail($invitation));
        }

        $this->notify('Invitation sent successfully.');

        $this->dispatch('closeModal');
        $this->dispatch('refreshTable');
    }

    protected function authorizeInvitation(): void
    {
        abort_unless(config('aura.auth.user_invitations'), 404);
        abort_unless(static::canInvite(), 403);
    }

    protected static function availableRoles(): Builder
    {
        $actor = auth()->user();

        if ($actor && ! $actor instanceof User) {
            $actor = app(config('aura.resources.user'))->find($actor->getAuthIdentifier());
        }

        // The picker and submitted role must use the same shadow-resolved catalog.
        $canGrantAdmin = $actor?->isSuperAdmin() || (config('aura.teams') && $actor?->isAuraGlobalAdmin());

        return Role::shadowResolvedForCurrentTeam()
            ->when(! $canGrantAdmin, fn (Builder $query) => $query->where('super_admin', false));
    }

    protected function validationAttributes(): array
    {
        return [
            'form.fields.email' => 'email',
            'form.fields.role' => 'role',
        ];
    }
}
