### Fixed

- A background job that keeps parts' rows reads each part from the shop as it is at that moment, not as an earlier job in the same Action Scheduler batch left it in WordPress's runtime cache. A part put back in stock while a batch ran could be kept as sold out, and every visitor was then told it was (#416).
