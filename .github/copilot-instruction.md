# Insporia — GitHub Copilot Engineering Instructions

## Project Overview
**Insporia** (*"Inspiration at your fingerprints"*) is a web-based visual inspiration and Pin-sharing platform developed for a BCA project using **PHP**, **Laravel**, **MySQL**, **HTML**, and **CSS**[cite: 1, 4, 11].

## Two-Stage Development Strategy (Strict)
1. **Stage 1 — Foundation & Full CRUD First (Current Priority):**
   - Build authentication, initial interest selection, database schema/migrations, seeders, and **complete CRUD** for Pins, Categories, Tags, Likes, Saves, and Personal Collections, plus basic browsing/filtering[cite: 4, 6, 9, 10, 18].
   - **Do NOT implement TF-IDF or Weighted Content-Based Ranking algorithms in Stage 1**[cite: 4, 15, 16, 17]. Keep ranking weights configurable in `config/insporia.php` so weights and ranking logic can be tuned cleanly in Stage 2 without modifying Stage 1 CRUD controllers or tables.
2. **Stage 2 — Ranking & Recommendation Algorithms (After Stage 1 CRUD Is Verified):**
   - Implement `TfIdfSearchService` and `WeightedRecommendationService` using configurable weights from `config/insporia.php` (including recency weights such as `3`, `2`, `1`, tag/category/text matching, cold-start fallbacks, and avoiding repeating already-shown Pins)[cite: 4, 15, 16, 17].

## Tech Stack & Local Environment
- **Backend & ORM:** PHP (match `composer.json` / local XAMPP PHP runtime) and Laravel with Eloquent ORM and Blade views[cite: 4, 11].
- **Database:** MySQL (`utf8mb4`, `InnoDB`) compatible with local XAMPP (Apache + MySQL)[cite: 4, 11].
- **File Storage:** Always use Laravel's `Storage` facade on the `public` disk (`storage/app/public/pins`) and `Storage::url(...)` for rendering images[cite: 9, 11]. Never hardcode local machine paths. Provide a fallback image (`public/images/pin-placeholder.png`) and `onerror` fallback in Blade so broken images never occur.

## Architecture & Coding Guardrails
- **Thin Controllers:** Delegate input validation to `FormRequest` classes (`app/Http/Requests/`), authorization/ownership checks to `Policy` classes (`app/Policies/`), and Pin/tag/file operations to `PinManagementService` (`app/Services/`).
- **Database Integrity:** Use reversible migrations with explicit foreign keys, indexes, and composite `UNIQUE` constraints on interaction/pivot tables (such as `user_id + pin_id` on likes and saved pins, and `collection_id + pin_id` on collection assignments) to prevent duplicate rows.
- **Query & Security Hygiene:** Always eager-load relationships (`with(...)`, `withCount(...)`) in feed, collection, and detail queries to prevent N+1 query bottlenecks. Use Eloquent bindings/ORM (never concatenate raw user input into SQL), enforce CSRF protection, escape output in Blade, and define `$fillable` on models.
- **Graceful Edge Cases & Verification:** Handle empty feeds, empty filter/search results, empty collections, missing records (`404`), and unauthorized access (`403`) cleanly. Include seeders and automated feature/unit tests (`php artisan test`), and report required `artisan` commands after each step.