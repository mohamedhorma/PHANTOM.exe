<?php

namespace Database\Seeders;

use App\Enums\Difficulty;
use App\Enums\MissionType;
use App\Enums\PublicationStatus;
use App\Models\Article;
use App\Models\Badge;
use App\Models\Category;
use App\Models\Character;
use App\Models\Mission;
use App\Models\Page;
use App\Models\Story;
use App\Models\WorldMap;
use App\Services\Settings;
use Illuminate\Database\Seeder;

/**
 * Theme-neutral sample content so every presentation mode has something to
 * show. Replace it with the competition content once the subject is known.
 */
class EngineDemoSeeder extends Seeder
{
    public function run(): void
    {
        $guides = Category::query()->create([
            'slug' => 'guides',
            'name' => ['fr' => 'Guides', 'en' => 'Guides', 'ar' => 'أدلة'],
        ]);

        $about = Page::query()->create([
            'slug' => 'about',
            'title' => ['fr' => 'À propos', 'en' => 'About', 'ar' => 'حول'],
            'excerpt' => ['fr' => 'Présentation du projet.', 'en' => 'About this project.', 'ar' => 'نبذة عن المشروع.'],
            'status' => PublicationStatus::Published,
            'published_at' => now(),
        ]);
        $about->blocks()->create([
            'type' => 'rich_text',
            'sort' => 1,
            'data' => ['html' => [
                'fr' => '<p>Ce contenu sera remplacé par celui du sujet.</p>',
                'en' => '<p>This content will be replaced by the competition subject.</p>',
                'ar' => '<p>سيتم استبدال هذا المحتوى بموضوع المسابقة.</p>',
            ]],
        ]);

        $article = Article::query()->create([
            'slug' => 'getting-started',
            'title' => ['fr' => 'Bien démarrer', 'en' => 'Getting started', 'ar' => 'البداية'],
            'excerpt' => ['fr' => 'Comment fonctionnent les missions.', 'en' => 'How missions work.', 'ar' => 'كيف تعمل المهام.'],
            'category_id' => $guides->id,
            'status' => PublicationStatus::Published,
            'published_at' => now(),
        ]);
        $article->blocks()->create([
            'type' => 'callout',
            'sort' => 1,
            'data' => ['tone' => 'info', 'text' => [
                'fr' => 'Terminez une mission pour gagner de l’XP.',
                'en' => 'Complete a mission to earn XP.',
                'ar' => 'أكمل مهمة لكسب نقاط الخبرة.',
            ]],
        ]);

        $reading = Mission::query()->create([
            'slug' => 'read-the-guide',
            'title' => ['fr' => 'Lire le guide', 'en' => 'Read the guide', 'ar' => 'اقرأ الدليل'],
            'description' => ['fr' => 'Découvrez le fonctionnement.', 'en' => 'Learn how it works.', 'ar' => 'تعرّف على طريقة العمل.'],
            'type' => MissionType::Reading,
            'difficulty' => Difficulty::Easy,
            'xp_reward' => 50,
            'config' => ['article' => 'getting-started'],
            'status' => PublicationStatus::Published,
            'published_at' => now(),
            'sort' => 1,
        ]);

        $quiz = Mission::query()->create([
            'slug' => 'first-quiz',
            'title' => ['fr' => 'Premier quiz', 'en' => 'First quiz', 'ar' => 'الاختبار الأول'],
            'type' => MissionType::Quiz,
            'difficulty' => Difficulty::Medium,
            'xp_reward' => 100,
            'time_limit_seconds' => 300,
            'config' => [
                'pass_percent' => 50,
                'show_corrections' => true,
                'questions' => [
                    [
                        'id' => 'q1',
                        'prompt' => ['fr' => 'Combien de langues sont proposées ?', 'en' => 'How many languages are offered?', 'ar' => 'كم عدد اللغات المتاحة؟'],
                        'options' => [['id' => 'a', 'label' => ['fr' => '2', 'en' => '2', 'ar' => '2']], ['id' => 'b', 'label' => ['fr' => '3', 'en' => '3', 'ar' => '3']]],
                        'answer' => 'b',
                    ],
                    [
                        'id' => 'q2',
                        'prompt' => ['fr' => 'Quelles langues s’écrivent de gauche à droite ?', 'en' => 'Which languages are written left to right?', 'ar' => 'أي اللغات تُكتب من اليسار إلى اليمين؟'],
                        'options' => [
                            ['id' => 'fr', 'label' => ['fr' => 'Français', 'en' => 'French', 'ar' => 'الفرنسية']],
                            ['id' => 'en', 'label' => ['fr' => 'Anglais', 'en' => 'English', 'ar' => 'الإنجليزية']],
                            ['id' => 'ar', 'label' => ['fr' => 'Arabe', 'en' => 'Arabic', 'ar' => 'العربية']],
                        ],
                        'answer' => ['fr', 'en'],
                    ],
                ],
            ],
            'status' => PublicationStatus::Published,
            'published_at' => now(),
            'sort' => 2,
        ]);
        $quiz->dependencies()->attach($reading);

        $puzzle = Mission::query()->create([
            'slug' => 'riddle',
            'title' => ['fr' => 'Énigme', 'en' => 'Riddle', 'ar' => 'لغز'],
            'instructions' => [
                'fr' => 'Je suis la nuit où l’on code jusqu’au matin. Qui suis-je ?',
                'en' => 'I am the night spent coding until morning. What am I?',
                'ar' => 'أنا الليلة التي نبرمج فيها حتى الصباح. من أنا؟',
            ],
            'type' => MissionType::Puzzle,
            'difficulty' => Difficulty::Hard,
            'xp_reward' => 150,
            'config' => ['answers' => ['Nuit de l’Info', "Nuit de l'Info", 'nuit de linfo'], 'hint' => ['fr' => 'C’est le nom de la compétition.', 'en' => 'It is the name of the competition.', 'ar' => 'إنه اسم المسابقة.']],
            'status' => PublicationStatus::Published,
            'published_at' => now(),
            'sort' => 3,
        ]);
        $puzzle->dependencies()->attach($quiz);

        Badge::query()->create([
            'slug' => 'first-steps',
            'name' => ['fr' => 'Premiers pas', 'en' => 'First steps', 'ar' => 'الخطوات الأولى'],
            'description' => ['fr' => 'Terminer une mission.', 'en' => 'Complete one mission.', 'ar' => 'أكمل مهمة واحدة.'],
            'icon' => 'footprints',
            'criteria' => ['type' => 'missions_completed', 'min' => 1],
        ]);

        Badge::query()->create([
            'slug' => 'riddle-solver',
            'name' => ['fr' => 'Déchiffreur', 'en' => 'Riddle solver', 'ar' => 'حلّال الألغاز'],
            'icon' => 'puzzle',
            'criteria' => ['type' => 'mission', 'slug' => 'riddle'],
        ]);

        Badge::query()->create([
            'slug' => 'storyteller',
            'name' => ['fr' => 'Conteur', 'en' => 'Storyteller', 'ar' => 'راوي القصص'],
            'icon' => 'book-open',
            'criteria' => ['type' => 'story', 'slug' => 'first-night'],
        ]);

        $this->portal($guides);
        $this->story($quiz);
        $this->map($reading, $quiz, $puzzle);

        // Demo only: show every module. The config default keeps only the platform on.
        app(Settings::class)->put('modes', ['platform' => true, 'story' => true, 'map' => true, 'portal' => true]);
    }

    private function portal(Category $guides): void
    {
        $news = Category::query()->create(['slug' => 'news', 'name' => ['fr' => 'Actualités', 'en' => 'News', 'ar' => 'أخبار'], 'sort' => 1]);

        $figures = Article::query()->create([
            'slug' => 'key-figures',
            'title' => ['fr' => 'Les chiffres clés', 'en' => 'Key figures', 'ar' => 'أرقام رئيسية'],
            'excerpt' => ['fr' => 'Statistiques, graphique et chronologie d’exemple.', 'en' => 'Sample statistics, chart and timeline.', 'ar' => 'إحصاءات ورسم بياني وخط زمني كمثال.'],
            'category_id' => $news->id,
            'status' => PublicationStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $figures->blocks()->createMany([
            ['type' => 'rich_text', 'sort' => 1, 'data' => ['html' => [
                'fr' => '<p>Les blocs de contenu permettent de composer une page <strong>sans écrire de code</strong>.</p>',
                'en' => '<p>Content blocks let you compose a page <strong>without writing code</strong>.</p>',
                'ar' => '<p>تتيح كتل المحتوى إنشاء صفحة <strong>دون كتابة أي شيفرة</strong>.</p>',
            ]]],
            ['type' => 'stats', 'sort' => 2, 'data' => ['items' => [
                ['label' => ['fr' => 'Participants', 'en' => 'Participants', 'ar' => 'المشاركون'], 'value' => '1 200'],
                ['label' => ['fr' => 'Défis', 'en' => 'Challenges', 'ar' => 'التحديات'], 'value' => '35'],
                ['label' => ['fr' => 'Heures', 'en' => 'Hours', 'ar' => 'ساعات'], 'value' => '14', 'hint' => ['fr' => 'Du coucher au lever du soleil', 'en' => 'From sunset to sunrise', 'ar' => 'من الغروب إلى الشروق']],
            ]]],
            ['type' => 'chart', 'sort' => 3, 'data' => [
                'title' => ['fr' => 'Équipes par région', 'en' => 'Teams per region', 'ar' => 'الفرق حسب المنطقة'],
                'items' => [
                    ['label' => ['fr' => 'Nord', 'en' => 'North', 'ar' => 'الشمال'], 'value' => 42],
                    ['label' => ['fr' => 'Centre', 'en' => 'Centre', 'ar' => 'الوسط'], 'value' => 31],
                    ['label' => ['fr' => 'Sud', 'en' => 'South', 'ar' => 'الجنوب'], 'value' => 18],
                ],
            ]],
            ['type' => 'timeline', 'sort' => 4, 'data' => ['items' => [
                ['date' => '16:30', 'title' => ['fr' => 'Annonce du sujet', 'en' => 'Subject announced', 'ar' => 'الإعلان عن الموضوع']],
                ['date' => '00:00', 'title' => ['fr' => 'Mi-parcours', 'en' => 'Halfway', 'ar' => 'منتصف الطريق'], 'text' => ['fr' => 'Point d’étape des équipes.', 'en' => 'Teams check in.', 'ar' => 'نقطة متابعة للفرق.']],
                ['date' => '08:00', 'title' => ['fr' => 'Rendu final', 'en' => 'Final submission', 'ar' => 'التسليم النهائي']],
            ]]],
        ]);

        $faq = Article::query()->create([
            'slug' => 'faq',
            'title' => ['fr' => 'Questions fréquentes', 'en' => 'Frequently asked questions', 'ar' => 'الأسئلة الشائعة'],
            'excerpt' => ['fr' => 'Les réponses aux questions courantes.', 'en' => 'Answers to common questions.', 'ar' => 'إجابات عن الأسئلة الشائعة.'],
            'category_id' => $guides->id,
            'status' => PublicationStatus::Published,
            'published_at' => now()->subDays(2),
        ]);

        $faq->blocks()->create(['type' => 'quote', 'sort' => 1, 'data' => [
            'text' => ['fr' => 'Une nuit pour coder, une équipe pour réussir.', 'en' => 'One night to code, one team to succeed.', 'ar' => 'ليلة للبرمجة، وفريق للنجاح.'],
            'author' => 'Nuit de l’Info',
        ]]);
    }

    private function story(Mission $gate): void
    {
        Character::query()->create(['slug' => 'guide', 'name' => ['fr' => 'Léa', 'en' => 'Lea', 'ar' => 'ليا'], 'color' => '#7c3aed']);
        Character::query()->create(['slug' => 'robot', 'name' => ['fr' => 'Bip', 'en' => 'Beep', 'ar' => 'بيب'], 'color' => '#0891b2']);

        $story = Story::query()->create([
            'slug' => 'first-night',
            'title' => ['fr' => 'La première nuit', 'en' => 'The first night', 'ar' => 'الليلة الأولى'],
            'description' => ['fr' => 'Une courte histoire à embranchements pour découvrir le mode Histoire.', 'en' => 'A short branching story to discover story mode.', 'ar' => 'قصة قصيرة متفرعة لاكتشاف وضع القصة.'],
            'start_scene' => 'intro',
            'xp_reward' => 80,
            'status' => PublicationStatus::Published,
            'published_at' => now(),
        ]);

        $arrival = $story->chapters()->create(['title' => ['fr' => 'L’arrivée', 'en' => 'Arrival', 'ar' => 'الوصول'], 'sort' => 1]);
        $challenge = $story->chapters()->create(['title' => ['fr' => 'Le défi', 'en' => 'The challenge', 'ar' => 'التحدي'], 'sort' => 2]);

        $line = fn (?string $character, string $fr, string $en, string $ar) => ['character' => $character, 'text' => ['fr' => $fr, 'en' => $en, 'ar' => $ar]];
        $choice = fn (string $id, ?array $label, string $to) => ['id' => $id, 'label' => $label, 'to' => $to];

        $story->scenes()->createMany([
            [
                'key' => 'intro', 'chapter_id' => $arrival->id, 'sort' => 1, 'transition' => 'fade',
                'title' => ['fr' => 'Le hall', 'en' => 'The hall', 'ar' => 'القاعة'],
                'lines' => [
                    $line(null, 'Il est 16 h 30. Le sujet vient d’être annoncé.', 'It is 4:30 pm. The subject has just been announced.', 'الساعة الرابعة والنصف. تم الإعلان عن الموضوع للتو.'),
                    $line('guide', 'Bienvenue ! Par où veux-tu commencer ?', 'Welcome! Where do you want to start?', 'مرحبًا! من أين تريد أن تبدأ؟'),
                ],
                'choices' => [
                    $choice('explore', ['fr' => 'Explorer les lieux', 'en' => 'Look around', 'ar' => 'استكشاف المكان'], 'workshop'),
                    $choice('challenge', ['fr' => 'Aller droit au défi', 'en' => 'Go straight to the challenge', 'ar' => 'الذهاب مباشرة إلى التحدي'], 'challenge'),
                ],
            ],
            [
                'key' => 'workshop', 'chapter_id' => $arrival->id, 'sort' => 2, 'transition' => 'slide',
                'title' => ['fr' => 'L’atelier', 'en' => 'The workshop', 'ar' => 'الورشة'],
                'lines' => [
                    $line('robot', 'Bip ! Je compile les idées de toutes les équipes.', 'Beep! I am compiling every team’s ideas.', 'بيب! أنا أجمع أفكار كل الفرق.'),
                    $line('guide', 'Bip t’aidera si tu réussis le défi.', 'Beep will help you if you pass the challenge.', 'سيساعدك بيب إذا نجحت في التحدي.'),
                ],
                'choices' => [$choice('next', null, 'challenge')],
            ],
            [
                'key' => 'challenge', 'chapter_id' => $challenge->id, 'sort' => 3, 'transition' => 'zoom', 'mission_id' => $gate->id,
                'title' => ['fr' => 'Le défi', 'en' => 'The challenge', 'ar' => 'التحدي'],
                'lines' => [
                    $line('guide', 'Pour continuer, réussis ce quiz.', 'To continue, pass this quiz.', 'للمتابعة، اجتز هذا الاختبار.'),
                ],
                'choices' => [
                    $choice('team', ['fr' => 'Partager la solution avec Bip', 'en' => 'Share the solution with Beep', 'ar' => 'مشاركة الحل مع بيب'], 'ending-team'),
                    $choice('solo', ['fr' => 'Garder la solution pour toi', 'en' => 'Keep the solution to yourself', 'ar' => 'الاحتفاظ بالحل لنفسك'], 'ending-solo'),
                ],
            ],
            [
                'key' => 'ending-team', 'chapter_id' => $challenge->id, 'sort' => 4, 'is_ending' => true,
                'title' => ['fr' => 'Ensemble', 'en' => 'Together', 'ar' => 'معًا'],
                'lines' => [$line('robot', 'Merci ! Ensemble, on ira plus loin.', 'Thank you! Together we will go further.', 'شكرًا! معًا سنذهب أبعد.')],
            ],
            [
                'key' => 'ending-solo', 'chapter_id' => $challenge->id, 'sort' => 5, 'is_ending' => true,
                'title' => ['fr' => 'En solo', 'en' => 'Alone', 'ar' => 'وحيدًا'],
                'lines' => [$line(null, 'Tu termines seul, au lever du soleil.', 'You finish alone, at sunrise.', 'تنهي وحدك عند شروق الشمس.')],
            ],
        ]);
    }

    private function map(Mission $reading, Mission $quiz, Mission $puzzle): void
    {
        $map = WorldMap::query()->create([
            'slug' => 'campus',
            'title' => ['fr' => 'Le campus', 'en' => 'The campus', 'ar' => 'الحرم'],
            'description' => ['fr' => 'Chaque lieu cache une mission.', 'en' => 'Every place hides a mission.', 'ar' => 'كل مكان يخفي مهمة.'],
            'width' => 1600,
            'height' => 1000,
            'status' => PublicationStatus::Published,
            'published_at' => now(),
        ]);

        $map->locations()->createMany([
            ['slug' => 'entrance', 'sort' => 1, 'x' => 12, 'y' => 78, 'icon' => 'flag',
                'name' => ['fr' => 'Entrée', 'en' => 'Entrance', 'ar' => 'المدخل'],
                'description' => ['fr' => 'Le point de départ de l’exploration.', 'en' => 'Where the exploration begins.', 'ar' => 'نقطة انطلاق الاستكشاف.']],
            ['slug' => 'library', 'sort' => 2, 'x' => 28, 'y' => 35, 'icon' => 'book-open', 'mission_id' => $reading->id,
                'zone' => [[18, 22], [38, 22], [38, 48], [18, 48]],
                'name' => ['fr' => 'Bibliothèque', 'en' => 'Library', 'ar' => 'المكتبة'],
                'description' => ['fr' => 'Commencez par vous documenter.', 'en' => 'Start by reading up.', 'ar' => 'ابدأ بالقراءة.']],
            ['slug' => 'arena', 'sort' => 3, 'x' => 60, 'y' => 30, 'icon' => 'trophy', 'mission_id' => $quiz->id,
                'zone' => [[50, 15], [70, 15], [74, 40], [52, 45]],
                'name' => ['fr' => 'Arène', 'en' => 'Arena', 'ar' => 'الساحة'],
                'description' => ['fr' => 'Le quiz se joue ici.', 'en' => 'The quiz takes place here.', 'ar' => 'يقام الاختبار هنا.']],
            ['slug' => 'tower', 'sort' => 4, 'x' => 82, 'y' => 66, 'icon' => 'landmark', 'mission_id' => $puzzle->id,
                'name' => ['fr' => 'Tour de l’énigme', 'en' => 'Riddle tower', 'ar' => 'برج اللغز'],
                'description' => ['fr' => 'Une énigme attend au sommet.', 'en' => 'A riddle waits at the top.', 'ar' => 'لغز ينتظر في القمة.']],
            ['slug' => 'garden', 'sort' => 5, 'x' => 48, 'y' => 76, 'icon' => 'compass',
                'name' => ['fr' => 'Jardin', 'en' => 'Garden', 'ar' => 'الحديقة'],
                'description' => ['fr' => 'Un lieu pour souffler entre deux défis.', 'en' => 'A place to breathe between challenges.', 'ar' => 'مكان للاستراحة بين تحديين.']],
        ]);
    }
}
