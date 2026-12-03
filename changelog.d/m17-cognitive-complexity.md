### Changed

- For developers: `composer analyse` and `npm run check` refuse a function whose cognitive complexity is over the limit, through `tomasvotruba/cognitive-complexity` in PHPStan and `eslint-plugin-sonarjs`'s `sonarjs/cognitive-complexity` rule. The limit is 15, SonarSource's default; until milestone 17's refactors land it stands at the worst score measured, and only comes down (D-1475, D-1476).
