### Fixed

- Back to another page pressed while the builder waits for an answer, as just after the sizing chart is closed, leaves the page in Firefox too, rather than reloading the step (#436).
- The same Back on Safari and other WebKit browsers: a request the network fails is asked once again before the builder falls back to loading the page (#436).
- A step asked ahead of the shopper's next move is not asked again when it fails, so Safari's console stays clear as the page is left (#436).
