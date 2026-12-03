<<<<<<< HEAD
# Nuit de l'Info Engine

A reusable base for the Nuit de l'Info: one core (accounts, roles, content, missions,
gamification, media, translations fr/en/ar, offline) shown through presentation modes
you switch on and off in **Administration > Settings**:

| Mode | What players see | Routes |
|---|---|---|
| Platform | Dashboard, mission catalogue, content pages | `/dashboard`, `/missions`, `/pages/{page}` |
| Story | Branching stories made of chapters, scenes and choices | `/stories` |
| Map | Interactive maps whose locations open missions | `/map` |
| Portal | Articles by category with interactive blocks | `/articles` |

Leaderboard and offline are features with their own switch. All modes share the same
mission engine, progress, XP and badges: a mission answered from a map, a story or the
catalogue counts the same way.

Nothing about a competition theme is built in: the name, logo, colours, texts and every piece
of content come from the admin screens and the database.

## Getting started

```bash
composer install && npm ci
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed   # demo content + 3 accounts
npm run dev                                                    # with: php artisan serve
```

Demo accounts (password `password`): `admin@example.com`, `editor@example.com`, `test@example.com`.

Checks: `php artisan test`, `npm run lint`, `npx tsc --noEmit`, `npm run build`,
`php artisan engine:check`. Deployment: see [DEPLOYMENT.md](DEPLOYMENT.md).

## Competition night playbook

The theme is announced in the evening; the site must be online by morning. Most of the work
is configuration and content, so the code time goes to what is specific to the subject.

**1. Receive the theme (first 30 min).** Read the subject and every partner challenge
completely. List what is imposed (accessibility, eco-design, a game, data, …) and how each
challenge is judged.

**2. Understand the problem.** Write in two sentences who the user is and what they should
learn or do. Decide what a "mission" means for this subject (a question, a task, a place to
visit, a step in a story).

**3. Pick a presentation mode** (Settings > Modes). Rules of thumb:

| The subject is… | Mode |
|---|---|
| A course, a path of exercises, a training tool | Platform |
| A narrative, an investigation, a role-play | Story |
| Places, a territory, a journey, a "world" | Map |
| Information, awareness, news, resources | Portal |

Several can be on at once; turn off what you do not use so the navigation stays short.

**4. Configure identity and content** (Settings > Identity / Theme, Translations).
Name, tagline, logo, colour preset or brand colour (text contrast is adjusted automatically),
fonts. Replace the demo content: run `php artisan migrate:fresh` then `php artisan engine:admin`
for an empty site, and write content in the admin screens. Fill in French first, then the other languages.

**5. Activate modules.** Gamification (XP, levels, badges), leaderboard, offline, offline
missions. Set level thresholds and badge rules that fit the length of the experience.

**6. Implement theme-specific features.** Only now write code, and keep it out of the core:

- *A new kind of mission* (e.g. drag-and-drop, a mini-game): add a class implementing
  `App\Missions\Contracts\Evaluator`, register it under `mission_evaluators` in `config/engine.php`,
  and a player component in `resources/js/components/missions/players/` registered in
  `mission-player.tsx`. XP, badges, attempts, time limits and offline sync come for free.
- *A new kind of content*: a model, a migration, and a class extending `App\Admin\Resource`
  listed under `admin_resources`; the admin list, form, search and media picker are generated.
- *A new page*: a route in `routes/modes/<mode>.php` behind that mode's `mode:` middleware and
  a page in `resources/js/pages/`. Use the shared components (`FormField`, `StatusMessage`,
  `OptionalVisual`) so it stays accessible and translated.

**7. Integrate the challenges.** Map each partner challenge to a concrete feature and keep a
short note of where it is (screens, files) for the jury. Built-in groundwork: WCAG checks
(semantic headings, focus, contrast, skip link, RTL Arabic), light pages (no N+1, scaled
images, cached assets), offline use, security headers and rate limits.

**8. Test and deploy before the deadline.** Deploy a first version early (see DEPLOYMENT.md),
then redeploy often. Before the deadline:

```bash
php artisan test
npm run build
php artisan engine:check
node tests/browser/offline-smoke.mjs https://your-site 9333   # if offline is on
```

Then walk through the site on a phone, in each language and with the keyboard only.

## Project map

| Where | What |
|---|---|
| `config/engine.php` | Languages, default settings, theme presets, evaluators, admin resources |
| `app/Missions` | Mission engine and evaluators |
| `app/Services` | Settings, modes, navigation, gamification, theme, media, translations |
| `app/Admin` | Generic admin resources and fields |
| `routes/modes/*.php` | Routes of each mode |
| `resources/js/pages`, `components` | React pages and shared components |
| `resources/pwa/service-worker.js`, `resources/js/lib/offline` | Offline app |
| `lang/{fr,en,ar}` | Interface texts (editable in Administration > Translations) |
| `tests/Feature` | Server tests; `tests/browser` the offline browser check |
=======
# PHANTOM.exe
>>>>>>> bed67d83e095c00743cdf63a204be1569c3232e1
