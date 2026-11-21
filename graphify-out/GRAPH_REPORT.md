# Graph Report - Quicallerie-backend-  (2026-11-21)

## Corpus Check
- 39 files · ~12,705 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 6 file(s) not represented in the graph (top: (none) 2, .example 1, .phar 1)

## Summary
- 282 nodes · 487 edges · 16 communities (10 shown, 6 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS · INFERRED: 2 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `893f6265`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Installer
- UtilisateurController.php
- composer.json
- Illuminate\Database\Schema\Blueprint
- Role
- UtilisateurTest
- StoreUtilisateurRequest
- User
- composer-setup.php
- app.php
- config

## God Nodes (most connected - your core abstractions)
1. `User` - 23 edges
2. `Installer` - 23 edges
3. `Role` - 12 edges
4. `UserResource` - 11 edges
5. `process()` - 11 edges
6. `UtilisateurTest` - 11 edges
7. `out()` - 10 edges
8. `AuthTest` - 10 edges
9. `UtilisateurController` - 9 edges
10. `HttpClient` - 9 edges

## Surprising Connections (you probably didn't know these)
- `AuthController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Api/AuthController.php → app/Http/Controllers/Controller.php
- `UtilisateurController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Api/UtilisateurController.php → app/Http/Controllers/Controller.php
- `AuthTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/AuthTest.php → tests/TestCase.php
- `UtilisateurTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/UtilisateurTest.php → tests/TestCase.php

## Import Cycles
- None detected.

## Communities (16 total, 6 thin omitted)

### Community 0 - "Installer"
Cohesion: 0.11
Nodes (5): ErrorHandler, HttpClient, Installer, NoProxyPattern, validateCaFile()

### Community 1 - "UtilisateurController.php"
Cohesion: 0.10
Nodes (4): AuthController, UtilisateurController, Controller, UserResource

### Community 2 - "composer.json"
Cohesion: 0.06
Nodes (32): autoload, autoload-dev, psr-4, psr-4, description, keywords, license, minimum-stability (+24 more)

### Community 3 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.10
Nodes (8): {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}()

### Community 4 - "Role"
Cohesion: 0.11
Nodes (8): Agence, Permission, Role, AdminSeeder, AgenceSeeder, PermissionSeeder, RolePermissionSeeder, RoleSeeder

### Community 5 - "UtilisateurTest"
Cohesion: 0.13
Nodes (4): DatabaseSeeder, AuthTest, UtilisateurTest, TestCase

### Community 6 - "StoreUtilisateurRequest"
Cohesion: 0.15
Nodes (5): LoginRequest, {closure#1}(), StoreUtilisateurRequest, {closure#1}(), UpdateUtilisateurRequest

### Community 8 - "composer-setup.php"
Cohesion: 0.24
Nodes (16): checkParams(), checkPlatform(), displayHelp(), getHomeDir(), getIniMessage(), getOptValue(), getPlatformIssues(), getUserDir() (+8 more)

### Community 9 - "app.php"
Cohesion: 0.23
Nodes (4): CheckPermission, EnsureCompteActif, {closure#1}(), {closure#2}()

### Community 10 - "config"
Cohesion: 0.25
Nodes (8): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, policy.advisories.block, preferred-install, sort-packages

## Knowledge Gaps
- **6 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `UtilisateurController.php`, `Role`, `UtilisateurTest`, `StoreUtilisateurRequest`?**
  _High betweenness centrality (0.107) - this node is a cross-community bridge._
- **Should `Installer` be split into smaller, more focused modules?**
  _Cohesion score 0.10953058321479374 - nodes in this community are weakly interconnected._
- **Why does `Role` connect `Role` to `UtilisateurController.php`, `UtilisateurTest`, `StoreUtilisateurRequest`?**
  _High betweenness centrality (0.064) - this node is a cross-community bridge._
- **Should `UtilisateurController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.1006006006006006 - nodes in this community are weakly interconnected._
- **Should `composer.json` be split into smaller, more focused modules?**
  _Cohesion score 0.06060606060606061 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Database\Schema\Blueprint` be split into smaller, more focused modules?**
  _Cohesion score 0.1028225806451613 - nodes in this community are weakly interconnected._
- **Should `Role` be split into smaller, more focused modules?**
  _Cohesion score 0.10574712643678161 - nodes in this community are weakly interconnected._