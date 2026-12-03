<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_locale_is_french_and_left_to_right(): void
    {
        $this->get('/')
            ->assertSee('lang="fr" dir="ltr"', false)
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'fr')
                ->where('dir', 'ltr')
                ->where('translations.nav.dashboard', 'Tableau de bord')
            );
    }

    public function test_switching_to_arabic_renders_right_to_left(): void
    {
        $this->post(route('locale.update'), ['locale' => 'ar'])->assertRedirect();

        $this->get('/')
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'ar')
                ->where('dir', 'rtl')
                ->where('translations.nav.dashboard', 'لوحة التحكم')
            );
    }

    public function test_unsupported_locale_is_rejected(): void
    {
        $this->post(route('locale.update'), ['locale' => 'de'])->assertSessionHasErrors('locale');

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('locale', 'fr'));
    }
}
