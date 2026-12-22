# Contributing

## Setup

You need [DDEV](https://ddev.com/) and Node 22. Clone the repo into `wp-content/plugins/agile-custom-tables` of a DDEV WordPress site, then from the plugin folder:

```sh
ddev exec -d /var/www/html/wp-content/plugins/agile-custom-tables composer install
npm ci
npm run build
ddev wp plugin activate agile-custom-tables
```

## Checks

CI runs all of these on every pull request:

| Command | Checks |
|---|---|
| `composer lint` (in DDEV) | WordPress coding standards; `composer format` fixes most |
| `composer analyse` (in DDEV) | PHPStan |
| `npm run lint:js`, `npm run lint:css` | JavaScript and CSS |
| `npm test` | PHP checks inside WordPress |
| `WP_URL=https://your-site.ddev.site npm run check:admin` | Admin screens in a real browser; run `node node_modules/playwright/cli.js install chromium` once first |
| `npm run release` | Builds the installable ZIP into `dist/` |

The tests create and remove their own users and `zz_test_` content types. Run them on a development site only.

## Branches

- Branch from `main` and open a pull request into `main`.
- `staging` collects Dependabot's updates. Once they pass there, a pull request brings `staging` into `main`; merge it with a merge commit so the branches do not drift apart.
- Commit messages follow [Conventional Commits](https://www.conventionalcommits.org/), for example `fix: keep the sort order when searching`.

Rules for PHP, SQL and naming are in [coding_standards.md](coding_standards.md).
