<?php

test('the top bar opens and reopens the notifications panel', function () {
    $this->actingAs(createSuperAdmin());

    $bell = '[data-aura-topbar] button:has-text("Notifications")';
    $heading = '[role="dialog"] h1:has-text("Notifications")';

    visit('/admin')
        ->click($bell)
        ->assertVisible($heading)
        ->click('Close panel')
        ->assertMissing($heading)
        ->click($bell)
        ->assertVisible($heading)
        ->assertNoJavaScriptErrors();
});
