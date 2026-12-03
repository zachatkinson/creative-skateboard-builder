### Security

- For developers: the dev toolchain has no known advisory again. `ws` is held at 7.5.14 and 8.23.0 or later by an override, and `fast-xml-parser` and `http-proxy-middleware` move to their fixed releases, so the weekly canary's `npm audit --audit-level=high` passes. Nothing here reaches the zip (the 1.6.0 audit's S14-13, D-1251).
