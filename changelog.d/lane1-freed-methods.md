### Removed

- `Front\BuildLink::leave()` and `::replacing()`, which nothing in the plugin called since 1.6.0 (C-57).

### Changed

- `Front\Builder::steps()`, `Front\BuilderPage::account()`, `Front\PageHooks::elsewhere()`, `Front\ShareHooks::keptUncached()` and `::seoPlugin()` are private: only their own class calls them (C-57).
