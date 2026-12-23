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

- Branch from `staging` and open a pull request into `staging`. GitHub preselects `main`, so change the base branch.
- `main` holds released code. It only takes pull requests from `staging`; a required check blocks any other.
- Dependabot's updates go to `staging` too.
- Commit messages follow [Conventional Commits](https://www.conventionalcommits.org/), for example `fix: keep the sort order when searching`.
- Claude reviews each pull request once. Comment `@claude` with a question or a request for another look; it answers people with write access.
- When CI passes, a button in the pull request's description opens that version in WordPress Playground. Playground uses SQLite, so CI's MySQL results are the ones that count.

## Releasing

1. In a pull request into `staging`, set the new version in `agile-custom-tables.php`, in `Plugin::VERSION` and as the stable tag in `readme.txt`, and add a changelog entry there. `bin/check-release.sh 0.2.0` checks the header, stable tag and changelog.
2. Open a pull request from `staging` into `main`. Try that build with the Playground button in its description, or install the `agile-custom-tables` ZIP from its CI run on a test site.
3. Merge it with a merge commit, so the branches do not drift apart.
4. Tag that commit on `main` and push the tag: `git tag v0.2.0 origin/main && git push origin v0.2.0`. The Release workflow builds the ZIP and publishes a GitHub release.

Rules for PHP, SQL and naming are in [coding_standards.md](coding_standards.md).
