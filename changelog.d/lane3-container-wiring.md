### Changed

- For developers: the container's lists moved to `src/Wiring/`, one class a concern, and are read once a request. A request whose schema is current builds no migration runner, a WP-CLI call builds `wp cbuild`'s commands only when it may name them, and the state route reads the kits when it is asked (S2-2, S2-17, S12-8, D-1113).
