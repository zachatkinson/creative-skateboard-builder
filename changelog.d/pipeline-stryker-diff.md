### Changed

- For developers: `npm run mutate:js -- --diff <base-ref>` mutates only the TypeScript lines changed since the base, as CI's pull request run now does; the pull request's mutation job's limit is 60 minutes (D-1081).
