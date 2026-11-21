# Quincaillerie : Phase 1, connexion et gestion des rôles (backend Laravel)

Version 1.0, 18/11/2026. Base : MCD Phase 1 v1.0 et cahier des charges v2.0.

Ce document contient le code à copier dans le projet Laravel, dans l'ordre indiqué.

---

## 0. Prérequis

- Laravel 11 ou 12 (structure `bootstrap/app.php`)
- PHP 8.2 ou plus
- Base de données MySQL ou PostgreSQL

```bash
composer require laravel/sanctum
php artisan install:api
```

`install:api` crée la migration `personal_access_tokens` et le fichier `routes/api.php`.

Dans `.env` :

```env
ADMIN_EMAIL=admin@quincaillerie.local
ADMIN_PASSWORD=ChangeMe-2026!
```

---

## 1. Arborescence des fichiers

```
database/
  migrations/
    2026_11_18_000001_create_roles_table.php
    2026_11_18_000002_create_permissions_table.php
    2026_11_18_000003_create_role_permission_table.php
    2026_11_18_000004_create_agences_table.php
    2026_11_18_000005_create_users_table.php        (remplace la migration users par défaut)
  seeders/
    DatabaseSeeder.php
    PermissionSeeder.php
    RoleSeeder.php
    RolePermissionSeeder.php
    AgenceSeeder.php
    AdminSeeder.php
app/
  Models/
    Role.php
    Permission.php
    Agence.php
    User.php
  Models/Concerns/
    FiltreParAgence.php
  Http/
    Middleware/
      CheckPermission.php
      EnsureCompteActif.php
    Controllers/Api/
      AuthController.php
      UtilisateurController.php
    Requests/
      LoginRequest.php
      StoreUtilisateurRequest.php
      UpdateUtilisateurRequest.php
    Resources/
      UserResource.php
routes/
  api.php
bootstrap/
  app.php
tests/Feature/
  AuthTest.php
  UtilisateurTest.php
```

Supprimer la migration `0001_01_01_000000_create_users_table.php` générée par défaut : la table `users` est recréée dans la migration 000005, après les tables `roles` et `agences` dont elle dépend.

---

## 2. Migrations

### 2.1 `create_roles_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();      // ADMIN, CAISSIER, MAGASINIER
            $table->string('libelle');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
```

### 2.2 `create_permissions_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();      // ex. utilisateurs.gerer
            $table->string('libelle');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
```

### 2.3 `create_role_permission_table.php`

Table pivot. Les droits viennent uniquement du rôle (R2, section 4 du MCD).

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_permission', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permission');
    }
};
```

### 2.4 `create_agences_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agences', function (Blueprint $table) {
            $table->id();
            $table->string('nom')->unique();
            $table->string('adresse')->nullable();
            $table->string('telephone', 30)->nullable();
            $table->boolean('actif')->default(true);   // R8 : jamais supprimée
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agences');
    }
};
```

### 2.5 `create_users_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('email')->unique();
            $table->string('password');
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();   // R2 : rôle obligatoire
            $table->foreignId('agence_id')->nullable()->constrained('agences')->nullOnDelete();
            $table->boolean('actif')->default(true);                                  // R1 / R8
            $table->timestamp('derniere_connexion')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
```

---

## 3. Seeders

### 3.1 `PermissionSeeder.php`

Les 12 permissions de la matrice du MCD, section 4.

```php
<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['auth.connexion',          'Se connecter, se déconnecter, voir son profil'],
            ['utilisateurs.gerer',      'Créer, modifier, désactiver les comptes employés'],
            ['agences.gerer',           'Créer et modifier les agences'],
            ['categories.gerer',        'Créer et modifier les catégories'],
            ['produits.consulter',      'Voir le catalogue et les prix'],
            ['produits.gerer',          'Créer, modifier, désactiver un produit'],
            ['stock.consulter',         'Voir les quantités et les alertes de stock bas'],
            ['stock.mouvement',         'Enregistrer des entrées et des sorties de stock'],
            ['ventes.creer',            'Enregistrer une vente au comptant'],
            ['ventes.consulter',        'Lister et voir les ventes'],
            ['tableau_de_bord.global',  'Indicateurs de toutes les agences'],
            ['tableau_de_bord.agence',  'Indicateurs de son agence'],
        ];

        foreach ($permissions as [$code, $libelle]) {
            Permission::updateOrCreate(
                ['code' => $code],
                ['libelle' => $libelle]
            );
        }
    }
}
```

### 3.2 `RoleSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [Role::ADMIN,      'Administrateur (patron ou gérant)', 'Accès à toutes les agences'],
            [Role::CAISSIER,   'Caissier',                          'Ventes et consultation, limité à son agence'],
            [Role::MAGASINIER, 'Magasinier',                        'Stock, limité à son agence'],
        ];

        foreach ($roles as [$code, $libelle, $description]) {
            Role::updateOrCreate(
                ['code' => $code],
                ['libelle' => $libelle, 'description' => $description]
            );
        }
    }
}
```

### 3.3 `RolePermissionSeeder.php`

Matrice de droits. Le point « tableau_de_bord.agence » pour le magasinier est marqué « à confirmer » dans le MCD ; il est attribué ici, à retirer si le client refuse.

```php
<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $matrice = [
            'auth.connexion'          => [Role::ADMIN, Role::CAISSIER, Role::MAGASINIER],
            'utilisateurs.gerer'      => [Role::ADMIN],
            'agences.gerer'           => [Role::ADMIN],
            'categories.gerer'        => [Role::ADMIN],
            'produits.consulter'      => [Role::ADMIN, Role::CAISSIER, Role::MAGASINIER],
            'produits.gerer'          => [Role::ADMIN],
            'stock.consulter'         => [Role::ADMIN, Role::CAISSIER, Role::MAGASINIER],
            'stock.mouvement'         => [Role::ADMIN, Role::MAGASINIER],
            'ventes.creer'            => [Role::ADMIN, Role::CAISSIER],
            'ventes.consulter'        => [Role::ADMIN, Role::CAISSIER],
            'tableau_de_bord.global'  => [Role::ADMIN],
            'tableau_de_bord.agence'  => [Role::ADMIN, Role::CAISSIER, Role::MAGASINIER],
        ];

        foreach ($matrice as $codePermission => $codesRoles) {
            $permission = Permission::where('code', $codePermission)->firstOrFail();
            $roleIds = Role::whereIn('code', $codesRoles)->pluck('id');

            // sync : la matrice fait foi à chaque exécution du seeder
            $permission->roles()->sync($roleIds);
        }
    }
}
```

### 3.4 `AgenceSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\Agence;
use Illuminate\Database\Seeder;

class AgenceSeeder extends Seeder
{
    public function run(): void
    {
        Agence::updateOrCreate(
            ['nom' => 'Agence principale'],
            ['adresse' => 'Cotonou', 'actif' => true]
        );
    }
}
```

### 3.5 `AdminSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@quincaillerie.local')],
            [
                'nom'      => 'Administrateur',
                'password' => env('ADMIN_PASSWORD', 'password'), // haché par le cast "hashed"
                'role_id'  => Role::where('code', Role::ADMIN)->value('id'),
                'agence_id'=> null,                               // l'admin n'est rattaché à aucune agence
                'actif'    => true,
            ]
        );
    }
}
```

### 3.6 `DatabaseSeeder.php`

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            RolePermissionSeeder::class,
            AgenceSeeder::class,
            AdminSeeder::class,
        ]);
    }
}
```

Commande : `php artisan migrate:fresh --seed`

---

## 4. Modèles

### 4.1 `Role.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const ADMIN      = 'ADMIN';
    public const CAISSIER   = 'CAISSIER';
    public const MAGASINIER = 'MAGASINIER';

    protected $fillable = ['code', 'libelle', 'description'];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
```

### 4.2 `Permission.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    protected $fillable = ['code', 'libelle', 'description'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_permission');
    }
}
```

### 4.3 `Agence.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agence extends Model
{
    protected $fillable = ['nom', 'adresse', 'telephone', 'actif'];

    protected function casts(): array
    {
        return ['actif' => 'boolean'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('actif', true);
    }
}
```

### 4.4 `Models/Concerns/FiltreParAgence.php`

Trait réutilisable pour les futurs modèles de Phase 1 (stock, ventes). Applique R3 côté serveur.

```php
<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait FiltreParAgence
{
    /**
     * Limite la requête à l'agence de l'utilisateur.
     * L'administrateur (sans agence) voit tout.
     */
    public function scopeDansPerimetre(Builder $query, User $user): Builder
    {
        if ($user->estAdmin()) {
            return $query;
        }

        // Un caissier ou un magasinier sans agence ne voit rien.
        return $query->where($this->getTable() . '.agence_id', $user->agence_id ?? 0);
    }
}
```

### 4.5 `User.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'nom',
        'email',
        'password',
        'role_id',
        'agence_id',
        'actif',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password'           => 'hashed',
            'actif'              => 'boolean',
            'derniere_connexion' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function agence(): BelongsTo
    {
        return $this->belongsTo(Agence::class);
    }

    public function estAdmin(): bool
    {
        $this->loadMissing('role');

        return $this->role->code === Role::ADMIN;
    }

    /**
     * Vérifie si le rôle de l'utilisateur possède la permission.
     */
    public function hasPermission(string $code): bool
    {
        return in_array($code, $this->permissionCodes(), true);
    }

    /**
     * Liste des codes de permissions (chargée une fois par requête).
     */
    public function permissionCodes(): array
    {
        $this->loadMissing('role.permissions');

        return $this->role->permissions->pluck('code')->values()->all();
    }

    public function scopeActif(Builder $query): Builder
    {
        return $query->where('actif', true);
    }
}
```

---

## 5. Middlewares

### 5.1 `EnsureCompteActif.php`

Bloque un token existant si le compte a été désactivé après la connexion (R1).

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompteActif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->actif) {
            $user?->currentAccessToken()?->delete();

            return response()->json(['message' => 'Compte désactivé.'], 403);
        }

        return $next($request);
    }
}
```

### 5.2 `CheckPermission.php`

Usage dans les routes : `->middleware('permission:utilisateurs.gerer')`.

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (! $request->user()?->hasPermission($permission)) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        return $next($request);
    }
}
```

### 5.3 `bootstrap/app.php`

```php
<?php

use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\EnsureCompteActif;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'permission'   => CheckPermission::class,
            'compte.actif' => EnsureCompteActif::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
```

---

## 6. Requests (validation)

### 6.1 `LoginRequest.php`

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }
}
```

### 6.2 `StoreUtilisateurRequest.php`

```php
<?php

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreUtilisateurRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Le contrôle d'accès est fait par le middleware permission:utilisateurs.gerer
        return true;
    }

    public function rules(): array
    {
        return [
            'nom'       => ['required', 'string', 'max:150'],
            'email'     => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'  => ['required', 'string', 'min:8'],
            'role_id'   => ['required', 'integer', 'exists:roles,id'],
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
            'actif'     => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $role = Role::find($this->input('role_id'));

            // Caissier et magasinier doivent être rattachés à une agence (MCD, association Affecter)
            if ($role && $role->code !== Role::ADMIN && ! $this->filled('agence_id')) {
                $validator->errors()->add('agence_id', 'Une agence est requise pour ce rôle.');
            }
        });
    }
}
```

### 6.3 `UpdateUtilisateurRequest.php`

```php
<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUtilisateurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var User $utilisateur */
        $utilisateur = $this->route('utilisateur');

        return [
            'nom'       => ['sometimes', 'string', 'max:150'],
            'email'     => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($utilisateur->id)],
            'password'  => ['sometimes', 'nullable', 'string', 'min:8'],
            'role_id'   => ['sometimes', 'integer', 'exists:roles,id'],
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            /** @var User $utilisateur */
            $utilisateur = $this->route('utilisateur');

            $roleId = $this->input('role_id', $utilisateur->role_id);
            $role   = Role::find($roleId);

            if ($role && $role->code !== Role::ADMIN && ! $this->filled('agence_id') && ! $utilisateur->agence_id) {
                $validator->errors()->add('agence_id', 'Une agence est requise pour ce rôle.');
            }
        });
    }
}
```

---

## 7. Resource

### 7.1 `UserResource.php`

Le mot de passe et le token ne sont jamais renvoyés.

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'nom'                => $this->nom,
            'email'              => $this->email,
            'actif'              => $this->actif,
            'derniere_connexion' => $this->derniere_connexion?->toISOString(),
            'role'               => $this->whenLoaded('role', fn () => [
                'id'      => $this->role->id,
                'code'    => $this->role->code,
                'libelle' => $this->role->libelle,
            ]),
            'agence'             => $this->whenLoaded('agence', fn () => $this->agence
                ? ['id' => $this->agence->id, 'nom' => $this->agence->nom]
                : null),
        ];
    }
}
```

---

## 8. Contrôleurs

### 8.1 `AuthController.php`

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Identifiants incorrects.'],
            ]);
        }

        // R1 : compte désactivé refusé même si le mot de passe est correct
        if (! $user->actif) {
            return response()->json(['message' => 'Compte désactivé.'], 403);
        }

        $user->forceFill(['derniere_connexion' => now()])->save();

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'token'       => $token,
            'user'        => new UserResource($user->load(['role', 'agence'])),
            'permissions' => $user->permissionCodes(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        // Révoque uniquement le token courant
        $request->user()->currentAccessToken()->delete();

        return response()->json(null, 204);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['role', 'agence']);

        return response()->json([
            'user'        => new UserResource($user),
            'permissions' => $user->permissionCodes(),
        ]);
    }
}
```

### 8.2 `UtilisateurController.php`

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUtilisateurRequest;
use App\Http\Requests\UpdateUtilisateurRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class UtilisateurController extends Controller
{
    /**
     * GET /api/utilisateurs?agence_id=&role=&page=
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $utilisateurs = User::query()
            ->with(['role', 'agence'])
            ->when($request->filled('agence_id'), fn ($q) => $q->where('agence_id', $request->integer('agence_id')))
            ->when($request->filled('role'), fn ($q) => $q->whereHas('role', fn ($r) => $r->where('code', $request->string('role'))))
            ->orderBy('nom')
            ->paginate(20);

        return UserResource::collection($utilisateurs);
    }

    /**
     * POST /api/utilisateurs
     */
    public function store(StoreUtilisateurRequest $request): JsonResponse
    {
        $utilisateur = User::create($request->validated());

        return (new UserResource($utilisateur->load(['role', 'agence'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /api/utilisateurs/{utilisateur}
     */
    public function show(User $utilisateur): UserResource
    {
        return new UserResource($utilisateur->load(['role', 'agence']));
    }

    /**
     * PUT /api/utilisateurs/{utilisateur}
     */
    public function update(UpdateUtilisateurRequest $request, User $utilisateur): UserResource
    {
        $data = $request->validated();

        // Mot de passe vide = inchangé
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $utilisateur->update($data);

        // Un changement de rôle ou de droits prend effet immédiatement
        return new UserResource($utilisateur->fresh()->load(['role', 'agence']));
    }

    /**
     * PATCH /api/utilisateurs/{utilisateur}/activation
     * Body : { "actif": true|false }
     * R8 : désactivation logique, jamais de suppression.
     */
    public function activation(Request $request, User $utilisateur): UserResource|JsonResponse
    {
        $validated = $request->validate(['actif' => ['required', 'boolean']]);

        if ($utilisateur->is($request->user())) {
            return response()->json(['message' => 'Vous ne pouvez pas modifier votre propre activation.'], 422);
        }

        // Garde-fou : toujours au moins un administrateur actif
        if (! $validated['actif'] && $utilisateur->estAdmin() && $this->nombreAdminsActifs() <= 1) {
            return response()->json(['message' => 'Impossible : il doit rester au moins un administrateur actif.'], 422);
        }

        $utilisateur->update(['actif' => $validated['actif']]);

        if (! $utilisateur->actif) {
            // Révoque toutes les sessions en cours
            $utilisateur->tokens()->delete();
        }

        return new UserResource($utilisateur->load(['role', 'agence']));
    }

    private function nombreAdminsActifs(): int
    {
        return User::actif()
            ->whereHas('role', fn ($q) => $q->where('code', Role::ADMIN))
            ->count();
    }
}
```

---

## 9. Routes

### 9.1 `routes/api.php`

```php
<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UtilisateurController;
use Illuminate\Support\Facades\Route;

// Public
Route::post('/auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');                 // 5 tentatives par minute

// Authentifié et compte actif
Route::middleware(['auth:sanctum', 'compte.actif'])->group(function () {

    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Gestion des utilisateurs : réservé à utilisateurs.gerer (ADMIN)
    Route::middleware('permission:utilisateurs.gerer')
        ->prefix('utilisateurs')
        ->group(function () {
            Route::get('/', [UtilisateurController::class, 'index']);
            Route::post('/', [UtilisateurController::class, 'store']);
            Route::get('/{utilisateur}', [UtilisateurController::class, 'show']);
            Route::put('/{utilisateur}', [UtilisateurController::class, 'update']);
            Route::patch('/{utilisateur}/activation', [UtilisateurController::class, 'activation']);
        });
});
```

Résumé des endpoints :

| Méthode | URL | Permission | Rôle attendu | Rôle |
|---|---|---|---|---|
| POST | `/api/auth/login` | aucune (throttle) | public | Connexion, renvoie token et permissions |
| POST | `/api/auth/logout` | auth.connexion | tous | Révoque le token courant |
| GET | `/api/auth/me` | auth.connexion | tous | Profil et permissions |
| GET | `/api/utilisateurs` | utilisateurs.gerer | ADMIN | Liste paginée, filtres `agence_id`, `role` |
| POST | `/api/utilisateurs` | utilisateurs.gerer | ADMIN | Création d'un compte |
| GET | `/api/utilisateurs/{id}` | utilisateurs.gerer | ADMIN | Détail |
| PUT | `/api/utilisateurs/{id}` | utilisateurs.gerer | ADMIN | Modification |
| PATCH | `/api/utilisateurs/{id}/activation` | utilisateurs.gerer | ADMIN | Activer ou désactiver |

---

## 10. Tests

### 10.1 `tests/Feature/AuthTest.php`

```php
<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function creerUtilisateur(string $role, array $attrs = []): User
    {
        return User::create(array_merge([
            'nom'       => 'Test',
            'email'     => uniqid() . '@test.com',
            'password'  => 'password123',
            'role_id'   => Role::where('code', $role)->value('id'),
            'agence_id' => Agence::first()->id,
            'actif'     => true,
        ], $attrs));
    }

    public function test_connexion_reussie_renvoie_token_et_permissions(): void
    {
        $user = $this->creerUtilisateur(Role::CAISSIER, ['email' => 'caisse@test.com']);

        $response = $this->postJson('/api/auth/login', [
            'email'    => 'caisse@test.com',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['token', 'user', 'permissions'])
            ->assertJsonMissing(['password']);

        $this->assertContains('ventes.creer', $response->json('permissions'));
        $this->assertNotContains('utilisateurs.gerer', $response->json('permissions'));
        $this->assertNotNull($user->fresh()->derniere_connexion);
    }

    public function test_mauvais_mot_de_passe_renvoie_422(): void
    {
        $this->creerUtilisateur(Role::CAISSIER, ['email' => 'caisse@test.com']);

        $this->postJson('/api/auth/login', [
            'email'    => 'caisse@test.com',
            'password' => 'mauvais',
        ])->assertStatus(422);
    }

    public function test_compte_desactive_ne_peut_pas_se_connecter(): void
    {
        $this->creerUtilisateur(Role::CAISSIER, [
            'email' => 'inactif@test.com',
            'actif' => false,
        ]);

        $this->postJson('/api/auth/login', [
            'email'    => 'inactif@test.com',
            'password' => 'password123',
        ])->assertStatus(403);
    }

    public function test_logout_revoque_le_token(): void
    {
        $this->creerUtilisateur(Role::CAISSIER, ['email' => 'caisse@test.com']);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'caisse@test.com', 'password' => 'password123',
        ])->json('token');

        $this->withToken($token)->postJson('/api/auth/logout')->assertNoContent();

        // Le token ne fonctionne plus (le guard Sanctum le refuse)
        app('auth')->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_desactivation_bloque_un_token_existant(): void
    {
        $user = $this->creerUtilisateur(Role::CAISSIER, ['email' => 'caisse@test.com']);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'caisse@test.com', 'password' => 'password123',
        ])->json('token');

        $user->update(['actif' => false]);

        app('auth')->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertForbidden();
    }
}
```

### 10.2 `tests/Feature/UtilisateurTest.php`

```php
<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UtilisateurTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function tokenPour(string $role): string
    {
        $email = strtolower($role) . '-' . uniqid() . '@test.com';

        User::create([
            'nom'       => $role,
            'email'     => $email,
            'password'  => 'password123',
            'role_id'   => Role::where('code', $role)->value('id'),
            'agence_id' => $role === Role::ADMIN ? null : Agence::first()->id,
            'actif'     => true,
        ]);

        return $this->postJson('/api/auth/login', [
            'email' => $email, 'password' => 'password123',
        ])->json('token');
    }

    public function test_caissier_ne_peut_pas_lister_les_utilisateurs(): void
    {
        $this->withToken($this->tokenPour(Role::CAISSIER))
            ->getJson('/api/utilisateurs')
            ->assertForbidden();
    }

    public function test_magasinier_ne_peut_pas_creer_un_utilisateur(): void
    {
        $this->withToken($this->tokenPour(Role::MAGASINIER))
            ->postJson('/api/utilisateurs', [])
            ->assertForbidden();
    }

    public function test_admin_cree_un_caissier_rattache_a_une_agence(): void
    {
        $response = $this->withToken($this->tokenPour(Role::ADMIN))
            ->postJson('/api/utilisateurs', [
                'nom'       => 'Koffi Caisse',
                'email'     => 'koffi@test.com',
                'password'  => 'motdepasse1',
                'role_id'   => Role::where('code', Role::CAISSIER)->value('id'),
                'agence_id' => Agence::first()->id,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.role.code', Role::CAISSIER)
            ->assertJsonMissing(['password']);

        $this->assertDatabaseHas('users', ['email' => 'koffi@test.com']);
    }

    public function test_caissier_sans_agence_est_refuse(): void
    {
        $this->withToken($this->tokenPour(Role::ADMIN))
            ->postJson('/api/utilisateurs', [
                'nom'      => 'Sans agence',
                'email'    => 'sans@test.com',
                'password' => 'motdepasse1',
                'role_id'  => Role::where('code', Role::CAISSIER)->value('id'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['agence_id']);
    }

    public function test_admin_ne_peut_pas_se_desactiver_lui_meme(): void
    {
        $token = $this->tokenPour(Role::ADMIN);
        $moi   = User::where('email', 'like', 'admin-%')->first();

        $this->withToken($token)
            ->patchJson("/api/utilisateurs/{$moi->id}/activation", ['actif' => false])
            ->assertUnprocessable();
    }

    public function test_desactivation_revoque_les_sessions_de_l_utilisateur(): void
    {
        $tokenAdmin = $this->tokenPour(Role::ADMIN);

        $caissier = User::create([
            'nom'       => 'Caissier test',
            'email'     => 'caissier-off@test.com',
            'password'  => 'password123',
            'role_id'   => Role::where('code', Role::CAISSIER)->value('id'),
            'agence_id' => Agence::first()->id,
            'actif'     => true,
        ]);

        $tokenCaissier = $this->postJson('/api/auth/login', [
            'email' => 'caissier-off@test.com', 'password' => 'password123',
        ])->json('token');

        $this->withToken($tokenAdmin)
            ->patchJson("/api/utilisateurs/{$caissier->id}/activation", ['actif' => false])
            ->assertOk()
            ->assertJsonPath('data.actif', false);

        app('auth')->forgetGuards();
        $this->withToken($tokenCaissier)->getJson('/api/auth/me')->assertUnauthorized();
    }
}
```

---

## 11. Vérification avec Postman

Ordre recommandé : exécuter les requêtes dans cet ordre. Toujours envoyer `Accept: application/json`.

| # | Requête | Corps | Attendu |
|---|---|---|---|
| 1 | POST `/api/auth/login` (admin) | email et mot de passe de l'admin | 200, token, permissions complètes |
| 2 | POST `/api/auth/login` (mauvais mot de passe) | mot de passe faux | 422 |
| 3 | GET `/api/auth/me` avec Bearer token | aucun | 200, profil |
| 4 | GET `/api/auth/me` sans token | aucun | 401 |
| 5 | POST `/api/utilisateurs` avec token admin | nom, email, password, role_id, agence_id | 201 |
| 6 | POST `/api/utilisateurs` sans agence pour CAISSIER | sans agence_id | 422 sur agence_id |
| 7 | POST `/api/utilisateurs` avec token caissier | corps valide | 403 |
| 8 | GET `/api/utilisateurs?role=CAISSIER` | aucun | 200, liste filtrée |
| 9 | PATCH `/api/utilisateurs/{id}/activation` `{"actif": false}` | | 200 ; le token de cet utilisateur donne ensuite 401 ou 403 |
| 10 | PATCH sur son propre id | `{"actif": false}` | 422 |
| 11 | POST `/api/auth/logout` | aucun | 204 |

Les réponses de Laravel en erreur (401, 403, 422) sont au format JSON uniquement si l'en-tête `Accept: application/json` est envoyé.

---

## 12. Points ouverts (à valider avec le client)

Tirés de la section 6 du MCD :

- Le magasinier doit-il voir le tableau de bord de son agence ? La permission `tableau_de_bord.agence` lui est attribuée ici ; à retirer dans `RolePermissionSeeder` si le client refuse.
- Le magasinier peut-il créer ou modifier des produits ? Non dans cette version (`produits.gerer` réservé à ADMIN).
- Le prix en gros doit-il être inférieur ou égal au prix détail ? Non concerné par ce bloc (produits, phase 1 suivante).
- Qui peut annuler une vente et avec quel motif ? Non concerné par ce bloc.

Sujets techniques hors périmètre de ce document :

- Réinitialisation du mot de passe (à ajouter en phase 2 si nécessaire).
- Politique de mot de passe renforcée (actuellement : 8 caractères minimum).
- Expiration des tokens Sanctum (configurable via `expiration` dans `config/sanctum.php`).
- CORS pour le front Vue.js (`config/cors.php`, route `api/*`).

---

## 13. Ordre d'exécution

1. Installer Sanctum et supprimer la migration users par défaut.
2. Créer les 5 migrations, puis les modèles.
3. Créer les seeders, puis `php artisan migrate:fresh --seed`.
4. Ajouter les middlewares, `bootstrap/app.php`, les Requests, la Resource et les contrôleurs.
5. Renseigner `routes/api.php`.
6. Tester avec Postman (section 11), puis `php artisan test`.
