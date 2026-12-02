### Changed

- The check-build and price-build abilities read picks as the state route does: a slot key the kit lacks is refused with `rest_invalid_param` and the route's sentence, not answered as `slot_unknown` in `refused`, and a key that isn't a slot key's shape is refused by the input schema (S3-5).
