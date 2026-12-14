<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## HRMS first feature build — 26 September 2026

Implemented: sign-in/out, throttling, disabled-account enforcement, password changes,
admin and employee dashboards, department create/rename, employee create/edit/search,
archive/restore and administrator-only HR routes. Administrator accounts cannot be
archived through employee management. New accounts always receive employee access.
No default administrator or shared password is included.

### Windows WAMP installation

1. Extract the `hrms` folder to `C:\wamp64\www\hrms`.
2. Use PHP 8.3 or later with the extensions required by Composer, and install Composer.
3. Open a terminal in that folder and run `composer install`.
4. Run `copy .env.example .env`, then `php artisan key:generate`.
5. For WAMP MySQL, create an empty `hrms` database. Set `DB_CONNECTION=mysql`,
   `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=hrms`, and your local
   `DB_USERNAME` / `DB_PASSWORD` in `.env`. Remove or uncomment the existing
   SQLite-oriented database entries as appropriate.
6. Run `php artisan migrate`, then `php artisan hrms:create-admin your-email@example.com`.
   Enter a private password when prompted; no password appears in shell arguments.
7. Run `php artisan serve` and open the address it prints in Chrome. Alternatively,
   configure a WAMP virtual host with document root `C:\wamp64\www\hrms\public`.
   Never expose the project root as the web document root.
8. Sign in, add departments, then create employee accounts. Share initial passwords
   privately and ask employees to change them.

These screens use a local CSS file and do not require an npm build.
Run `php artisan test` for automated checks. The first-build suite passed 24 tests
and 86 assertions on SQLite. WAMP/MySQL and real-browser review remain pending.
For deployment, disable debug mode, configure HTTPS and secure session cookies,
provide backups and verify the chosen database and session configuration.

### Remaining scope

Attendance, leave policies and approvals, manager workflows, recruitment, payroll,
expenses, assets, documents, onboarding/offboarding, notifications, audit reporting,
performance, learning, benefits, imports/exports, and production operations are not
implemented by this build. This is an initial feature milestone, not a complete HRMS.
Git is initialized in the working directory; no remote or deployment is configured.
