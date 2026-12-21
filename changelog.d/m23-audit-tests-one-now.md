### Changed

- The integration tests read one moment each from the plugin's Clock, and the rate-limit tests count by a clock held mid-minute instead of sleeping up to fifteen seconds for the next one (D-3902).
