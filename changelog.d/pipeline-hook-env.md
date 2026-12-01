### Fixed

- For developers: the pre-commit hook runs the self-tests that read a staged doc without git's variables for the hook, so a self-test's throwaway repository is never the real one (D-1048).
