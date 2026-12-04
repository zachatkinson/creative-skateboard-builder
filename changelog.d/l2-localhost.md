### Fixed

- Tests: the browser tests' own reads of the site find `localhost` as the browser does, without the system's resolver, which on a loaded Mac took 5 s to answer it (#226, D-1600).
