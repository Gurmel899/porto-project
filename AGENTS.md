<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

---

# Project Agent Contract (Portofolio)

## Aturan Global
- Bahasa komunikasi: Indonesia (ringkas, teknis, berbasis bukti).
- Jangan ubah migration lama, `.env`, atau instal/upgrade PHP/dependency (termasuk Laravel Boost) tanpa konfirmasi eksplisit.
- Jangan menghapus kode/komentar yang tidak diminta atau menyembunyikan error.

## Pipeline 8 Agent
1. agents/01-ui-ux-architect.md
2. agents/02-fullstack-builder.md
3. agents/03-qa-bug-hunter.md
4. agents/04-security-auditor.md
5. agents/05-bug-fixer.md
6. agents/06-release-devops.md
7. agents/07-observability-sre.md
8. agents/08-performance-optimizer.md

## Gate
- Agent #5 wajib merujuk ID temuan dari Agent #3 dan/atau #4.
- Minta konfirmasi sebelum perubahan skema DB atau deploy.
