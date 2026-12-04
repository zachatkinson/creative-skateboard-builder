### Changed

- For developers: the builder's words have a namespace and a layer of their own. The classes of `Front\Words\`, with `Front\RangeWords` and `Front\Words::measure()` and `::span()` (now `Words\MeasureWords`), are under `Words\`, which deptrac lets every presentation layer read and lets read only the domain and the services. 1.7.0's names stay, deprecated, each asking its moved class, until 1.9.0 (X-1, SPEC-12, D-2001).
