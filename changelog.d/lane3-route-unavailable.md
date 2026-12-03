### Fixed

- The state route answers a failure it did not expect with `cbuild_unavailable`, in the shopper's language, and logs it once an hour for each kit, where it was a bare error with no log line (D-1120).
