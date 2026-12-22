### Security

- The development build's domutils, which svgo reads through `@wordpress/scripts`, is pinned to 4.1 by an npm override (Dependabot alerts 18, 21 and 22). Nothing the plugin ships carries it (D-4064).
