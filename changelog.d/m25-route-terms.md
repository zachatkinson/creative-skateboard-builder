### Removed

- `Domain\Kit\BuildTerms`' copies of the state route's settings, as D-4120 planned: `RATE`, `PROXY`, `RATE_DEFAULT`, `RATE_MIN`, `RATE_MAX`, `rateFrom()`, `headerFrom()`, `$rateLimit` and `$proxyHeader`, and the two keys in `toArray()`. Their home is `Service\RouteTerms`, which reads the stored settings through the new `Port\RouteSettings` port, by `Service\ShopRoute::of()` (D-4240).
