<?php

use Aura\Base\Resources\Attachment;

// Sidebar items and dashboard links use the title of the page they open (IVA-1534).

beforeEach(fn () => $this->actingAs(createSuperAdmin()));

test('the sidebar names the attachments page Media library, its page title', function () {
    expect((new Attachment)->navigation()['name'])->toBe('Media library');

    $this->get(route('aura.attachment.index'))->assertSee('Media library');
});

test('the dashboard links the appearance settings as Appearance', function () {
    $this->get(route('aura.dashboard'))
        ->assertSeeHtml('<span class="truncate">Appearance</span>')
        ->assertDontSeeHtml('<span class="truncate">Settings</span>');
});
