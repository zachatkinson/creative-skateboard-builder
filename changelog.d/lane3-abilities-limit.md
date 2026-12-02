### Changed

- The check-build and price-build abilities are counted for each signed-in user under the shop's Rate limit setting, apart from the state route's count for an address. Past it they answer `rest_too_many_requests` with a 429; a user who can manage WooCommerce is not counted (D-1101).
