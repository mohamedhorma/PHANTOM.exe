# CLAUDE.md — Nuit de l'Info Engine

Moteur réutilisable : un **cœur** (comptes, rôles, contenus, missions, XP/badges, médias,
traductions fr/en/ar, hors ligne) affiché par des **modes de présentation** (Platform, Story,
Map, Portal) activés dans Administration > Paramètres. Laravel 12 + Inertia 2 + React 19 +
TypeScript + Tailwind 4 + shadcn/ui. Voir `README.md` (playbook) et `DEPLOYMENT.md`.

## Règles non négociables

1. **Rien du thème de la compétition dans le cœur.** Noms, textes, couleurs, contenus et défis
   viennent de la base (admin) ou des fichiers `lang/`. Jamais de texte du sujet en dur dans
   `app/`, `config/` ou les composants partagés.
2. **Une seule logique métier.** Les modes ne font qu'afficher. Valider une réponse, donner de
   l'XP, débloquer une mission ou un badge passe toujours par `App\Missions\MissionEngine` et
   `App\Services\Gamification`. Ne jamais recalculer XP, progression ou réussite dans un
   contrôleur de mode ou en React.
3. **Pas de sur-ingénierie, pas de dépendance inutile.** Réutiliser ce qui existe (Resource/Field,
   composants `components/`, hooks). Aucun paquet composer/npm sans raison forte.
4. **Tout texte visible est traduit** (fr, en, ar ; l'arabe est en RTL).
5. **Accessible et responsive** : un seul `h1` par page, libellés de formulaires, contraste,
   clavier, mise en page sans débordement de 360 px à l'écran large.
6. **Tests + vérifications verts avant de dire « fini »** (voir « Vérifier »).
7. Ne pas committer sans demande explicite.

## Structure

| Dossier | Rôle |
|---|---|
| `config/engine.php` | Langues, réglages par défaut (nom du site), `default_logo` (logo par défaut, fichier dans `public/images/`), thèmes, **registre des évaluateurs**, **registre des ressources admin** |
| `app/Missions/` | `MissionEngine`, contrat `Contracts/Evaluator`, `Evaluators/*`, `Evaluation` |
| `app/Services/` | `Settings` (réglages en base), `Modes`, `Navigation`, `Gamification`, `Theme`, `MediaLibrary`, `UiTranslations` |
| `app/Admin/` | `Resource` + `Field` : écrans d'admin générés ; `Resources/*` un fichier par type de contenu |
| `app/Models/Concerns/` | `HasTranslations` (champs JSON multilingues), `Publishable`, `HasContentBlocks` |
| `app/Http/Controllers/{Platform,Story,Map,Portal}` | Contrôleurs **minces** par mode |
| `routes/web.php` | Routes communes, missions, admin ; inclut `routes/modes/*.php` |
| `routes/modes/<mode>.php` | Routes d'un mode, toujours derrière `mode:<mode>` |
| `resources/js/pages/` | Pages Inertia (`admin/`, `missions/`, `story/`, `map/`, `portal/`, …) |
| `resources/js/components/` | Composants partagés ; `ui/` = shadcn ; `missions/players/` = un lecteur par type de mission |
| `resources/js/types/{index,engine,admin}.ts` | Types partagés (props globales, modèles) |
| `resources/js/lib/offline/`, `resources/pwa/service-worker.js` | Hors ligne (IndexedDB, file d'envoi, cache) |
| `lang/{fr,en,ar}/ui.php` | Textes de l'interface (modifiables aussi dans Administration > Traductions) |
| `tests/Feature/{Engine,Modules,Admin,…}` | Tests PHPUnit ; `tests/browser/offline-smoke.mjs` test hors ligne réel |

## Conventions

- **Rôles / permissions** : `Admin`, `Editor`, `User`. Gates `manage-content` (admin+éditeur),
  `manage-settings` et `manage-users` (admin). Toute route `admin/*` porte un `can:manage-*` ;
  toute route non publique est dans le groupe `auth`. `PermissionsAndModesTest` échoue sinon.
- **Modes** : `Modes::ALL` + fonctionnalités `gamification`, `leaderboard`, `offline`,
  `offline_missions`. Côté serveur : middleware `mode:<nom>` ; côté React : `usePage().props.modes`.
- **Props partagées Inertia réservées** (ne jamais les réutiliser comme prop de page) :
  `name, identity, modes, navigation, gamification, notifications, auth, locale, dir, locales,
  translations, flash`.
- **Traductions** : React `const { t } = useTrans(); t('section.cle', { nom: valeur })`
  (placeholders `:nom`). PHP `__('ui.section.cle')`. Ajouter chaque clé dans les **trois**
  fichiers `lang/fr|en|ar/ui.php`. Contenus multilingues : attribut listé dans
  `protected array $translatable` du modèle (trait `HasTranslations`).
- **Secrets de mission** : `publicConfig()` d'un évaluateur ne renvoie jamais les réponses.
- **Contrôleurs** : minces ; logique dans un service ; requêtes avec `with()` (pas de N+1) ;
  `throttle` sur les POST joués par les joueurs.
- **React** : composants fonctionnels TypeScript strict, Tailwind + tokens du thème
  (`bg-primary`, `text-muted-foreground`… jamais de couleurs en dur), `FormField` pour les champs,
  `StatusMessage` pour les messages, `OptionalVisual` pour les visuels lourds, `Heading` pour le titre (h1).
- **Style** : Pint (PHP), Prettier + ESLint (TS). Code et commentaires en anglais.

## Recettes (skills) pour ajouter une fonctionnalité

### 1. Nouveau type de mission (ex. glisser-déposer, mini-jeu)
1. `app/Enums/MissionType.php` : ajouter le `case`.
2. `app/Missions/Evaluators/XxxEvaluator.php` implémentant `Contracts\Evaluator` :
   `evaluate()` valide l'entrée (`Validator::make(...)->validate()`) et retourne
   `new Evaluation($passed, $score, $feedback, $payload)` ; `publicConfig()` sans les réponses.
3. L'enregistrer dans `config/engine.php` → `mission_evaluators`.
4. Formulaire de config admin : `configSchemas()` dans `app/Admin/Resources/Missions.php`.
5. `resources/js/types/engine.ts` : ajouter la valeur à `MissionType`.
6. `resources/js/components/missions/players/xxx-player.tsx` (props `PlayerProps`, appeler
   `submit(data)`) et l'enregistrer dans `players` de `mission-player.tsx`.
7. Libellé `missions.types.xxx` dans les 3 `lang/*/ui.php`.
8. Test dans `tests/Feature/Engine/MissionEngineTest.php` (réussite, échec, entrée invalide,
   réponses absentes des props).
→ XP, badges, prérequis, limite de temps et envoi hors ligne fonctionnent sans autre code.

### 2. Nouveau type de contenu administrable
1. Migration (+ index sur les colonnes filtrées/triées) et modèle (`HasTranslations`,
   `Publishable` si publication).
2. `app/Admin/Resources/Xxx.php` étendant `Resource` : `key()`, `model()`, `fields()` (avec
   `Field::text/slug/media/relation/select/repeater…`), `columns()`, `row()`.
3. L'ajouter à `admin_resources` dans `config/engine.php` (liste, formulaire, recherche et menu sont générés).
4. Libellés `admin.resources.xxx` / `admin.fields.*` dans les 3 langues ; test dans `tests/Feature/Admin/ContentAdminTest.php`.

### 3. Nouvelle page ou écran joueur
1. Route dans `routes/modes/<mode>.php` (déjà derrière `auth` et `mode:<mode>`), contrôleur
   mince dans `app/Http/Controllers/<Mode>/`.
2. Page `resources/js/pages/<mode>/xxx.tsx` dans `AppLayout` avec breadcrumbs, `Heading`, textes via `t()`.
3. Entrée de menu si besoin : `ITEMS` de `app/Services/Navigation.php` `[mode, route, clé, icône]`.
4. Test d'accès dans `tests/Feature/Modules/` (mode coupé → 404).

### 4. Nouveau mode de présentation
Ajouter le nom à `Modes::ALL` et à `engine.settings.modes` (config), créer
`routes/modes/<mode>.php` (groupe `mode:<mode>`) inclus dans `routes/web.php`, ses contrôleurs,
pages et entrée `Navigation`. Il **réutilise** missions et progression : il ne fait que présenter.
Compléter `modes()` dans `PermissionsAndModesTest`.

### 5. Nouveau réglage administrable
Valeur par défaut dans `config/engine.php` → `settings.<groupe>`, lecture via
`app(Settings::class)->get('groupe.cle')`, champ dans `pages/admin/settings.tsx`, règles de
validation dans `app/Http/Controllers/Admin/SettingsController.php` (un nouveau groupe doit aussi
être ajouté à sa constante `GROUPS`). Pour exposer un interrupteur au front, passer par `Modes`.

### 6. Fonctionnalité propre au thème de la compétition
Aucun cœur modifié : la construire avec les recettes 1–3 et le contenu en base. Si une donnée
du sujet est indispensable, la mettre dans un seeder dédié (`database/seeders/`), pas dans le code.

## Vérifier (avant de terminer)

PHP local : `/c/laragon/bin/php/php-8.3.31-Win32-vs16-x64/php.exe -d extension=pdo_sqlite -d extension=sqlite3`.

```bash
php vendor/bin/phpunit            # tous les tests
php vendor/bin/pint               # style PHP
npx prettier --write resources/js && npx eslint resources/js
npx tsc --noEmit
npm run build
php artisan engine:check          # prêt à servir
```

Si le hors ligne est touché : `node tests/browser/offline-smoke.mjs <url> <port-devtools>`
(mode d'emploi en tête du fichier). Comptes de démo (mot de passe `password`) :
`admin@example.com`, `editor@example.com`, `test@example.com`.
