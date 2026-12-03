<?php

namespace Tests\Feature\Engine;

use App\Models\Article;
use App\Support\HtmlSanitizer;
use App\Support\Localized;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ContentSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_sanitizer_keeps_formatting_and_removes_anything_executable(): void
    {
        $this->assertSame('<p><strong>Gras</strong> et <em>italique</em></p>', HtmlSanitizer::clean('<p style="color:red"><strong>Gras</strong> et <em>italique</em></p>'));
        $this->assertSame('<p>ok</p>', HtmlSanitizer::clean('<p>ok<script>alert(1)</script></p><style>p{}</style>'));
        $this->assertSame('<p>texte</p>', HtmlSanitizer::clean('<p onmouseover="x()"><font>texte</font></p>'));
        $this->assertSame('', HtmlSanitizer::clean('<iframe src="https://evil.test"></iframe><svg onload="x()"></svg>'));
        $this->assertSame('<a>x</a>', HtmlSanitizer::clean('<a href="java&#9;script:alert(1)">x</a>'));
        $this->assertSame('<a>x</a>', HtmlSanitizer::clean('<a href="//evil.test">x</a>'));
        $this->assertSame('<a href="/pages/rules">x</a>', HtmlSanitizer::clean('<a href="/pages/rules">x</a>'));
        $this->assertSame('<a href="https://example.org" rel="noopener noreferrer" target="_blank">x</a>', HtmlSanitizer::clean('<a href="https://example.org">x</a>'));
        $this->assertSame('<p>مرحبا é</p>', HtmlSanitizer::clean('<p>مرحبا é</p>'));
        $this->assertSame('', HtmlSanitizer::clean(null));
    }

    public function test_locale_maps_are_resolved_anywhere_in_a_structure(): void
    {
        app()->setLocale('ar');

        $resolved = Localized::resolve([
            'title' => ['fr' => 'Bonjour', 'ar' => 'مرحبا'],
            'items' => [['label' => ['fr' => 'Un'], 'value' => 1]],
            'ids' => ['fr', 'en'],                // a list, not a translation
            'flags' => ['fr' => true],            // not text, left alone
        ]);

        $this->assertSame('مرحبا', $resolved['title']);
        $this->assertSame('Un', $resolved['items'][0]['label']);
        $this->assertSame(['fr', 'en'], $resolved['ids']);
        $this->assertSame(['fr' => true], $resolved['flags']);
    }

    public function test_translations_are_stored_as_readable_utf8(): void
    {
        Article::factory()->create(['slug' => 'utf', 'title' => ['fr' => 'Éa', 'ar' => 'عربي']]);

        $this->assertSame('{"fr":"Éa","ar":"عربي"}', DB::table('articles')->where('slug', 'utf')->value('title'));
    }
}
